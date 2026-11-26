<?php
declare(strict_types=1);

/**
 * @var object{
 *     title: string,
 *     activeNav: string,
 *     currentLibrarian: array{id: int, num_empleado: string, nombre_completo: string, correo: string},
 *     csrfToken: string,
 *     fineRatePerDay: float,
 *     flash: ?array{type: string, message: string},
 *     dbError: ?string,
 *     filters: object{
 *         search: string,
 *         status: string,
 *         statusLinks: list<array{key: string, label: string, tone: string, url: string, is_active: bool}>
 *     },
 *     summary: array{
 *         pending_total: float,
 *         pending_count: int,
 *         collected_month_total: float,
 *         collected_month_count: int,
 *         waived_count: int
 *     },
 *     monthlyTrend: array{
 *         categories: list<string>,
 *         collected: list<float>,
 *         generated: list<float>,
 *         has_data: bool
 *     },
 *     fines: list<array{
 *         id: int,
 *         folio: string,
 *         prestamo_id: int,
 *         usuario_id: int,
 *         nombre_usuario: string,
 *         matricula_num_emp: string,
 *         usuario_estado: string,
 *         titulo_libro: string,
 *         codigo_inventario: string,
 *         dias_retraso: int,
 *         monto_total: float,
 *         fecha_generacion: string,
 *         estado_pago: string,
 *         bibliotecario_id: ?int,
 *         nombre_bibliotecario: ?string,
 *         num_empleado_bibliotecario: ?string,
 *         user_pending_fines_count: int,
 *         user_overdue_loans_count: int,
 *         will_unlock_user: bool
 *     }>,
 *     actions: object{
 *         selfUrl: string,
 *         clearFiltersUrl: string
 *     }
 * } $pageData
 */
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$formatDate = static function (string $isoDate): string {
    $timestamp = strtotime($isoDate);
    return $timestamp !== false ? date('d/m/Y', $timestamp) : $isoDate;
};
$statusBadgeClass = static function (string $status): string {
    return match ($status) {
        'Pendiente' => 'badge-error',
        'Pagada' => 'badge-success',
        default => 'badge-neutral',
    };
};

$activeNav = $pageData->activeNav;
$currentLibrarian = $pageData->currentLibrarian;
$summary = $pageData->summary;
$chartJson = json_encode(
    $pageData->monthlyTrend,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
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
  <link rel="stylesheet" href="../styles/fines.css">
  <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
</head>
<body>
  <div class="app-shell">
    <?php require __DIR__ . '/partials/topbar.php'; ?>

    <main class="app-main">
      <div class="app-container page-stack">
        <div class="page-header">
          <div class="page-header-copy">
            <h1 class="page-title">Sanciones y Multas</h1>
            <p class="page-subtitle">
              Control de adeudos por devolución tardía (<span class="tabular-nums">$<?= number_format($pageData->fineRatePerDay, 2) ?> MXN/día</span>) y liberación automática de solvencia al liquidar.
            </p>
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

        <!-- Grid Asimétrico Superior: Stack de 2 KPIs (4 cols) + Gráfica Mensual (8 cols) -->
        <div class="fines-analytics-grid">
          <section aria-label="Resumen de multas" class="fines-kpi-stack">
            <article class="card fines-kpi-card">
              <header class="fines-kpi-header is-error">
                <p class="fines-kpi-label">Total Multas Pendientes</p>
                <span class="material-symbols-outlined fines-kpi-icon" aria-hidden="true">warning</span>
              </header>
              <div class="fines-kpi-body">
                <p class="fines-kpi-value is-error tabular-nums">
                  $<?= number_format($summary['pending_total'], 2) ?> MXN
                </p>
                <p class="fines-kpi-caption tabular-nums">
                  Correspondiente a <?= $summary['pending_count'] ?> folio<?= $summary['pending_count'] === 1 ? '' : 's' ?> activo<?= $summary['pending_count'] === 1 ? '' : 's' ?>
                </p>
              </div>
            </article>

            <article class="card fines-kpi-card">
              <header class="fines-kpi-header is-success">
                <p class="fines-kpi-label">Total Recaudado en el Mes</p>
                <span class="material-symbols-outlined fines-kpi-icon" aria-hidden="true">payments</span>
              </header>
              <div class="fines-kpi-body">
                <p class="fines-kpi-value is-success tabular-nums">
                  $<?= number_format($summary['collected_month_total'], 2) ?> MXN
                </p>
                <p class="fines-kpi-caption tabular-nums">
                  <?= $summary['collected_month_count'] ?> sanción<?= $summary['collected_month_count'] === 1 ? '' : 'es' ?> liquidada<?= $summary['collected_month_count'] === 1 ? '' : 's' ?> en mostrador
                </p>
              </div>
            </article>
          </section>

          <section aria-label="Tendencia mensual de multas" class="card fines-chart-card">
            <header class="fines-chart-header">
              <div>
                <h2 class="fines-chart-title">Recaudación y Adeudos Generados (Últimos 6 Meses)</h2>
                <p class="fines-chart-subtitle">
                  Comparativa mensual en MXN entre sanciones liquidadas en mostrador y nuevos adeudos
                </p>
              </div>
              <div class="fines-chart-legend" aria-label="Leyenda de gráfica">
                <span class="fines-legend-item">
                  <span class="fines-legend-dot is-collected" aria-hidden="true"></span>
                  <span>Cobrado</span>
                </span>
                <span class="fines-legend-item">
                  <span class="fines-legend-dot is-generated" aria-hidden="true"></span>
                  <span>Generado</span>
                </span>
              </div>
            </header>
            <div class="fines-chart-body">
              <div id="chart-fines-monthly" class="fines-chart-canvas"></div>
            </div>
            <script type="application/json" id="fines-chart-data"><?= $chartJson !== false ? $chartJson : '{}' ?></script>
          </section>
        </div>

        <!-- Tabla Operativa de Sanciones -->
        <section class="card fines-table-card" aria-label="Listado de sanciones y multas">
          <div class="fines-toolbar">
            <form method="get" action="fines.php" class="fines-search-form">
              <span class="material-symbols-outlined fines-search-icon" aria-hidden="true">search</span>
              <?php if ($pageData->filters->status !== 'all'): ?>
                <input type="hidden" name="status" value="<?= $escape($pageData->filters->status) ?>">
              <?php endif; ?>
              <input
                type="search"
                name="q"
                value="<?= $escape($pageData->filters->search) ?>"
                class="fines-search-input"
                aria-label="Buscar multa por folio, usuario, matrícula o ejemplar"
                placeholder="Buscar por folio, matrícula, usuario, libro o ejemplar..."
              >
            </form>

            <div class="fines-filter-group" role="group" aria-label="Filtrar multas por estado">
              <span class="fines-filter-label">Estado:</span>
              <?php foreach ($pageData->filters->statusLinks as $statusLink): ?>
                <?php
                $toneClass = $statusLink['tone'] !== 'neutral'
                    ? ' filter-chip-' . $statusLink['tone']
                    : '';
                ?>
                <a
                  href="<?= $escape($statusLink['url']) ?>"
                  class="filter-chip<?= $toneClass ?><?= $statusLink['is_active'] ? ' is-active' : '' ?>"
                >
                  <?= $escape($statusLink['label']) ?>
                </a>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th scope="col">Folio</th>
                  <th scope="col">Usuario</th>
                  <th scope="col">Préstamo / Ejemplar</th>
                  <th scope="col">Mora</th>
                  <th scope="col">Monto</th>
                  <th scope="col">Estado</th>
                  <th scope="col">Bibliotecario</th>
                  <th scope="col" class="col-right">Acción</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($pageData->fines === []): ?>
                  <tr>
                    <td colspan="8" class="table-empty">
                      <?php if ($pageData->filters->search !== '' || $pageData->filters->status !== 'all'): ?>
                        No se encontraron sanciones que coincidan con los filtros actuales.
                        <a href="<?= $escape($pageData->actions->clearFiltersUrl) ?>" class="fines-clear-link">Restablecer filtros</a>
                      <?php else: ?>
                        No hay sanciones ni multas registradas hasta el momento.
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($pageData->fines as $fine): ?>
                    <tr>
                      <td>
                        <span class="fine-folio tabular-nums"><?= $escape($fine['folio']) ?></span>
                        <span class="fine-date tabular-nums"><?= $escape($formatDate($fine['fecha_generacion'])) ?></span>
                      </td>
                      <td>
                        <div class="fine-user-name"><?= $escape($fine['nombre_usuario']) ?></div>
                        <div class="fine-user-meta tabular-nums">ID <?= $escape($fine['matricula_num_emp']) ?></div>
                      </td>
                      <td>
                        <div class="fine-book-title"><?= $escape($fine['titulo_libro']) ?></div>
                        <div class="fine-book-meta tabular-nums">
                          <?= $escape($fine['codigo_inventario']) ?> · Préstamo #<?= $fine['prestamo_id'] ?>
                        </div>
                      </td>
                      <td>
                        <span class="fine-days tabular-nums">
                          <?= $fine['dias_retraso'] ?> día<?= $fine['dias_retraso'] === 1 ? '' : 's' ?>
                        </span>
                      </td>
                      <td>
                        <span class="fine-amount tabular-nums">
                          $<?= number_format($fine['monto_total'], 2) ?> MXN
                        </span>
                      </td>
                      <td>
                        <span class="badge <?= $statusBadgeClass($fine['estado_pago']) ?>" role="status">
                          <span class="badge-dot" aria-hidden="true"></span>
                          <span><?= $escape($fine['estado_pago']) ?></span>
                        </span>
                      </td>
                      <td>
                        <?php if ($fine['nombre_bibliotecario'] !== null): ?>
                          <span class="fine-librarian tabular-nums">
                            <?= $escape($fine['nombre_bibliotecario']) ?> (<?= $escape($fine['num_empleado_bibliotecario'] ?? '') ?>)
                          </span>
                        <?php else: ?>
                          <span class="fine-librarian is-unassigned">Sin asignar</span>
                        <?php endif; ?>
                      </td>
                      <td class="col-right">
                        <?php if ($fine['estado_pago'] === 'Pendiente'): ?>
                          <div class="fine-row-actions">
                            <button
                              type="button"
                              class="btn btn-primary btn-sm js-open-pay-modal"
                              data-fine-id="<?= $fine['id'] ?>"
                              data-folio="<?= $escape($fine['folio']) ?>"
                              data-user-name="<?= $escape($fine['nombre_usuario']) ?>"
                              data-amount="$<?= number_format($fine['monto_total'], 2) ?> MXN"
                              data-will-unlock="<?= $fine['will_unlock_user'] ? '1' : '0' ?>"
                            >
                              Cobrar
                            </button>
                            <button
                              type="button"
                              class="btn-table-icon js-open-waive-modal"
                              title="Condonar multa"
                              aria-label="Condonar multa <?= $escape($fine['folio']) ?>"
                              data-fine-id="<?= $fine['id'] ?>"
                              data-folio="<?= $escape($fine['folio']) ?>"
                              data-user-name="<?= $escape($fine['nombre_usuario']) ?>"
                              data-amount="$<?= number_format($fine['monto_total'], 2) ?> MXN"
                              data-will-unlock="<?= $fine['will_unlock_user'] ? '1' : '0' ?>"
                            >
                              <span class="material-symbols-outlined" aria-hidden="true">money_off</span>
                            </button>
                          </div>
                        <?php elseif ($fine['estado_pago'] === 'Pagada'): ?>
                          <span class="fine-settled-label">Liquidada</span>
                        <?php else: ?>
                          <span class="fine-settled-label">Condonada</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <div class="table-footer">
            <span class="tabular-nums">
              Mostrando <?= count($pageData->fines) ?> registro<?= count($pageData->fines) === 1 ? '' : 's' ?>
            </span>
            <span class="tabular-nums">
              Tarifa vigente por mora: $<?= number_format($pageData->fineRatePerDay, 2) ?> MXN/día
            </span>
          </div>
        </section>
      </div>
    </main>
  </div>

  <!-- Modal: Confirmar Cobro de Multa -->
  <div
    id="pay-modal"
    class="modal-backdrop"
    role="dialog"
    aria-modal="true"
    aria-labelledby="pay-modal-title"
    hidden
  >
    <article class="modal-dialog fines-modal-dialog">
      <header class="modal-header">
        <div>
          <h2 id="pay-modal-title" class="modal-title">Confirmar Cobro de Multa</h2>
          <p id="pay-modal-subtitle" class="modal-subtitle tabular-nums">Folio —</p>
        </div>
        <button type="button" class="modal-close" data-close-modal="pay-modal" aria-label="Cerrar ventana">
          <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>
      </header>

      <p id="pay-modal-message" class="fines-modal-copy">
        Al confirmar el pago de <strong class="tabular-nums">$0.00 MXN</strong>, el usuario quedará automáticamente <strong>Habilitado</strong> para nuevos préstamos.
      </p>

      <p class="fines-modal-trace">
        Operador que recibe en mostrador: <strong><?= $escape($currentLibrarian['nombre_completo']) ?></strong> (<?= $escape($currentLibrarian['num_empleado']) ?>).
      </p>

      <form method="post" action="<?= $escape($pageData->actions->selfUrl) ?>" class="modal-footer">
        <input type="hidden" name="csrf_token" value="<?= $escape($pageData->csrfToken) ?>">
        <input type="hidden" name="action" value="pay_fine">
        <input id="pay-modal-fine-id" type="hidden" name="fine_id" value="">
        <button type="button" class="btn btn-outline" data-close-modal="pay-modal">Cancelar</button>
        <button type="submit" class="btn btn-primary">Confirmar Cobro</button>
      </form>
    </article>
  </div>

  <!-- Modal: Confirmar Condonación de Multa -->
  <div
    id="waive-modal"
    class="modal-backdrop"
    role="dialog"
    aria-modal="true"
    aria-labelledby="waive-modal-title"
    hidden
  >
    <article class="modal-dialog fines-modal-dialog">
      <header class="modal-header">
        <div>
          <h2 id="waive-modal-title" class="modal-title">Confirmar Condonación de Multa</h2>
          <p id="waive-modal-subtitle" class="modal-subtitle tabular-nums">Folio —</p>
        </div>
        <button type="button" class="modal-close" data-close-modal="waive-modal" aria-label="Cerrar ventana">
          <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>
      </header>

      <p id="waive-modal-message" class="fines-modal-copy">
        Se registrará la condonación de la sanción preservando la trazabilidad en el historial contable (RN-06).
      </p>

      <p class="fines-modal-trace">
        Autoriza en mostrador: <strong><?= $escape($currentLibrarian['nombre_completo']) ?></strong> (<?= $escape($currentLibrarian['num_empleado']) ?>).
      </p>

      <form method="post" action="<?= $escape($pageData->actions->selfUrl) ?>" class="modal-footer">
        <input type="hidden" name="csrf_token" value="<?= $escape($pageData->csrfToken) ?>">
        <input type="hidden" name="action" value="waive_fine">
        <input id="waive-modal-fine-id" type="hidden" name="fine_id" value="">
        <button type="button" class="btn btn-outline" data-close-modal="waive-modal">Cancelar</button>
        <button type="submit" class="btn btn-secondary">Confirmar Condonación</button>
      </form>
    </article>
  </div>

  <script src="../js/fines.js"></script>
</body>
</html>
