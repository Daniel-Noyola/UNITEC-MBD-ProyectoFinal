<?php
declare(strict_types=1);

require_once __DIR__ . '/../connection.php';

/**
 * Obtiene el catálogo completo de autores ordenados alfabéticamente.
 *
 * @return list<array{id: int, nombre_autor: string, nacionalidad: string}>
 */
function getAllAuthors(): array
{
    $pdo = getDbConnection();

    $sql = 'SELECT id, nombre_autor, nacionalidad
            FROM autores
            ORDER BY nombre_autor ASC';

    $rows = $pdo->query($sql)->fetchAll();

    return array_map(
        static fn (array $row): array => [
            'id' => (int) $row['id'],
            'nombre_autor' => (string) $row['nombre_autor'],
            'nacionalidad' => (string) $row['nacionalidad'],
        ],
        $rows
    );
}

/**
 * Obtiene el catálogo completo de categorías temáticas ordenadas alfabéticamente.
 *
 * @return list<array{id: int, nombre_categoria: string, descripcion: ?string}>
 */
function getAllCategories(): array
{
    $pdo = getDbConnection();

    $sql = 'SELECT id, nombre_categoria, descripcion
            FROM categorias
            ORDER BY nombre_categoria ASC';

    $rows = $pdo->query($sql)->fetchAll();

    return array_map(
        static fn (array $row): array => [
            'id' => (int) $row['id'],
            'nombre_categoria' => (string) $row['nombre_categoria'],
            'descripcion' => $row['descripcion'] !== null ? (string) $row['descripcion'] : null,
        ],
        $rows
    );
}

function existsAuthorById(int $authorId): bool
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare('SELECT 1 FROM autores WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $authorId]);
    return $stmt->fetchColumn() !== false;
}

function existsCategoryById(int $categoryId): bool
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare('SELECT 1 FROM categorias WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $categoryId]);
    return $stmt->fetchColumn() !== false;
}

/**
 * Lista las obras del catálogo con sus datos de autor, categoría y conteo de ejemplares físicos.
 *
 * @return list<array{
 *     id: int,
 *     autor_id: int,
 *     categoria_id: int,
 *     titulo: string,
 *     isbn: string,
 *     anio_publicacion: int,
 *     editorial: string,
 *     portada_ruta: ?string,
 *     nombre_autor: string,
 *     nombre_categoria: string,
 *     primary_location: string,
 *     total_copies: int,
 *     available_copies: int,
 *     loaned_copies: int,
 *     maintenance_copies: int,
 *     retired_copies: int
 * }>
 */
function getCatalogBooks(
    ?string $search = null,
    ?int $categoryId = null,
    ?string $availabilityFilter = null
): array {
    $pdo = getDbConnection();

    $conditions = [];
    $params = [];

    $trimmedSearch = trim((string) $search);
    if ($trimmedSearch !== '') {
        $likePattern = '%' . $trimmedSearch . '%';
        $conditions[] = '(l.titulo LIKE :search_title OR a.nombre_autor LIKE :search_author OR l.isbn LIKE :search_isbn OR c.nombre_categoria LIKE :search_category OR l.editorial LIKE :search_editorial)';
        $params['search_title'] = $likePattern;
        $params['search_author'] = $likePattern;
        $params['search_isbn'] = $likePattern;
        $params['search_category'] = $likePattern;
        $params['search_editorial'] = $likePattern;
    }

    if ($categoryId !== null && $categoryId > 0) {
        $conditions[] = 'l.categoria_id = :category_id';
        $params['category_id'] = $categoryId;
    }

    if ($availabilityFilter === 'Disponible') {
        $conditions[] = 'COALESCE(e_stats.available_copies, 0) > 0';
    } elseif ($availabilityFilter === 'Prestado') {
        $conditions[] = 'COALESCE(e_stats.loaned_copies, 0) > 0';
    } elseif ($availabilityFilter === 'En Mantenimiento') {
        $conditions[] = 'COALESCE(e_stats.maintenance_copies, 0) > 0';
    } elseif ($availabilityFilter === 'Baja') {
        $conditions[] = 'COALESCE(e_stats.retired_copies, 0) > 0';
    }

    $sql = "SELECT
                l.id,
                l.autor_id,
                l.categoria_id,
                l.titulo,
                l.isbn,
                l.anio_publicacion,
                l.editorial,
                l.portada_ruta,
                a.nombre_autor,
                c.nombre_categoria,
                COALESCE(e_stats.primary_location, 'Sin asignar') AS primary_location,
                COALESCE(e_stats.total_copies, 0) AS total_copies,
                COALESCE(e_stats.available_copies, 0) AS available_copies,
                COALESCE(e_stats.loaned_copies, 0) AS loaned_copies,
                COALESCE(e_stats.maintenance_copies, 0) AS maintenance_copies,
                COALESCE(e_stats.retired_copies, 0) AS retired_copies
            FROM libros l
            INNER JOIN autores a ON a.id = l.autor_id
            INNER JOIN categorias c ON c.id = l.categoria_id
            LEFT JOIN (
                SELECT
                    libro_id,
                    MIN(ubicacion_estante) AS primary_location,
                    COUNT(*) AS total_copies,
                    SUM(CASE WHEN estado_disponibilidad = 'Disponible' THEN 1 ELSE 0 END) AS available_copies,
                    SUM(CASE WHEN estado_disponibilidad = 'Prestado' THEN 1 ELSE 0 END) AS loaned_copies,
                    SUM(CASE WHEN estado_disponibilidad = 'En Mantenimiento' THEN 1 ELSE 0 END) AS maintenance_copies,
                    SUM(CASE WHEN estado_disponibilidad = 'Baja' THEN 1 ELSE 0 END) AS retired_copies
                FROM ejemplares
                GROUP BY libro_id
            ) e_stats ON e_stats.libro_id = l.id";

    if ($conditions !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $sql .= ' ORDER BY l.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $rows = $stmt->fetchAll();

    return array_map(
        static fn (array $row): array => [
            'id' => (int) $row['id'],
            'autor_id' => (int) $row['autor_id'],
            'categoria_id' => (int) $row['categoria_id'],
            'titulo' => (string) $row['titulo'],
            'isbn' => (string) $row['isbn'],
            'anio_publicacion' => (int) $row['anio_publicacion'],
            'editorial' => (string) $row['editorial'],
            'portada_ruta' => $row['portada_ruta'] !== null ? (string) $row['portada_ruta'] : null,
            'nombre_autor' => (string) $row['nombre_autor'],
            'nombre_categoria' => (string) $row['nombre_categoria'],
            'primary_location' => (string) $row['primary_location'],
            'total_copies' => (int) $row['total_copies'],
            'available_copies' => (int) $row['available_copies'],
            'loaned_copies' => (int) $row['loaned_copies'],
            'maintenance_copies' => (int) $row['maintenance_copies'],
            'retired_copies' => (int) $row['retired_copies'],
        ],
        $rows
    );
}

/**
 * Obtiene la ficha bibliográfica completa de una obra y la lista de sus ejemplares físicos.
 *
 * @return ?array{
 *     book: array{
 *         id: int,
 *         autor_id: int,
 *         categoria_id: int,
 *         titulo: string,
 *         isbn: string,
 *         anio_publicacion: int,
 *         editorial: string,
 *         portada_ruta: ?string,
 *         nombre_autor: string,
 *         nacionalidad: string,
 *         nombre_categoria: string
 *     },
 *     copies: list<array{
 *         id: int,
 *         libro_id: int,
 *         codigo_inventario: string,
 *         ubicacion_estante: string,
 *         estado_conservacion: string,
 *         estado_disponibilidad: string
 *     }>,
 *     available_copies: int,
 *     total_copies: int
 * }
 */
function getBookWithCopies(int $bookId): ?array
{
    $pdo = getDbConnection();

    $bookSql = 'SELECT
                    l.id,
                    l.autor_id,
                    l.categoria_id,
                    l.titulo,
                    l.isbn,
                    l.anio_publicacion,
                    l.editorial,
                    l.portada_ruta,
                    a.nombre_autor,
                    a.nacionalidad,
                    c.nombre_categoria
                FROM libros l
                INNER JOIN autores a ON a.id = l.autor_id
                INNER JOIN categorias c ON c.id = l.categoria_id
                WHERE l.id = :book_id
                LIMIT 1';

    $bookStmt = $pdo->prepare($bookSql);
    $bookStmt->execute(['book_id' => $bookId]);
    $bookRow = $bookStmt->fetch();

    if (!is_array($bookRow)) {
        return null;
    }

    $copiesSql = "SELECT
                      id,
                      libro_id,
                      codigo_inventario,
                      ubicacion_estante,
                      estado_conservacion,
                      estado_disponibilidad
                  FROM ejemplares
                  WHERE libro_id = :book_id
                  ORDER BY
                    CASE estado_disponibilidad
                        WHEN 'Disponible' THEN 1
                        WHEN 'Prestado' THEN 2
                        WHEN 'En Mantenimiento' THEN 3
                        ELSE 4
                    END,
                    id ASC";

    $copiesStmt = $pdo->prepare($copiesSql);
    $copiesStmt->execute(['book_id' => $bookId]);
    $copyRows = $copiesStmt->fetchAll();

    $copies = [];
    $availableCount = 0;

    foreach ($copyRows as $copyRow) {
        $availability = (string) $copyRow['estado_disponibilidad'];
        if ($availability === 'Disponible') {
            $availableCount++;
        }

        $copies[] = [
            'id' => (int) $copyRow['id'],
            'libro_id' => (int) $copyRow['libro_id'],
            'codigo_inventario' => (string) $copyRow['codigo_inventario'],
            'ubicacion_estante' => (string) $copyRow['ubicacion_estante'],
            'estado_conservacion' => (string) $copyRow['estado_conservacion'],
            'estado_disponibilidad' => $availability,
        ];
    }

    return [
        'book' => [
            'id' => (int) $bookRow['id'],
            'autor_id' => (int) $bookRow['autor_id'],
            'categoria_id' => (int) $bookRow['categoria_id'],
            'titulo' => (string) $bookRow['titulo'],
            'isbn' => (string) $bookRow['isbn'],
            'anio_publicacion' => (int) $bookRow['anio_publicacion'],
            'editorial' => (string) $bookRow['editorial'],
            'portada_ruta' => $bookRow['portada_ruta'] !== null ? (string) $bookRow['portada_ruta'] : null,
            'nombre_autor' => (string) $bookRow['nombre_autor'],
            'nacionalidad' => (string) $bookRow['nacionalidad'],
            'nombre_categoria' => (string) $bookRow['nombre_categoria'],
        ],
        'copies' => $copies,
        'available_copies' => $availableCount,
        'total_copies' => count($copies),
    ];
}

/**
 * Busca una obra por clave primaria.
 *
 * @return ?array{
 *     id: int,
 *     autor_id: int,
 *     categoria_id: int,
 *     titulo: string,
 *     isbn: string,
 *     anio_publicacion: int,
 *     editorial: string,
 *     portada_ruta: ?string
 * }
 */
function findBookById(int $id): ?array
{
    $pdo = getDbConnection();
    $stmt = $pdo->prepare('SELECT id, autor_id, categoria_id, titulo, isbn, anio_publicacion, editorial, portada_ruta FROM libros WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();

    if (!is_array($row)) {
        return null;
    }

    return [
        'id' => (int) $row['id'],
        'autor_id' => (int) $row['autor_id'],
        'categoria_id' => (int) $row['categoria_id'],
        'titulo' => (string) $row['titulo'],
        'isbn' => (string) $row['isbn'],
        'anio_publicacion' => (int) $row['anio_publicacion'],
        'editorial' => (string) $row['editorial'],
        'portada_ruta' => $row['portada_ruta'] !== null ? (string) $row['portada_ruta'] : null,
    ];
}

function existsBookByIsbn(string $isbn, ?int $excludeId = null): bool
{
    $pdo = getDbConnection();
    $sql = 'SELECT 1 FROM libros WHERE isbn = :isbn';
    $params = ['isbn' => $isbn];

    if ($excludeId !== null) {
        $sql .= ' AND id <> :exclude_id';
        $params['exclude_id'] = $excludeId;
    }

    $sql .= ' LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchColumn() !== false;
}

function createBook(
    int $authorId,
    int $categoryId,
    string $title,
    string $isbn,
    int $year,
    string $editorial,
    ?string $coverPath
): int {
    $pdo = getDbConnection();

    $sql = 'INSERT INTO libros (autor_id, categoria_id, titulo, isbn, anio_publicacion, editorial, portada_ruta)
            VALUES (:author_id, :category_id, :title, :isbn, :year, :editorial, :cover_path)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'author_id' => $authorId,
        'category_id' => $categoryId,
        'title' => $title,
        'isbn' => $isbn,
        'year' => $year,
        'editorial' => $editorial,
        'cover_path' => $coverPath,
    ]);

    return (int) $pdo->lastInsertId();
}

function updateBook(
    int $id,
    int $authorId,
    int $categoryId,
    string $title,
    string $isbn,
    int $year,
    string $editorial,
    ?string $coverPath
): bool {
    $pdo = getDbConnection();

    $sql = 'UPDATE libros
            SET autor_id = :author_id,
                categoria_id = :category_id,
                titulo = :title,
                isbn = :isbn,
                anio_publicacion = :year,
                editorial = :editorial,
                portada_ruta = :cover_path
            WHERE id = :id';

    $stmt = $pdo->prepare($sql);

    return $stmt->execute([
        'author_id' => $authorId,
        'category_id' => $categoryId,
        'title' => $title,
        'isbn' => $isbn,
        'year' => $year,
        'editorial' => $editorial,
        'cover_path' => $coverPath,
        'id' => $id,
    ]);
}

function existsCopyByInventoryCode(string $inventoryCode, ?int $excludeId = null): bool
{
    $pdo = getDbConnection();
    $sql = 'SELECT 1 FROM ejemplares WHERE codigo_inventario = :code';
    $params = ['code' => $inventoryCode];

    if ($excludeId !== null) {
        $sql .= ' AND id <> :exclude_id';
        $params['exclude_id'] = $excludeId;
    }

    $sql .= ' LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchColumn() !== false;
}

function createCopy(
    int $bookId,
    string $inventoryCode,
    string $shelfLocation,
    string $conservation,
    string $availability = 'Disponible'
): int {
    $pdo = getDbConnection();

    $sql = 'INSERT INTO ejemplares (libro_id, codigo_inventario, ubicacion_estante, estado_conservacion, estado_disponibilidad)
            VALUES (:book_id, :code, :shelf, :conservation, :availability)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'book_id' => $bookId,
        'code' => $inventoryCode,
        'shelf' => $shelfLocation,
        'conservation' => $conservation,
        'availability' => $availability,
    ]);

    return (int) $pdo->lastInsertId();
}

function updateCopy(
    int $copyId,
    string $shelfLocation,
    string $conservation,
    string $availability
): bool {
    $pdo = getDbConnection();

    $sql = 'UPDATE ejemplares
            SET ubicacion_estante = :shelf,
                estado_conservacion = :conservation,
                estado_disponibilidad = :availability
            WHERE id = :id';

    $stmt = $pdo->prepare($sql);

    return $stmt->execute([
        'shelf' => $shelfLocation,
        'conservation' => $conservation,
        'availability' => $availability,
        'id' => $copyId,
    ]);
}
