-- =============================================================================
-- SISTEMA DE GESTIÓN BIBLIOTECARIA - DATOS SEMILLA (SEEDER)
-- Base de datos: biblioteca_db
-- Contraseña de desarrollo para bibliotecarios semilla: Admin123!
-- =============================================================================

USE biblioteca_db;

-- 1. Perfiles base de usuarios universitarios (RN-03)
INSERT IGNORE INTO tipos_usuario (nombre_tipo, limite_libros, dias_prestamo)
VALUES
    ('Alumno', 3, 7),
    ('Docente', 5, 14);

-- 2. Bibliotecarios (5 registros cubriendo todos los estados: Activo e Inactivo)
-- Nota: El administrador inicial (EMP-001) ya se inserta en schema.sql.
INSERT IGNORE INTO bibliotecarios (num_empleado, nombre_completo, correo, password_hash, estado)
VALUES
    ('EMP-002', 'Lic. Elena Morales Ríos', 'elena.morales@biblioteca.local', '$2y$12$Yu0/KkMbDES21RDf.CRZhOpCMi.wNM1A5c/cBi1a/s2fMHm5Ntmzm', 'Activo'),
    ('EMP-003', 'Mtro. Carlos Mendoza Vega', 'carlos.mendoza@biblioteca.local', '$2y$12$Yu0/KkMbDES21RDf.CRZhOpCMi.wNM1A5c/cBi1a/s2fMHm5Ntmzm', 'Activo'),
    ('EMP-004', 'Lic. Sofía Paredes Luna', 'sofia.paredes@biblioteca.local', '$2y$12$Yu0/KkMbDES21RDf.CRZhOpCMi.wNM1A5c/cBi1a/s2fMHm5Ntmzm', 'Activo'),
    ('EMP-005', 'Lic. Jorge Castillo Navarro', 'jorge.castillo@biblioteca.local', '$2y$12$Yu0/KkMbDES21RDf.CRZhOpCMi.wNM1A5c/cBi1a/s2fMHm5Ntmzm', 'Inactivo'),
    ('EMP-006', 'Lic. Mariana Silva Herrera', 'mariana.silva@biblioteca.local', '$2y$12$Yu0/KkMbDES21RDf.CRZhOpCMi.wNM1A5c/cBi1a/s2fMHm5Ntmzm', 'Inactivo');

-- 3. Usuarios universitarios (20 registros cubriendo todos los estados: Activo, Suspendido y Baja)
INSERT IGNORE INTO usuarios (tipo_id, matricula_num_emp, nombre_completo, correo, telefono, estado)
VALUES
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Alumno'),  '20221105', 'Mateo Hernández López',      'm.hernandez@uni.mx',  '55 4120 8831', 'Activo'),
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Alumno'),  '20230418', 'Valeria Torres Castillo',    'v.torres@uni.mx',     '55 3918 2204', 'Activo'),
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Alumno'),  '20240112', 'Santiago Ramírez Ortega',    's.ramirez@uni.mx',    '55 5102 3340', 'Activo'),
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Alumno'),  '20240289', 'Regina Flores Domínguez',    'r.flores@uni.mx',     '55 6214 7781', 'Activo'),
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Alumno'),  '20230945', 'Emiliano Cruz Morales',      'e.cruz@uni.mx',       NULL,           'Activo'),
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Alumno'),  '20221560', 'Renata Aguilar Ponce',       'r.aguilar@uni.mx',    '55 2890 4412', 'Activo'),
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Alumno'),  '20250034', 'Sebastián Reyes Delgado',    's.reyes@uni.mx',      '55 7741 9023', 'Activo'),
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Alumno'),  '20250178', 'Ximena Navarro Serrano',     'x.navarro@uni.mx',    NULL,           'Activo'),
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Docente'), 'DOC-1042', 'Dr. Alejandro Ruiz Navarro', 'a.ruiz@uni.mx',       '55 8210 4419', 'Activo'),
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Docente'), 'DOC-1058', 'Mtra. Laura Jiménez Campos', 'l.jimenez@uni.mx',    '55 6120 3389', 'Activo'),
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Docente'), 'DOC-1071', 'Dr. Ricardo Peña Salazar',   'r.pena@uni.mx',       '55 9034 1152', 'Activo'),
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Docente'), 'DOC-1089', 'Mtra. Patricia León Gómez',  'p.leon@uni.mx',       NULL,           'Activo'),
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Alumno'),  '20210633', 'Diego Vargas Mendoza',       'd.vargas@uni.mx',     '55 2049 1175', 'Suspendido'),
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Alumno'),  '20220874', 'Fernanda Soto Medina',       'f.soto@uni.mx',       '55 3341 6602', 'Suspendido'),
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Alumno'),  '20231209', 'Daniel Guerrero Chávez',     'd.guerrero@uni.mx',   NULL,           'Suspendido'),
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Docente'), 'DOC-1104', 'Mtro. Héctor Molina Rojas',  'h.molina@uni.mx',     '55 4892 7103', 'Suspendido'),
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Alumno'),  '20200891', 'Camila Ortega Salinas',      'c.ortega@uni.mx',     NULL,           'Baja'),
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Alumno'),  '20200415', 'Andrés Estrada Vázquez',     'a.estrada@uni.mx',    '55 1982 3405', 'Baja'),
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Alumno'),  '20191122', 'Lucía Benítez Cárdenas',     'l.benitez@uni.mx',    '55 5520 8914', 'Baja'),
    ((SELECT id FROM tipos_usuario WHERE nombre_tipo = 'Docente'), 'DOC-0985', 'Dr. Ernesto Cabrera Núñez',  'e.cabrera@uni.mx',    '55 7102 4480', 'Baja');
