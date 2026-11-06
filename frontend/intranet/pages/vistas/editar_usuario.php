<?php
// ============================================================
// EDITAR USUARIO - CÁRITAS 2.0
// Vista parcial para contenido.php
// ============================================================

$idUsuarioEditar = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);

if (!$idUsuarioEditar || $idUsuarioEditar < 1) {
    ?>
    <section class="edit-user-page">
        <div class="edit-user-message error">
            No se especificó un ID de usuario válido.
        </div>
        <button type="button" class="button-secondary" onclick="window.cargarVistaIntranet('usuarios')">
            Volver a usuarios
        </button>
    </section>
    <?php
    return;
}
?>

<section class="edit-user-page" data-user-id="<?= htmlspecialchars((string) ($idUsuarioEditar ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    <header class="edit-user-header">
        <div>
            <div class="breadcrumb" aria-label="Ruta de navegación">
                <a href="?vista=usuarios" data-vista="usuarios" onclick="event.preventDefault(); window.cargarVistaIntranet('usuarios')">
                    Usuarios
                </a>
                <span class="breadcrumb-separator">/</span>
                <span class="breadcrumb-current">Editar usuario</span>
            </div>
            <h2>Editar usuario</h2>
            <p>Actualiza el RUT, los datos, la sede, el rol o el estado de la cuenta.</p>
        </div>
    </header>
    <div class="edit-user-card">
        <div id="editar-usuario-cargando" class="edit-user-loading" role="status">
            Cargando los datos del usuario...
        </div>
        <div id="editar-usuario-error" class="edit-user-message error" role="alert" hidden></div>
        <form id="editar-usuario-form" hidden>
            <div class="edit-user-grid">
                <div class="edit-user-field">
                    <label for="edit-name">Nombre</label>
                    <input type="text" id="edit-name" name="name" maxlength="100" autocomplete="given-name" required>
                </div>
                <div class="edit-user-field">
                    <label for="edit-lastname">Apellido</label>
                    <input type="text" id="edit-lastname" name="lastname" maxlength="100" autocomplete="family-name" required>
                </div>
                <div class="edit-user-field">
                    <label for="edit-rut">RUT / DNI</label>
                    <input type="text" id="edit-rut" name="rut" maxlength="20" required>
                </div>
                <div class="edit-user-field">
                    <label for="edit-username">Nombre de usuario</label>
                    <input type="text" id="edit-username" name="username" maxlength="100" autocomplete="username" required>
                </div>
                <div class="edit-user-field">
                    <label for="edit-email">Correo electrónico</label>
                    <input type="email" id="edit-email" name="email" maxlength="254" autocomplete="email" required>
                </div>
                <div class="edit-user-field edit-user-full">
                    <label for="edit-password">Nueva contraseña</label>
                    <input type="password" id="edit-password" name="password" minlength="6" autocomplete="new-password" placeholder="Déjalo vacío para conservar la actual">
                    <small>
                        Solo se cambiará si escribes una nueva contraseña.
                    </small>
                </div>
                <div class="edit-user-field">
                    <label for="edit-house">Sede / Casa</label>
                    <select id="edit-house" name="house">
                        <option value="">Selecciona una sede</option>
                        <option value="Administración central">Administración central</option>
                        <option value="Casa Cáritas">Casa Cáritas</option>
                        <option value="Casa Esperanza">Casa Esperanza</option>
                        <option value="Hogar San José">Hogar San José</option>
                    </select>
                    <label class="checkbox-group" style="margin-top: 8px; display: flex; align-items: center; gap: 6px; font-size: 13px; cursor: pointer;">
                        <input type="checkbox" id="edit-es_parroquia" name="es_parroquia" value="1">
                        ⛪ Operar desde una Parroquia (Sede Parroquial)
                    </label>
                </div>
                <div class="edit-user-field">
                    <label for="edit-role">Rol</label>
                    <select id="edit-role" name="role" required>
                        <option value="">Selecciona una sede primero</option>
                    </select>
                </div>
                <div class="edit-user-field">
                    <label for="edit-status">Estado de la cuenta</label>
                    <select id="edit-status" name="status" required>
                        <option value="Activo">Activo</option>
                        <option value="Inactivo">Inactivo</option>
                    </select>
                </div>
            </div>
            <div id="editar-usuario-mensaje" class="edit-user-message" role="status" aria-live="polite" hidden></div>
            <footer class="edit-user-actions">
                <button type="button" class="button-secondary" id="editar-usuario-cancelar">
                    Cancelar
                </button>
                <button type="submit" class="button-primary" id="editar-usuario-guardar">
                    Guardar cambios
                </button>
            </footer>
        </form>
    </div>
</section>