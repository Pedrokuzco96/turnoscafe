# Modelo de datos

## Diagrama entidad-relación

```mermaid
erDiagram
    USERS ||--o{ AVAILABILITY : "informa"
    USERS ||--o{ AVAILABILITY_NOTES : "comenta"
    USERS |o--o{ SHIFTS : "es asignado a"
    SHIFTS ||--o| ATTENDANCE : "registra"
    SHIFTS ||--o{ CHANGE_REQUESTS : "recibe"
    USERS ||--o{ CHANGE_REQUESTS : "solicita"
    USERS ||--o{ NOTIFICATIONS : "recibe"
    SHIFTS |o--o{ SHIFT_HISTORY : "deja traza"

    USERS {
        int id PK
        varchar name
        varchar email UK
        varchar password_hash
        enum role "admin | worker"
        varchar position
        varchar phone
        tinyint max_weekly_hours
        tinyint active
        datetime created_at
    }
    AVAILABILITY {
        int id PK
        int user_id FK
        date date
        enum slot "manana | tarde | noche"
    }
    AVAILABILITY_NOTES {
        int id PK
        int user_id FK
        date week_start
        varchar comment
        datetime submitted_at
    }
    SHIFTS {
        int id PK
        int user_id FK "NULL = falta personal"
        date date
        time start_time
        time end_time
        varchar position
        tinyint published
        int created_by FK
        datetime created_at
        datetime updated_at
    }
    ATTENDANCE {
        int id PK
        int shift_id FK
        datetime check_in
        datetime check_out
    }
    CHANGE_REQUESTS {
        int id PK
        int shift_id FK
        int user_id FK
        enum type "cambio | liberar"
        date new_date
        time new_start
        time new_end
        varchar reason
        enum status "pendiente | aprobada | rechazada"
        varchar admin_comment
        datetime created_at
        datetime resolved_at
        int resolved_by
    }
    NOTIFICATIONS {
        int id PK
        int user_id FK
        varchar message
        varchar link
        datetime read_at
        datetime created_at
    }
    SHIFT_HISTORY {
        int id PK
        int shift_id
        varchar action
        varchar detail
        int user_id
        datetime created_at
    }
```

## Diccionario de datos

### `users`: administradores y trabajadores
| Campo | Tipo | Nulo | Descripción |
|---|---|---|---|
| id | INT UNSIGNED PK AI | No | Identificador |
| name | VARCHAR(100) | No | Nombre completo |
| email | VARCHAR(150) UNIQUE | No | Correo, usado para iniciar sesión |
| password_hash | VARCHAR(255) | No | Contraseña cifrada con bcrypt |
| role | ENUM('admin','worker') | No | Perfil de acceso |
| position | VARCHAR(40) | Sí | Puesto habitual (Barista, Cajero, Mesero…) |
| phone | VARCHAR(20) | Sí | Teléfono de contacto |
| max_weekly_hours | TINYINT | No | Jornada máxima semanal part-time (por defecto 20) |
| active | TINYINT(1) | No | 1 = activo; 0 = desactivado (no recibe turnos) |
| created_at | DATETIME | No | Fecha de registro |

### `availability`: bloques disponibles por día
| Campo | Tipo | Nulo | Descripción |
|---|---|---|---|
| id | INT PK AI | No | Identificador |
| user_id | INT FK → users | No | Trabajador |
| date | DATE | No | Día disponible |
| slot | ENUM('manana','tarde','noche') | No | Franja: 08–12, 12–16 o 16–20 |
| *(user_id, date, slot)* | UNIQUE | | Evita duplicados |

### `availability_notes`: envío semanal de disponibilidad
| Campo | Tipo | Nulo | Descripción |
|---|---|---|---|
| user_id | INT FK | No | Trabajador |
| week_start | DATE | No | Lunes de la semana |
| comment | VARCHAR(255) | Sí | Comentario del trabajador |
| submitted_at | DATETIME | No | Fecha del envío |

### `shifts`: turnos
| Campo | Tipo | Nulo | Descripción |
|---|---|---|---|
| id | INT PK AI | No | Identificador |
| user_id | INT FK → users | Sí | Trabajador asignado; NULL = turno sin cubrir |
| date | DATE | No | Fecha del turno |
| start_time / end_time | TIME | No | Horario |
| position | VARCHAR(40) | No | Rol en el turno |
| published | TINYINT(1) | No | 0 = borrador; 1 = visible para el trabajador |
| created_by | INT FK → users | Sí | Administrador que lo creó |
| created_at / updated_at | DATETIME | | Auditoría |

### `attendance`: marcaje digital
| Campo | Tipo | Nulo | Descripción |
|---|---|---|---|
| shift_id | INT FK UNIQUE | No | Turno (un registro por turno) |
| check_in | DATETIME | Sí | Hora de entrada |
| check_out | DATETIME | Sí | Hora de salida |

### `change_requests`: solicitudes de cambio
| Campo | Tipo | Nulo | Descripción |
|---|---|---|---|
| shift_id | INT FK | No | Turno afectado |
| user_id | INT FK | No | Trabajador solicitante |
| type | ENUM('cambio','liberar') | No | Tipo de solicitud |
| new_date / new_start / new_end | DATE / TIME | Sí | Propuesta (solo para "cambio") |
| reason | VARCHAR(255) | No | Motivo |
| status | ENUM('pendiente','aprobada','rechazada') | No | Estado |
| admin_comment | VARCHAR(255) | Sí | Respuesta del administrador |
| resolved_at / resolved_by | DATETIME / INT | Sí | Quién resolvió y cuándo |

### `notifications`: avisos en la plataforma
| Campo | Tipo | Nulo | Descripción |
|---|---|---|---|
| user_id | INT FK | No | Destinatario |
| message | VARCHAR(255) | No | Texto del aviso |
| link | VARCHAR(120) | Sí | Ruta interna relacionada |
| read_at | DATETIME | Sí | NULL = no leída |

### `shift_history`: trazabilidad
| Campo | Tipo | Nulo | Descripción |
|---|---|---|---|
| shift_id | INT | Sí | Turno afectado (NULL en publicaciones de semana) |
| action | VARCHAR(30) | No | crear, editar, eliminar, publicar o solicitud |
| detail | VARCHAR(255) | Sí | Detalle legible del cambio |
| user_id | INT | Sí | Usuario que realizó la acción |
