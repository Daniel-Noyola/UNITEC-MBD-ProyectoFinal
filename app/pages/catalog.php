<?php
declare(strict_types=1);

require_once __DIR__ . '/../db/connection.php';
require_once __DIR__ . '/../db/repositories/catalog_repo.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/flash.php';
require_once __DIR__ . '/../helpers/upload.php';

requireAuthentication('login.php');

$currentLibrarian = getAuthenticatedLibrarian();
if ($currentLibrarian === null) {
    header('Location: login.php');
    exit;
}

$searchQuery = trim((string) ($_GET['q'] ?? ''));
$rawCategory = (string) ($_GET['category'] ?? 'all');
$categoryFilter = ctype_digit($rawCategory) && (int) $rawCategory > 0 ? (int) $rawCategory : null;

$rawStatus = (string) ($_GET['status'] ?? 'all');
$validStatuses = ['all', 'Disponible', 'Prestado', 'En Mantenimiento', 'Baja'];
$statusFilter = in_array($rawStatus, $validStatuses, true) ? $rawStatus : 'all';

$rawSelected = (string) ($_GET['selected'] ?? '');
$selectedBookId = ctype_digit($rawSelected) && (int) $rawSelected > 0 ? (int) $rawSelected : null;

$buildCatalogUrl = static function (
    string $search,
    ?int $categoryId,
    string $status,
    ?int $selectedId = null
): string {
    $params = [];
    if ($search !== '') {
        $params['q'] = $search;
    }
    if ($categoryId !== null && $categoryId > 0) {
        $params['category'] = $categoryId;
    }
    if ($status !== 'all') {
        $params['status'] = $status;
    }
    if ($selectedId !== null && $selectedId > 0) {
        $params['selected'] = $selectedId;
    }

    return $params === [] ? 'catalog.php' : 'catalog.php?' . http_build_query($params);
};

$validateBookFields = static function (
    int $authorId,
    int $categoryId,
    string $title,
    string $isbn,
    int $year,
    string $editorial,
    ?int $excludeId = null
): ?string {
    if ($title === '') {
        return 'El título de la obra es obligatorio.';
    }
    if (mb_strlen($title) > 150) {
        return 'El título no puede superar 150 caracteres.';
    }
    if ($isbn === '') {
        return 'El código ISBN es obligatorio.';
    }
    if (mb_strlen($isbn) > 20) {
        return 'El ISBN no puede superar 20 caracteres.';
    }
    if ($year < 1000 || $year > 2100) {
        return 'El año de publicación debe estar entre 1000 y 2100.';
    }
    if ($authorId <= 0 || !existsAuthorById($authorId)) {
        return 'Seleccione un autor válido.';
    }
    if ($categoryId <= 0 || !existsCategoryById($categoryId)) {
        return 'Seleccione una categoría válida.';
    }
    if ($editorial === '') {
        return 'La editorial es obligatoria.';
    }
    if (mb_strlen($editorial) > 80) {
        return 'La editorial no puede superar 80 caracteres.';
    }
    if (existsBookByIsbn($isbn, $excludeId)) {
        return 'Ya existe una obra registrada con ese ISBN.';
    }

    return null;
};

$flash = consumeFlashMessage();
$formError = null;
$openModal = null;
$dbError = null;

$authors = [];
$categories = [];

try {
    $authors = getAllAuthors();
    $categories = getAllCategories();
} catch (Throwable $exception) {
    $dbError = 'No fue posible consultar autores y categorías. Verifique la conexión con MySQL.';
}

$createBookForm = [
    'titulo' => '',
    'isbn' => '',
    'anio_publicacion' => '',
    'autor_id' => 0,
    'categoria_id' => 0,
    'editorial' => '',
];

$editBookForm = [
    'id' => 0,
    'titulo' => '',
    'isbn' => '',
    'anio_publicacion' => '',
    'autor_id' => 0,
    'categoria_id' => 0,
    'editorial' => '',
    'portada_ruta' => '',
];

$createCopyForm = [
    'libro_id' => 0,
    'codigo_inventario' => '',
    'ubicacion_estante' => '',
    'estado_conservacion' => 'Bueno',
    'estado_disponibilidad' => 'Disponible',
];

$validConservations = ['Excelente', 'Bueno', 'Regular', 'Dañado'];
$validAvailabilities = ['Disponible', 'Prestado', 'En Mantenimiento', 'Baja'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null;
    $action = (string) ($_POST['action'] ?? '');

    if (!verifyCsrfToken($csrfToken)) {
        setFlashMessage('error', 'La solicitud expiró o no es válida. Intente nuevamente.');
        header('Location: ' . $buildCatalogUrl($searchQuery, $categoryFilter, $statusFilter, $selectedBookId));
        exit;
    }

    try {
        if ($action === 'create_book') {
            $title = trim((string) ($_POST['titulo'] ?? ''));
            $isbn = trim((string) ($_POST['isbn'] ?? ''));
            $year = (int) ($_POST['anio_publicacion'] ?? 0);
            $authorId = (int) ($_POST['autor_id'] ?? 0);
            $categoryId = (int) ($_POST['categoria_id'] ?? 0);
            $editorial = trim((string) ($_POST['editorial'] ?? ''));

            $createBookForm = [
                'titulo' => $title,
                'isbn' => $isbn,
                'anio_publicacion' => $year > 0 ? (string) $year : '',
                'autor_id' => $authorId,
                'categoria_id' => $categoryId,
                'editorial' => $editorial,
            ];

            $validationError = $validateBookFields($authorId, $categoryId, $title, $isbn, $year, $editorial);
            if ($validationError !== null) {
                $formError = $validationError;
                $openModal = 'create_book';
            } else {
                $uploadResult = isset($_FILES['portada']) && is_array($_FILES['portada'])
                    ? saveBookCoverUpload($_FILES['portada'], $isbn)
                    : ['ok' => true, 'path' => null, 'error' => null];

                if (!$uploadResult['ok']) {
                    $formError = $uploadResult['error'];
                    $openModal = 'create_book';
                } else {
                    $newBookId = createBook($authorId, $categoryId, $title, $isbn, $year, $editorial, $uploadResult['path']);
                    setFlashMessage('success', 'Libro registrado correctamente en el catálogo.');
                    header('Location: ' . $buildCatalogUrl($searchQuery, $categoryFilter, $statusFilter, $newBookId));
                    exit;
                }
            }
        } elseif ($action === 'update_book') {
            $id = (int) ($_POST['id'] ?? 0);
            $title = trim((string) ($_POST['titulo'] ?? ''));
            $isbn = trim((string) ($_POST['isbn'] ?? ''));
            $year = (int) ($_POST['anio_publicacion'] ?? 0);
            $authorId = (int) ($_POST['autor_id'] ?? 0);
            $categoryId = (int) ($_POST['categoria_id'] ?? 0);
            $editorial = trim((string) ($_POST['editorial'] ?? ''));

            $existing = $id > 0 ? findBookById($id) : null;
            if ($existing === null) {
                setFlashMessage('error', 'El libro seleccionado no existe.');
                header('Location: ' . $buildCatalogUrl($searchQuery, $categoryFilter, $statusFilter, $selectedBookId));
                exit;
            }

            $editBookForm = [
                'id' => $id,
                'titulo' => $title,
                'isbn' => $isbn,
                'anio_publicacion' => $year > 0 ? (string) $year : '',
                'autor_id' => $authorId,
                'categoria_id' => $categoryId,
                'editorial' => $editorial,
                'portada_ruta' => (string) ($existing['portada_ruta'] ?? ''),
            ];

            $validationError = $validateBookFields($authorId, $categoryId, $title, $isbn, $year, $editorial, $id);
            if ($validationError !== null) {
                $formError = $validationError;
                $openModal = 'edit_book';
            } else {
                $uploadResult = isset($_FILES['portada']) && is_array($_FILES['portada'])
                    ? saveBookCoverUpload($_FILES['portada'], $isbn)
                    : ['ok' => true, 'path' => null, 'error' => null];

                if (!$uploadResult['ok']) {
                    $formError = $uploadResult['error'];
                    $openModal = 'edit_book';
                } else {
                    $finalCoverPath = $uploadResult['path'] ?? $existing['portada_ruta'];
                    updateBook($id, $authorId, $categoryId, $title, $isbn, $year, $editorial, $finalCoverPath);

                    if ($uploadResult['path'] !== null && $existing['portada_ruta'] !== null) {
                        deleteBookCoverFile($existing['portada_ruta']);
                    }

                    setFlashMessage('success', 'Ficha bibliográfica actualizada correctamente.');
                    header('Location: ' . $buildCatalogUrl($searchQuery, $categoryFilter, $statusFilter, $id));
                    exit;
                }
            }
        } elseif ($action === 'create_copy') {
            $bookId = (int) ($_POST['libro_id'] ?? 0);
            $inventoryCode = trim((string) ($_POST['codigo_inventario'] ?? ''));
            $shelfLocation = trim((string) ($_POST['ubicacion_estante'] ?? ''));
            $conservation = (string) ($_POST['estado_conservacion'] ?? 'Bueno');
            $availability = (string) ($_POST['estado_disponibilidad'] ?? 'Disponible');

            $createCopyForm = [
                'libro_id' => $bookId,
                'codigo_inventario' => $inventoryCode,
                'ubicacion_estante' => $shelfLocation,
                'estado_conservacion' => $conservation,
                'estado_disponibilidad' => $availability,
            ];

            if ($bookId <= 0 || findBookById($bookId) === null) {
                $formError = 'Seleccione una obra válida para agregar el ejemplar.';
                $openModal = 'create_copy';
            } elseif ($inventoryCode === '' || mb_strlen($inventoryCode) > 30) {
                $formError = 'El código de inventario es obligatorio (máx. 30 caracteres).';
                $openModal = 'create_copy';
            } elseif ($shelfLocation === '' || mb_strlen($shelfLocation) > 50) {
                $formError = 'La ubicación en estante es obligatoria (máx. 50 caracteres).';
                $openModal = 'create_copy';
            } elseif (!in_array($conservation, $validConservations, true) || !in_array($availability, $validAvailabilities, true)) {
                $formError = 'Los estados del ejemplar no son válidos.';
                $openModal = 'create_copy';
            } elseif (existsCopyByInventoryCode($inventoryCode)) {
                $formError = 'Ya existe un ejemplar físico registrado con ese código de inventario.';
                $openModal = 'create_copy';
            } else {
                createCopy($bookId, $inventoryCode, $shelfLocation, $conservation, $availability);
                setFlashMessage('success', 'Ejemplar físico ' . $inventoryCode . ' registrado correctamente.');
                header('Location: ' . $buildCatalogUrl($searchQuery, $categoryFilter, $statusFilter, $bookId));
                exit;
            }
        } elseif ($action === 'update_copy') {
            $copyId = (int) ($_POST['copy_id'] ?? 0);
            $bookId = (int) ($_POST['libro_id'] ?? 0);
            $shelfLocation = trim((string) ($_POST['ubicacion_estante'] ?? ''));
            $conservation = (string) ($_POST['estado_conservacion'] ?? 'Bueno');
            $availability = (string) ($_POST['estado_disponibilidad'] ?? 'Disponible');

            if (
                $copyId <= 0
                || $shelfLocation === ''
                || mb_strlen($shelfLocation) > 50
                || !in_array($conservation, $validConservations, true)
                || !in_array($availability, $validAvailabilities, true)
            ) {
                setFlashMessage('error', 'No se pudo actualizar el ejemplar físico. Verifique los campos.');
                header('Location: ' . $buildCatalogUrl($searchQuery, $categoryFilter, $statusFilter, $bookId > 0 ? $bookId : $selectedBookId));
                exit;
            }

            updateCopy($copyId, $shelfLocation, $conservation, $availability);
            setFlashMessage('success', 'Estado y ubicación del ejemplar actualizados correctamente.');
            header('Location: ' . $buildCatalogUrl($searchQuery, $categoryFilter, $statusFilter, $bookId > 0 ? $bookId : $selectedBookId));
            exit;
        }
    } catch (Throwable $exception) {
        $formError = 'Ocurrió un error al guardar los cambios en la base de datos.';
        if (in_array($action, ['create_book', 'edit_book', 'update_book', 'create_copy'], true)) {
            $openModal = $action === 'update_book' ? 'edit_book' : $action;
        }
    }
}

$books = [];
$selectedBookDetail = null;

if ($dbError === null) {
    try {
        $books = getCatalogBooks(
            $searchQuery !== '' ? $searchQuery : null,
            $categoryFilter,
            $statusFilter !== 'all' ? $statusFilter : null
        );

        $targetBookId = $selectedBookId;
        if ($targetBookId === null && $books !== []) {
            $targetBookId = $books[0]['id'];
        }

        if ($targetBookId !== null) {
            $selectedBookDetail = getBookWithCopies($targetBookId);
            if ($selectedBookDetail === null && $books !== []) {
                $selectedBookDetail = getBookWithCopies($books[0]['id']);
            }
        }
    } catch (Throwable $exception) {
        $dbError = 'No fue posible consultar el catálogo bibliográfico. Verifique la conexión con MySQL.';
    }
}

$statusFilterLinks = [
    ['key' => 'all', 'label' => 'Todos'],
    ['key' => 'Disponible', 'label' => 'Disponibles'],
    ['key' => 'Prestado', 'label' => 'Prestados'],
    ['key' => 'En Mantenimiento', 'label' => 'En Mantenimiento'],
    ['key' => 'Baja', 'label' => 'Baja'],
];
foreach ($statusFilterLinks as &$statusLink) {
    $statusLink['url'] = $buildCatalogUrl($searchQuery, $categoryFilter, $statusLink['key']);
    $statusLink['is_active'] = $statusFilter === $statusLink['key'];
}
unset($statusLink);

$booksWithUrls = array_map(
    static function (array $book) use ($buildCatalogUrl, $searchQuery, $categoryFilter, $statusFilter): array {
        $book['select_url'] = $buildCatalogUrl($searchQuery, $categoryFilter, $statusFilter, $book['id']);
        return $book;
    },
    $books
);

$pageData = (object) [
    'title' => 'Catálogo Bibliográfico y Ejemplares — Sistema de Gestión Bibliotecaria',
    'activeNav' => 'catalog',
    'currentLibrarian' => $currentLibrarian,
    'csrfToken' => getCsrfToken(),
    'flash' => $flash,
    'dbError' => $dbError,
    'formError' => $formError,
    'openModal' => $openModal,
    'filters' => (object) [
        'search' => $searchQuery,
        'categoryId' => $categoryFilter,
        'status' => $statusFilter,
        'statusLinks' => $statusFilterLinks,
    ],
    'authors' => $authors,
    'categories' => $categories,
    'books' => $booksWithUrls,
    'selectedBookDetail' => $selectedBookDetail,
    'createBookForm' => (object) $createBookForm,
    'editBookForm' => (object) $editBookForm,
    'createCopyForm' => (object) $createCopyForm,
    'actions' => (object) [
        'selfUrl' => $buildCatalogUrl($searchQuery, $categoryFilter, $statusFilter, $selectedBookDetail['book']['id'] ?? null),
    ],
];

require __DIR__ . '/../views/catalog.view.php';
