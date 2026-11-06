<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["usuario_id"])) {
    http_response_code(401);
    exit("Tu sesión ha expirado.");
}

$usuarioActual = $_SESSION["usuario_data"] ?? [];

$rolActual = (string) (
    $_SESSION["rol"]
    ?? ($usuarioActual["role"] ?? "")
);

$sedeActual = (string) (
    $usuarioActual["house"]
    ?? $_SESSION["house"]
    ?? ""
);

$rolesCentrales = [
    "Host Master",
    "Presidente",
    "Secretaría Ejecutiva",
    "Encargado de Voluntariado",
    "Administración"
];

$puedeElegirSede = in_array(
    $rolActual,
    $rolesCentrales,
    true
);

$sedesPermitidas = [
    "Administración central",
    "Casa Cáritas",
    "Casa Esperanza",
    "Hogar San José",
    "Parroquia"
];

if (!$puedeElegirSede) {
    $sedesPermitidas = in_array(
        $sedeActual,
        $sedesPermitidas,
        true
    ) ? [$sedeActual] : [];
}
?>

<section class="social-page beneficiary-create-page">
    <div class="beneficiaries-header">
        <div class="beneficiaries-heading">

            <div class="breadcrumb">
                <a href="?vista=atencion_social" onclick="event.preventDefault(); window.cargarVistaIntranet('atencion_social');">Atención Social</a>
                <span>/</span>
                <span>Ingresar beneficiario</span>
            </div>
            <div>
                <h2>Registro social</h2>
                <p>Registrar un nuevo beneficiario y sus antecedentes de atención.</p>
            </div>
        </div>
    </div>
    <div class="beneficiary-form-card">
        <form id="beneficiary-form">

            <!-- INFORMACIÓN PERSONAL -->
            <div class="form-section">
                <div class="form-section-header">
                    <h3>Información personal</h3>
                    <p>Datos básicos del beneficiario.</p>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">Nombre</label>
                        <input type="text" id="name" name="name" maxlength="100" autocomplete="given-name" placeholder="Ingrese el nombre" required>
                    </div>
                    <div class="form-group">
                        <label for="lastname">Apellidos</label>
                        <input type="text" id="lastname" name="lastname" maxlength="100" autocomplete="family-name" placeholder="Ingrese los apellidos" required>
                    </div>
                    <div class="form-group">
                        <label for="rut">RUT / DNI</label>
                        <input type="text" id="rut" name="rut" maxlength="20" placeholder="Ej. 12345678-9" required>
                    </div>

                    <div class="form-group">
                        <label for="phone">Teléfono</label>
                        <input type="tel" id="phone" name="phone" maxlength="30" autocomplete="tel" placeholder="+56 9 1234 5678">
                    </div>
                    <div class="form-group">
                        <label for="address">Dirección</label>
                        <input type="text" id="address" name="address" maxlength="250" autocomplete="street-address" placeholder="Ingrese la dirección">
                    </div>
                    <div class="form-group">
                        <label for="commune">Comuna</label>
                        <input type="text" id="commune" name="commune" maxlength="100" placeholder="Ingrese la comuna">
                    </div>
                    <div class="form-group">
                        <label for="house">Sede responsable</label>
                        <select id="house" name="house" required>
                            <option value="">Seleccione una sede</option>
                            <?php foreach ($sedesPermitidas as $sede): ?>
                                <option
                                    value="<?= htmlspecialchars(
                                        $sede,
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>"
                                    <?= $sede === $sedeActual
                                        ? "selected"
                                        : "" ?>
                                >
                                    <?= htmlspecialchars(
                                        $sede,
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- INFORMACIÓN SOCIAL -->
            <div class="form-section">
                <div class="form-section-header">
                    <h3>Información social</h3>
                    <p>Situación, programa y seguimiento del beneficiario.</p>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="social_situation">Situación social</label>
                        <select id="social_situation" name="social_situation" required>
                            <option value="">Seleccione una situación</option>
                            <option value="Persona en situación de calle">Persona en situación de calle</option>
                            <option value="Familia vulnerable">Familia vulnerable</option>
                            <option value="Familia migrante">Familia migrante</option>
                            <option value="Adulto mayor">Adulto mayor</option>
                            <option value="Madre embarazada">Madre embarazada</option>
                            <option value="Niño o niña">Niño o niña</option>
                            <option value="Otra situación">Otra situación</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="program">Programa</label>
                        <select id="program" name="program">
                            <option value="">Seleccione un programa</option>
                            <option value="Maternidad e Infancia">Maternidad e Infancia</option>
                            <option value="Ruta Calle">Ruta Calle</option>
                            <option value="Adulto Mayor">Adulto Mayor</option>
                            <option value="Atención Migrante y Familias">Atención Migrante y Familias</option>
                            <option value="Trabajadores y Familias Vulnerables">Trabajadores y Familias Vulnerables</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="status">Estado</label>
                        <select id="status" name="status" required>
                            <option value="Activo">Activo</option>
                            <option value="Inactivo">Inactivo</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="priority">Prioridad</label>
                        <select id="priority" name="priority" required>
                            <option value="Baja">Baja</option>
                            <option value="Normal" selected>Normal</option>
                            <option value="Alta">Alta</option>
                            <option value="Urgente">Urgente</option>
                        </select>
                    </div>
                    <div class="form-group form-group-full">
                        <label for="observations">Observaciones generales</label>
                        <textarea id="observations" name="observations" rows="5" maxlength="2000" placeholder="Ingrese observaciones generales relacionadas con el beneficiario"></textarea>
                    </div>
                </div>
            </div>

            <!-- HISTORIAL DE ATENCIÓN -->
            <div class="form-section beneficiary-history-section">
                <div class="form-section-header">
                    <h3>Historial de atención</h3>
                    <p>
                        Registre los lugares donde se ha brindado atención
                        y los antecedentes relevantes de cada intervención.
                    </p>
                </div>
                <div class="history-info">
                    <strong>Antecedentes de atención</strong>
                    <p>
                        Este historial permite consultar las atenciones
                        registradas y evitar duplicar ayudas por falta de
                        información. Un registro anterior no debe sustituir
                        la evaluación de las necesidades actuales.
                    </p>
                </div>
                <div class="history-toolbar">
                    <div>
                        <strong>Atenciones registradas en este formulario</strong>
                        <p>Agregue una fila por cada antecedente que corresponda.</p>
                    </div>
                    <button type="button" class="history-add-button" id="btn-add-attention">
                        <span aria-hidden="true">+</span>
                        Agregar atención
                    </button>
                </div>
                <div class="history-table-container" role="region" aria-label="Historial de atención, tabla desplazable" tabindex="0">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th scope="col">Lugar de atención</th>
                                <th scope="col">Dirección</th>
                                <th scope="col">Razon</th>
                                <th scope="col" class="history-actions-heading">Acción</th>
                            </tr>
                        </thead>
                        <tbody id="attention-rows">
                            <tr class="attention-row">
                                <td>
                                    <label class="visually-hidden">Lugar de atención</label>
                                    <select name="attention_location[]" class="attention-location" required>
                                        <option value="">Seleccione una sede</option>
                                        <option value="Administración central">Administración central</option>
                                        <option value="Casa Cáritas">Casa Cáritas</option>
                                        <option value="Casa Esperanza">Casa Esperanza</option>
                                        <option value="Hogar San José">Hogar San José</option>
                                    </select>
                                    <input type="text" name="attention_parish[]" class="attention-parish" placeholder="Nombre de la Parroquia" style="display: none;" maxlength="150">
                                    <label class="checkbox-group" style="margin-top: 6px; display: flex; align-items: center; gap: 6px; font-size: 13px; cursor: pointer;">
                                        <input type="checkbox" class="attention-parish-check" value="1">
                                        Es Parroquia
                                    </label>
                                </td>
                                <td>
                                    <label class="visually-hidden">Dirección</label>
                                    <input type="text" name="attention_address[]" class="attention-address" placeholder="Ej: Calle Yaru 2702" maxlength="200">
                                </td>
                                <td>
                                    <label class="visually-hidden">Razon</label>
                                    <textarea name="attention_observations[]" class="attention-observations" rows="2" maxlength="2000" placeholder="Detalle la atención..." required></textarea>
                                </td>
                                <td class="history-actions-cell">
                                    <button type="button" class="history-remove-button" aria-label="Eliminar fila de atención" title="Eliminar fila" disabled>
                                        −
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p class="history-footnote">
                    Puedes agregar varias filas. Al menos una atención deberá
                    completarse para enviar el formulario con el código actual.
                </p>
            </div>

            <!-- ACCIONES -->
            <div class="form-actions">
                <button type="button" class="button-secondary" id="btn-cancel">
                    Cancelar
                </button>
                <button type="submit" class="button-primary" id="btn-save">
                    Registrar beneficiario
                </button>
            </div>
        </form>
    </div>
</section>