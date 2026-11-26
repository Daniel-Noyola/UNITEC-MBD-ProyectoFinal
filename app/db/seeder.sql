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
    ((SELECT id FROM autores WHERE nombre_autor = 'Thomas H. Cormen' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ciencias Computacionales' LIMIT 1), 'Introduction to Algorithms', '9780262033848', 2009, 'MIT Press', 'books/cover_9780262033848.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Brian W. Kernighan' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ciencias Computacionales' LIMIT 1), 'The C Programming Language', '9780131103627', 1988, 'Prentice Hall', 'books/cover_9780131103627.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Harold Abelson' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ciencias Computacionales' LIMIT 1), 'Structure and Interpretation of Computer Programs', '9780262510875', 1996, 'MIT Press', 'books/cover_9780262510875.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Abraham Silberschatz' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ciencias Computacionales' LIMIT 1), 'Operating System Concepts', '9781118063330', 2012, 'Wiley', 'books/cover_9781118063330.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'James F. Kurose' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ciencias Computacionales' LIMIT 1), 'Computer Networking: A Top-Down Approach', '9780133594140', 2016, 'Pearson', 'books/cover_9780133594140.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Stuart Russell' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ciencias Computacionales' LIMIT 1), 'Artificial Intelligence: A Modern Approach', '9780136042594', 2009, 'Prentice Hall', 'books/cover_9780136042594.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Alfred V. Aho' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ciencias Computacionales' LIMIT 1), 'Compilers: Principles, Techniques, and Tools', '9780321486813', 2006, 'Addison-Wesley', 'books/cover_9780321486813.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Robert C. Martin' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ingeniería de Software' LIMIT 1), 'Clean Code', '9780132350884', 2008, 'Prentice Hall', 'books/cover_9780132350884.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Andrew Hunt' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ingeniería de Software' LIMIT 1), 'The Pragmatic Programmer', '9780201616224', 1999, 'Addison-Wesley', 'books/cover_9780201616224.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Erich Gamma' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ingeniería de Software' LIMIT 1), 'Design Patterns', '9780201633610', 1994, 'Addison-Wesley', 'books/cover_9780201633610.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Martin Fowler' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ingeniería de Software' LIMIT 1), 'Refactoring', '9780201485677', 1999, 'Addison-Wesley', 'books/cover_9780201485677.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Steve McConnell' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ingeniería de Software' LIMIT 1), 'Code Complete', '9780735619678', 2004, 'Microsoft Press', 'books/cover_9780735619678.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Eric Evans' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ingeniería de Software' LIMIT 1), 'Domain-Driven Design', '9780321125217', 2003, 'Addison-Wesley', 'books/cover_9780321125217.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Robert C. Martin' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Ingeniería de Software' LIMIT 1), 'Clean Architecture', '9780134494166', 2017, 'Prentice Hall', 'books/cover_9780134494166.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Abraham Silberschatz' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Bases de Datos' LIMIT 1), 'Database System Concepts', '9780073523323', 2010, 'McGraw-Hill', 'books/cover_9780073523323.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Ramez Elmasri' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Bases de Datos' LIMIT 1), 'Fundamentals of Database Systems', '9780133970777', 2015, 'Pearson', 'books/cover_9780133970777.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Martin Kleppmann' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Bases de Datos' LIMIT 1), 'Designing Data-Intensive Applications', '9781449373320', 2017, 'O''Reilly Media', 'books/cover_9781449373320.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Markus Winand' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Bases de Datos' LIMIT 1), 'SQL Performance Explained', '9783950307825', 2012, 'Winand', 'books/cover_9783950307825.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Alan Beaulieu' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Bases de Datos' LIMIT 1), 'Learning SQL', '9780596520830', 2009, 'O''Reilly Media', 'books/cover_9780596520830.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Alex Petrov' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Bases de Datos' LIMIT 1), 'Database Internals', '9781492040347', 2019, 'O''Reilly Media', 'books/cover_9781492040347.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'James Stewart' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Matemáticas' LIMIT 1), 'Calculus: Early Transcendentals', '9781285741550', 2015, 'Cengage Learning', 'books/cover_9781285741550.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Gilbert Strang' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Matemáticas' LIMIT 1), 'Introduction to Linear Algebra', '9780980232776', 2016, 'Wellesley-Cambridge', 'books/cover_9780980232776.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Kenneth H. Rosen' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Matemáticas' LIMIT 1), 'Discrete Mathematics and Its Applications', '9780073383095', 2011, 'McGraw-Hill', 'books/cover_9780073383095.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'George Pólya' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Matemáticas' LIMIT 1), 'How to Solve It', '9780691119663', 2004, 'Princeton University Press', 'books/cover_9780691119663.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Sheldon Axler' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Matemáticas' LIMIT 1), 'Linear Algebra Done Right', '9783319110790', 2015, 'Springer', 'books/cover_9783319110790.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Ronald L. Graham' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Matemáticas' LIMIT 1), 'Concrete Mathematics', '9780201558029', 1994, 'Addison-Wesley', 'books/cover_9780201558029.jpg'),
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
    ((SELECT id FROM autores WHERE nombre_autor = 'Stephen Hawking' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Física y Ciencias' LIMIT 1), 'A Brief History of Time', '9780553380163', 1998, 'Bantam Books', 'books/cover_9780553380163.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Carl Sagan' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Física y Ciencias' LIMIT 1), 'Cosmos', '9780345539434', 2013, 'Ballantine Books', 'books/cover_9780345539434.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Richard P. Feynman' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Física y Ciencias' LIMIT 1), 'The Feynman Lectures on Physics Vol. I', '9780465024148', 2011, 'Basic Books', 'books/cover_9780465024148.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Charles Darwin' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Física y Ciencias' LIMIT 1), 'The Origin of Species', '9780451529060', 2003, 'Signet Classic', 'books/cover_9780451529060.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Richard Dawkins' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Física y Ciencias' LIMIT 1), 'The Selfish Gene', '9780199291151', 2006, 'Oxford University Press', 'books/cover_9780199291151.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'N. Gregory Mankiw' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Economía y Administración' LIMIT 1), 'Principles of Economics', '9781285165875', 2014, 'Cengage Learning', 'books/cover_9781285165875.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Steven D. Levitt' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Economía y Administración' LIMIT 1), 'Freakonomics', '9780060731335', 2009, 'William Morrow', 'books/cover_9780060731335.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Adam Smith' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Economía y Administración' LIMIT 1), 'The Wealth of Nations', '9780553585971', 2003, 'Bantam Classics', 'books/cover_9780553585971.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Daniel Kahneman' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Economía y Administración' LIMIT 1), 'Thinking, Fast and Slow', '9780374533557', 2013, 'Farrar, Straus and Giroux', 'books/cover_9780374533557.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Jim Collins' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Economía y Administración' LIMIT 1), 'Good to Great', '9780066620992', 2001, 'HarperBusiness', 'books/cover_9780066620992.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Yuval Noah Harari' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Historia y Filosofía' LIMIT 1), 'Sapiens: A Brief History of Humankind', '9780062316097', 2015, 'Harper', 'books/cover_9780062316097.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Marco Aurelio' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Historia y Filosofía' LIMIT 1), 'Meditations', '9780812968255', 2003, 'Modern Library', 'books/cover_9780812968255.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Sun Tzu' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Historia y Filosofía' LIMIT 1), 'The Art of War', '9781590302255', 2005, 'Shambhala', 'books/cover_9781590302255.jpg'),
    ((SELECT id FROM autores WHERE nombre_autor = 'Jared Diamond' LIMIT 1), (SELECT id FROM categorias WHERE nombre_categoria = 'Historia y Filosofía' LIMIT 1), 'Guns, Germs, and Steel', '9780393317558', 1999, 'W. W. Norton', 'books/cover_9780393317558.jpg');

-- 7. Ejemplares físicos (2 a 3 copias por obra, cubriendo todos los estados de conservación y disponibilidad)
INSERT IGNORE INTO ejemplares (libro_id, codigo_inventario, ubicacion_estante, estado_conservacion, estado_disponibilidad)
VALUES
    ((SELECT id FROM libros WHERE isbn = '9780262033848' LIMIT 1), 'EJ-2026-00001', 'Estante A-01', 'Bueno', 'Disponible'),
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
    ((SELECT id FROM libros WHERE isbn = '9780136042594' LIMIT 1), 'EJ-2026-00018', 'Estante A-03', 'Excelente', 'Baja'),
    ((SELECT id FROM libros WHERE isbn = '9780321486813' LIMIT 1), 'EJ-2026-00019', 'Estante A-04', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780321486813' LIMIT 1), 'EJ-2026-00020', 'Estante A-04', 'Excelente', 'En Mantenimiento'),
    ((SELECT id FROM libros WHERE isbn = '9780321486813' LIMIT 1), 'EJ-2026-00021', 'Estante A-04', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780132350884' LIMIT 1), 'EJ-2026-00022', 'Estante B-01', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780132350884' LIMIT 1), 'EJ-2026-00023', 'Estante B-01', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780132350884' LIMIT 1), 'EJ-2026-00024', 'Estante B-01', 'Regular', 'Prestado'),
    ((SELECT id FROM libros WHERE isbn = '9780201616224' LIMIT 1), 'EJ-2026-00025', 'Estante B-01', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780201616224' LIMIT 1), 'EJ-2026-00026', 'Estante B-01', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780201616224' LIMIT 1), 'EJ-2026-00027', 'Estante B-01', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780201633610' LIMIT 1), 'EJ-2026-00028', 'Estante B-02', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780201633610' LIMIT 1), 'EJ-2026-00029', 'Estante B-02', 'Dañado', 'Prestado'),
    ((SELECT id FROM libros WHERE isbn = '9780201633610' LIMIT 1), 'EJ-2026-00030', 'Estante B-02', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780201485677' LIMIT 1), 'EJ-2026-00031', 'Estante B-02', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780201485677' LIMIT 1), 'EJ-2026-00032', 'Estante B-02', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780201485677' LIMIT 1), 'EJ-2026-00033', 'Estante B-02', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780735619678' LIMIT 1), 'EJ-2026-00034', 'Estante B-03', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780735619678' LIMIT 1), 'EJ-2026-00035', 'Estante B-03', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780735619678' LIMIT 1), 'EJ-2026-00036', 'Estante B-03', 'Regular', 'Baja'),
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
    ((SELECT id FROM libros WHERE isbn = '9781449373320' LIMIT 1), 'EJ-2026-00049', 'Estante C-02', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9781449373320' LIMIT 1), 'EJ-2026-00050', 'Estante C-02', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9781449373320' LIMIT 1), 'EJ-2026-00051', 'Estante C-02', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9783950307825' LIMIT 1), 'EJ-2026-00052', 'Estante C-02', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9783950307825' LIMIT 1), 'EJ-2026-00053', 'Estante C-02', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9783950307825' LIMIT 1), 'EJ-2026-00054', 'Estante C-02', 'Excelente', 'Baja'),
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
    ((SELECT id FROM libros WHERE isbn = '9780691119663' LIMIT 1), 'EJ-2026-00072', 'Estante D-02', 'Regular', 'Baja'),
    ((SELECT id FROM libros WHERE isbn = '9783319110790' LIMIT 1), 'EJ-2026-00073', 'Estante D-03', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9783319110790' LIMIT 1), 'EJ-2026-00074', 'Estante D-03', 'Regular', 'Prestado'),
    ((SELECT id FROM libros WHERE isbn = '9783319110790' LIMIT 1), 'EJ-2026-00075', 'Estante D-03', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780201558029' LIMIT 1), 'EJ-2026-00076', 'Estante D-03', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780201558029' LIMIT 1), 'EJ-2026-00077', 'Estante D-03', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780307474728' LIMIT 1), 'EJ-2026-00078', 'Estante E-01', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780307474728' LIMIT 1), 'EJ-2026-00079', 'Estante E-01', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9788437604183' LIMIT 1), 'EJ-2026-00080', 'Estante E-01', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9788437604183' LIMIT 1), 'EJ-2026-00081', 'Estante E-01', 'Bueno', 'En Mantenimiento'),
    ((SELECT id FROM libros WHERE isbn = '9789681603014' LIMIT 1), 'EJ-2026-00082', 'Estante E-02', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9789681603014' LIMIT 1), 'EJ-2026-00083', 'Estante E-02', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780802130303' LIMIT 1), 'EJ-2026-00084', 'Estante E-02', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780802130303' LIMIT 1), 'EJ-2026-00085', 'Estante E-02', 'Dañado', 'Prestado'),
    ((SELECT id FROM libros WHERE isbn = '9788437604572' LIMIT 1), 'EJ-2026-00086', 'Estante E-03', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9788437604572' LIMIT 1), 'EJ-2026-00087', 'Estante E-03', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9788420412146' LIMIT 1), 'EJ-2026-00088', 'Estante E-03', 'Excelente', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9788420412146' LIMIT 1), 'EJ-2026-00089', 'Estante E-03', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780451524935' LIMIT 1), 'EJ-2026-00090', 'Estante E-04', 'Bueno', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780451524935' LIMIT 1), 'EJ-2026-00091', 'Estante E-04', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780156013925' LIMIT 1), 'EJ-2026-00092', 'Estante E-04', 'Regular', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780156013925' LIMIT 1), 'EJ-2026-00093', 'Estante E-04', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780140449136' LIMIT 1), 'EJ-2026-00094', 'Estante E-05', 'Dañado', 'Disponible'),
    ((SELECT id FROM libros WHERE isbn = '9780140449136' LIMIT 1), 'EJ-2026-00095', 'Estante E-05', 'Excelente', 'En Mantenimiento'),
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
    ((SELECT id FROM libros WHERE isbn = '9780393317558' LIMIT 1), 'EJ-2026-00125', 'Estante H-02', 'Dañado', 'Prestado');
