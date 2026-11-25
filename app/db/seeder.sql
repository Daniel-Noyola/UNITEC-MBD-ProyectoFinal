-- =============================================================================
-- SISTEMA DE GESTIÓN BIBLIOTECARIA - DATOS SEMILLA (SEEDER)
-- Base de datos: biblioteca_db
-- =============================================================================
-- Plantilla reservada para poblar datos de prueba en specs posteriores
-- (tipos_usuario, usuarios, autores, categorias, libros, ejemplares, prestamos, multas).
-- Nota: El bibliotecario administrador inicial (EMP-001) ya se crea en schema.sql.

USE biblioteca_db;

-- Perfiles base de usuarios universitarios (RN-03)
INSERT IGNORE INTO tipos_usuario (nombre_tipo, limite_libros, dias_prestamo)
VALUES
    ('Alumno', 3, 7),
    ('Docente', 5, 14);
