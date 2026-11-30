<?php
declare(strict_types=1);

require_once __DIR__ . '/../db/connection.php';
require_once __DIR__ . '/../db/repositories/reports_repo.php';
require_once __DIR__ . '/../helpers/auth.php';

requireAuthentication('login.php');

$currentLibrarian = getAuthenticatedLibrarian();
if ($currentLibrarian === null) {
    header('Location: login.php');
    exit;
}

$allowedReports = ['circulation', 'delinquency', 'inventory', 'operations'];
$rawReport = (string) ($_GET['report'] ?? 'circulation');
$activeReport = in_array($rawReport, $allowedReports, true) ? $rawReport : 'circulation';

$rawPreset = (string) ($_GET['preset'] ?? '6m');
$rawFrom = isset($_GET['from']) ? (string) $_GET['from'] : null;
$rawTo = isset($_GET['to']) ? (string) $_GET['to'] : null;

$dateRange = resolveReportDateRange($rawPreset, $rawFrom, $rawTo);

$buildReportUrl = static function (
    string $report,
    string $preset,
    ?string $from = null,
    ?string $to = null,
    bool $exportCsv = false
): string {
    $params = ['report' => $report];

    if ($preset === 'custom' && $from !== null && $to !== null) {
        $params['preset'] = 'custom';
        $params['from'] = $from;
        $params['to'] = $to;
    } elseif ($preset !== '6m') {
        $params['preset'] = $preset;
    }

    if ($exportCsv) {
        $params['export'] = 'csv';
    }

    return 'reports.php?' . http_build_query($params);
};

$reportTabsConfig = [
    [
        'key' => 'circulation',
        'label' => 'Circulación y Demanda',
        'description' => 'Rotación de títulos y saturación',
        'icon' => 'menu_book',
    ],
    [
        'key' => 'delinquency',
        'label' => 'Morosidad y Multas',
        'description' => 'Recuperación financiera y adeudos',
        'icon' => 'payments',
    ],
    [
        'key' => 'inventory',
        'label' => 'Salud del Acervo',
        'description' => 'Conservación física y copias sin uso',
        'icon' => 'inventory_2',
    ],
    [
        'key' => 'operations',
        'label' => 'Operación y Usuarios',
        'description' => 'Cumplimiento y carga en mostrador',
        'icon' => 'badge',
    ],
];

$reportTabs = array_map(
    static fn (array $tab): array => [
        'key' => $tab['key'],
        'label' => $tab['label'],
        'description' => $tab['description'],
        'icon' => $tab['icon'],
        'url' => $buildReportUrl(
            $tab['key'],
            $dateRange['preset'],
            $dateRange['preset'] === 'custom' ? $dateRange['from'] : null,
            $dateRange['preset'] === 'custom' ? $dateRange['to'] : null
        ),
        'is_active' => $activeReport === $tab['key'],
    ],
    $reportTabsConfig
);

$presetOptions = [
    ['key' => '30d', 'label' => '30 días'],
    ['key' => '90d', 'label' => '90 días'],
    ['key' => '6m', 'label' => '6 meses'],
    ['key' => 'year', 'label' => 'Este año'],
];

$presetLinks = array_map(
    static fn (array $option): array => [
        'key' => $option['key'],
        'label' => $option['label'],
        'url' => $buildReportUrl($activeReport, $option['key']),
        'is_active' => $dateRange['preset'] === $option['key'],
    ],
    $presetOptions
);

$dbError = null;
$reportData = [
    'kpis' => [],
    'chart' => [
        'type' => 'grouped_bar_horizontal',
        'title' => 'Resumen Analítico',
        'subtitle' => '',
        'insight' => '',
        'has_data' => false,
        'categories' => [],
        'full_labels' => [],
        'colors' => ['#1e3a8a'],
        'series' => [],
    ],
    'userTypeBreakdown' => [],
    'table' => [
        'title' => 'Detalle de registros',
        'subtitle' => '',
        'columns' => [],
        'rows' => [],
    ],
    'csv' => [
        'filename' => 'reporte_sgb.csv',
        'headers' => [],
        'rows' => [],
    ],
];

try {
    $reportData = match ($activeReport) {
        'delinquency' => getDelinquencyFinancialReport($dateRange['from'], $dateRange['to']),
        'inventory' => getInventoryHealthReport($dateRange['from'], $dateRange['to']),
        'operations' => getOperationsActivityReport($dateRange['from'], $dateRange['to']),
        default => getCirculationDemandReport($dateRange['from'], $dateRange['to']),
    };
} catch (Throwable $exception) {
    $dbError = 'No fue posible generar el reporte solicitado. Verifique la conexión con MySQL.';
}

// Exportación directa a CSV compatible con Excel (UTF-8 BOM y protección contra inyección de fórmulas).
if (($_GET['export'] ?? '') === 'csv' && $dbError === null) {
    $sanitizeCsvCell = static function (string|int|float $value): string {
        $str = (string) $value;
        if ($str !== '' && !is_numeric($str) && preg_match('/^[=+\-@\t\r]/', $str) === 1) {
            return "'" . $str;
        }
        return $str;
    };

    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string) ($reportData['csv']['filename'] ?? 'reporte_sgb.csv'));
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'wb');
    if ($output !== false) {
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv(
            $output,
            array_map($sanitizeCsvCell, $reportData['csv']['headers'] ?? [])
        );
        foreach ($reportData['csv']['rows'] ?? [] as $csvRow) {
            fputcsv($output, array_map($sanitizeCsvCell, $csvRow));
        }
        fclose($output);
    }
    exit;
}

$exportCsvUrl = $buildReportUrl(
    $activeReport,
    $dateRange['preset'],
    $dateRange['preset'] === 'custom' ? $dateRange['from'] : null,
    $dateRange['preset'] === 'custom' ? $dateRange['to'] : null,
    true
);

$pageData = (object) [
    'title' => 'Reportes Operativos — Sistema de Gestión Bibliotecaria',
    'activeNav' => 'reports',
    'currentLibrarian' => $currentLibrarian,
    'fineRatePerDay' => FINE_RATE_PER_DAY,
    'dbError' => $dbError,
    'activeReport' => $activeReport,
    'reportTabs' => $reportTabs,
    'filters' => (object) [
        'preset' => $dateRange['preset'],
        'from' => $dateRange['from'],
        'to' => $dateRange['to'],
        'label' => $dateRange['label'],
        'presetLinks' => $presetLinks,
        'exportCsvUrl' => $exportCsvUrl,
    ],
    'kpis' => $reportData['kpis'],
    'chart' => $reportData['chart'],
    'userTypeBreakdown' => $reportData['userTypeBreakdown'] ?? [],
    'table' => $reportData['table'],
];

require __DIR__ . '/../views/reports.view.php';
