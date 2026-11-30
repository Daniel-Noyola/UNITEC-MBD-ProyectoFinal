# Sistema de Gestión Bibliotecaria (SGB)

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-3FN%20(9%20tablas)-4479A1?style=flat-square&logo=mysql&logoColor=white)
![HTML5 & CSS3](https://img.shields.io/badge/Frontend-HTML5%20%2B%20CSS3%20Puro-E34F26?style=flat-square&logo=html5&logoColor=white)
![ApexCharts](https://img.shields.io/badge/Gr%C3%A1ficas-ApexCharts%20CDN-0F766E?style=flat-square)

Aplicación web para la administración integral de una biblioteca universitaria: gestión del catálogo bibliográfico y ejemplares físicos, padrón de usuarios con validación automática de solvencia, mostrador de préstamos y devoluciones, control de sanciones económicas, monitoreo operativo en tiempo real y reportería analítica exportable.

El proyecto parte de una base de datos relacional normalizada formalmente en **Tercera Forma Normal (3FN)** (`biblioteca_db`) acompañada de una interfaz web modular en PHP puro y PDO sin dependencias de frameworks pesados ni compiladores frontend.

---

## Tabla de contenidos

- [Características y módulos](#características-y-módulos)
- [Arquitectura y stack tecnológico](#arquitectura-y-stack-tecnológico)
- [Estructura del proyecto](#estructura-del-proyecto)
- [Modelo de base de datos y reglas de negocio](#modelo-de-base-de-datos-y-reglas-de-negocio)
- [Instalación y ejecución local](#instalación-y-ejecución-local)
- [Acceso y datos de prueba](#acceso-y-datos-de-prueba)
- [Documentación y entregables](#documentación-y-entregables)

---

## Características y módulos

El sistema cuenta con **8 pantallas operativas** protegidas mediante autenticación de bibliotecarios activos (`app/pages/`):

| Módulo | Ruta | Funcionalidad principal |
|---|---|---|
| **Inicio de Sesión** | `app/pages/login.php` | Autenticación por correo o número de empleado (`password_hash`) con resumen del acervo. |
| **Dashboard Operativo** | `app/pages/dashboard.php` | Pulso diario de mostrador, KPIs clicables, flujo de circulación (préstamos, devoluciones y retrasos), salud del acervo y demanda por categoría. |
| **Circulación** | `app/pages/circulation.php` | Registro transaccional de préstamos (validando cuotas y solvencia) y recepción de devoluciones con cálculo automático de multa. |
| **Catálogo y Ejemplares** | `app/pages/catalog.php` | CRUD de libros con portada (`app/up/books/`), búsqueda por ISBN/autor/categoría y administración de copias físicas por código de inventario y estante. |
| **Padrón de Usuarios** | `app/pages/users.php` | Gestión de Alumnos y Docentes con ficha de solvencia en vivo, préstamos vigentes y adeudos pendientes. |
| **Sanciones y Multas** | `app/pages/fines.php` | Historial de multas por mora, gráfica de tendencia mensual, cobro o condonación transaccional y desbloqueo automático. |
| **Reportes Operativos** | `app/pages/reports.php` | 4 reportes gerenciales (*Circulación y Demanda*, *Morosidad y Multas*, *Salud del Acervo*, *Operación y Usuarios*) con gráfica resumen, impresión/PDF y exportación a CSV UTF-8. |
| **Bibliotecarios** | `app/pages/librarians.php` | Administración de operadores del sistema (alta, edición, activación y desactivación lógica). |

---

## Arquitectura y stack tecnológico

- **Backend:** PHP 8+ puro con formularios clásicos (`POST` + redirección) y protección CSRF.
- **Acceso a datos:** PDO (`ATTR_EMULATE_PREPARES => false`) con *Prepared Statements* y transacciones atómicas en repositorios autocontenidos (`app/db/repositories/`).
- **Patrón de presentación (2 archivos por pantalla):**
  - Controlador en `app/pages/<modulo>.php`: valida sesión/entrada, consulta repositorios y construye un único objeto `$pageData`.
  - Vista en `app/views/<modulo>.view.php`: declara su contrato con PHPDoc `@var`, escapa salidas dinámicas (`htmlspecialchars`) y no ejecuta SQL.
- **Frontend:** HTML5 semántico, CSS3 puro con variables de diseño en `app/styles/tokens.css`, JavaScript modular en `app/js/` y **ApexCharts vía CDN** para visualización de datos.
- **Base de datos:** MySQL / MariaDB (`utf8mb4_unicode_ci`, motor InnoDB).
- **Entorno compatible:** WampServer (Apache + MySQL + PHP) o servidor embebido de PHP CLI.

---

## Estructura del proyecto

```text
ProyectoFinal/
├── index.php                     # Redirección inicial hacia app/pages/login.php
├── ABOUT.md                      # Alcance académico y criterios del proyecto
├── DESIGN.md                     # Sistema de diseño visual (colores, tipografía, layout)
├── app/
│   ├── db/
│   │   ├── connection.php        # Conexión PDO única y constante FINE_RATE_PER_DAY
│   │   ├── schema.sql            # Definición DDL de las 9 tablas en 3FN
│   │   ├── seeder.sql            # Datos semilla (catálogo, usuarios, préstamos y multas)
│   │   └── repositories/         # Repositorios SQL por dominio (7 módulos)
│   ├── helpers/                  # Autenticación/CSRF (auth.php), mensajes flash y portadas
│   ├── pages/                    # Controladores HTTP de cada pantalla
│   ├── views/                    # Vistas PHP + partials/topbar.php
│   ├── styles/                   # tokens.css, styles.css y hojas por módulo
│   ├── js/                       # Scripts de UI y gráficas ApexCharts
│   └── up/                       # Almacenamiento local de portadas de libros
├── docs/                         # Entregables técnicos (01 a 05) y banco de datos de pruebas
├── specs/                        # Especificaciones técnicas de arquitectura y pantallas
└── scripts/                      # Utilidades Python para documentación y diagramas
```

---

## Modelo de base de datos y reglas de negocio

La base de datos `biblioteca_db` se compone de **9 tablas normalizadas en 3FN** (`app/db/schema.sql`):

1. `tipos_usuario` — Perfiles y políticas de préstamo.
2. `usuarios` — Padrón universitario (`Alumno`, `Docente`) vinculado a `tipos_usuario`.
3. `bibliotecarios` — Operadores autenticados del sistema.
4. `autores` — Catálogo de autores.
5. `categorias` — Clasificación temática del acervo.
6. `libros` — Obras bibliográficas (título, ISBN único, editorial, año, portada).
7. `ejemplares` — Copias físicas individuales por código de inventario, estante, conservación y disponibilidad.
8. `prestamos` — Transacciones de salida, fecha compromiso y devolución real.
9. `multas` — Sanciones generadas por entregas tardías con trazabilidad de cobro/condonación.

### Reglas operativas principales

- **Límites por perfil:**
  - **Alumnos:** hasta **3 libros** simultáneos por **7 días** naturales.
  - **Docentes:** hasta **5 libros** simultáneos por **14 días** naturales.
- **Bloqueo automático:** Un usuario queda bloqueado para nuevos préstamos si tiene al menos un préstamo vencido sin devolver o una multa en estado `Pendiente`.
- **Tarifa de mora diaria:** Configurada de forma centralizada en `FINE_RATE_PER_DAY` dentro de `app/db/connection.php` (`$15.00 MXN/día` por ejemplar con retraso).
- **Auditoría contable:** Las multas nunca se eliminan físicamente; pasan a `Pagada` o `Condonada` registrando al bibliotecario responsable.

---

## Instalación y ejecución local

### 1. Requisitos previos

- **PHP 8.0+** (con extensiones `pdo_mysql`, `mbstring` y `fileinfo`).
- **MySQL 8.0+** o **MariaDB** (por ejemplo mediante **WampServer**).

### 2. Clonar el repositorio

```bash
git clone https://github.com/Daniel-Noyola/UNITEC-MBD-ProyectoFinal.git
cd UNITEC-MBD-ProyectoFinal
```

### 3. Crear y poblar la base de datos

Ejecuta primero el esquema y después el seeder de pruebas:

```bash
mysql -u root -p < app/db/schema.sql
mysql -u root -p < app/db/seeder.sql
```

*(También puedes importar ambos archivos en ese orden desde phpMyAdmin).*

### 4. Verificar la conexión a MySQL

Revisa las credenciales locales en `app/db/connection.php`:

```php
$host = '127.0.0.1';
$port = 3306;
$dbname = 'biblioteca_db';
$username = 'root';
$password = 'root';
```

Ajusta `$username` y `$password` si tu instalación local de MySQL/WAMP utiliza otra contraseña (por ejemplo, cadena vacía `''`).

### 5. Levantar la aplicación

- **Opción A — Servidor PHP integrado (desarrollo rápido):**
  ```bash
  php -S localhost:8000
  ```
  Abre en el navegador: `http://localhost:8000`

- **Opción B — WampServer / Apache:**
  Coloca el proyecto dentro de `www/` (ej. `www/ProyectoFinal`) y accede a `http://localhost/ProyectoFinal/`.

---

## Acceso y datos de prueba

Credenciales precargadas por `app/db/schema.sql` y `app/db/seeder.sql` para pruebas locales:

| Rol | Correo | No. Empleado | Contraseña |
|---|---|---|---|
| **Administrador de Biblioteca** | `admin@biblioteca.local` | `EMP-001` | `Admin123!` |
| **Bibliotecario Activo** | `elena.morales@biblioteca.local` | `EMP-002` | `Admin123!` |

Para escenarios completos de pruebas CRUD, préstamos, devoluciones con mora y cobros de multas sin colisiones, consulta [docs/banco-de-datos-pruebas.md](docs/banco-de-datos-pruebas.md).

---

## Documentación y entregables

- [ABOUT.md](ABOUT.md) — Objetivo general y requisitos obligatorios del proyecto.
- [DESIGN.md](DESIGN.md) — Guía visual y tokens de interfaz.
- [docs/01-planteamiento-del-problema.md](docs/01-planteamiento-del-problema.md) — Planteamiento del problema y justificación.
- [docs/02-requerimientos-del-sistema.md](docs/02-requerimientos-del-sistema.md) — Requerimientos funcionales, reglas de negocio e historias de usuario.
- [docs/03-diseno-y-normalizacion-bd.md](docs/03-diseno-y-normalizacion-bd.md) — Proceso formal de normalización (1FN a 3FN).
- [docs/04-diagrama-entidad-relacion.md](docs/04-diagrama-entidad-relacion.md) — Diagrama Entidad-Relación (DER).
- [docs/05-diccionario-de-datos.md](docs/05-diccionario-de-datos.md) — Diccionario completo de tablas, columnas y restricciones.
- [docs/banco-de-datos-pruebas.md](docs/banco-de-datos-pruebas.md) — Banco de datos listo para pruebas funcionales.
