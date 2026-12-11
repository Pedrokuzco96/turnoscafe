# Diagrama de clases

```mermaid
classDiagram
    direction LR

    class Database {
        <<static>>
        -PDO pdo
        -string driver
        +connect(array db) PDO
        +all(sql, params) array
        +one(sql, params) array
        +value(sql, params) mixed
        +exec(sql, params) int
        +lastId() int
    }

    class Auth {
        <<static>>
        +attempt(email, password, role) bool
        +user() array
        +id() int
        +require(role) array
        +logout() void
    }

    class ShiftValidator {
        <<static>>
        +SLOTS
        +validate(shift, worker, sameDayShifts, availableSlots, otherWeekHours) array
        +overlaps(aStart, aEnd, bStart, bEnd) bool
        +coveredBySlots(start, end, slots) bool
        +hoursBetween(start, end) float
        +toMinutes(hhmm) int
    }

    class ShiftService {
        <<static>>
        +check(shift) array
        +save(data, actorId) array
        +publishWeek(weekStart, actorId) int
    }

    class AuthController {
        +showLogin()
        +login()
        +logout()
    }

    class AdminController {
        +dashboard()
        +calendar()
        +publish()
        +workers()
        +saveWorker()
        +toggleWorker()
        +availability()
        +requests()
        +resolveRequest()
        +attendance()
        +history()
    }

    class WorkerController {
        +shifts()
        +attendance()
        +availability()
        +saveAvailability()
        +requestForm()
        +createRequest()
        +requests()
        +notifications()
    }

    class ApiController {
        +validateShift()
        +saveShift()
        +deleteShift()
        +validateRequest()
    }

    ShiftService ..> ShiftValidator : aplica reglas
    ShiftService ..> Database
    Auth ..> Database
    AdminController ..> ShiftService
    AdminController ..> Auth
    WorkerController ..> ShiftService
    WorkerController ..> Auth
    ApiController ..> ShiftService
    AuthController ..> Auth
```

## Arquitectura

```mermaid
flowchart LR
    B[Navegador<br/>PC o celular] -- HTTP --> I[public/index.php<br/>Front controller + router]
    I --> C[Controllers]
    C --> S[ShiftService]
    S --> V[ShiftValidator<br/>reglas de negocio]
    C --> VW[views/*.php]
    S --> D[(MySQL)]
    C --> D
    B -- fetch JSON --> I
```

- **Front controller** (`public/index.php`): recibe todas las peticiones, verifica el token CSRF en los POST y despacha la ruta.
- **Controllers:** coordinan cada caso de uso y aplican el control de acceso por rol.
- **ShiftService / ShiftValidator:** separan el acceso a datos de las reglas puras, lo que permite probar la validación sin base de datos.
- **Views:** plantillas PHP con salida escapada (`e()`).
