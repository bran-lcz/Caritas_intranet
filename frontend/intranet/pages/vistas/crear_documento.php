<?php
/*-------------------------------------------------------------------------
| CÁRITAS 2.0 — EMISIÓN DE DOCUMENTOS Y SOLICITUDES PDF
|--------------------------------------------------------------------------
| Vista para la generación dinámica de comprobantes de Finanzas y RRHH.
--------------------------------------------------------------------------*/

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION["usuario_id"])) {
    http_response_code(401);
    exit("Tu sesión ha expirado.");
}

$accessToken = $_SESSION["access_token"] ?? "";
$usuarioActualData = $_SESSION["usuario_data"] ?? [];
$nombreUsuario = trim(($usuarioActualData["name"] ?? "") . " " . ($usuarioActualData["lastname"] ?? ""));
$rutUsuario = trim($usuarioActualData["rut"] ?? "");
$cargoUsuario = trim($usuarioActualData["role"] ?? "");
$houseUsuario = trim($usuarioActualData["house"] ?? "");

$fechaActualSistema = date("Y-m-d");
?>

<section class="document-create-page">
    <div class="page-header">
        <nav class="breadcrumb" aria-label="Ruta de navegación">
            <a href="?vista=finanzas" data-vista="finanzas" onclick="event.preventDefault(); window.cargarVistaIntranet('finanzas');">
                Finanzas y RRHH
            </a>
            <span class="breadcrumb-separator">/</span>
            <span class="breadcrumb-current">Emitir Documento</span>
        </nav>
        <h1>Generador de Documentos PDF</h1>
        <p>Selecciona el tipo de trámite administrativo e ingresa los datos requeridos para emitir el comprobante oficial.</p>
    </div>

    <div class="form-card">
        <form id="crear-documento-form" autocomplete="off">

            <!-- 1. SELECCIÓN DEL TIPO DE DOCUMENTO -->
            <div class="form-section">
                <div class="form-section-header">
                    <h2>1. Tipo de Documento</h2>
                    <p>Elige la plantilla oficial que deseas emitir.</p>
                </div>
                
                <div class="form-grid">
                    <div class="input-group" style="grid-column: 1 / -1;">
                        <label for="document_type">Plantilla Administrativa</label>
                        <select id="document_type" name="document_type" required>
                            <optgroup label="Finanzas y Tesorería">
                                <option value="solicitud_pago" selected>Solicitud de Pago / Proveedores</option>
                                <option value="solicitud_honorarios">Solicitud de Pago de Honorarios</option>
                                <option value="reembolso">Solicitud de Reembolso de Gastos</option>
                                <option value="fondo_rendir">Rendición de Fondos por Rendir</option>
                            </optgroup>
                            <optgroup label="Recursos Humanos">
                                <option value="cert_antiguedad">Certificado de Antigüedad Laboral</option>
                                <option value="solicitud_vacaciones">Solicitud de Vacaciones</option>
                                <option value="solicitud_prestamo">Solicitud de Préstamo / Anticipo</option>
                                <option value="permiso_goce">Solicitud de Permiso Administrativo</option>
                                <option value="permiso_sin_goce">Solicitud de Permiso (Sin Goce de Sueldo)</option>
                            </optgroup>
                        </select>
                    </div>
                </div>
            </div>

            <!-- 2. DATOS DEL SOLICITANTE -->
            <div class="form-section">
                <div class="form-section-header">
                    <h2>2. Datos del Solicitante</h2>
                    <p>Información del usuario responsable del trámite.</p>
                </div>

                <div class="form-grid">
                    <div class="input-group">
                        <label for="applicant_name">Nombre Completo</label>
                        <input type="text" id="applicant_name" name="applicant_name" value="<?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?>" placeholder="Ingrese nombre completo" required>
                    </div>

                    <div class="input-group">
                        <label for="applicant_rut">RUN / RUT</label>
                        <input type="text" id="applicant_rut" name="applicant_rut" value="<?= htmlspecialchars($rutUsuario, ENT_QUOTES, 'UTF-8') ?>" placeholder="Ej. 12345678-9" required>
                    </div>

                    <div class="input-group">
                        <label for="applicant_charge">Cargo / Función</label>
                        <input type="text" id="applicant_charge" name="applicant_charge" value="<?= htmlspecialchars($cargoUsuario, ENT_QUOTES, 'UTF-8') ?>" placeholder="Ingrese cargo" required>
                    </div>

                    <div class="input-group">
                        <label for="applicant_house">Sede / Programa</label>
                        <input type="text" id="applicant_house" name="applicant_house" value="<?= htmlspecialchars($houseUsuario, ENT_QUOTES, 'UTF-8') ?>" placeholder="Ingrese sede o programa" required>
                    </div>
                </div>
            </div>

            <!-- 3. DETALLES ESPECÍFICOS DEL TRÁMITE (DINÁMICOS) -->
            <div class="form-section">
                <div class="form-section-header">
                    <h2>3. Detalles del Trámite y Específicos</h2>
                    <p>Campos adaptados según la plantilla seleccionada.</p>
                </div>

                <div class="form-grid">
                    <!-- Fechas base -->
                    <div class="input-group">
                        <label for="document_date">Fecha del Documento / Comprobante</label>
                        <input type="date" id="document_date" name="document_date" value="<?= $fechaActualSistema ?>" required>
                    </div>

                    <div class="input-group">
                        <label for="presentation_date">Fecha de Presentación (Sistema)</label>
                        <input type="date" id="presentation_date" name="presentation_date" value="<?= $fechaActualSistema ?>" readonly style="background-color: var(--bg-secondary, #f4f6f9); cursor: not-allowed;">
                    </div>

                    <!-- Campos Proveedor / Solicitud de Pago -->
                    <div class="input-group seccion-dinamica" id="sec-pago-proveedor" style="display: none; grid-column: 1 / -1;">
                        <div class="form-grid" style="margin: 0; padding: 0;">
                            <div class="input-group">
                                <label for="budget_number">N° de Presupuesto</label>
                                <input type="text" id="budget_number" name="budget_number" placeholder="Ej. PRV-2026-01">
                            </div>
                            <div class="input-group">
                                <label for="rut_proveedor">RUT Proveedor</label>
                                <input type="text" id="rut_proveedor" name="rut_proveedor" placeholder="Ej. 76543210-K">
                            </div>
                            <div class="input-group">
                                <label for="provider">Proveedor / Empresa</label>
                                <input type="text" id="provider" name="provider" placeholder="Nombre del proveedor">
                            </div>
                            <div class="input-group">
                                <label for="account_to_charge">Cuenta a Imputar</label>
                                <input type="text" id="account_to_charge" name="account_to_charge" placeholder="Ej. Programas Sociales">
                            </div>
                        </div>
                    </div>

                    <!-- Campos Especiales Honorarios -->
                    <div class="input-group seccion-dinamica" id="sec-honorarios" style="display: none; grid-column: 1 / -1;">
                        <div class="form-grid" style="margin: 0; padding: 0;">
                            <div class="input-group">
                                <label for="mes_pago">Mes de Pago</label>
                                <input type="text" id="mes_pago" name="mes_pago" placeholder="Ej. Agosto 2026">
                            </div>
                            <div class="input-group">
                                <label for="profession">Profesión / Función</label>
                                <input type="text" id="profession" name="profession" placeholder="Ej. Monitor / Psicólogo">
                            </div>
                            <div class="input-group">
                                <label for="n_boleta">N° de Boleta</label>
                                <input type="text" id="n_boleta" name="n_boleta" placeholder="Ej. 1042">
                            </div>
                            <div class="input-group">
                                <label for="monto_mensual_bruto">Monto Mensual Bruto ($)</label>
                                <input type="number" id="monto_mensual_bruto" name="monto_mensual_bruto" value="0" step="1">
                            </div>
                        </div>
                    </div>

                    <!-- Monto general / Préstamos / Reembolsos -->
                    <div class="input-group campo-dinamico" id="grp-amount">
                        <label for="amount">Monto Solicitado ($)</label>
                        <input type="number" id="amount" name="amount" min="1" max="100000000" step="1" placeholder="Ej. 150000">
                    </div>

                    <!-- Rangos de Fechas (Vacaciones / Permisos) -->
                    <div class="input-group campo-dinamico" id="grp-date-start" style="display: none;">
                        <label for="date_start">Fecha de Inicio</label>
                        <input type="date" id="date_start" name="date_start">
                    </div>

                    <div class="input-group campo-dinamico" id="grp-date-end" style="display: none;">
                        <label for="date_end">Fecha de Término / Retorno</label>
                        <input type="date" id="date_end" name="date_end">
                    </div>

                    <!-- Campos específicos RRHH (Antigüedad / Vacaciones / Préstamos) -->
                    <div class="input-group campo-dinamico" id="grp-rrhh-extra" style="display: none; grid-column: 1 / -1;">
                        <div class="form-grid" style="margin: 0; padding: 0;">
                            <div class="input-group">
                                <label for="contract_type">Tipo de Contrato</label>
                                <select id="contract_type" name="contract_type">
                                    <option value="Indefinido">Indefinido</option>
                                    <option value="Plazo Fijo">Plazo Fijo</option>
                                    <option value="Obra o Faena">Obra o Faena</option>
                                </select>
                            </div>
                            <div class="input-group">
                                <label for="start_work_date">Fecha de Inicio de Labores</label>
                                <input type="date" id="start_work_date" name="start_work_date">
                            </div>
                            <div class="input-group">
                                <label for="vacation_balance">Saldo de Días de Vacaciones</label>
                                <input type="number" id="vacation_balance" name="vacation_balance" value="0" min="0">
                            </div>
                            <div class="input-group">
                                <label for="loan_installments">Cuotas de Préstamo / Anticipo</label>
                                <input type="number" id="loan_installments" name="loan_installments" value="1" min="1" max="36">
                            </div>
                        </div>
                    </div>

                    <!-- Datos Bancarios (Reembolsos / Solicitud Pago) -->
                    <div class="input-group seccion-dinamica" id="sec-banco" style="display: none; grid-column: 1 / -1;">
                        <div class="form-grid" style="margin: 0; padding: 0;">
                            <div class="input-group">
                                <label for="bank_name">Banco</label>
                                <input type="text" id="bank_name" name="bank_name" placeholder="Ej. Banco Estado">
                            </div>
                            <div class="input-group">
                                <label for="account_type">Tipo de Cuenta</label>
                                <input type="text" id="account_type" name="account_type" placeholder="Ej. Cuenta Corriente / Vista">
                            </div>
                            <div class="input-group">
                                <label for="account_number">N° de Cuenta</label>
                                <input type="text" id="account_number" name="account_number" placeholder="Número de cuenta">
                            </div>
                        </div>
                    </div>

                    <!-- Observaciones o Motivo -->
                    <div class="input-group" style="grid-column: 1 / -1;">
                        <label for="reason">Observación / Motivo / Justificación</label>
                        <textarea id="reason" name="reason" rows="4" maxlength="1000" placeholder="Detalle la justificación o conceptos del trámite..." required style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: 8px; font: inherit;"></textarea>
                    </div>
                </div>
            </div>

            <!-- BOTONES DE ACCIÓN -->
            <div class="form-actions">
                <button type="button" class="button-secondary" id="btn-cancelar-doc" onclick="window.cargarVistaIntranet('finanzas');">
                    Cancelar
                </button>
                <button type="submit" class="button-primary" id="btn-crear-doc-submit">
                    Generar y Descargar PDF
                </button>
            </div>
        </form>
    </div>
</section>