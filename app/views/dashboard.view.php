<?php
declare(strict_types=1);

/**
 * @var object{
 *     title: string,
 *     activeNav: string,
 *     currentLibrarian: array{id: int, num_empleado: string, nombre_completo: string, correo: string},
 *     fineRatePerDay: float,
 *     dbError: ?string,
 *     activeRange: string,
 *     rangeLinks: list<array{key: string, label: string, url: string, is_active: bool}>,
 *     kpis: array{
 *         active_loans: int,
 *         new_loans_in_period: int,
 *         returns_in_period: int,
 *         available_copies: int,
 *         total_copies: int,
 *         available_percent: float,
 *         overdue_users: int,
 *         overdue_loans: int,
 *         due_today_loans: int,
 *         due_next_3_days: int,
 *         collected_fines: float,
 *         pending_fines: float,
 *         pending_fines_count: int,
 *         period_label: string
 *     },
 *     priorityLoans: list<array{
 *         loan_id: int,
 *         nombre_usuario: string,
 *         matricula_num_emp: string,
 *         nombre_tipo: string,
 *         titulo: string,
 *         codigo_inventario: string,
 *         fecha_compromiso: string,
 *         days_until_due: int,
 *         status_label: string,
 *         status_tone: string,
 *         return_url: string
 *     }>,
 *     charts: object{
 *         collectionStatus: array{
 *             labels: list<string>,
 *             series: list<int>,
 *             colors: list<string>,
 *             total: int,
 *             available_count: int,
 *             available_percent: float,
 *             damaged_count: int,
 *             conservation: list<array{label: string, count: int, percent: float, tone: string}>
 *         },
 *         circulationFlow: array{
 *             subtitle: string,
 *             categories: list<string>,
 *             loans: list<int>,
 *             returns: list<int>,
 *             overdue: list<int>,
 *             totals: array{loans: int, returns: int, overdue: int}
 *         },
 *         categoryDemand: array{
 *             categories: list<string>,
 *             full_names: list<string>,
 *             loan_counts: list<int>,
 *             active_counts: list<int>,
 *             has_data: bool
 *         }
 *     }
 * } $pageData
 */
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$formatDate = static function (string $isoDate): string {
    $timestamp = strtotime($isoDate);
    return $timestamp !== false ? date('d/m/Y', $timestamp) : $isoDate;
};
$badgeClassForTone = static function (string $tone): string {
    return match ($tone) {
        'error' => 'badge-error',
        'warning' => 'badge-warning',
        'success' => 'badge-success',
        default => 'badge-neutral',
    };
};

$activeNav = $pageData->activeNav;
$currentLibrarian = $pageData->currentLibrarian;
$kpis = $pageData->kpis;
$collectionStatus = $pageData->charts->collectionStatus;
$flowTotals = $pageData->charts->circulationFlow['totals'];
$chartsJson = json_encode(
    [
        'collectionStatus' => $collectionStatus,
        'circulationFlow' => $pageData->charts->circulationFlow,
        'categoryDemand' => $pageData->charts->categoryDemand,
    ],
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
  <link rel="stylesheet" href="../styles/dashboard.css">
  <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
</head>
<body>
  <div class="app-shell">
    <?php require __DIR__ . '/partials/topbar.php'; ?>

    <main class="app-main">
      <div class="app-container page-stack">
        <div class="page-header">
          <div class="page-header-copy">
            <h1 class="page-title">Dashboard y Monitoreo Operativo</h1>
            <p class="page-subtitle">
              Pulso diario de mostrador, flujo de circulación, salud del acervo y control de mora.
            </p>
          </div>

          <div role="group" aria-label="Filtro de periodo" class="range-selector">
            <?php foreach ($pageData->rangeLinks as $rangeLink): ?>
              <a
                href="<?= $escape($rangeLink['url']) ?>"
                class="range-pill<?= $rangeLink['is_active'] ? ' is-active' : '' ?>"
                aria-current="<?= $rangeLink['is_active'] ? 'true' : 'false' ?>"
              >
                <?= $escape($rangeLink['label']) ?>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <?php if ($pageData->dbError !== null): ?>
          <div class="alert alert-error" role="alert">
            <span class="material-symbols-outlined alert-icon" aria-hidden="true">database_off</span>
            <span><?= $escape($pageData->dbError) ?></span>
          </div>
        <?php endif; ?>

        <!-- Banda 1: Pulso del Día (4 KPIs clicables + franja de accesos rápidos) -->
        <section aria-label="Pulso operativo del día" class="dashboard-band-pulse">
          <div class="dashboard-kpi-grid">
            <a href="circulation.php?tab=return" class="card dashboard-kpi-card">
              <header class="dashboard-kpi-header is-primary">
                <span class="dashboard-kpi-title-group">
                  <span class="material-symbols-outlined dashboard-kpi-icon" aria-hidden="true">menu_book</span>
                  <h2 class="dashboard-kpi-label">Préstamos Activos</h2>
                </span>
                <span class="material-symbols-outlined dashboard-kpi-arrow" aria-hidden="true">arrow_outward</span>
              </header>
              <div class="dashboard-kpi-body">
                <p class="dashboard-kpi-value tabular-nums"><?= number_format($kpis['active_loans']) ?></p>
                <span class="dashboard-kpi-meta is-secondary tabular-nums">
                  +<?= number_format($kpis['new_loans_in_period']) ?> <?= $escape($kpis['period_label']) ?>
                </span>
              </div>
            </a>

            <a href="circulation.php?tab=return" class="card dashboard-kpi-card">
              <header class="dashboard-kpi-header is-warning">
                <span class="dashboard-kpi-title-group">
                  <span class="material-symbols-outlined dashboard-kpi-icon" aria-hidden="true">event_upcoming</span>
                  <h2 class="dashboard-kpi-label">Vencen Hoy</h2>
                </span>
                <span class="material-symbols-outlined dashboard-kpi-arrow" aria-hidden="true">arrow_outward</span>
              </header>
              <div class="dashboard-kpi-body">
                <p class="dashboard-kpi-value tabular-nums"><?= number_format($kpis['due_today_loans']) ?></p>
                <?php if ($kpis['due_next_3_days'] > 0): ?>
                  <span class="dashboard-kpi-meta is-warning tabular-nums">
                    <?= number_format($kpis['due_next_3_days']) ?> próx. 3 días
                  </span>
                <?php else: ?>
                  <span class="dashboard-kpi-meta is-neutral tabular-nums">
                    <?= number_format($kpis['returns_in_period']) ?> devueltos <?= $escape($kpis['period_label']) ?>
                  </span>
                <?php endif; ?>
              </div>
            </a>

            <a href="fines.php?status=Pendiente" class="card dashboard-kpi-card">
              <header class="dashboard-kpi-header is-error">
                <span class="dashboard-kpi-title-group">
                  <span class="material-symbols-outlined dashboard-kpi-icon" aria-hidden="true">person_off</span>
                  <h2 class="dashboard-kpi-label">Usuarios en Mora</h2>
                </span>
                <span class="material-symbols-outlined dashboard-kpi-arrow" aria-hidden="true">arrow_outward</span>
              </header>
              <div class="dashboard-kpi-body">
                <p class="dashboard-kpi-value tabular-nums"><?= number_format($kpis['overdue_users']) ?></p>
                <?php if ($kpis['overdue_loans'] > 0): ?>
                  <span class="dashboard-kpi-meta is-error tabular-nums">
                    <?= number_format($kpis['overdue_loans']) ?> vencido<?= $kpis['overdue_loans'] === 1 ? '' : 's' ?>
                  </span>
                <?php else: ?>
                  <span class="dashboard-kpi-meta is-success">Al corriente</span>
                <?php endif; ?>
              </div>
            </a>

            <a href="fines.php" class="card dashboard-kpi-card">
              <header class="dashboard-kpi-header is-secondary">
                <span class="dashboard-kpi-title-group">
                  <span class="material-symbols-outlined dashboard-kpi-icon" aria-hidden="true">payments</span>
                  <h2 class="dashboard-kpi-label">Recaudación de Multas</h2>
                </span>
                <span class="material-symbols-outlined dashboard-kpi-arrow" aria-hidden="true">arrow_outward</span>
              </header>
              <div class="dashboard-kpi-body">
                <p class="dashboard-kpi-value tabular-nums">$<?= number_format($kpis['collected_fines'], 2) ?></p>
                <?php if ($kpis['pending_fines'] > 0): ?>
                  <span class="dashboard-kpi-meta is-error tabular-nums">
                    $<?= number_format($kpis['pending_fines'], 2) ?> pendiente
                  </span>
                <?php else: ?>
                  <span class="dashboard-kpi-meta is-success">Sin saldo pendiente</span>
                <?php endif; ?>
              </div>
            </a>
          </div>

          <section class="dashboard-quick-strip" aria-label="Accesos rápidos de mostrador">
            <a href="circulation.php" class="card quick-strip-link">
              <span class="quick-strip-icon is-primary">
                <span class="material-symbols-outlined" aria-hidden="true">qr_code_scanner</span>
              </span>
              <span class="quick-strip-copy">
                <span class="quick-strip-title">Registrar Préstamo</span>
                <span class="quick-strip-sub">Salida rápida por matrícula y código</span>
              </span>
              <span class="material-symbols-outlined quick-strip-chevron" aria-hidden="true">chevron_right</span>
            </a>

            <a href="circulation.php?tab=return" class="card quick-strip-link">
              <span class="quick-strip-icon is-secondary">
                <span class="material-symbols-outlined" aria-hidden="true">assignment_return</span>
              </span>
              <span class="quick-strip-copy">
                <span class="quick-strip-title">Registrar Devolución</span>
                <span class="quick-strip-sub">Recepción y cálculo automático de mora</span>
              </span>
              <span class="material-symbols-outlined quick-strip-chevron" aria-hidden="true">chevron_right</span>
            </a>

            <a href="fines.php?status=Pendiente" class="card quick-strip-link">
              <span class="quick-strip-icon is-error">
                <span class="material-symbols-outlined" aria-hidden="true">payments</span>
              </span>
              <span class="quick-strip-copy">
                <span class="quick-strip-title">Cobrar Multas Pendientes</span>
                <span class="quick-strip-sub tabular-nums">
                  <?php if ($kpis['pending_fines_count'] > 0): ?>
                    <?= number_format($kpis['pending_fines_count']) ?> pendiente<?= $kpis['pending_fines_count'] === 1 ? '' : 's' ?> · $<?= number_format($kpis['pending_fines'], 2) ?> MXN
                  <?php else: ?>
                    Sin saldos pendientes por cobrar
                  <?php endif; ?>
                </span>
              </span>
              <span class="material-symbols-outlined quick-strip-chevron" aria-hidden="true">chevron_right</span>
            </a>
          </section>
        </section>

        <!-- Banda 2: Protagonista (Flujo de Circulación 8fr + Estado y Salud del Acervo 4fr) -->
        <section aria-label="Panorama operativo y estado del acervo" class="dashboard-band-hero">
          <article class="card dashboard-panel">
            <header class="dashboard-panel-header">
              <div>
                <h2 class="dashboard-panel-title">Flujo de Circulación: Préstamos, Devoluciones y Retrasos</h2>
                <p class="dashboard-panel-subtitle">
                  <?= $escape($pageData->charts->circulationFlow['subtitle']) ?>
                </p>
              </div>
              <div class="dashboard-legend" aria-label="Leyenda de flujo">
                <span class="dashboard-legend-item">
                  <span class="dashboard-legend-dot is-primary" aria-hidden="true"></span>
                  <span>Préstamos</span>
                </span>
                <span class="dashboard-legend-item">
                  <span class="dashboard-legend-dot is-secondary" aria-hidden="true"></span>
                  <span>Devoluciones</span>
                </span>
                <span class="dashboard-legend-item">
                  <span class="dashboard-legend-dot is-error" aria-hidden="true"></span>
                  <span>Con retraso</span>
                </span>
              </div>
            </header>

            <div class="flow-summary-strip" aria-label="Totales del periodo">
              <div class="flow-summary-pill">
                <span class="flow-summary-label">Salidas en periodo</span>
                <strong class="flow-summary-value is-primary tabular-nums"><?= number_format($flowTotals['loans']) ?></strong>
              </div>
              <div class="flow-summary-pill">
                <span class="flow-summary-label">Devoluciones</span>
                <strong class="flow-summary-value is-secondary tabular-nums"><?= number_format($flowTotals['returns']) ?></strong>
              </div>
              <div class="flow-summary-pill">
                <span class="flow-summary-label">Vencidos / Tardíos</span>
                <strong class="flow-summary-value is-error tabular-nums"><?= number_format($flowTotals['overdue']) ?></strong>
              </div>
            </div>

            <div class="dashboard-chart-body">
              <div id="chart-circulation-flow" class="dashboard-chart-canvas is-hero"></div>
            </div>
          </article>

          <article class="card dashboard-panel" aria-label="Estado del acervo">
            <header class="dashboard-panel-header">
              <div>
                <h2 class="dashboard-panel-title">Estado del Acervo</h2>
                <p class="dashboard-panel-subtitle">Disponibilidad y salud física</p>
              </div>
              <span class="badge badge-success tabular-nums">
                <?= number_format($collectionStatus['available_percent'], 1) ?>% disponible
              </span>
            </header>

            <div class="dashboard-chart-body is-centered">
              <div id="chart-collection-status" class="dashboard-chart-canvas is-donut"></div>
            </div>

            <footer class="conservation-footer" aria-label="Salud física por estado de conservación">
              <div class="conservation-header">
                <span class="conservation-title">Salud física (conservación)</span>
                <span class="conservation-total tabular-nums">
                  <?= number_format($collectionStatus['damaged_count']) ?> dañado<?= $collectionStatus['damaged_count'] === 1 ? '' : 's' ?>
                </span>
              </div>

              <div class="conservation-bar" role="img" aria-label="Distribución proporcional de conservación del acervo">
                <?php foreach ($collectionStatus['conservation'] as $item): ?>
                  <?php if ($item['percent'] > 0): ?>
                    <span
                      class="conservation-segment is-<?= $escape($item['tone']) ?>"
                      style="width: <?= number_format($item['percent'], 1, '.', '') ?>%;"
                      title="<?= $escape($item['label']) ?>: <?= $item['count'] ?> (<?= number_format($item['percent'], 1) ?>%)"
                    ></span>
                  <?php endif; ?>
                <?php endforeach; ?>
              </div>

              <ul class="conservation-legend">
                <?php foreach ($collectionStatus['conservation'] as $item): ?>
                  <li class="conservation-legend-item">
                    <span class="conservation-dot is-<?= $escape($item['tone']) ?>" aria-hidden="true"></span>
                    <span class="conservation-label"><?= $escape($item['label']) ?></span>
                    <strong class="conservation-count tabular-nums"><?= number_format($item['count']) ?></strong>
                  </li>
                <?php endforeach; ?>
              </ul>
            </footer>
          </article>
        </section>

        <!-- Banda 3: Acción Inmediata (Préstamos Prioritarios 7fr) + Demanda por Categoría (5fr) -->
        <section aria-label="Seguimiento prioritario y demanda por categoría" class="dashboard-band-bottom">
          <section class="card dashboard-panel" aria-label="Préstamos próximos a vencer o vencidos">
            <header class="dashboard-panel-header">
              <div>
                <h2 class="dashboard-panel-title">Préstamos Próximos a Vencer o Vencidos</h2>
                <p class="dashboard-panel-subtitle">Seguimiento prioritario para recepción en mostrador</p>
              </div>
              <a href="circulation.php?tab=return" class="dashboard-panel-link">Ir a Devoluciones</a>
            </header>

            <div class="table-wrap dashboard-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th scope="col">Usuario</th>
                    <th scope="col">Ejemplar</th>
                    <th scope="col">Fecha límite</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="col-action">Acción</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if ($pageData->priorityLoans === []): ?>
                    <tr>
                      <td colspan="5" class="table-empty">
                        No hay préstamos activos pendientes de devolución en este momento.
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($pageData->priorityLoans as $loan): ?>
                      <tr>
                        <td>
                          <div class="loan-user-name"><?= $escape($loan['nombre_usuario']) ?></div>
                          <div class="loan-submeta tabular-nums">
                            <?= $escape($loan['matricula_num_emp']) ?> · <?= $escape($loan['nombre_tipo']) ?>
                          </div>
                        </td>
                        <td>
                          <a href="<?= $escape($loan['return_url']) ?>" class="loan-book-link">
                            <?= $escape($loan['titulo']) ?>
                          </a>
                          <div class="loan-submeta tabular-nums">
                            <?= $escape($loan['codigo_inventario']) ?> · Préstamo #<?= $loan['loan_id'] ?>
                          </div>
                        </td>
                        <td>
                          <span class="loan-due-date tabular-nums">
                            <?= $escape($formatDate($loan['fecha_compromiso'])) ?>
                          </span>
                        </td>
                        <td>
                          <span class="badge <?= $badgeClassForTone($loan['status_tone']) ?>" role="status">
                            <span class="badge-dot" aria-hidden="true"></span>
                            <span><?= $escape($loan['status_label']) ?></span>
                          </span>
                        </td>
                        <td class="col-action">
                          <a href="<?= $escape($loan['return_url']) ?>" class="loan-return-action">
                            Recibir
                          </a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </section>

          <section class="card dashboard-panel" aria-label="Demanda por categoría">
            <header class="dashboard-panel-header">
              <div>
                <h2 class="dashboard-panel-title">Demanda por Categoría</h2>
                <p class="dashboard-panel-subtitle">Top categorías por volumen de préstamos</p>
              </div>
              <span class="material-symbols-outlined dashboard-header-icon is-secondary" aria-hidden="true">category</span>
            </header>
            <div class="dashboard-chart-body is-centered">
              <?php if ($pageData->charts->categoryDemand['has_data']): ?>
                <div id="chart-category-demand" class="dashboard-chart-canvas is-compact"></div>
              <?php else: ?>
                <div class="dashboard-chart-empty">
                  <span class="material-symbols-outlined" aria-hidden="true">bar_chart</span>
                  <p>Aún no hay préstamos registrados para medir la demanda por categoría.</p>
                </div>
              <?php endif; ?>
            </div>
          </section>
        </section>
      </div>
    </main>
  </div>

  <script type="application/json" id="dashboard-charts-data"><?= $chartsJson !== false ? $chartsJson : '{}' ?></script>
  <script src="../js/dashboard.js"></script>
</body>
</html>
