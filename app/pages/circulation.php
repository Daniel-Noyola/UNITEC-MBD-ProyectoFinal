<?php
declare(strict_types=1);

require_once __DIR__ . '/../db/connection.php';
require_once __DIR__ . '/../db/repositories/circulation_repo.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/flash.php';

requireAuthentication('login.php');

$currentLibrarian = getAuthenticatedLibrarian();
if ($currentLibrarian === null) {
    header('Location: login.php');
    exit;
}

$rawTab = (string) ($_GET['tab'] ?? 'loan');
$activeTab = in_array($rawTab, ['loan', 'return'], true) ? $rawTab : 'loan';
$returnQuery = trim((string) ($_GET['return_q'] ?? ''));

$buildCirculationUrl = static function (string $tab, ?string $returnQ = null): string {
    $params = [];
    if ($tab !== 'loan') {
        $params['tab'] = $tab;
    }
    if ($tab === 'return' && $returnQ !== null && trim($returnQ) !== '') {
        $params['return_q'] = trim($returnQ);
    }

    return $params === [] ? 'circulation.php' : 'circulation.php?' . http_build_query($params);
};

if (!isset($_SESSION['circulation_loan_copies']) || !is_array($_SESSION['circulation_loan_copies'])) {
    $_SESSION['circulation_loan_copies'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $keepLoanState = !empty($_SESSION['circulation_keep_loan_state']);
    unset($_SESSION['circulation_keep_loan_state']);

    $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    $fromCirculation = $referer !== '' && str_contains($referer, 'circulation.php');

    // Al entrar al mostrador desde otro módulo o de forma directa, inicia limpio sin usuario precargado.
    if (!$keepLoanState && !$fromCirculation) {
        unset($_SESSION['circulation_loan_user_id']);
        $_SESSION['circulation_loan_copies'] = [];
    }
}

$flash = consumeFlashMessage();
$dbError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null;
    $action = (string) ($_POST['action'] ?? '');

    if (!verifyCsrfToken($csrfToken)) {
        setFlashMessage('error', 'La solicitud expiró o no es válida. Intente nuevamente.');
        header('Location: ' . $buildCirculationUrl($activeTab, $returnQuery));
        exit;
    }

    try {
        if ($action === 'lookup_user') {
            $userQuery = trim((string) ($_POST['user_query'] ?? ''));
            if ($userQuery === '') {
                unset($_SESSION['circulation_loan_user_id']);
                $_SESSION['circulation_loan_copies'] = [];
                setFlashMessage('error', 'Ingrese una matrícula, número de empleado o nombre para verificar.');
            } else {
                $foundUser = findUserForCirculation($userQuery);
                if ($foundUser === null) {
                    unset($_SESSION['circulation_loan_user_id']);
                    $_SESSION['circulation_loan_copies'] = [];
                    setFlashMessage('error', 'No se encontró ningún usuario que coincida con "' . $userQuery . '".');
                } else {
                    $previousUserId = isset($_SESSION['circulation_loan_user_id']) ? (int) $_SESSION['circulation_loan_user_id'] : 0;
                    $_SESSION['circulation_loan_user_id'] = $foundUser['id'];
                    if ($previousUserId !== $foundUser['id']) {
                        $_SESSION['circulation_loan_copies'] = [];
                    }
                    if (!$foundUser['is_eligible']) {
                        setFlashMessage('error', $foundUser['block_reason'] ?? 'El usuario no está habilitado para préstamos.');
                    }
                }
            }
            $_SESSION['circulation_keep_loan_state'] = true;
            header('Location: ' . $buildCirculationUrl('loan'));
            exit;
        }

        if ($action === 'add_copy') {
            $sessionUserId = isset($_SESSION['circulation_loan_user_id']) ? (int) $_SESSION['circulation_loan_user_id'] : 0;
            $selectedUser = $sessionUserId > 0 ? findUserForCirculationById($sessionUserId) : null;
            $inventoryCode = trim((string) ($_POST['inventory_code'] ?? ''));
            $currentCopies = array_values(array_map('intval', $_SESSION['circulation_loan_copies']));

            if ($selectedUser === null) {
                setFlashMessage('error', 'Primero identifique y verifique a un usuario antes de escanear ejemplares.');
            } elseif (!$selectedUser['is_eligible']) {
                setFlashMessage('error', $selectedUser['block_reason'] ?? 'El usuario no está habilitado para solicitar préstamos.');
            } elseif (count($currentCopies) >= $selectedUser['remaining_quota']) {
                setFlashMessage(
                    'error',
                    sprintf(
                        'Límite alcanzado: el usuario solo puede llevar %d ejemplar(es) adicional(es) (RN-03).',
                        $selectedUser['remaining_quota']
                    )
                );
            } elseif ($inventoryCode === '') {
                setFlashMessage('error', 'Ingrese o escanee el código de inventario del ejemplar.');
            } else {
                $copy = findCopyByInventoryCode($inventoryCode);
                if ($copy === null) {
                    setFlashMessage('error', 'No existe ningún ejemplar con el código "' . $inventoryCode . '".');
                } elseif ($copy['estado_disponibilidad'] !== 'Disponible') {
                    setFlashMessage(
                        'error',
                        sprintf(
                            'El ejemplar %s (%s) no está disponible; su estado actual es %s (RN-02).',
                            $copy['codigo_inventario'],
                            $copy['titulo'],
                            $copy['estado_disponibilidad']
                        )
                    );
                } elseif (in_array($copy['id'], $currentCopies, true)) {
                    setFlashMessage('error', 'El ejemplar ' . $copy['codigo_inventario'] . ' ya fue agregado al resumen.');
                } else {
                    $currentCopies[] = $copy['id'];
                    $_SESSION['circulation_loan_copies'] = $currentCopies;
                    setFlashMessage('success', 'Ejemplar ' . $copy['codigo_inventario'] . ' agregado al préstamo.');
                }
            }

            $_SESSION['circulation_keep_loan_state'] = true;
            header('Location: ' . $buildCirculationUrl('loan'));
            exit;
        }

        if ($action === 'remove_copy') {
            $removeId = (int) ($_POST['copy_id'] ?? 0);
            $_SESSION['circulation_loan_copies'] = array_values(
                array_filter(
                    array_map('intval', $_SESSION['circulation_loan_copies']),
                    static fn (int $id): bool => $id > 0 && $id !== $removeId
                )
            );
            $_SESSION['circulation_keep_loan_state'] = true;
            header('Location: ' . $buildCirculationUrl('loan'));
            exit;
        }

        if ($action === 'clear_loan') {
            unset($_SESSION['circulation_loan_user_id']);
            $_SESSION['circulation_loan_copies'] = [];
            header('Location: ' . $buildCirculationUrl('loan'));
            exit;
        }

        if ($action === 'confirm_loan') {
            $sessionUserId = isset($_SESSION['circulation_loan_user_id']) ? (int) $_SESSION['circulation_loan_user_id'] : 0;
            $copyIds = array_values(array_map('intval', $_SESSION['circulation_loan_copies']));

            if ($sessionUserId <= 0) {
                setFlashMessage('error', 'Seleccione un usuario habilitado antes de confirmar el préstamo.');
                header('Location: ' . $buildCirculationUrl('loan'));
                exit;
            }

            $result = confirmLoansTransaction($sessionUserId, $copyIds, $currentLibrarian['id']);
            if (!$result['ok']) {
                setFlashMessage('error', $result['error'] ?? 'No fue posible confirmar el préstamo.');
                $_SESSION['circulation_keep_loan_state'] = true;
                header('Location: ' . $buildCirculationUrl('loan'));
                exit;
            }

            unset($_SESSION['circulation_loan_user_id']);
            $_SESSION['circulation_loan_copies'] = [];

            $folios = array_map(static fn (int $id): string => '#' . $id, $result['loan_ids']);
            $dueTimestamp = $result['due_date'] !== null ? strtotime($result['due_date']) : false;
            $dueFormatted = $dueTimestamp !== false ? date('d/m/Y', $dueTimestamp) : (string) $result['due_date'];

            setFlashMessage(
                'success',
                sprintf(
                    'Préstamo registrado (%s). Fecha límite de devolución: %s.',
                    implode(', ', $folios),
                    $dueFormatted
                )
            );
            header('Location: ' . $buildCirculationUrl('loan'));
            exit;
        }

        if ($action === 'confirm_return') {
            $loanId = (int) ($_POST['loan_id'] ?? 0);
            $condition = (string) ($_POST['condition'] ?? 'normal');

            if ($loanId <= 0) {
                setFlashMessage('error', 'Seleccione un préstamo activo para registrar la devolución.');
                header('Location: ' . $buildCirculationUrl('return', $returnQuery));
                exit;
            }

            $result = confirmReturnTransaction($loanId, $condition, $currentLibrarian['id']);
            if (!$result['ok']) {
                setFlashMessage('error', $result['error'] ?? 'No se pudo procesar la devolución.');
                header('Location: ' . $buildCirculationUrl('return', $returnQuery));
                exit;
            }

            $copyStatusText = $condition === 'damaged' ? 'En Mantenimiento' : 'Disponible';
            if ($result['days_overdue'] > 0) {
                setFlashMessage(
                    'success',
                    sprintf(
                        'Devolución registrada (ejemplar en %s). Se generó la multa #%d por %d día(s) de retraso ($%s MXN).',
                        $copyStatusText,
                        (int) $result['fine_id'],
                        $result['days_overdue'],
                        number_format($result['fine_amount'], 2)
                    )
                );
            } else {
                setFlashMessage(
                    'success',
                    sprintf(
                        'Devolución registrada en tiempo (sin multa, $0.00 MXN). Ejemplar marcado como %s.',
                        $copyStatusText
                    )
                );
            }

            header('Location: ' . $buildCirculationUrl('return'));
            exit;
        }
    } catch (Throwable $exception) {
        setFlashMessage('error', 'Ocurrió un error al procesar la operación de mostrador.');
        header('Location: ' . $buildCirculationUrl($activeTab, $returnQuery));
        exit;
    }
}

$selectedLoanUser = null;
$cartCopies = [];
$selectedReturnLoan = null;
$activeQueue = [];
$returnNotFound = false;

try {
    $sessionUserId = isset($_SESSION['circulation_loan_user_id']) ? (int) $_SESSION['circulation_loan_user_id'] : 0;
    if ($sessionUserId > 0) {
        $selectedLoanUser = findUserForCirculationById($sessionUserId);
        if ($selectedLoanUser === null) {
            unset($_SESSION['circulation_loan_user_id']);
            $_SESSION['circulation_loan_copies'] = [];
        }
    }

    $sessionCopyIds = array_values(array_map('intval', $_SESSION['circulation_loan_copies']));
    if ($sessionCopyIds !== []) {
        $cartCopies = getCopiesByIds($sessionCopyIds);
        $validCopyIds = array_map(static fn (array $copy): int => $copy['id'], $cartCopies);
        $_SESSION['circulation_loan_copies'] = $validCopyIds;
    }

    $activeQueue = getActiveLoansQueue(12);
    if ($returnQuery !== '') {
        $selectedReturnLoan = findActiveLoanForReturn($returnQuery);
        $returnNotFound = $selectedReturnLoan === null;
    } elseif ($activeQueue !== []) {
        $selectedReturnLoan = $activeQueue[0];
    }
} catch (Throwable $exception) {
    $dbError = 'No fue posible consultar los datos de circulación. Verifique la conexión con MySQL.';
}

$loanDate = date('d/m/Y');
$dueDate = $selectedLoanUser !== null
    ? date('d/m/Y', strtotime('+' . $selectedLoanUser['dias_prestamo'] . ' days'))
    : null;

$canConfirmLoan = $selectedLoanUser !== null
    && $selectedLoanUser['is_eligible']
    && $cartCopies !== []
    && count($cartCopies) <= $selectedLoanUser['remaining_quota'];

$pageData = (object) [
    'title' => 'Circulación — Préstamos y Devoluciones — Sistema de Gestión Bibliotecaria',
    'activeNav' => 'circulation',
    'currentLibrarian' => $currentLibrarian,
    'csrfToken' => getCsrfToken(),
    'fineRatePerDay' => FINE_RATE_PER_DAY,
    'activeTab' => $activeTab,
    'flash' => $flash,
    'dbError' => $dbError,
    'loan' => (object) [
        'userQuery' => $selectedLoanUser !== null ? $selectedLoanUser['matricula_num_emp'] : '',
        'selectedUser' => $selectedLoanUser,
        'cartCopies' => $cartCopies,
        'loanDate' => $loanDate,
        'dueDate' => $dueDate,
        'canConfirm' => $canConfirmLoan,
    ],
    'returns' => (object) [
        'searchQuery' => $returnQuery,
        'selectedLoan' => $selectedReturnLoan,
        'activeQueue' => array_map(
            static function (array $item) use ($buildCirculationUrl): array {
                $item['select_url'] = $buildCirculationUrl('return', $item['codigo_inventario']);
                return $item;
            },
            $activeQueue
        ),
        'notFound' => $returnNotFound,
    ],
    'actions' => (object) [
        'loanTabUrl' => $buildCirculationUrl('loan'),
        'returnTabUrl' => $buildCirculationUrl('return'),
        'selfUrl' => $buildCirculationUrl($activeTab, $returnQuery),
    ],
];

require __DIR__ . '/../views/circulation.view.php';
