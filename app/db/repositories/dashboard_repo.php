<?php
declare(strict_types=1);

require_once __DIR__ . '/../connection.php';

/**
 * Resuelve el rango temporal del dashboard ('hoy', 'semana', 'mes') en límites de fecha SQL.
 *
 * @return array{range: string, start_date: string, end_date: string, period_label: string}
 */
function resolveDashboardDateBounds(string $range): array
{
    $normalized = in_array($range, ['hoy', 'semana', 'mes'], true) ? $range : 'hoy';
    $today = new DateTimeImmutable('today');

    if ($normalized === 'semana') {
        $start = $today->modify('-6 days');
        $label = 'en 7 días';
    } elseif ($normalized === 'mes') {
        $start = $today->modify('first day of this month');
        $label = 'este mes';
    } else {
        $start = $today;
        $label = 'hoy';
    }

    return [
        'range' => $normalized,
        'start_date' => $start->format('Y-m-d'),
        'end_date' => $today->format('Y-m-d'),
        'period_label' => $label,
    ];
}

/**
 * Obtiene los 4 indicadores clave de monitoreo operativo para la banda superior del dashboard.
 *
 * @return array{
 *     active_loans: int,
 *     new_loans_in_period: int,
 *     available_copies: int,
 *     total_copies: int,
 *     available_percent: float,
 *     overdue_users: int,
 *     overdue_loans: int,
 *     due_today_loans: int,
 *     collected_fines: float,
 *     period_label: string
 * }
 */
function getDashboardKpis(string $range = 'hoy'): array
{
    $bounds = resolveDashboardDateBounds($range);
    $pdo = getDbConnection();

    $loansSql = 'SELECT
                    COUNT(CASE WHEN fecha_devolucion_real IS NULL THEN 1 END) AS active_loans,
                    COUNT(CASE WHEN fecha_salida BETWEEN :start_date AND :end_date THEN 1 END) AS new_loans_in_period,
                    COUNT(CASE WHEN fecha_devolucion_real IS NULL AND (estado_prestamo = \'Vencido\' OR fecha_compromiso < CURDATE()) THEN 1 END) AS overdue_loans,
                    COUNT(CASE WHEN fecha_devolucion_real IS NULL AND fecha_compromiso = CURDATE() THEN 1 END) AS due_today_loans
                 FROM prestamos';

    $loansStmt = $pdo->prepare($loansSql);
    $loansStmt->execute([
        'start_date' => $bounds['start_date'],
        'end_date' => $bounds['end_date'],
    ]);
    $loansRow = $loansStmt->fetch() ?: [];

    $copiesSql = "SELECT
                    COUNT(*) AS total_copies,
                    COALESCE(SUM(CASE WHEN estado_disponibilidad = 'Disponible' THEN 1 ELSE 0 END), 0) AS available_copies
                  FROM ejemplares";
    $copiesRow = $pdo->query($copiesSql)->fetch() ?: [];

    $totalCopies = (int) ($copiesRow['total_copies'] ?? 0);
    $availableCopies = (int) ($copiesRow['available_copies'] ?? 0);
    $availablePercent = $totalCopies > 0
        ? round(($availableCopies / $totalCopies) * 100, 1)
        : 0.0;

    $delinquentSql = "SELECT COUNT(DISTINCT user_id) AS overdue_users
                      FROM (
                          SELECT usuario_id AS user_id
                          FROM prestamos
                          WHERE fecha_devolucion_real IS NULL
                            AND (estado_prestamo = 'Vencido' OR fecha_compromiso < CURDATE())
                          UNION
                          SELECT p.usuario_id AS user_id
                          FROM multas m
                          INNER JOIN prestamos p ON p.id = m.prestamo_id
                          WHERE m.estado_pago = 'Pendiente'
                      ) delinquent_users";
    $overdueUsers = (int) $pdo->query($delinquentSql)->fetchColumn();

    $finesSql = "SELECT COALESCE(SUM(monto_total), 0.00) AS collected_fines
                 FROM multas
                 WHERE estado_pago = 'Pagada'
                   AND fecha_generacion BETWEEN :fines_start AND :fines_end";
    $finesStmt = $pdo->prepare($finesSql);
    $finesStmt->execute([
        'fines_start' => $bounds['start_date'],
        'fines_end' => $bounds['end_date'],
    ]);
    $collectedFines = (float) $finesStmt->fetchColumn();

    return [
        'active_loans' => (int) ($loansRow['active_loans'] ?? 0),
        'new_loans_in_period' => (int) ($loansRow['new_loans_in_period'] ?? 0),
        'available_copies' => $availableCopies,
        'total_copies' => $totalCopies,
        'available_percent' => $availablePercent,
        'overdue_users' => $overdueUsers,
        'overdue_loans' => (int) ($loansRow['overdue_loans'] ?? 0),
        'due_today_loans' => (int) ($loansRow['due_today_loans'] ?? 0),
        'collected_fines' => $collectedFines,
        'period_label' => $bounds['period_label'],
    ];
}

/**
 * Obtiene los préstamos activos más urgentes (vencidos o próximos a vencer) para seguimiento en mostrador.
 *
 * @return list<array{
 *     loan_id: int,
 *     nombre_usuario: string,
 *     matricula_num_emp: string,
 *     nombre_tipo: string,
 *     titulo: string,
 *     codigo_inventario: string,
 *     fecha_compromiso: string,
 *     days_until_due: int,
 *     status_label: string,
 *     status_tone: string,
 *     return_url: string
 * }>
 */
function getPriorityLoans(int $limit = 6): array
{
    $rowLimit = max(1, $limit);
    $pdo = getDbConnection();

    $sql = 'SELECT
                p.id AS loan_id,
                p.fecha_compromiso,
                p.estado_prestamo,
                DATEDIFF(p.fecha_compromiso, CURDATE()) AS days_until_due,
                u.nombre_completo AS nombre_usuario,
                u.matricula_num_emp,
                t.nombre_tipo,
                e.codigo_inventario,
                l.titulo
            FROM prestamos p
            INNER JOIN usuarios u ON u.id = p.usuario_id
            INNER JOIN tipos_usuario t ON t.id = u.tipo_id
            INNER JOIN ejemplares e ON e.id = p.ejemplar_id
            INNER JOIN libros l ON l.id = e.libro_id
            WHERE p.fecha_devolucion_real IS NULL
            ORDER BY p.fecha_compromiso ASC, p.id ASC
            LIMIT :row_limit';

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':row_limit', $rowLimit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    return array_map(
        static function (array $row): array {
            $daysUntilDue = (int) $row['days_until_due'];
            $isOverdue = $daysUntilDue < 0 || (string) $row['estado_prestamo'] === 'Vencido';

            if ($isOverdue) {
                $statusLabel = 'Vencido';
                $statusTone = 'error';
            } elseif ($daysUntilDue === 0) {
                $statusLabel = 'Vence hoy';
                $statusTone = 'warning';
            } elseif ($daysUntilDue === 1) {
                $statusLabel = 'Mañana';
                $statusTone = 'warning';
            } elseif ($daysUntilDue <= 3) {
                $statusLabel = 'Por vencer';
                $statusTone = 'warning';
            } else {
                $statusLabel = 'En plazo';
                $statusTone = 'success';
            }

            $inventoryCode = (string) $row['codigo_inventario'];

            return [
                'loan_id' => (int) $row['loan_id'],
                'nombre_usuario' => (string) $row['nombre_usuario'],
                'matricula_num_emp' => (string) $row['matricula_num_emp'],
                'nombre_tipo' => (string) $row['nombre_tipo'],
                'titulo' => (string) $row['titulo'],
                'codigo_inventario' => $inventoryCode,
                'fecha_compromiso' => (string) $row['fecha_compromiso'],
                'days_until_due' => $daysUntilDue,
                'status_label' => $statusLabel,
                'status_tone' => $statusTone,
                'return_url' => 'circulation.php?tab=return&return_q=' . rawurlencode($inventoryCode),
            ];
        },
        $rows
    );
}

/**
 * Obtiene la distribución actual de ejemplares físicos para la gráfica de dona "Estado del Acervo".
 *
 * @return array{
 *     labels: list<string>,
 *     series: list<int>,
 *     colors: list<string>,
 *     total: int
 * }
 */
function getCollectionStatusDistribution(): array
{
    $pdo = getDbConnection();

    $sql = 'SELECT estado_disponibilidad, COUNT(*) AS total
            FROM ejemplares
            GROUP BY estado_disponibilidad';
    $rows = $pdo->query($sql)->fetchAll();

    $counts = [];
    foreach ($rows as $row) {
        $counts[(string) $row['estado_disponibilidad']] = (int) $row['total'];
    }

    $palette = [
        ['db' => 'Disponible', 'label' => 'Disponibles', 'color' => '#15803d', 'always' => true],
        ['db' => 'Prestado', 'label' => 'En préstamo', 'color' => '#1e3a8a', 'always' => true],
        ['db' => 'En Mantenimiento', 'label' => 'Mantenimiento', 'color' => '#b45309', 'always' => true],
        ['db' => 'Baja', 'label' => 'Baja', 'color' => '#64748b', 'always' => false],
    ];

    $labels = [];
    $series = [];
    $colors = [];

    foreach ($palette as $item) {
        $value = $counts[$item['db']] ?? 0;
        if ($item['always'] || $value > 0) {
            $labels[] = $item['label'];
            $series[] = $value;
            $colors[] = $item['color'];
        }
    }

    return [
        'labels' => $labels,
        'series' => $series,
        'colors' => $colors,
        'total' => array_sum($series),
    ];
}

/**
 * Obtiene la serie comparativa de préstamos vs. devoluciones según el periodo seleccionado.
 *
 * @return array{
 *     subtitle: string,
 *     categories: list<string>,
 *     loans: list<int>,
 *     returns: list<int>
 * }
 */
function getCirculationFlowByRange(string $range = 'hoy'): array
{
    $bounds = resolveDashboardDateBounds($range);
    $normalized = $bounds['range'];
    $pdo = getDbConnection();
    $today = new DateTimeImmutable('today');

    if ($normalized === 'mes') {
        $monthStart = $today->modify('first day of this month')->format('Y-m-d');
        $monthEnd = $today->modify('last day of this month')->format('Y-m-d');

        $loansSql = 'SELECT LEAST(FLOOR((DAY(fecha_salida) - 1) / 7) + 1, 4) AS bucket, COUNT(*) AS total
                     FROM prestamos
                     WHERE fecha_salida BETWEEN :loan_start AND :loan_end
                     GROUP BY bucket';
        $loansStmt = $pdo->prepare($loansSql);
        $loansStmt->execute(['loan_start' => $monthStart, 'loan_end' => $monthEnd]);

        $returnsSql = 'SELECT LEAST(FLOOR((DAY(fecha_devolucion_real) - 1) / 7) + 1, 4) AS bucket, COUNT(*) AS total
                       FROM prestamos
                       WHERE fecha_devolucion_real IS NOT NULL
                         AND fecha_devolucion_real BETWEEN :return_start AND :return_end
                       GROUP BY bucket';
        $returnsStmt = $pdo->prepare($returnsSql);
        $returnsStmt->execute(['return_start' => $monthStart, 'return_end' => $monthEnd]);

        $loansByWeek = [];
        foreach ($loansStmt->fetchAll() as $row) {
            $loansByWeek[(int) $row['bucket']] = (int) $row['total'];
        }

        $returnsByWeek = [];
        foreach ($returnsStmt->fetchAll() as $row) {
            $returnsByWeek[(int) $row['bucket']] = (int) $row['total'];
        }

        $categories = ['Sem 1', 'Sem 2', 'Sem 3', 'Sem 4'];
        $loans = [];
        $returns = [];
        for ($week = 1; $week <= 4; $week++) {
            $loans[] = $loansByWeek[$week] ?? 0;
            $returns[] = $returnsByWeek[$week] ?? 0;
        }

        return [
            'subtitle' => 'Totales semanales acumulados (Este mes)',
            'categories' => $categories,
            'loans' => $loans,
            'returns' => $returns,
        ];
    }

    $daysCount = $normalized === 'semana' ? 7 : 5;
    $firstDay = $today->modify('-' . ($daysCount - 1) . ' days');
    $startDate = $firstDay->format('Y-m-d');
    $endDate = $today->format('Y-m-d');

    $loansSql = "SELECT DATE_FORMAT(fecha_salida, '%Y-%m-%d') AS day_key, COUNT(*) AS total
                 FROM prestamos
                 WHERE fecha_salida BETWEEN :loan_start AND :loan_end
                 GROUP BY day_key";
    $loansStmt = $pdo->prepare($loansSql);
    $loansStmt->execute(['loan_start' => $startDate, 'loan_end' => $endDate]);

    $returnsSql = "SELECT DATE_FORMAT(fecha_devolucion_real, '%Y-%m-%d') AS day_key, COUNT(*) AS total
                   FROM prestamos
                   WHERE fecha_devolucion_real IS NOT NULL
                     AND fecha_devolucion_real BETWEEN :return_start AND :return_end
                   GROUP BY day_key";
    $returnsStmt = $pdo->prepare($returnsSql);
    $returnsStmt->execute(['return_start' => $startDate, 'return_end' => $endDate]);

    $loansByDay = [];
    foreach ($loansStmt->fetchAll() as $row) {
        $loansByDay[(string) $row['day_key']] = (int) $row['total'];
    }

    $returnsByDay = [];
    foreach ($returnsStmt->fetchAll() as $row) {
        $returnsByDay[(string) $row['day_key']] = (int) $row['total'];
    }

    $weekdayNames = [
        1 => 'Lun',
        2 => 'Mar',
        3 => 'Mié',
        4 => 'Jue',
        5 => 'Vie',
        6 => 'Sáb',
        7 => 'Dom',
    ];

    $categories = [];
    $loans = [];
    $returns = [];

    for ($offset = 0; $offset < $daysCount; $offset++) {
        $date = $firstDay->modify('+' . $offset . ' days');
        $key = $date->format('Y-m-d');

        if ($normalized === 'semana') {
            $label = $weekdayNames[(int) $date->format('N')] ?? $date->format('d/m');
        } elseif ($offset === $daysCount - 1) {
            $label = 'Hoy';
        } elseif ($offset === $daysCount - 2) {
            $label = 'Ayer';
        } else {
            $label = $date->format('d/m');
        }

        $categories[] = $label;
        $loans[] = $loansByDay[$key] ?? 0;
        $returns[] = $returnsByDay[$key] ?? 0;
    }

    return [
        'subtitle' => $normalized === 'semana'
            ? 'Movimiento diario en mostrador (Últimos 7 días)'
            : 'Actividad reciente en mostrador (corte a Hoy)',
        'categories' => $categories,
        'loans' => $loans,
        'returns' => $returns,
    ];
}

/**
 * Obtiene el Top N de títulos más solicitados en préstamo histórico.
 *
 * @return array{
 *     categories: list<string>,
 *     full_titles: list<string>,
 *     counts: list<int>,
 *     has_data: bool
 * }
 */
function getTopRequestedBooks(int $limit = 5): array
{
    $rowLimit = max(1, $limit);
    $pdo = getDbConnection();

    $sql = 'SELECT
                l.id,
                l.titulo,
                a.nombre_autor,
                COUNT(p.id) AS loan_count
            FROM prestamos p
            INNER JOIN ejemplares e ON e.id = p.ejemplar_id
            INNER JOIN libros l ON l.id = e.libro_id
            INNER JOIN autores a ON a.id = l.autor_id
            GROUP BY l.id, l.titulo, a.nombre_autor
            ORDER BY loan_count DESC, l.titulo ASC
            LIMIT :row_limit';

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':row_limit', $rowLimit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    $categories = [];
    $fullTitles = [];
    $counts = [];

    foreach ($rows as $row) {
        $title = (string) $row['titulo'];
        $shortTitle = mb_strlen($title, 'UTF-8') > 32
            ? rtrim(mb_substr($title, 0, 31, 'UTF-8')) . '…'
            : $title;

        $categories[] = $shortTitle;
        $fullTitles[] = $title;
        $counts[] = (int) $row['loan_count'];
    }

    return [
        'categories' => $categories,
        'full_titles' => $fullTitles,
        'counts' => $counts,
        'has_data' => $counts !== [],
    ];
}
