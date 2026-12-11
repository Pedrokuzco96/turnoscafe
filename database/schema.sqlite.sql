-- TurnosCafé · Esquema equivalente para SQLite (modo demo / pruebas locales).
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    name             TEXT    NOT NULL,
    email            TEXT    NOT NULL UNIQUE,
    password_hash    TEXT    NOT NULL,
    role             TEXT    NOT NULL DEFAULT 'worker' CHECK (role IN ('admin','worker')),
    position         TEXT,
    phone            TEXT,
    max_weekly_hours INTEGER NOT NULL DEFAULT 20,
    active           INTEGER NOT NULL DEFAULT 1,
    created_at       TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS availability (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    date    TEXT    NOT NULL,
    slot    TEXT    NOT NULL CHECK (slot IN ('manana','tarde','noche')),
    UNIQUE (user_id, date, slot)
);

CREATE TABLE IF NOT EXISTS availability_notes (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id      INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    week_start   TEXT    NOT NULL,
    comment      TEXT,
    submitted_at TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (user_id, week_start)
);

CREATE TABLE IF NOT EXISTS shifts (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER REFERENCES users(id) ON DELETE SET NULL,
    date       TEXT    NOT NULL,
    start_time TEXT    NOT NULL,
    end_time   TEXT    NOT NULL,
    position   TEXT    NOT NULL,
    published  INTEGER NOT NULL DEFAULT 0,
    created_by INTEGER REFERENCES users(id) ON DELETE SET NULL,
    created_at TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT
);
CREATE INDEX IF NOT EXISTS idx_shift_date ON shifts(date);
CREATE INDEX IF NOT EXISTS idx_shift_user_date ON shifts(user_id, date);

CREATE TABLE IF NOT EXISTS attendance (
    id        INTEGER PRIMARY KEY AUTOINCREMENT,
    shift_id  INTEGER NOT NULL UNIQUE REFERENCES shifts(id) ON DELETE CASCADE,
    check_in  TEXT,
    check_out TEXT
);

CREATE TABLE IF NOT EXISTS change_requests (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    shift_id      INTEGER NOT NULL REFERENCES shifts(id) ON DELETE CASCADE,
    user_id       INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    type          TEXT    NOT NULL CHECK (type IN ('cambio','liberar')),
    new_date      TEXT,
    new_start     TEXT,
    new_end       TEXT,
    reason        TEXT    NOT NULL,
    status        TEXT    NOT NULL DEFAULT 'pendiente' CHECK (status IN ('pendiente','aprobada','rechazada')),
    admin_comment TEXT,
    created_at    TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at   TEXT,
    resolved_by   INTEGER
);

CREATE TABLE IF NOT EXISTS notifications (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    message    TEXT    NOT NULL,
    link       TEXT,
    read_at    TEXT,
    created_at TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS shift_history (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    shift_id   INTEGER,
    action     TEXT NOT NULL,
    detail     TEXT,
    user_id    INTEGER,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
