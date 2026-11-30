<?php
declare(strict_types=1);

require_once __DIR__ . '/../connection.php';

/**
 * Formatea el folio legible de una sanción a partir de su fecha de generación e ID.
 */
function formatFineFolio(int $fineId, string $generatedDate): string
{
    $year = preg_match('/^(\d{4})/', $generatedDate, $matches) === 1
        ? $matches[1]
        : date('Y');

    return sprintf('#ML-%s-%04d', $year, $fineId);
}

/**
 * Obtiene los indicadores agregados de sanciones pendientes, recaudación del mes y condonaciones.
 *
 * @return array{
 *     pending_total: float,
 *     pending_count: int,
 *     collected_month_total: float,
 *     collected_month_count: int,
 *     waived_count: int
 * }
 */
function getFinesSummaryMetrics(): array
{
    $pdo = getDbConnection();
    $today = new DateTimeImmutable('today');
    $monthStart = $today->modify('first day of this month')->format('Y-m-d');
    $monthEnd = $today->modify('last day of this month')->format('Y-m-d');

    $sql = "SELECT
                COALESCE(SUM(CASE WHEN estado_pago = 'Pendiente' THEN monto_total ELSE 0 END), 0.00) AS pending_total,
                COALESCE(SUM(CASE WHEN estado_pago = 'Pendiente' THEN 1 ELSE 0 END), 0) AS pending_count,
                COALESCE(SUM(CASE WHEN estado_pago = 'Pagada' AND fecha_generacion BETWEEN :month_start_1 AND :month_end_1 THEN monto_total ELSE 0 END), 0.00) AS collected_month_total,
                COALESCE(SUM(CASE WHEN estado_pago = 'Pagada' AND fecha_generacion BETWEEN :month_start_2 AND :month_end_2 THEN 1 ELSE 0 END), 0) AS collected_month_count,
                COALESCE(SUM(CASE WHEN estado_pago = 'Condonada' THEN 1 ELSE 0 END), 0) AS waived_count
            FROM multas";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'month_start_1' => $monthStart,
        'month_end_1' => $monthEnd,
        'month_start_2' => $monthStart,
        'month_end_2' => $monthEnd,
    ]);
    $row = $stmt->fetch();

    if (!is_array($row)) {
        return [
            'pending_total' => 0.0,
            'pending_count' => 0,
            'collected_month_total' => 0.0,
            'collected_month_count' => 0,
            'waived_count' => 0,
        ];
    }

    return [
        'pending_total' => (float) $row['pending_total'],
        'pending_count' => (int) $row['pending_count'],
        'collected_month_total' => (float) $row['collected_month_total'],
        'collected_month_count' => (int) $row['collected_month_count'],
        'waived_count' => (int) $row['waived_count'],
    ];
}

/**
 * Obtiene la serie mensual de los últimos N meses calendario (cobrado vs. generado).
 *
 * @return array{
 *     categories: list<string>,
 *     collected: list<float>,
 *     generated: list<float>,
 *     has_data: bool
 * }
 */
function getMonthlyFinesTrend(int $months = 6): array
{
    $monthCount = max(1, $months);
    $monthNames = [
        1 => 'Ene',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Abr',
        5 => 'May',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Ago',
        9 => 'Sep',
        10 => 'Oct',
        11 => 'Nov',
        12 => 'Dic',
    ];

    $currentMonthStart = new DateTimeImmutable('first day of this month');
    $firstMonthStart = $currentMonthStart->modify('-' . ($monthCount - 1) . ' months');

    $pdo = getDbConnection();
    $sql = "SELECT
                DATE_FORMAT(fecha_generacion, '%Y-%m') AS month_key,
                COALESCE(SUM(CASE WHEN estado_pago = 'Pagada' THEN monto_total ELSE 0 END), 0.00) AS collected_total,
                COALESCE(SUM(monto_total), 0.00) AS generated_total
            FROM multas
            WHERE fecha_generacion >= :start_date
            GROUP BY DATE_FORMAT(fecha_generacion, '%Y-%m')";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['start_date' => $firstMonthStart->format('Y-m-d')]);
    $rows = $stmt->fetchAll();

    $byMonth = [];
    foreach ($rows as $row) {
        $key = (string) $row['month_key'];
        $byMonth[$key] = [
            'collected' => round((float) $row['collected_total'], 2),
            'generated' => round((float) $row['generated_total'], 2),
        ];
    }

    $categories = [];
    $collected = [];
    $generated = [];
    $hasData = false;

    for ($offset = 0; $offset < $monthCount; $offset++) {
        $monthDate = $firstMonthStart->modify('+' . $offset . ' months');
        $monthKey = $monthDate->format('Y-m');
        $monthNumber = (int) $monthDate->format('n');

        $collectedAmount = $byMonth[$monthKey]['collected'] ?? 0.0;
        $generatedAmount = $byMonth[$monthKey]['generated'] ?? 0.0;

        if ($collectedAmount > 0.0 || $generatedAmount > 0.0) {
            $hasData = true;
        }

        $categories[] = $monthNames[$monthNumber] ?? $monthDate->format('M');
        $collected[] = $collectedAmount;
        $generated[] = $generatedAmount;
    }

    return [
        'categories' => $categories,
        'collected' => $collected,
        'generated' => $generated,
        'has_data' => $hasData,
    ];
}

/**
 * Lista las sanciones registradas con datos del usuario, ejemplar, bibliotecario y dictamen de desbloqueo.
 *
 * @return list<array{
 *     id: int,
 *     folio: string,
 *     prestamo_id: int,
 *     usuario_id: int,
 *     nombre_usuario: string,
 *     matricula_num_emp: string,
 *     usuario_estado: string,
 *     titulo_libro: string,
 *     codigo_inventario: string,
 *     dias_retraso: int,
 *     monto_total: float,
 *     fecha_generacion: string,
 *     estado_pago: string,
 *     bibliotecario_id: ?int,
 *     nombre_bibliotecario: ?string,
 *     num_empleado_bibliotecario: ?string,
 *     user_pending_fines_count: int,
 *     user_overdue_loans_count: int,
 *     will_unlock_user: bool
 * }>
 */
function getFinesList(?string $search = null, ?string $statusFilter = null): array
{
    $pdo = getDbConnection();

    $conditions = [];
    $params = [];

    $trimmedSearch = trim((string) $search);
    if ($trimmedSearch !== '') {
        $likePattern = '%' . $trimmedSearch . '%';
        $searchParts = [
            'u.nombre_completo LIKE :search_name',
            'u.matricula_num_emp LIKE :search_mat',
            'l.titulo LIKE :search_title',
            'e.codigo_inventario LIKE :search_copy',
        ];
        $params['search_name'] = $likePattern;
        $params['search_mat'] = $likePattern;
        $params['search_title'] = $likePattern;
        $params['search_copy'] = $likePattern;

        if (preg_match('/(\d+)$/', $trimmedSearch, $matches) === 1) {
            $numericId = (int) $matches[1];
            if ($numericId > 0) {
                $searchParts[] = 'm.id = :search_fine_id';
                $searchParts[] = 'p.id = :search_loan_id';
                $params['search_fine_id'] = $numericId;
                $params['search_loan_id'] = $numericId;
            }
        }

        $conditions[] = '(' . implode(' OR ', $searchParts) . ')';
    }

    if (in_array($statusFilter, ['Pendiente', 'Pagada', 'Condonada'], true)) {
        $conditions[] = 'm.estado_pago = :status_filter';
        $params['status_filter'] = $statusFilter;
    }

    $sql = "SELECT
                m.id,
                m.prestamo_id,
                m.bibliotecario_id,
                m.dias_retraso,
                m.monto_total,
                m.fecha_generacion,
                m.estado_pago,
                p.usuario_id,
                u.nombre_completo AS nombre_usuario,
                u.matricula_num_emp,
                u.estado AS usuario_estado,
                l.titulo AS titulo_libro,
                e.codigo_inventario,
                b.nombre_completo AS nombre_bibliotecario,
                b.num_empleado AS num_empleado_bibliotecario,
                COALESCE(uf.pending_fines_count, 0) AS user_pending_fines_count,
                COALESCE(uo.overdue_loans_count, 0) AS user_overdue_loans_count
            FROM multas m
            INNER JOIN prestamos p ON p.id = m.prestamo_id
            INNER JOIN usuarios u ON u.id = p.usuario_id
            INNER JOIN ejemplares e ON e.id = p.ejemplar_id
            INNER JOIN libros l ON l.id = e.libro_id
            LEFT JOIN bibliotecarios b ON b.id = m.bibliotecario_id
            LEFT JOIN (
                SELECT
                    p2.usuario_id,
                    COUNT(*) AS pending_fines_count
                FROM multas m2
                INNER JOIN prestamos p2 ON p2.id = m2.prestamo_id
                WHERE m2.estado_pago = 'Pendiente'
                GROUP BY p2.usuario_id
            ) uf ON uf.usuario_id = u.id
            LEFT JOIN (
                SELECT
                    usuario_id,
                    COUNT(*) AS overdue_loans_count
                FROM prestamos
                WHERE fecha_devolucion_real IS NULL
                  AND (estado_prestamo = 'Vencido' OR fecha_compromiso < CURDATE())
                GROUP BY usuario_id
            ) uo ON uo.usuario_id = u.id";

    if ($conditions !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $sql .= " ORDER BY
                CASE m.estado_pago
                    WHEN 'Pendiente' THEN 1
                    WHEN 'Pagada' THEN 2
                    ELSE 3
                END,
                m.fecha_generacion DESC,
                m.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    return array_map(
        static function (array $row): array {
            $fineId = (int) $row['id'];
            $generatedDate = (string) $row['fecha_generacion'];
            $paymentStatus = (string) $row['estado_pago'];
            $userAccountStatus = (string) $row['usuario_estado'];
            $pendingFinesCount = (int) $row['user_pending_fines_count'];
            $overdueLoansCount = (int) $row['user_overdue_loans_count'];

            return [
                'id' => $fineId,
                'folio' => formatFineFolio($fineId, $generatedDate),
                'prestamo_id' => (int) $row['prestamo_id'],
                'usuario_id' => (int) $row['usuario_id'],
                'nombre_usuario' => (string) $row['nombre_usuario'],
                'matricula_num_emp' => (string) $row['matricula_num_emp'],
                'usuario_estado' => $userAccountStatus,
                'titulo_libro' => (string) $row['titulo_libro'],
                'codigo_inventario' => (string) $row['codigo_inventario'],
                'dias_retraso' => (int) $row['dias_retraso'],
                'monto_total' => (float) $row['monto_total'],
                'fecha_generacion' => $generatedDate,
                'estado_pago' => $paymentStatus,
                'bibliotecario_id' => $row['bibliotecario_id'] !== null ? (int) $row['bibliotecario_id'] : null,
                'nombre_bibliotecario' => $row['nombre_bibliotecario'] !== null ? (string) $row['nombre_bibliotecario'] : null,
                'num_empleado_bibliotecario' => $row['num_empleado_bibliotecario'] !== null ? (string) $row['num_empleado_bibliotecario'] : null,
                'user_pending_fines_count' => $pendingFinesCount,
                'user_overdue_loans_count' => $overdueLoansCount,
                'will_unlock_user' => $paymentStatus === 'Pendiente'
                    && $userAccountStatus === 'Activo'
                    && $pendingFinesCount === 1
                    && $overdueLoansCount === 0,
            ];
        },
        $rows
    );
}

/**
 * Liquida o condona una multa pendiente dentro de una transacción PDO (RF-09, RN-04, RN-06, RN-07).
 *
 * @return array{
 *     ok: bool,
 *     folio: ?string,
 *     amount: float,
 *     user_name: ?string,
 *     target_status: string,
 *     user_unlocked: bool,
 *     remaining_pending_fines: int,
 *     remaining_overdue_loans: int,
 *     user_account_status: ?string,
 *     error: ?string
 * }
 */
function settleFineTransaction(int $fineId, int $librarianId, string $targetStatus = 'Pagada'): array
{
    if (!in_array($targetStatus, ['Pagada', 'Condonada'], true)) {
        return [
            'ok' => false,
            'folio' => null,
            'amount' => 0.0,
            'user_name' => null,
            'target_status' => $targetStatus,
            'user_unlocked' => false,
            'remaining_pending_fines' => 0,
            'remaining_overdue_loans' => 0,
            'user_account_status' => null,
            'error' => 'Estado de liquidación no válido.',
        ];
    }

    if ($fineId <= 0 || $librarianId <= 0) {
        return [
            'ok' => false,
            'folio' => null,
            'amount' => 0.0,
            'user_name' => null,
            'target_status' => $targetStatus,
            'user_unlocked' => false,
            'remaining_pending_fines' => 0,
            'remaining_overdue_loans' => 0,
            'user_account_status' => null,
            'error' => 'Identificador de sanción u operador no válido.',
        ];
    }

    $pdo = getDbConnection();

    try {
        $pdo->beginTransaction();

        $lockStmt = $pdo->prepare(
            "SELECT
                m.id,
                m.prestamo_id,
                m.monto_total,
                m.fecha_generacion,
                m.estado_pago,
                p.usuario_id,
                u.nombre_completo AS user_name,
                u.estado AS user_estado
             FROM multas m
             INNER JOIN prestamos p ON p.id = m.prestamo_id
             INNER JOIN usuarios u ON u.id = p.usuario_id
             WHERE m.id = :fine_id
             FOR UPDATE"
        );
        $lockStmt->execute(['fine_id' => $fineId]);
        $fineRow = $lockStmt->fetch();

        if (!is_array($fineRow)) {
            $pdo->rollBack();
            return [
                'ok' => false,
                'folio' => null,
                'amount' => 0.0,
                'user_name' => null,
                'target_status' => $targetStatus,
                'user_unlocked' => false,
                'remaining_pending_fines' => 0,
                'remaining_overdue_loans' => 0,
                'user_account_status' => null,
                'error' => 'La sanción seleccionada no existe.',
            ];
        }

        $folio = formatFineFolio((int) $fineRow['id'], (string) $fineRow['fecha_generacion']);
        $currentStatus = (string) $fineRow['estado_pago'];

        if ($currentStatus !== 'Pendiente') {
            $pdo->rollBack();
            return [
                'ok' => false,
                'folio' => $folio,
                'amount' => (float) $fineRow['monto_total'],
                'user_name' => (string) $fineRow['user_name'],
                'target_status' => $targetStatus,
                'user_unlocked' => false,
                'remaining_pending_fines' => 0,
                'remaining_overdue_loans' => 0,
                'user_account_status' => (string) $fineRow['user_estado'],
                'error' => sprintf('La multa %s ya se encuentra en estado %s.', $folio, $currentStatus),
            ];
        }

        // Nunca se elimina físicamente la multa (RN-06); se actualiza estado y operador responsable (RN-07).
        $updateStmt = $pdo->prepare(
            'UPDATE multas
             SET estado_pago = :target_status,
                 bibliotecario_id = :librarian_id
             WHERE id = :fine_id'
        );
        $updateStmt->execute([
            'target_status' => $targetStatus,
            'librarian_id' => $librarianId,
            'fine_id' => $fineId,
        ]);

        $userId = (int) $fineRow['usuario_id'];
        $userEstado = (string) $fineRow['user_estado'];

        $pendingFinesStmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM multas m
             INNER JOIN prestamos p ON p.id = m.prestamo_id
             WHERE p.usuario_id = :user_id
               AND m.estado_pago = 'Pendiente'"
        );
        $pendingFinesStmt->execute(['user_id' => $userId]);
        $remainingPendingFines = (int) $pendingFinesStmt->fetchColumn();

        $overdueLoansStmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM prestamos
             WHERE usuario_id = :user_id
               AND fecha_devolucion_real IS NULL
               AND (estado_prestamo = 'Vencido' OR fecha_compromiso < CURDATE())"
        );
        $overdueLoansStmt->execute(['user_id' => $userId]);
        $remainingOverdueLoans = (int) $overdueLoansStmt->fetchColumn();

        $userUnlocked = $userEstado === 'Activo'
            && $remainingPendingFines === 0
            && $remainingOverdueLoans === 0;

        $pdo->commit();

        return [
            'ok' => true,
            'folio' => $folio,
            'amount' => (float) $fineRow['monto_total'],
            'user_name' => (string) $fineRow['user_name'],
            'target_status' => $targetStatus,
            'user_unlocked' => $userUnlocked,
            'remaining_pending_fines' => $remainingPendingFines,
            'remaining_overdue_loans' => $remainingOverdueLoans,
            'user_account_status' => $userEstado,
            'error' => null,
        ];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        return [
            'ok' => false,
            'folio' => null,
            'amount' => 0.0,
            'user_name' => null,
            'target_status' => $targetStatus,
            'user_unlocked' => false,
            'remaining_pending_fines' => 0,
            'remaining_overdue_loans' => 0,
            'user_account_status' => null,
            'error' => 'Ocurrió un error al actualizar la sanción en la base de datos.',
        ];
    }
}
