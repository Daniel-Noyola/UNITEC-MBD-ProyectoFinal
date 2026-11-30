# SPEC 08 — Entregable 6: Pruebas de Funcionamiento y Evidencias del Sistema

> **Status:** Implemented  
> **Depends on:** SPEC 07  
> **Date:** 2026-11-30  
> **Objective:** Ejecutar las pruebas funcionales completas del Sistema de Gestión Bibliotecaria (entorno local, CRUD de todos los módulos, reglas de negocio RN-01 a RN-07 y consultas relacionales con `JOIN`) con capturas PNG automatizadas contra `http://127.0.0.1:8000` y documentarlas en `docs/06-pruebas-de-funcionamiento.md` y su exportación institucional `docs/word/06-pruebas-de-funcionamiento.docx`.
   
---

## 1. Contexto

El proyecto del Sistema de Gestión Bibliotecaria cuenta con los entregables 1 a 5 documentados en `docs/` (`docs/01` a `docs/05`), la base de datos `biblioteca_db` de **9 tablas en Tercera Forma Normal (3FN)** (`app/db/schema.sql` y `app/db/seeder.sql`), las 8 pantallas operativas en `app/pages/` + `app/views/` y un banco de datos de prueba sin colisiones en `docs/banco-de-datos-pruebas.md`.

Para completar el **Entregable 6 (Pruebas de Funcionamiento)** exigido en `ABOUT.md`, se requiere validar de forma integral el sistema en operación sobre PHP + MySQL local, registrar evidencia visual (capturas PNG reales del navegador) y bitácoras SQL/PHP reales que demuestren el cumplimiento del CRUD, las validaciones en dos niveles (interfaz/backend y restricciones de BD) y las consultas relacionales complejas (`JOIN`), entregando tanto el documento fuente en Markdown como su versión institucional en Word (`.docx`) compatible con `docs/word/ESPECIFICACION_FORMATO_WORD.md`.

---

## 2. Alcance

**In:**

- Verificación del entorno local en ejecución (PHP 8+, conexión PDO a MySQL local `biblioteca_db`, comprobación de las 9 tablas en 3FN y conteo inicial de registros).
- Captura automatizada de evidencias visuales PNG en `docs/word/assets/evidencias/` usando navegador headless (Microsoft Edge) contra un servidor PHP embebido temporal (`http://127.0.0.1:8000`) conectado a la base de datos MySQL local.
- Ejecución y documentación del recorrido funcional completo utilizando los casos de `docs/banco-de-datos-pruebas.md`:
  1. **Autenticación y sesión (`login.php`):** acceso válido por correo (`admin@biblioteca.local`) y número de empleado (`EMP-002`), además de rechazo de cuenta inactiva (`EMP-005`, RN-07).
  2. **CRUD completo de módulos:**
     - Bibliotecarios (`librarians.php`): alta (`EMP-007`), edición y cambio de estado lógico.
     - Padrón de Usuarios (`users.php`): alta de Alumno (`20260101`) y Docente (`DOC-2001`), edición, verificación de solvencia y cambio de estado.
     - Catálogo y Ejemplares (`catalog.php`): alta de libro (`9780134685991`), edición y alta de ejemplares físicos (`EJ-2026-00901`, `EJ-2026-00902`).
     - Circulación (`circulation.php`): registro transaccional de préstamo (`20260101` + `EJ-2026-00901`), validación de cuota y recepción de devolución (normal y con retraso/daño).
     - Sanciones y Multas (`fines.php`): visualización de multas pendientes, cobro (`Pagada`) y condonación (`Condonada`) con verificación de desbloqueo y preservación contable (RN-06).
  3. **Pruebas negativas de reglas de negocio (RN-01 a RN-07) y validación en dos niveles:**
     - Duplicidad de claves únicas (`ISBN`, `codigo_inventario`, `matricula_num_emp`, `correo`, `num_empleado`).
     - Restricciones `CHECK` y `FOREIGN KEY` en MySQL.
     - Bloqueo por mora/multas pendientes (RN-04), exceso de cuota simultánea (RN-03) y préstamo de ejemplar no disponible (RN-02).
  4. **Monitoreo y reportería (`dashboard.php` y `reports.php`):** evidencias del Dashboard rediseñado y de los 4 reportes operativos con sus gráficas ApexCharts y exportación CSV.
  5. **Consultas relacionales complejas (mínimo 5 consultas con `JOIN` de 2 o más tablas):** sentencia SQL real extraída de los repositorios del proyecto (`app/db/repositories/`), explicación de las tablas relacionadas y salida real ejecutada contra `biblioteca_db`.
- Creación del documento `docs/06-pruebas-de-funcionamiento.md` con cabecera compatible con `scripts/export_md_to_docx.py` (`# Entregable 6: Pruebas de Funcionamiento`, `> **Entregable:** 6`, `## Índice`) y referencias relativas a todas las capturas en `word/assets/evidencias/`.
- Exportación a Word institucional en `docs/word/06-pruebas-de-funcionamiento.docx` mediante `python scripts/export_md_to_docx.py docs/06-pruebas-de-funcionamiento.md`.
- Conservación en `biblioteca_db` de los registros creados durante las pruebas CRUD (sin restaurar ni borrar dichos registros al finalizar).

**Out of scope:**

- Modificación de los documentos previos (`docs/01` a `docs/05`), de sus `.docx`/`.pdf` individuales o del documento consolidado (`docs/word/00-documento-consolidado.docx` / `docs/pdf/00-documento-final.pdf`).
- Generación del archivo PDF `docs/pdf/06-pruebas-de-funcionamiento.pdf`.
- Conservación de scripts de prueba o captura automatizada dentro de `scripts/` (cualquier script auxiliar usado durante la ejecución debe vivir fuera del repositorio o eliminarse al concluir).
- Cambios al código fuente de la aplicación PHP/CSS/JS o al esquema SQL (salvo que durante la ejecución se descubra un defecto bloqueante, en cuyo caso se reportaría aparte).
- Configuración de VirtualHosts o Apache en WampServer (las capturas se ejecutan sobre `php -S 127.0.0.1:8000` conectado al MySQL local).

---

## 3. Modelo de datos y artefactos de salida

Este spec **no introduce nuevas tablas ni modifica `app/db/schema.sql`**. Opera sobre las 9 tablas existentes de `biblioteca_db` y genera los siguientes artefactos documentales:

```text
docs/
├── 06-pruebas-de-funcionamiento.md              # Documento fuente del Entregable 6 (Markdown)
└── word/
    ├── 06-pruebas-de-funcionamiento.docx        # Documento Word institucional generado con export_md_to_docx.py
    └── assets/
        └── evidencias/
            ├── 01_login.png                     # Pantalla de inicio de sesión y validación de acceso
            ├── 02_dashboard.png                 # Dashboard operativo con KPIs y gráficas ApexCharts
            ├── 03_catalog_crud.png              # Catálogo bibliográfico y ficha lateral de ejemplares
            ├── 04_users_solvency.png            # Padrón de usuarios y dictamen de solvencia
            ├── 05_circulation_loan.png          # Mostrador de préstamos y validación de cuota/mora
            ├── 06_circulation_return.png        # Mostrador de devoluciones y cálculo de mora
            ├── 07_fines_management.png          # Gestión de sanciones, cobro y tendencia mensual
            ├── 08_reports_circulation.png       # Reportes operativos: Circulación y Demanda
            ├── 09_reports_delinquency.png       # Reportes operativos: Morosidad y Recuperación
            ├── 10_reports_inventory.png         # Reportes operativos: Salud del Acervo
            ├── 11_reports_operations.png        # Reportes operativos: Operación y Usuarios
            └── 12_librarians_crud.png           # Administración de bibliotecarios
```

*(Si durante la ejecución se capturan evidencias adicionales de estados de error o modales, seguirán el mismo esquema correlativo `NN_descripcion.png` dentro de `docs/word/assets/evidencias/`).*

---

## 4. Plan de implementación

1. **Verificar entorno local y estado base de `biblioteca_db`:**
   - Comprobar conectividad PDO/MySQL, listar las 9 tablas existentes (`SHOW TABLES`), verificar `php -v`, disponibilidad de Microsoft Edge (`C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe`), Python con `python-docx`/`Pillow` y registrar los conteos iniciales de la base de datos.
2. **Levantar el servidor PHP embebido temporal:**
   - Iniciar `php -S 127.0.0.1:8000` en la raíz del proyecto como proceso de soporte mientras se ejecutan las pruebas y capturas.
3. **Ejecutar la batería de pruebas funcionales (CRUD, reglas de negocio y consultas `JOIN`):**
   - Ejecutar los casos de `docs/banco-de-datos-pruebas.md` (altas, consultas, actualizaciones, bajas lógicas, préstamos, devoluciones, cobro/condonación de multas y casos negativos de RN-01 a RN-07) registrando resultados reales, folios generados y mensajes de error obtenidos (conservando los registros creados en `biblioteca_db`).
   - Ejecutar contra `biblioteca_db` al menos 5 consultas relacionales reales con `JOIN` (extraídas de `app/db/repositories/`), guardando tanto el SQL exacto como la salida tabular obtenida.
4. **Capturar evidencias visuales PNG automatizadas:**
   - Autenticarse contra `http://127.0.0.1:8000/app/pages/login.php` y capturar mediante navegador automatizado (Edge headless) las pantallas en `docs/word/assets/evidencias/` (`01_login.png` a `12_librarians_crud.png`) con resolución de escritorio (`1440x900` o superior) asegurando el renderizado completo de tablas y gráficas ApexCharts.
   - Detener el servidor PHP temporal y limpiar cualquier archivo/script temporal de ejecución para no dejar scripts en `scripts/`.
5. **Redactar `docs/06-pruebas-de-funcionamiento.md`:**
   - Seguir la convención estructural de `docs/01` a `docs/05`: encabezado con metadatos (`> **Entregable:** 6`), `## Índice`, entorno de ejecución, matriz resumen de pruebas (ID, módulo, regla/RF validado, datos de entrada, resultado esperado, resultado obtenido, estado), secciones detalladas con las capturas incrustadas (`![Figura N: ...](word/assets/evidencias/NN_....png)`), sección dedicada a las 5+ consultas relacionales con `JOIN` (SQL + salida real) y conclusiones de validación.
6. **Exportar el documento Word institucional:**
   - Ejecutar `python scripts/export_md_to_docx.py docs/06-pruebas-de-funcionamiento.md` para generar `docs/word/06-pruebas-de-funcionamiento.docx`.
7. **Verificación final:**
   - Comprobar que cada imagen referenciada en `docs/06-pruebas-de-funcionamiento.md` existe en `docs/word/assets/evidencias/` y es un PNG válido (> 0 bytes).
   - Comprobar que `docs/word/06-pruebas-de-funcionamiento.docx` existe, abre sin errores con `python-docx` e incluye las imágenes incrustadas (`len(doc.inline_shapes) >= 12`).
   - Comprobar con `git status --short` que no se modificaron `docs/01`–`docs/05`, ni `00-documento-consolidado.docx`, ni se agregaron scripts temporales en `scripts/`.

---

## 5. Criterios de aceptación

- [x] Existe `docs/06-pruebas-de-funcionamiento.md` con cabecera compatible con `scripts/export_md_to_docx.py` (`# Entregable 6: Pruebas de Funcionamiento` y `> **Entregable:** 6`) e índice estructurado.
- [x] El documento incluye evidencia verificable del entorno local (PHP + MySQL `biblioteca_db` con las 9 tablas en 3FN).
- [x] Están documentados y ejecutados los casos CRUD completos de todos los módulos (Bibliotecarios, Usuarios, Catálogo/Ejemplares, Circulación y Multas) utilizando los datos de `docs/banco-de-datos-pruebas.md`, y los registros creados se conservan en `biblioteca_db`.
- [x] Están documentadas pruebas negativas de validación en dos niveles (interfaz/backend y restricciones SQL `UNIQUE`/`CHECK`/`FK`) cubriendo las reglas de negocio RN-01 a RN-07.
- [x] El documento incluye al menos 5 consultas relacionales con `JOIN` (2 o más tablas) mostrando la consulta SQL real del sistema y los resultados reales obtenidos de `biblioteca_db`.
- [x] Existen en `docs/word/assets/evidencias/` todas las capturas PNG referenciadas en el Markdown (mínimo las 12 pantallas/vistas clave) generadas contra `http://127.0.0.1:8000` con gráficas ApexCharts y tablas visibles.
- [x] Existe `docs/word/06-pruebas-de-funcionamiento.docx` generado mediante `scripts/export_md_to_docx.py` con portada institucional UNITEC, tablas formateadas y todas las capturas incrustadas (`inline_shapes`).
- [x] No se modificaron `docs/01` a `docs/05` ni `docs/word/00-documento-consolidado.docx`, no se generó `.pdf` y no quedaron scripts de prueba/captura dentro de `scripts/`.

---

## 6. Decisiones tomadas y descartadas

- **Capturas automatizadas sobre `php -S 127.0.0.1:8000` vs. Apache de WampServer:** Se eligió levantar un servidor PHP embebido temporal conectado al MySQL local de WAMP para asegurar capturas reproducibles sin depender de la ruta de VirtualHost/Apache instalada en la máquina.
- **Conservar registros de prueba en `biblioteca_db` vs. restaurar semilla:** Se decidió mantener en MySQL los registros insertados durante el recorrido CRUD (provenientes de `docs/banco-de-datos-pruebas.md`, diseñados sin colisiones) para que la BD local refleje el estado real posterior a las pruebas documentadas.
- **Sin scripts permanentes en `scripts/`:** Se descartó versionar scripts de pruebas/captura dentro de `scripts/` para mantener limpio el repositorio y entregar únicamente los artefactos académicos finales (`.md`, `.png` y `.docx`).
- **Alcance acotado al Entregable 6 (`.md` + `.docx`, sin `.pdf` ni consolidado):** Se descartó actualizar `docs/01` a `docs/05`, regenerar `00-documento-consolidado.docx` o compilar PDF en este spec para mantener un alcance enfocado y verificable.

---

## 7. Riesgos identificados

- **Renderizado asíncrono de ApexCharts en capturas headless:** Las gráficas de `dashboard.php`, `fines.php` y `reports.php` cargan ApexCharts desde CDN y ejecutan animaciones iniciales; durante la captura automatizada debe esperarse el evento `load` más un margen breve (o desactivar/esperar fin de animación) para evitar capturas con gráficas a medio dibujar.
- **Sesiones PHP en navegador automatizado:** Todas las pantallas privadas requieren sesión autenticada (`requireAuthentication('login.php')`); el flujo de captura debe iniciar sesión real vía `POST` en `login.php` manteniendo las cookies de sesión entre navegaciones.
- **Tamaño de imágenes en Word:** Capturas con altura excesiva pueden escalarse demasiado pequeñas en páginas carta; conviene ajustar el viewport (`1440x900`) y, en pantallas extensas, capturar secciones limpias y legibles para que `add_figure_image()` en `scripts/export_md_to_docx.py` mantenga buena nitidez.
