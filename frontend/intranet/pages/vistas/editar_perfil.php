<?php

/*
|--------------------------------------------------------------------------
| EDITAR PERFIL
|--------------------------------------------------------------------------
| Esta vista se carga dentro de intranet.php a través de contenido.php.
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["usuario_id"])) {
    echo '<p>Sesión no válida.</p>';
    return;
}

// Sube desde pages/vistas/ -> pages/ -> intranet/ -> includes/
require_once __DIR__ . "/../../includes/perfil_api.php";

$perfil = obtenerPerfilActual();

if ($perfil === null) {
    echo '<p>No se pudo cargar la información del perfil.</p>';
    return;
}

?>

<div class="profile-page">
    <div class="page-header">
        <div>
            <h2>Editar perfil</h2>
            <p>Revisa y actualiza tu información personal.</p>
        </div>
    </div>

    <div class="profile-card">
        <div class="profile-header">
            <div class="profile-avatar">👤</div>
            <div>
                <h3><?= h($perfil["username"] ?? "") ?></h3>
                <p><?= h($perfil["role"] ?? "") ?></p>
            </div>
        </div>

        <form id="form-editar-perfil" class="profile-form">
            <div class="input-group">
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" autocomplete="given-name" value="<?= h($perfil["name"] ?? "") ?>" required>
            </div>

            <div class="input-group">
                <label for="apellido">Apellido</label>
                <input type="text" id="apellido" name="apellido" autocomplete="family-name" value="<?= h($perfil["lastname"] ?? "") ?>" required>
            </div>

            <div class="input-group">
                <label for="rut">RUT / DNI</label>
                <input type="text" id="rut" name="rut" autocomplete="off" value="<?= h($perfil["rut"] ?? "") ?>" required>
            </div>

            <div class="input-group">
                <label for="username">Nombre de usuario</label>
                <input type="text" id="username" name="username" autocomplete="username" value="<?= h($perfil["username"] ?? "") ?>" required>
            </div>

            <div class="input-group">
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email" autocomplete="email" value="<?= h($perfil["email"] ?? "") ?>" required>
            </div>

            <div class="profile-section">
                <h3>Cambiar contraseña</h3>
                <p>Déjalos vacíos si no deseas cambiar tu contraseña.</p>
            </div>

            <div class="input-group">
                <label for="password_actual">Contraseña actual</label>
                <input type="password" id="password_actual" name="password_actual" autocomplete="current-password" placeholder="Ingresa tu contraseña actual">
            </div>

            <div class="input-group">
                <label for="password_nueva">Nueva contraseña</label>
                <input type="password" id="password_nueva" name="password_nueva" autocomplete="new-password">
            </div>

            <div class="input-group">
                <label for="password_confirmar">Confirmar nueva contraseña</label>
                <input type="password" id="password_confirmar" name="password_confirmar" autocomplete="new-password">
            </div>

            <div class="profile-actions">
                <button type="submit" class="button-primary">Guardar cambios</button>
                <button type="reset" class="button-secondary">Restablecer</button>
            </div>
        </form>
    </div>
</div>