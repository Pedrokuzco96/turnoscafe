-- TurnosCafé · Esquema de base de datos (MySQL 8 / MariaDB 10.5+)
-- Sistema web de gestión visual de turnos part-time para cafeterías.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name             VARCHAR(100)  NOT NULL,
    email            VARCHAR(150)  NOT NULL UNIQUE,
    password_hash    VARCHAR(255)  NOT NULL,
    role             ENUM('admin','worker') NOT NULL DEFAULT 'worker',
    position         VARCHAR(40)   NULL COMMENT 'Puesto: Barista, Cajero, Mesero...',
    phone            VARCHAR(20)   NULL,
    max_weekly_hours TINYINT UNSIGNED NOT NULL DEFAULT 20,
    active           TINYINT(1)    NOT NULL DEFAULT 1,
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS availability (
    id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id  INT UNSIGNED NOT NULL,
    date     DATE         NOT NULL,
    slot     ENUM('manana','tarde','noche') NOT NULL,
    UNIQUE KEY uq_availability (user_id, date, slot),
    CONSTRAINT fk_av_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS availability_notes (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    week_start   DATE         NOT NULL,
    comment      VARCHAR(255) NULL,
    submitted_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_av_note (user_id, week_start),
    CONSTRAINT fk_avn_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS shifts (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NULL COMMENT 'NULL = turno sin asignar (falta personal)',
    date        DATE         NOT NULL,
    start_time  TIME         NOT NULL,
    end_time    TIME         NOT NULL,
    position    VARCHAR(40)  NOT NULL,
    published   TINYINT(1)   NOT NULL DEFAULT 0,
    created_by  INT UNSIGNED NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NULL,
    KEY idx_shift_date (date),
    KEY idx_shift_user_date (user_id, date),
    CONSTRAINT fk_shift_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_shift_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS attendance (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shift_id   INT UNSIGNED NOT NULL UNIQUE,
    check_in   DATETIME     NULL,
    check_out  DATETIME     NULL,
    CONSTRAINT fk_att_shift FOREIGN KEY (shift_id) REFERENCES shifts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS change_requests (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shift_id      INT UNSIGNED NOT NULL,
    user_id       INT UNSIGNED NOT NULL,
    type          ENUM('cambio','liberar') NOT NULL,
    new_date      DATE         NULL,
    new_start     TIME         NULL,
    new_end       TIME         NULL,
    reason        VARCHAR(255) NOT NULL,
    status        ENUM('pendiente','aprobada','rechazada') NOT NULL DEFAULT 'pendiente',
    admin_comment VARCHAR(255) NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at   DATETIME     NULL,
    resolved_by   INT UNSIGNED NULL,
    KEY idx_req_status (status),
    CONSTRAINT fk_req_shift FOREIGN KEY (shift_id) REFERENCES shifts(id) ON DELETE CASCADE,
    CONSTRAINT fk_req_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notifications (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    message    VARCHAR(255) NOT NULL,
    link       VARCHAR(120) NULL,
    read_at    DATETIME     NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notif_user (user_id, read_at),
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS shift_history (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shift_id   INT UNSIGNED NULL,
    action     VARCHAR(30)  NOT NULL COMMENT 'crear, editar, eliminar, publicar, solicitud',
    detail     VARCHAR(255) NULL,
    user_id    INT UNSIGNED NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_hist_shift (shift_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
