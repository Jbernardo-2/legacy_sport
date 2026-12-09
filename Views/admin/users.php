<?php
$usuarios = $usuarios ?? [];
$currentUserId = (int) ($currentUserId ?? 0);
$canManageUsers = (bool) ($canManageUsers ?? false);
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1>Usuarios</h1>
        <p class="text-secondary mb-0">Administra las cuentas que tienen acceso al panel.</p>
    </div>
    <?php if ($canManageUsers): ?>
        <button class="btn btn-dark" id="new-user" type="button">
            <i class="bi bi-person-plus me-1"></i>Nuevo usuario
        </button>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Creado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($usuarios as $user): ?>
                    <tr>
                        <td>
                            <strong><?= e($user['nombre']) ?></strong>
                            <?php if ((int) $user['id'] === $currentUserId): ?>
                                <br><small class="text-secondary">Tu cuenta</small>
                            <?php endif; ?>
                        </td>
                        <td><?= e($user['email']) ?></td>
                        <td><?= e($user['rol']) ?></td>
                        <td>
                            <span class="badge <?= $user['estado'] === 'Activo' ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                <?= e($user['estado']) ?>
                            </span>
                        </td>
                        <td><?= e($user['created_at']) ?></td>
                        <td class="text-end text-nowrap">
                            <?php if ($canManageUsers): ?>
                                <button class="btn btn-sm btn-outline-secondary edit-user" type="button"
                                        data-user="<?= e(json_encode($user, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)) ?>"
                                        aria-label="Editar usuario <?= e($user['nombre']) ?>">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger delete-user" type="button"
                                        data-id="<?= (int) $user['id'] ?>"
                                        aria-label="Eliminar usuario <?= e($user['nombre']) ?>"
                                        <?= (int) $user['id'] === $currentUserId ? 'disabled title="No puedes eliminar tu propia cuenta."' : '' ?>>
                                    <i class="bi bi-trash"></i>
                                </button>
                            <?php else: ?>
                                <span class="text-secondary small">Solo lectura</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($usuarios === []): ?>
                    <tr><td colspan="6" class="text-center text-secondary py-4">No hay usuarios registrados.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <p class="form-text mb-0">
            Todas las cuentas creadas desde este apartado tienen rol de Administrador.
            <?php if ($canManageUsers): ?>
                Solo tu cuenta puede administrar usuarios.
            <?php else: ?>
                Solo el administrador principal puede crear, editar o eliminar usuarios.
            <?php endif; ?>
        </p>
    </div>
</div>

<div class="modal fade" id="user-modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="user-form">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="user-modal-title">Nuevo usuario</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id">
                    <div class="mb-3">
                        <label class="form-label" for="user-name">Nombre *</label>
                        <input class="form-control" id="user-name" name="nombre" maxlength="100" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="user-email">Correo *</label>
                        <input class="form-control" id="user-email" name="email" type="email" maxlength="180" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="user-password">Contraseña *</label>
                        <input class="form-control" id="user-password" name="password" type="password"
                               minlength="8" maxlength="128" autocomplete="new-password">
                        <small class="form-text" id="user-password-help">Usa al menos 8 caracteres.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="user-status">Estado</label>
                        <select class="form-select" id="user-status" name="estado">
                            <option>Activo</option>
                            <option>Inactivo</option>
                        </select>
                    </div>
                    <p class="small text-secondary mb-0">Rol: Administrador</p>
                    <div id="user-message" class="mt-3" aria-live="polite"></div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancelar</button>
                    <button class="btn btn-dark" id="save-user" type="submit">Guardar usuario</button>
                </div>
            </form>
        </div>
    </div>
</div>
