# ☕ TurnosCafé

**Sistema web de gestión visual de turnos part-time para cafeterías.**
Prototipo funcional desarrollado como Proyecto de Especialidad (TPE401) de Ingeniería en Informática, AIEP. Caso piloto: **Café OKUS**.

![Calendario semanal](docs/capturas/03_calendario.png)

## Problema que resuelve

En cafeterías pequeñas los turnos se coordinan con planillas, cuadernos o grupos de WhatsApp. Esto produce choques de horario y cambios que no quedan registrados, y la planificación manual le toma al administrador entre 4 y 6 horas semanales. TurnosCafé centraliza la disponibilidad del equipo, la asignación en un calendario visual, la validación automática de conflictos y las solicitudes de cambio.

## Funcionalidades

| Perfil | Módulo | Descripción |
|---|---|---|
| Ambos | Inicio de sesión por rol | Autenticación con contraseña cifrada (`password_hash`), sesión segura y protección CSRF |
| Administrador | Dashboard | Turnos cubiertos, horas planificadas, solicitudes pendientes, choques, cobertura por día y asistencia de hoy |
| Administrador | Calendario semanal | Arrastrar y soltar trabajadores o turnos, validación en tiempo real, borradores y botón **Publicar horario** |
| Administrador | Trabajadores | Agregar, editar, desactivar y definir jornada máxima semanal part-time |
| Administrador | Disponibilidad | Grilla de disponibilidad del equipo por semana |
| Administrador | Solicitudes de cambio | Comparación antes/después, pre-validación de choques, aprobar o rechazar con comentario |
| Administrador | Asistencia e historial | Marcajes por turno (a tiempo, atraso, ausente) y trazabilidad de cada modificación |
| Trabajador (móvil) | Mis turnos | Próximo turno, semana, horas acumuladas y botón **Marcar entrada/salida** (se habilita 15 minutos antes) |
| Trabajador (móvil) | Mi disponibilidad | Grilla de 7 días × 3 franjas (mañana 08–12, tarde 12–16, noche 16–20) con plazo semanal |
| Trabajador (móvil) | Solicitar cambio | Cambiar fecha u horario, o liberar el turno, con validación previa |
| Ambos | Notificaciones | Avisos en la plataforma al publicar, modificar o resolver solicitudes |

### Reglas de validación (proceso crítico)

| Regla | Resultado |
|---|---|
| Choque con otro turno del mismo trabajador | 🟥 **Error**: no se puede guardar |
| Hora de término ≤ hora de inicio, o trabajador inactivo | 🟥 **Error** |
| Turno fuera de la disponibilidad informada | 🟨 **Advertencia**: el administrador decide |
| Supera la jornada máxima semanal part-time | 🟨 **Advertencia** |
| Dentro de la disponibilidad | 🟩 **OK** |

La lógica está en [`src/ShiftValidator.php`](src/ShiftValidator.php) y tiene pruebas unitarias en [`tests/`](tests/).

## Tecnologías

- **Backend:** PHP 8.1+ (sin framework, patrón front controller y controladores)
- **Frontend:** HTML5, CSS3 responsivo y JavaScript (Fetch API y drag and drop nativo)
- **Base de datos:** MySQL 8 / MariaDB (también SQLite para una demo local)
- **Control de versiones:** Git y GitHub (con GitHub Actions para ejecutar las pruebas)
- **Prototipado:** Figma y Canva

## Estructura del repositorio

```
turnoscafe/
├── config/            Configuración (config.example.php → config.php)
├── database/          Esquemas MySQL y SQLite, instalador y datos de ejemplo
├── docs/              Casos de uso, modelo de datos, clases, plan de pruebas y capturas
├── public/            Raíz web: index.php (front controller), CSS y JS
├── src/               Núcleo: Database, Auth, ShiftValidator, ShiftService y Controllers
├── tests/             Pruebas unitarias del motor de validación
└── views/             Plantillas PHP (admin, worker y layouts)
```

## Instalación

### Opción A: demo rápida con SQLite (sin servidor de base de datos)

```bash
git clone https://github.com/<usuario>/turnoscafe.git
cd turnoscafe
cp config/config.example.php config/config.php
# En config/config.php cambia 'driver' => 'mysql' por 'driver' => 'sqlite'
php database/install.php
php -S localhost:8000 -t public
```

Luego abre <http://localhost:8000>.

### Opción B: MySQL (XAMPP, Laragon o hosting)

1. Crea la base de datos y el usuario:
   ```sql
   CREATE DATABASE turnoscafe CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'turnoscafe'@'localhost' IDENTIFIED BY 'tu_clave';
   GRANT ALL PRIVILEGES ON turnoscafe.* TO 'turnoscafe'@'localhost';
   ```
2. Copia `config/config.example.php` como `config/config.php` y completa los datos de conexión.
3. Ejecuta `php database/install.php`. Usa `--fresh` para reiniciar o `--no-seed` para no cargar datos de ejemplo.
4. Apunta el servidor web (Apache o Nginx) a la carpeta `public/`. En XAMPP, abre `http://localhost/turnoscafe/public/`.

### Usuarios de prueba (Café OKUS)

| Perfil | Correo | Contraseña |
|---|---|---|
| Administradora | `admin@cafeokus.cl` | `Admin123!` |
| Trabajador | `diego@cafeokus.cl` | `Turnos123!` |
| Trabajadores | `valentina@`, `camila@`, `matias@`, `javiera@`, `tomas@cafeokus.cl` | `Turnos123!` |

Los datos de ejemplo se generan para la semana actual (publicada) y la siguiente (en borrador).

## Pruebas

```bash
php tests/run.php
```

El detalle de los casos unitarios y funcionales está en [`docs/plan-de-pruebas.md`](docs/plan-de-pruebas.md).

## Seguridad y normativa

- Contraseñas con `password_hash` (bcrypt), consultas preparadas (PDO) y salida escapada contra XSS.
- Token CSRF en todos los formularios y llamadas a la API.
- Control de acceso por rol y límite de intentos de inicio de sesión.
- Solo se guardan los datos personales mínimos necesarios (Ley 19.628).
- Las reglas de jornada part-time se apoyan en el Código del Trabajo (máximo semanal configurable por trabajador).

## Alcance y proyección

**Fuera del alcance del prototipo:** asignación automática con algoritmos o IA, intercambio de turnos sin aprobación, integración con POS o remuneraciones, y hardware biométrico.

**Proyección:** notificaciones push y por correo, reportes de cobertura, asignación asistida y gestión de varias sucursales.

## Documentación

- [Casos de uso](docs/casos-de-uso.md)
- [Modelo de datos y diccionario de datos](docs/modelo-datos.md)
- [Diagrama de clases](docs/diagrama-clases.md)
- [Plan de pruebas](docs/plan-de-pruebas.md)
- [Capturas de pantalla](docs/capturas/)

## Equipo

| Integrante | Rol |
|---|---|
| José Cristian Alejandro Vera Clavero | Analista / Project Manager |
| Juan Fabián Fuentealba Olea | Arquitecto de software (BD y UML) |
| Petar Mateo Kuzmanic Núñez | Desarrollador backend |
| Keyla José Pérez Ramos | Desarrolladora frontend y documentación |
| Javier Sebastián Alegría Contreras | QA / Tester |

Docente: Gabriela Peñaloza · Taller de Proyecto de Especialidad (TPE401) · AIEP · 2026
