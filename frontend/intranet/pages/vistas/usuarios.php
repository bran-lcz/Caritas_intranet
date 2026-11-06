<?php
/*-------------------------------------------------------------------------
| CÁRITAS 2.0 - VISTA DE USUARIOS
--------------------------------------------------------------------------*/

require_once __DIR__ . "/../../../includes/config.php";

$usuarioActualId = (int)($_SESSION["usuario_id"] ?? 0);
$usuarioActual   = $_SESSION["usuario"] ?? "";
$accessToken     = $_SESSION["access_token"] ?? "";
$usuarioActualData = $_SESSION["usuario_data"] ?? null;

if (!is_array($usuarioActualData) && !empty($accessToken)) {
    $ch = curl_init(API_BASE_URL . "/api/users/me");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_HTTPHEADER => [
            "Accept: application/json",
            "Authorization: Bearer " . $accessToken
        ]
    ]);
    $responseMe = curl_exec($ch);
    $httpCodeMe = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($responseMe !== false && $httpCodeMe === 200) {
        $datosMe = json_decode($responseMe, true);
        if (is_array($datosMe) && ($datosMe["success"] ?? false)) {
            $usuarioActualData = $datosMe["user"] ?? null;
        }
    }
}
$rolActual = "";
$houseActual = "";
if (is_array($usuarioActualData)) {
    $rolActual = trim($usuarioActualData["role"] ?? "");
    $houseActual = trim($usuarioActualData["house"] ?? "");
}
$esHostMaster = strtolower(trim($rolActual)) === "host master";
$rolesAdministracionCentral = [
    "Presidente",
    "Secretaría Ejecutiva",
    "Encargado de Voluntariado",
    "Administración"
];
$esAdministracionCentral = in_array($rolActual, $rolesAdministracionCentral, true);
$rolesCasa = ["Coordinadora de Casa", "Ayuda Fraterna"];
$esRolCasa = in_array($rolActual, $rolesCasa, true);
$rolesHogar = ["Director Administrativo", "Director Técnico"];
$esRolHogar = in_array($rolActual, $rolesHogar, true);

$mostrarSelectorSede = $esHostMaster || $esAdministracionCentral;
$mostrarColumnaSede = $esHostMaster || $esAdministracionCentral;

$usuarios = [];
$error = "";
if (empty($accessToken)) {$error = "No se encontró una sesión válida.";}
elseif (!$esHostMaster && !$esAdministracionCentral && !$esRolCasa && !$esRolHogar) {
    $error = "No tienes permiso para acceder al módulo de usuarios.";
}
else {
    $apiUrl = API_BASE_URL . "/api/users";
    $ch = curl_init($apiUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPGET => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_HTTPHEADER => [
            "Accept: application/json",
            "Authorization: Bearer " . $accessToken
        ]
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    if ($response === false) {$error = "No se pudo conectar con el servidor.";}
    elseif ($httpCode !== 200) {
        $datosError = json_decode($response, true);
        $error = $datosError["detail"] ?? "No se pudieron obtener los usuarios.";
    }
    else {
        $datos = json_decode($response, true);
        if (!is_array($datos)) {$error = "La respuesta del servidor no tiene un formato válido.";}
        elseif (!($datos["success"] ?? false)) {$error = "No se pudieron obtener los usuarios.";}
        else {$usuarios = $datos["users"] ?? [];}
    }
}
?>
<section class="users-page">
    <div class="users-header">
        <div class="users-heading">
            <nav class="breadcrumb" aria-label="Ruta de navegación">
                <span class="breadcrumb-current">Usuarios</span>
            </nav>
            <div>
                <h2>Usuarios registrados</h2>
                <p>Gestiona los usuarios de la Intranet.</p>
            </div>
        </div>
        <?php if ($esHostMaster || $esAdministracionCentral): ?>
            <button class="button-primary" type="button" onclick="window.location.href='?vista=crear_usuario'">
                <span>+</span>
                Crear usuario
            </button>
        <?php endif; ?>
    </div>
    <?php if ($mostrarSelectorSede): ?>
        <div class="users-location-card">
            <div class="users-location-header">
                <div>
                    <h3>Seleccionar ubicación</h3>
                    <p>Consulta los usuarios correspondientes a cada sede o área.</p>
                </div>
            </div>
            <div class="btn-group users-location-selector" role="radiogroup" aria-label="Filtrar usuarios por sede">
                <input type="radio" name="sede" id="sede-todo" value="Todo" checked>
                <label for="sede-todo">📋 Todo</label>
                <input type="radio" name="sede" id="sede-central" value="Administración central">
                <label for="sede-central">🏢 Administración central</label>
                <input type="radio" name="sede" id="sede-caritas" value="Casa Cáritas">
                <label for="sede-caritas">🏠 Casa Cáritas</label>
                <input type="radio" name="sede" id="sede-esperanza" value="Casa Esperanza">
                <label for="sede-esperanza">🏡 Casa Esperanza</label>
                <input type="radio" name="sede" id="sede-hogar" value="Hogar San José">
                <label for="sede-hogar">🏥 Hogar San José</label>
                <input type="radio" name="sede" id="sede-parroquia" value="Parroquia">
                <label for="sede-parroquia">⛪ Parroquia</label>
            </div>
        </div>
    <?php endif; ?>
    <?php if (empty($error)): ?>
        <div class="users-search">
            <label for="user-search" class="visually-hidden">Buscar usuarios</label>
            <input type="search" id="user-search" placeholder="🔎 Buscar por RUT, nombre, usuario, correo o rol..." autocomplete="off">
        </div>
    <?php endif; ?>
    <div class="users-card">
        <div class="users-table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Usuario</th>
                        <th>RUT / DNI</th>
                        <th>Email</th>
                        <?php if ($mostrarColumnaSede): ?>
                            <th>Sede</th>
                        <?php endif; ?>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="users-table">
                <?php if (!empty($error)): ?>
                    <tr>
                        <td colspan="<?= $mostrarColumnaSede ? 8 : 7 ?>" class="users-empty-cell">
                            <div class="users-message users-message-error">
                                <strong>No se pudieron cargar los usuarios</strong>
                                <span><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></span>
                            </div>
                        </td>
                    </tr>
                <?php elseif (empty($usuarios)): ?>
                    <tr>
                        <td colspan="<?= $mostrarColumnaSede ? 8 : 7 ?>" class="users-empty-cell">
                            <div class="users-message">
                                <strong>No hay usuarios registrados</strong>
                                <span>No existen usuarios registrados.</span>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php $numero = 1; ?>
                    <?php foreach ($usuarios as $u): ?>
                    <?php
                        $userId = (int)($u["id"] ?? 0);
                        $esUsuarioActual = $userId === $usuarioActualId;
                        $username = $u["username"] ?? "";
                        $rutUser = $u["rut"] ?? "";
                        $name = $u["name"] ?? "";
                        $lastname = $u["lastname"] ?? "";
                        $email = $u["email"] ?? "";
                        $role = $u["role"] ?? "";
                        $house = $u["house"] ?? "";
                        $status = $u["status"] ?? "";
                        $nombreCompleto = trim($name . " " . $lastname);
                        $inicial = strtoupper(substr($username ?: "?", 0, 1));
                        $statusLower = strtolower(trim($status));
                        if ($statusLower === "activo") {$statusClass = "status-active";}
                        elseif ($statusLower === "retirado") {$statusClass = "status-retired";}
                        else {$statusClass = "status-inactive";}
                        $esHostMasterUsuario = strtolower(trim($role)) === "host master";
                        $nombreSede = !empty($house) ? $house : "Administración central";
                    ?>
                        <tr data-user-id="<?= $userId ?>" data-house="<?= htmlspecialchars($house, ENT_QUOTES, "UTF-8") ?>">
                            <td class="user-number"><?= $numero ?></td>
                            <td>
                                <div class="user-profile">
                                    <div class="user-avatar">
                                        <?= htmlspecialchars($inicial, ENT_QUOTES, "UTF-8") ?>
                                    </div>
                                    <div class="user-name">
                                        <strong><?= htmlspecialchars($username, ENT_QUOTES, "UTF-8") ?></strong>
                                        <span><?= htmlspecialchars($nombreCompleto, ENT_QUOTES, "UTF-8") ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="user-rut">
                                <?= htmlspecialchars($rutUser, ENT_QUOTES, "UTF-8") ?>
                            </td>
                            <td><?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?></td>
                            <?php if ($mostrarColumnaSede): ?>
                                <td>
                                    <span class="house-badge">
                                        <?= htmlspecialchars($nombreSede, ENT_QUOTES, "UTF-8") ?>
                                    </span>
                                </td>
                            <?php endif; ?>
                            <td>
                                <span class="role-badge">
                                    <?= htmlspecialchars($role, ENT_QUOTES, "UTF-8") ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge <?= $statusClass ?>">
                                    <?= htmlspecialchars($status, ENT_QUOTES, "UTF-8") ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <?php if ($esHostMaster || $esAdministracionCentral): ?>
                                        <?php if ($esHostMasterUsuario): ?>
                                            <button class="btn-action btn-delete btn-disabled" type="button" disabled title="La cuenta Host Master está protegida del sistema">
                                                Host Master
                                            </button>
                                        <?php elseif ($esUsuarioActual): ?>
                                            <button class="btn-action btn-delete btn-disabled" type="button" disabled title="No puedes modificar tu propia cuenta desde aquí">
                                                Cuenta actual
                                            </button>
                                        <?php else: ?>
                                            <button class="btn-action btn-edit" type="button" onclick="window.location.href='?vista=editar_usuario&id=<?= $userId ?>'">
                                                Editar
                                            </button>
                                            <button class="btn-action btn-delete" type="button" onclick="eliminarUsuario(<?= $userId ?>)">
                                                Eliminar
                                            </button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="action-no-permission">Solo lectura</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php $numero++; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="pagination-container">
        <div class="pagination-info" id="pagination-info">Mostrando 0 usuarios</div>
        <div class="pagination" id="pagination">
            <button type="button" class="pagination-button pagination-prev" id="pagination-prev">◀</button>
            <div class="pagination-numbers" id="pagination-numbers"></div>
            <button type="button" class="pagination-button pagination-next" id="pagination-next">▶</button>
        </div>
    </div>
</section>
<div id="delete-modal" class="modal-overlay">
    <div class="delete-modal">
        <div class="delete-icon">!</div>
        <h3>¿Eliminar usuario?</h3>
        <p>¿Estás seguro de que deseas eliminar este usuario?</p>
        <span class="delete-warning">Esta acción no se puede deshacer.</span>
        <div class="modal-actions">
            <button type="button" class="modal-cancel" onclick="cerrarModalEliminar()">Cancelar</button>
            <button type="button" class="modal-delete" onclick="confirmarEliminar()">Eliminar</button>
        </div>
    </div>
</div>
<script>
    window.usuarioActualId = <?= $usuarioActualId ?>;
    window.usuarioActualRol = <?= json_encode($rolActual, JSON_UNESCAPED_UNICODE) ?>;
    window.sedeActual = <?= json_encode($esHostMaster || $esAdministracionCentral ? "Todo" : $houseActual, JSON_UNESCAPED_UNICODE) ?>;
    window.esHostMaster = <?= $esHostMaster ? "true" : "false" ?>;
    window.esAdministracionCentral = <?= $esAdministracionCentral ? "true" : "false" ?>; // Añadido aquí
    window.mostrarColumnaSede = <?= $mostrarColumnaSede ? "true" : "false" ?>;
</script>