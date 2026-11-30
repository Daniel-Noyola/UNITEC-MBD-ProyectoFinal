<?php
declare(strict_types=1);

require_once __DIR__ . '/../connection.php';

/**
 * Obtiene el catálogo de perfiles de usuario (Alumno, Docente, etc.) con sus límites RN-03.
 *
 * @return list<array{
 *     id: int,
 *     nombre_tipo: string,
 *     limite_libros: int,
 *     dias_prestamo: int
 * }>
 */
function getAllUserTypes(): array
{
    $pdo = getDbConnection();

    $sql = 'SELECT id, nombre_tipo, limite_libros, dias_prestamo
            FROM tipos_usuario
            ORDER BY id ASC';

    $statement = $pdo->query($sql);
    $rows = $statement->fetchAll();

    return array_map(
        static fn (array $row): array => [
            'id' => (int) $row['id'],
            'nombre_tipo' => (string) $row['nombre_tipo'],
            'limite_libros' => (int) $row['limite_libros'],
            'dias_prestamo' => (int) $row['dias_prestamo'],
        ],
        $rows
    );
}

/**
 * Busca un tipo de usuario por su clave primaria.
 *
 * @return ?array{id: int, nombre_tipo: string, limite_libros: int, dias_prestamo: int}
 */
function findUserTypeById(int $typeId): ?array
{
    $pdo = getDbConnection();

    $sql = 'SELECT id, nombre_tipo, limite_libros, dias_prestamo
            FROM tipos_usuario
            WHERE id = :type_id
            LIMIT 1';

    $statement = $pdo->prepare($sql);
    $statement->execute(['type_id' => $typeId]);

    $row = $statement->fetch();
    if (!is_array($row)) {
        return null;
    }

    return [
        'id' => (int) $row['id'],
        'nombre_tipo' => (string) $row['nombre_tipo'],
        'limite_libros' => (int) $row['limite_libros'],
        'dias_prestamo' => (int) $row['dias_prestamo'],
    ];
}

/**
 * Lista el padrón de usuarios junto con sus métricas de préstamos activos, vencidos y multas pendientes.
 *
 * @return list<array{
 *     id: int,
 *     tipo_id: int,
 *     nombre_tipo: string,
 *     limite_libros: int,
 *     dias_prestamo: int,
 *     matricula_num_emp: string,
 *     nombre_completo: string,
 *     correo: string,
 *     telefono: ?string,
 *     estado: string,
 *     active_loans: int,
 *     overdue_loans: int,
 *     pending_fines_count: int,
 *     pending_fines_amount: float,
 *     is_blocked: bool,
 *     solvency_status: string
 * }>
 */
function getUsersWithSolvency(
    ?string $search = null,
    ?int $typeId = null,
    ?string $statusFilter = null
): array {
    $pdo = getDbConnection();

    $conditions = [];
    $params = [];

    $trimmedSearch = trim((string) $search);
    if ($trimmedSearch !== '') {
        $likePattern = '%' . $trimmedSearch . '%';
        $conditions[] = '(u.matricula_num_emp LIKE :search_mat OR u.nombre_completo LIKE :search_name OR u.correo LIKE :search_email OR u.telefono LIKE :search_phone)';
        $params['search_mat'] = $likePattern;
        $params['search_name'] = $likePattern;
        $params['search_email'] = $likePattern;
        $params['search_phone'] = $likePattern;
    }

    if ($typeId !== null && $typeId > 0) {
        $conditions[] = 'u.tipo_id = :type_id';
        $params['type_id'] = $typeId;
    }

    if (in_array($statusFilter, ['Activo', 'Suspendido', 'Baja'], true)) {
        $conditions[] = 'u.estado = :account_status';
        $params['account_status'] = $statusFilter;
    }

    $sql = "SELECT
                u.id,
                u.tipo_id,
                t.nombre_tipo,
                t.limite_libros,
                t.dias_prestamo,
                u.matricula_num_emp,
                u.nombre_completo,
                u.correo,
                u.telefono,
                u.estado,
                COALESCE(p_stats.active_loans, 0) AS active_loans,
                COALESCE(p_stats.overdue_loans, 0) AS overdue_loans,
                COALESCE(m_stats.pending_fines_count, 0) AS pending_fines_count,
                COALESCE(m_stats.pending_fines_amount, 0.00) AS pending_fines_amount
            FROM usuarios u
            INNER JOIN tipos_usuario t ON t.id = u.tipo_id
            LEFT JOIN (
                SELECT
                    usuario_id,
                    COUNT(*) AS active_loans,
                    SUM(CASE WHEN estado_prestamo = 'Vencido' OR fecha_compromiso < CURDATE() THEN 1 ELSE 0 END) AS overdue_loans
                FROM prestamos
                WHERE fecha_devolucion_real IS NULL
                GROUP BY usuario_id
            ) p_stats ON p_stats.usuario_id = u.id
            LEFT JOIN (
                SELECT
                    p.usuario_id,
                    COUNT(*) AS pending_fines_count,
                    SUM(m.monto_total) AS pending_fines_amount
                FROM multas m
                INNER JOIN prestamos p ON p.id = m.prestamo_id
                WHERE m.estado_pago = 'Pendiente'
                GROUP BY p.usuario_id
            ) m_stats ON m_stats.usuario_id = u.id";

    if ($statusFilter === 'Bloqueado') {
        $conditions[] = "(u.estado = 'Activo' AND (COALESCE(p_stats.overdue_loans, 0) > 0 OR COALESCE(m_stats.pending_fines_count, 0) > 0))";
    }

    if ($conditions !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $sql .= " ORDER BY
                CASE u.estado
                    WHEN 'Activo' THEN 1
                    WHEN 'Suspendido' THEN 2
                    ELSE 3
                END,
                u.id DESC";

    $statement = $pdo->prepare($sql);
    $statement->execute($params);

    $rows = $statement->fetchAll();

    return array_map(
        static function (array $row): array {
            $accountStatus = (string) $row['estado'];
            $overdueLoans = (int) $row['overdue_loans'];
            $pendingFinesCount = (int) $row['pending_fines_count'];
            $isBlocked = $overdueLoans > 0 || $pendingFinesCount > 0;

            if ($accountStatus === 'Baja') {
                $solvencyStatus = 'Baja';
            } elseif ($accountStatus === 'Suspendido') {
                $solvencyStatus = 'Suspendido';
            } elseif ($isBlocked) {
                $solvencyStatus = 'Bloqueado';
            } else {
                $solvencyStatus = 'Habilitado';
            }

            return [
                'id' => (int) $row['id'],
                'tipo_id' => (int) $row['tipo_id'],
                'nombre_tipo' => (string) $row['nombre_tipo'],
                'limite_libros' => (int) $row['limite_libros'],
                'dias_prestamo' => (int) $row['dias_prestamo'],
                'matricula_num_emp' => (string) $row['matricula_num_emp'],
                'nombre_completo' => (string) $row['nombre_completo'],
                'correo' => (string) $row['correo'],
                'telefono' => $row['telefono'] !== null ? (string) $row['telefono'] : null,
                'estado' => $accountStatus,
                'active_loans' => (int) $row['active_loans'],
                'overdue_loans' => $overdueLoans,
                'pending_fines_count' => $pendingFinesCount,
                'pending_fines_amount' => (float) $row['pending_fines_amount'],
                'is_blocked' => $isBlocked,
                'solvency_status' => $solvencyStatus,
            ];
        },
        $rows
    );
}

/**
 * Obtiene la ficha detallada de solvencia de un usuario (préstamos activos, multas pendientes e historial).
 *
 * @return ?array{
 *     user: array{
 *         id: int,
 *         tipo_id: int,
 *         nombre_tipo: string,
 *         limite_libros: int,
 *         dias_prestamo: int,
 *         matricula_num_emp: string,
 *         nombre_completo: string,
 *         correo: string,
 *         telefono: ?string,
 *         estado: string
 *     },
 *     total_loans_history: int,
 *     active_loans: list<array{
 *         id: int,
 *         titulo: string,
 *         codigo_inventario: string,
 *         fecha_salida: string,
 *         fecha_compromiso: string,
 *         estado_prestamo: string,
 *         is_overdue: bool,
 *         days_overdue: int
 *     }>,
 *     pending_fines: list<array{
 *         id: int,
 *         prestamo_id: int,
 *         dias_retraso: int,
 *         monto_total: float,
 *         fecha_generacion: string
 *     }>,
 *     pending_fines_total: float,
 *     is_blocked: bool,
 *     solvency_status: string
 * }
 */
function getUserSolvencyDetails(int $userId): ?array
{
    $pdo = getDbConnection();

    $userSql = 'SELECT
                    u.id,
                    u.tipo_id,
                    t.nombre_tipo,
                    t.limite_libros,
                    t.dias_prestamo,
                    u.matricula_num_emp,
                    u.nombre_completo,
                    u.correo,
                    u.telefono,
                    u.estado
                FROM usuarios u
                INNER JOIN tipos_usuario t ON t.id = u.tipo_id
                WHERE u.id = :user_id
                LIMIT 1';

    $userStmt = $pdo->prepare($userSql);
    $userStmt->execute(['user_id' => $userId]);
    $userRow = $userStmt->fetch();

    if (!is_array($userRow)) {
        return null;
    }

    $historyStmt = $pdo->prepare('SELECT COUNT(*) FROM prestamos WHERE usuario_id = :user_id');
    $historyStmt->execute(['user_id' => $userId]);
    $totalHistory = (int) $historyStmt->fetchColumn();

    $loansSql = "SELECT
                    p.id,
                    l.titulo,
                    e.codigo_inventario,
                    p.fecha_salida,
                    p.fecha_compromiso,
                    p.estado_prestamo,
                    DATEDIFF(CURDATE(), p.fecha_compromiso) AS days_overdue
                 FROM prestamos p
                 INNER JOIN ejemplares e ON e.id = p.ejemplar_id
                 INNER JOIN libros l ON l.id = e.libro_id
                 WHERE p.usuario_id = :user_id
                   AND p.fecha_devolucion_real IS NULL
                 ORDER BY p.fecha_compromiso ASC";

    $loansStmt = $pdo->prepare($loansSql);
    $loansStmt->execute(['user_id' => $userId]);
    $loanRows = $loansStmt->fetchAll();

    $activeLoans = [];
    $overdueCount = 0;

    foreach ($loanRows as $loanRow) {
        $daysOverdue = max(0, (int) $loanRow['days_overdue']);
        $isOverdue = $loanRow['estado_prestamo'] === 'Vencido' || $daysOverdue > 0;
        if ($isOverdue) {
            $overdueCount++;
        }

        $activeLoans[] = [
            'id' => (int) $loanRow['id'],
            'titulo' => (string) $loanRow['titulo'],
            'codigo_inventario' => (string) $loanRow['codigo_inventario'],
            'fecha_salida' => (string) $loanRow['fecha_salida'],
            'fecha_compromiso' => (string) $loanRow['fecha_compromiso'],
            'estado_prestamo' => (string) $loanRow['estado_prestamo'],
            'is_overdue' => $isOverdue,
            'days_overdue' => $daysOverdue,
        ];
    }

    $finesSql = "SELECT
                    m.id,
                    m.prestamo_id,
                    m.dias_retraso,
                    m.monto_total,
                    m.fecha_generacion
                 FROM multas m
                 INNER JOIN prestamos p ON p.id = m.prestamo_id
                 WHERE p.usuario_id = :user_id
                   AND m.estado_pago = 'Pendiente'
                 ORDER BY m.fecha_generacion DESC";

    $finesStmt = $pdo->prepare($finesSql);
    $finesStmt->execute(['user_id' => $userId]);
    $fineRows = $finesStmt->fetchAll();

    $pendingFines = [];
    $pendingFinesTotal = 0.0;

    foreach ($fineRows as $fineRow) {
        $amount = (float) $fineRow['monto_total'];
        $pendingFinesTotal += $amount;
        $pendingFines[] = [
            'id' => (int) $fineRow['id'],
            'prestamo_id' => (int) $fineRow['prestamo_id'],
            'dias_retraso' => (int) $fineRow['dias_retraso'],
            'monto_total' => $amount,
            'fecha_generacion' => (string) $fineRow['fecha_generacion'],
        ];
    }

    $accountStatus = (string) $userRow['estado'];
    $isBlocked = $overdueCount > 0 || $pendingFines !== [];

    if ($accountStatus === 'Baja') {
        $solvencyStatus = 'Baja';
    } elseif ($accountStatus === 'Suspendido') {
        $solvencyStatus = 'Suspendido';
    } elseif ($isBlocked) {
        $solvencyStatus = 'Bloqueado';
    } else {
        $solvencyStatus = 'Habilitado';
    }

    return [
        'user' => [
            'id' => (int) $userRow['id'],
            'tipo_id' => (int) $userRow['tipo_id'],
            'nombre_tipo' => (string) $userRow['nombre_tipo'],
            'limite_libros' => (int) $userRow['limite_libros'],
            'dias_prestamo' => (int) $userRow['dias_prestamo'],
            'matricula_num_emp' => (string) $userRow['matricula_num_emp'],
            'nombre_completo' => (string) $userRow['nombre_completo'],
            'correo' => (string) $userRow['correo'],
            'telefono' => $userRow['telefono'] !== null ? (string) $userRow['telefono'] : null,
            'estado' => $accountStatus,
        ],
        'total_loans_history' => $totalHistory,
        'active_loans' => $activeLoans,
        'pending_fines' => $pendingFines,
        'pending_fines_total' => $pendingFinesTotal,
        'is_blocked' => $isBlocked,
        'solvency_status' => $solvencyStatus,
    ];
}

/**
 * Busca un usuario por su clave primaria.
 *
 * @return ?array{
 *     id: int,
 *     tipo_id: int,
 *     matricula_num_emp: string,
 *     nombre_completo: string,
 *     correo: string,
 *     telefono: ?string,
 *     estado: string
 * }
 */
function findUserById(int $id): ?array
{
    $pdo = getDbConnection();

    $sql = 'SELECT id, tipo_id, matricula_num_emp, nombre_completo, correo, telefono, estado
            FROM usuarios
            WHERE id = :id
            LIMIT 1';

    $statement = $pdo->prepare($sql);
    $statement->execute(['id' => $id]);

    $row = $statement->fetch();
    if (!is_array($row)) {
        return null;
    }

    return [
        'id' => (int) $row['id'],
        'tipo_id' => (int) $row['tipo_id'],
        'matricula_num_emp' => (string) $row['matricula_num_emp'],
        'nombre_completo' => (string) $row['nombre_completo'],
        'correo' => (string) $row['correo'],
        'telefono' => $row['telefono'] !== null ? (string) $row['telefono'] : null,
        'estado' => (string) $row['estado'],
    ];
}

function existsUserByMatricula(string $matricula, ?int $excludeId = null): bool
{
    $pdo = getDbConnection();

    $sql = 'SELECT 1 FROM usuarios WHERE matricula_num_emp = :matricula';
    $params = ['matricula' => $matricula];

    if ($excludeId !== null) {
        $sql .= ' AND id <> :exclude_id';
        $params['exclude_id'] = $excludeId;
    }

    $sql .= ' LIMIT 1';

    $statement = $pdo->prepare($sql);
    $statement->execute($params);

    return $statement->fetchColumn() !== false;
}

function existsUserByEmail(string $email, ?int $excludeId = null): bool
{
    $pdo = getDbConnection();

    $sql = 'SELECT 1 FROM usuarios WHERE correo = :email';
    $params = ['email' => $email];

    if ($excludeId !== null) {
        $sql .= ' AND id <> :exclude_id';
        $params['exclude_id'] = $excludeId;
    }

    $sql .= ' LIMIT 1';

    $statement = $pdo->prepare($sql);
    $statement->execute($params);

    return $statement->fetchColumn() !== false;
}

/**
 * Registra un nuevo usuario universitario con estado inicial 'Activo'.
 */
function createUser(
    int $typeId,
    string $matricula,
    string $fullName,
    string $email,
    ?string $phone
): int {
    $pdo = getDbConnection();

    $sql = 'INSERT INTO usuarios (tipo_id, matricula_num_emp, nombre_completo, correo, telefono)
            VALUES (:type_id, :matricula, :full_name, :email, :phone)';

    $statement = $pdo->prepare($sql);
    $statement->execute([
        'type_id' => $typeId,
        'matricula' => $matricula,
        'full_name' => $fullName,
        'email' => $email,
        'phone' => $phone,
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Actualiza los datos generales de un usuario universitario.
 */
function updateUser(
    int $id,
    int $typeId,
    string $matricula,
    string $fullName,
    string $email,
    ?string $phone
): bool {
    $pdo = getDbConnection();

    $sql = 'UPDATE usuarios
            SET tipo_id = :type_id,
                matricula_num_emp = :matricula,
                nombre_completo = :full_name,
                correo = :email,
                telefono = :phone
            WHERE id = :id';

    $statement = $pdo->prepare($sql);

    return $statement->execute([
        'type_id' => $typeId,
        'matricula' => $matricula,
        'full_name' => $fullName,
        'email' => $email,
        'phone' => $phone,
        'id' => $id,
    ]);
}

/**
 * Cambia el estado de cuenta ('Activo', 'Suspendido' o 'Baja') de un usuario.
 */
function updateUserStatus(int $id, string $status): bool
{
    if (!in_array($status, ['Activo', 'Suspendido', 'Baja'], true)) {
        throw new InvalidArgumentException('Estado de usuario no válido.');
    }

    $pdo = getDbConnection();

    $sql = 'UPDATE usuarios
            SET estado = :status
            WHERE id = :id';

    $statement = $pdo->prepare($sql);

    return $statement->execute([
        'status' => $status,
        'id' => $id,
    ]);
}
