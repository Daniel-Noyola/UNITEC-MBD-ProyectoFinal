<?php
declare(strict_types=1);

require_once __DIR__ . '/../db/connection.php';
require_once __DIR__ . '/../db/repositories/users_repo.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/flash.php';

requireAuthentication('login.php');

$currentLibrarian = getAuthenticatedLibrarian();
if ($currentLibrarian === null) {
    header('Location: login.php');
    exit;
}

$searchQuery = trim((string) ($_GET['q'] ?? ''));
$rawType = (string) ($_GET['type'] ?? 'all');
$typeFilter = ctype_digit($rawType) && (int) $rawType > 0 ? (int) $rawType : null;

$rawStatus = (string) ($_GET['status'] ?? 'all');
$validStatuses = ['all', 'Activo', 'Suspendido', 'Baja', 'Bloqueado'];
$statusFilter = in_array($rawStatus, $validStatuses, true) ? $rawStatus : 'all';

$rawSelected = (string) ($_GET['selected'] ?? '');
$selectedUserId = ctype_digit($rawSelected) && (int) $rawSelected > 0 ? (int) $rawSelected : null;

$buildUsersUrl = static function (
    string $search,
    ?int $typeId,
    string $status,
    ?int $selectedId = null
): string {
    $params = [];
    if ($search !== '') {
        $params['q'] = $search;
    }
    if ($typeId !== null && $typeId > 0) {
        $params['type'] = $typeId;
    }
    if ($status !== 'all') {
        $params['status'] = $status;
    }
    if ($selectedId !== null && $selectedId > 0) {
        $params['selected'] = $selectedId;
    }

    return $params === [] ? 'users.php' : 'users.php?' . http_build_query($params);
};

/**
 * Valida los campos de usuario contra las restricciones de `usuarios` y `tipos_usuario`.
 */
$validateUserFields = static function (
    int $typeId,
    string $matricula,
    string $fullName,
    string $email,
    ?string $phone,
    ?int $excludeId = null
): ?string {
    if ($typeId <= 0 || findUserTypeById($typeId) === null) {
        return 'Seleccione un tipo de usuario válido.';
    }
    if ($matricula === '') {
        return 'La matrícula o número de empleado es obligatorio.';
    }
    if (mb_strlen($matricula) > 20) {
        return 'La matrícula o número de empleado no puede superar 20 caracteres.';
    }
    if ($fullName === '') {
        return 'El nombre completo es obligatorio.';
    }
    if (mb_strlen($fullName) > 120) {
        return 'El nombre completo no puede superar 120 caracteres.';
    }
    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return 'Ingrese un correo electrónico válido.';
    }
    if (mb_strlen($email) > 100) {
        return 'El correo electrónico no puede superar 100 caracteres.';
    }
    if ($phone !== null && mb_strlen($phone) > 15) {
        return 'El teléfono no puede superar 15 caracteres.';
    }
    if (existsUserByMatricula($matricula, $excludeId)) {
        return 'Ya existe un usuario registrado con esa matrícula o número de empleado.';
    }
    if (existsUserByEmail($email, $excludeId)) {
        return 'Ya existe un usuario registrado con ese correo electrónico.';
    }

    return null;
};

$flash = consumeFlashMessage();
$formError = null;
$openModal = null;

$userTypes = [];
$dbError = null;

try {
    $userTypes = getAllUserTypes();
} catch (Throwable $exception) {
    $dbError = 'No fue posible consultar los perfiles de usuario. Verifique la conexión con MySQL.';
}

$defaultTypeId = $userTypes !== [] ? $userTypes[0]['id'] : 1;

$createForm = [
    'tipo_id' => $defaultTypeId,
    'matricula_num_emp' => '',
    'nombre_completo' => '',
    'correo' => '',
    'telefono' => '',
];

$editForm = [
    'id' => 0,
    'tipo_id' => $defaultTypeId,
    'matricula_num_emp' => '',
    'nombre_completo' => '',
    'correo' => '',
    'telefono' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null;
    $action = (string) ($_POST['action'] ?? '');

    if (!verifyCsrfToken($csrfToken)) {
        setFlashMessage('error', 'La solicitud expiró o no es válida. Intente nuevamente.');
        header('Location: ' . $buildUsersUrl($searchQuery, $typeFilter, $statusFilter, $selectedUserId));
        exit;
    }

    try {
        if ($action === 'create') {
            $typeId = (int) ($_POST['tipo_id'] ?? 0);
            $matricula = trim((string) ($_POST['matricula_num_emp'] ?? ''));
            $fullName = trim((string) ($_POST['nombre_completo'] ?? ''));
            $email = strtolower(trim((string) ($_POST['correo'] ?? '')));
            $rawPhone = trim((string) ($_POST['telefono'] ?? ''));
            $phone = $rawPhone !== '' ? $rawPhone : null;

            $createForm = [
                'tipo_id' => $typeId > 0 ? $typeId : $defaultTypeId,
                'matricula_num_emp' => $matricula,
                'nombre_completo' => $fullName,
                'correo' => $email,
                'telefono' => $rawPhone,
            ];

            $validationError = $validateUserFields($typeId, $matricula, $fullName, $email, $phone);
            if ($validationError !== null) {
                $formError = $validationError;
                $openModal = 'create';
            } else {
                $newUserId = createUser($typeId, $matricula, $fullName, $email, $phone);
                setFlashMessage('success', 'Usuario registrado correctamente con estado Activo.');
                header('Location: ' . $buildUsersUrl($searchQuery, $typeFilter, $statusFilter, $newUserId));
                exit;
            }
        } elseif ($action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $typeId = (int) ($_POST['tipo_id'] ?? 0);
            $matricula = trim((string) ($_POST['matricula_num_emp'] ?? ''));
            $fullName = trim((string) ($_POST['nombre_completo'] ?? ''));
            $email = strtolower(trim((string) ($_POST['correo'] ?? '')));
            $rawPhone = trim((string) ($_POST['telefono'] ?? ''));
            $phone = $rawPhone !== '' ? $rawPhone : null;

            $editForm = [
                'id' => $id,
                'tipo_id' => $typeId > 0 ? $typeId : $defaultTypeId,
                'matricula_num_emp' => $matricula,
                'nombre_completo' => $fullName,
                'correo' => $email,
                'telefono' => $rawPhone,
            ];

            $existing = $id > 0 ? findUserById($id) : null;
            if ($existing === null) {
                setFlashMessage('error', 'El usuario seleccionado no existe.');
                header('Location: ' . $buildUsersUrl($searchQuery, $typeFilter, $statusFilter, $selectedUserId));
                exit;
            }

            $validationError = $validateUserFields($typeId, $matricula, $fullName, $email, $phone, $id);
            if ($validationError !== null) {
                $formError = $validationError;
                $openModal = 'edit';
            } else {
                updateUser($id, $typeId, $matricula, $fullName, $email, $phone);
                setFlashMessage('success', 'Datos del usuario actualizados correctamente.');
                header('Location: ' . $buildUsersUrl($searchQuery, $typeFilter, $statusFilter, $id));
                exit;
            }
        } elseif ($action === 'change_status') {
            $id = (int) ($_POST['id'] ?? 0);
            $targetStatus = (string) ($_POST['estado'] ?? '');

            $existing = $id > 0 ? findUserById($id) : null;
            if ($existing === null || !in_array($targetStatus, ['Activo', 'Suspendido', 'Baja'], true)) {
                setFlashMessage('error', 'No se pudo actualizar el estado de la cuenta del usuario.');
                header('Location: ' . $buildUsersUrl($searchQuery, $typeFilter, $statusFilter, $selectedUserId));
                exit;
            }

            updateUserStatus($id, $targetStatus);
            setFlashMessage(
                'success',
                'Estado de ' . $existing['nombre_completo'] . ' actualizado a ' . $targetStatus . '.'
            );
            header('Location: ' . $buildUsersUrl($searchQuery, $typeFilter, $statusFilter, $id));
            exit;
        }
    } catch (Throwable $exception) {
        $formError = 'Ocurrió un error al guardar los cambios en la base de datos.';
        $openModal = $action === 'update' ? 'edit' : ($action === 'create' ? 'create' : null);
    }
}

$users = [];
$selectedSolvency = null;

if ($dbError === null) {
    try {
        $users = getUsersWithSolvency(
            $searchQuery !== '' ? $searchQuery : null,
            $typeFilter,
            $statusFilter !== 'all' ? $statusFilter : null
        );

        $targetSelectedId = $selectedUserId;
        if ($targetSelectedId === null && $users !== []) {
            $targetSelectedId = $users[0]['id'];
        }

        if ($targetSelectedId !== null) {
            $selectedSolvency = getUserSolvencyDetails($targetSelectedId);
            if ($selectedSolvency === null && $users !== []) {
                $selectedSolvency = getUserSolvencyDetails($users[0]['id']);
            }
        }
    } catch (Throwable $exception) {
        $dbError = 'No fue posible consultar el padrón de usuarios. Verifique la conexión con MySQL.';
    }
}

$typeFilterLinks = [
    [
        'id' => null,
        'label' => 'Todos',
        'url' => $buildUsersUrl($searchQuery, null, $statusFilter),
        'is_active' => $typeFilter === null,
    ],
];
foreach ($userTypes as $typeItem) {
    $typeFilterLinks[] = [
        'id' => $typeItem['id'],
        'label' => $typeItem['nombre_tipo'],
        'url' => $buildUsersUrl($searchQuery, $typeItem['id'], $statusFilter),
        'is_active' => $typeFilter === $typeItem['id'],
    ];
}

$statusFilterLinks = [
    ['key' => 'all', 'label' => 'Todos', 'tone' => 'neutral'],
    ['key' => 'Activo', 'label' => 'Activo', 'tone' => 'success'],
    ['key' => 'Suspendido', 'label' => 'Suspendido', 'tone' => 'warning'],
    ['key' => 'Baja', 'label' => 'Baja', 'tone' => 'neutral'],
    ['key' => 'Bloqueado', 'label' => 'Bloqueado', 'tone' => 'error'],
];
foreach ($statusFilterLinks as &$statusLink) {
    $statusLink['url'] = $buildUsersUrl($searchQuery, $typeFilter, $statusLink['key']);
    $statusLink['is_active'] = $statusFilter === $statusLink['key'];
}
unset($statusLink);

$usersWithUrls = array_map(
    static function (array $user) use ($buildUsersUrl, $searchQuery, $typeFilter, $statusFilter): array {
        $user['select_url'] = $buildUsersUrl($searchQuery, $typeFilter, $statusFilter, $user['id']);
        return $user;
    },
    $users
);

$pageData = (object) [
    'title' => 'Padrón de Usuarios y Solvencia — Sistema de Gestión Bibliotecaria',
    'activeNav' => 'users',
    'currentLibrarian' => $currentLibrarian,
    'csrfToken' => getCsrfToken(),
    'fineRatePerDay' => FINE_RATE_PER_DAY,
    'flash' => $flash,
    'dbError' => $dbError,
    'formError' => $formError,
    'openModal' => $openModal,
    'filters' => (object) [
        'search' => $searchQuery,
        'typeId' => $typeFilter,
        'status' => $statusFilter,
        'typeLinks' => $typeFilterLinks,
        'statusLinks' => $statusFilterLinks,
    ],
    'userTypes' => $userTypes,
    'users' => $usersWithUrls,
    'selectedSolvency' => $selectedSolvency,
    'createForm' => (object) $createForm,
    'editForm' => (object) $editForm,
    'actions' => (object) [
        'selfUrl' => $buildUsersUrl($searchQuery, $typeFilter, $statusFilter, $selectedSolvency['user']['id'] ?? null),
    ],
];

require __DIR__ . '/../views/users.view.php';
