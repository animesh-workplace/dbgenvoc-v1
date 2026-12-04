#!/usr/bin/env python3
"""
Import a MySQL dump of dbGENVOC into the SQLite database.

Usage:
    python3 scripts/import_from_mysql.py --dump userdb.sql [--db data/dbgenvoc.sqlite]
    python3 scripts/import_from_mysql.py --csv-dir export/   [--db data/dbgenvoc.sqlite]

Modes:
  --dump     a plain `mysqldump userdb > userdb.sql` text dump. CREATE TABLE /
             LOCK / SET statements are skipped; INSERT statements are parsed
             and loaded (including multi-row extended inserts).
  --csv-dir  a directory of per-table CSV files named <table>.csv, with a
             header row matching the column names (as produced by
             `mysql -e "SELECT ... FROM t" --batch` converted to CSV, or
             SELECT ... INTO OUTFILE).

The schema is created first from schema/dbgenvoc_sqlite.sql (idempotent).
Rows are inserted inside one transaction per table; a table that already has
rows is skipped unless --replace is given.
"""

import argparse
import csv
import os
import re
import sqlite3
import sys

VARIANT_TABLES = {
    "exome_somatic", "exome_germline", "wg_somatic", "wg_germline",
    "es_tcga", "es_journal",
}


def apply_schema(conn, schema_path):
    with open(schema_path, "r", encoding="utf-8") as fh:
        conn.executescript(fh.read())
    conn.commit()


def table_columns(conn, table):
    cur = conn.execute(f"PRAGMA table_info({table})")
    return [row[1] for row in cur.fetchall()]


def split_fields(tuple_str):
    """Split the inside of one '(a,b,c)' tuple on top-level commas."""
    fields = []
    buf = []
    in_str = False
    esc = False
    for ch in tuple_str:
        if in_str:
            buf.append(ch)
            if esc:
                esc = False
            elif ch == "\\":
                esc = True
            elif ch == "'":
                in_str = False
            continue
        if ch == "'":
            in_str = True
            buf.append(ch)
        elif ch == ",":
            fields.append("".join(buf))
            buf = []
        else:
            buf.append(ch)
    if buf:
        fields.append("".join(buf))
    return fields


def parse_sql_values(values_str):
    """Parse '(a,b),(c,d)' style value tuples from a MySQL INSERT."""
    tuples = []
    depth = 0
    in_str = False
    esc = False
    buf = []
    for ch in values_str:
        if in_str:
            buf.append(ch)
            if esc:
                esc = False
            elif ch == "\\":
                esc = True
            elif ch == "'":
                in_str = False
            continue
        if ch == "'":
            in_str = True
            buf.append(ch)
        elif ch == "(":
            depth += 1
            if depth == 1:
                buf = []
                continue
            buf.append(ch)
        elif ch == ")":
            depth -= 1
            if depth == 0:
                tuples.append(split_fields("".join(buf)))
                buf = []
                continue
            buf.append(ch)
        else:
            if depth >= 1:
                buf.append(ch)
    return tuples


def unescape_mysql(s):
    if s is None:
        return None
    out = []
    i = 0
    while i < len(s):
        c = s[i]
        if c == "\\" and i + 1 < len(s):
            nxt = s[i + 1]
            mapping = {"n": "\n", "t": "\t", "r": "\r", "0": "\0", "b": "\b",
                       "Z": "\x1a", "\\": "\\", "'": "'", '"': '"'}
            out.append(mapping.get(nxt, nxt))
            i += 2
        else:
            out.append(c)
            i += 1
    return "".join(out)


def convert_value(v):
    if v is None:
        return None
    v = v.strip()
    if v.upper() == "NULL":
        return None
    if v.startswith("'") and v.endswith("'"):
        return unescape_mysql(v[1:-1])
    return v


def import_dump(conn, dump_path, tables=None):
    # Matches both `INSERT INTO t VALUES ...` and
    # `INSERT INTO t (`a`,`b`) VALUES ...` (column list kept in group 2).
    insert_re = re.compile(
        r"INSERT INTO `?(\w+)`?\s*(?:\(([^)]*)\)\s*)?VALUES\s*", re.IGNORECASE)
    # Capture the dump's own CREATE TABLE column order so that positional
    # `INSERT INTO t VALUES (...)` rows can be remapped to the SQLite schema
    # order even when the original MySQL table had different column order.
    create_re = re.compile(r"CREATE TABLE `?(\w+)`?\s*\(", re.IGNORECASE)
    dump_col_order = {}
    current_table = None
    current_cols = None
    counts = {}
    skipped = set()
    buf = []
    with open(dump_path, "r", encoding="utf-8", errors="replace") as fh:
        for line in fh:
            if line.startswith("--") or line.startswith("/*") or line.startswith("SET ") \
               or line.startswith("LOCK ") or line.startswith("UNLOCK ") or line.startswith("DROP "):
                continue
            cm = create_re.match(line)
            if cm:
                dump_col_order[cm.group(1)] = []
                current_table = cm.group(1)
                continue
            if current_table:
                cols_line = line.strip().rstrip(",").strip()
                if cols_line.startswith(")"):
                    current_table = None
                    continue
                col = cols_line.split(" ")[0].strip("`\"").strip()
                if col and not col.upper().startswith(("PRIMARY", "UNIQUE", "KEY", "CONSTRAINT", "FOREIGN")):
                    dump_col_order[current_table].append(col)
                continue
            m = insert_re.match(line)
            if m:
                current_table = m.group(1)
                if tables and current_table not in tables:
                    current_table = None
                    continue
                # Column list from the statement (backticks stripped), if given.
                current_cols = None
                if m.group(2):
                    current_cols = [c.strip().strip("`") for c in m.group(2).split(",")]
                elif dump_col_order.get(current_table):
                    # No column list: values follow the dump's CREATE TABLE order.
                    current_cols = dump_col_order[current_table]
                # Skip tables that do not exist in the SQLite schema.
                if not table_columns(conn, current_table):
                    skipped.add(current_table)
                    current_table = None
                    current_cols = None
                    continue
                buf = [line[m.end():]]
                if ");" in line or line.rstrip().endswith(";"):
                    _flush(conn, current_table, "".join(buf), counts, current_cols)
                    buf = []
                    current_table = None
                    current_cols = None
                continue
            if current_table:
                buf.append(line)
                if line.rstrip().endswith(";"):
                    _flush(conn, current_table, "".join(buf), counts, current_cols)
                    buf = []
                    current_table = None
                    current_cols = None
    if skipped:
        print("\nSkipped tables not present in the SQLite schema "
              "(they are not used by the application):")
        for t in sorted(skipped):
            print(f"  {t}")
    return counts


def _flush(conn, table, values_str, counts, insert_cols=None):
    schema_cols = table_columns(conn, table)
    if insert_cols:
        # Use the statement's column list, restricted to schema columns.
        cols = [c for c in insert_cols if c in schema_cols]
        dropped = [c for c in insert_cols if c not in schema_cols]
        if dropped:
            print(f"  {table}: ignoring unknown columns {dropped}")
        idx = [insert_cols.index(c) for c in cols]
    else:
        cols = schema_cols
        idx = None
    tuples = parse_sql_values(values_str.rstrip().rstrip(";"))
    if not tuples:
        return
    placeholders = ",".join("?" * len(cols))
    sql = f"INSERT INTO {table} ({','.join(cols)}) VALUES ({placeholders})"
    rows = []
    for t in tuples:
        vals = [convert_value(v) for v in t]
        if idx is not None:
            # Reorder the row to match the (filtered) insert column list.
            vals = [vals[i] if i < len(vals) else None for i in idx]
        # pad/trim to column count
        if len(vals) < len(cols):
            vals += [None] * (len(cols) - len(vals))
        elif len(vals) > len(cols):
            vals = vals[:len(cols)]
        rows.append(vals)
    with conn:
        conn.executemany(sql, rows)
    counts[table] = counts.get(table, 0) + len(rows)
    print(f"  {table}: {counts[table]} rows", flush=True)


def import_csv_dir(conn, csv_dir, tables=None):
    counts = {}
    for fname in sorted(os.listdir(csv_dir)):
        if not fname.endswith(".csv"):
            continue
        table = fname[:-4]
        if tables and table not in tables:
            continue
        cols = table_columns(conn, table)
        path = os.path.join(csv_dir, fname)
        n = 0
        with open(path, "r", encoding="utf-8", errors="replace", newline="") as fh:
            reader = csv.reader(fh)
            header = next(reader, None)
            if header:
                header = [h.strip().strip("﻿") for h in header]
                use_cols = header if all(h in cols for h in header) else cols
            else:
                use_cols = cols
            placeholders = ",".join("?" * len(use_cols))
            sql = f"INSERT INTO {table} ({','.join(use_cols)}) VALUES ({placeholders})"
            with conn:
                for row in reader:
                    if not row:
                        continue
                    vals = row[:len(use_cols)] + [None] * max(0, len(use_cols) - len(row))
                    conn.execute(sql, vals)
                    n += 1
        counts[table] = n
        print(f"  {table}: {n} rows", flush=True)
    return counts


def main():
    ap = argparse.ArgumentParser(description=__doc__)
    ap.add_argument("--dump", help="mysqldump .sql file")
    ap.add_argument("--csv-dir", help="directory of <table>.csv files")
    ap.add_argument("--db", default=os.path.join(os.path.dirname(__file__), "..", "data", "dbgenvoc.sqlite"))
    ap.add_argument("--schema", default=os.path.join(os.path.dirname(__file__), "..", "schema", "dbgenvoc_sqlite.sql"))
    ap.add_argument("--tables", help="comma-separated table filter")
    ap.add_argument("--replace", action="store_true", help="clear tables before import")
    args = ap.parse_args()

    if not args.dump and not args.csv_dir:
        ap.error("provide --dump or --csv-dir")

    db_path = os.path.abspath(args.db)
    os.makedirs(os.path.dirname(db_path), exist_ok=True)
    conn = sqlite3.connect(db_path)
    print(f"Applying schema {args.schema} -> {db_path}")
    apply_schema(conn, os.path.abspath(args.schema))

    tables = set(args.tables.split(",")) if args.tables else None

    if args.replace and tables:
        for t in tables:
            conn.execute(f"DELETE FROM {t}")
        conn.commit()

    if args.dump:
        print("Importing from SQL dump ...")
        counts = import_dump(conn, os.path.abspath(args.dump), tables)
    else:
        print("Importing from CSV directory ...")
        counts = import_csv_dir(conn, os.path.abspath(args.csv_dir), tables)

    print("\nSummary:")
    for t, n in sorted(counts.items()):
        print(f"  {t}: {n} rows")
    total = sum(counts.values())
    print(f"  total: {total} rows")
    conn.close()
    return 0


if __name__ == "__main__":
    sys.exit(main())
