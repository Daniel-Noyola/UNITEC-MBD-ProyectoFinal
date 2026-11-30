# Entregable 6: Pruebas de Funcionamiento

> **Materia:** Modelos de Bases de Datos  
> **Proyecto:** Sistema de Gestión Bibliotecaria  
> **Entregable:** 6 — Pruebas de Funcionamiento y Evidencias del Sistema  
> **Fecha:** Noviembre 2026  

---

## Índice

1. [Entorno de Ejecución y Verificación Inicial de Base de Datos](#1-entorno-de-ejecución-y-verificación-inicial-de-base-de-datos)
2. [Matriz Resumen de Casos de Prueba Ejecutados](#2-matriz-resumen-de-casos-de-prueba-ejecutados)
3. [Evidencias Funcionales por Módulo (CRUD y Flujos Operativos)](#3-evidencias-funcionales-por-módulo-crud-y-flujos-operativos)
   - [3.1 Inicio de Sesión y Control de Acceso (`login.php`)](#31-inicio-de-sesión-y-control-de-acceso-loginphp)
   - [3.2 Dashboard y Monitoreo Operativo (`dashboard.php`)](#32-dashboard-y-monitoreo-operativo-dashboardphp)
   - [3.3 Catálogo Bibliográfico y Ejemplares (`catalog.php`)](#33-catálogo-bibliográfico-y-ejemplares-catalogphp)
   - [3.4 Padrón de Usuarios y Solvencia (`users.php`)](#34-padrón-de-usuarios-y-solvencia-usersphp)
   - [3.5 Circulación: Préstamos y Devoluciones (`circulation.php`)](#35-circulación-préstamos-y-devoluciones-circulationphp)
   - [3.6 Sanciones y Multas (`fines.php`)](#36-sanciones-y-multas-finesphp)
   - [3.7 Reportes Operativos y Analítica (`reports.php`)](#37-reportes-operativos-y-analítica-reportsphp)
   - [3.8 Administración de Bibliotecarios (`librarians.php`)](#38-administración-de-bibliotecarios-librariansphp)
4. [Validación de Integridad en Nivel Base de Datos (`UNIQUE`, `CHECK`, `FK`)](#4-validación-de-integridad-en-nivel-base-de-datos-unique-check-fk)
5. [Consultas Relacionales Complejas con `JOIN` (Mínimo 5 Requeridas)](#5-consultas-relacionales-complejas-con-join-mínimo-5-requeridas)
6. [Estado Final de la Base de Datos y Conclusiones](#6-estado-final-de-la-base-de-datos-y-conclusiones)

---

## 1. Entorno de Ejecución y Verificación Inicial de Base de Datos

Las pruebas de funcionamiento se ejecutaron directamente contra la base de datos relacional `biblioteca_db` en Tercera Forma Normal (3FN) y la aplicación web servida localmente sobre `http://127.0.0.1:8000`:

| Componente | Versión / Configuración Verificada |
|---|---|
| **Lenguaje Backend** | PHP `8.5.0` con extensión `PDO_MySQL` (`ATTR_EMULATE_PREPARES => false`) |
| **Motor de Base de Datos** | MySQL `9.5.0` (`InnoDB`, cotejamiento `utf8mb4_unicode_ci`) |
| **Base de Datos** | `biblioteca_db` (**9 tablas**: `autores`, `bibliotecarios`, `categorias`, `ejemplares`, `libros`, `multas`, `prestamos`, `tipos_usuario`, `usuarios`) |
| **Servidor Web de Prueba** | Servidor embebido local (`http://127.0.0.1:8000`) |
| **Navegador de Evidencias** | Microsoft Edge Headless (`1440x900` px) |
| **Regla de Mora Vigente** | `FINE_RATE_PER_DAY = $15.00 MXN/día` (`app/db/connection.php`) |

Conteo base de registros verificado antes de iniciar el recorrido CRUD:

| Tabla (3FN) | Registros Iniciales |
|---|---|
| `tipos_usuario` | 2 |
| `usuarios` | 20 |
| `bibliotecarios` | 6 |
| `autores` | 48 |
| `categorias` | 8 |
| `libros` | 50 |
| `ejemplares` | 125 |
| `prestamos` | 88 |
| `multas` | 26 |

---

## 2. Matriz Resumen de Casos de Prueba Ejecutados

Se ejecutaron **25 casos de prueba** (funcionales positivos, reglas de negocio negativas y restricciones de integridad en motor SQL) utilizando el banco de datos sin colisiones documentado en `docs/banco-de-datos-pruebas.md`:

| ID | Módulo / Capa | Caso de Prueba | Regla / RF | Datos de Entrada | Resultado Obtenido | Estado |
|---|---|---|---|---|---|---|
| **CP-01** | Autenticación | Acceso válido por correo | RN-07, RF-11 | `admin@biblioteca.local` / `Admin123!` | Autenticación exitosa (`id=1`, `Activo`), redirige a Dashboard | Aprobado |
| **CP-02** | Autenticación | Acceso válido por No. Empleado | RN-07, RF-11 | `EMP-002` / `Admin123!` | Autenticación exitosa como `Lic. Elena Morales Ríos` | Aprobado |
| **CP-03** | Autenticación | Rechazo de cuenta inactiva | RN-07 | `EMP-005` / `Admin123!` | Acceso denegado (`estado = 'Inactivo'`) | Aprobado |
| **CP-04** | Bibliotecarios | Alta, lectura, edición y estado lógico | RF-11 | `EMP-007` (`Lic. Fernanda Navarro Ruiz`) | Creado (`id=7`), editado, alternado `Inactivo` → `Activo` | Aprobado |
| **CP-05** | Usuarios | Alta Alumno y Docente + edición | RF-04, RF-05 | `20260101` (Alumno), `DOC-1120` (Docente) | Creados (`id=21`, `id=22`), teléfono actualizado, solvencia `Habilitado` | Aprobado |
| **CP-06** | Usuarios | Suspensión y reactivación lógica | RF-04 | `DOC-1120` (`Suspendido` → `Activo`) | Cambio de estado persistido correctamente | Aprobado |
| **CP-07** | Catálogo | Alta y edición de obra + 2 ejemplares | RF-01, RF-02 | ISBN `9781934356555`, `EJ-2026-00126`, `EJ-2026-00127` | Libro `id=51` creado, 2 copias (`126`, `127`) y estante `Estante C-05` actualizado | Aprobado |
| **CP-08** | Catálogo | Detección de duplicidad ISBN / Código | RN-01, RN-02 | ISBN `9781934356555`, `EJ-2026-00126` | Validación previa en repositorio detecta existencia (`true`) | Aprobado |
| **CP-09** | Circulación | Préstamo exitoso a Alumno nuevo | RF-06, RN-03 | Usuario `20260101` + `EJ-2026-00126` | Préstamo `#128` creado a 7 días (`2026-12-07`), copia pasa a `Prestado` | Aprobado |
| **CP-10** | Circulación | Préstamo exitoso a Docente | RF-06, RN-03 | Usuario `DOC-1089` + `EJ-2026-00008` | Préstamo `#129` creado a 14 días (`2026-12-14`) | Aprobado |
| **CP-11** | Circulación | Bloqueo por límite de 3 libros (negativo) | RN-03 | Usuario `20240112` + `EJ-2026-00006` | Rechazado: límite máximo de `3` ejemplares simultáneos | Aprobado |
| **CP-12** | Circulación | Bloqueo por multa pendiente (negativo) | RN-04 | Usuario `20230945` + `EJ-2026-00006` | Rechazado: multas pendientes por `$60.00 MXN` | Aprobado |
| **CP-13** | Circulación | Bloqueo por préstamo vencido (negativo) | RN-04 | Usuario `20240289` + `EJ-2026-00006` | Rechazado: `1 préstamo vencido` | Aprobado |
| **CP-14** | Circulación | Bloqueo por cuenta Suspendida / Baja | RF-05, RN-04 | `20220874` (`Suspendido`), `20200891` (`Baja`) | Rechazados con mensaje específico de estado administrativo | Aprobado |
| **CP-15** | Circulación | Rechazo de ejemplar en mantenimiento | RN-02 | `20250178` + `EJ-2026-00020` | Rechazado: estado actual `En Mantenimiento` | Aprobado |
| **CP-16** | Circulación | Devolución en tiempo | RF-07 | `EJ-2026-00060` (Préstamo `#87`, `normal`) | Cerrado con `0` días de retraso, `$0.00 MXN`, copia `Disponible` | Aprobado |
| **CP-17** | Circulación | Devolución con daño físico | RF-07, RN-02 | `EJ-2026-00085` (Préstamo `#85`, `damaged`) | Copia pasa a `En Mantenimiento` y conservación `Dañado` | Aprobado |
| **CP-18** | Circulación | Devolución tardía con multa automática | RF-08, RN-05 | `EJ-2026-00044` (Préstamo `#75`, vence `2026-11-22`) | `8` días de retraso × `$15.00` = multa `#ML-2026-0032` por `$120.00 MXN` | Aprobado |
| **CP-19** | Multas | Cobro con desbloqueo automático | RF-09, RN-04 | `20230945` (Multa `#ML-2026-0022`, `$60.00`) | Pasa a `Pagada`; `user_unlocked = true` (`Habilitado`) | Aprobado |
| **CP-20** | Multas | Condonación con desbloqueo automático | RF-09, RN-06 | `20221560` (Multa `#ML-2026-0025`, `$45.00`) | Pasa a `Condonada`; `user_unlocked = true` (`Habilitado`) | Aprobado |
| **CP-21** | Multas | Cobro parcial manteniendo bloqueo | RF-09, RN-04 | `20250034` (Multa `#ML-2026-0023`, `$75.00`) | Pasa a `Pagada`; sigue `Bloqueado` (`1` préstamo vencido) | Aprobado |
| **CP-22** | Multas | Rechazo de doble cobro (negativo) | RN-06 | Reintento sobre `#ML-2026-0022` | Rechazado: la multa ya se encuentra en estado `Pagada` | Aprobado |
| **CP-23** | Motor MySQL | Restricción `UNIQUE` en `libros.isbn` | RN-01 | `INSERT` ISBN `'9781934356555'` | `SQLSTATE[23000] / 1062 Duplicate entry` | Aprobado |
| **CP-24** | Motor MySQL | Restricciones `CHECK` en `libros` y `usuarios` | Integridad BD | `anio_publicacion = 900`, `correo = 'sin-arroba'` | `SQLSTATE[HY000] / 3819 Check constraint violated` | Aprobado |
| **CP-25** | Motor MySQL | Restricción `FOREIGN KEY` en `ejemplares` | Integridad BD | `INSERT` con `libro_id = 999999` | `SQLSTATE[23000] / 1452 Cannot add or update a child row` | Aprobado |

---

## 3. Evidencias Funcionales por Módulo (CRUD y Flujos Operativos)

### 3.1 Inicio de Sesión y Control de Acceso (`login.php`)

Se comprobó el acceso mediante correo (`admin@biblioteca.local`) y número de empleado (`EMP-002`), así como el bloqueo de acceso a cuentas inactivas (`EMP-005`). La vista muestra el estado general del acervo antes de iniciar turno.

![Figura 1: Pantalla de Inicio de Sesión para Bibliotecarios y resumen inicial del acervo](word/assets/evidencias/01_login.png)

### 3.2 Dashboard y Monitoreo Operativo (`dashboard.php`)

Al iniciar sesión, el Dashboard consolida los indicadores en vivo en el corte mensual (`range=mes`): **14** préstamos activos (`+36 este mes`), **2** vencimientos del día, **7** usuarios en mora, recaudación de **$345.00 MXN** con **$570.00 MXN** pendientes, gráfica mixta de flujo de circulación, dona de disponibilidad (`79.5% disponible`, 127 ejemplares totales), barra de salud física, tabla de préstamos prioritarios y gráfica de demanda por categoría.

![Figura 2: Dashboard y Monitoreo Operativo con KPIs clicables y gráficas ApexCharts](word/assets/evidencias/02_dashboard.png)

### 3.3 Catálogo Bibliográfico y Ejemplares (`catalog.php`)

Se dio de alta la obra *"SQL Antipatterns: Cómo evitar errores en bases de datos"* (`ISBN 9781934356555`, año `2010`, autor `Alan Beaulieu`, categoría `Bases de Datos`) junto con dos copias físicas (`EJ-2026-00126` y `EJ-2026-00127`), verificando también la actualización de la ubicación de estante de `EJ-2026-00127` a `Estante C-05` y la salida en préstamo de `EJ-2026-00126` (`1 / 2 disponibles`).

![Figura 3: Catálogo Bibliográfico mostrando la obra creada y su ficha lateral de ejemplares](word/assets/evidencias/03_catalog_crud.png)

### 3.4 Padrón de Usuarios y Solvencia (`users.php`)

Se registraron los usuarios `20260101` (*Mariana Guadalupe Silva Ortiz*, Alumno) y `DOC-1120` (*Dra. Beatriz Elena Mendoza Castro*, Docente), verificando la edición del teléfono a `55 8120 4499`, la alternancia de estado administrativo (`Suspendido` → `Activo`) y el cálculo en vivo de su ficha de solvencia con `1 / 3` libros en uso.

![Figura 4: Padrón de Usuarios y dictamen de solvencia de la alumna recién registrada](word/assets/evidencias/04_users_solvency.png)

### 3.5 Circulación: Préstamos y Devoluciones (`circulation.php`)

En el mostrador de préstamos se validó la emisión de nuevos préstamos con cálculo automático de fecha límite (`7` días para Alumno y `14` días para Docente), así como todos los bloqueos de elegibilidad (`RN-02`, `RN-03`, `RN-04` y estados `Suspendido`/`Baja`).

![Figura 5: Mostrador de Circulación mostrando la verificación de cuota y solvencia del usuario 20260101](word/assets/evidencias/05_circulation_loan.png)

En la pestaña de devoluciones se verificaron los tres escenarios previstos: devolución puntual (`EJ-2026-00060` → `Disponible`), devolución con daño (`EJ-2026-00085` → `En Mantenimiento` y `Dañado`) y devolución con **8 días de retraso** (`EJ-2026-00044`, fecha límite `2026-11-22`), la cual generó automáticamente la multa `#ML-2026-0032` por **$120.00 MXN** (`8 × $15.00 MXN`).

![Figura 6: Pestaña de Devoluciones con la cola de préstamos activos priorizada por fecha límite](word/assets/evidencias/06_circulation_return.png)

### 3.6 Sanciones y Multas (`fines.php`)

Se procesó el cobro de `#ML-2026-0022` (`$60.00 MXN`, desbloqueando automáticamente a `20230945`), la condonación de `#ML-2026-0025` (`$45.00 MXN`, desbloqueando a `20221560`) y el cobro de `#ML-2026-0023` (`$75.00 MXN`, manteniendo bloqueado a `20250034` por conservar 1 préstamo vencido activo), comprobando además que ninguna multa se elimina físicamente (`RN-06`).

![Figura 7: Módulo de Sanciones y Multas con indicadores financieros y tendencia mensual en ApexCharts](word/assets/evidencias/07_fines_management.png)

### 3.7 Reportes Operativos y Analítica (`reports.php`)

Se verificó la generación de los 4 reportes consolidados para el rango de los últimos 6 meses (`2026-05-30` a `2026-11-30`), cada uno con sus 4 mini-KPIs, gráfica principal resumen en ApexCharts y tabla detallada exportable a CSV:

1. **Circulación y Demanda:** `90` préstamos en el periodo, `45` títulos con movimiento (de `51` en catálogo), categoría líder *Bases de Datos* (`21` préstamos) y rotación global `0.71x`.

![Figura 8: Reporte de Circulación y Demanda con gráfica comparativa de préstamos vs. ejemplares disponibles](word/assets/evidencias/08_reports_circulation.png)

2. **Morosidad y Multas:** `$1,665.00 MXN` generados en `27` multas (`$15/día`), `$960.00 MXN` recaudados (`57.7%` de recuperación), `$570.00 MXN` pendientes y `$135.00 MXN` condonados.

![Figura 9: Reporte de Morosidad y Multas con evolución mensual y tasa de recuperación](word/assets/evidencias/09_reports_delinquency.png)

3. **Salud del Acervo:** `127` ejemplares físicos en `51` títulos, `101` disponibles (`79.5%`), `36` en estado `Dañado` y distribución apilada por categoría temática.

![Figura 10: Reporte de Salud del Acervo con gráfica apilada de conservación por categoría](word/assets/evidencias/10_reports_inventory.png)

4. **Operación y Usuarios:** comparativa de cumplimiento entre `Alumno` y `Docente` y desglose de préstamos emitidos, entregas a tiempo y multas gestionadas por bibliotecario.

![Figura 11: Reporte de Operación y Usuarios con carga por bibliotecario y perfiles](word/assets/evidencias/11_reports_operations.png)

### 3.8 Administración de Bibliotecarios (`librarians.php`)

Se validó el alta del bibliotecario `EMP-007` (*Lic. Fernanda Navarro Ruiz*), su edición de nombre y la alternancia lógica de estado (`Inactivo` → `Activo`), manteniéndose disponible para operar el sistema.

![Figura 12: Administración de Bibliotecarios mostrando el nuevo registro EMP-007 activo](word/assets/evidencias/12_librarians_crud.png)

---

## 4. Validación de Integridad en Nivel Base de Datos (`UNIQUE`, `CHECK`, `FK`)

Además de las validaciones en interfaz y PHP, se comprobó que el motor MySQL (`InnoDB`) rechaza de forma nativa datos inválidos o inconsistentes cuando se intenta insertar directamente contra las tablas:

| Prueba SQL (ejecutada en transacción controlada) | Restricción Probada | Código / Mensaje Real Devuelto por MySQL |
|---|---|---|
| `INSERT INTO libros (...) VALUES (..., '9781934356555', ...)` | `UNIQUE (isbn)` | `SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '9781934356555' for key 'libros.isbn'` |
| `INSERT INTO libros (...) VALUES (..., 900, ...)` | `CHECK (anio_publicacion BETWEEN 1000 AND 2100)` | `SQLSTATE[HY000]: General error: 3819 Check constraint 'libros_chk_1' is violated.` |
| `INSERT INTO usuarios (...) VALUES (..., 'sin-arroba')` | `CHECK (correo LIKE '%@%')` | `SQLSTATE[HY000]: General error: 3819 Check constraint 'usuarios_chk_1' is violated.` |
| `INSERT INTO ejemplares (libro_id, ...) VALUES (999999, ...)` | `FOREIGN KEY (libro_id) REFERENCES libros(id)` | `SQLSTATE[23000]: Integrity constraint violation: 1452 Cannot add or update a child row: a foreign key constraint fails` |

---

## 5. Consultas Relacionales Complejas con `JOIN` (Mínimo 5 Requeridas)

A continuación se documentan **6 consultas relacionales** reales ejecutadas contra `biblioteca_db`, cada una relacionando entre 3 y 6 tablas con salidas obtenidas tras el recorrido de pruebas.

### Consulta 1: Catálogo de Obras con Autor, Categoría y Disponibilidad de Ejemplares (4 tablas)

**Tablas relacionadas:** `libros`, `autores`, `categorias`, `ejemplares`.

```sql
SELECT l.id, l.titulo, a.nombre_autor, c.nombre_categoria,
       COUNT(e.id) AS total_ejemplares,
       SUM(CASE WHEN e.estado_disponibilidad = 'Disponible' THEN 1 ELSE 0 END) AS disponibles
FROM libros l
INNER JOIN autores a ON a.id = l.autor_id
INNER JOIN categorias c ON c.id = l.categoria_id
LEFT JOIN ejemplares e ON e.libro_id = l.id
GROUP BY l.id, l.titulo, a.nombre_autor, c.nombre_categoria
ORDER BY l.id DESC
LIMIT 6;
```

**Resultado real obtenido:**

| `id` | `titulo` | `nombre_autor` | `nombre_categoria` | `total_ejemplares` | `disponibles` |
|---:|---|---|---|---:|---:|
| 51 | SQL Antipatterns: Cómo evitar errores en bases de datos | Alan Beaulieu | Bases de Datos | 2 | 1 |
| 50 | Armas, gérmenes y acero | Jared Diamond | Historia y Filosofía | 2 | 1 |
| 49 | El arte de la guerra | Sun Tzu | Historia y Filosofía | 2 | 1 |
| 48 | Meditaciones | Marco Aurelio | Historia y Filosofía | 2 | 2 |
| 47 | Sapiens: De animales a dioses | Yuval Noah Harari | Historia y Filosofía | 2 | 2 |
| 46 | Empresas que sobresalen | Jim Collins | Economía y Administración | 2 | 2 |

---

### Consulta 2: Padrón de Usuarios con Perfil, Préstamos Activos y Adeudo Pendiente (4 tablas)

**Tablas relacionadas:** `usuarios`, `tipos_usuario`, `prestamos`, `multas`.

```sql
SELECT u.matricula_num_emp, u.nombre_completo, t.nombre_tipo, u.estado,
       COUNT(DISTINCT CASE WHEN p.fecha_devolucion_real IS NULL THEN p.id END) AS prestamos_activos,
       COALESCE(SUM(CASE WHEN m.estado_pago = 'Pendiente' THEN m.monto_total ELSE 0 END), 0.00) AS deuda_pendiente
FROM usuarios u
INNER JOIN tipos_usuario t ON t.id = u.tipo_id
LEFT JOIN prestamos p ON p.usuario_id = u.id
LEFT JOIN multas m ON m.prestamo_id = p.id
GROUP BY u.id, u.matricula_num_emp, u.nombre_completo, t.nombre_tipo, u.estado
ORDER BY deuda_pendiente DESC, prestamos_activos DESC
LIMIT 6;
```

**Resultado real obtenido:**

| `matricula_num_emp` | `nombre_completo` | `nombre_tipo` | `estado` | `prestamos_activos` | `deuda_pendiente` |
|---|---|---|---|---:|---:|
| `20231209` | Daniel Guerrero Chávez | Alumno | Suspendido | 0 | $135.00 |
| `20220874` | Fernanda Soto Medina | Alumno | Suspendido | 0 | $120.00 |
| `DOC-1071` | Dr. Ricardo Peña Salazar | Docente | Activo | 0 | $120.00 |
| `20210633` | Diego Vargas Mendoza | Alumno | Suspendido | 1 | $105.00 |
| `DOC-1104` | Mtro. Héctor Molina Rojas | Docente | Suspendido | 0 | $90.00 |
| `20240112` | Santiago Ramírez Ortega | Alumno | Activo | 3 | $0.00 |

---

### Consulta 3: Préstamos Prioritarios Activos para Seguimiento en Mostrador (5 tablas)

**Tablas relacionadas:** `prestamos`, `usuarios`, `tipos_usuario`, `ejemplares`, `libros`.

```sql
SELECT p.id AS prestamo_id, u.nombre_completo AS usuario, t.nombre_tipo,
       e.codigo_inventario, l.titulo, p.fecha_compromiso,
       DATEDIFF(p.fecha_compromiso, CURDATE()) AS dias_restantes
FROM prestamos p
INNER JOIN usuarios u ON u.id = p.usuario_id
INNER JOIN tipos_usuario t ON t.id = u.tipo_id
INNER JOIN ejemplares e ON e.id = p.ejemplar_id
INNER JOIN libros l ON l.id = e.libro_id
WHERE p.fecha_devolucion_real IS NULL
ORDER BY p.fecha_compromiso ASC, p.id ASC
LIMIT 6;
```

**Resultado real obtenido:**

| `prestamo_id` | `usuario` | `nombre_tipo` | `codigo_inventario` | `titulo` | `fecha_compromiso` | `dias_restantes` |
|---:|---|---|---|---|---|---:|
| 74 | Diego Vargas Mendoza | Alumno | `EJ-2026-00012` | Fundamentos de sistemas operativos | `2026-11-14` | -16 |
| 76 | Regina Flores Domínguez | Alumno | `EJ-2026-00024` | Código limpio | `2026-11-25` | -5 |
| 77 | Sebastián Reyes Delgado | Alumno | `EJ-2026-00014` | Redes de computadoras: Un enfoque descendente | `2026-11-28` | -2 |
| 78 | Mateo Hernández López | Alumno | `EJ-2026-00001` | Introducción a los algoritmos | `2026-11-30` | 0 |
| 79 | Dr. Alejandro Ruiz Navarro | Docente | `EJ-2026-00049` | Diseño de aplicaciones intensivas en datos | `2026-11-30` | 0 |
| 80 | Valeria Torres Castillo | Alumno | `EJ-2026-00029` | Patrones de diseño | `2026-12-01` | 1 |

---

### Consulta 4: Trazabilidad Completa de Multas, Ejemplares y Operador (6 tablas)

**Tablas relacionadas:** `multas`, `prestamos`, `usuarios`, `ejemplares`, `libros`, `bibliotecarios`.

```sql
SELECT m.id AS multa_id, u.matricula_num_emp, u.nombre_completo AS usuario,
       l.titulo, e.codigo_inventario, m.dias_retraso, m.monto_total,
       m.estado_pago, b.num_empleado AS operador
FROM multas m
INNER JOIN prestamos p ON p.id = m.prestamo_id
INNER JOIN usuarios u ON u.id = p.usuario_id
INNER JOIN ejemplares e ON e.id = p.ejemplar_id
INNER JOIN libros l ON l.id = e.libro_id
LEFT JOIN bibliotecarios b ON b.id = m.bibliotecario_id
ORDER BY m.id DESC
LIMIT 6;
```

**Resultado real obtenido:**

| `multa_id` | `matricula_num_emp` | `usuario` | `titulo` | `codigo_inventario` | `dias_retraso` | `monto_total` | `estado_pago` | `operador` |
|---:|---|---|---|---|---:|---:|---|---|
| 32 | `DOC-1071` | Dr. Ricardo Peña Salazar | Fundamentos de bases de datos | `EJ-2026-00044` | 8 | $120.00 | Pendiente | `EMP-001` |
| 26 | `DOC-1089` | Mtra. Patricia León Gómez | Introducción a los algoritmos | `EJ-2026-00003` | 3 | $45.00 | Pagada | `EMP-003` |
| 25 | `20221560` | Renata Aguilar Ponce | Patrones de diseño | `EJ-2026-00028` | 3 | $45.00 | Condonada | `EMP-001` |
| 24 | `20221105` | Mateo Hernández López | Diseño de aplicaciones intensivas en datos | `EJ-2026-00050` | 2 | $30.00 | Pagada | `EMP-001` |
| 23 | `20250034` | Sebastián Reyes Delgado | Cálculo: Trascendentes tempranas | `EJ-2026-00063` | 5 | $75.00 | Pagada | `EMP-001` |
| 22 | `20230945` | Emiliano Cruz Morales | Fundamentos de sistemas operativos | `EJ-2026-00010` | 4 | $60.00 | Pagada | `EMP-001` |

---

### Consulta 5: Ranking de Demanda por Título, Autor y Categoría en el Último Semestre (5 tablas)

**Tablas relacionadas:** `prestamos`, `ejemplares`, `libros`, `autores`, `categorias`.

```sql
SELECT l.titulo, a.nombre_autor, c.nombre_categoria,
       COUNT(p.id) AS total_prestamos,
       SUM(CASE WHEN p.fecha_devolucion_real IS NULL THEN 1 ELSE 0 END) AS activos
FROM prestamos p
INNER JOIN ejemplares e ON e.id = p.ejemplar_id
INNER JOIN libros l ON l.id = e.libro_id
INNER JOIN autores a ON a.id = l.autor_id
INNER JOIN categorias c ON c.id = l.categoria_id
WHERE p.fecha_salida BETWEEN '2026-05-30' AND '2026-11-30'
GROUP BY l.id, l.titulo, a.nombre_autor, c.nombre_categoria
ORDER BY total_prestamos DESC, l.titulo ASC
LIMIT 6;
```

**Resultado real obtenido:**

| `titulo` | `nombre_autor` | `nombre_categoria` | `total_prestamos` | `activos` |
|---|---|---|---:|---:|
| Código limpio | Robert C. Martin | Ingeniería de Software | 8 | 1 |
| Introducción a los algoritmos | Thomas H. Cormen | Ciencias Computacionales | 7 | 1 |
| Diseño de aplicaciones intensivas en datos | Martin Kleppmann | Bases de Datos | 6 | 1 |
| Fundamentos de bases de datos | Abraham Silberschatz | Bases de Datos | 6 | 0 |
| Fundamentos de sistemas operativos | Abraham Silberschatz | Ciencias Computacionales | 5 | 1 |
| Cien años de soledad | Gabriel García Márquez | Literatura Universal | 4 | 0 |

---

### Consulta 6: Productividad y Cumplimiento por Bibliotecario en Mostrador (2 tablas)

**Tablas relacionadas:** `bibliotecarios`, `prestamos`.

```sql
SELECT b.num_empleado, b.nombre_completo, b.estado,
       COUNT(p.id) AS prestamos_emitidos,
       SUM(CASE WHEN (p.fecha_devolucion_real IS NOT NULL AND p.fecha_devolucion_real > p.fecha_compromiso)
                  OR (p.fecha_devolucion_real IS NULL AND p.fecha_compromiso < CURDATE())
                THEN 1 ELSE 0 END) AS entregas_tardias
FROM bibliotecarios b
LEFT JOIN prestamos p ON p.bibliotecario_id = b.id
GROUP BY b.id, b.num_empleado, b.nombre_completo, b.estado
ORDER BY prestamos_emitidos DESC, b.num_empleado ASC;
```

**Resultado real obtenido:**

| `num_empleado` | `nombre_completo` | `estado` | `prestamos_emitidos` | `entregas_tardias` |
|---|---|---|---:|---:|
| `EMP-001` | Administrador de Biblioteca | Activo | 21 | 5 |
| `EMP-002` | Lic. Elena Morales Ríos | Activo | 21 | 5 |
| `EMP-003` | Mtro. Carlos Mendoza Vega | Activo | 18 | 9 |
| `EMP-004` | Lic. Sofía Paredes Luna | Activo | 16 | 6 |
| `EMP-005` | Lic. Jorge Castillo Navarro | Inactivo | 7 | 2 |
| `EMP-006` | Lic. Mariana Silva Herrera | Inactivo | 7 | 3 |
| `EMP-007` | Lic. Fernanda Navarro Ruiz | Activo | 0 | 0 |

---

## 6. Estado Final de la Base de Datos y Conclusiones

Tras concluir todas las pruebas funcionales, los registros generados permanecen persistidos en `biblioteca_db` con la siguiente evolución de conteos respecto al estado inicial:

| Tabla (3FN) | Inicial | Final | Variación |
|---|---:|---:|---|
| `autores` | 48 | 48 | Sin cambios (catálogo base) |
| `categorias` | 8 | 8 | Sin cambios (catálogo base) |
| `tipos_usuario` | 2 | 2 | Sin cambios (políticas RN-03) |
| `bibliotecarios` | 6 | 7 | +1 (`EMP-007`) |
| `usuarios` | 20 | 22 | +2 (`20260101`, `DOC-1120`) |
| `libros` | 50 | 51 | +1 (`9781934356555`) |
| `ejemplares` | 125 | 127 | +2 (`EJ-2026-00126`, `EJ-2026-00127`) |
| `prestamos` | 88 | 90 | +2 préstamos nuevos (`#128`, `#129`) y 3 devoluciones cerradas |
| `multas` | 26 | 27 | +1 multa generada (`#ML-2026-0032`), 2 cobradas y 1 condonada |

### Conclusiones de Validación

1. **Integridad estructural y 3FN comprobada:** Las 9 tablas en MySQL aplicaron correctamente las restricciones `PK`, `FK`, `UNIQUE` y `CHECK`, bloqueando cualquier intento de inconsistencia incluso fuera de la interfaz web.
2. **Reglas de negocio operativas (RN-01 a RN-07):** El sistema garantizó límites diferenciados (`3/7` días en Alumnos vs. `5/14` en Docentes), bloqueo automático ante mora o deuda pendiente, desbloqueo inmediato solo cuando no restan adeudos ni vencimientos, cálculo automático de multas a `$15.00 MXN/día` y trazabilidad contable completa de bibliotecarios.
3. **Consultas relacionales y monitoreo operativo:** Todas las pantallas de monitoreo (`dashboard.php`, `reports.php` y `fines.php`) y las 6 consultas complejas con `JOIN` reflejaron en tiempo real las transacciones ejecutadas durante la sesión de pruebas.
