<?php
declare(strict_types=1);

/**
 * @var object{
 *     title: string,
 *     activeNav: string,
 *     currentLibrarian: array{id: int, num_empleado: string, nombre_completo: string, correo: string},
 *     csrfToken: string,
 *     fineRatePerDay: float,
 *     activeTab: string,
 *     flash: ?array{type: string, message: string},
 *     dbError: ?string,
 *     loan: object{
 *         userQuery: string,
 *         selectedUser: ?array{
 *             id: int,
 *             tipo_id: int,
 *             nombre_tipo: string,
 *             limite_libros: int,
 *             dias_prestamo: int,
 *             matricula_num_emp: string,
 *             nombre_completo: string,
 *             correo: string,
 *             estado: string,
 *             active_loans: int,
 *             overdue_loans: int,
 *             pending_fines_count: int,
 *             pending_fines_amount: float,
 *             remaining_quota: int,
 *             is_eligible: bool,
 *             block_reason: ?string,
 *             solvency_status: string
 *         },
 *         cartCopies: list<array{
 *             id: int,
 *             codigo_inventario: string,
 *             ubicacion_estante: string,
 *             estado_conservacion: string,
 *             estado_disponibilidad: string,
 *             titulo: string,
 *             portada_ruta: ?string
 *         }>,
 *         loanDate: string,
 *         dueDate: ?string,
 *         canConfirm: bool
 *     },
 *     returns: object{
 *         searchQuery: string,
 *         selectedLoan: ?array{
 *             loan_id: int,
 *             usuario_id: int,
 *             ejemplar_id: int,
 *             codigo_inventario: string,
 *             ubicacion_estante: string,
 *             titulo: string,
 *             portada_ruta: ?string,
 *             nombre_usuario: string,
 *             matricula_num_emp: string,
 *             nombre_tipo: string,
 *             fecha_salida: string,
 *             fecha_compromiso: string,
 *             estado_prestamo: string,
 *             days_overdue: int,
 *             estimated_fine: float,
 *             is_overdue: bool
 *         },
 *         activeQueue: list<array{
 *             loan_id: int,
 *             usuario_id: int,
 *             ejemplar_id: int,
 *             codigo_inventario: string,
 *             ubicacion_estante: string,
 *             titulo: string,
 *             portada_ruta: ?string,
 *             nombre_usuario: string,
 *             matricula_num_emp: string,
 *             nombre_tipo: string,
 *             fecha_salida: string,
 *             fecha_compromiso: string,
 *             estado_prestamo: string,
 *             days_overdue: int,
 *             estimated_fine: float,
 *             is_overdue: bool,
 *             select_url: string
 *         }>,
 *         notFound: bool
 *     },
 *     actions: object{
 *         loanTabUrl: string,
 *         returnTabUrl: string,
 *         selfUrl: string
 *     }
 * } $pageData
 */
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$formatDate = static function (string $isoDate): string {
    $timestamp = strtotime($isoDate);
    return $timestamp !== false ? date('d/m/Y', $timestamp) : $isoDate;
};
$coverUrl = static function (?string $relativePath): ?string {
    if ($relativePath === null || trim($relativePath) === '') {
        return null;
    }
    return '../up/' . ltrim($relativePath, '/');
};
$solvencyBadgeClass = static function (string $status): string {
    return match ($status) {
        'Habilitado' => 'badge-success',
        'Bloqueado' => 'badge-error',
        'Suspendido' => 'badge-warning',
        default => 'badge-neutral',
    };
};

$activeNav = $pageData->activeNav;
$currentLibrarian = $pageData->currentLibrarian;
$isLoanTab = $pageData->activeTab === 'loan';
$selectedUser = $pageData->loan->selectedUser;
$cartCount = count($pageData->loan->cartCopies);
$selectedReturnLoan = $pageData->returns->selectedLoan;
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
  <link rel="stylesheet" href="../styles/circulation.css">
</head>
<body>
  <div class="app-shell">
    <?php require __DIR__ . '/partials/topbar.php'; ?>

    <main class="app-main">
      <div class="app-container page-stack">
        <div class="page-header">
          <div class="page-header-copy">
            <h1 class="page-title">Mostrador de Circulación</h1>
            <p class="page-subtitle">
              Flujo rápido de préstamos y devoluciones por lectura de matrícula o código de barras.
            </p>
          </div>

          <div class="circulation-tabs" role="tablist" aria-label="Operaciones de circulación">
            <a
              href="<?= $escape($pageData->actions->loanTabUrl) ?>"
              role="tab"
              aria-selected="<?= $isLoanTab ? 'true' : 'false' ?>"
              class="circulation-tab<?= $isLoanTab ? ' is-active' : '' ?>"
            >
              Registrar Préstamo
            </a>
            <a
              href="<?= $escape($pageData->actions->returnTabUrl) ?>"
              role="tab"
              aria-selected="<?= !$isLoanTab ? 'true' : 'false' ?>"
              class="circulation-tab<?= !$isLoanTab ? ' is-active' : '' ?>"
            >
              Registrar Devolución
            </a>
          </div>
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

        <?php if ($isLoanTab): ?>
          <!-- TAB 1: REGISTRAR PRÉSTAMO -->
          <section class="circulation-grid" aria-label="Registro de préstamos">
            <div class="circulation-steps-col">
              <!-- Paso 1: Identificar Usuario -->
              <article class="card step-card">
                <header class="step-card-header">
                  <div class="step-title-group">
                    <span class="step-number tabular-nums">1</span>
                    <h2 class="step-title">Identificar Usuario</h2>
                  </div>
                  <span class="step-hint">Matrícula o No. Empleado</span>
                </header>

                <form method="post" action="<?= $escape($pageData->actions->loanTabUrl) ?>" class="inline-lookup-form" autocomplete="off">
                  <input type="hidden" name="csrf_token" value="<?= $escape($pageData->csrfToken) ?>">
                  <input type="hidden" name="action" value="lookup_user">
                  <div class="lookup-input-wrap">
                    <span class="material-symbols-outlined lookup-leading-icon" aria-hidden="true">person_search</span>
                    <input
                      type="search"
                      name="user_query"
                      value="<?= $escape($pageData->loan->userQuery) ?>"
                      class="field-input lookup-input tabular-nums"
                      placeholder="Ej. 20230418, DOC-1042 o nombre..."
                      autocomplete="off"
                      required
                    >
                  </div>
                  <button type="submit" class="btn btn-outline lookup-btn">Verificar</button>
                </form>

                <?php if ($selectedUser !== null): ?>
                  <?php
                  $quotaPercent = $selectedUser['limite_libros'] > 0
                      ? min(100, (int) round(($selectedUser['active_loans'] / $selectedUser['limite_libros']) * 100))
                      : 0;
                  ?>
                  <div class="user-solvency-box">
                    <div class="user-solvency-top">
                      <div>
                        <div class="user-solvency-name-row">
                          <p class="user-solvency-name"><?= $escape($selectedUser['nombre_completo']) ?></p>
                          <span class="badge <?= $solvencyBadgeClass($selectedUser['solvency_status']) ?>">
                            <span class="badge-dot" aria-hidden="true"></span>
                            <span><?= $escape($selectedUser['solvency_status']) ?></span>
                          </span>
                        </div>
                        <p class="user-solvency-meta tabular-nums">
                          <?= $escape($selectedUser['matricula_num_emp']) ?> · <?= $escape($selectedUser['nombre_tipo']) ?> (máx. <?= $selectedUser['limite_libros'] ?> libros / <?= $selectedUser['dias_prestamo'] ?> días) · <?= $escape($selectedUser['correo']) ?>
                        </p>
                      </div>
                    </div>

                    <div class="quota-block">
                      <div class="quota-header">
                        <span class="quota-label">Cuota de préstamos activos</span>
                        <span class="quota-value tabular-nums">
                          <?= $selectedUser['active_loans'] ?> / <?= $selectedUser['limite_libros'] ?> libros en uso
                        </span>
                      </div>
                      <div class="quota-track" aria-hidden="true">
                        <div
                          class="quota-fill<?= $selectedUser['is_eligible'] ? '' : ' is-blocked' ?>"
                          style="width: <?= $quotaPercent ?>%"
                        ></div>
                      </div>
                      <?php if ($selectedUser['is_eligible']): ?>
                        <p class="quota-note is-ok tabular-nums">
                          Puede solicitar hasta <?= $selectedUser['remaining_quota'] ?> ejemplar<?= $selectedUser['remaining_quota'] === 1 ? '' : 'es' ?> adicional<?= $selectedUser['remaining_quota'] === 1 ? '' : 'es' ?> en esta operación.
                        </p>
                      <?php else: ?>
                        <div class="alert alert-error quota-block-alert" role="alert">
                          <span class="material-symbols-outlined alert-icon" aria-hidden="true">gpp_bad</span>
                          <div class="quota-block-copy">
                            <span><?= $escape($selectedUser['block_reason'] ?? 'Usuario no habilitado.') ?></span>
                            <?php if ($selectedUser['pending_fines_count'] > 0): ?>
                              <a href="fines.php" class="inline-alert-link">Ir a Sanciones y Multas</a>
                            <?php endif; ?>
                          </div>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php else: ?>
                  <div class="alert alert-info">
                    <span class="material-symbols-outlined alert-icon" aria-hidden="true">info</span>
                    <span>Capture la matrícula o número de empleado para validar límites y solvencia antes de prestar.</span>
                  </div>
                <?php endif; ?>
              </article>

              <!-- Paso 2: Escanear Ejemplares -->
              <article class="card step-card">
                <header class="step-card-header">
                  <div class="step-title-group">
                    <span class="step-number tabular-nums">2</span>
                    <h2 class="step-title">Escanear Ejemplares</h2>
                  </div>
                  <span class="step-hint">Solo copias con estado Disponible</span>
                </header>

                <?php
                $canAddCopy = $selectedUser !== null
                    && $selectedUser['is_eligible']
                    && $cartCount < $selectedUser['remaining_quota'];
                ?>
                <form method="post" action="<?= $escape($pageData->actions->loanTabUrl) ?>" class="inline-lookup-form" autocomplete="off">
                  <input type="hidden" name="csrf_token" value="<?= $escape($pageData->csrfToken) ?>">
                  <input type="hidden" name="action" value="add_copy">
                  <div class="lookup-input-wrap">
                    <span class="material-symbols-outlined lookup-leading-icon" aria-hidden="true">qr_code_scanner</span>
                    <input
                      type="text"
                      name="inventory_code"
                      class="field-input lookup-input tabular-nums"
                      placeholder="Escanee o escriba código de inventario (ej. EJ-2026-00001)"
                      autocomplete="off"
                      <?= $canAddCopy ? '' : 'disabled' ?>
                      required
                    >
                  </div>
                  <button type="submit" class="btn btn-secondary lookup-btn" <?= $canAddCopy ? '' : 'disabled' ?>>
                    Agregar
                  </button>
                </form>
              </article>
            </div>

            <!-- Columna Derecha: Resumen del Préstamo -->
            <aside class="card summary-panel" aria-label="Resumen del préstamo">
              <header class="summary-header">
                <div>
                  <h2 class="summary-title">Resumen del Préstamo</h2>
                  <p class="summary-subtitle">
                    <?= $selectedUser !== null ? $escape($selectedUser['nombre_completo']) : 'Sin usuario verificado' ?>
                  </p>
                </div>
                <span class="summary-count-pill tabular-nums">
                  <?= $cartCount ?> ejemplar<?= $cartCount === 1 ? '' : 'es' ?>
                </span>
              </header>

              <div class="summary-body">
                <?php if ($pageData->loan->cartCopies === []): ?>
                  <div class="cart-empty">
                    <span class="material-symbols-outlined" aria-hidden="true">qr_code_2</span>
                    <p>No hay ejemplares escaneados en esta operación.</p>
                  </div>
                <?php else: ?>
                  <ul class="cart-list">
                    <?php foreach ($pageData->loan->cartCopies as $copy): ?>
                      <?php $thumb = $coverUrl($copy['portada_ruta']); ?>
                      <li class="cart-item">
                        <div class="cart-item-main">
                          <?php if ($thumb !== null): ?>
                            <img src="<?= $escape($thumb) ?>" alt="Portada de <?= $escape($copy['titulo']) ?>" class="cart-cover">
                          <?php else: ?>
                            <span class="cart-cover-fallback" aria-hidden="true">
                              <span class="material-symbols-outlined">menu_book</span>
                            </span>
                          <?php endif; ?>
                          <div class="cart-item-copy">
                            <p class="cart-item-title"><?= $escape($copy['titulo']) ?></p>
                            <p class="cart-item-meta tabular-nums">
                              <?= $escape($copy['codigo_inventario']) ?> · <?= $escape($copy['ubicacion_estante']) ?>
                            </p>
                          </div>
                        </div>

                        <div class="cart-item-actions">
                          <span class="badge <?= $copy['estado_disponibilidad'] === 'Disponible' ? 'badge-success' : 'badge-error' ?>">
                            <?= $escape($copy['estado_disponibilidad']) ?>
                          </span>
                          <form method="post" action="<?= $escape($pageData->actions->loanTabUrl) ?>">
                            <input type="hidden" name="csrf_token" value="<?= $escape($pageData->csrfToken) ?>">
                            <input type="hidden" name="action" value="remove_copy">
                            <input type="hidden" name="copy_id" value="<?= $copy['id'] ?>">
                            <button type="submit" class="btn-remove-copy" title="Quitar ejemplar" aria-label="Quitar ejemplar">
                              <span class="material-symbols-outlined" aria-hidden="true">close</span>
                            </button>
                          </form>
                        </div>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>

                <div class="summary-dates-box">
                  <div class="summary-date-row">
                    <span>Fecha de salida</span>
                    <span class="tabular-nums"><?= $escape($pageData->loan->loanDate) ?></span>
                  </div>
                  <div class="summary-date-row">
                    <span>
                      Plazo por perfil<?= $selectedUser !== null ? ' (' . $escape($selectedUser['nombre_tipo']) . ')' : '' ?>
                    </span>
                    <span class="tabular-nums">
                      <?= $selectedUser !== null ? $selectedUser['dias_prestamo'] . ' días naturales' : '—' ?>
                    </span>
                  </div>
                  <div class="summary-date-row is-total">
                    <span>Fecha límite de devolución</span>
                    <strong class="tabular-nums"><?= $pageData->loan->dueDate !== null ? $escape($pageData->loan->dueDate) : '—' ?></strong>
                  </div>
                </div>

                <form method="post" action="<?= $escape($pageData->actions->loanTabUrl) ?>" class="summary-footer-actions">
                  <input type="hidden" name="csrf_token" value="<?= $escape($pageData->csrfToken) ?>">
                  <button type="submit" name="action" value="clear_loan" class="btn btn-outline">
                    Limpiar
                  </button>
                  <button
                    type="submit"
                    name="action"
                    value="confirm_loan"
                    class="btn btn-primary summary-confirm-btn"
                    <?= $pageData->loan->canConfirm ? '' : 'disabled' ?>
                  >
                    <span class="material-symbols-outlined btn-icon" aria-hidden="true">check_circle</span>
                    <span>Confirmar Préstamo</span>
                  </button>
                </form>
              </div>
            </aside>
          </section>
        <?php else: ?>
          <!-- TAB 2: REGISTRAR DEVOLUCIÓN -->
          <section class="circulation-grid" aria-label="Registro de devoluciones">
            <div class="circulation-steps-col">
              <article class="card step-card">
                <header class="step-card-header-stack">
                  <h2 class="step-title">Buscar Ejemplar o Folio de Préstamo</h2>
                  <p class="step-subtitle">
                    Escanee el código de barras del libro devuelto para calcular retraso y condición física.
                  </p>
                </header>

                <form method="get" action="circulation.php" class="inline-lookup-form">
                  <input type="hidden" name="tab" value="return">
                  <div class="lookup-input-wrap">
                    <span class="material-symbols-outlined lookup-leading-icon" aria-hidden="true">qr_code_scanner</span>
                    <input
                      type="search"
                      name="return_q"
                      value="<?= $escape($pageData->returns->searchQuery) ?>"
                      class="field-input lookup-input tabular-nums"
                      placeholder="Código de ejemplar (ej. EJ-2026-00001) o folio #..."
                    >
                  </div>
                  <button type="submit" class="btn btn-outline lookup-btn">Buscar</button>
                </form>

                <?php if ($pageData->returns->notFound): ?>
                  <div class="alert alert-error" role="alert">
                    <span class="material-symbols-outlined alert-icon" aria-hidden="true">search_off</span>
                    <span>No se encontró ningún préstamo activo para "<?= $escape($pageData->returns->searchQuery) ?>".</span>
                  </div>
                <?php elseif ($selectedReturnLoan !== null): ?>
                  <?php $returnCover = $coverUrl($selectedReturnLoan['portada_ruta']); ?>
                  <div class="return-loan-card">
                    <div class="return-loan-main">
                      <?php if ($returnCover !== null): ?>
                        <img src="<?= $escape($returnCover) ?>" alt="Portada de <?= $escape($selectedReturnLoan['titulo']) ?>" class="cart-cover">
                      <?php else: ?>
                        <span class="cart-cover-fallback" aria-hidden="true">
                          <span class="material-symbols-outlined">menu_book</span>
                        </span>
                      <?php endif; ?>
                      <div class="return-loan-copy">
                        <p class="return-loan-title"><?= $escape($selectedReturnLoan['titulo']) ?></p>
                        <p class="return-loan-meta tabular-nums">
                          Ejemplar <?= $escape($selectedReturnLoan['codigo_inventario']) ?> · Préstamo #<?= $selectedReturnLoan['loan_id'] ?>
                        </p>
                        <p class="return-loan-user tabular-nums">
                          Usuario: <strong><?= $escape($selectedReturnLoan['nombre_usuario']) ?></strong> (<?= $escape($selectedReturnLoan['matricula_num_emp']) ?>) ·
                          <?= $selectedReturnLoan['is_overdue'] ? 'Venció el ' : 'Vence el ' ?><?= $escape($formatDate($selectedReturnLoan['fecha_compromiso'])) ?>
                        </p>
                      </div>
                    </div>
                    <span class="badge <?= $selectedReturnLoan['is_overdue'] ? 'badge-error' : 'badge-success' ?>">
                      <?= $selectedReturnLoan['is_overdue'] ? 'Vencido' : 'En plazo' ?>
                    </span>
                  </div>

                  <fieldset class="condition-fieldset">
                    <legend class="field-label">Condición física al recibir</legend>
                    <div class="condition-grid" data-condition-group>
                      <label class="condition-card is-selected">
                        <input
                          type="radio"
                          name="condition"
                          value="normal"
                          form="confirm-return-form"
                          class="condition-radio"
                          checked
                        >
                        <span class="condition-copy">
                          <span class="condition-title">Normal → Disponible</span>
                          <span class="condition-hint">Regresa directo a estantería</span>
                        </span>
                      </label>
                      <label class="condition-card">
                        <input
                          type="radio"
                          name="condition"
                          value="damaged"
                          form="confirm-return-form"
                          class="condition-radio"
                        >
                        <span class="condition-copy">
                          <span class="condition-title">Dañado → En Mantenimiento</span>
                          <span class="condition-hint">Enviar a revisión física / reparación</span>
                        </span>
                      </label>
                    </div>
                  </fieldset>
                <?php else: ?>
                  <div class="alert alert-info">
                    <span class="material-symbols-outlined alert-icon" aria-hidden="true">inventory</span>
                    <span>Actualmente no hay préstamos activos pendientes de devolución.</span>
                  </div>
                <?php endif; ?>
              </article>

              <!-- Cola rápida de préstamos activos en mostrador -->
              <article class="card queue-card">
                <header class="queue-header">
                  <h3 class="queue-title">Préstamos Activos Pendientes</h3>
                  <span class="queue-count tabular-nums"><?= count($pageData->returns->activeQueue) ?> en circulación</span>
                </header>
                <?php if ($pageData->returns->activeQueue === []): ?>
                  <p class="queue-empty">Sin préstamos pendientes por recibir.</p>
                <?php else: ?>
                  <ul class="queue-list">
                    <?php foreach ($pageData->returns->activeQueue as $queueItem): ?>
                      <?php $isCurrentQueue = $selectedReturnLoan !== null && $queueItem['loan_id'] === $selectedReturnLoan['loan_id']; ?>
                      <li>
                        <a
                          href="<?= $escape($queueItem['select_url']) ?>"
                          class="queue-item<?= $isCurrentQueue ? ' is-selected' : '' ?>"
                        >
                          <div class="queue-item-copy">
                            <span class="queue-item-title"><?= $escape($queueItem['titulo']) ?></span>
                            <span class="queue-item-meta tabular-nums">
                              <?= $escape($queueItem['codigo_inventario']) ?> · <?= $escape($queueItem['nombre_usuario']) ?> · Límite <?= $escape($formatDate($queueItem['fecha_compromiso'])) ?>
                            </span>
                          </div>
                          <span class="badge <?= $queueItem['is_overdue'] ? 'badge-error' : 'badge-success' ?>">
                            <?= $queueItem['is_overdue'] ? $queueItem['days_overdue'] . 'd mora' : 'En plazo' ?>
                          </span>
                        </a>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </article>
            </div>

            <!-- Columna Derecha: Cálculo de Retraso y Multa -->
            <aside class="card summary-panel" aria-label="Cálculo de retraso y multa">
              <header class="summary-header">
                <div>
                  <h2 class="summary-title">Cálculo de Retraso y Multa</h2>
                  <p class="summary-subtitle tabular-nums">
                    Tarifa vigente: $<?= number_format($pageData->fineRatePerDay, 2) ?> MXN por día natural
                  </p>
                </div>
              </header>

              <div class="summary-body">
                <?php if ($selectedReturnLoan === null): ?>
                  <div class="cart-empty">
                    <span class="material-symbols-outlined" aria-hidden="true">assignment_return</span>
                    <p>Busque o seleccione un préstamo activo para calcular la devolución.</p>
                  </div>
                <?php else: ?>
                  <div class="fine-calc-rows">
                    <div class="fine-calc-row">
                      <span>Días de retraso</span>
                      <strong class="tabular-nums <?= $selectedReturnLoan['days_overdue'] > 0 ? 'is-overdue' : 'is-ontime' ?>">
                        <?= $selectedReturnLoan['days_overdue'] ?> día<?= $selectedReturnLoan['days_overdue'] === 1 ? '' : 's' ?>
                      </strong>
                    </div>
                    <div class="fine-calc-row">
                      <span>Multa generada</span>
                      <span class="fine-calc-amount tabular-nums <?= $selectedReturnLoan['days_overdue'] > 0 ? 'is-overdue' : 'is-ontime' ?>">
                        $<?= number_format($selectedReturnLoan['estimated_fine'], 2) ?> MXN
                      </span>
                    </div>
                  </div>

                  <?php if ($selectedReturnLoan['days_overdue'] > 0): ?>
                    <div class="alert alert-error" role="note">
                      <span class="material-symbols-outlined alert-icon" aria-hidden="true">info</span>
                      <span>
                        Al registrar esta devolución se generará una multa pendiente y el usuario permanecerá bloqueado hasta su cobro (RN-04, RN-05).
                      </span>
                    </div>
                  <?php else: ?>
                    <div class="alert alert-success" role="note">
                      <span class="material-symbols-outlined alert-icon" aria-hidden="true">check_circle</span>
                      <span>
                        Entrega dentro del plazo pactado. No se generarán cargos económicos al usuario.
                      </span>
                    </div>
                  <?php endif; ?>

                  <form id="confirm-return-form" method="post" action="<?= $escape($pageData->actions->selfUrl) ?>">
                    <input type="hidden" name="csrf_token" value="<?= $escape($pageData->csrfToken) ?>">
                    <input type="hidden" name="action" value="confirm_return">
                    <input type="hidden" name="loan_id" value="<?= $selectedReturnLoan['loan_id'] ?>">
                    <button type="submit" class="btn btn-primary return-submit-btn">
                      <span class="material-symbols-outlined btn-icon" aria-hidden="true">assignment_turned_in</span>
                      <span>Registrar Devolución</span>
                    </button>
                  </form>
                <?php endif; ?>
              </div>
            </aside>
          </section>
        <?php endif; ?>
      </div>
    </main>
  </div>

  <script src="../js/circulation.js"></script>
</body>
</html>
