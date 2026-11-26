<?php
declare(strict_types=1);

require_once __DIR__ . '/../db/connection.php';
require_once __DIR__ . '/../db/repositories/fines_repo.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/flash.php';

requireAuthentication('login.php');

$currentLibrarian = getAuthenticatedLibrarian();
if ($currentLibrarian === null) {
    header('Location: login.php');
    exit;
}

$searchQuery = trim((string) ($_GET['q'] ?? ''));
$rawStatus = (string) ($_GET['status'] ?? 'all');
$allowedStatuses = ['all', 'Pendiente', 'Pagada', 'Condonada'];
$activeStatus = in_array($rawStatus, $allowedStatuses, true) ? $rawStatus : 'all';

$buildFinesUrl = static function (?string $search = null, ?string $status = 'all'): string {
    $params = [];
    $cleanSearch = trim((string) $search);
    if ($cleanSearch !== '') {
        $params['q'] = $cleanSearch;
    }
    if ($status !== null && $status !== '' && $status !== 'all') {
        $params['status'] = $status;
    }

    return $params === [] ? 'fines.php' : 'fines.php?' . http_build_query($params);
};

$flash = consumeFlashMessage();
$dbError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null;
    $action = (string) ($_POST['action'] ?? '');

    if (!verifyCsrfToken($csrfToken)) {
        setFlashMessage('error', 'La solicitud expiró o no es válida. Intente nuevamente.');
        header('Location: ' . $buildFinesUrl($searchQuery, $activeStatus));
        exit;
    }

    if (in_array($action, ['pay_fine', 'waive_fine'], true)) {
        $fineId = (int) ($_POST['fine_id'] ?? 0);
        $targetStatus = $action === 'pay_fine' ? 'Pagada' : 'Condonada';

        if ($fineId <= 0) {
            setFlashMessage('error', 'Seleccione una multa válida para procesar.');
        } else {
            $result = settleFineTransaction($fineId, $currentLibrarian['id'], $targetStatus);

            if (!$result['ok']) {
                setFlashMessage('error', $result['error'] ?? 'No fue posible actualizar el estado de la sanción.');
            } else {
                $prefix = $targetStatus === 'Pagada'
                    ? sprintf(
                        'Cobro registrado para el folio %s ($%s MXN). ',
                        (string) $result['folio'],
                        number_format($result['amount'], 2)
                    )
                    : sprintf(
                        'Multa %s ($%s MXN) condonada. ',
                        (string) $result['folio'],
                        number_format($result['amount'], 2)
                    );

                $userName = (string) ($result['user_name'] ?? 'El usuario');
                if ($result['user_unlocked']) {
                    $solvencyMessage = $userName . ' quedó automáticamente Habilitado para nuevos préstamos.';
                } elseif ($result['user_account_status'] !== 'Activo') {
                    $solvencyMessage = sprintf(
                        '%s mantiene estado de cuenta %s.',
                        $userName,
                        (string) $result['user_account_status']
                    );
                } else {
                    $reasons = [];
                    if ($result['remaining_pending_fines'] > 0) {
                        $reasons[] = $result['remaining_pending_fines'] . ' multa(s) pendiente(s)';
                    }
                    if ($result['remaining_overdue_loans'] > 0) {
                        $reasons[] = $result['remaining_overdue_loans'] . ' préstamo(s) vencido(s)';
                    }
                    $solvencyMessage = sprintf(
                        '%s permanece Bloqueado por %s (RN-04).',
                        $userName,
                        implode(' y ', $reasons)
                    );
                }

                setFlashMessage('success', $prefix . $solvencyMessage);
            }
        }
    } else {
        setFlashMessage('error', 'Operación no reconocida.');
    }

    header('Location: ' . $buildFinesUrl($searchQuery, $activeStatus));
    exit;
}

$summary = [
    'pending_total' => 0.0,
    'pending_count' => 0,
    'collected_month_total' => 0.0,
    'collected_month_count' => 0,
    'waived_count' => 0,
];
$monthlyTrend = [
    'categories' => [],
    'collected' => [],
    'generated' => [],
    'has_data' => false,
];
$fines = [];

try {
    $summary = getFinesSummaryMetrics();
    $monthlyTrend = getMonthlyFinesTrend(6);
    $fines = getFinesList(
        $searchQuery !== '' ? $searchQuery : null,
        $activeStatus !== 'all' ? $activeStatus : null
    );
} catch (Throwable $exception) {
    $dbError = 'No fue posible consultar las sanciones y multas. Verifique la conexión con MySQL.';
}

$statusFilterMeta = [
    ['key' => 'all', 'label' => 'Todas', 'tone' => 'neutral'],
    ['key' => 'Pendiente', 'label' => 'Pendiente', 'tone' => 'error'],
    ['key' => 'Pagada', 'label' => 'Pagada', 'tone' => 'success'],
    ['key' => 'Condonada', 'label' => 'Condonada', 'tone' => 'neutral'],
];

$statusLinks = array_map(
    static fn (array $item): array => [
        'key' => $item['key'],
        'label' => $item['label'],
        'tone' => $item['tone'],
        'url' => $buildFinesUrl($searchQuery, $item['key']),
        'is_active' => $activeStatus === $item['key'],
    ],
    $statusFilterMeta
);

$pageData = (object) [
    'title' => 'Sanciones y Multas — Sistema de Gestión Bibliotecaria',
    'activeNav' => 'fines',
    'currentLibrarian' => $currentLibrarian,
    'csrfToken' => getCsrfToken(),
    'fineRatePerDay' => FINE_RATE_PER_DAY,
    'flash' => $flash,
    'dbError' => $dbError,
    'filters' => (object) [
        'search' => $searchQuery,
        'status' => $activeStatus,
        'statusLinks' => $statusLinks,
    ],
    'summary' => $summary,
    'monthlyTrend' => $monthlyTrend,
    'fines' => $fines,
    'actions' => (object) [
        'selfUrl' => $buildFinesUrl($searchQuery, $activeStatus),
        'clearFiltersUrl' => 'fines.php',
    ],
];

require __DIR__ . '/../views/fines.view.php';
