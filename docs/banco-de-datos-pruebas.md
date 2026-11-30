# Banco de Datos para Pruebas Funcionales (Copiar y Pegar)

> **Sistema de Gestión Bibliotecaria (SGB)**  
> Datos listos para copiar y pegar en los formularios de la aplicación durante la demostración o prueba de funcionamiento.  
> Ningún identificador nuevo colisiona con los registros precargados en `app/db/seeder.sql`.

---

## 1. Inicio de Sesión (`login.php`)

| Caso de prueba | Correo o No. Empleado | Contraseña | Resultado esperado |
|---|---|---|---|
| **Acceso Administrador** | `admin@biblioteca.local` | `Admin123!` | Inicia sesión y redirige al Dashboard |
| **Acceso por No. Empleado** | `EMP-002` | `Admin123!` | Inicia sesión como Lic. Elena Morales Ríos |
| **Cuenta Inactiva (negativo)** | `EMP-005` | `Admin123!` | Rechaza el acceso (credenciales inválidas / inactiva) |

---

## 2. Bibliotecarios (`librarians.php`)

### Registro nuevo 1 (Activo)
- **Número de empleado:** `EMP-007`
- **Nombre completo:** `Lic. Fernanda Navarro Ruiz`
- **Correo institucional:** `fernanda.navarro@biblioteca.local`
- **Contraseña:** `Biblio2026!`
- **Confirmar contraseña:** `Biblio2026!`

### Registro nuevo 2 (Activo)
- **Número de empleado:** `EMP-008`
- **Nombre completo:** `Mtro. Luis Alberto Domínguez`
- **Correo institucional:** `luis.dominguez@biblioteca.local`
- **Contraseña:** `Biblio2026!`
- **Confirmar contraseña:** `Biblio2026!`

---

## 3. Padrón de Usuarios (`users.php`)

### Usuario nuevo 1 — Alumno
- **Tipo de usuario:** `Alumno`
- **Matrícula / No. empleado:** `20260101`
- **Nombre completo:** `Mariana Guadalupe Silva Ortiz`
- **Correo electrónico:** `m.silva@uni.mx`
- **Teléfono:** `55 8120 4490`

### Usuario nuevo 2 — Alumno (sin teléfono)
- **Tipo de usuario:** `Alumno`
- **Matrícula / No. empleado:** `20260102`
- **Nombre completo:** `Ángel Gabriel Herrera Paredes`
- **Correo electrónico:** `a.herrera@uni.mx`
- **Teléfono:** *(dejar vacío)*

### Usuario nuevo 3 — Docente
- **Tipo de usuario:** `Docente`
- **Matrícula / No. empleado:** `DOC-1120`
- **Nombre completo:** `Dra. Beatriz Elena Mendoza Castro`
- **Correo electrónico:** `b.mendoza@uni.mx`
- **Teléfono:** `55 9340 1188`

---

## 4. Catálogo de Libros y Ejemplares (`catalog.php`)

### Libro nuevo 1 (Bases de Datos)
- **Título:** `SQL Antipatterns: Cómo evitar errores en bases de datos`
- **ISBN:** `9781934356555`
- **Año de publicación:** `2010`
- **Autor:** `Alan Beaulieu` *(seleccionar del listado)*
- **Categoría:** `Bases de Datos` *(seleccionar del listado)*
- **Editorial:** `Pragmatic Bookshelf`

**Ejemplares para agregar al Libro 1:**

| Código de inventario | Ubicación estante | Conservación | Disponibilidad |
|---|---|---|---|
| `EJ-2026-00126` | `Estante C-04` | `Excelente` | `Disponible` |
| `EJ-2026-00127` | `Estante C-04` | `Bueno` | `Disponible` |

### Libro nuevo 2 (Ingeniería de Software)
- **Título:** `Implementación de patrones de diseño empresarial`
- **ISBN:** `9780321127426`
- **Año de publicación:** `2002`
- **Autor:** `Martin Fowler` *(seleccionar del listado)*
- **Categoría:** `Ingeniería de Software` *(seleccionar del listado)*
- **Editorial:** `Addison-Wesley`

**Ejemplares para agregar al Libro 2:**

| Código de inventario | Ubicación estante | Conservación | Disponibilidad |
|---|---|---|---|
| `EJ-2026-00128` | `Estante B-05` | `Bueno` | `Disponible` |
| `EJ-2026-00129` | `Estante B-05` | `Regular` | `En Mantenimiento` |

### Libro nuevo 3 (Literatura Universal)
- **Título:** `La sombra del viento`
- **ISBN:** `9788408163381`
- **Año de publicación:** `2001`
- **Autor:** `Gabriel García Márquez` *(o cualquier autor disponible)*
- **Categoría:** `Literatura Universal`
- **Editorial:** `Planeta`

**Ejemplar para agregar al Libro 3:**
- **Código de inventario:** `EJ-2026-00130`
- **Ubicación estante:** `Estante E-06`
- **Estado de conservación:** `Excelente`
- **Disponibilidad:** `Disponible`

---

## 5. Circulación: Préstamos y Devoluciones (`circulation.php`)

### A. Préstamos exitosos (flujo normal)

| Perfil | Matrícula / No. Emp. | Ejemplar disponible | Resultado esperado |
|---|---|---|---|
| **Alumno sin adeudos** | `20250178` | `EJ-2026-00004` | Préstamo a 7 días, ejemplar pasa a `Prestado` |
| **Docente sin adeudos** | `DOC-1089` | `EJ-2026-00008` | Préstamo a 14 días, ejemplar pasa a `Prestado` |
| **Usuario recién creado** | `20260101` | `EJ-2026-00126` | Préstamo del libro recién dado de alta |

### B. Pruebas de Reglas de Negocio (validaciones y bloqueos)

| Regla a probar | Matrícula / No. Emp. | Ejemplar | Resultado esperado |
|---|---|---|---|
| **RN-03: Límite de 3 libros** | `20240112` | `EJ-2026-00006` | Bloquea por haber alcanzado cuota `3/3` |
| **RN-04: Multa pendiente** | `20230945` | `EJ-2026-00006` | Usuario `Bloqueado` por multa pendiente |
| **RN-04: Préstamo vencido** | `20240289` | `EJ-2026-00006` | Usuario `Bloqueado` por préstamo vencido |
| **Cuenta Suspendida** | `20220874` | `EJ-2026-00006` | Usuario `Suspendido`, no elegible |
| **Cuenta en Baja** | `20200891` | `EJ-2026-00006` | Usuario en `Baja`, no elegible |
| **RN-02: Ejemplar no disponible** | `20250178` | `EJ-2026-00020` | Rechaza por estar `En Mantenimiento` |

### C. Devoluciones (pestaña Devoluciones)

| Escenario | Código de inventario a buscar | Condición al recibir | Resultado esperado |
|---|---|---|---|
| **Devolución en tiempo** | `EJ-2026-00060` | `Normal` | Cierra préstamo, $0.00 MXN de multa, ejemplar `Disponible` |
| **Devolución con daño** | `EJ-2026-00085` | `Dañado` | Cierra préstamo, ejemplar pasa a `En Mantenimiento` |
| **Devolución tardía (genera multa)** | `EJ-2026-00044` | `Normal` | Cierra préstamo y genera multa automática a `$15.00 MXN/día` |

---

## 6. Sanciones y Multas (`fines.php`)

| Escenario | Texto a buscar en filtro | Acción recomendada | Resultado esperado |
|---|---|---|---|
| **Cobro con desbloqueo automático** | `20230945` | `Cobrar` | Multa pasa a `Pagada` y Emiliano Cruz Morales queda `Habilitado` |
| **Condonación con desbloqueo** | `20221560` | `Condonar` | Multa pasa a `Condonada` y Renata Aguilar Ponce queda `Habilitado` |
| **Cobro parcial (sigue bloqueado)** | `20250034` | `Cobrar` | Multa pasa a `Pagada`, pero Sebastián Reyes sigue `Bloqueado` por préstamo vencido |
| **Cobro de usuario suspendido** | `20220874` | `Cobrar` | Multa pasa a `Pagada`; cuenta mantiene estado `Suspendido` |
