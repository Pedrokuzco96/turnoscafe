# Plan de pruebas

**Objetivo:** verificar que el prototipo cumple los requerimientos, en especial la validación automática de choques de horario (Objetivo Específico 2), y medir los indicadores del impacto esperado.

## 1. Pruebas unitarias (automatizadas)

Se ejecutan con `php tests/run.php` y en cada `push` mediante GitHub Actions (`.github/workflows/tests.yml`).

| ID | Caso | Resultado esperado |
|---|---|---|
| CP-01 | Turno dentro de la disponibilidad y sin choques | Válido; sin errores ni advertencias |
| CP-02 | Turno que se superpone con otro del mismo día | Error de choque; no se guarda |
| CP-03 | Turnos contiguos (14–18 y 18–20) | Válido; no hay choque |
| CP-04 | Editar un turno sin moverlo | No choca consigo mismo |
| CP-05 | Hora de término anterior a la de inicio | Error |
| CP-06 | Turno fuera de la disponibilidad | Advertencia (no error) |
| CP-07 | Trabajador sin disponibilidad registrada | Advertencia |
| CP-08 | Supera la jornada semanal part-time | Advertencia con el total de horas |
| CP-09 | Trabajador desactivado | Error |
| CP-10 | Franjas contiguas (mañana + tarde) | Se unen y cubren 10:00–14:00 |

**Resultado de la ejecución de referencia:** 11 de 11 pruebas aprobadas.

## 2. Pruebas funcionales (integración)

Ejecutadas sobre el prototipo con los datos de ejemplo de Café OKUS (`php database/install.php --fresh`).

| ID | Perfil | Pasos | Resultado esperado | Estado |
|---|---|---|---|---|
| PF-01 | Ambos | Iniciar sesión con credenciales correctas en el perfil correspondiente | Ingresa a su panel | ✅ Aprobado |
| PF-02 | Ambos | Iniciar sesión con contraseña incorrecta o en el perfil equivocado | Mensaje de error; no ingresa | ✅ Aprobado |
| PF-03 | Trabajador | Abrir una URL de administrador | HTTP 403: acceso no autorizado | ✅ Aprobado |
| PF-04 | Ambos | Enviar un formulario o una llamada a la API sin token CSRF | HTTP 419: rechazado | ✅ Aprobado |
| PF-05 | Admin | Crear un turno que choca (Diego, lunes 16–20, cuando ya tiene 14–18) | Alerta roja y Guardar deshabilitado; la API responde 422 | ✅ Aprobado |
| PF-06 | Admin | Crear un turno válido arrastrando al trabajador a un día | Se guarda como borrador | ✅ Aprobado |
| PF-07 | Admin | Publicar horario | Turnos visibles para los trabajadores y notificación enviada | ✅ Aprobado |
| PF-08 | Trabajador | Registrar disponibilidad antes del plazo | Se guarda y muestra el total de bloques | ✅ Aprobado |
| PF-09 | Trabajador | Registrar disponibilidad de una semana cerrada | Rechazado; se indica usar una solicitud | ✅ Aprobado |
| PF-10 | Trabajador | Solicitar un cambio que genera choque | Bloqueado por la validación previa | ✅ Aprobado |
| PF-11 | Trabajador | Solicitar liberar un turno | Solicitud pendiente y administrador notificado | ✅ Aprobado |
| PF-12 | Admin | Aprobar una solicitud de cambio | El turno se actualiza y el trabajador es notificado | ✅ Aprobado |
| PF-13 | Admin | Aprobar "liberar turno" | El turno queda como "Falta 1 persona" | ✅ Aprobado |
| PF-14 | Trabajador | Marcar entrada dentro de la ventana de 15 minutos y luego la salida | Se registran y aparecen en el dashboard | ✅ Aprobado |
| PF-15 | Admin | Revisar el historial | Aparecen todas las acciones anteriores | ✅ Aprobado |

## 3. Pruebas de usabilidad con usuarios (pendientes de ejecutar por el equipo)

Según el Objetivo Específico 2: al menos **10 usuarios de prueba**, considerando ambos perfiles.

| Tarea | Perfil | Métrica |
|---|---|---|
| Planificar una semana completa de 6 trabajadores | Administrador | Tiempo (minutos) y errores cometidos |
| Registrar la disponibilidad semanal | Trabajador | Tiempo y número de ayudas solicitadas |
| Solicitar un cambio de turno | Trabajador | Tasa de éxito sin ayuda |
| Encontrar el próximo turno | Trabajador | Tiempo hasta la respuesta |

Se aplicará una encuesta de satisfacción (escala de 1 a 5) sobre claridad, rapidez y confianza en la información.

## 4. Medición de indicadores de impacto

| Indicador | Línea base | Meta | Cómo se mide |
|---|---|---|---|
| Tiempo semanal de planificación | ≈ 5 h (encuesta diagnóstica) | ≤ 1 h (−80 %) | Cronometrar al administrador antes y después de usar el sistema |
| Incidencias por superposición de turnos | Registro manual previo | 0 durante las pruebas | Contador de choques en el dashboard e historial |
| Transparencia percibida | Encuesta inicial | Mejora en la encuesta final | Encuesta a los trabajadores |
