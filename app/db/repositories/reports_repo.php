<?php
declare(strict_types=1);

require_once __DIR__ . '/../connection.php';

/**
 * Resuelve el rango de fechas de reportes a partir de un preset o fechas personalizadas.
 *
 * @return array{preset: string, from: string, to: string, label: string}
 */
function resolveReportDateRange(string $preset, ?string $rawFrom = null, ?string $rawTo = null): array
{
    $today = new DateTimeImmutable('today');
    $validPresets = ['30d', '90d', '6m', 'year', 'custom'];
    $normalizedPreset = in_array($preset, $validPresets, true) ? $preset : '6m';

    $parseIsoDate = static function (?string $value): ?DateTimeImmutable {
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }
        $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $trimmed);
        return ($parsed !== false && $parsed->format('Y-m-d') === $trimmed) ? $parsed : null;
    };

    $fromDate = $parseIsoDate($rawFrom);
    $toDate = $parseIsoDate($rawTo);

    if ($fromDate !== null && $toDate !== null) {
        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        return [
            'preset' => 'custom',
            'from' => $fromDate->format('Y-m-d'),
            'to' => $toDate->format('Y-m-d'),
            'label' => $fromDate->format('d/m/Y') . ' – ' . $toDate->format('d/m/Y'),
        ];
    }

    if ($normalizedPreset === '30d') {
        $start = $today->modify('-29 days');
        $label = 'Últimos 30 días';
    } elseif ($normalizedPreset === '90d') {
        $start = $today->modify('-89 days');
        $label = 'Últimos 90 días';
    } elseif ($normalizedPreset === 'year') {
        $start = new DateTimeImmutable($today->format('Y') . '-01-01');
        $label = 'Este año (' . $today->format('Y') . ')';
    } else {
        $normalizedPreset = '6m';
        $start = $today->modify('-6 months');
        $label = 'Últimos 6 meses';
    }

    return [
        'preset' => $normalizedPreset,
        'from' => $start->format('Y-m-d'),
        'to' => $today->format('Y-m-d'),
        'label' => $label,
    ];
}

/**
 * Trunca una etiqueta de texto para mantener legibilidad en ejes de gráficas.
 */
function truncateReportLabel(string $text, int $maxLength = 28): string
{
    if (mb_strlen($text, 'UTF-8') <= $maxLength) {
        return $text;
    }

    return rtrim(mb_substr($text, 0, $maxLength - 1, 'UTF-8')) . '…';
}

/**
 * Formatea una clave 'YYYY-MM' a etiqueta corta en español (ej. 'Nov 2026').
 */
function formatSpanishMonthLabel(string $monthKey): string
{
    $months = [
        '01' => 'Ene',
        '02' => 'Feb',
        '03' => 'Mar',
        '04' => 'Abr',
        '05' => 'May',
        '06' => 'Jun',
        '07' => 'Jul',
        '08' => 'Ago',
        '09' => 'Sep',
        '10' => 'Oct',
        '11' => 'Nov',
        '12' => 'Dic',
    ];

    $parts = explode('-', $monthKey);
    if (count($parts) !== 2) {
        return $monthKey;
    }

    $monthName = $months[$parts[1]] ?? $parts[1];
    return $monthName . ' ' . $parts[0];
}

/**
 * Reporte 1: Circulación, demanda por título y saturación del acervo.
 *
 * @return array<string, mixed>
 */
function getCirculationDemandReport(string $startDate, string $endDate): array
{
    $pdo = getDbConnection();

    $totalCatalogTitles = (int) $pdo->query('SELECT COUNT(*) FROM libros')->fetchColumn();
    $totalCatalogCopies = (int) $pdo->query('SELECT COUNT(*) FROM ejemplares')->fetchColumn();

    // Se agregan copias y préstamos en subconsultas separadas para evitar producto cartesiano.
    $booksSql = "SELECT
                    l.id,
                    l.titulo,
                    a.nombre_autor,
                    c.nombre_categoria,
                    ls.loan_count,
                    ls.active_count,
                    COALESCE(cs.total_copies, 0) AS total_copies,
                    COALESCE(cs.available_copies, 0) AS available_copies
                 FROM libros l
                 INNER JOIN autores a ON a.id = l.autor_id
                 INNER JOIN categorias c ON c.id = l.categoria_id
                 INNER JOIN (
                    SELECT
                        e.libro_id,
                        COUNT(p.id) AS loan_count,
                        SUM(CASE WHEN p.fecha_devolucion_real IS NULL THEN 1 ELSE 0 END) AS active_count
                    FROM prestamos p
                    INNER JOIN ejemplares e ON e.id = p.ejemplar_id
                    WHERE p.fecha_salida BETWEEN :loan_start AND :loan_end
                    GROUP BY e.libro_id
                 ) ls ON ls.libro_id = l.id
                 LEFT JOIN (
                    SELECT
                        libro_id,
                        COUNT(*) AS total_copies,
                        SUM(CASE WHEN estado_disponibilidad = 'Disponible' THEN 1 ELSE 0 END) AS available_copies
                    FROM ejemplares
                    GROUP BY libro_id
                 ) cs ON cs.libro_id = l.id
                 ORDER BY ls.loan_count DESC, ls.active_count DESC, l.titulo ASC";
    $booksStmt = $pdo->prepare($booksSql);
    $booksStmt->execute([
        'loan_start' => $startDate,
        'loan_end' => $endDate,
    ]);
    $allBookRows = $booksStmt->fetchAll();

    // Se calculan los totales del periodo y la categoría líder a partir de las obras consultadas.
    $totalLoans = 0;
    $categoryCounts = [];
    foreach ($allBookRows as $row) {
        $loans = (int) $row['loan_count'];
        $category = (string) $row['nombre_categoria'];
        $totalLoans += $loans;
        $categoryCounts[$category] = ($categoryCounts[$category] ?? 0) + $loans;
    }

    $activeTitles = count($allBookRows);
    $rotationRate = $totalCatalogCopies > 0
        ? round($totalLoans / $totalCatalogCopies, 2)
        : 0.0;

    $topCategoryName = 'Sin movimientos';
    $topCategoryCount = 0;
    if ($categoryCounts !== []) {
        $categoryItems = [];
        foreach ($categoryCounts as $catName => $catCount) {
            $categoryItems[] = ['name' => $catName, 'count' => $catCount];
        }
        usort(
            $categoryItems,
            static function (array $a, array $b): int {
                if ($a['count'] !== $b['count']) {
                    return $b['count'] <=> $a['count'];
                }
                return strcasecmp($a['name'], $b['name']);
            }
        );
        $topCategoryName = $categoryItems[0]['name'];
        $topCategoryCount = $categoryItems[0]['count'];
    }

    $bookRows = array_slice($allBookRows, 0, 25);

    $chartCategories = [];
    $chartFullLabels = [];
    $chartLoans = [];
    $chartAvailable = [];
    $saturatedCount = 0;

    $tableRows = [];
    $csvRows = [];

    foreach ($bookRows as $index => $row) {
        $title = (string) $row['titulo'];
        $author = (string) $row['nombre_autor'];
        $category = (string) $row['nombre_categoria'];
        $loanCount = (int) $row['loan_count'];
        $activeCount = (int) $row['active_count'];
        $totalCopies = (int) $row['total_copies'];
        $availableCopies = (int) $row['available_copies'];
        $bookRotation = $totalCopies > 0 ? round($loanCount / $totalCopies, 2) : 0.0;

        if ($loanCount >= 3 && $availableCopies <= 1) {
            $diagnostic = 'Saturado';
            $diagnosticTone = 'error';
            $saturatedCount++;
        } elseif ($bookRotation >= 1.5) {
            $diagnostic = 'Alta demanda';
            $diagnosticTone = 'warning';
        } else {
            $diagnostic = 'Estable';
            $diagnosticTone = 'success';
        }

        if ($index < 8) {
            $chartCategories[] = truncateReportLabel($title, 28);
            $chartFullLabels[] = $title . ' (' . $category . ')';
            $chartLoans[] = $loanCount;
            $chartAvailable[] = $availableCopies;
        }

        $tableRows[] = [
            'primary' => $title,
            'secondary' => $author,
            'category' => $category,
            'loans' => $loanCount,
            'active' => $activeCount,
            'availability' => $availableCopies . ' / ' . $totalCopies,
            'rotation' => number_format($bookRotation, 2) . 'x',
            'status_label' => $diagnostic,
            'status_tone' => $diagnosticTone,
        ];

        $csvRows[] = [
            $title,
            $author,
            $category,
            $loanCount,
            $activeCount,
            $availableCopies,
            $totalCopies,
            number_format($bookRotation, 2),
            $diagnostic,
        ];
    }

    return [
        'kpis' => [
            [
                'label' => 'Total Préstamos',
                'value' => number_format($totalLoans),
                'meta' => 'Salidas registradas en periodo',
                'tone' => 'primary',
                'icon' => 'menu_book',
            ],
            [
                'label' => 'Títulos con Movimiento',
                'value' => number_format($activeTitles),
                'meta' => 'de ' . number_format($totalCatalogTitles) . ' en catálogo',
                'tone' => 'secondary',
                'icon' => 'library_books',
            ],
            [
                'label' => 'Categoría Líder',
                'value' => truncateReportLabel($topCategoryName, 20),
                'meta' => $topCategoryCount > 0 ? number_format($topCategoryCount) . ' préstamos' : 'Sin préstamos',
                'tone' => 'success',
                'icon' => 'category',
            ],
            [
                'label' => 'Tasa de Rotación',
                'value' => number_format($rotationRate, 2) . 'x',
                'meta' => 'Préstamos por ejemplar físico',
                'tone' => $saturatedCount > 0 ? 'warning' : 'primary',
                'icon' => 'autorenew',
            ],
        ],
        'chart' => [
            'type' => 'grouped_bar_horizontal',
            'title' => 'Top Títulos Demandados vs. Ejemplares Disponibles',
            'subtitle' => 'Comparativa directa para detectar obras saturadas que requieren nuevas copias',
            'insight' => $saturatedCount > 0
                ? $saturatedCount . ' título(s) en riesgo de saturación (≤1 copia libre)'
                : 'Cobertura estable en los títulos más solicitados',
            'has_data' => $chartCategories !== [],
            'categories' => $chartCategories,
            'full_labels' => $chartFullLabels,
            'colors' => ['#1e3a8a', '#15803d'],
            'series' => [
                ['name' => 'Préstamos en periodo', 'data' => $chartLoans],
                ['name' => 'Ejemplares disponibles', 'data' => $chartAvailable],
            ],
        ],
        'table' => [
            'title' => 'Detalle de Demanda y Rotación por Obra',
            'subtitle' => 'Top 25 títulos con mayor circulación en el rango seleccionado',
            'columns' => [
                ['key' => 'title', 'label' => 'Obra / Autor', 'align' => 'left'],
                ['key' => 'category', 'label' => 'Categoría', 'align' => 'left'],
                ['key' => 'loans', 'label' => 'Préstamos', 'align' => 'right'],
                ['key' => 'active', 'label' => 'Activos', 'align' => 'right'],
                ['key' => 'availability', 'label' => 'Disponibles', 'align' => 'right'],
                ['key' => 'rotation', 'label' => 'Rotación', 'align' => 'right'],
                ['key' => 'status', 'label' => 'Diagnóstico', 'align' => 'left'],
            ],
            'rows' => $tableRows,
        ],
        'csv' => [
            'filename' => 'reporte_circulacion_' . $startDate . '_' . $endDate . '.csv',
            'headers' => ['Título', 'Autor', 'Categoría', 'Préstamos', 'Activos', 'Disponibles', 'Total Copias', 'Rotación', 'Diagnóstico'],
            'rows' => $csvRows,
        ],
    ];
}

/**
 * Reporte 2: Morosidad y recuperación financiera de multas.
 *
 * @return array<string, mixed>
 */
function getDelinquencyFinancialReport(string $startDate, string $endDate): array
{
    $pdo = getDbConnection();

    $monthlySql = "SELECT
                        DATE_FORMAT(fecha_generacion, '%Y-%m') AS month_key,
                        COUNT(*) AS total_count,
                        SUM(CASE WHEN estado_pago = 'Pendiente' THEN 1 ELSE 0 END) AS pending_count,
                        COALESCE(SUM(dias_retraso), 0) AS total_delay_days,
                        COALESCE(SUM(CASE WHEN estado_pago = 'Pagada' THEN monto_total ELSE 0 END), 0.00) AS paid_amount,
                        COALESCE(SUM(CASE WHEN estado_pago = 'Pendiente' THEN monto_total ELSE 0 END), 0.00) AS pending_amount,
                        COALESCE(SUM(CASE WHEN estado_pago = 'Condonada' THEN monto_total ELSE 0 END), 0.00) AS waived_amount,
                        COALESCE(SUM(monto_total), 0.00) AS total_amount
                   FROM multas
                   WHERE fecha_generacion BETWEEN :mon_start AND :mon_end
                   GROUP BY month_key
                   ORDER BY month_key ASC";
    $monthlyStmt = $pdo->prepare($monthlySql);
    $monthlyStmt->execute([
        'mon_start' => $startDate,
        'mon_end' => $endDate,
    ]);
    $monthlyRows = $monthlyStmt->fetchAll();

    $usersSql = "SELECT
                    u.id,
                    u.matricula_num_emp,
                    u.nombre_completo,
                    t.nombre_tipo,
                    COUNT(m.id) AS fine_count,
                    ROUND(AVG(m.dias_retraso), 1) AS avg_delay_days,
                    COALESCE(SUM(CASE WHEN m.estado_pago = 'Pagada' THEN m.monto_total ELSE 0 END), 0.00) AS paid_amount,
                    COALESCE(SUM(CASE WHEN m.estado_pago = 'Condonada' THEN m.monto_total ELSE 0 END), 0.00) AS waived_amount,
                    COALESCE(SUM(CASE WHEN m.estado_pago = 'Pendiente' THEN m.monto_total ELSE 0 END), 0.00) AS pending_amount,
                    COALESCE(SUM(m.monto_total), 0.00) AS total_amount
                 FROM multas m
                 INNER JOIN prestamos p ON p.id = m.prestamo_id
                 INNER JOIN usuarios u ON u.id = p.usuario_id
                 INNER JOIN tipos_usuario t ON t.id = u.tipo_id
                 WHERE m.fecha_generacion BETWEEN :usr_start AND :usr_end
                 GROUP BY u.id, u.matricula_num_emp, u.nombre_completo, t.nombre_tipo
                 ORDER BY pending_amount DESC, total_amount DESC, u.nombre_completo ASC
                 LIMIT 30";
    $usersStmt = $pdo->prepare($usersSql);
    $usersStmt->execute([
        'usr_start' => $startDate,
        'usr_end' => $endDate,
    ]);
    $userRows = $usersStmt->fetchAll();

    $totalCount = 0;
    $totalAmount = 0.0;
    $paidAmount = 0.0;
    $pendingAmount = 0.0;
    $pendingCount = 0;
    $waivedAmount = 0.0;
    $totalDelayDays = 0;

    $categories = [];
    $paidSeries = [];
    $pendingSeries = [];
    $waivedSeries = [];
    $recoverySeries = [];

    foreach ($monthlyRows as $row) {
        $mTotal = (float) $row['total_amount'];
        $mPaid = (float) $row['paid_amount'];
        $mPending = (float) $row['pending_amount'];
        $mWaived = (float) $row['waived_amount'];
        $mRecovery = $mTotal > 0 ? round(($mPaid / $mTotal) * 100, 1) : 0.0;

        $totalCount += (int) $row['total_count'];
        $totalAmount += $mTotal;
        $paidAmount += $mPaid;
        $pendingAmount += $mPending;
        $pendingCount += (int) $row['pending_count'];
        $waivedAmount += $mWaived;
        $totalDelayDays += (int) $row['total_delay_days'];

        $categories[] = formatSpanishMonthLabel((string) $row['month_key']);
        $paidSeries[] = round($mPaid, 2);
        $pendingSeries[] = round($mPending, 2);
        $waivedSeries[] = round($mWaived, 2);
        $recoverySeries[] = $mRecovery;
    }

    $avgDelayDays = $totalCount > 0 ? round($totalDelayDays / $totalCount, 1) : 0.0;
    $recoveryRate = $totalAmount > 0 ? round(($paidAmount / $totalAmount) * 100, 1) : 0.0;

    $tableRows = [];
    $csvRows = [];

    foreach ($userRows as $row) {
        $uPending = (float) $row['pending_amount'];
        $uPaid = (float) $row['paid_amount'];
        $uWaived = (float) $row['waived_amount'];
        $uAvgDelay = (float) $row['avg_delay_days'];
        $hasDebt = $uPending > 0.0;

        $tableRows[] = [
            'primary' => (string) $row['nombre_completo'],
            'secondary' => (string) $row['matricula_num_emp'],
            'user_type' => (string) $row['nombre_tipo'],
            'fine_count' => (int) $row['fine_count'],
            'avg_delay' => number_format($uAvgDelay, 1) . ' d',
            'paid' => '$' . number_format($uPaid, 2),
            'waived' => '$' . number_format($uWaived, 2),
            'pending' => '$' . number_format($uPending, 2),
            'status_label' => $hasDebt ? 'Con adeudo' : 'Liquidado',
            'status_tone' => $hasDebt ? 'error' : 'success',
        ];

        $csvRows[] = [
            (string) $row['nombre_completo'],
            (string) $row['matricula_num_emp'],
            (string) $row['nombre_tipo'],
            (int) $row['fine_count'],
            number_format($uAvgDelay, 1),
            number_format($uPaid, 2, '.', ''),
            number_format($uWaived, 2, '.', ''),
            number_format($uPending, 2, '.', ''),
            $hasDebt ? 'Con adeudo' : 'Liquidado',
        ];
    }

    return [
        'kpis' => [
            [
                'label' => 'Total Generado',
                'value' => '$' . number_format($totalAmount, 2),
                'meta' => number_format($totalCount) . ' multa(s) · $' . number_format(FINE_RATE_PER_DAY, 0) . '/día',
                'tone' => 'primary',
                'icon' => 'receipt_long',
            ],
            [
                'label' => 'Monto Recaudado',
                'value' => '$' . number_format($paidAmount, 2),
                'meta' => number_format($recoveryRate, 1) . '% tasa de recuperación',
                'tone' => 'success',
                'icon' => 'payments',
            ],
            [
                'label' => 'Saldo Pendiente',
                'value' => '$' . number_format($pendingAmount, 2),
                'meta' => number_format($pendingCount) . ' multa(s) por cobrar',
                'tone' => $pendingAmount > 0 ? 'error' : 'success',
                'icon' => 'account_balance_wallet',
            ],
            [
                'label' => 'Monto Condonado',
                'value' => '$' . number_format($waivedAmount, 2),
                'meta' => 'Retraso promedio: ' . number_format($avgDelayDays, 1) . ' días',
                'tone' => 'warning',
                'icon' => 'handshake',
            ],
        ],
        'chart' => [
            'type' => 'stacked_combo_currency',
            'title' => 'Evolución Mensual de Multas y Tasa de Recuperación',
            'subtitle' => 'Comparativa de montos cobrados, pendientes y condonados (MXN) frente al porcentaje recuperado',
            'insight' => 'Recuperación global: ' . number_format($recoveryRate, 1) . '% en el periodo',
            'has_data' => $categories !== [],
            'categories' => $categories,
            'colors' => ['#15803d', '#b91c1c', '#64748b', '#1e3a8a'],
            'series' => [
                ['name' => 'Pagadas (MXN)', 'type' => 'column', 'data' => $paidSeries],
                ['name' => 'Pendientes (MXN)', 'type' => 'column', 'data' => $pendingSeries],
                ['name' => 'Condonadas (MXN)', 'type' => 'column', 'data' => $waivedSeries],
                ['name' => '% Recuperación', 'type' => 'line', 'data' => $recoverySeries],
            ],
        ],
        'table' => [
            'title' => 'Resumen de Sanciones por Usuario',
            'subtitle' => 'Usuarios ordenados por saldo pendiente y monto total generado en el periodo',
            'columns' => [
                ['key' => 'user', 'label' => 'Usuario / Matrícula', 'align' => 'left'],
                ['key' => 'user_type', 'label' => 'Perfil', 'align' => 'left'],
                ['key' => 'fine_count', 'label' => 'Multas', 'align' => 'right'],
                ['key' => 'avg_delay', 'label' => 'Retraso prom.', 'align' => 'right'],
                ['key' => 'paid', 'label' => 'Pagado', 'align' => 'right'],
                ['key' => 'waived', 'label' => 'Condonado', 'align' => 'right'],
                ['key' => 'pending', 'label' => 'Pendiente', 'align' => 'right'],
                ['key' => 'status', 'label' => 'Estado', 'align' => 'left'],
            ],
            'rows' => $tableRows,
        ],
        'csv' => [
            'filename' => 'reporte_morosidad_' . $startDate . '_' . $endDate . '.csv',
            'headers' => ['Usuario', 'Matrícula / No. Emp', 'Tipo', 'Multas', 'Retraso Promedio (d)', 'Pagado (MXN)', 'Condonado (MXN)', 'Pendiente (MXN)', 'Estado'],
            'rows' => $csvRows,
        ],
    ];
}

/**
 * Reporte 3: Salud física, conservación y rotación del inventario.
 *
 * @return array<string, mixed>
 */
function getInventoryHealthReport(string $startDate, string $endDate): array
{
    $pdo = getDbConnection();

    $summarySql = "SELECT
                        COUNT(*) AS total_copies,
                        COUNT(DISTINCT libro_id) AS distinct_titles,
                        SUM(CASE WHEN estado_disponibilidad = 'Disponible' THEN 1 ELSE 0 END) AS available_copies,
                        SUM(CASE WHEN estado_disponibilidad = 'En Mantenimiento' THEN 1 ELSE 0 END) AS maintenance_copies,
                        SUM(CASE WHEN estado_disponibilidad = 'Baja' THEN 1 ELSE 0 END) AS retired_copies,
                        SUM(CASE WHEN estado_conservacion = 'Dañado' THEN 1 ELSE 0 END) AS damaged_copies
                   FROM ejemplares";
    $summaryRow = $pdo->query($summarySql)->fetch() ?: [];

    $usedCopiesSql = 'SELECT COUNT(DISTINCT ejemplar_id)
                      FROM prestamos
                      WHERE fecha_salida BETWEEN :st_start AND :st_end';
    $usedCopiesStmt = $pdo->prepare($usedCopiesSql);
    $usedCopiesStmt->execute([
        'st_start' => $startDate,
        'st_end' => $endDate,
    ]);
    $usedCopiesInPeriod = (int) $usedCopiesStmt->fetchColumn();
    $totalCopies = (int) ($summaryRow['total_copies'] ?? 0);
    $stagnantCount = max(0, $totalCopies - $usedCopiesInPeriod);

    $catSql = "SELECT
                    c.nombre_categoria,
                    COUNT(e.id) AS total_copies,
                    SUM(CASE WHEN e.estado_conservacion = 'Excelente' THEN 1 ELSE 0 END) AS excelente_count,
                    SUM(CASE WHEN e.estado_conservacion = 'Bueno' THEN 1 ELSE 0 END) AS bueno_count,
                    SUM(CASE WHEN e.estado_conservacion = 'Regular' THEN 1 ELSE 0 END) AS regular_count,
                    SUM(CASE WHEN e.estado_conservacion = 'Dañado' THEN 1 ELSE 0 END) AS danado_count
               FROM categorias c
               INNER JOIN libros l ON l.categoria_id = c.id
               INNER JOIN ejemplares e ON e.libro_id = l.id
               GROUP BY c.id, c.nombre_categoria
               ORDER BY total_copies DESC, c.nombre_categoria ASC";
    $catRows = $pdo->query($catSql)->fetchAll();

    $detailSql = "SELECT
                    e.id,
                    e.codigo_inventario,
                    e.ubicacion_estante,
                    e.estado_conservacion,
                    e.estado_disponibilidad,
                    l.titulo,
                    c.nombre_categoria,
                    la.last_loan_date,
                    COALESCE(la.loans_in_period, 0) AS loans_in_period
                  FROM ejemplares e
                  INNER JOIN libros l ON l.id = e.libro_id
                  INNER JOIN categorias c ON c.id = l.categoria_id
                  LEFT JOIN (
                      SELECT
                          ejemplar_id,
                          MAX(fecha_salida) AS last_loan_date,
                          SUM(CASE WHEN fecha_salida BETWEEN :p_start AND :p_end THEN 1 ELSE 0 END) AS loans_in_period
                      FROM prestamos
                      GROUP BY ejemplar_id
                  ) la ON la.ejemplar_id = e.id
                  ORDER BY
                    CASE e.estado_conservacion
                        WHEN 'Dañado' THEN 1
                        WHEN 'Regular' THEN 2
                        WHEN 'Bueno' THEN 3
                        ELSE 4
                    END ASC,
                    CASE e.estado_disponibilidad
                        WHEN 'En Mantenimiento' THEN 1
                        WHEN 'Baja' THEN 2
                        ELSE 3
                    END ASC,
                    loans_in_period ASC,
                    e.codigo_inventario ASC
                  LIMIT 40";
    $detailStmt = $pdo->prepare($detailSql);
    $detailStmt->execute([
        'p_start' => $startDate,
        'p_end' => $endDate,
    ]);
    $detailRows = $detailStmt->fetchAll();

    $distinctTitles = (int) ($summaryRow['distinct_titles'] ?? 0);
    $availableCopies = (int) ($summaryRow['available_copies'] ?? 0);
    $maintenanceCopies = (int) ($summaryRow['maintenance_copies'] ?? 0);
    $damagedCopies = (int) ($summaryRow['damaged_copies'] ?? 0);
    $availablePercent = $totalCopies > 0 ? round(($availableCopies / $totalCopies) * 100, 1) : 0.0;

    $chartCategories = [];
    $chartFullLabels = [];
    $excelenteSeries = [];
    $buenoSeries = [];
    $regularSeries = [];
    $danadoSeries = [];

    foreach ($catRows as $row) {
        $catName = (string) $row['nombre_categoria'];
        $chartCategories[] = truncateReportLabel($catName, 24);
        $chartFullLabels[] = $catName . ' (' . (int) $row['total_copies'] . ' ejemplares)';
        $excelenteSeries[] = (int) $row['excelente_count'];
        $buenoSeries[] = (int) $row['bueno_count'];
        $regularSeries[] = (int) $row['regular_count'];
        $danadoSeries[] = (int) $row['danado_count'];
    }

    $conservationTone = static fn (string $state): string => match ($state) {
        'Excelente' => 'success',
        'Bueno' => 'primary',
        'Regular' => 'warning',
        default => 'error',
    };

    $availabilityTone = static fn (string $state): string => match ($state) {
        'Disponible' => 'success',
        'Prestado' => 'primary',
        'En Mantenimiento' => 'warning',
        default => 'error',
    };

    $tableRows = [];
    $csvRows = [];

    foreach ($detailRows as $row) {
        $conservation = (string) $row['estado_conservacion'];
        $availability = (string) $row['estado_disponibilidad'];
        $lastLoanRaw = $row['last_loan_date'];
        $lastLoanDisplay = $lastLoanRaw !== null ? date('d/m/Y', (int) strtotime((string) $lastLoanRaw)) : 'Sin registro';
        $loansInPeriod = (int) $row['loans_in_period'];

        $tableRows[] = [
            'primary' => (string) $row['codigo_inventario'],
            'secondary' => (string) $row['ubicacion_estante'],
            'book_title' => (string) $row['titulo'],
            'category' => (string) $row['nombre_categoria'],
            'conservation_label' => $conservation,
            'conservation_tone' => $conservationTone($conservation),
            'availability_label' => $availability,
            'availability_tone' => $availabilityTone($availability),
            'last_loan' => $lastLoanDisplay,
            'loans_in_period' => $loansInPeriod,
        ];

        $csvRows[] = [
            (string) $row['codigo_inventario'],
            (string) $row['ubicacion_estante'],
            (string) $row['titulo'],
            (string) $row['nombre_categoria'],
            $conservation,
            $availability,
            $lastLoanDisplay,
            $loansInPeriod,
        ];
    }

    return [
        'kpis' => [
            [
                'label' => 'Total Ejemplares',
                'value' => number_format($totalCopies),
                'meta' => 'en ' . number_format($distinctTitles) . ' títulos registrados',
                'tone' => 'primary',
                'icon' => 'inventory_2',
            ],
            [
                'label' => 'Disponibles en Estante',
                'value' => number_format($availableCopies),
                'meta' => number_format($availablePercent, 1) . '% del acervo físico',
                'tone' => 'success',
                'icon' => 'check_circle',
            ],
            [
                'label' => 'Dañados / Mantenimiento',
                'value' => number_format($damagedCopies) . ' / ' . number_format($maintenanceCopies),
                'meta' => 'Prioridad de restauración o baja',
                'tone' => $damagedCopies > 0 ? 'error' : 'warning',
                'icon' => 'build',
            ],
            [
                'label' => 'Sin Rotación en Periodo',
                'value' => number_format($stagnantCount),
                'meta' => 'Copias sin salidas en rango',
                'tone' => 'warning',
                'icon' => 'hourglass_empty',
            ],
        ],
        'chart' => [
            'type' => 'stacked_bar_horizontal',
            'title' => 'Salud Física del Acervo por Categoría',
            'subtitle' => 'Distribución de ejemplares según su estado de conservación para planificar reposiciones',
            'insight' => number_format($damagedCopies) . ' ejemplar(es) en estado Dañado en todo el catálogo',
            'has_data' => $chartCategories !== [],
            'categories' => $chartCategories,
            'full_labels' => $chartFullLabels,
            'colors' => ['#15803d', '#1e3a8a', '#b45309', '#b91c1c'],
            'series' => [
                ['name' => 'Excelente', 'data' => $excelenteSeries],
                ['name' => 'Bueno', 'data' => $buenoSeries],
                ['name' => 'Regular', 'data' => $regularSeries],
                ['name' => 'Dañado', 'data' => $danadoSeries],
            ],
        ],
        'table' => [
            'title' => 'Auditoría Prioritaria de Ejemplares',
            'subtitle' => 'Top 40 ejemplares ordenados por deterioro físico, mantenimiento y menor rotación',
            'columns' => [
                ['key' => 'code', 'label' => 'Código / Estante', 'align' => 'left'],
                ['key' => 'book', 'label' => 'Obra / Categoría', 'align' => 'left'],
                ['key' => 'conservation', 'label' => 'Conservación', 'align' => 'left'],
                ['key' => 'availability', 'label' => 'Disponibilidad', 'align' => 'left'],
                ['key' => 'last_loan', 'label' => 'Último préstamo', 'align' => 'right'],
                ['key' => 'loans_in_period', 'label' => 'Salidas periodo', 'align' => 'right'],
            ],
            'rows' => $tableRows,
        ],
        'csv' => [
            'filename' => 'reporte_salud_acervo_' . $startDate . '_' . $endDate . '.csv',
            'headers' => ['Código Inventario', 'Estante', 'Título', 'Categoría', 'Conservación', 'Disponibilidad', 'Último Préstamo', 'Salidas en Periodo'],
            'rows' => $csvRows,
        ],
    ];
}

/**
 * Reporte 4: Actividad operativa por perfil de usuario y carga por bibliotecario.
 *
 * @return array<string, mixed>
 */
function getOperationsActivityReport(string $startDate, string $endDate): array
{
    $pdo = getDbConnection();

    $profileSql = 'SELECT
                        t.id,
                        t.nombre_tipo,
                        COUNT(p.id) AS loans_count,
                        SUM(
                            CASE
                                WHEN p.id IS NOT NULL AND (
                                    (p.fecha_devolucion_real IS NOT NULL AND p.fecha_devolucion_real > p.fecha_compromiso)
                                    OR (p.fecha_devolucion_real IS NULL AND p.fecha_compromiso < CURDATE())
                                )
                                THEN 1 ELSE 0
                            END
                        ) AS late_count
                   FROM tipos_usuario t
                   LEFT JOIN usuarios u ON u.tipo_id = t.id
                   LEFT JOIN prestamos p
                        ON p.usuario_id = u.id
                       AND p.fecha_salida BETWEEN :prof_start AND :prof_end
                   GROUP BY t.id, t.nombre_tipo
                   ORDER BY loans_count DESC, t.nombre_tipo ASC';
    $profileStmt = $pdo->prepare($profileSql);
    $profileStmt->execute([
        'prof_start' => $startDate,
        'prof_end' => $endDate,
    ]);
    $profileRows = $profileStmt->fetchAll();

    // Dos subconsultas independientes para no duplicar conteos entre préstamos y multas.
    $librarianSql = "SELECT
                        b.id,
                        b.num_empleado,
                        b.nombre_completo,
                        b.estado,
                        COALESCE(lo.loans_issued, 0) AS loans_issued,
                        COALESCE(lo.late_count, 0) AS late_count,
                        COALESCE(fo.fines_managed, 0) AS fines_managed,
                        COALESCE(fo.fines_collected, 0.00) AS fines_collected
                     FROM bibliotecarios b
                     LEFT JOIN (
                        SELECT
                            bibliotecario_id,
                            COUNT(*) AS loans_issued,
                            SUM(
                                CASE
                                    WHEN (fecha_devolucion_real IS NOT NULL AND fecha_devolucion_real > fecha_compromiso)
                                      OR (fecha_devolucion_real IS NULL AND fecha_compromiso < CURDATE())
                                    THEN 1 ELSE 0
                                END
                            ) AS late_count
                        FROM prestamos
                        WHERE fecha_salida BETWEEN :loan_start AND :loan_end
                        GROUP BY bibliotecario_id
                     ) lo ON lo.bibliotecario_id = b.id
                     LEFT JOIN (
                        SELECT
                            bibliotecario_id,
                            COUNT(*) AS fines_managed,
                            COALESCE(SUM(CASE WHEN estado_pago = 'Pagada' THEN monto_total ELSE 0 END), 0.00) AS fines_collected
                        FROM multas
                        WHERE bibliotecario_id IS NOT NULL
                          AND fecha_generacion BETWEEN :fine_start AND :fine_end
                        GROUP BY bibliotecario_id
                     ) fo ON fo.bibliotecario_id = b.id
                     ORDER BY loans_issued DESC, fines_managed DESC, b.nombre_completo ASC";
    $librarianStmt = $pdo->prepare($librarianSql);
    $librarianStmt->execute([
        'loan_start' => $startDate,
        'loan_end' => $endDate,
        'fine_start' => $startDate,
        'fine_end' => $endDate,
    ]);
    $librarianRows = $librarianStmt->fetchAll();

    $totalLoans = 0;
    $totalLate = 0;
    $studentLoans = 0;
    $facultyLoans = 0;
    $userTypeBreakdown = [];

    foreach ($profileRows as $row) {
        $typeName = (string) $row['nombre_tipo'];
        $loansCount = (int) $row['loans_count'];
        $lateCount = (int) $row['late_count'];
        $onTimeCount = max(0, $loansCount - $lateCount);
        $onTimeRate = $loansCount > 0 ? round(($onTimeCount / $loansCount) * 100, 1) : 0.0;

        $totalLoans += $loansCount;
        $totalLate += $lateCount;

        if (stripos($typeName, 'Alumno') !== false) {
            $studentLoans += $loansCount;
        } elseif (stripos($typeName, 'Docente') !== false) {
            $facultyLoans += $loansCount;
        }

        $userTypeBreakdown[] = [
            'nombre_tipo' => $typeName,
            'loans_count' => $loansCount,
            'on_time_count' => $onTimeCount,
            'late_count' => $lateCount,
            'on_time_rate' => $onTimeRate,
        ];
    }

    $globalOnTime = max(0, $totalLoans - $totalLate);
    $globalOnTimeRate = $totalLoans > 0 ? round(($globalOnTime / $totalLoans) * 100, 1) : 0.0;
    $studentShare = $totalLoans > 0 ? round(($studentLoans / $totalLoans) * 100, 1) : 0.0;
    $facultyShare = $totalLoans > 0 ? round(($facultyLoans / $totalLoans) * 100, 1) : 0.0;

    $chartCategories = [];
    $chartFullLabels = [];
    $issuedSeries = [];
    $onTimeSeries = [];
    $finesSeries = [];
    $tableRows = [];
    $csvRows = [];

    foreach ($librarianRows as $row) {
        $name = (string) $row['nombre_completo'];
        $empCode = (string) $row['num_empleado'];
        $status = (string) $row['estado'];
        $issued = (int) $row['loans_issued'];
        $late = (int) $row['late_count'];
        $onTime = max(0, $issued - $late);
        $finesManaged = (int) $row['fines_managed'];
        $finesCollected = (float) $row['fines_collected'];
        $punctuality = $issued > 0 ? round(($onTime / $issued) * 100, 1) : 0.0;

        $chartCategories[] = truncateReportLabel($name, 22);
        $chartFullLabels[] = $name . ' (' . $empCode . ')';
        $issuedSeries[] = $issued;
        $onTimeSeries[] = $onTime;
        $finesSeries[] = $finesManaged;

        $tableRows[] = [
            'primary' => $name,
            'secondary' => $empCode,
            'status_label' => $status,
            'status_tone' => $status === 'Activo' ? 'success' : 'neutral',
            'loans_issued' => $issued,
            'on_time_count' => $onTime,
            'late_count' => $late,
            'punctuality' => number_format($punctuality, 1) . '%',
            'fines_managed' => $finesManaged,
            'fines_collected' => '$' . number_format($finesCollected, 2),
        ];

        $csvRows[] = [
            $name,
            $empCode,
            $status,
            $issued,
            $onTime,
            $late,
            number_format($punctuality, 1) . '%',
            $finesManaged,
            number_format($finesCollected, 2, '.', ''),
        ];
    }

    return [
        'kpis' => [
            [
                'label' => 'Préstamos Emitidos',
                'value' => number_format($totalLoans),
                'meta' => 'Atenciones totales en mostrador',
                'tone' => 'primary',
                'icon' => 'swap_horiz',
            ],
            [
                'label' => 'Cumplimiento a Tiempo',
                'value' => number_format($globalOnTimeRate, 1) . '%',
                'meta' => number_format($globalOnTime) . ' a tiempo · ' . number_format($totalLate) . ' tardíos',
                'tone' => $globalOnTimeRate >= 75.0 ? 'success' : 'warning',
                'icon' => 'verified',
            ],
            [
                'label' => 'Participación Alumnos',
                'value' => number_format($studentLoans),
                'meta' => number_format($studentShare, 1) . '% del total emitido',
                'tone' => 'secondary',
                'icon' => 'school',
            ],
            [
                'label' => 'Participación Docentes',
                'value' => number_format($facultyLoans),
                'meta' => number_format($facultyShare, 1) . '% del total emitido',
                'tone' => 'primary',
                'icon' => 'co_present',
            ],
        ],
        'chart' => [
            'type' => 'grouped_bar_horizontal',
            'title' => 'Carga Operativa y Seguimiento por Bibliotecario',
            'subtitle' => 'Préstamos emitidos, entregas sin retraso y sanciones gestionadas por operador',
            'insight' => 'Cumplimiento global a tiempo: ' . number_format($globalOnTimeRate, 1) . '%',
            'has_data' => $totalLoans > 0 || array_sum($finesSeries) > 0,
            'categories' => $chartCategories,
            'full_labels' => $chartFullLabels,
            'colors' => ['#1e3a8a', '#15803d', '#b45309'],
            'series' => [
                ['name' => 'Préstamos emitidos', 'data' => $issuedSeries],
                ['name' => 'Entregas a tiempo', 'data' => $onTimeSeries],
                ['name' => 'Multas gestionadas', 'data' => $finesSeries],
            ],
        ],
        'userTypeBreakdown' => $userTypeBreakdown,
        'table' => [
            'title' => 'Desempeño por Bibliotecario en Turno',
            'subtitle' => 'Productividad de atención y cobro de multas por operador registrado',
            'columns' => [
                ['key' => 'librarian', 'label' => 'Bibliotecario / No. Emp', 'align' => 'left'],
                ['key' => 'status', 'label' => 'Estado', 'align' => 'left'],
                ['key' => 'loans_issued', 'label' => 'Emitidos', 'align' => 'right'],
                ['key' => 'on_time', 'label' => 'A tiempo', 'align' => 'right'],
                ['key' => 'late', 'label' => 'Tardíos', 'align' => 'right'],
                ['key' => 'punctuality', 'label' => '% Puntualidad', 'align' => 'right'],
                ['key' => 'fines_managed', 'label' => 'Multas gest.', 'align' => 'right'],
                ['key' => 'fines_collected', 'label' => 'Recaudado', 'align' => 'right'],
            ],
            'rows' => $tableRows,
        ],
        'csv' => [
            'filename' => 'reporte_operacion_usuarios_' . $startDate . '_' . $endDate . '.csv',
            'headers' => ['Bibliotecario', 'No. Empleado', 'Estado', 'Préstamos Emitidos', 'A Tiempo', 'Tardíos', '% Puntualidad', 'Multas Gestionadas', 'Recaudado (MXN)'],
            'rows' => $csvRows,
        ],
    ];
}
