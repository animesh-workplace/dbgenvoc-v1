-- dbGENVOC writable application-state SQLite schema.
--
-- Contains ONLY the 3 small mutable tables (users_request, users, feedback)
-- isolated from the 5.5 GB read-only genomic reference database.

PRAGMA journal_mode = WAL;
PRAGMA synchronous = NORMAL;

CREATE TABLE IF NOT EXISTS users_request (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    name         TEXT,
    email        TEXT,
    designation  TEXT,
    affiliation  TEXT,
    phone_number TEXT,
    research     TEXT,
    username     TEXT,
    password     TEXT,
    hash         TEXT,
    active       INTEGER DEFAULT 0
);

CREATE TABLE IF NOT EXISTS users (
    id     INTEGER PRIMARY KEY AUTOINCREMENT,
    email  TEXT,
    hash   TEXT,
    active INTEGER DEFAULT 0
);

CREATE TABLE IF NOT EXISTS feedback (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    name     TEXT,
    email    TEXT,
    feedback TEXT
);

CREATE INDEX IF NOT EXISTS idx_users_request_username ON users_request (username COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS idx_users_email ON users (email);
