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
 * Obtiene los indicadores clave de monitoreo operativo para la banda superior del dashboard.
 *
 * @param ?array{available_count?: int, total?: int, available_percent?: float} $collectionSummary
 * @return array{
 *     active_loans: int,
 *     new_loans_in_period: int,
 *     returns_in_period: int,
 *     available_copies: int,
 *     total_copies: int,
 *     available_percent: float,
 *     overdue_users: int,
 *     overdue_loans: int,
 *     due_today_loans: int,
 *     due_next_3_days: int,
 *     collected_fines: float,
 *     pending_fines: float,
 *     pending_fines_count: int,
 *     period_label: string
 * }
 */
function getDashboardKpis(string $range = 'hoy', ?array $collectionSummary = null): array
{
    $bounds = resolveDashboardDateBounds($range);
    $pdo = getDbConnection();

    $loansSql = "SELECT
                    SUM(CASE WHEN fecha_devolucion_real IS NULL THEN 1 ELSE 0 END) AS active_loans,
                    SUM(CASE WHEN fecha_salida BETWEEN :loan_start AND :loan_end THEN 1 ELSE 0 END) AS new_loans_in_period,
                    SUM(CASE WHEN fecha_devolucion_real IS NOT NULL AND fecha_devolucion_real BETWEEN :return_start AND :return_end THEN 1 ELSE 0 END) AS returns_in_period,
                    SUM(CASE WHEN fecha_devolucion_real IS NULL AND (estado_prestamo = 'Vencido' OR fecha_compromiso < CURDATE()) THEN 1 ELSE 0 END) AS overdue_loans,
                    SUM(CASE WHEN fecha_devolucion_real IS NULL AND fecha_compromiso = CURDATE() THEN 1 ELSE 0 END) AS due_today_loans,
                    SUM(CASE WHEN fecha_devolucion_real IS NULL AND fecha_compromiso > CURDATE() AND fecha_compromiso <= DATE_ADD(CURDATE(), INTERVAL 3 DAY) THEN 1 ELSE 0 END) AS due_next_3_days
                 FROM prestamos";

    $loansStmt = $pdo->prepare($loansSql);
    $loansStmt->execute([
        'loan_start' => $bounds['start_date'],
        'loan_end' => $bounds['end_date'],
        'return_start' => $bounds['start_date'],
        'return_end' => $bounds['end_date'],
    ]);
    $loansRow = $loansStmt->fetch() ?: [];

    // Reutiliza el resumen del acervo si ya fue consultado en la misma petición.
    if (
        is_array($collectionSummary)
        && isset($collectionSummary['available_count'], $collectionSummary['total'], $collectionSummary['available_percent'])
    ) {
        $totalCopies = (int) $collectionSummary['total'];
        $availableCopies = (int) $collectionSummary['available_count'];
        $availablePercent = (float) $collectionSummary['available_percent'];
    } else {
        $copiesSql = "SELECT
                        COUNT(*) AS total_copies,
                        SUM(CASE WHEN estado_disponibilidad = 'Disponible' THEN 1 ELSE 0 END) AS available_copies
                      FROM ejemplares";
        $copiesRow = $pdo->query($copiesSql)->fetch() ?: [];

        $totalCopies = (int) ($copiesRow['total_copies'] ?? 0);
        $availableCopies = (int) ($copiesRow['available_copies'] ?? 0);
        $availablePercent = $totalCopies > 0
            ? round(($availableCopies / $totalCopies) * 100, 1)
            : 0.0;
    }

    $delinquentSql = "SELECT COUNT(DISTINCT p.usuario_id) AS overdue_users
                      FROM prestamos p
                      LEFT JOIN multas m ON m.prestamo_id = p.id
                      WHERE (p.fecha_devolucion_real IS NULL AND (p.estado_prestamo = 'Vencido' OR p.fecha_compromiso < CURDATE()))
                         OR m.estado_pago = 'Pendiente'";
    $overdueUsers = (int) $pdo->query($delinquentSql)->fetchColumn();

    $finesSql = "SELECT
                    COALESCE(SUM(CASE WHEN estado_pago = 'Pagada' AND fecha_generacion BETWEEN :fines_start AND :fines_end THEN monto_total ELSE 0 END), 0.00) AS collected_fines,
                    COALESCE(SUM(CASE WHEN estado_pago = 'Pendiente' THEN monto_total ELSE 0 END), 0.00) AS pending_fines,
                    SUM(CASE WHEN estado_pago = 'Pendiente' THEN 1 ELSE 0 END) AS pending_fines_count
                 FROM multas";
    $finesStmt = $pdo->prepare($finesSql);
    $finesStmt->execute([
        'fines_start' => $bounds['start_date'],
        'fines_end' => $bounds['end_date'],
    ]);
    $finesRow = $finesStmt->fetch() ?: [];

    return [
        'active_loans' => (int) ($loansRow['active_loans'] ?? 0),
        'new_loans_in_period' => (int) ($loansRow['new_loans_in_period'] ?? 0),
        'returns_in_period' => (int) ($loansRow['returns_in_period'] ?? 0),
        'available_copies' => $availableCopies,
        'total_copies' => $totalCopies,
        'available_percent' => $availablePercent,
        'overdue_users' => $overdueUsers,
        'overdue_loans' => (int) ($loansRow['overdue_loans'] ?? 0),
        'due_today_loans' => (int) ($loansRow['due_today_loans'] ?? 0),
        'due_next_3_days' => (int) ($loansRow['due_next_3_days'] ?? 0),
        'collected_fines' => (float) ($finesRow['collected_fines'] ?? 0.0),
        'pending_fines' => (float) ($finesRow['pending_fines'] ?? 0.0),
        'pending_fines_count' => (int) ($finesRow['pending_fines_count'] ?? 0),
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
                $statusLabel = $daysUntilDue < 0
                    ? 'Vencido · ' . abs($daysUntilDue) . 'd'
                    : 'Vencido';
                $statusTone = 'error';
            } elseif ($daysUntilDue === 0) {
                $statusLabel = 'Vence hoy';
                $statusTone = 'warning';
            } elseif ($daysUntilDue === 1) {
                $statusLabel = 'Mañana';
                $statusTone = 'warning';
            } elseif ($daysUntilDue <= 3) {
                $statusLabel = 'En ' . $daysUntilDue . ' días';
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
 * Obtiene la distribución actual de ejemplares físicos y su salud de conservación en una sola lectura.
 *
 * @return array{
 *     labels: list<string>,
 *     series: list<int>,
 *     colors: list<string>,
 *     total: int,
 *     available_count: int,
 *     available_percent: float,
 *     damaged_count: int,
 *     conservation: list<array{label: string, count: int, percent: float, tone: string}>
 * }
 */
function getCollectionStatusDistribution(): array
{
    $pdo = getDbConnection();

    $sql = 'SELECT estado_disponibilidad, estado_conservacion, COUNT(*) AS total
            FROM ejemplares
            GROUP BY estado_disponibilidad, estado_conservacion';
    $rows = $pdo->query($sql)->fetchAll();

    $counts = [];
    $conservationCounts = [];
    foreach ($rows as $row) {
        $qty = (int) $row['total'];
        $availability = (string) $row['estado_disponibilidad'];
        $conservation = (string) $row['estado_conservacion'];

        $counts[$availability] = ($counts[$availability] ?? 0) + $qty;
        $conservationCounts[$conservation] = ($conservationCounts[$conservation] ?? 0) + $qty;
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

    $total = array_sum($series);
    $availableCount = $counts['Disponible'] ?? 0;
    $availablePercent = $total > 0 ? round(($availableCount / $total) * 100, 1) : 0.0;

    $conservationOrder = [
        ['db' => 'Excelente', 'tone' => 'success'],
        ['db' => 'Bueno', 'tone' => 'primary'],
        ['db' => 'Regular', 'tone' => 'warning'],
        ['db' => 'Dañado', 'tone' => 'error'],
    ];

    $conservationTotal = array_sum($conservationCounts);
    $conservation = [];
    foreach ($conservationOrder as $item) {
        $count = $conservationCounts[$item['db']] ?? 0;
        $conservation[] = [
            'label' => $item['db'],
            'count' => $count,
            'percent' => $conservationTotal > 0 ? round(($count / $conservationTotal) * 100, 1) : 0.0,
            'tone' => $item['tone'],
        ];
    }

    return [
        'labels' => $labels,
        'series' => $series,
        'colors' => $colors,
        'total' => $total,
        'available_count' => $availableCount,
        'available_percent' => $availablePercent,
        'damaged_count' => $conservationCounts['Dañado'] ?? 0,
        'conservation' => $conservation,
    ];
}

/**
 * Obtiene la serie comparativa de préstamos, devoluciones y retrasos según el periodo seleccionado.
 *
 * @return array{
 *     subtitle: string,
 *     categories: list<string>,
 *     loans: list<int>,
 *     returns: list<int>,
 *     overdue: list<int>,
 *     totals: array{loans: int, returns: int, overdue: int}
 * }
 */
function getCirculationFlowByRange(string $range = 'hoy'): array
{
    $bounds = resolveDashboardDateBounds($range);
    $normalized = $bounds['range'];
    $pdo = getDbConnection();
    $today = new DateTimeImmutable('today');
    $todayStr = $today->format('Y-m-d');

    if ($normalized === 'mes') {
        $startDate = $today->modify('first day of this month')->format('Y-m-d');
        $endDate = $today->modify('last day of this month')->format('Y-m-d');
    } else {
        $daysCount = $normalized === 'semana' ? 7 : 5;
        $firstDay = $today->modify('-' . ($daysCount - 1) . ' days');
        $startDate = $firstDay->format('Y-m-d');
        $endDate = $todayStr;
    }

    $sql = 'SELECT fecha_salida, fecha_compromiso, fecha_devolucion_real
            FROM prestamos
            WHERE (fecha_salida BETWEEN :loan_start AND :loan_end)
               OR (fecha_devolucion_real BETWEEN :return_start AND :return_end)
               OR (fecha_compromiso BETWEEN :overdue_start AND :overdue_end)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'loan_start' => $startDate,
        'loan_end' => $endDate,
        'return_start' => $startDate,
        'return_end' => $endDate,
        'overdue_start' => $startDate,
        'overdue_end' => $endDate,
    ]);
    $rows = $stmt->fetchAll();

    if ($normalized === 'mes') {
        $loansByWeek = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
        $returnsByWeek = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
        $overdueByWeek = [1 => 0, 2 => 0, 3 => 0, 4 => 0];

        $weekFromDate = static function (string $isoDate): int {
            $day = (int) substr($isoDate, 8, 2);
            return min(4, intdiv($day - 1, 7) + 1);
        };

        foreach ($rows as $row) {
            $loanDate = (string) $row['fecha_salida'];
            $dueDate = (string) $row['fecha_compromiso'];
            $returnDate = $row['fecha_devolucion_real'] !== null ? (string) $row['fecha_devolucion_real'] : null;

            if ($loanDate >= $startDate && $loanDate <= $endDate) {
                $loansByWeek[$weekFromDate($loanDate)]++;
            }
            if ($returnDate !== null && $returnDate >= $startDate && $returnDate <= $endDate) {
                $returnsByWeek[$weekFromDate($returnDate)]++;
            }
            if (
                $dueDate >= $startDate
                && $dueDate <= $endDate
                && (($returnDate !== null && $returnDate > $dueDate) || ($returnDate === null && $dueDate < $todayStr))
            ) {
                $overdueByWeek[$weekFromDate($dueDate)]++;
            }
        }

        $loans = array_values($loansByWeek);
        $returns = array_values($returnsByWeek);
        $overdue = array_values($overdueByWeek);

        return [
            'subtitle' => 'Totales semanales acumulados (Este mes)',
            'categories' => ['Sem 1', 'Sem 2', 'Sem 3', 'Sem 4'],
            'loans' => $loans,
            'returns' => $returns,
            'overdue' => $overdue,
            'totals' => [
                'loans' => array_sum($loans),
                'returns' => array_sum($returns),
                'overdue' => array_sum($overdue),
            ],
        ];
    }

    $loansByDay = [];
    $returnsByDay = [];
    $overdueByDay = [];

    foreach ($rows as $row) {
        $loanDate = (string) $row['fecha_salida'];
        $dueDate = (string) $row['fecha_compromiso'];
        $returnDate = $row['fecha_devolucion_real'] !== null ? (string) $row['fecha_devolucion_real'] : null;

        if ($loanDate >= $startDate && $loanDate <= $endDate) {
            $loansByDay[$loanDate] = ($loansByDay[$loanDate] ?? 0) + 1;
        }
        if ($returnDate !== null && $returnDate >= $startDate && $returnDate <= $endDate) {
            $returnsByDay[$returnDate] = ($returnsByDay[$returnDate] ?? 0) + 1;
        }
        if (
            $dueDate >= $startDate
            && $dueDate <= $endDate
            && (($returnDate !== null && $returnDate > $dueDate) || ($returnDate === null && $dueDate < $todayStr))
        ) {
            $overdueByDay[$dueDate] = ($overdueByDay[$dueDate] ?? 0) + 1;
        }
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
    $overdue = [];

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
        $overdue[] = $overdueByDay[$key] ?? 0;
    }

    return [
        'subtitle' => $normalized === 'semana'
            ? 'Movimiento diario en mostrador (Últimos 7 días)'
            : 'Actividad reciente en mostrador (corte a Hoy)',
        'categories' => $categories,
        'loans' => $loans,
        'returns' => $returns,
        'overdue' => $overdue,
        'totals' => [
            'loans' => array_sum($loans),
            'returns' => array_sum($returns),
            'overdue' => array_sum($overdue),
        ],
    ];
}

/**
 * Obtiene las categorías temáticas con mayor volumen de préstamos y su actividad vigente.
 *
 * @return array{
 *     categories: list<string>,
 *     full_names: list<string>,
 *     loan_counts: list<int>,
 *     active_counts: list<int>,
 *     has_data: bool
 * }
 */
function getCategoryDemand(int $limit = 6): array
{
    $rowLimit = max(1, $limit);
    $pdo = getDbConnection();

    $sql = 'SELECT
                c.id,
                c.nombre_categoria,
                COUNT(p.id) AS loan_count,
                SUM(CASE WHEN p.fecha_devolucion_real IS NULL THEN 1 ELSE 0 END) AS active_count
            FROM prestamos p
            INNER JOIN ejemplares e ON e.id = p.ejemplar_id
            INNER JOIN libros l ON l.id = e.libro_id
            INNER JOIN categorias c ON c.id = l.categoria_id
            GROUP BY c.id, c.nombre_categoria
            ORDER BY loan_count DESC, c.nombre_categoria ASC
            LIMIT :row_limit';

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':row_limit', $rowLimit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    $categories = [];
    $fullNames = [];
    $loanCounts = [];
    $activeCounts = [];

    foreach ($rows as $row) {
        $name = (string) $row['nombre_categoria'];
        $shortName = mb_strlen($name, 'UTF-8') > 24
            ? rtrim(mb_substr($name, 0, 23, 'UTF-8')) . '…'
            : $name;

        $categories[] = $shortName;
        $fullNames[] = $name;
        $loanCounts[] = (int) $row['loan_count'];
        $activeCounts[] = (int) $row['active_count'];
    }

    return [
        'categories' => $categories,
        'full_names' => $fullNames,
        'loan_counts' => $loanCounts,
        'active_counts' => $activeCounts,
        'has_data' => $loanCounts !== [],
    ];
}
