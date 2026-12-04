#!/usr/bin/env python3
"""
Split dbGENVOC's SQLite database into:
  1. Read-only genomic reference DB (data/dbgenvoc.sqlite) in DELETE journal mode
     so it can be mounted strictly `:ro` into the PHP-FPM container.
  2. Small writable application-state DB (data/users.sqlite) containing only
     `users_request`, `users`, and `feedback`.

Safe & idempotent: does not delete any rows from `data/dbgenvoc.sqlite`.
"""

import argparse
import os
import sqlite3
import sys
from pathlib import Path

TABLES = ("users_request", "users", "feedback")


def main() -> int:
    parser = argparse.ArgumentParser(description="Split dbGENVOC SQLite into read-only genomic DB and writable users DB.")
    parser.add_argument("--src", default="data/dbgenvoc.sqlite", help="Path to source genomic SQLite DB")
    parser.add_argument("--dst", default="data/users.sqlite", help="Path to destination writable users SQLite DB")
    parser.add_argument("--schema", default="schema/users_sqlite.sql", help="Path to users_sqlite.sql schema")
    parser.add_argument("--force", action="store_true", help="Overwrite destination users.sqlite if it already exists")
    args = parser.parse_args()

    src_path = Path(args.src)
    dst_path = Path(args.dst)
    schema_path = Path(args.schema)

    if not src_path.is_file():
        print(f"ERROR: Source database not found: {src_path}", file=sys.stderr)
        return 1
    if not schema_path.is_file():
        print(f"ERROR: Users schema not found: {schema_path}", file=sys.stderr)
        return 1
    if dst_path.exists():
        if not args.force:
            print(f"Destination {dst_path} already exists. Pass --force to recreate it.")
            return 0
        dst_path.unlink()

    dst_path.parent.mkdir(parents=True, exist_ok=True)

    # 1. Create users.sqlite and copy mutable tables from dbgenvoc.sqlite
    dst_conn = sqlite3.connect(str(dst_path))
    try:
        dst_conn.executescript(schema_path.read_text(encoding="utf-8"))
        src_conn = sqlite3.connect(f"file:{src_path}?mode=ro", uri=True)
        try:
            for table in TABLES:
                cols = [row[1] for row in src_conn.execute(f"PRAGMA table_info({table})").fetchall()]
                if not cols:
                    print(f"Skipping missing table in source: {table}")
                    continue
                col_list = ", ".join(cols)
                placeholders = ", ".join(["?"] * len(cols))
                rows = src_conn.execute(f"SELECT {col_list} FROM {table}").fetchall()
                if rows:
                    dst_conn.executemany(
                        f"INSERT INTO {table} ({col_list}) VALUES ({placeholders})",
                        rows,
                    )
                dst_conn.commit()
                dst_count = dst_conn.execute(f"SELECT COUNT(*) FROM {table}").fetchone()[0]
                if dst_count != len(rows):
                    raise RuntimeError(f"Row count mismatch for {table}: expected {len(rows)}, got {dst_count}")
                print(f"Migrated {table}: {dst_count} rows -> {dst_path}")
        finally:
            src_conn.close()
    finally:
        dst_conn.close()

    # 2. Switch source genomic DB from WAL -> DELETE journal mode so `:ro` mounts work without -shm/-wal files.
    print(f"Checkpointing and switching {src_path} to PRAGMA journal_mode = DELETE (for :ro mounts)...")
    rw_conn = sqlite3.connect(str(src_path))
    try:
        rw_conn.execute("PRAGMA wal_checkpoint(TRUNCATE)")
        mode = rw_conn.execute("PRAGMA journal_mode = DELETE").fetchone()[0]
        print(f"{src_path} journal_mode is now: {mode}")
    finally:
        rw_conn.close()

    # Verify read-only immutable open succeeds
    ro_conn = sqlite3.connect(f"file:{src_path}?mode=ro&immutable=1", uri=True)
    try:
        cnt = ro_conn.execute("SELECT COUNT(*) FROM genelist").fetchone()[0]
        print(f"Verified read-only immutable access to {src_path} (genelist rows: {cnt})")
    finally:
        ro_conn.close()

    return 0


if __name__ == "__main__":
    raise SystemExit(main())
