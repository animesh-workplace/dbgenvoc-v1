#!/usr/bin/env python3
"""
Build persistent codebase memory for dbGENVOC.

Scans all live project files (excluding .git/, old/, dbgenvoc/vendor/, and
binary database blobs), writes a machine-readable index to
`.agents/codebase_index.json`, and updates the `<!-- BEGIN AUTO-INDEX -->`
block inside `AGENTS.md`.

Usage:
    python3 scripts/build_codebase_memory.py
"""
from __future__ import annotations

import json
import os
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
AGENTS_MD = ROOT / "AGENTS.md"
INDEX_JSON = ROOT / ".agents" / "codebase_index.json"

EXCLUDE_DIRS = {".git", "old", "vendor", "__pycache__", "node_modules"}
EXCLUDE_FILES = {"AGENTS.md"}
BINARY_EXTS = {".sqlite", ".sqlite3", ".png", ".jpg", ".jpeg", ".gif", ".ttf", ".woff", ".woff2", ".map", ".swp"}

KNOWN_TABLES = [
    "exome_somatic",
    "exome_germline",
    "wg_somatic",
    "wg_germline",
    "es_tcga",
    "es_journal",
    "uniprot_fixed",
    "genelist",
    "samplelist",
    "pathway",
    "users_request",
    "users",
    "feedback",
]

BEGIN_MARKER = "<!-- BEGIN AUTO-INDEX -->"
END_MARKER = "<!-- END AUTO-INDEX -->"


def analyze_php(text: str) -> dict:
    funcs = sorted(set(re.findall(r"\bfunction\s+([A-Za-z_]\w*)\s*\(", text)))
    includes = sorted(
        set(re.findall(r"""\b(?:require|include)(?:_once)?\s*(?:\(\s*)?(?:__DIR__\s*\.\s*)?['"]([^'"]+)['"]""", text))
    )
    get_keys = sorted(set(re.findall(r"""\$_GET\[['"]([^'"]+)['"]\]""", text)))
    post_keys = sorted(set(re.findall(r"""\$_POST\[['"]([^'"]+)['"]\]""", text)))
    req_keys = sorted(set(re.findall(r"""\$_REQUEST\[['"]([^'"]+)['"]\]""", text)))
    tables = [t for t in KNOWN_TABLES if re.search(rf"\b{re.escape(t)}\b", text)]
    return {
        "functions": funcs,
        "includes": includes,
        "get_params": get_keys,
        "post_params": post_keys,
        "request_params": req_keys,
        "tables": tables,
    }


def analyze_sql(text: str) -> dict:
    tables = re.findall(r"CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?([A-Za-z_]\w*)", text, re.I)
    indexes = re.findall(r"CREATE\s+INDEX\s+(?:IF\s+NOT\s+EXISTS\s+)?([A-Za-z_]\w*)", text, re.I)
    return {"tables": tables, "indexes": indexes}


def analyze_js(rel: str, text: str) -> dict:
    if ".min." in rel or rel.endswith(("lodash.js", "d3.js", "vfs_fonts.js", "jquery-3.3.1.js")):
        return {"minified_or_lib": True}
    funcs = sorted(set(re.findall(r"\bfunction\s+([A-Za-z_]\w*)\s*\(", text)))[:20]
    dom_ids = sorted(set(re.findall(r"""['"](#[A-Za-z_][\w-]*)['"]""", text)))[:20]
    return {"functions": funcs, "dom_ids": dom_ids}


def analyze_compose(text: str) -> dict:
    services = []
    in_services = False
    for line in text.splitlines():
        if re.match(r"^services:\s*$", line):
            in_services = True
            continue
        if in_services:
            if re.match(r"^[a-zA-Z]", line):
                break
            m = re.match(r"^  ([a-zA-Z0-9_-]+):\s*$", line)
            if m:
                services.append(m.group(1))
    return {"services": services}


def analyze_nginx(text: str) -> dict:
    locs = re.findall(r"^\s*location\s+([^{]+?)\s*\{", text, re.M)
    return {"locations": [l.strip() for l in locs]}


def scan_repo() -> dict:
    entries = []
    for dirpath, dirnames, filenames in os.walk(ROOT):
        dirnames[:] = sorted(
            d for d in dirnames if d not in EXCLUDE_DIRS and not d.startswith(".")
        )
        for fn in sorted(filenames):
            if fn in EXCLUDE_FILES:
                continue
            if fn.startswith(".") and fn not in (".env", ".gitignore", ".dockerignore"):
                continue
            full = Path(dirpath) / fn
            rel = full.relative_to(ROOT).as_posix()
            stat = full.stat()
            ext = full.suffix.lower()
            entry: dict = {
                "path": rel,
                "size_bytes": stat.st_size,
            }
            if ext in BINARY_EXTS or stat.st_size > 2_000_000:
                entry["binary"] = True
            else:
                text = full.read_text(encoding="utf-8", errors="replace")
                entry["lines"] = text.count("\n") + (1 if text and not text.endswith("\n") else 0)
                if ext == ".php":
                    entry["meta"] = analyze_php(text)
                elif ext == ".sql":
                    entry["meta"] = analyze_sql(text)
                elif ext == ".js":
                    entry["meta"] = analyze_js(rel, text)
                elif rel == "docker-compose.yml":
                    entry["meta"] = analyze_compose(text)
                elif ext == ".conf":
                    entry["meta"] = analyze_nginx(text)
            entries.append(entry)

    return {
        "schema_version": 1,
        "root": ROOT.name,
        "file_count": len(entries),
        "files": entries,
    }


def render_markdown_index(index: dict) -> str:
    php_rows = []
    graph_files = []
    other_groups: dict[str, list[str]] = {
        "assets/js/vendor": [],
        "assets/css": [],
        "docker": [],
        "schema": [],
        "scripts": [],
        "data": [],
        "root": [],
    }

    for f in index["files"]:
        p = f["path"]
        if p.endswith(".php"):
            m = f.get("meta", {})
            parts = []
            if m.get("get_params") or m.get("post_params") or m.get("request_params"):
                params = []
                if m.get("get_params"):
                    params.append("GET:" + ",".join(m["get_params"]))
                if m.get("post_params"):
                    params.append("POST:" + ",".join(m["post_params"]))
                if m.get("request_params"):
                    params.append("REQ:" + ",".join(m["request_params"]))
                parts.append(" ".join(params))
            if m.get("tables"):
                parts.append("tables=" + ",".join(m["tables"]))
            if m.get("functions"):
                fn_list = m["functions"]
                fn_str = ",".join(fn_list[:6]) + ("..." if len(fn_list) > 6 else "")
                parts.append("fn=" + fn_str)
            detail = "; ".join(parts) if parts else "static/template"
            php_rows.append(f"| `{p}` | {f.get('lines', 0)} | {detail} |")
        elif p.startswith("app/public/assets/js/charts/"):
            graph_files.append(Path(p).name)
        elif p.startswith("app/public/assets/js/vendor/"):
            other_groups["assets/js/vendor"].append(Path(p).name)
        elif p.startswith("app/public/assets/css/"):
            other_groups["assets/css"].append(Path(p).name)
        elif p.startswith("docker/"):
            other_groups["docker"].append(p)
        elif p.startswith("schema/"):
            other_groups["schema"].append(p)
        elif p.startswith("scripts/"):
            other_groups["scripts"].append(p)
        elif p.startswith("data/"):
            size_mb = f["size_bytes"] / (1024 * 1024)
            other_groups["data"].append(f"{p} ({size_mb:.0f} MB)")
        elif "/" not in p:
            other_groups["root"].append(p)

    lines = [
        BEGIN_MARKER,
        f"_Auto-generated by `scripts/build_codebase_memory.py` ({index['file_count']} live files indexed; full metadata in `.agents/codebase_index.json`)._",
        "",
        "### PHP Application Files (`app/`)",
        "| File | Lines | Extracted Params / Tables / Functions |",
        "|---|---:|---|",
        *php_rows,
        "",
        f"### Generalized D3 Chart Modules (`app/public/assets/js/charts/`, {len(graph_files)} files)",
        "- " + ", ".join(f"`{g}`" for g in graph_files),
        "",
        "### Other Live Directories",
        f"- **Root**: {', '.join(f'`{x}`' for x in other_groups['root'])}",
        f"- **Data**: {', '.join(f'`{x}`' for x in other_groups['data'])}",
        f"- **Docker**: {', '.join(f'`{x}`' for x in other_groups['docker'])}",
        f"- **Schema**: {', '.join(f'`{x}`' for x in other_groups['schema'])}",
        f"- **Scripts**: {', '.join(f'`{x}`' for x in other_groups['scripts'])}",
        f"- **Vendor JS (`app/public/assets/js/vendor/`, {len(other_groups['assets/js/vendor'])} files)**: {', '.join(f'`{x}`' for x in other_groups['assets/js/vendor'])}",
        f"- **CSS (`app/public/assets/css/`, {len(other_groups['assets/css'])} files)**: {', '.join(f'`{x}`' for x in other_groups['assets/css'])}",
        END_MARKER,
    ]
    return "\n".join(lines)


def main() -> None:
    index = scan_repo()
    INDEX_JSON.parent.mkdir(parents=True, exist_ok=True)
    INDEX_JSON.write_text(json.dumps(index, indent=2) + "\n", encoding="utf-8")

    md_block = render_markdown_index(index)
    if AGENTS_MD.exists():
        content = AGENTS_MD.read_text(encoding="utf-8")
        if BEGIN_MARKER in content and END_MARKER in content:
            pattern = re.compile(
                re.escape(BEGIN_MARKER) + r".*?" + re.escape(END_MARKER),
                re.S,
            )
            new_content = pattern.sub(md_block, content, count=1)
        else:
            new_content = content.rstrip() + "\n\n" + md_block + "\n"
        AGENTS_MD.write_text(new_content, encoding="utf-8")
    else:
        AGENTS_MD.write_text(md_block + "\n", encoding="utf-8")

    print(f"Indexed {index['file_count']} live files -> {INDEX_JSON.relative_to(ROOT)}")
    print(f"Updated {AGENTS_MD.relative_to(ROOT)} ({AGENTS_MD.stat().st_size} bytes)")


if __name__ == "__main__":
    main()
