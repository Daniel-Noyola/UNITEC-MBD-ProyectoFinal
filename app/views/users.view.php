<?php
declare(strict_types=1);

/**
 * @var object{
 *     title: string,
 *     activeNav: string,
 *     currentLibrarian: array{id: int, num_empleado: string, nombre_completo: string, correo: string},
 *     csrfToken: string,
 *     fineRatePerDay: float,
 *     flash: ?array{type: string, message: string},
 *     dbError: ?string,
 *     formError: ?string,
 *     openModal: ?string,
 *     filters: object{
 *         search: string,
 *         typeId: ?int,
 *         status: string,
 *         typeLinks: list<array{id: ?int, label: string, url: string, is_active: bool}>,
 *         statusLinks: list<array{key: string, label: string, tone: string, url: string, is_active: bool}>
 *     },
 *     userTypes: list<array{id: int, nombre_tipo: string, limite_libros: int, dias_prestamo: int}>,
 *     users: list<array{
 *         id: int,
 *         tipo_id: int,
 *         nombre_tipo: string,
 *         limite_libros: int,
 *         dias_prestamo: int,
 *         matricula_num_emp: string,
 *         nombre_completo: string,
 *         correo: string,
 *         telefono: ?string,
 *         estado: string,
 *         active_loans: int,
 *         overdue_loans: int,
 *         pending_fines_count: int,
 *         pending_fines_amount: float,
 *         is_blocked: bool,
 *         solvency_status: string,
 *         select_url: string
 *     }>,
 *     selectedSolvency: ?array{
 *         user: array{
 *             id: int,
 *             tipo_id: int,
 *             nombre_tipo: string,
 *             limite_libros: int,
 *             dias_prestamo: int,
 *             matricula_num_emp: string,
 *             nombre_completo: string,
 *             correo: string,
 *             telefono: ?string,
 *             estado: string
 *         },
 *         total_loans_history: int,
 *         active_loans: list<array{
 *             id: int,
 *             titulo: string,
 *             codigo_inventario: string,
 *             fecha_salida: string,
 *             fecha_compromiso: string,
 *             estado_prestamo: string,
 *             is_overdue: bool,
 *             days_overdue: int
 *         }>,
 *         pending_fines: list<array{
 *             id: int,
 *             prestamo_id: int,
 *             dias_retraso: int,
 *             monto_total: float,
 *             fecha_generacion: string
 *         }>,
 *         pending_fines_total: float,
 *         is_blocked: bool,
 *         solvency_status: string
 *     },
 *     createForm: object{tipo_id: int, matricula_num_emp: string, nombre_completo: string, correo: string, telefono: string},
 *     editForm: object{id: int, tipo_id: int, matricula_num_emp: string, nombre_completo: string, correo: string, telefono: string},
 *     actions: object{selfUrl: string}
 * } $pageData
 */
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$formatDate = static function (string $isoDate): string {
    $timestamp = strtotime($isoDate);
    return $timestamp !== false ? date('d/m/Y', $timestamp) : $isoDate;
};
$badgeClassForStatus = static function (string $status): string {
    return match ($status) {
        'Habilitado', 'Activo' => 'badge-success',
        'Bloqueado' => 'badge-error',
        'Suspendido' => 'badge-warning',
        default => 'badge-neutral',
    };
};

$activeNav = $pageData->activeNav;
$currentLibrarian = $pageData->currentLibrarian;
$selectedUserId = $pageData->selectedSolvency['user']['id'] ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $escape($pageData->title) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,500;0,6..72,600;1,6..72,400&amp;family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet">
  <link rel="stylesheet" href="../styles/tokens.css">
  <link rel="stylesheet" href="../styles/styles.css">
  <link rel="stylesheet" href="../styles/users.css">
</head>
<body>
  <div class="app-shell">
    <?php require __DIR__ . '/partials/topbar.php'; ?>

    <main class="app-main">
      <div class="app-container page-stack">
        <div class="page-header">
          <div class="page-header-copy">
            <h1 class="page-title">Padrón de Usuarios y Ficha de Solvencia</h1>
            <p class="page-subtitle">
              Directorio de alumnos y docentes con control de cuenta, préstamos activos y verificación de solvencia.
            </p>
          </div>
          <button id="open-create-user-modal" type="button" class="btn btn-primary">
            <span class="material-symbols-outlined btn-icon" aria-hidden="true">person_add</span>
            <span>Registrar Usuario</span>
          </button>
        </div>

        <?php if ($pageData->flash !== null): ?>
          <div class="alert <?= $pageData->flash['type'] === 'success' ? 'alert-success' : 'alert-error' ?>" role="status">
            <span class="material-symbols-outlined alert-icon" aria-hidden="true">
              <?= $pageData->flash['type'] === 'success' ? 'check_circle' : 'error' ?>
            </span>
            <span><?= $escape($pageData->flash['message']) ?></span>
          </div>
        <?php endif; ?>

        <?php if ($pageData->dbError !== null): ?>
          <div class="alert alert-error" role="alert">
            <span class="material-symbols-outlined alert-icon" aria-hidden="true">database_off</span>
            <span><?= $escape($pageData->dbError) ?></span>
          </div>
        <?php endif; ?>

        <section class="card users-toolbar">
          <form method="get" action="users.php" class="users-search-form">
            <span class="material-symbols-outlined users-search-icon" aria-hidden="true">search</span>
            <?php if ($pageData->filters->typeId !== null): ?>
              <input type="hidden" name="type" value="<?= $pageData->filters->typeId ?>">
            <?php endif; ?>
            <?php if ($pageData->filters->status !== 'all'): ?>
              <input type="hidden" name="status" value="<?= $escape($pageData->filters->status) ?>">
            <?php endif; ?>
            <input
              type="search"
              name="q"
              value="<?= $escape($pageData->filters->search) ?>"
              class="users-search-input"
              aria-label="Buscar usuario en el padrón"
              placeholder="Buscar por matrícula, No. empleado, nombre o correo..."
            >
          </form>

          <div class="users-filter-groups">
            <div class="users-filter-group" role="group" aria-label="Filtrar por tipo de usuario">
              <span class="users-filter-label">Tipo:</span>
              <?php foreach ($pageData->filters->typeLinks as $typeLink): ?>
                <a
                  href="<?= $escape($typeLink['url']) ?>"
                  class="filter-chip<?= $typeLink['is_active'] ? ' is-active' : '' ?>"
                >
                  <?= $escape($typeLink['label']) ?>
                </a>
              <?php endforeach; ?>
            </div>

            <span class="users-filter-divider" aria-hidden="true"></span>

            <div class="users-filter-group" role="group" aria-label="Filtrar por estado y solvencia">
              <span class="users-filter-label">Estado:</span>
              <?php foreach ($pageData->filters->statusLinks as $statusLink): ?>
                <?php
                $toneClass = $statusLink['tone'] !== 'neutral'
                    ? ' filter-chip-' . $statusLink['tone']
                    : '';
                ?>
                <a
                  href="<?= $escape($statusLink['url']) ?>"
                  class="filter-chip<?= $toneClass ?><?= $statusLink['is_active'] ? ' is-active' : '' ?>"
                >
                  <?= $escape($statusLink['label']) ?>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        </section>

        <div class="users-workspace">
          <section class="card">
            <div class="table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th scope="col">Matrícula / No. Emp.</th>
                    <th scope="col">Usuario y Contacto</th>
                    <th scope="col">Tipo</th>
                    <th scope="col">Préstamos</th>
                    <th scope="col">Estado / Solvencia</th>
                    <th scope="col" class="col-right">Acciones</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if ($pageData->users === []): ?>
                    <tr>
                      <td colspan="6" class="table-empty">
                        No se encontraron usuarios que coincidan con los filtros actuales.
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($pageData->users as $user): ?>
                      <?php
                      $isSelected = $selectedUserId !== null && $user['id'] === $selectedUserId;
                      $isBaja = $user['estado'] === 'Baja';
                      $isAtLimit = $user['active_loans'] >= $user['limite_libros'];
                      $isTeacher = strtolower($user['nombre_tipo']) === 'docente';
                      $rowClasses = ['users-row'];
                      if ($isSelected) {
                          $rowClasses[] = 'is-selected';
                      }
                      if ($isBaja) {
                          $rowClasses[] = 'users-row-baja';
                      }
                      ?>
                      <tr
                        class="<?= implode(' ', $rowClasses) ?>"
                        data-select-url="<?= $escape($user['select_url']) ?>"
                      >
                        <td>
                          <span class="user-code tabular-nums"><?= $escape($user['matricula_num_emp']) ?></span>
                        </td>
                        <td>
                          <div class="user-name"><?= $escape($user['nombre_completo']) ?></div>
                          <div class="user-contact tabular-nums">
                            <?= $escape($user['correo']) ?> · <?= $user['telefono'] !== null && $user['telefono'] !== '' ? $escape($user['telefono']) : 'Sin teléfono' ?>
                          </div>
                        </td>
                        <td>
                          <span class="badge <?= $isTeacher ? 'badge-primary' : 'badge-neutral' ?>">
                            <?= $escape($user['nombre_tipo']) ?>
                          </span>
                        </td>
                        <td>
                          <span class="user-quota tabular-nums<?= $isAtLimit ? ' is-limit' : '' ?>">
                            <?= $user['active_loans'] ?> / <?= $user['limite_libros'] ?>
                          </span>
                        </td>
                        <td>
                          <span class="badge <?= $badgeClassForStatus($user['solvency_status']) ?>">
                            <span class="badge-dot" aria-hidden="true"></span>
                            <span><?= $escape($user['solvency_status']) ?></span>
                          </span>
                          <?php if ($user['solvency_status'] === 'Bloqueado'): ?>
                            <span class="solvency-caption">Cuenta: Activo · Con adeudo/mora</span>
                          <?php elseif ($user['solvency_status'] === 'Habilitado'): ?>
                            <span class="solvency-caption">Cuenta: Activo</span>
                          <?php elseif ($user['solvency_status'] === 'Suspendido'): ?>
                            <span class="solvency-caption">Sin acceso a préstamos</span>
                          <?php endif; ?>
                        </td>
                        <td class="col-right">
                          <div class="row-icon-actions">
                            <button
                              type="button"
                              class="btn-table-icon js-edit-user"
                              title="Editar usuario"
                              aria-label="Editar usuario"
                              data-id="<?= $user['id'] ?>"
                              data-type-id="<?= $user['tipo_id'] ?>"
                              data-matricula="<?= $escape($user['matricula_num_emp']) ?>"
                              data-name="<?= $escape($user['nombre_completo']) ?>"
                              data-email="<?= $escape($user['correo']) ?>"
                              data-phone="<?= $escape($user['telefono'] ?? '') ?>"
                            >
                              <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                            </button>
                            <button
                              type="button"
                              class="btn-table-icon js-status-user"
                              title="Cambiar estado de cuenta"
                              aria-label="Cambiar estado de cuenta"
                              data-id="<?= $user['id'] ?>"
                              data-name="<?= $escape($user['nombre_completo']) ?>"
                              data-status="<?= $escape($user['estado']) ?>"
                            >
                              <span class="material-symbols-outlined" aria-hidden="true">
                                <?= $user['estado'] === 'Activo' ? 'person_off' : 'how_to_reg' ?>
                              </span>
                            </button>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
            <div class="table-footer">
              <span class="tabular-nums">
                Mostrando <?= count($pageData->users) ?> usuario<?= count($pageData->users) === 1 ? '' : 's' ?>
              </span>
              <span class="tabular-nums">
                Tarifa vigente por mora: $<?= number_format($pageData->fineRatePerDay, 2) ?> MXN/día
              </span>
            </div>
          </section>

          <aside class="card solvency-panel" aria-label="Ficha de solvencia de usuario">
            <?php if ($pageData->selectedSolvency === null): ?>
              <div class="solvency-empty-state">
                <span class="material-symbols-outlined" aria-hidden="true">badge</span>
                <p>Seleccione un usuario de la tabla o registre uno nuevo para consultar su ficha de solvencia.</p>
              </div>
            <?php else: ?>
              <?php
              $detail = $pageData->selectedSolvency;
              $selectedUser = $detail['user'];
              $activeLoansCount = count($detail['active_loans']);
              $remainingQuota = max(0, $selectedUser['limite_libros'] - $activeLoansCount);
              ?>
              <header class="solvency-header">
                <div class="solvency-kicker-row">
                  <span class="solvency-kicker">Ficha de Solvencia</span>
                  <span class="badge <?= $badgeClassForStatus($detail['solvency_status']) ?>">
                    <span class="badge-dot" aria-hidden="true"></span>
                    <span><?= $escape($detail['solvency_status']) ?></span>
                  </span>
                </div>
                <h2 class="solvency-name"><?= $escape($selectedUser['nombre_completo']) ?></h2>
                <p class="solvency-meta tabular-nums">
                  <?= $escape($selectedUser['matricula_num_emp']) ?> · <?= $escape($selectedUser['nombre_tipo']) ?> · Cuenta: <?= $escape($selectedUser['estado']) ?>
                </p>
              </header>

              <div class="solvency-body">
              <div class="solvency-info-box">
                <div class="solvency-info-row">
                  <span class="solvency-contact-item">
                    <span class="material-symbols-outlined" aria-hidden="true">mail</span>
                    <span><?= $escape($selectedUser['correo']) ?></span>
                  </span>
                  <span class="solvency-contact-item tabular-nums">
                    <span class="material-symbols-outlined" aria-hidden="true">call</span>
                    <span><?= $selectedUser['telefono'] !== null && $selectedUser['telefono'] !== '' ? $escape($selectedUser['telefono']) : 'Sin teléfono' ?></span>
                  </span>
                </div>
                <div class="solvency-info-row solvency-policy-row">
                  <span>Política <?= $escape($selectedUser['nombre_tipo']) ?></span>
                  <span class="solvency-policy-value tabular-nums">
                    Máx. <?= $selectedUser['limite_libros'] ?> libros · Plazo <?= $selectedUser['dias_prestamo'] ?> días
                  </span>
                </div>
              </div>

              <?php if ($detail['pending_fines'] !== []): ?>
                <div class="solvency-fine-alert" role="status">
                  <div>
                    <p class="solvency-fine-title">
                      Multa<?= count($detail['pending_fines']) > 1 ? 's' : '' ?> Pendiente<?= count($detail['pending_fines']) > 1 ? 's' : '' ?> de Pago
                    </p>
                    <p class="solvency-fine-meta tabular-nums">
                      <?= count($detail['pending_fines']) ?> registro<?= count($detail['pending_fines']) > 1 ? 's' : '' ?> · Folio #<?= $detail['pending_fines'][0]['id'] ?>
                    </p>
                  </div>
                  <span class="solvency-fine-amount tabular-nums">
                    $<?= number_format($detail['pending_fines_total'], 2) ?> MXN
                  </span>
                </div>
              <?php elseif ($detail['solvency_status'] === 'Habilitado'): ?>
                <div class="solvency-ok-box" role="status">
                  <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
                  <span class="tabular-nums">
                    Sin adeudos. Puede solicitar hasta <?= $remainingQuota ?> ejemplar<?= $remainingQuota === 1 ? '' : 'es' ?> más.
                  </span>
                </div>
              <?php endif; ?>

              <div>
                <h3 class="solvency-section-title tabular-nums">
                  Préstamos Activos (<?= $activeLoansCount ?> / <?= $selectedUser['limite_libros'] ?>)
                </h3>
                <?php if ($detail['active_loans'] === []): ?>
                  <div class="solvency-empty-loans">
                    El usuario no tiene ejemplares en préstamo actualmente.
                  </div>
                <?php else: ?>
                  <ul class="solvency-loans-list">
                    <?php foreach ($detail['active_loans'] as $loan): ?>
                      <li class="solvency-loan-item">
                        <div>
                          <p class="solvency-loan-title"><?= $escape($loan['titulo']) ?></p>
                          <p class="solvency-loan-meta tabular-nums">
                            <?= $escape($loan['codigo_inventario']) ?> · <?= $loan['is_overdue'] ? 'Venció ' : 'Vence ' ?><?= $escape($formatDate($loan['fecha_compromiso'])) ?>
                          </p>
                        </div>
                        <span class="badge <?= $loan['is_overdue'] ? 'badge-error' : 'badge-success' ?>">
                          <?= $loan['is_overdue'] ? 'Vencido' : 'En plazo' ?>
                        </span>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </div>

              <footer class="solvency-footer">
                <span class="solvency-history tabular-nums">
                  Historial: <?= $detail['total_loans_history'] ?> préstamo<?= $detail['total_loans_history'] === 1 ? '' : 's' ?>
                </span>
                <div class="solvency-footer-actions">
                  <button
                    type="button"
                    class="btn btn-outline btn-sm js-edit-user"
                    data-id="<?= $selectedUser['id'] ?>"
                    data-type-id="<?= $selectedUser['tipo_id'] ?>"
                    data-matricula="<?= $escape($selectedUser['matricula_num_emp']) ?>"
                    data-name="<?= $escape($selectedUser['nombre_completo']) ?>"
                    data-email="<?= $escape($selectedUser['correo']) ?>"
                    data-phone="<?= $escape($selectedUser['telefono'] ?? '') ?>"
                  >
                    Editar
                  </button>
                  <?php if ($detail['pending_fines'] !== []): ?>
                    <a href="fines.php" class="btn btn-primary btn-sm">Ir a Cobrar Multa</a>
                  <?php endif; ?>
                </div>
              </footer>
              </div>
            <?php endif; ?>
          </aside>
        </div>
      </div>
    </main>
  </div>

  <!-- Modal: Registrar Nuevo Usuario -->
  <div
    id="create-user-modal"
    class="modal-backdrop"
    role="dialog"
    aria-modal="true"
    aria-labelledby="create-user-modal-title"
    <?= $pageData->openModal === 'create' ? '' : 'hidden' ?>
  >
    <div class="modal-dialog">
      <div class="modal-header">
        <div class="modal-header-with-icon">
          <span class="modal-header-badge">
            <span class="material-symbols-outlined" aria-hidden="true">person_add</span>
          </span>
          <div>
            <h2 id="create-user-modal-title" class="modal-title">Registrar Nuevo Usuario</h2>
            <p class="modal-subtitle">
              Alta en el padrón universitario para préstamos presenciales en mostrador.
            </p>
          </div>
        </div>
        <button type="button" class="modal-close" data-close-modal="create-user-modal" aria-label="Cerrar ventana">
          <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>
      </div>

      <?php if ($pageData->formError !== null && $pageData->openModal === 'create'): ?>
        <div class="alert alert-error" role="alert">
          <span class="material-symbols-outlined alert-icon" aria-hidden="true">error</span>
          <span><?= $escape($pageData->formError) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= $escape($pageData->actions->selfUrl) ?>" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= $escape($pageData->csrfToken) ?>">
        <input type="hidden" name="action" value="create">

        <fieldset class="role-fieldset">
          <legend class="field-label">Tipo de Usuario <span class="field-required">*</span></legend>
          <div class="role-radio-grid" data-role-group="create">
            <?php foreach ($pageData->userTypes as $typeOption): ?>
              <?php $isChecked = $pageData->createForm->tipo_id === $typeOption['id']; ?>
              <label class="role-radio-card<?= $isChecked ? ' is-selected' : '' ?>">
                <input
                  type="radio"
                  name="tipo_id"
                  value="<?= $typeOption['id'] ?>"
                  class="role-radio-input"
                  <?= $isChecked ? 'checked' : '' ?>
                  required
                >
                <span class="role-radio-copy">
                  <span class="role-radio-title"><?= $escape($typeOption['nombre_tipo']) ?></span>
                  <span class="role-radio-meta tabular-nums">
                    Máx. <?= $typeOption['limite_libros'] ?> libros · <?= $typeOption['dias_prestamo'] ?> días
                  </span>
                </span>
              </label>
            <?php endforeach; ?>
          </div>
        </fieldset>

        <div class="field">
          <label for="create-matricula" class="field-label">
            Matrícula o No. de Empleado <span class="field-required">*</span>
          </label>
          <div class="field-icon-wrap">
            <span class="material-symbols-outlined field-leading-icon" aria-hidden="true">badge</span>
            <input
              id="create-matricula"
              type="text"
              name="matricula_num_emp"
              maxlength="20"
              required
              value="<?= $escape($pageData->createForm->matricula_num_emp) ?>"
              class="field-input tabular-nums"
              placeholder="Ej. 20260418 o DOC-1045"
            >
          </div>
          <span class="field-help">Identificador institucional único (máx. 20 caracteres).</span>
        </div>

        <div class="field">
          <label for="create-name" class="field-label">
            Nombre Completo <span class="field-required">*</span>
          </label>
          <input
            id="create-name"
            type="text"
            name="nombre_completo"
            maxlength="120"
            required
            value="<?= $escape($pageData->createForm->nombre_completo) ?>"
            class="field-input"
            placeholder="Ej. Sofía Ramírez Ortega"
          >
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="create-email" class="field-label">
              Correo Electrónico <span class="field-required">*</span>
            </label>
            <div class="field-icon-wrap">
              <span class="material-symbols-outlined field-leading-icon" aria-hidden="true">mail</span>
              <input
                id="create-email"
                type="email"
                name="correo"
                maxlength="100"
                required
                value="<?= $escape($pageData->createForm->correo) ?>"
                class="field-input"
                placeholder="s.ramirez@uni.mx"
              >
            </div>
          </div>

          <div class="field">
            <label for="create-phone" class="field-label field-label-row">
              <span>Teléfono</span>
              <span class="field-optional-tag">Opcional</span>
            </label>
            <div class="field-icon-wrap">
              <span class="material-symbols-outlined field-leading-icon" aria-hidden="true">call</span>
              <input
                id="create-phone"
                type="tel"
                name="telefono"
                maxlength="15"
                value="<?= $escape($pageData->createForm->telefono) ?>"
                class="field-input tabular-nums"
                placeholder="55 4120 8831"
              >
            </div>
          </div>
        </div>

        <div class="initial-status-strip">
          <div>
            <p class="initial-status-title">Estado inicial de cuenta</p>
            <p class="initial-status-note">Habilitado para préstamos presenciales.</p>
          </div>
          <span class="badge badge-success">
            <span class="badge-dot" aria-hidden="true"></span>
            <span>Activo</span>
          </span>
        </div>

        <div class="modal-footer modal-footer-split">
          <span class="field-help"><span class="field-required">*</span> Campos obligatorios</span>
          <div class="modal-footer-actions">
            <button type="button" class="btn btn-outline" data-close-modal="create-user-modal">Cancelar</button>
            <button type="submit" class="btn btn-primary">
              <span class="material-symbols-outlined btn-icon" aria-hidden="true">check</span>
              <span>Guardar Usuario</span>
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal: Editar Usuario -->
  <div
    id="edit-user-modal"
    class="modal-backdrop"
    role="dialog"
    aria-modal="true"
    aria-labelledby="edit-user-modal-title"
    <?= $pageData->openModal === 'edit' ? '' : 'hidden' ?>
  >
    <div class="modal-dialog">
      <div class="modal-header">
        <div class="modal-header-with-icon">
          <span class="modal-header-badge">
            <span class="material-symbols-outlined" aria-hidden="true">edit</span>
          </span>
          <div>
            <h2 id="edit-user-modal-title" class="modal-title">Editar Usuario</h2>
            <p class="modal-subtitle">Actualiza el perfil, matrícula o datos de contacto en el padrón.</p>
          </div>
        </div>
        <button type="button" class="modal-close" data-close-modal="edit-user-modal" aria-label="Cerrar ventana">
          <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>
      </div>

      <?php if ($pageData->formError !== null && $pageData->openModal === 'edit'): ?>
        <div class="alert alert-error" role="alert">
          <span class="material-symbols-outlined alert-icon" aria-hidden="true">error</span>
          <span><?= $escape($pageData->formError) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= $escape($pageData->actions->selfUrl) ?>" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= $escape($pageData->csrfToken) ?>">
        <input type="hidden" name="action" value="update">
        <input id="edit-user-id" type="hidden" name="id" value="<?= $pageData->editForm->id ?>">

        <fieldset class="role-fieldset">
          <legend class="field-label">Tipo de Usuario <span class="field-required">*</span></legend>
          <div class="role-radio-grid" data-role-group="edit">
            <?php foreach ($pageData->userTypes as $typeOption): ?>
              <?php $isChecked = $pageData->editForm->tipo_id === $typeOption['id']; ?>
              <label class="role-radio-card<?= $isChecked ? ' is-selected' : '' ?>">
                <input
                  type="radio"
                  name="tipo_id"
                  value="<?= $typeOption['id'] ?>"
                  class="role-radio-input js-edit-type-radio"
                  <?= $isChecked ? 'checked' : '' ?>
                  required
                >
                <span class="role-radio-copy">
                  <span class="role-radio-title"><?= $escape($typeOption['nombre_tipo']) ?></span>
                  <span class="role-radio-meta tabular-nums">
                    Máx. <?= $typeOption['limite_libros'] ?> libros · <?= $typeOption['dias_prestamo'] ?> días
                  </span>
                </span>
              </label>
            <?php endforeach; ?>
          </div>
        </fieldset>

        <div class="field">
          <label for="edit-matricula" class="field-label">
            Matrícula o No. de Empleado <span class="field-required">*</span>
          </label>
          <div class="field-icon-wrap">
            <span class="material-symbols-outlined field-leading-icon" aria-hidden="true">badge</span>
            <input
              id="edit-matricula"
              type="text"
              name="matricula_num_emp"
              maxlength="20"
              required
              value="<?= $escape($pageData->editForm->matricula_num_emp) ?>"
              class="field-input tabular-nums"
            >
          </div>
        </div>

        <div class="field">
          <label for="edit-name" class="field-label">
            Nombre Completo <span class="field-required">*</span>
          </label>
          <input
            id="edit-name"
            type="text"
            name="nombre_completo"
            maxlength="120"
            required
            value="<?= $escape($pageData->editForm->nombre_completo) ?>"
            class="field-input"
          >
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="edit-email" class="field-label">
              Correo Electrónico <span class="field-required">*</span>
            </label>
            <div class="field-icon-wrap">
              <span class="material-symbols-outlined field-leading-icon" aria-hidden="true">mail</span>
              <input
                id="edit-email"
                type="email"
                name="correo"
                maxlength="100"
                required
                value="<?= $escape($pageData->editForm->correo) ?>"
                class="field-input"
              >
            </div>
          </div>

          <div class="field">
            <label for="edit-phone" class="field-label field-label-row">
              <span>Teléfono</span>
              <span class="field-optional-tag">Opcional</span>
            </label>
            <div class="field-icon-wrap">
              <span class="material-symbols-outlined field-leading-icon" aria-hidden="true">call</span>
              <input
                id="edit-phone"
                type="tel"
                name="telefono"
                maxlength="15"
                value="<?= $escape($pageData->editForm->telefono) ?>"
                class="field-input tabular-nums"
              >
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-outline" data-close-modal="edit-user-modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Guardar Cambios</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal: Cambiar Estado de Cuenta -->
  <div
    id="status-user-modal"
    class="modal-backdrop"
    role="dialog"
    aria-modal="true"
    aria-labelledby="status-user-modal-title"
    hidden
  >
    <div class="modal-dialog">
      <div class="modal-header">
        <div>
          <h2 id="status-user-modal-title" class="modal-title">Cambiar Estado de Cuenta</h2>
          <p id="status-user-subtitle" class="modal-subtitle">Seleccione el nuevo estado administrativo.</p>
        </div>
        <button type="button" class="modal-close" data-close-modal="status-user-modal" aria-label="Cerrar ventana">
          <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>
      </div>

      <form method="post" action="<?= $escape($pageData->actions->selfUrl) ?>" class="form-stack">
        <input type="hidden" name="csrf_token" value="<?= $escape($pageData->csrfToken) ?>">
        <input type="hidden" name="action" value="change_status">
        <input id="status-user-id" type="hidden" name="id" value="">

        <div class="status-select-list">
          <label class="status-option-card">
            <input type="radio" name="estado" value="Activo" class="role-radio-input js-status-radio">
            <span class="role-radio-copy">
              <span class="role-radio-title">Activo</span>
              <span class="role-radio-meta">Cuenta habilitada para solicitar préstamos si no presenta adeudos ni mora.</span>
            </span>
          </label>
          <label class="status-option-card">
            <input type="radio" name="estado" value="Suspendido" class="role-radio-input js-status-radio">
            <span class="role-radio-copy">
              <span class="role-radio-title">Suspendido</span>
              <span class="role-radio-meta">Restringe temporalmente el préstamo de nuevos ejemplares.</span>
            </span>
          </label>
          <label class="status-option-card">
            <input type="radio" name="estado" value="Baja" class="role-radio-input js-status-radio">
            <span class="role-radio-copy">
              <span class="role-radio-title">Baja</span>
              <span class="role-radio-meta">Baja administrativa del padrón preservando el historial de préstamos.</span>
            </span>
          </label>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-outline" data-close-modal="status-user-modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Actualizar Estado</button>
        </div>
      </form>
    </div>
  </div>

  <script src="../js/users.js"></script>
</body>
</html>
