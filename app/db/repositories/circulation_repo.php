<?php
declare(strict_types=1);

require_once __DIR__ . '/../connection.php';

/**
 * Busca un usuario para mostrador por matrícula/No. empleado (coincidencia exacta o parcial)
 * y devuelve su estado de solvencia y cuota vigente (RN-03, RN-04).
 *
 * @return ?array{
 *     id: int,
 *     tipo_id: int,
 *     nombre_tipo: string,
 *     limite_libros: int,
 *     dias_prestamo: int,
 *     matricula_num_emp: string,
 *     nombre_completo: string,
 *     correo: string,
 *     estado: string,
 *     active_loans: int,
 *     overdue_loans: int,
 *     pending_fines_count: int,
 *     pending_fines_amount: float,
 *     remaining_quota: int,
 *     is_eligible: bool,
 *     block_reason: ?string,
 *     solvency_status: string
 * }
 */
function findUserForCirculation(string $identifier): ?array
{
    $trimmed = trim($identifier);
    if ($trimmed === '') {
        return null;
    }

    $pdo = getDbConnection();

    $sql = "SELECT
                u.id,
                u.tipo_id,
                t.nombre_tipo,
                t.limite_libros,
                t.dias_prestamo,
                u.matricula_num_emp,
                u.nombre_completo,
                u.correo,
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
            ) m_stats ON m_stats.usuario_id = u.id
            WHERE u.matricula_num_emp = :exact_mat
               OR u.correo = :exact_email
               OR u.matricula_num_emp LIKE :like_mat
               OR u.nombre_completo LIKE :like_name
            ORDER BY
                CASE WHEN u.matricula_num_emp = :order_mat THEN 0 ELSE 1 END,
                u.id ASC
            LIMIT 1";

    $likePattern = '%' . $trimmed . '%';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'exact_mat' => $trimmed,
        'exact_email' => $trimmed,
        'like_mat' => $likePattern,
        'like_name' => $likePattern,
        'order_mat' => $trimmed,
    ]);

    $row = $stmt->fetch();
    if (!is_array($row)) {
        return null;
    }

    return buildCirculationUserPayload($row);
}

/**
 * Obtiene un usuario por su ID con su solvencia y cuota vigente.
 *
 * @return ?array{
 *     id: int,
 *     tipo_id: int,
 *     nombre_tipo: string,
 *     limite_libros: int,
 *     dias_prestamo: int,
 *     matricula_num_emp: string,
 *     nombre_completo: string,
 *     correo: string,
 *     estado: string,
 *     active_loans: int,
 *     overdue_loans: int,
 *     pending_fines_count: int,
 *     pending_fines_amount: float,
 *     remaining_quota: int,
 *     is_eligible: bool,
 *     block_reason: ?string,
 *     solvency_status: string
 * }
 */
function findUserForCirculationById(int $userId): ?array
{
    $pdo = getDbConnection();

    $sql = "SELECT
                u.id,
                u.tipo_id,
                t.nombre_tipo,
                t.limite_libros,
                t.dias_prestamo,
                u.matricula_num_emp,
                u.nombre_completo,
                u.correo,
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
            ) m_stats ON m_stats.usuario_id = u.id
            WHERE u.id = :user_id
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['user_id' => $userId]);
    $row = $stmt->fetch();

    return is_array($row) ? buildCirculationUserPayload($row) : null;
}

/**
 * Construye la ficha normalizada de solvencia y elegibilidad para préstamo (RN-03, RN-04).
 *
 * @param array<string, mixed> $row
 * @return array{
 *     id: int,
 *     tipo_id: int,
 *     nombre_tipo: string,
 *     limite_libros: int,
 *     dias_prestamo: int,
 *     matricula_num_emp: string,
 *     nombre_completo: string,
 *     correo: string,
 *     estado: string,
 *     active_loans: int,
 *     overdue_loans: int,
 *     pending_fines_count: int,
 *     pending_fines_amount: float,
 *     remaining_quota: int,
 *     is_eligible: bool,
 *     block_reason: ?string,
 *     solvency_status: string
 * }
 */
function buildCirculationUserPayload(array $row): array
{
    $accountStatus = (string) $row['estado'];
    $limitBooks = (int) $row['limite_libros'];
    $activeLoans = (int) $row['active_loans'];
    $overdueLoans = (int) $row['overdue_loans'];
    $pendingFinesCount = (int) $row['pending_fines_count'];
    $pendingFinesAmount = (float) $row['pending_fines_amount'];
    $remainingQuota = max(0, $limitBooks - $activeLoans);

    $blockReason = null;
    if ($accountStatus === 'Baja') {
        $solvencyStatus = 'Baja';
        $blockReason = 'La cuenta del usuario se encuentra dada de Baja.';
    } elseif ($accountStatus === 'Suspendido') {
        $solvencyStatus = 'Suspendido';
        $blockReason = 'La cuenta del usuario está Suspendida administrativamente.';
    } elseif ($overdueLoans > 0 || $pendingFinesCount > 0) {
        $solvencyStatus = 'Bloqueado';
        $reasons = [];
        if ($overdueLoans > 0) {
            $reasons[] = $overdueLoans . ' préstamo' . ($overdueLoans === 1 ? '' : 's') . ' vencido' . ($overdueLoans === 1 ? '' : 's');
        }
        if ($pendingFinesCount > 0) {
            $reasons[] = 'multas pendientes por $' . number_format($pendingFinesAmount, 2) . ' MXN';
        }
        $blockReason = 'Usuario bloqueado por ' . implode(' y ', $reasons) . ' (RN-04).';
    } elseif ($remainingQuota <= 0) {
        $solvencyStatus = 'Habilitado';
        $blockReason = 'El usuario alcanzó su límite máximo de ' . $limitBooks . ' ejemplares simultáneos (RN-03).';
    } else {
        $solvencyStatus = 'Habilitado';
    }

    return [
        'id' => (int) $row['id'],
        'tipo_id' => (int) $row['tipo_id'],
        'nombre_tipo' => (string) $row['nombre_tipo'],
        'limite_libros' => $limitBooks,
        'dias_prestamo' => (int) $row['dias_prestamo'],
        'matricula_num_emp' => (string) $row['matricula_num_emp'],
        'nombre_completo' => (string) $row['nombre_completo'],
        'correo' => (string) $row['correo'],
        'estado' => $accountStatus,
        'active_loans' => $activeLoans,
        'overdue_loans' => $overdueLoans,
        'pending_fines_count' => $pendingFinesCount,
        'pending_fines_amount' => $pendingFinesAmount,
        'remaining_quota' => $remainingQuota,
        'is_eligible' => $blockReason === null,
        'block_reason' => $blockReason,
        'solvency_status' => $solvencyStatus,
    ];
}

/**
 * Busca un ejemplar físico por código de inventario para agregarlo al carrito de préstamo.
 *
 * @return ?array{
 *     id: int,
 *     libro_id: int,
 *     codigo_inventario: string,
 *     ubicacion_estante: string,
 *     estado_conservacion: string,
 *     estado_disponibilidad: string,
 *     titulo: string,
 *     isbn: string,
 *     portada_ruta: ?string,
 *     nombre_autor: string
 * }
 */
function findCopyByInventoryCode(string $inventoryCode): ?array
{
    $trimmed = trim($inventoryCode);
    if ($trimmed === '') {
        return null;
    }

    $pdo = getDbConnection();

    $sql = 'SELECT
                e.id,
                e.libro_id,
                e.codigo_inventario,
                e.ubicacion_estante,
                e.estado_conservacion,
                e.estado_disponibilidad,
                l.titulo,
                l.isbn,
                l.portada_ruta,
                a.nombre_autor
            FROM ejemplares e
            INNER JOIN libros l ON l.id = e.libro_id
            INNER JOIN autores a ON a.id = l.autor_id
            WHERE e.codigo_inventario = :code
            LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['code' => $trimmed]);
    $row = $stmt->fetch();

    if (!is_array($row)) {
        return null;
    }

    return [
        'id' => (int) $row['id'],
        'libro_id' => (int) $row['libro_id'],
        'codigo_inventario' => (string) $row['codigo_inventario'],
        'ubicacion_estante' => (string) $row['ubicacion_estante'],
        'estado_conservacion' => (string) $row['estado_conservacion'],
        'estado_disponibilidad' => (string) $row['estado_disponibilidad'],
        'titulo' => (string) $row['titulo'],
        'isbn' => (string) $row['isbn'],
        'portada_ruta' => $row['portada_ruta'] !== null ? (string) $row['portada_ruta'] : null,
        'nombre_autor' => (string) $row['nombre_autor'],
    ];
}

/**
 * Obtiene el detalle de los ejemplares actualmente en el carrito de préstamo.
 *
 * @param list<int> $copyIds
 * @return list<array{
 *     id: int,
 *     codigo_inventario: string,
 *     ubicacion_estante: string,
 *     estado_conservacion: string,
 *     estado_disponibilidad: string,
 *     titulo: string,
 *     portada_ruta: ?string
 * }>
 */
function getCopiesByIds(array $copyIds): array
{
    $cleanIds = array_values(array_unique(array_filter(array_map('intval', $copyIds), static fn (int $id): bool => $id > 0)));
    if ($cleanIds === []) {
        return [];
    }

    $pdo = getDbConnection();
    $placeholders = [];
    $params = [];

    foreach ($cleanIds as $index => $copyId) {
        $key = 'copy_' . $index;
        $placeholders[] = ':' . $key;
        $params[$key] = $copyId;
    }

    $sql = 'SELECT
                e.id,
                e.codigo_inventario,
                e.ubicacion_estante,
                e.estado_conservacion,
                e.estado_disponibilidad,
                l.titulo,
                l.portada_ruta
            FROM ejemplares e
            INNER JOIN libros l ON l.id = e.libro_id
            WHERE e.id IN (' . implode(', ', $placeholders) . ')';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $byId = [];
    foreach ($rows as $row) {
        $id = (int) $row['id'];
        $byId[$id] = [
            'id' => $id,
            'codigo_inventario' => (string) $row['codigo_inventario'],
            'ubicacion_estante' => (string) $row['ubicacion_estante'],
            'estado_conservacion' => (string) $row['estado_conservacion'],
            'estado_disponibilidad' => (string) $row['estado_disponibilidad'],
            'titulo' => (string) $row['titulo'],
            'portada_ruta' => $row['portada_ruta'] !== null ? (string) $row['portada_ruta'] : null,
        ];
    }

    // Preserva el orden en que el bibliotecario escaneó los ejemplares.
    $ordered = [];
    foreach ($cleanIds as $id) {
        if (isset($byId[$id])) {
            $ordered[] = $byId[$id];
        }
    }

    return $ordered;
}

/**
 * Registra uno o varios préstamos dentro de una transacción PDO atómica (RF-06, RN-02, RN-03, RN-04, RN-07).
 *
 * @param list<int> $copyIds
 * @return array{ok: bool, loan_ids: list<int>, due_date: ?string, error: ?string}
 */
function confirmLoansTransaction(int $userId, array $copyIds, int $librarianId): array
{
    $cleanCopyIds = array_values(array_unique(array_filter(array_map('intval', $copyIds), static fn (int $id): bool => $id > 0)));
    if ($cleanCopyIds === []) {
        return ['ok' => false, 'loan_ids' => [], 'due_date' => null, 'error' => 'Agregue al menos un ejemplar disponible antes de confirmar el préstamo.'];
    }

    $pdo = getDbConnection();

    try {
        $pdo->beginTransaction();

        $user = findUserForCirculationById($userId);
        if ($user === null) {
            $pdo->rollBack();
            return ['ok' => false, 'loan_ids' => [], 'due_date' => null, 'error' => 'El usuario seleccionado no existe.'];
        }

        if (!$user['is_eligible']) {
            $pdo->rollBack();
            return ['ok' => false, 'loan_ids' => [], 'due_date' => null, 'error' => $user['block_reason'] ?? 'El usuario no está habilitado para solicitar préstamos.'];
        }

        if (count($cleanCopyIds) > $user['remaining_quota']) {
            $pdo->rollBack();
            return [
                'ok' => false,
                'loan_ids' => [],
                'due_date' => null,
                'error' => sprintf(
                    'La operación excede el límite del perfil %s (disponible: %d ejemplar(es)).',
                    $user['nombre_tipo'],
                    $user['remaining_quota']
                ),
            ];
        }

        $today = date('Y-m-d');
        $dueDate = date('Y-m-d', strtotime('+' . $user['dias_prestamo'] . ' days'));

        $lockCopyStmt = $pdo->prepare(
            'SELECT id, codigo_inventario, estado_disponibilidad
             FROM ejemplares
             WHERE id = :copy_id
             FOR UPDATE'
        );

        $insertLoanStmt = $pdo->prepare(
            "INSERT INTO prestamos (usuario_id, ejemplar_id, bibliotecario_id, fecha_salida, fecha_compromiso, estado_prestamo)
             VALUES (:user_id, :copy_id, :librarian_id, :loan_date, :due_date, 'Activo')"
        );

        $updateCopyStmt = $pdo->prepare(
            "UPDATE ejemplares
             SET estado_disponibilidad = 'Prestado'
             WHERE id = :copy_id"
        );

        $createdLoanIds = [];

        foreach ($cleanCopyIds as $copyId) {
            $lockCopyStmt->execute(['copy_id' => $copyId]);
            $copyRow = $lockCopyStmt->fetch();

            if (!is_array($copyRow)) {
                $pdo->rollBack();
                return ['ok' => false, 'loan_ids' => [], 'due_date' => null, 'error' => 'Uno de los ejemplares seleccionados ya no existe en el inventario.'];
            }

            if ((string) $copyRow['estado_disponibilidad'] !== 'Disponible') {
                $pdo->rollBack();
                return [
                    'ok' => false,
                    'loan_ids' => [],
                    'due_date' => null,
                    'error' => sprintf(
                        'El ejemplar %s ya no se encuentra Disponible (estado actual: %s).',
                        (string) $copyRow['codigo_inventario'],
                        (string) $copyRow['estado_disponibilidad']
                    ),
                ];
            }

            $insertLoanStmt->execute([
                'user_id' => $userId,
                'copy_id' => $copyId,
                'librarian_id' => $librarianId,
                'loan_date' => $today,
                'due_date' => $dueDate,
            ]);

            $createdLoanIds[] = (int) $pdo->lastInsertId();
            $updateCopyStmt->execute(['copy_id' => $copyId]);
        }

        $pdo->commit();

        return [
            'ok' => true,
            'loan_ids' => $createdLoanIds,
            'due_date' => $dueDate,
            'error' => null,
        ];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return [
            'ok' => false,
            'loan_ids' => [],
            'due_date' => null,
            'error' => 'Ocurrió un error al registrar el préstamo en la base de datos.',
        ];
    }
}

/**
 * Busca un préstamo pendiente de devolución por código de inventario del ejemplar o folio numérico.
 *
 * @return ?array{
 *     loan_id: int,
 *     usuario_id: int,
 *     ejemplar_id: int,
 *     codigo_inventario: string,
 *     ubicacion_estante: string,
 *     titulo: string,
 *     portada_ruta: ?string,
 *     nombre_usuario: string,
 *     matricula_num_emp: string,
 *     nombre_tipo: string,
 *     fecha_salida: string,
 *     fecha_compromiso: string,
 *     estado_prestamo: string,
 *     days_overdue: int,
 *     estimated_fine: float,
 *     is_overdue: bool
 * }
 */
function findActiveLoanForReturn(string $query): ?array
{
    $trimmed = trim($query);
    if ($trimmed === '') {
        return null;
    }

    // Permite ingresar "#12", "PR-12" o "12" como folio de préstamo además del código de inventario.
    $numericCandidate = preg_replace('/^(?:#|PR-)/i', '', $trimmed);
    $loanId = is_string($numericCandidate) && ctype_digit($numericCandidate) ? (int) $numericCandidate : 0;

    $pdo = getDbConnection();

    $sql = "SELECT
                p.id AS loan_id,
                p.usuario_id,
                p.ejemplar_id,
                e.codigo_inventario,
                e.ubicacion_estante,
                l.titulo,
                l.portada_ruta,
                u.nombre_completo AS nombre_usuario,
                u.matricula_num_emp,
                t.nombre_tipo,
                p.fecha_salida,
                p.fecha_compromiso,
                p.estado_prestamo,
                GREATEST(DATEDIFF(CURDATE(), p.fecha_compromiso), 0) AS days_overdue
            FROM prestamos p
            INNER JOIN ejemplares e ON e.id = p.ejemplar_id
            INNER JOIN libros l ON l.id = e.libro_id
            INNER JOIN usuarios u ON u.id = p.usuario_id
            INNER JOIN tipos_usuario t ON t.id = u.tipo_id
            WHERE p.fecha_devolucion_real IS NULL
              AND (e.codigo_inventario = :exact_code OR p.id = :loan_id)
            ORDER BY p.id DESC
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'exact_code' => $trimmed,
        'loan_id' => $loanId,
    ]);

    $row = $stmt->fetch();
    if (!is_array($row)) {
        return null;
    }

    return buildActiveLoanPayload($row);
}

/**
 * Lista los préstamos pendientes de devolución más recientes/urgentes para selección rápida en mostrador.
 *
 * @return list<array{
 *     loan_id: int,
 *     usuario_id: int,
 *     ejemplar_id: int,
 *     codigo_inventario: string,
 *     ubicacion_estante: string,
 *     titulo: string,
 *     portada_ruta: ?string,
 *     nombre_usuario: string,
 *     matricula_num_emp: string,
 *     nombre_tipo: string,
 *     fecha_salida: string,
 *     fecha_compromiso: string,
 *     estado_prestamo: string,
 *     days_overdue: int,
 *     estimated_fine: float,
 *     is_overdue: bool
 * }>
 */
function getActiveLoansQueue(int $limit = 12): array
{
    $pdo = getDbConnection();

    $sql = "SELECT
                p.id AS loan_id,
                p.usuario_id,
                p.ejemplar_id,
                e.codigo_inventario,
                e.ubicacion_estante,
                l.titulo,
                l.portada_ruta,
                u.nombre_completo AS nombre_usuario,
                u.matricula_num_emp,
                t.nombre_tipo,
                p.fecha_salida,
                p.fecha_compromiso,
                p.estado_prestamo,
                GREATEST(DATEDIFF(CURDATE(), p.fecha_compromiso), 0) AS days_overdue
            FROM prestamos p
            INNER JOIN ejemplares e ON e.id = p.ejemplar_id
            INNER JOIN libros l ON l.id = e.libro_id
            INNER JOIN usuarios u ON u.id = p.usuario_id
            INNER JOIN tipos_usuario t ON t.id = u.tipo_id
            WHERE p.fecha_devolucion_real IS NULL
            ORDER BY p.fecha_compromiso ASC, p.id DESC
            LIMIT :row_limit";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':row_limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return array_map(
        static fn (array $row): array => buildActiveLoanPayload($row),
        $stmt->fetchAll()
    );
}

/**
 * @param array<string, mixed> $row
 * @return array{
 *     loan_id: int,
 *     usuario_id: int,
 *     ejemplar_id: int,
 *     codigo_inventario: string,
 *     ubicacion_estante: string,
 *     titulo: string,
 *     portada_ruta: ?string,
 *     nombre_usuario: string,
 *     matricula_num_emp: string,
 *     nombre_tipo: string,
 *     fecha_salida: string,
 *     fecha_compromiso: string,
 *     estado_prestamo: string,
 *     days_overdue: int,
 *     estimated_fine: float,
 *     is_overdue: bool
 * }
 */
function buildActiveLoanPayload(array $row): array
{
    $daysOverdue = (int) $row['days_overdue'];
    $estimatedFine = round($daysOverdue * FINE_RATE_PER_DAY, 2);

    return [
        'loan_id' => (int) $row['loan_id'],
        'usuario_id' => (int) $row['usuario_id'],
        'ejemplar_id' => (int) $row['ejemplar_id'],
        'codigo_inventario' => (string) $row['codigo_inventario'],
        'ubicacion_estante' => (string) $row['ubicacion_estante'],
        'titulo' => (string) $row['titulo'],
        'portada_ruta' => $row['portada_ruta'] !== null ? (string) $row['portada_ruta'] : null,
        'nombre_usuario' => (string) $row['nombre_usuario'],
        'matricula_num_emp' => (string) $row['matricula_num_emp'],
        'nombre_tipo' => (string) $row['nombre_tipo'],
        'fecha_salida' => (string) $row['fecha_salida'],
        'fecha_compromiso' => (string) $row['fecha_compromiso'],
        'estado_prestamo' => (string) $row['estado_prestamo'],
        'days_overdue' => $daysOverdue,
        'estimated_fine' => $estimatedFine,
        'is_overdue' => $daysOverdue > 0 || (string) $row['estado_prestamo'] === 'Vencido',
    ];
}

/**
 * Registra la devolución física de un ejemplar y genera multa automática si existe retraso (RF-07, RF-08, RN-05).
 *
 * @return array{ok: bool, days_overdue: int, fine_amount: float, fine_id: ?int, error: ?string}
 */
function confirmReturnTransaction(int $loanId, string $condition, int $librarianId): array
{
    if (!in_array($condition, ['normal', 'damaged'], true)) {
        return ['ok' => false, 'days_overdue' => 0, 'fine_amount' => 0.0, 'fine_id' => null, 'error' => 'Condición física al recibir no válida.'];
    }

    $pdo = getDbConnection();

    try {
        $pdo->beginTransaction();

        $loanStmt = $pdo->prepare(
            "SELECT
                id,
                ejemplar_id,
                fecha_compromiso,
                GREATEST(DATEDIFF(CURDATE(), fecha_compromiso), 0) AS days_overdue
             FROM prestamos
             WHERE id = :loan_id
               AND fecha_devolucion_real IS NULL
             FOR UPDATE"
        );
        $loanStmt->execute(['loan_id' => $loanId]);
        $loanRow = $loanStmt->fetch();

        if (!is_array($loanRow)) {
            $pdo->rollBack();
            return ['ok' => false, 'days_overdue' => 0, 'fine_amount' => 0.0, 'fine_id' => null, 'error' => 'El préstamo seleccionado ya fue devuelto o no existe.'];
        }

        $copyId = (int) $loanRow['ejemplar_id'];
        $daysOverdue = (int) $loanRow['days_overdue'];
        $fineAmount = round($daysOverdue * FINE_RATE_PER_DAY, 2);

        $updateLoanStmt = $pdo->prepare(
            "UPDATE prestamos
             SET fecha_devolucion_real = CURDATE(),
                 estado_prestamo = 'Devuelto'
             WHERE id = :loan_id"
        );
        $updateLoanStmt->execute(['loan_id' => $loanId]);

        if ($condition === 'damaged') {
            $updateCopyStmt = $pdo->prepare(
                "UPDATE ejemplares
                 SET estado_disponibilidad = 'En Mantenimiento',
                     estado_conservacion = 'Dañado'
                 WHERE id = :copy_id"
            );
        } else {
            $updateCopyStmt = $pdo->prepare(
                "UPDATE ejemplares
                 SET estado_disponibilidad = 'Disponible'
                 WHERE id = :copy_id"
            );
        }
        $updateCopyStmt->execute(['copy_id' => $copyId]);

        $fineId = null;
        if ($daysOverdue > 0) {
            $insertFineStmt = $pdo->prepare(
                "INSERT INTO multas (prestamo_id, bibliotecario_id, dias_retraso, monto_total, fecha_generacion, estado_pago)
                 VALUES (:loan_id, :librarian_id, :days_overdue, :amount, CURDATE(), 'Pendiente')"
            );
            $insertFineStmt->execute([
                'loan_id' => $loanId,
                'librarian_id' => $librarianId,
                'days_overdue' => $daysOverdue,
                'amount' => $fineAmount,
            ]);
            $fineId = (int) $pdo->lastInsertId();
        }

        $pdo->commit();

        return [
            'ok' => true,
            'days_overdue' => $daysOverdue,
            'fine_amount' => $fineAmount,
            'fine_id' => $fineId,
            'error' => null,
        ];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return [
            'ok' => false,
            'days_overdue' => 0,
            'fine_amount' => 0.0,
            'fine_id' => null,
            'error' => 'Ocurrió un error al registrar la devolución en la base de datos.',
        ];
    }
}
