<?php
declare(strict_types=1);

require_once __DIR__ . '/../db/connection.php';
require_once __DIR__ . '/../db/repositories/dashboard_repo.php';
require_once __DIR__ . '/../helpers/auth.php';

if (isset($_GET['logout']) && $_GET['logout'] === '1') {
    logoutLibrarian();
    header('Location: login.php');
    exit;
}

requireAuthentication('login.php');

$currentLibrarian = getAuthenticatedLibrarian();
if ($currentLibrarian === null) {
    header('Location: login.php');
    exit;
}

$rawRange = (string) ($_GET['range'] ?? 'hoy');
$activeRange = in_array($rawRange, ['hoy', 'semana', 'mes'], true) ? $rawRange : 'hoy';

$buildDashboardUrl = static function (string $range): string {
    return $range === 'hoy' ? 'dashboard.php' : 'dashboard.php?' . http_build_query(['range' => $range]);
};

$dbError = null;
$kpis = [
    'active_loans' => 0,
    'new_loans_in_period' => 0,
    'returns_in_period' => 0,
    'available_copies' => 0,
    'total_copies' => 0,
    'available_percent' => 0.0,
    'overdue_users' => 0,
    'overdue_loans' => 0,
    'due_today_loans' => 0,
    'due_next_3_days' => 0,
    'collected_fines' => 0.0,
    'pending_fines' => 0.0,
    'pending_fines_count' => 0,
    'period_label' => 'hoy',
];
$priorityLoans = [];
$collectionStatus = [
    'labels' => ['Disponibles', 'En préstamo', 'Mantenimiento'],
    'series' => [0, 0, 0],
    'colors' => ['#15803d', '#1e3a8a', '#b45309'],
    'total' => 0,
    'available_count' => 0,
    'available_percent' => 0.0,
    'damaged_count' => 0,
    'conservation' => [
        ['label' => 'Excelente', 'count' => 0, 'percent' => 0.0, 'tone' => 'success'],
        ['label' => 'Bueno', 'count' => 0, 'percent' => 0.0, 'tone' => 'primary'],
        ['label' => 'Regular', 'count' => 0, 'percent' => 0.0, 'tone' => 'warning'],
        ['label' => 'Dañado', 'count' => 0, 'percent' => 0.0, 'tone' => 'error'],
    ],
];
$circulationFlow = [
    'subtitle' => 'Actividad reciente en mostrador (corte a Hoy)',
    'categories' => [],
    'loans' => [],
    'returns' => [],
    'overdue' => [],
    'totals' => [
        'loans' => 0,
        'returns' => 0,
        'overdue' => 0,
    ],
];
$categoryDemand = [
    'categories' => [],
    'full_names' => [],
    'loan_counts' => [],
    'active_counts' => [],
    'has_data' => false,
];

try {
    $collectionStatus = getCollectionStatusDistribution();
    $kpis = getDashboardKpis($activeRange, $collectionStatus);
    $priorityLoans = getPriorityLoans(6);
    $circulationFlow = getCirculationFlowByRange($activeRange);
    $categoryDemand = getCategoryDemand(6);
} catch (Throwable $exception) {
    $dbError = 'No fue posible consultar los indicadores del dashboard. Verifique la conexión con MySQL.';
}

$rangeOptions = [
    ['key' => 'hoy', 'label' => 'Hoy'],
    ['key' => 'semana', 'label' => 'Últimos 7 días'],
    ['key' => 'mes', 'label' => 'Este mes'],
];

$rangeLinks = array_map(
    static fn (array $option): array => [
        'key' => $option['key'],
        'label' => $option['label'],
        'url' => $buildDashboardUrl($option['key']),
        'is_active' => $activeRange === $option['key'],
    ],
    $rangeOptions
);

$pageData = (object) [
    'title' => 'Dashboard y Monitoreo Operativo — Sistema de Gestión Bibliotecaria',
    'activeNav' => 'dashboard',
    'currentLibrarian' => $currentLibrarian,
    'fineRatePerDay' => FINE_RATE_PER_DAY,
    'dbError' => $dbError,
    'activeRange' => $activeRange,
    'rangeLinks' => $rangeLinks,
    'kpis' => $kpis,
    'priorityLoans' => $priorityLoans,
    'charts' => (object) [
        'collectionStatus' => $collectionStatus,
        'circulationFlow' => $circulationFlow,
        'categoryDemand' => $categoryDemand,
    ],
];

require __DIR__ . '/../views/dashboard.view.php';
