<?php
declare(strict_types=1);

/**
 * @var object{
 *     title: string,
 *     activeNav: string,
 *     currentLibrarian: array{id: int, num_empleado: string, nombre_completo: string, correo: string},
 *     csrfToken: string,
 *     flash: ?array{type: string, message: string},
 *     dbError: ?string,
 *     formError: ?string,
 *     openModal: ?string,
 *     filters: object{
 *         search: string,
 *         categoryId: ?int,
 *         status: string,
 *         statusLinks: list<array{key: string, label: string, url: string, is_active: bool}>
 *     },
 *     authors: list<array{id: int, nombre_autor: string, nacionalidad: string}>,
 *     categories: list<array{id: int, nombre_categoria: string, descripcion: ?string}>,
 *     books: list<array{
 *         id: int,
 *         autor_id: int,
 *         categoria_id: int,
 *         titulo: string,
 *         isbn: string,
 *         anio_publicacion: int,
 *         editorial: string,
 *         portada_ruta: ?string,
 *         nombre_autor: string,
 *         nombre_categoria: string,
 *         primary_location: string,
 *         total_copies: int,
 *         available_copies: int,
 *         loaned_copies: int,
 *         maintenance_copies: int,
 *         retired_copies: int,
 *         select_url: string
 *     }>,
 *     selectedBookDetail: ?array{
 *         book: array{
 *             id: int,
 *             autor_id: int,
 *             categoria_id: int,
 *             titulo: string,
 *             isbn: string,
 *             anio_publicacion: int,
 *             editorial: string,
 *             portada_ruta: ?string,
 *             nombre_autor: string,
 *             nacionalidad: string,
 *             nombre_categoria: string
 *         },
 *         copies: list<array{
 *             id: int,
 *             libro_id: int,
 *             codigo_inventario: string,
 *             ubicacion_estante: string,
 *             estado_conservacion: string,
 *             estado_disponibilidad: string
 *         }>,
 *         available_copies: int,
 *         total_copies: int
 *     },
 *     createBookForm: object{titulo: string, isbn: string, anio_publicacion: string, autor_id: int, categoria_id: int, editorial: string},
 *     editBookForm: object{id: int, titulo: string, isbn: string, anio_publicacion: string, autor_id: int, categoria_id: int, editorial: string, portada_ruta: string},
 *     createCopyForm: object{libro_id: int, codigo_inventario: string, ubicacion_estante: string, estado_conservacion: string, estado_disponibilidad: string},
 *     actions: object{selfUrl: string}
 * } $pageData
 */
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$coverUrl = static function (?string $relativePath): ?string {
    if ($relativePath === null || trim($relativePath) === '') {
        return null;
    }
    return '../up/' . ltrim($relativePath, '/');
};
$availabilityBadgeClass = static function (int $available, int $total): string {
    if ($total === 0 || $available === 0) {
        return 'badge-error';
    }
    if ($available === 1) {
        return 'badge-warning';
    }
    return 'badge-success';
};
$copyBadgeClass = static function (string $status): string {
    return match ($status) {
        'Disponible' => 'badge-success',
        'Prestado', 'En Mantenimiento' => 'badge-warning',
        'Baja' => 'badge-error',
        default => 'badge-neutral',
    };
};

$activeNav = $pageData->activeNav;
$currentLibrarian = $pageData->currentLibrarian;
$selectedBookId = $pageData->selectedBookDetail['book']['id'] ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $escape($pageData->title) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,500;0,6..72,600;1,6..72,400&amp;family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
  <link rel="stylesheet" href="../styles/tokens.css">
  <link rel="stylesheet" href="../styles/styles.css">
  <link rel="stylesheet" href="../styles/catalog.css">
</head>
<body>
  <div class="app-shell">
    <?php require __DIR__ . '/partials/topbar.php'; ?>

    <main class="app-main">
      <div class="app-container page-stack">
        <div class="page-header">
          <div class="page-header-copy">
            <h1 class="page-title">Catálogo Bibliográfico y Ejemplares</h1>
            <p class="page-subtitle">
              Consulte obras registradas, categorías, ubicación en estantería y estado de cada ejemplar físico.
            </p>
          </div>
          <button id="open-create-book-modal" type="button" class="btn btn-primary">
            <span class="material-symbols-outlined btn-icon" aria-hidden="true">add</span>
            <span>Nuevo Libro</span>
          </button>
        </div>

        <?php if ($pageData->flash !== null): ?>
          <div class="alert <?= $pageData->flash['type'] === 'success' ? 'alert-success' : 'alert-error' ?>" role="status">
            <span class="material-symbols-outlined alert-icon" aria-hidden="true">
              <?= $pageData->flash['type'] === 'success' ? 'check_circle' : 'error' ?>
            </span>
            <span><?= $escape($pageData->flash['message']) ?></span>
          </div>
        <?php endif; ?>

        <?php if ($pageData->dbError !== null): ?>
          <div class="alert alert-error" role="alert">
            <span class="material-symbols-outlined alert-icon" aria-hidden="true">database_off</span>
            <span><?= $escape($pageData->dbError) ?></span>
          </div>
        <?php endif; ?>

        <section class="card catalog-toolbar">
          <form method="get" action="catalog.php" class="catalog-search-form">
            <span class="material-symbols-outlined catalog-search-icon" aria-hidden="true">search</span>
            <?php if ($pageData->filters->status !== 'all'): ?>
              <input type="hidden" name="status" value="<?= $escape($pageData->filters->status) ?>">
            <?php endif; ?>
            <input
              type="search"
              name="q"
              value="<?= $escape($pageData->filters->search) ?>"
              class="catalog-search-input"
              aria-label="Buscar en catálogo"
              placeholder="Buscar por título, autor, ISBN o categoría..."
            >
            <select
              name="category"
              class="catalog-category-select"
              aria-label="Filtrar por categoría"
              onchange="this.form.submit()"
            >
              <option value="all">Todas las categorías</option>
              <?php foreach ($pageData->categories as $category): ?>
                <option
                  value="<?= $category['id'] ?>"
                  <?= $pageData->filters->categoryId === $category['id'] ? 'selected' : '' ?>
                >
                  <?= $escape($category['nombre_categoria']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </form>

          <div class="catalog-status-chips" role="group" aria-label="Filtrar por disponibilidad">
            <?php foreach ($pageData->filters->statusLinks as $statusLink): ?>
              <a
                href="<?= $escape($statusLink['url']) ?>"
                class="catalog-chip<?= $statusLink['is_active'] ? ' is-active' : '' ?>"
              >
                <?= $escape($statusLink['label']) ?>
              </a>
            <?php endforeach; ?>
          </div>
        </section>

        <div class="catalog-workspace">
          <section class="card">
            <div class="table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th scope="col">Título y Autor</th>
                    <th scope="col">Categoría</th>
                    <th scope="col">ISBN</th>
                    <th scope="col">Ubicación</th>
                    <th scope="col">Disponibilidad</th>
                    <th scope="col" class="col-right">Acciones</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if ($pageData->books === []): ?>
                    <tr>
                      <td colspan="6" class="table-empty">
                        No se encontraron libros que coincidan con los filtros actuales.
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($pageData->books as $book): ?>
                      <?php
                      $isSelected = $selectedBookId !== null && $book['id'] === $selectedBookId;
                      $thumbUrl = $coverUrl($book['portada_ruta']);
                      ?>
                      <tr
                        class="catalog-row<?= $isSelected ? ' is-selected' : '' ?>"
                        data-select-url="<?= $escape($book['select_url']) ?>"
                      >
                        <td>
                          <div class="book-cell">
                            <?php if ($thumbUrl !== null): ?>
                              <img
                                src="<?= $escape($thumbUrl) ?>"
                                alt="Portada de <?= $escape($book['titulo']) ?>"
                                class="book-cover-thumb"
                                loading="lazy"
                              >
                            <?php else: ?>
                              <span class="book-cover-fallback" aria-hidden="true">
                                <span class="material-symbols-outlined">menu_book</span>
                              </span>
                            <?php endif; ?>
                            <div class="book-cell-copy">
                              <div class="book-title"><?= $escape($book['titulo']) ?></div>
                              <div class="book-meta tabular-nums">
                                <?= $escape($book['nombre_autor']) ?> · <?= $escape($book['editorial']) ?>, <?= $book['anio_publicacion'] ?>
                              </div>
                            </div>
                          </div>
                        </td>
                        <td>
                          <span class="badge badge-neutral"><?= $escape($book['nombre_categoria']) ?></span>
                        </td>
                        <td>
                          <span class="book-isbn tabular-nums"><?= $escape($book['isbn']) ?></span>
                        </td>
                        <td>
                          <span class="book-location"><?= $escape($book['primary_location']) ?></span>
                        </td>
                        <td>
                          <span class="badge tabular-nums <?= $availabilityBadgeClass($book['available_copies'], $book['total_copies']) ?>">
                            <?= $book['available_copies'] ?> / <?= $book['total_copies'] ?> disp.
                          </span>
                        </td>
                        <td class="col-right">
                          <button
                            type="button"
                            class="btn-table-icon js-edit-book"
                            title="Editar libro"
                            aria-label="Editar libro"
                            data-id="<?= $book['id'] ?>"
                            data-title="<?= $escape($book['titulo']) ?>"
                            data-isbn="<?= $escape($book['isbn']) ?>"
                            data-year="<?= $book['anio_publicacion'] ?>"
                            data-author-id="<?= $book['autor_id'] ?>"
                            data-category-id="<?= $book['categoria_id'] ?>"
                            data-editorial="<?= $escape($book['editorial']) ?>"
                            data-cover-url="<?= $escape($thumbUrl ?? '') ?>"
                          >
                            <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                          </button>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
            <div class="table-footer">
              <span class="tabular-nums">
                Mostrando <?= count($pageData->books) ?> obra<?= count($pageData->books) === 1 ? '' : 's' ?> en catálogo
              </span>
              <span>
                Haz clic en una fila para gestionar sus ejemplares físicos
              </span>
            </div>
          </section>

          <aside class="card detail-panel" aria-label="Ficha bibliográfica y ejemplares">
            <?php if ($pageData->selectedBookDetail === null): ?>
              <div class="detail-empty">
                <span class="material-symbols-outlined" aria-hidden="true">menu_book</span>
                <p>Seleccione un libro del catálogo o registre una nueva obra para ver sus ejemplares físicos.</p>
              </div>
            <?php else: ?>
              <?php
              $detail = $pageData->selectedBookDetail;
              $book = $detail['book'];
              $largeCoverUrl = $coverUrl($book['portada_ruta']);
              ?>
              <header class="detail-header">
                <div class="detail-header-main">
                  <?php if ($largeCoverUrl !== null): ?>
                    <img
                      src="<?= $escape($largeCoverUrl) ?>"
                      alt="Portada de <?= $escape($book['titulo']) ?>"
                      class="book-cover-large"
                    >
                  <?php else: ?>
                    <span class="book-cover-large book-cover-fallback" aria-hidden="true">
                      <span class="material-symbols-outlined">menu_book</span>
                    </span>
                  <?php endif; ?>
                  <div class="detail-header-copy">
                    <span class="detail-kicker">Ficha Bibliográfica</span>
                    <h2 class="detail-title"><?= $escape($book['titulo']) ?></h2>
                    <p class="detail-author">
                      <?= $escape($book['nombre_autor']) ?> · <?= $escape($book['nombre_categoria']) ?>
                    </p>
                  </div>
                </div>
              </header>

              <div class="detail-body">
              <div class="detail-meta-grid">
                <div>
                  <span class="detail-meta-label">ISBN</span>
                  <span class="detail-meta-value tabular-nums"><?= $escape($book['isbn']) ?></span>
                </div>
                <div>
                  <span class="detail-meta-label">Editorial / Año</span>
                  <span class="detail-meta-value tabular-nums"><?= $escape($book['editorial']) ?> · <?= $book['anio_publicacion'] ?></span>
                </div>
                <div>
                  <span class="detail-meta-label">Nacionalidad autor</span>
                  <span class="detail-meta-value"><?= $escape($book['nacionalidad']) ?></span>
                </div>
                <div>
                  <span class="detail-meta-label">Disponibilidad</span>
                  <span class="detail-meta-value tabular-nums">
                    <?= $detail['available_copies'] ?> disponible<?= $detail['available_copies'] === 1 ? '' : 's' ?> de <?= $detail['total_copies'] ?>
                  </span>
                </div>
              </div>

              <div class="detail-copies-header">
                <h3 class="detail-copies-title">Ejemplares Físicos</h3>
                <button
                  type="button"
                  class="btn btn-outline btn-sm js-open-create-copy"
                  data-book-id="<?= $book['id'] ?>"
                  data-book-title="<?= $escape($book['titulo']) ?>"
                >
                  <span class="material-symbols-outlined btn-icon" aria-hidden="true">add</span>
                  <span>Agregar Ejemplar</span>
                </button>
              </div>

              <?php if ($detail['copies'] === []): ?>
                <div class="detail-empty-copies">
                  Esta obra aún no tiene copias físicas registradas en estantería.
                </div>
              <?php else: ?>
                <div class="copies-table-wrap">
                  <table class="copies-table">
                    <thead>
                      <tr>
                        <th scope="col">Código / Ubicación</th>
                        <th scope="col">Conservación</th>
                        <th scope="col">Disponibilidad</th>
                        <th scope="col" class="col-right"></th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($detail['copies'] as $copy): ?>
                        <tr>
                          <td>
                            <div class="copy-code tabular-nums"><?= $escape($copy['codigo_inventario']) ?></div>
                            <div class="copy-shelf"><?= $escape($copy['ubicacion_estante']) ?></div>
                          </td>
                          <td><?= $escape($copy['estado_conservacion']) ?></td>
                          <td>
                            <span class="badge <?= $copyBadgeClass($copy['estado_disponibilidad']) ?>">
                              <?= $escape($copy['estado_disponibilidad']) ?>
                            </span>
                          </td>
                          <td class="col-right">
                            <button
                              type="button"
                              class="btn-table-icon js-edit-copy"
                              title="Actualizar ejemplar"
                              aria-label="Actualizar ejemplar"
                              data-copy-id="<?= $copy['id'] ?>"
                              data-book-id="<?= $book['id'] ?>"
                              data-code="<?= $escape($copy['codigo_inventario']) ?>"
                              data-shelf="<?= $escape($copy['ubicacion_estante']) ?>"
                              data-conservation="<?= $escape($copy['estado_conservacion']) ?>"
                              data-availability="<?= $escape($copy['estado_disponibilidad']) ?>"
                            >
                              <span class="material-symbols-outlined" aria-hidden="true">tune</span>
                            </button>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
              </div>
            <?php endif; ?>
          </aside>
        </div>
      </div>
    </main>
  </div>

  <!-- Modal: Nuevo Libro -->
  <div
    id="create-book-modal"
    class="modal-backdrop"
    role="dialog"
    aria-modal="true"
    aria-labelledby="create-book-modal-title"
    <?= $pageData->openModal === 'create_book' ? '' : 'hidden' ?>
  >
    <div class="modal-dialog">
      <div class="modal-header">
        <div class="modal-header-with-icon">
          <span class="modal-header-badge">
            <span class="material-symbols-outlined" aria-hidden="true">menu_book</span>
          </span>
          <div>
            <h2 id="create-book-modal-title" class="modal-title">Nuevo Libro</h2>
            <p class="modal-subtitle">Registra una obra bibliográfica en el catálogo institucional.</p>
          </div>
        </div>
        <button type="button" class="modal-close" data-close-modal="create-book-modal" aria-label="Cerrar ventana">
          <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>
      </div>

      <?php if ($pageData->formError !== null && $pageData->openModal === 'create_book'): ?>
        <div class="alert alert-error" role="alert">
          <span class="material-symbols-outlined alert-icon" aria-hidden="true">error</span>
          <span><?= $escape($pageData->formError) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= $escape($pageData->actions->selfUrl) ?>" enctype="multipart/form-data" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= $escape($pageData->csrfToken) ?>">
        <input type="hidden" name="action" value="create_book">

        <div class="field">
          <label for="create-book-title" class="field-label">
            Título de la Obra <span class="field-required">*</span>
          </label>
          <input
            id="create-book-title"
            type="text"
            name="titulo"
            maxlength="150"
            required
            value="<?= $escape($pageData->createBookForm->titulo) ?>"
            class="field-input"
            placeholder="Ej. Fundamentos de Bases de Datos"
          >
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="create-book-isbn" class="field-label">
              ISBN <span class="field-required">*</span>
            </label>
            <input
              id="create-book-isbn"
              type="text"
              name="isbn"
              maxlength="20"
              required
              value="<?= $escape($pageData->createBookForm->isbn) ?>"
              class="field-input tabular-nums"
              placeholder="978-607-15-0315-2"
            >
            <span class="field-help">Único (ISBN-10 o ISBN-13).</span>
          </div>

          <div class="field">
            <label for="create-book-year" class="field-label">
              Año de Publicación <span class="field-required">*</span>
            </label>
            <input
              id="create-book-year"
              type="number"
              name="anio_publicacion"
              min="1000"
              max="2100"
              required
              value="<?= $escape($pageData->createBookForm->anio_publicacion) ?>"
              class="field-input tabular-nums"
              placeholder="2024"
            >
          </div>
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="create-book-author" class="field-label">
              Autor <span class="field-required">*</span>
            </label>
            <select id="create-book-author" name="autor_id" class="field-input" required>
              <option value="">Seleccionar autor...</option>
              <?php foreach ($pageData->authors as $author): ?>
                <option
                  value="<?= $author['id'] ?>"
                  <?= $pageData->createBookForm->autor_id === $author['id'] ? 'selected' : '' ?>
                >
                  <?= $escape($author['nombre_autor']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field">
            <label for="create-book-category" class="field-label">
              Categoría <span class="field-required">*</span>
            </label>
            <select id="create-book-category" name="categoria_id" class="field-input" required>
              <option value="">Seleccionar categoría...</option>
              <?php foreach ($pageData->categories as $category): ?>
                <option
                  value="<?= $category['id'] ?>"
                  <?= $pageData->createBookForm->categoria_id === $category['id'] ? 'selected' : '' ?>
                >
                  <?= $escape($category['nombre_categoria']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="field">
          <label for="create-book-editorial" class="field-label">
            Editorial <span class="field-required">*</span>
          </label>
          <input
            id="create-book-editorial"
            type="text"
            name="editorial"
            maxlength="80"
            required
            value="<?= $escape($pageData->createBookForm->editorial) ?>"
            class="field-input"
            placeholder="Ej. McGraw-Hill Education"
          >
        </div>

        <div class="field">
          <span class="field-label field-label-row">
            <span>Imagen de Portada</span>
            <span class="field-optional-tag">Opcional</span>
          </span>
          <label class="cover-upload-box" for="create-cover-input">
            <span id="create-cover-preview" class="cover-upload-preview">
              <span class="material-symbols-outlined" aria-hidden="true">image</span>
            </span>
            <span class="cover-upload-copy">
              <span class="cover-upload-title">Seleccionar imagen de portada</span>
              <span class="cover-upload-hint">JPG, PNG o WebP (máx. 2 MB) · Almacenada en app/up/books/</span>
            </span>
            <input
              id="create-cover-input"
              type="file"
              name="portada"
              accept="image/jpeg,image/png,image/webp"
              class="sr-only-input js-cover-input"
              data-preview-target="create-cover-preview"
            >
          </label>
        </div>

        <div class="modal-footer modal-footer-split">
          <span class="field-help"><span class="field-required">*</span> Campos obligatorios</span>
          <div class="modal-footer-actions">
            <button type="button" class="btn btn-outline" data-close-modal="create-book-modal">Cancelar</button>
            <button type="submit" class="btn btn-primary">
              <span class="material-symbols-outlined btn-icon" aria-hidden="true">check</span>
              <span>Guardar Libro</span>
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal: Editar Libro -->
  <div
    id="edit-book-modal"
    class="modal-backdrop"
    role="dialog"
    aria-modal="true"
    aria-labelledby="edit-book-modal-title"
    <?= $pageData->openModal === 'edit_book' ? '' : 'hidden' ?>
  >
    <div class="modal-dialog">
      <div class="modal-header">
        <div class="modal-header-with-icon">
          <span class="modal-header-badge">
            <span class="material-symbols-outlined" aria-hidden="true">edit</span>
          </span>
          <div>
            <h2 id="edit-book-modal-title" class="modal-title">Editar Libro</h2>
            <p class="modal-subtitle">Actualiza los metadatos bibliográficos o reemplaza la portada.</p>
          </div>
        </div>
        <button type="button" class="modal-close" data-close-modal="edit-book-modal" aria-label="Cerrar ventana">
          <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>
      </div>

      <?php if ($pageData->formError !== null && $pageData->openModal === 'edit_book'): ?>
        <div class="alert alert-error" role="alert">
          <span class="material-symbols-outlined alert-icon" aria-hidden="true">error</span>
          <span><?= $escape($pageData->formError) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= $escape($pageData->actions->selfUrl) ?>" enctype="multipart/form-data" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= $escape($pageData->csrfToken) ?>">
        <input type="hidden" name="action" value="update_book">
        <input id="edit-book-id" type="hidden" name="id" value="<?= $pageData->editBookForm->id ?>">

        <div class="field">
          <label for="edit-book-title" class="field-label">Título de la Obra <span class="field-required">*</span></label>
          <input id="edit-book-title" type="text" name="titulo" maxlength="150" required value="<?= $escape($pageData->editBookForm->titulo) ?>" class="field-input">
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="edit-book-isbn" class="field-label">ISBN <span class="field-required">*</span></label>
            <input id="edit-book-isbn" type="text" name="isbn" maxlength="20" required value="<?= $escape($pageData->editBookForm->isbn) ?>" class="field-input tabular-nums">
          </div>
          <div class="field">
            <label for="edit-book-year" class="field-label">Año de Publicación <span class="field-required">*</span></label>
            <input id="edit-book-year" type="number" name="anio_publicacion" min="1000" max="2100" required value="<?= $escape($pageData->editBookForm->anio_publicacion) ?>" class="field-input tabular-nums">
          </div>
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="edit-book-author" class="field-label">Autor <span class="field-required">*</span></label>
            <select id="edit-book-author" name="autor_id" class="field-input" required>
              <?php foreach ($pageData->authors as $author): ?>
                <option value="<?= $author['id'] ?>" <?= $pageData->editBookForm->autor_id === $author['id'] ? 'selected' : '' ?>>
                  <?= $escape($author['nombre_autor']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="edit-book-category" class="field-label">Categoría <span class="field-required">*</span></label>
            <select id="edit-book-category" name="categoria_id" class="field-input" required>
              <?php foreach ($pageData->categories as $category): ?>
                <option value="<?= $category['id'] ?>" <?= $pageData->editBookForm->categoria_id === $category['id'] ? 'selected' : '' ?>>
                  <?= $escape($category['nombre_categoria']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="field">
          <label for="edit-book-editorial" class="field-label">Editorial <span class="field-required">*</span></label>
          <input id="edit-book-editorial" type="text" name="editorial" maxlength="80" required value="<?= $escape($pageData->editBookForm->editorial) ?>" class="field-input">
        </div>

        <div class="field">
          <span class="field-label field-label-row">
            <span>Reemplazar Portada</span>
            <span class="field-optional-tag">Opcional</span>
          </span>
          <label class="cover-upload-box" for="edit-cover-input">
            <span id="edit-cover-preview" class="cover-upload-preview">
              <span class="material-symbols-outlined" aria-hidden="true">image</span>
            </span>
            <span class="cover-upload-copy">
              <span class="cover-upload-title">Subir nueva imagen de portada</span>
              <span class="cover-upload-hint">Deja vacío para conservar la portada actual.</span>
            </span>
            <input
              id="edit-cover-input"
              type="file"
              name="portada"
              accept="image/jpeg,image/png,image/webp"
              class="sr-only-input js-cover-input"
              data-preview-target="edit-cover-preview"
            >
          </label>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-outline" data-close-modal="edit-book-modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Guardar Cambios</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal: Agregar Ejemplar Físico -->
  <div
    id="create-copy-modal"
    class="modal-backdrop"
    role="dialog"
    aria-modal="true"
    aria-labelledby="create-copy-modal-title"
    <?= $pageData->openModal === 'create_copy' ? '' : 'hidden' ?>
  >
    <div class="modal-dialog">
      <div class="modal-header">
        <div>
          <h2 id="create-copy-modal-title" class="modal-title">Agregar Ejemplar Físico</h2>
          <p id="create-copy-subtitle" class="modal-subtitle">Registra una copia física inventariada en estantería.</p>
        </div>
        <button type="button" class="modal-close" data-close-modal="create-copy-modal" aria-label="Cerrar ventana">
          <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>
      </div>

      <?php if ($pageData->formError !== null && $pageData->openModal === 'create_copy'): ?>
        <div class="alert alert-error" role="alert">
          <span class="material-symbols-outlined alert-icon" aria-hidden="true">error</span>
          <span><?= $escape($pageData->formError) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= $escape($pageData->actions->selfUrl) ?>" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= $escape($pageData->csrfToken) ?>">
        <input type="hidden" name="action" value="create_copy">
        <input id="create-copy-book-id" type="hidden" name="libro_id" value="<?= $pageData->createCopyForm->libro_id ?: ($selectedBookId ?? 0) ?>">

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="create-copy-code" class="field-label">Código de Inventario <span class="field-required">*</span></label>
            <input id="create-copy-code" type="text" name="codigo_inventario" maxlength="30" required value="<?= $escape($pageData->createCopyForm->codigo_inventario) ?>" class="field-input tabular-nums" placeholder="Ej. EJ-2026-00501">
          </div>
          <div class="field">
            <label for="create-copy-shelf" class="field-label">Ubicación en Estante <span class="field-required">*</span></label>
            <input id="create-copy-shelf" type="text" name="ubicacion_estante" maxlength="50" required value="<?= $escape($pageData->createCopyForm->ubicacion_estante) ?>" class="field-input" placeholder="Ej. Estante A-03">
          </div>
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="create-copy-conservation" class="field-label">Estado de Conservación</label>
            <select id="create-copy-conservation" name="estado_conservacion" class="field-input">
              <?php foreach (['Excelente', 'Bueno', 'Regular', 'Dañado'] as $opt): ?>
                <option value="<?= $opt ?>" <?= $pageData->createCopyForm->estado_conservacion === $opt ? 'selected' : '' ?>><?= $opt ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="create-copy-availability" class="field-label">Disponibilidad Inicial</label>
            <select id="create-copy-availability" name="estado_disponibilidad" class="field-input">
              <?php foreach (['Disponible', 'Prestado', 'En Mantenimiento', 'Baja'] as $opt): ?>
                <option value="<?= $opt ?>" <?= $pageData->createCopyForm->estado_disponibilidad === $opt ? 'selected' : '' ?>><?= $opt ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-outline" data-close-modal="create-copy-modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Guardar Ejemplar</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal: Actualizar Ejemplar Físico -->
  <div id="edit-copy-modal" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="edit-copy-modal-title" hidden>
    <div class="modal-dialog">
      <div class="modal-header">
        <div>
          <h2 id="edit-copy-modal-title" class="modal-title">Actualizar Ejemplar</h2>
          <p id="edit-copy-subtitle" class="modal-subtitle">Modifica la ubicación o estados del ejemplar.</p>
        </div>
        <button type="button" class="modal-close" data-close-modal="edit-copy-modal" aria-label="Cerrar ventana">
          <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>
      </div>

      <form method="post" action="<?= $escape($pageData->actions->selfUrl) ?>" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= $escape($pageData->csrfToken) ?>">
        <input type="hidden" name="action" value="update_copy">
        <input id="edit-copy-id" type="hidden" name="copy_id" value="">
        <input id="edit-copy-book-id" type="hidden" name="libro_id" value="">

        <div class="field">
          <label for="edit-copy-shelf" class="field-label">Ubicación en Estante <span class="field-required">*</span></label>
          <input id="edit-copy-shelf" type="text" name="ubicacion_estante" maxlength="50" required class="field-input">
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="edit-copy-conservation" class="field-label">Estado de Conservación</label>
            <select id="edit-copy-conservation" name="estado_conservacion" class="field-input">
              <option value="Excelente">Excelente</option>
              <option value="Bueno">Bueno</option>
              <option value="Regular">Regular</option>
              <option value="Dañado">Dañado</option>
            </select>
          </div>
          <div class="field">
            <label for="edit-copy-availability" class="field-label">Disponibilidad</label>
            <select id="edit-copy-availability" name="estado_disponibilidad" class="field-input">
              <option value="Disponible">Disponible</option>
              <option value="Prestado">Prestado</option>
              <option value="En Mantenimiento">En Mantenimiento</option>
              <option value="Baja">Baja</option>
            </select>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-outline" data-close-modal="edit-copy-modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Actualizar Ejemplar</button>
        </div>
      </form>
    </div>
  </div>

  <script src="../js/catalog.js"></script>
</body>
</html>
