# Casos de uso

## Diagrama general

```mermaid
flowchart LR
    A([👤 Administrador])
    T([👤 Trabajador part-time])

    subgraph S[Sistema TurnosCafé]
        CU01((CU-01 Iniciar sesión))
        CU02((CU-02 Gestionar trabajadores))
        CU03((CU-03 Planificar turnos en calendario))
        CU04((CU-04 Validar conflictos))
        CU05((CU-05 Publicar horario))
        CU06((CU-06 Resolver solicitud de cambio))
        CU07((CU-07 Consultar disponibilidad del equipo))
        CU08((CU-08 Revisar asistencia e historial))
        CU09((CU-09 Registrar disponibilidad))
        CU10((CU-10 Consultar mis turnos))
        CU11((CU-11 Marcar entrada/salida))
        CU12((CU-12 Solicitar cambio o liberar turno))
        CU13((CU-13 Recibir notificaciones))
    end

    A --- CU01 & CU02 & CU03 & CU05 & CU06 & CU07 & CU08 & CU13
    T --- CU01 & CU09 & CU10 & CU11 & CU12 & CU13
    CU03 -. include .-> CU04
    CU06 -. include .-> CU04
    CU12 -. include .-> CU04
```

## Especificación de casos principales

### CU-03 Planificar turnos en calendario
| Campo | Descripción |
|---|---|
| Actor | Administrador |
| Precondición | Sesión iniciada con perfil Administrador y trabajadores activos registrados |
| Flujo principal | 1. Abre el calendario semanal. 2. Arrastra un trabajador desde el panel "Equipo" a un día, o pulsa "+ Nuevo turno". 3. Completa trabajador, fecha, rol y horario. 4. El sistema valida en tiempo real (CU-04). 5. Guarda el turno, que queda en estado borrador. |
| Flujo alternativo | 4a. Si hay un choque de horario, el botón Guardar se deshabilita y se muestra el error en rojo. 4b. Si el turno está fuera de la disponibilidad o supera la jornada semanal, se muestra una advertencia amarilla y el administrador decide si guarda. |
| Postcondición | El turno queda registrado y su creación se guarda en el historial |

### CU-04 Validar conflictos
| Campo | Descripción |
|---|---|
| Actor | Sistema (incluido por CU-03, CU-06 y CU-12) |
| Reglas | Error si el turno se superpone con otro del mismo trabajador, si la hora de término no es posterior a la de inicio o si el trabajador está inactivo. Advertencia si está fuera de la disponibilidad o supera el máximo semanal. |
| Implementación | `TurnosCafe\ShiftValidator::validate()` |

### CU-05 Publicar horario
| Campo | Descripción |
|---|---|
| Actor | Administrador |
| Flujo | 1. Revisa la semana. 2. Pulsa "Publicar horario". 3. El sistema marca los turnos como publicados y notifica a cada trabajador afectado. |
| Postcondición | Los trabajadores ven sus turnos en "Mis turnos" |

### CU-06 Resolver solicitud de cambio
| Campo | Descripción |
|---|---|
| Actor | Administrador |
| Flujo | 1. Abre Solicitudes. 2. Compara el turno actual con la propuesta. 3. Revisa la pre-validación. 4. Aprueba o rechaza con un comentario. 5. El sistema actualiza el turno (o lo deja sin asignar si era "liberar") y notifica al trabajador. |
| Excepción | Si la propuesta genera un choque, no se puede aprobar |

### CU-09 Registrar disponibilidad
| Campo | Descripción |
|---|---|
| Actor | Trabajador |
| Flujo | 1. Abre "Mi disponibilidad". 2. Marca los bloques de mañana, tarde o noche de cada día. 3. Agrega un comentario opcional. 4. Guarda. |
| Regla | El plazo cierra el viernes anterior a la semana a las 23:59 (configurable). Después de esa hora, la semana queda bloqueada y los cambios se piden mediante CU-12. |

### CU-11 Marcar entrada/salida
| Campo | Descripción |
|---|---|
| Actor | Trabajador |
| Regla | El botón se habilita 15 minutos antes del inicio del turno de hoy. El marcaje es digital, desde la web, sin hardware biométrico. |

### CU-12 Solicitar cambio o liberar turno
| Campo | Descripción |
|---|---|
| Actor | Trabajador |
| Flujo | 1. Elige el turno. 2. Selecciona "Cambiar fecha u horario" o "Liberar turno". 3. Indica la nueva fecha y horario y el motivo. 4. El sistema valida antes de enviar (CU-04). 5. Se notifica al administrador. |
| Restricción | No se puede enviar una solicitud que genere choques ni tener dos solicitudes pendientes para el mismo turno |
