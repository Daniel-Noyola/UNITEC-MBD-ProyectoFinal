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

-- 4. Categorías temáticas (8 registros)
INSERT IGNORE INTO categorias (nombre_categoria, descripcion)
VALUES
    ('Ciencias Computacionales', 'Algoritmos, estructuras de datos, arquitectura y sistemas operativos.'),
    ('Ingeniería de Software', 'Diseño, arquitectura, pruebas y buenas prácticas de desarrollo.'),
    ('Bases de Datos', 'Modelado relacional, SQL, normalización y administración de datos.'),
    ('Matemáticas', 'Cálculo, álgebra lineal, probabilidad y matemáticas discretas.'),
    ('Literatura Universal', 'Obras clásicas y contemporáneas de narrativa universal e hispanoamericana.'),
    ('Física y Ciencias', 'Mecánica clásica, electromagnetismo, física moderna y divulgación científica.'),
    ('Economía y Administración', 'Microeconomía, macroeconomía, finanzas y estrategia empresarial.'),
    ('Historia y Filosofía', 'Historia universal, pensamiento crítico, ética y humanidades.');

-- 5. Autores (catálogo normalizado sin duplicados)
INSERT IGNORE INTO autores (nombre_autor, nacionalidad)
SELECT tmp.nombre_autor, tmp.nacionalidad
FROM (
    SELECT 'Thomas H. Cormen' AS nombre_autor, 'Estadounidense' AS nacionalidad
    UNION ALL
    SELECT 'Brian W. Kernighan' AS nombre_autor, 'Canadiense' AS nacionalidad
    UNION ALL
    SELECT 'Harold Abelson' AS nombre_autor, 'Estadounidense' AS nacionalidad
    UNION ALL
    SELECT 'Abraham Silberschatz' AS nombre_autor, 'Estadounidense' AS nacionalidad
    UNION ALL
    SELECT 'James F. Kurose' AS nombre_autor, 'Estadounidense' AS nacionalidad
    UNION ALL
    SELECT 'Stuart Russell' AS nombre_autor, 'Británico' AS nacionalidad
    UNION ALL
    SELECT 'Alfred V. Aho' AS nombre_autor, 'Canadiense' AS nacionalidad
    UNION ALL
    SELECT 'Robert C. Martin' AS nombre_autor, 'Estadounidense' AS nacionalidad
    UNION ALL
    SELECT 'Andrew Hunt' AS nombre_autor, 'Estadounidense' AS nacionalidad
    UNION ALL
    SELECT 'Erich Gamma' AS nombre_autor, 'Suizo' AS nacionalidad
    UNION ALL
    SELECT 'Martin Fowler' AS nombre_autor, 'Británico' AS nacionalidad
    UNION ALL
    SELECT 'Steve McConnell' AS nombre_autor, 'Estadounidense' AS nacionalidad
    UNION ALL
    SELECT 'Eric Evans' AS nombre_autor, 'Estadounidense' AS nacionalidad
    UNION ALL
    SELECT 'Ramez Elmasri' AS nombre_autor, 'Egipcio' AS nacionalidad
    UNION ALL
    SELECT 'Martin Kleppmann' AS nombre_autor, 'Alemán' AS nacionalidad
    UNION ALL
    SELECT 'Markus Winand' AS nombre_autor, 'Austríaco' AS nacionalidad
    UNION ALL
    SELECT 'Alan Beaulieu' AS nombre_autor, 'Estadounidense' AS nacionalidad
    UNION ALL
    SELECT 'Alex Petrov' AS nombre_autor, 'Ruso' AS nacionalidad
    UNION ALL
    SELECT 'James Stewart' AS nombre_autor, 'Canadiense' AS nacionalidad
    UNION ALL
    SELECT 'Gilbert Strang' AS nombre_autor, 'Estadounidense' AS nacionalidad
    UNION ALL
    SELECT 'Kenneth H. Rosen' AS nombre_autor, 'Estadounidense' AS nacionalidad
    UNION ALL
    SELECT 'George Pólya' AS nombre_autor, 'Húngaro' AS nacionalidad
    UNION ALL
    SELECT 'Sheldon Axler' AS nombre_autor, 'Estadounidense' AS nacionalidad
    UNION ALL
    SELECT 'Ronald L. Graham' AS nombre_autor, 'Estadounidense' AS nacionalidad
    UNION ALL
    SELECT 'Gabriel García Márquez' AS nombre_autor, 'Colombiano' AS nacionalidad
    UNION ALL
    SELECT 'Juan Rulfo' AS nombre_autor, 'Mexicano' AS nacionalidad
    UNION ALL
    SELECT 'Octavio Paz' AS nombre_autor, 'Mexicano' AS nacionalidad
    UNION ALL
    SELECT 'Jorge Luis Borges' AS nombre_autor, 'Argentino' AS nacionalidad
    UNION ALL
    SELECT 'Julio Cortázar' AS nombre_autor, 'Argentino' AS nacionalidad
    UNION ALL
    SELECT 'Miguel de Cervantes' AS nombre_autor, 'Español' AS nacionalidad
    UNION ALL
    SELECT 'George Orwell' AS nombre_autor, 'Británico' AS nacionalidad
    UNION ALL
    SELECT 'Antoine de Saint-Exupéry' AS nombre_autor, 'Francés' AS nacionalidad
    UNION ALL
    SELECT 'Fiódor Dostoyevski' AS nombre_autor, 'Ruso' AS nacionalidad
    UNION ALL
    SELECT 'Isabel Allende' AS nombre_autor, 'Chilena' AS nacionalidad
    UNION ALL
    SELECT 'Stephen Hawking' AS nombre_autor, 'Británico' AS nacionalidad
    UNION ALL
    SELECT 'Carl Sagan' AS nombre_autor, 'Estadounidense' AS nacionalidad
    UNION ALL
    SELECT 'Richard P. Feynman' AS nombre_autor, 'Estadounidense' AS nacionalidad
    UNION ALL
    SELECT 'Charles Darwin' AS nombre_autor, 'Británico' AS nacionalidad
    UNION ALL
    SELECT 'Richard Dawkins' AS nombre_autor, 'Británico' AS nacionalidad
    UNION ALL
    SELECT 'N. Gregory Mankiw' AS nombre_autor, 'Estadounidense' AS nacionalidad
    UNION ALL
    SELECT 'Steven D. Levitt' AS nombre_autor, 'Estadounidense' AS nacionalidad
    UNION ALL
    SELECT 'Adam Smith' AS nombre_autor, 'Británico' AS nacionalidad
    UNION ALL
    SELECT 'Daniel Kahneman' AS nombre_autor, 'Israelí' AS nacionalidad
    UNION ALL
    SELECT 'Jim Collins' AS nombre_autor, 'Estadounidense' AS nacionalidad
    UNION ALL
    SELECT 'Yuval Noah Harari' AS nombre_autor, 'Israelí' AS nacionalidad
    UNION ALL
    SELECT 'Marco Aurelio' AS nombre_autor, 'Romano' AS nacionalidad
    UNION ALL
    SELECT 'Sun Tzu' AS nombre_autor, 'Chino' AS nacionalidad
    UNION ALL
    SELECT 'Jared Diamond' AS nombre_autor, 'Estadounidense' AS nacionalidad
) AS tmp
WHERE NOT EXISTS (
    SELECT 1 FROM autores a WHERE a.nombre_autor = tmp.nombre_autor
);

-- 6. Libros (50 obras con portada_ruta en app/up/books/)
INSERT IGNORE INTO libros (autor_id, categoria_id, titulo, isbn, anio_publicacion, editorial, portada_ruta)
VALUES
    ((SELECT id FROM autores WHERE nombre_autor = 'Thomas H. Cormen' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ciencias Computacionales' LIMIT 1), 'Introducción a los algoritmos', '9780262033848', 2009, 'MIT Press', 'books/cover_9780262033848.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Brian W. Kernighan' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ciencias Computacionales' LIMIT 1), 'El lenguaje de programación C', '9780131103627', 1988, 'Prentice Hall', 'books/cover_9780131103627.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Harold Abelson' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ciencias Computacionales' LIMIT 1), 'Estructura e interpretación de programas de computadora', '9780262510875', 1996, 'MIT Press', 'books/cover_9780262510875.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Abraham Silberschatz' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ciencias Computacionales' LIMIT 1), 'Fundamentos de sistemas operativos', '9781118063330', 2012, 'Wiley', 'books/cover_9781118063330.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'James F. Kurose' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ciencias Computacionales' LIMIT 1), 'Redes de computadoras: Un enfoque descendente', '9780133594140', 2016, 'Pearson', 'books/cover_9780133594140.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Stuart Russell' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ciencias Computacionales' LIMIT 1), 'Inteligencia artificial: Un enfoque moderno', '9780136042594', 2009, 'Prentice Hall', 'books/cover_9780136042594.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Alfred V. Aho' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ciencias Computacionales' LIMIT 1), 'Compiladores: Principios, técnicas y herramientas', '9780321486813', 2006, 'Addison-Wesley', 'books/cover_9780321486813.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Robert C. Martin' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ingeniería de Software' LIMIT 1), 'Código limpio', '9780132350884', 2008, 'Prentice Hall', 'books/cover_9780132350884.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Andrew Hunt' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ingeniería de Software' LIMIT 1), 'El programador pragmático', '9780201616224', 1999, 'Addison-Wesley', 'books/cover_9780201616224.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Erich Gamma' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ingeniería de Software' LIMIT 1), 'Patrones de diseño', '9780201633610', 1994, 'Addison-Wesley', 'books/cover_9780201633610.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Martin Fowler' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ingeniería de Software' LIMIT 1), 'Refactorización', '9780201485677', 1999, 'Addison-Wesley', 'books/cover_9780201485677.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Steve McConnell' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ingeniería de Software' LIMIT 1), 'Código completo', '9780735619678', 2004, 'Microsoft Press', 'books/cover_9780735619678.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Eric Evans' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ingeniería de Software' LIMIT 1), 'Diseño guiado por el dominio', '9780321125217', 2003, 'Addison-Wesley', 'books/cover_9780321125217.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Robert C. Martin' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ingeniería de Software' LIMIT 1), 'Arquitectura limpia', '9780134494166', 2017, 'Prentice Hall', 'books/cover_9780134494166.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Abraham Silberschatz' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Bases de Datos' LIMIT 1), 'Fundamentos de bases de datos', '9780073523323', 2010, 'McGraw-Hill', 'books/cover_9780073523323.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Ramez Elmasri' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Bases de Datos' LIMIT 1), 'Fundamentos de sistemas de bases de datos', '9780133970777', 2015, 'Pearson', 'books/cover_9780133970777.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Martin Kleppmann' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Bases de Datos' LIMIT 1), 'Diseño de aplicaciones intensivas en datos', '9781449373320', 2017, 'O''Reilly Media', 'books/cover_9781449373320.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Markus Winand' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Bases de Datos' LIMIT 1), 'Rendimiento SQL explicado', '9783950307825', 2012, 'Winand', 'books/cover_9783950307825.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Alan Beaulieu' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Bases de Datos' LIMIT 1), 'Aprendiendo SQL', '9780596520830', 2009, 'O''Reilly Media', 'books/cover_9780596520830.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Alex Petrov' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Bases de Datos' LIMIT 1), 'Arquitectura interna de bases de datos', '9781492040347', 2019, 'O''Reilly Media', 'books/cover_9781492040347.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'James Stewart' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Matemáticas' LIMIT 1), 'Cálculo: Trascendentes tempranas', '9781285741550', 2015, 'Cengage Learning', 'books/cover_9781285741550.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Gilbert Strang' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Matemáticas' LIMIT 1), 'Introducción al álgebra lineal', '9780980232776', 2016, 'Wellesley-Cambridge', 'books/cover_9780980232776.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Kenneth H. Rosen' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Matemáticas' LIMIT 1), 'Matemática discreta y sus aplicaciones', '9780073383095', 2011, 'McGraw-Hill', 'books/cover_9780073383095.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'George Pólya' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Matemáticas' LIMIT 1), 'Cómo plantear y resolver problemas', '9780691119663', 2004, 'Princeton University Press', 'books/cover_9780691119663.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Sheldon Axler' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Matemáticas' LIMIT 1), 'Álgebra lineal bien hecha', '9783319110790', 2015, 'Springer', 'books/cover_9783319110790.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Ronald L. Graham' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Matemáticas' LIMIT 1), 'Matemáticas concretas', '9780201558029', 1994, 'Addison-Wesley', 'books/cover_9780201558029.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Gabriel García Márquez' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Literatura Universal' LIMIT 1), 'Cien años de soledad', '9780307474728', 2009, 'Vintage Español', 'books/cover_9780307474728.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Juan Rulfo' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Literatura Universal' LIMIT 1), 'Pedro Páramo', '9788437604183', 2005, 'Cátedra', 'books/cover_9788437604183.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Octavio Paz' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Literatura Universal' LIMIT 1), 'El laberinto de la soledad', '9789681603014', 1999, 'Fondo de Cultura Económica', 'books/cover_9789681603014.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Jorge Luis Borges' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Literatura Universal' LIMIT 1), 'Ficciones', '9780802130303', 1994, 'Grove Press', 'books/cover_9780802130303.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Julio Cortázar' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Literatura Universal' LIMIT 1), 'Rayuela', '9788437604572', 2006, 'Cátedra', 'books/cover_9788437604572.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Miguel de Cervantes' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Literatura Universal' LIMIT 1), 'Don Quijote de la Mancha', '9788420412146', 2015, 'Alfaguara', 'books/cover_9788420412146.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'George Orwell' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Literatura Universal' LIMIT 1), '1984', '9780451524935', 1961, 'Signet Classic', 'books/cover_9780451524935.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Antoine de Saint-Exupéry' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Literatura Universal' LIMIT 1), 'El Principito', '9780156013925', 2001, 'Harcourt', 'books/cover_9780156013925.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Fiódor Dostoyevski' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Literatura Universal' LIMIT 1), 'Crimen y castigo', '9780140449136', 2003, 'Penguin Classics', 'books/cover_9780140449136.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Isabel Allende' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Literatura Universal' LIMIT 1), 'La casa de los espíritus', '9780525433477', 2017, 'Vintage Español', 'books/cover_9780525433477.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Stephen Hawking' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Física y Ciencias' LIMIT 1), 'Historia del tiempo', '9780553380163', 1998, 'Bantam Books', 'books/cover_9780553380163.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Carl Sagan' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Física y Ciencias' LIMIT 1), 'Cosmos', '9780345539434', 2013, 'Ballantine Books', 'books/cover_9780345539434.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Richard P. Feynman' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Física y Ciencias' LIMIT 1), 'Lecciones de física de Feynman Vol. I', '9780465024148', 2011, 'Basic Books', 'books/cover_9780465024148.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Charles Darwin' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Física y Ciencias' LIMIT 1), 'El origen de las especies', '9780451529060', 2003, 'Signet Classic', 'books/cover_9780451529060.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Richard Dawkins' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Física y Ciencias' LIMIT 1), 'El gen egoísta', '9780199291151', 2006, 'Oxford University Press', 'books/cover_9780199291151.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'N. Gregory Mankiw' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Economía y Administración' LIMIT 1), 'Principios de economía', '9781285165875', 2014, 'Cengage Learning', 'books/cover_9781285165875.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Steven D. Levitt' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Economía y Administración' LIMIT 1), 'Freakonomics', '9780060731335', 2009, 'William Morrow', 'books/cover_9780060731335.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Adam Smith' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Economía y Administración' LIMIT 1), 'La riqueza de las naciones', '9780553585971', 2003, 'Bantam Classics', 'books/cover_9780553585971.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Daniel Kahneman' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Economía y Administración' LIMIT 1), 'Pensar rápido, pensar despacio', '9780374533557', 2013, 'Farrar, Straus and Giroux', 'books/cover_9780374533557.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Jim Collins' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Economía y Administración' LIMIT 1), 'Empresas que sobresalen', '9780066620992', 2001, 'HarperBusiness', 'books/cover_9780066620992.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Yuval Noah Harari' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Historia y Filosofía' LIMIT 1), 'Sapiens: De animales a dioses', '9780062316097', 2015, 'Harper', 'books/cover_9780062316097.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Marco Aurelio' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Historia y Filosofía' LIMIT 1), 'Meditaciones', '9780812968255', 2003, 'Modern Library', 'books/cover_9780812968255.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Sun Tzu' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Historia y Filosofía' LIMIT 1), 'El arte de la guerra', '9781590302255', 2005, 'Shambhala', 'books/cover_9781590302255.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Jared Diamond' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Historia y Filosofía' LIMIT 1), 'Armas, gérmenes y acero', '9780393317558', 1999, 'W. W. Norton', 'books/cover_9780393317558.jpg');

-- 7. Ejemplares físicos (2 a 3 copias por obra, cubriendo todos los estados de conservación y disponibilidad)
INSERT IGNORE INTO ejemplares (libro_id, codigo_inventario, ubicacion_estante, estado_conservacion, estado_disponibilidad)
VALUES
    ((SELECT id FROM libros WHERE isbn = '9780262033848' LIMIT 1), 'EJ-2026-00001', 'Estante A-01', 'Bueno', 'Prestado'),
    ((SELECT id FROM libros WHERE isbn = '9780262033848' LIMIT 1), 'EJ-2026-00002', 'Estante A-01', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780262033848' LIMIT 1), 'EJ-2026-00003', 'Estante A-01', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780131103627' LIMIT 1), 'EJ-2026-00004', 'Estante A-01', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780131103627' LIMIT 1), 'EJ-2026-00005', 'Estante A-01', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780131103627' LIMIT 1), 'EJ-2026-00006', 'Estante A-01', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780262510875' LIMIT 1), 'EJ-2026-00007', 'Estante A-02', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780262510875' LIMIT 1), 'EJ-2026-00008', 'Estante A-02', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780262510875' LIMIT 1), 'EJ-2026-00009', 'Estante A-02', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9781118063330' LIMIT 1), 'EJ-2026-00010', 'Estante A-02', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9781118063330' LIMIT 1), 'EJ-2026-00011', 'Estante A-02', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9781118063330' LIMIT 1), 'EJ-2026-00012', 'Estante A-02', 'Regular', 'Prestado'),
    ((SELECT id FROM libros WHERE isbn = '9780133594140' LIMIT 1), 'EJ-2026-00013', 'Estante A-03', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780133594140' LIMIT 1), 'EJ-2026-00014', 'Estante A-03', 'Regular', 'Prestado'),
    ((SELECT id FROM libros WHERE isbn = '9780133594140' LIMIT 1), 'EJ-2026-00015', 'Estante A-03', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780136042594' LIMIT 1), 'EJ-2026-00016', 'Estante A-03', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780136042594' LIMIT 1), 'EJ-2026-00017', 'Estante A-03', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780136042594' LIMIT 1), 'EJ-2026-00018', 'Estante A-03', 'Dañado', 'Baja'),
    ((SELECT id FROM libros WHERE isbn = '9780321486813' LIMIT 1), 'EJ-2026-00019', 'Estante A-04', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780321486813' LIMIT 1), 'EJ-2026-00020', 'Estante A-04', 'Dañado', 'En Mantenimiento'),
    ((SELECT id FROM libros WHERE isbn = '9780321486813' LIMIT 1), 'EJ-2026-00021', 'Estante A-04', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780132350884' LIMIT 1), 'EJ-2026-00022', 'Estante B-01', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780132350884' LIMIT 1), 'EJ-2026-00023', 'Estante B-01', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780132350884' LIMIT 1), 'EJ-2026-00024', 'Estante B-01', 'Regular', 'Prestado'),
    ((SELECT id FROM libros WHERE isbn = '9780201616224' LIMIT 1), 'EJ-2026-00025', 'Estante B-01', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780201616224' LIMIT 1), 'EJ-2026-00026', 'Estante B-01', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780201616224' LIMIT 1), 'EJ-2026-00027', 'Estante B-01', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780201633610' LIMIT 1), 'EJ-2026-00028', 'Estante B-02', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780201633610' LIMIT 1), 'EJ-2026-00029', 'Estante B-02', 'Regular', 'Prestado'),
    ((SELECT id FROM libros WHERE isbn = '9780201633610' LIMIT 1), 'EJ-2026-00030', 'Estante B-02', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780201485677' LIMIT 1), 'EJ-2026-00031', 'Estante B-02', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780201485677' LIMIT 1), 'EJ-2026-00032', 'Estante B-02', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780201485677' LIMIT 1), 'EJ-2026-00033', 'Estante B-02', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780735619678' LIMIT 1), 'EJ-2026-00034', 'Estante B-03', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780735619678' LIMIT 1), 'EJ-2026-00035', 'Estante B-03', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780735619678' LIMIT 1), 'EJ-2026-00036', 'Estante B-03', 'Dañado', 'Baja'),
    ((SELECT id FROM libros WHERE isbn = '9780321125217' LIMIT 1), 'EJ-2026-00037', 'Estante B-03', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780321125217' LIMIT 1), 'EJ-2026-00038', 'Estante B-03', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780321125217' LIMIT 1), 'EJ-2026-00039', 'Estante B-03', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780134494166' LIMIT 1), 'EJ-2026-00040', 'Estante B-04', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780134494166' LIMIT 1), 'EJ-2026-00041', 'Estante B-04', 'Dañado', 'En Mantenimiento'),
    ((SELECT id FROM libros WHERE isbn = '9780134494166' LIMIT 1), 'EJ-2026-00042', 'Estante B-04', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780073523323' LIMIT 1), 'EJ-2026-00043', 'Estante C-01', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780073523323' LIMIT 1), 'EJ-2026-00044', 'Estante C-01', 'Excelente', 'Prestado'),
    ((SELECT id FROM libros WHERE isbn = '9780073523323' LIMIT 1), 'EJ-2026-00045', 'Estante C-01', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780133970777' LIMIT 1), 'EJ-2026-00046', 'Estante C-01', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780133970777' LIMIT 1), 'EJ-2026-00047', 'Estante C-01', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780133970777' LIMIT 1), 'EJ-2026-00048', 'Estante C-01', 'Regular', 'Prestado'),
    ((SELECT id FROM libros WHERE isbn = '9781449373320' LIMIT 1), 'EJ-2026-00049', 'Estante C-02', 'Bueno', 'Prestado'),
    ((SELECT id FROM libros WHERE isbn = '9781449373320' LIMIT 1), 'EJ-2026-00050', 'Estante C-02', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9781449373320' LIMIT 1), 'EJ-2026-00051', 'Estante C-02', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9783950307825' LIMIT 1), 'EJ-2026-00052', 'Estante C-02', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9783950307825' LIMIT 1), 'EJ-2026-00053', 'Estante C-02', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9783950307825' LIMIT 1), 'EJ-2026-00054', 'Estante C-02', 'Dañado', 'Baja'),
    ((SELECT id FROM libros WHERE isbn = '9780596520830' LIMIT 1), 'EJ-2026-00055', 'Estante C-03', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780596520830' LIMIT 1), 'EJ-2026-00056', 'Estante C-03', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780596520830' LIMIT 1), 'EJ-2026-00057', 'Estante C-03', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9781492040347' LIMIT 1), 'EJ-2026-00058', 'Estante C-03', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9781492040347' LIMIT 1), 'EJ-2026-00059', 'Estante C-03', 'Bueno', 'Prestado'),
    ((SELECT id FROM libros WHERE isbn = '9781492040347' LIMIT 1), 'EJ-2026-00060', 'Estante C-03', 'Regular', 'Prestado'),
    ((SELECT id FROM libros WHERE isbn = '9781285741550' LIMIT 1), 'EJ-2026-00061', 'Estante D-01', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9781285741550' LIMIT 1), 'EJ-2026-00062', 'Estante D-01', 'Regular', 'En Mantenimiento'),
    ((SELECT id FROM libros WHERE isbn = '9781285741550' LIMIT 1), 'EJ-2026-00063', 'Estante D-01', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780980232776' LIMIT 1), 'EJ-2026-00064', 'Estante D-01', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780980232776' LIMIT 1), 'EJ-2026-00065', 'Estante D-01', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780980232776' LIMIT 1), 'EJ-2026-00066', 'Estante D-01', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780073383095' LIMIT 1), 'EJ-2026-00067', 'Estante D-02', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780073383095' LIMIT 1), 'EJ-2026-00068', 'Estante D-02', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780073383095' LIMIT 1), 'EJ-2026-00069', 'Estante D-02', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780691119663' LIMIT 1), 'EJ-2026-00070', 'Estante D-02', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780691119663' LIMIT 1), 'EJ-2026-00071', 'Estante D-02', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780691119663' LIMIT 1), 'EJ-2026-00072', 'Estante D-02', 'Dañado', 'Baja'),
    ((SELECT id FROM libros WHERE isbn = '9783319110790' LIMIT 1), 'EJ-2026-00073', 'Estante D-03', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9783319110790' LIMIT 1), 'EJ-2026-00074', 'Estante D-03', 'Regular', 'Prestado'),
    ((SELECT id FROM libros WHERE isbn = '9783319110790' LIMIT 1), 'EJ-2026-00075', 'Estante D-03', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780201558029' LIMIT 1), 'EJ-2026-00076', 'Estante D-03', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780201558029' LIMIT 1), 'EJ-2026-00077', 'Estante D-03', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780307474728' LIMIT 1), 'EJ-2026-00078', 'Estante E-01', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780307474728' LIMIT 1), 'EJ-2026-00079', 'Estante E-01', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9788437604183' LIMIT 1), 'EJ-2026-00080', 'Estante E-01', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9788437604183' LIMIT 1), 'EJ-2026-00081', 'Estante E-01', 'Regular', 'En Mantenimiento'),
    ((SELECT id FROM libros WHERE isbn = '9789681603014' LIMIT 1), 'EJ-2026-00082', 'Estante E-02', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9789681603014' LIMIT 1), 'EJ-2026-00083', 'Estante E-02', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780802130303' LIMIT 1), 'EJ-2026-00084', 'Estante E-02', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780802130303' LIMIT 1), 'EJ-2026-00085', 'Estante E-02', 'Regular', 'Prestado'),
    ((SELECT id FROM libros WHERE isbn = '9788437604572' LIMIT 1), 'EJ-2026-00086', 'Estante E-03', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9788437604572' LIMIT 1), 'EJ-2026-00087', 'Estante E-03', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9788420412146' LIMIT 1), 'EJ-2026-00088', 'Estante E-03', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9788420412146' LIMIT 1), 'EJ-2026-00089', 'Estante E-03', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780451524935' LIMIT 1), 'EJ-2026-00090', 'Estante E-04', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780451524935' LIMIT 1), 'EJ-2026-00091', 'Estante E-04', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780156013925' LIMIT 1), 'EJ-2026-00092', 'Estante E-04', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780156013925' LIMIT 1), 'EJ-2026-00093', 'Estante E-04', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780140449136' LIMIT 1), 'EJ-2026-00094', 'Estante E-05', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780140449136' LIMIT 1), 'EJ-2026-00095', 'Estante E-05', 'Dañado', 'En Mantenimiento'),
    ((SELECT id FROM libros WHERE isbn = '9780525433477' LIMIT 1), 'EJ-2026-00096', 'Estante E-05', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780525433477' LIMIT 1), 'EJ-2026-00097', 'Estante E-05', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780553380163' LIMIT 1), 'EJ-2026-00098', 'Estante F-01', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780553380163' LIMIT 1), 'EJ-2026-00099', 'Estante F-01', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780345539434' LIMIT 1), 'EJ-2026-00100', 'Estante F-01', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780345539434' LIMIT 1), 'EJ-2026-00101', 'Estante F-01', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780465024148' LIMIT 1), 'EJ-2026-00102', 'Estante F-02', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780465024148' LIMIT 1), 'EJ-2026-00103', 'Estante F-02', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780451529060' LIMIT 1), 'EJ-2026-00104', 'Estante F-02', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780451529060' LIMIT 1), 'EJ-2026-00105', 'Estante F-02', 'Bueno', 'Prestado'),
    ((SELECT id FROM libros WHERE isbn = '9780199291151' LIMIT 1), 'EJ-2026-00106', 'Estante F-03', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780199291151' LIMIT 1), 'EJ-2026-00107', 'Estante F-03', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9781285165875' LIMIT 1), 'EJ-2026-00108', 'Estante G-01', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9781285165875' LIMIT 1), 'EJ-2026-00109', 'Estante G-01', 'Dañado', 'En Mantenimiento'),
    ((SELECT id FROM libros WHERE isbn = '9780060731335' LIMIT 1), 'EJ-2026-00110', 'Estante G-01', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780060731335' LIMIT 1), 'EJ-2026-00111', 'Estante G-01', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780553585971' LIMIT 1), 'EJ-2026-00112', 'Estante G-02', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780553585971' LIMIT 1), 'EJ-2026-00113', 'Estante G-02', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780374533557' LIMIT 1), 'EJ-2026-00114', 'Estante G-02', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780374533557' LIMIT 1), 'EJ-2026-00115', 'Estante G-02', 'Regular', 'Prestado'),
    ((SELECT id FROM libros WHERE isbn = '9780066620992' LIMIT 1), 'EJ-2026-00116', 'Estante G-03', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780066620992' LIMIT 1), 'EJ-2026-00117', 'Estante G-03', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780062316097' LIMIT 1), 'EJ-2026-00118', 'Estante H-01', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780062316097' LIMIT 1), 'EJ-2026-00119', 'Estante H-01', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780812968255' LIMIT 1), 'EJ-2026-00120', 'Estante H-01', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780812968255' LIMIT 1), 'EJ-2026-00121', 'Estante H-01', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9781590302255' LIMIT 1), 'EJ-2026-00122', 'Estante H-02', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9781590302255' LIMIT 1), 'EJ-2026-00123', 'Estante H-02', 'Regular', 'En Mantenimiento'),
    ((SELECT id FROM libros WHERE isbn = '9780393317558' LIMIT 1), 'EJ-2026-00124', 'Estante H-02', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780393317558' LIMIT 1), 'EJ-2026-00125', 'Estante H-02', 'Regular', 'Prestado');

-- 8. Préstamos (88 registros distribuidos en los últimos 4 meses respecto a CURDATE())
-- Reglas garantizadas:
--   - Plazos RN-03 calculados dinámicamente desde tipos_usuario (Alumno: 7 días, Docente: 14 días).
--   - 15 préstamos abiertos (fecha_devolucion_real IS NULL) en correspondencia 1:1 con los 15 ejemplares 'Prestado'.
--   - 73 préstamos históricos cerrados ('Devuelto') sin traslapes físicos por ejemplar.
--   - Bibliotecarios 'Inactivo' (EMP-005, EMP-006) solo operan en registros antiguos (>= 75 días atrás).
--   - Usuarios 'Baja' solo poseen historial cerrado antiguo (sin préstamos activos ni adeudos pendientes).
INSERT INTO prestamos (
    usuario_id,
    ejemplar_id,
    bibliotecario_id,
    fecha_salida,
    fecha_compromiso,
    fecha_devolucion_real,
    estado_prestamo
)
SELECT
    u.id,
    e.id,
    b.id,
    DATE_SUB(CURDATE(), INTERVAL seed.dias_atras_salida DAY) AS fecha_salida,
    DATE_ADD(DATE_SUB(CURDATE(), INTERVAL seed.dias_atras_salida DAY), INTERVAL t.dias_prestamo DAY) AS fecha_compromiso,
    CASE
        WHEN seed.dias_atras_devolucion IS NULL THEN NULL
        ELSE DATE_SUB(CURDATE(), INTERVAL seed.dias_atras_devolucion DAY)
    END AS fecha_devolucion_real,
    CASE
        WHEN seed.dias_atras_devolucion IS NOT NULL THEN 'Devuelto'
        WHEN DATE_ADD(DATE_SUB(CURDATE(), INTERVAL seed.dias_atras_salida DAY), INTERVAL t.dias_prestamo DAY) < CURDATE() THEN 'Vencido'
        ELSE 'Activo'
    END AS estado_prestamo
FROM (
    -- =========================================================================
    -- BLOQUE A: Mes -4 (91 a 118 días atrás) — 18 préstamos históricos cerrados
    -- =========================================================================
    SELECT '20200891' AS matricula, 'EJ-2026-00018' AS codigo_inventario, 'EMP-005' AS num_empleado, 118 AS dias_atras_salida, 112 AS dias_atras_devolucion
    UNION ALL SELECT '20221105', 'EJ-2026-00022', 'EMP-006', 116, 110
    UNION ALL SELECT 'DOC-0985', 'EJ-2026-00036', 'EMP-005', 115, 102
    UNION ALL SELECT '20230418', 'EJ-2026-00001', 'EMP-002', 114, 104 -- +3 días retraso (multa Pagada)
    UNION ALL SELECT '20200415', 'EJ-2026-00054', 'EMP-006', 112, 106
    UNION ALL SELECT 'DOC-1042', 'EJ-2026-00043', 'EMP-001', 110, 98
    UNION ALL SELECT '20191122', 'EJ-2026-00078', 'EMP-005', 109, 100 -- +2 días retraso (multa Condonada)
    UNION ALL SELECT '20240112', 'EJ-2026-00049', 'EMP-003', 107, 101
    UNION ALL SELECT '20210633', 'EJ-2026-00010', 'EMP-006', 105, 94  -- +4 días retraso (multa Pagada)
    UNION ALL SELECT 'DOC-1058', 'EJ-2026-00098', 'EMP-002', 104, 92
    UNION ALL SELECT '20240289', 'EJ-2026-00023', 'EMP-004', 102, 96
    UNION ALL SELECT '20230945', 'EJ-2026-00072', 'EMP-005', 101, 95
    UNION ALL SELECT '20220874', 'EJ-2026-00061', 'EMP-006', 99,  87  -- +5 días retraso (multa Pagada)
    UNION ALL SELECT 'DOC-1071', 'EJ-2026-00044', 'EMP-001', 98,  86
    UNION ALL SELECT '20221560', 'EJ-2026-00025', 'EMP-003', 96,  90
    UNION ALL SELECT '20250034', 'EJ-2026-00002', 'EMP-002', 95,  85  -- +3 días retraso (multa Pagada)
    UNION ALL SELECT 'DOC-1089', 'EJ-2026-00118', 'EMP-005', 93,  80
    UNION ALL SELECT '20250178', 'EJ-2026-00090', 'EMP-004', 91,  85

    -- =========================================================================
    -- BLOQUE B: Mes -3 (61 a 90 días atrás) — 18 préstamos históricos cerrados
    -- =========================================================================
    UNION ALL SELECT '20200891', 'EJ-2026-00080', 'EMP-006', 89,  83
    UNION ALL SELECT 'DOC-0985', 'EJ-2026-00108', 'EMP-005', 88,  71  -- +3 días retraso (multa Pagada)
    UNION ALL SELECT '20221105', 'EJ-2026-00001', 'EMP-001', 86,  80
    UNION ALL SELECT '20231209', 'EJ-2026-00028', 'EMP-006', 85,  76  -- +2 días retraso (multa Condonada)
    UNION ALL SELECT '20200415', 'EJ-2026-00092', 'EMP-005', 83,  77
    UNION ALL SELECT 'DOC-1042', 'EJ-2026-00050', 'EMP-002', 82,  70
    UNION ALL SELECT '20230418', 'EJ-2026-00024', 'EMP-003', 80,  74
    UNION ALL SELECT '20191122', 'EJ-2026-00088', 'EMP-006', 79,  73
    UNION ALL SELECT 'DOC-1104', 'EJ-2026-00045', 'EMP-004', 77,  59  -- +4 días retraso (multa Pagada)
    UNION ALL SELECT '20240112', 'EJ-2026-00011', 'EMP-002', 74,  68
    UNION ALL SELECT '20240289', 'EJ-2026-00064', 'EMP-001', 73,  62  -- +4 días retraso (multa Pagada)
    UNION ALL SELECT '20230945', 'EJ-2026-00046', 'EMP-003', 71,  65
    UNION ALL SELECT 'DOC-1058', 'EJ-2026-00100', 'EMP-004', 70,  58
    UNION ALL SELECT '20221560', 'EJ-2026-00079', 'EMP-002', 68,  62
    UNION ALL SELECT '20250034', 'EJ-2026-00022', 'EMP-001', 66,  54  -- +5 días retraso (multa Pagada)
    UNION ALL SELECT 'DOC-1071', 'EJ-2026-00013', 'EMP-003', 65,  52
    UNION ALL SELECT '20250178', 'EJ-2026-00031', 'EMP-004', 63,  57
    UNION ALL SELECT '20221105', 'EJ-2026-00055', 'EMP-002', 61,  52  -- +2 días retraso (multa Pagada)

    -- =========================================================================
    -- BLOQUE C: Mes -2 (31 a 60 días atrás) — 18 préstamos históricos cerrados
    -- =========================================================================
    UNION ALL SELECT 'DOC-1089', 'EJ-2026-00120', 'EMP-001', 59,  47
    UNION ALL SELECT '20230418', 'EJ-2026-00003', 'EMP-002', 58,  52
    UNION ALL SELECT '20240112', 'EJ-2026-00023', 'EMP-003', 56,  45  -- +4 días retraso (multa Pagada)
    UNION ALL SELECT 'DOC-1104', 'EJ-2026-00058', 'EMP-004', 54,  34  -- +6 días retraso (multa Pendiente -> Suspendido)
    UNION ALL SELECT '20240289', 'EJ-2026-00049', 'EMP-001', 52,  46
    UNION ALL SELECT '20230945', 'EJ-2026-00067', 'EMP-002', 50,  44
    UNION ALL SELECT '20221560', 'EJ-2026-00012', 'EMP-003', 48,  39  -- +2 días retraso (multa Condonada)
    UNION ALL SELECT 'DOC-1042', 'EJ-2026-00043', 'EMP-004', 47,  35
    UNION ALL SELECT '20250178', 'EJ-2026-00082', 'EMP-001', 45,  39
    UNION ALL SELECT '20221105', 'EJ-2026-00026', 'EMP-002', 43,  37
    UNION ALL SELECT '20230418', 'EJ-2026-00061', 'EMP-003', 42,  31  -- +4 días retraso (multa Pagada)
    UNION ALL SELECT 'DOC-1058', 'EJ-2026-00102', 'EMP-004', 40,  29
    UNION ALL SELECT '20240112', 'EJ-2026-00047', 'EMP-001', 39,  33
    UNION ALL SELECT '20240289', 'EJ-2026-00004', 'EMP-002', 37,  31
    UNION ALL SELECT '20231209', 'EJ-2026-00020', 'EMP-003', 36,  20  -- +9 días retraso (multa Pendiente -> Suspendido; ejemplar pasó a En Mantenimiento)
    UNION ALL SELECT 'DOC-1071', 'EJ-2026-00051', 'EMP-004', 35,  18  -- +3 días retraso (multa Pagada)
    UNION ALL SELECT '20230945', 'EJ-2026-00037', 'EMP-001', 33,  27
    UNION ALL SELECT '20250178', 'EJ-2026-00078', 'EMP-002', 31,  25

    -- =========================================================================
    -- BLOQUE D: Últimos 30 días (0 a 30 días atrás) — 19 cerrados + 15 abiertos
    -- =========================================================================
    UNION ALL SELECT '20220874', 'EJ-2026-00041', 'EMP-003', 29,  14  -- +8 días retraso (multa Pendiente -> Suspendido; ejemplar pasó a En Mantenimiento)
    UNION ALL SELECT '20221105', 'EJ-2026-00022', 'EMP-001', 28,  22
    UNION ALL SELECT 'DOC-1089', 'EJ-2026-00112', 'EMP-002', 27,  15
    UNION ALL SELECT '20210633', 'EJ-2026-00095', 'EMP-004', 25,  11  -- +7 días retraso (multa Pendiente -> Suspendido; ejemplar pasó a En Mantenimiento)
    UNION ALL SELECT '20230418', 'EJ-2026-00002', 'EMP-001', 24,  18
    UNION ALL SELECT '20240112', 'EJ-2026-00025', 'EMP-003', 22,  12  -- +3 días retraso (multa Pagada)
    UNION ALL SELECT 'DOC-1042', 'EJ-2026-00007', 'EMP-002', 21,  9
    UNION ALL SELECT '20221560', 'EJ-2026-00079', 'EMP-004', 19,  13
    UNION ALL SELECT '20250178', 'EJ-2026-00023', 'EMP-001', 16,  6   -- +3 días retraso (multa Pagada)
    UNION ALL SELECT 'DOC-1058', 'EJ-2026-00045', 'EMP-002', 17,  4
    UNION ALL SELECT '20230945', 'EJ-2026-00010', 'EMP-003', 16,  5   -- +4 días retraso (multa Pendiente -> Activo Bloqueado, desbloqueable)
    UNION ALL SELECT '20250034', 'EJ-2026-00063', 'EMP-004', 15,  3   -- +5 días retraso (multa Pendiente -> Activo Bloqueado junto con préstamo vencido)
    UNION ALL SELECT '20221105', 'EJ-2026-00050', 'EMP-001', 13,  4   -- +2 días retraso (multa Pagada)
    UNION ALL SELECT '20221560', 'EJ-2026-00028', 'EMP-002', 11,  1   -- +3 días retraso (multa Pendiente -> Activo Bloqueado, desbloqueable)
    UNION ALL SELECT 'DOC-1089', 'EJ-2026-00003', 'EMP-003', 17,  0   -- +3 días retraso (devuelto y multa Pagada HOY)
    UNION ALL SELECT '20230418', 'EJ-2026-00073', 'EMP-004', 8,   2
    UNION ALL SELECT 'DOC-1089', 'EJ-2026-00110', 'EMP-001', 6,   1
    UNION ALL SELECT '20250178', 'EJ-2026-00084', 'EMP-002', 5,   0   -- Devuelto en tiempo HOY
    UNION ALL SELECT '20221105', 'EJ-2026-00033', 'EMP-003', 4,   1

    -- =========================================================================
    -- BLOQUE E: 15 Préstamos abiertos (1:1 con los 15 ejemplares 'Prestado')
    -- =========================================================================
    UNION ALL SELECT '20210633', 'EJ-2026-00012', 'EMP-002', 23,  NULL -- Vencido (-16d) | Suspendido
    UNION ALL SELECT 'DOC-1071', 'EJ-2026-00044', 'EMP-001', 22,  NULL -- Vencido (-8d)  | Activo Bloqueado
    UNION ALL SELECT '20240289', 'EJ-2026-00024', 'EMP-003', 12,  NULL -- Vencido (-5d)  | Activo Bloqueado
    UNION ALL SELECT '20250034', 'EJ-2026-00014', 'EMP-004', 9,   NULL -- Vencido (-2d)  | Activo Bloqueado (+ multa pendiente)
    UNION ALL SELECT '20221105', 'EJ-2026-00001', 'EMP-002', 7,   NULL -- Activo (Vence hoy)
    UNION ALL SELECT 'DOC-1042', 'EJ-2026-00049', 'EMP-001', 14,  NULL -- Activo (Vence hoy)
    UNION ALL SELECT '20230418', 'EJ-2026-00029', 'EMP-003', 6,   NULL -- Activo (Mañana)
    UNION ALL SELECT '20221560', 'EJ-2026-00048', 'EMP-004', 6,   NULL -- Activo (Mañana)
    UNION ALL SELECT '20240112', 'EJ-2026-00059', 'EMP-002', 5,   NULL -- Activo (Por vencer +2d)
    UNION ALL SELECT 'DOC-1058', 'EJ-2026-00105', 'EMP-003', 11,  NULL -- Activo (Por vencer +3d)
    UNION ALL SELECT '20240112', 'EJ-2026-00074', 'EMP-001', 3,   NULL -- Activo (En plazo +4d)
    UNION ALL SELECT '20221105', 'EJ-2026-00085', 'EMP-004', 2,   NULL -- Activo (En plazo +5d)
    UNION ALL SELECT '20240112', 'EJ-2026-00115', 'EMP-002', 1,   NULL -- Activo (En plazo +6d) | Cuota 3/3
    UNION ALL SELECT '20230418', 'EJ-2026-00060', 'EMP-001', 0,   NULL -- Activo (En plazo +7d, salida HOY)
    UNION ALL SELECT 'DOC-1042', 'EJ-2026-00125', 'EMP-003', 0,   NULL -- Activo (En plazo +14d, salida HOY)
) AS seed
INNER JOIN usuarios u ON u.matricula_num_emp = seed.matricula
INNER JOIN tipos_usuario t ON t.id = u.tipo_id
INNER JOIN ejemplares e ON e.codigo_inventario = seed.codigo_inventario
INNER JOIN bibliotecarios b ON b.num_empleado = seed.num_empleado
WHERE NOT EXISTS (
    SELECT 1
    FROM prestamos p
    WHERE p.usuario_id = u.id
      AND p.ejemplar_id = e.id
      AND p.fecha_salida = DATE_SUB(CURDATE(), INTERVAL seed.dias_atras_salida DAY)
);

-- 9. Multas (generadas exactamente por cada devolución tardía a $15.00 MXN/día — FINE_RATE_PER_DAY)
-- Cubre todos los estados ('Pendiente', 'Pagada', 'Condonada') a lo largo de los últimos 4 meses.
INSERT IGNORE INTO multas (
    prestamo_id,
    bibliotecario_id,
    dias_retraso,
    monto_total,
    fecha_generacion,
    estado_pago
)
SELECT
    p.id AS prestamo_id,
    b.id AS bibliotecario_id,
    DATEDIFF(p.fecha_devolucion_real, p.fecha_compromiso) AS dias_retraso,
    ROUND(DATEDIFF(p.fecha_devolucion_real, p.fecha_compromiso) * 15.00, 2) AS monto_total,
    p.fecha_devolucion_real AS fecha_generacion,
    seed.estado_pago
FROM (
    -- Mes -4 (5 multas: 4 Pagada, 1 Condonada)
    SELECT '20230418' AS matricula, 'EJ-2026-00001' AS codigo_inventario, 114 AS dias_atras_salida, 'EMP-002' AS num_emp_cobro, 'Pagada' AS estado_pago
    UNION ALL SELECT '20191122', 'EJ-2026-00078', 109, 'EMP-005', 'Condonada'
    UNION ALL SELECT '20210633', 'EJ-2026-00010', 105, 'EMP-006', 'Pagada'
    UNION ALL SELECT '20220874', 'EJ-2026-00061', 99,  'EMP-006', 'Pagada'
    UNION ALL SELECT '20250034', 'EJ-2026-00002', 95,  'EMP-002', 'Pagada'

    -- Mes -3 (6 multas: 5 Pagada, 1 Condonada)
    UNION ALL SELECT 'DOC-0985', 'EJ-2026-00108', 88,  'EMP-005', 'Pagada'
    UNION ALL SELECT '20231209', 'EJ-2026-00028', 85,  'EMP-006', 'Condonada'
    UNION ALL SELECT 'DOC-1104', 'EJ-2026-00045', 77,  'EMP-004', 'Pagada'
    UNION ALL SELECT '20240289', 'EJ-2026-00064', 73,  'EMP-001', 'Pagada'
    UNION ALL SELECT '20250034', 'EJ-2026-00022', 66,  'EMP-001', 'Pagada'
    UNION ALL SELECT '20221105', 'EJ-2026-00055', 61,  'EMP-002', 'Pagada'

    -- Mes -2 (6 multas: 3 Pagada, 1 Condonada, 2 Pendiente)
    UNION ALL SELECT '20240112', 'EJ-2026-00023', 56,  'EMP-003', 'Pagada'
    UNION ALL SELECT 'DOC-1104', 'EJ-2026-00058', 54,  'EMP-004', 'Pendiente'
    UNION ALL SELECT '20221560', 'EJ-2026-00012', 48,  'EMP-003', 'Condonada'
    UNION ALL SELECT '20230418', 'EJ-2026-00061', 42,  'EMP-003', 'Pagada'
    UNION ALL SELECT '20231209', 'EJ-2026-00020', 36,  'EMP-003', 'Pendiente'
    UNION ALL SELECT 'DOC-1071', 'EJ-2026-00051', 35,  'EMP-004', 'Pagada'

    -- Últimos 30 días (9 multas: 4 Pagada [incluye HOY], 5 Pendiente)
    UNION ALL SELECT '20220874', 'EJ-2026-00041', 29,  'EMP-003', 'Pendiente'
    UNION ALL SELECT '20210633', 'EJ-2026-00095', 25,  'EMP-004', 'Pendiente'
    UNION ALL SELECT '20240112', 'EJ-2026-00025', 22,  'EMP-003', 'Pagada'
    UNION ALL SELECT '20250178', 'EJ-2026-00023', 16,  'EMP-001', 'Pagada'
    UNION ALL SELECT '20230945', 'EJ-2026-00010', 16,  'EMP-003', 'Pendiente'
    UNION ALL SELECT '20250034', 'EJ-2026-00063', 15,  'EMP-004', 'Pendiente'
    UNION ALL SELECT '20221105', 'EJ-2026-00050', 13,  'EMP-001', 'Pagada'
    UNION ALL SELECT '20221560', 'EJ-2026-00028', 11,  'EMP-002', 'Pendiente'
    UNION ALL SELECT 'DOC-1089', 'EJ-2026-00003', 17,  'EMP-003', 'Pagada'
) AS seed
INNER JOIN usuarios u ON u.matricula_num_emp = seed.matricula
INNER JOIN ejemplares e ON e.codigo_inventario = seed.codigo_inventario
INNER JOIN prestamos p
    ON p.usuario_id = u.id
   AND p.ejemplar_id = e.id
   AND p.fecha_salida = DATE_SUB(CURDATE(), INTERVAL seed.dias_atras_salida DAY)
INNER JOIN bibliotecarios b ON b.num_empleado = seed.num_emp_cobro
WHERE p.fecha_devolucion_real IS NOT NULL
  AND p.fecha_devolucion_real > p.fecha_compromiso;
