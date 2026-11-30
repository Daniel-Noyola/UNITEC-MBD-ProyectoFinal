<?php
declare(strict_types=1);

/**
 * @var object{
 *     title: string,
 *     activeNav: string,
 *     currentLibrarian: array{id: int, num_empleado: string, nombre_completo: string, correo: string},
 *     fineRatePerDay: float,
 *     dbError: ?string,
 *     activeReport: string,
 *     reportTabs: list<array{
 *         key: string,
 *         label: string,
 *         description: string,
 *         icon: string,
 *         url: string,
 *         is_active: bool
 *     }>,
 *     filters: object{
 *         preset: string,
 *         from: string,
 *         to: string,
 *         label: string,
 *         presetLinks: list<array{key: string, label: string, url: string, is_active: bool}>,
 *         exportCsvUrl: string
 *     },
 *     kpis: list<array{label: string, value: string, meta: string, tone: string, icon: string}>,
 *     chart: array{
 *         type: string,
 *         title: string,
 *         subtitle: string,
 *         insight: string,
 *         has_data: bool,
 *         categories: list<string>,
 *         full_labels?: list<string>,
 *         colors: list<string>,
 *         series: list<array{name: string, type?: string, data: list<int|float>}>
 *     },
 *     userTypeBreakdown: list<array{
 *         nombre_tipo: string,
 *         loans_count: int,
 *         on_time_count: int,
 *         late_count: int,
 *         on_time_rate: float
 *     }>,
 *     table: array{
 *         title: string,
 *         subtitle: string,
 *         columns: list<array{key: string, label: string, align?: string}>,
 *         rows: list<array<string, mixed>>
 *     }
 * } $pageData
 */
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$badgeClassForTone = static function (string $tone): string {
    return match ($tone) {
        'error' => 'badge-error',
        'warning' => 'badge-warning',
        'success' => 'badge-success',
        'primary' => 'badge-primary',
        default => 'badge-neutral',
    };
};

$activeNav = $pageData->activeNav;
$currentLibrarian = $pageData->currentLibrarian;
$activeReport = $pageData->activeReport;
$chart = $pageData->chart;
$table = $pageData->table;

$chartJson = json_encode(
    $chart,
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
  <link rel="stylesheet" href="../styles/reports.css">
  <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
</head>
<body>
  <div class="app-shell">
    <?php require __DIR__ . '/partials/topbar.php'; ?>

    <main class="app-main">
      <div class="app-container page-stack">
        <div class="page-header">
          <div class="page-header-copy">
            <h1 class="page-title">Reportes Operativos y Analítica</h1>
            <p class="page-subtitle">
              Consolidado gerencial para toma de decisiones · Periodo activo:
              <strong class="tabular-nums"><?= $escape($pageData->filters->label) ?></strong>
            </p>
          </div>

          <div class="reports-header-actions">
            <button type="button" class="btn btn-outline" data-print-report>
              <span class="material-symbols-outlined btn-icon" aria-hidden="true">print</span>
              <span>Imprimir / PDF</span>
            </button>
            <a
              href="<?= $escape($pageData->filters->exportCsvUrl) ?>"
              class="btn btn-primary<?= $pageData->dbError !== null ? ' is-disabled' : '' ?>"
            >
              <span class="material-symbols-outlined btn-icon" aria-hidden="true">download</span>
              <span>Exportar CSV</span>
            </a>
          </div>
        </div>

        <?php if ($pageData->dbError !== null): ?>
          <div class="alert alert-error" role="alert">
            <span class="material-symbols-outlined alert-icon" aria-hidden="true">database_off</span>
            <span><?= $escape($pageData->dbError) ?></span>
          </div>
        <?php endif; ?>

        <!-- Selector de reporte (4 módulos operativos) -->
        <nav class="reports-tabs" aria-label="Categorías de reporte">
          <?php foreach ($pageData->reportTabs as $tab): ?>
            <a
              href="<?= $escape($tab['url']) ?>"
              class="card report-tab-card<?= $tab['is_active'] ? ' is-active' : '' ?>"
              aria-current="<?= $tab['is_active'] ? 'page' : 'false' ?>"
            >
              <span class="report-tab-icon">
                <span class="material-symbols-outlined" aria-hidden="true"><?= $escape($tab['icon']) ?></span>
              </span>
              <span class="report-tab-copy">
                <span class="report-tab-title"><?= $escape($tab['label']) ?></span>
                <span class="report-tab-desc"><?= $escape($tab['description']) ?></span>
              </span>
            </a>
          <?php endforeach; ?>
        </nav>

        <!-- Barra de filtros temporales -->
        <section class="card reports-filter-bar" aria-label="Filtros temporales del reporte">
          <div class="reports-preset-group">
            <span class="reports-filter-label">Rango rápido:</span>
            <div class="range-selector" role="group" aria-label="Rango rápido de fechas">
              <?php foreach ($pageData->filters->presetLinks as $presetLink): ?>
                <a
                  href="<?= $escape($presetLink['url']) ?>"
                  class="range-pill<?= $presetLink['is_active'] ? ' is-active' : '' ?>"
                  aria-current="<?= $presetLink['is_active'] ? 'true' : 'false' ?>"
                >
                  <?= $escape($presetLink['label']) ?>
                </a>
              <?php endforeach; ?>
            </div>
          </div>

          <form method="get" action="reports.php" class="reports-date-form">
            <input type="hidden" name="report" value="<?= $escape($activeReport) ?>">
            <input type="hidden" name="preset" value="custom">
            <label class="reports-date-field">
              <span class="reports-date-label">Desde</span>
              <input
                type="date"
                name="from"
                value="<?= $escape($pageData->filters->from) ?>"
                class="field-input reports-date-input tabular-nums"
                required
              >
            </label>
            <label class="reports-date-field">
              <span class="reports-date-label">Hasta</span>
              <input
                type="date"
                name="to"
                value="<?= $escape($pageData->filters->to) ?>"
                class="field-input reports-date-input tabular-nums"
                required
              >
            </label>
            <button type="submit" class="btn btn-secondary">Aplicar</button>
          </form>
        </section>

        <!-- 4 Mini-tarjetas de resumen -->
        <?php if ($pageData->kpis !== []): ?>
          <section class="reports-summary-grid" aria-label="Indicadores del reporte">
            <?php foreach ($pageData->kpis as $kpi): ?>
              <article class="card report-kpi-card">
                <header class="report-kpi-header is-<?= $escape($kpi['tone']) ?>">
                  <h2 class="report-kpi-label"><?= $escape($kpi['label']) ?></h2>
                  <span class="material-symbols-outlined report-kpi-icon" aria-hidden="true"><?= $escape($kpi['icon']) ?></span>
                </header>
                <div class="report-kpi-body">
                  <p class="report-kpi-value tabular-nums"><?= $escape($kpi['value']) ?></p>
                  <p class="report-kpi-meta"><?= $escape($kpi['meta']) ?></p>
                </div>
              </article>
            <?php endforeach; ?>
          </section>
        <?php endif; ?>

        <!-- Gráfica Principal Resumen (Hero Chart) -->
        <section class="card reports-hero-card" aria-label="Gráfica principal del reporte">
          <header class="reports-hero-header">
            <div>
              <h2 class="reports-hero-title"><?= $escape($chart['title']) ?></h2>
              <?php if ($chart['subtitle'] !== ''): ?>
                <p class="reports-hero-subtitle"><?= $escape($chart['subtitle']) ?></p>
              <?php endif; ?>
            </div>
            <?php if ($chart['insight'] !== ''): ?>
              <span class="badge badge-primary tabular-nums">
                <span class="badge-dot" aria-hidden="true"></span>
                <span><?= $escape($chart['insight']) ?></span>
              </span>
            <?php endif; ?>
          </header>

          <div class="reports-hero-body">
            <?php if ($chart['has_data']): ?>
              <div id="chart-report-hero" class="reports-chart-canvas"></div>
            <?php else: ?>
              <div class="reports-chart-empty">
                <span class="material-symbols-outlined" aria-hidden="true">analytics</span>
                <p>No hay registros suficientes en el rango seleccionado para generar la gráfica resumen.</p>
              </div>
            <?php endif; ?>
          </div>
        </section>

        <!-- Comparativa por perfil de usuario (solo reporte de Operación y Usuarios) -->
        <?php if ($activeReport === 'operations' && $pageData->userTypeBreakdown !== []): ?>
          <section class="card reports-profile-card" aria-label="Cumplimiento por perfil de usuario">
            <header class="reports-section-header">
              <div>
                <h2 class="reports-section-title">Cumplimiento y Volumen por Perfil de Usuario</h2>
                <p class="reports-section-subtitle">Comparativa entre Alumnos y Docentes en el periodo</p>
              </div>
            </header>
            <div class="profile-compare-grid">
              <?php foreach ($pageData->userTypeBreakdown as $profile): ?>
                <?php $rateTone = $profile['on_time_rate'] >= 75.0 ? 'is-success' : 'is-warning'; ?>
                <article class="profile-compare-item">
                  <div class="profile-compare-top">
                    <div>
                      <h3 class="profile-compare-name"><?= $escape($profile['nombre_tipo']) ?></h3>
                      <p class="profile-compare-meta tabular-nums">
                        <?= number_format($profile['loans_count']) ?> préstamos ·
                        <?= number_format($profile['on_time_count']) ?> a tiempo ·
                        <?= number_format($profile['late_count']) ?> tardíos
                      </p>
                    </div>
                    <strong class="profile-compare-rate <?= $rateTone ?> tabular-nums">
                      <?= number_format($profile['on_time_rate'], 1) ?>%
                    </strong>
                  </div>
                  <div class="profile-progress-track" aria-hidden="true">
                    <span
                      class="profile-progress-fill <?= $rateTone ?>"
                      style="width: <?= number_format(min(100.0, max(0.0, $profile['on_time_rate'])), 1, '.', '') ?>%;"
                    ></span>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>

        <!-- Tabla detallada del reporte -->
        <section class="card reports-table-card" aria-label="Tabla detallada del reporte">
          <header class="reports-section-header">
            <div>
              <h2 class="reports-section-title"><?= $escape($table['title']) ?></h2>
              <?php if ($table['subtitle'] !== ''): ?>
                <p class="reports-section-subtitle"><?= $escape($table['subtitle']) ?></p>
              <?php endif; ?>
            </div>
          </header>

          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <?php foreach ($table['columns'] as $column): ?>
                    <th
                      scope="col"
                      class="<?= ($column['align'] ?? 'left') === 'right' ? 'col-right' : '' ?>"
                    >
                      <?= $escape($column['label']) ?>
                    </th>
                  <?php endforeach; ?>
                </tr>
              </thead>
              <tbody>
                <?php if ($table['rows'] === []): ?>
                  <tr>
                    <td colspan="<?= max(1, count($table['columns'])) ?>" class="table-empty">
                      No se encontraron registros para el periodo seleccionado.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($table['rows'] as $row): ?>
                    <tr>
                      <?php if ($activeReport === 'circulation'): ?>
                        <td>
                          <div class="report-cell-primary"><?= $escape((string) $row['primary']) ?></div>
                          <div class="report-cell-secondary"><?= $escape((string) $row['secondary']) ?></div>
                        </td>
                        <td><?= $escape((string) $row['category']) ?></td>
                        <td class="col-right tabular-nums"><?= number_format((int) $row['loans']) ?></td>
                        <td class="col-right tabular-nums"><?= number_format((int) $row['active']) ?></td>
                        <td class="col-right tabular-nums"><?= $escape((string) $row['availability']) ?></td>
                        <td class="col-right tabular-nums"><?= $escape((string) $row['rotation']) ?></td>
                        <td>
                          <span class="badge <?= $badgeClassForTone((string) $row['status_tone']) ?>">
                            <span class="badge-dot" aria-hidden="true"></span>
                            <span><?= $escape((string) $row['status_label']) ?></span>
                          </span>
                        </td>
                      <?php elseif ($activeReport === 'delinquency'): ?>
                        <td>
                          <div class="report-cell-primary"><?= $escape((string) $row['primary']) ?></div>
                          <div class="report-cell-secondary tabular-nums"><?= $escape((string) $row['secondary']) ?></div>
                        </td>
                        <td><?= $escape((string) $row['user_type']) ?></td>
                        <td class="col-right tabular-nums"><?= number_format((int) $row['fine_count']) ?></td>
                        <td class="col-right tabular-nums"><?= $escape((string) $row['avg_delay']) ?></td>
                        <td class="col-right tabular-nums"><?= $escape((string) $row['paid']) ?></td>
                        <td class="col-right tabular-nums"><?= $escape((string) $row['waived']) ?></td>
                        <td class="col-right tabular-nums"><strong><?= $escape((string) $row['pending']) ?></strong></td>
                        <td>
                          <span class="badge <?= $badgeClassForTone((string) $row['status_tone']) ?>">
                            <span class="badge-dot" aria-hidden="true"></span>
                            <span><?= $escape((string) $row['status_label']) ?></span>
                          </span>
                        </td>
                      <?php elseif ($activeReport === 'inventory'): ?>
                        <td>
                          <div class="report-cell-primary tabular-nums"><?= $escape((string) $row['primary']) ?></div>
                          <div class="report-cell-secondary"><?= $escape((string) $row['secondary']) ?></div>
                        </td>
                        <td>
                          <div class="report-cell-primary"><?= $escape((string) $row['book_title']) ?></div>
                          <div class="report-cell-secondary"><?= $escape((string) $row['category']) ?></div>
                        </td>
                        <td>
                          <span class="badge <?= $badgeClassForTone((string) $row['conservation_tone']) ?>">
                            <span class="badge-dot" aria-hidden="true"></span>
                            <span><?= $escape((string) $row['conservation_label']) ?></span>
                          </span>
                        </td>
                        <td>
                          <span class="badge <?= $badgeClassForTone((string) $row['availability_tone']) ?>">
                            <span class="badge-dot" aria-hidden="true"></span>
                            <span><?= $escape((string) $row['availability_label']) ?></span>
                          </span>
                        </td>
                        <td class="col-right tabular-nums"><?= $escape((string) $row['last_loan']) ?></td>
                        <td class="col-right tabular-nums"><?= number_format((int) $row['loans_in_period']) ?></td>
                      <?php else: ?>
                        <td>
                          <div class="report-cell-primary"><?= $escape((string) $row['primary']) ?></div>
                          <div class="report-cell-secondary tabular-nums"><?= $escape((string) $row['secondary']) ?></div>
                        </td>
                        <td>
                          <span class="badge <?= $badgeClassForTone((string) $row['status_tone']) ?>">
                            <span class="badge-dot" aria-hidden="true"></span>
                            <span><?= $escape((string) $row['status_label']) ?></span>
                          </span>
                        </td>
                        <td class="col-right tabular-nums"><?= number_format((int) $row['loans_issued']) ?></td>
                        <td class="col-right tabular-nums"><?= number_format((int) $row['on_time_count']) ?></td>
                        <td class="col-right tabular-nums"><?= number_format((int) $row['late_count']) ?></td>
                        <td class="col-right tabular-nums"><?= $escape((string) $row['punctuality']) ?></td>
                        <td class="col-right tabular-nums"><?= number_format((int) $row['fines_managed']) ?></td>
                        <td class="col-right tabular-nums"><strong><?= $escape((string) $row['fines_collected']) ?></strong></td>
                      <?php endif; ?>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <footer class="table-footer">
            <span class="tabular-nums">
              Mostrando <?= number_format(count($table['rows'])) ?> registro<?= count($table['rows']) === 1 ? '' : 's' ?>
            </span>
            <span class="tabular-nums">
              Rango: <?= $escape($pageData->filters->from) ?> a <?= $escape($pageData->filters->to) ?>
            </span>
          </footer>
        </section>
      </div>
    </main>
  </div>

  <script type="application/json" id="report-chart-data"><?= $chartJson !== false ? $chartJson : '{}' ?></script>
  <script src="../js/reports.js"></script>
</body>
</html>
