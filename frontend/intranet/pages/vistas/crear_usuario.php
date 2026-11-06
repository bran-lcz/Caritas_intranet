<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["usuario_id"])) {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

$rolesPorSede = [
    "Administración central" => [
        "Presidente",
        "Secretaría Ejecutiva",
        "Encargado de Voluntariado",
        "Administración",
    ],
    "Casa Cáritas" => [
        "Coordinadora de Casa",
        "Ayuda Fraterna",
    ],
    "Casa Esperanza" => [
        "Coordinadora de Casa"
    ],
    "Hogar San José" => [
        "Director Administrativo",
        "Director Técnico"
    ],
    "Parroquia" => [
        "Encargado Parroquial",
        "Ayuda Fraterna"
    ]
];

$houses = [
    "Administración central",
    "Casa Cáritas",
    "Casa Esperanza",
    "Hogar San José"
];
?>

<section class="create-user-page">
    <div class="page-header">
        <nav class="breadcrumb" aria-label="Ruta de navegación">
            <a href="?vista=usuarios" data-vista="usuarios" onclick="event.preventDefault(); window.cargarVistaIntranet('usuarios')">
                Usuarios
            </a>
            <span class="breadcrumb-separator">/</span>
            <span class="breadcrumb-current">Crear usuario</span>
        </nav>
        <h1>Crear usuario</h1>
        <p>Registra un nuevo colaborador en la intranet de Cáritas.</p>
    </div>

    <div class="form-card">
        <!-- INYECTAMOS EL JSON DE ROLES DIRECTAMENTE EN EL FORMULARIO -->
        <form id="crear-usuario-form" autocomplete="off" data-roles-sede='<?= json_encode($rolesPorSede, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>'>

            <!-- INFORMACIÓN PERSONAL -->
            <div class="form-section">
                <div class="form-section-header">
                    <h2>Información personal</h2>
                    <p>Ingresa el RUT, nombres y apellidos del nuevo usuario.</p>
                </div>
                <div class="form-grid">
                    <div class="input-group">
                        <label for="name">Nombre</label>
                        <input type="text" id="name" name="name" maxlength="100" autocomplete="given-name" placeholder="Ej. Juan" required>
                    </div>

                    <div class="input-group">
                        <label for="lastname">Apellidos</label>
                        <input type="text" id="lastname" name="lastname" maxlength="100" autocomplete="family-name" placeholder="Ej. Pérez Soto" required>
                    </div>

                    <div class="input-group">
                        <label for="rut">RUT / DNI</label>
                        <input type="text" id="rut" name="rut" maxlength="20" placeholder="Ej. 12345678-9" required>
                    </div>
                </div>
            </div>

            <!-- CUENTA Y CREDENCIALES -->
            <div class="form-section">
                <div class="form-section-header">
                    <h2>Información de cuenta</h2>
                    <p>Credenciales de acceso para el sistema.</p>
                </div>
                <div class="form-grid">
                    <div class="input-group">
                        <label for="username">Nombre de usuario</label>
                        <input type="text" id="username" name="username" maxlength="50" autocomplete="username" placeholder="Ej. jperez" required>
                    </div>

                    <div class="input-group">
                        <label for="email">Correo electrónico</label>
                        <input type="email" id="email" name="email" maxlength="150" autocomplete="email" placeholder="Ej. jperez@caritascalama.cl" required>
                    </div>

                    <div class="input-group">
                        <label for="password">Contraseña temporal</label>
                        <input type="password" id="password" name="password" maxlength="128" autocomplete="new-password" placeholder="Mínimo 6 caracteres" required>
                    </div>

                    <div class="input-group">
                        <label for="password_confirmar">Confirmar contraseña</label>
                        <input type="password" id="password_confirmar" name="password_confirmar" maxlength="128" autocomplete="new-password" placeholder="Repite la contraseña" required>
                    </div>
                </div>
            </div>

            <!-- ORGANIZACIÓN -->
            <div class="form-section">
                <div class="form-section-header">
                    <h2>Organización y permisos</h2>
                    <p>Asigna el rol institucional y la sede de trabajo.</p>
                </div>
                <div class="form-grid">
                    <div class="input-group">
                        <label for="house">Sede / Casa</label>
                        <select id="house" name="house">
                            <option value="">Selecciona una sede</option>
                            <?php foreach ($houses as $hOption): ?>
                                <option value="<?= htmlspecialchars($hOption, ENT_QUOTES, "UTF-8") ?>">
                                    <?= htmlspecialchars($hOption, ENT_QUOTES, "UTF-8") ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <label class="checkbox-group" style="margin-top: 8px; display: flex; align-items: center; gap: 6px; font-size: 13px; cursor: pointer;">
                            <input type="checkbox" id="es_parroquia" name="es_parroquia" value="1">
                            ⛪ Operar desde una Parroquia (Sede Parroquial)
                        </label>
                    </div>

                    <div class="input-group">
                        <label for="role">Rol</label>
                        <select id="role" name="role" required>
                            <option value="">Selecciona primero una sede</option>
                        </select>
                    </div>

                    <div class="input-group">
                        <label for="status">Estado inicial</label>
                        <select id="status" name="status" required>
                            <option value="Activo" selected>Activo</option>
                            <option value="Inactivo">Inactivo</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- AVISO -->
            <div class="form-info">
                <strong>Notificación al usuario</strong>
                <p>Una vez creada la cuenta, se le enviará un correo de bienvenida automático y podrá iniciar sesión.</p>
            </div>

            <!-- BOTONES -->
            <div class="form-actions">
                <button type="button" class="button-secondary" id="cancelar-crear-usuario">
                    Cancelar
                </button>
                <button type="submit" class="button-primary" id="crear-usuario-submit">
                    Crear usuario
                </button>
            </div>
        </form>
    </div>
</section>