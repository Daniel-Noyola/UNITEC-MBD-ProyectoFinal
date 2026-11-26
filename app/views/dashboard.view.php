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
 *         available_copies: int,
 *         total_copies: int,
 *         available_percent: float,
 *         overdue_users: int,
 *         overdue_loans: int,
 *         due_today_loans: int,
 *         collected_fines: float,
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
 *             total: int
 *         },
 *         circulationFlow: array{
 *             subtitle: string,
 *             categories: list<string>,
 *             loans: list<int>,
 *             returns: list<int>
 *         },
 *         topBooks: array{
 *             categories: list<string>,
 *             full_titles: list<string>,
 *             counts: list<int>,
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
$chartsJson = json_encode(
    [
        'collectionStatus' => $pageData->charts->collectionStatus,
        'circulationFlow' => $pageData->charts->circulationFlow,
        'topBooks' => $pageData->charts->topBooks,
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
              Resumen de circulación, disponibilidad de acervo y control de mora en mostrador.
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

        <!-- Banda 1: 2x2 Indicadores Clave + Accesos Rápidos de Mostrador -->
        <div class="dashboard-band-top">
          <section aria-label="Indicadores clave" class="dashboard-kpi-grid">
            <article class="card dashboard-kpi-card">
              <header class="dashboard-kpi-header is-primary">
                <h2 class="dashboard-kpi-label">Préstamos Activos</h2>
                <span class="material-symbols-outlined dashboard-kpi-icon" aria-hidden="true">menu_book</span>
              </header>
              <div class="dashboard-kpi-body">
                <p class="dashboard-kpi-value tabular-nums"><?= number_format($kpis['active_loans']) ?></p>
                <span class="dashboard-kpi-meta is-secondary tabular-nums">
                  +<?= number_format($kpis['new_loans_in_period']) ?> <?= $escape($kpis['period_label']) ?>
                </span>
              </div>
            </article>

            <article class="card dashboard-kpi-card">
              <header class="dashboard-kpi-header is-success">
                <h2 class="dashboard-kpi-label">Ejemplares Disponibles</h2>
                <span class="material-symbols-outlined dashboard-kpi-icon" aria-hidden="true">inventory_2</span>
              </header>
              <div class="dashboard-kpi-body">
                <p class="dashboard-kpi-value tabular-nums"><?= number_format($kpis['available_copies']) ?></p>
                <span class="dashboard-kpi-meta is-success tabular-nums">
                  <?= number_format($kpis['available_percent'], 1) ?>% acervo
                </span>
              </div>
            </article>

            <article class="card dashboard-kpi-card">
              <header class="dashboard-kpi-header is-error">
                <h2 class="dashboard-kpi-label">Usuarios en Mora</h2>
                <span class="material-symbols-outlined dashboard-kpi-icon" aria-hidden="true">person_off</span>
              </header>
              <div class="dashboard-kpi-body">
                <p class="dashboard-kpi-value tabular-nums"><?= number_format($kpis['overdue_users']) ?></p>
                <span class="dashboard-kpi-meta is-error tabular-nums">
                  <?php if ($kpis['overdue_loans'] > 0): ?>
                    <?= number_format($kpis['overdue_loans']) ?> vencido<?= $kpis['overdue_loans'] === 1 ? '' : 's' ?>
                  <?php else: ?>
                    <?= number_format($kpis['due_today_loans']) ?> vencen hoy
                  <?php endif; ?>
                </span>
              </div>
            </article>

            <article class="card dashboard-kpi-card">
              <header class="dashboard-kpi-header is-secondary">
                <h2 class="dashboard-kpi-label">Recaudación de Multas</h2>
                <span class="material-symbols-outlined dashboard-kpi-icon" aria-hidden="true">payments</span>
              </header>
              <div class="dashboard-kpi-body">
                <p class="dashboard-kpi-value tabular-nums">$<?= number_format($kpis['collected_fines'], 2) ?></p>
                <span class="dashboard-kpi-meta is-neutral tabular-nums">
                  MXN · $<?= number_format($pageData->fineRatePerDay, 0) ?>/día
                </span>
              </div>
            </article>
          </section>

          <section class="card dashboard-panel" aria-label="Accesos rápidos de mostrador">
            <header class="dashboard-panel-header">
              <h2 class="dashboard-panel-title-sm">Accesos Rápidos de Mostrador</h2>
            </header>
            <div class="quick-actions-body">
              <a href="circulation.php" class="quick-action-link">
                <span class="quick-action-copy">
                  <span class="material-symbols-outlined quick-action-icon is-primary" aria-hidden="true">qr_code_scanner</span>
                  <span class="quick-action-text">Registrar Préstamo</span>
                </span>
                <span class="material-symbols-outlined quick-action-chevron" aria-hidden="true">chevron_right</span>
              </a>
              <a href="circulation.php?tab=return" class="quick-action-link">
                <span class="quick-action-copy">
                  <span class="material-symbols-outlined quick-action-icon is-secondary" aria-hidden="true">assignment_return</span>
                  <span class="quick-action-text">Registrar Devolución</span>
                </span>
                <span class="material-symbols-outlined quick-action-chevron" aria-hidden="true">chevron_right</span>
              </a>
              <a href="fines.php?status=Pendiente" class="quick-action-link">
                <span class="quick-action-copy">
                  <span class="material-symbols-outlined quick-action-icon is-error" aria-hidden="true">payments</span>
                  <span class="quick-action-text">Cobrar Multa Pendiente</span>
                </span>
                <span class="material-symbols-outlined quick-action-chevron" aria-hidden="true">chevron_right</span>
              </a>
            </div>
          </section>
        </div>

        <!-- Banda 2: Tabla de Préstamos Prioritarios + Dona Estado del Acervo -->
        <div class="dashboard-band-mid">
          <section class="card dashboard-panel" aria-label="Préstamos próximos a vencer o vencidos">
            <header class="dashboard-panel-header">
              <div>
                <h2 class="dashboard-panel-title">Préstamos Próximos a Vencer o Vencidos</h2>
                <p class="dashboard-panel-subtitle">Seguimiento prioritario para devolución en mostrador</p>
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
                  </tr>
                </thead>
                <tbody>
                  <?php if ($pageData->priorityLoans === []): ?>
                    <tr>
                      <td colspan="4" class="table-empty">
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
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </section>

          <article class="card dashboard-panel" aria-label="Estado del acervo">
            <header class="dashboard-panel-header">
              <div>
                <h2 class="dashboard-panel-title">Estado del Acervo</h2>
                <p class="dashboard-panel-subtitle">Distribución actual de ejemplares</p>
              </div>
              <span class="material-symbols-outlined dashboard-header-icon is-primary" aria-hidden="true">donut_large</span>
            </header>
            <div class="dashboard-chart-body is-centered">
              <div id="chart-collection-status" class="dashboard-chart-canvas"></div>
            </div>
          </article>
        </div>

        <!-- Banda 3: Flujo de Circulación + Top 5 Libros Más Solicitados -->
        <section aria-label="Gráficos operativos" class="dashboard-band-bottom">
          <article class="card dashboard-panel">
            <header class="dashboard-panel-header">
              <div>
                <h2 class="dashboard-panel-title">Flujo de Circulación: Préstamos vs. Devoluciones</h2>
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
              </div>
            </header>
            <div class="dashboard-chart-body">
              <div id="chart-circulation-flow" class="dashboard-chart-canvas"></div>
            </div>
          </article>

          <section class="card dashboard-panel" aria-label="Libros más solicitados">
            <header class="dashboard-panel-header">
              <div>
                <h2 class="dashboard-panel-title">Libros Más Solicitados</h2>
                <p class="dashboard-panel-subtitle">Top 5 títulos con mayor demanda</p>
              </div>
              <span class="material-symbols-outlined dashboard-header-icon is-secondary" aria-hidden="true">trending_up</span>
            </header>
            <div class="dashboard-chart-body is-centered">
              <?php if ($pageData->charts->topBooks['has_data']): ?>
                <div id="chart-top-books" class="dashboard-chart-canvas is-compact"></div>
              <?php else: ?>
                <div class="dashboard-chart-empty">
                  <span class="material-symbols-outlined" aria-hidden="true">bar_chart</span>
                  <p>Aún no hay préstamos registrados para generar el ranking de títulos.</p>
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
