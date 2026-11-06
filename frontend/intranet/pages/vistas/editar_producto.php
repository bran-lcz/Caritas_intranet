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
    "Hogar San José"
];

if (!$puedeElegirSede) {
    $sedesPermitidas = in_array(
        $sedeActual,
        $sedesPermitidas,
        true
    ) ? [$sedeActual] : [];
}
?>

<section class="social-page inventory-edit-page">
    <div class="beneficiaries-header">
        <div class="beneficiaries-heading">
            <div class="breadcrumb">
                <a href="?vista=inventario" onclick="event.preventDefault(); window.cargarVistaIntranet('inventario');">Inventario</a>
                <span>/</span>
                <span>Editar producto</span>
            </div>
            <div>
                <h2>Editar producto de bodega</h2>
                <p>
                    Actualiza la información general, categoría, stock, tipo de movimiento,
                    beneficiario y observaciones del producto seleccionado.
                </p>
            </div>
        </div>
    </div>

    <div class="beneficiary-form-card">
        <!-- ESTADO DE CARGA -->
        <div id="product-edit-loading" class="beneficiary-edit-state" role="status" aria-live="polite">
            <span class="beneficiary-edit-spinner" aria-hidden="true"></span>
            <p>Cargando información del producto...</p>
        </div>

        <!-- ESTADO DE ERROR -->
        <div id="product-edit-error" class="beneficiary-edit-message beneficiary-edit-message-error" role="alert" hidden>
            <strong>No se pudo cargar el producto.</strong>
            <p id="product-edit-error-text">
                Comprueba la conexión o verifica si el producto existe.
            </p>
            <button type="button" class="button-secondary" id="btn-retry-product">
                Reintentar
            </button>
        </div>

        <!-- FORMULARIO DE EDICIÓN -->
        <form id="product-edit-form" hidden>
            <input type="hidden" id="product-id" name="id">

            <!-- BLOQUE 1: INFORMACIÓN DEL PRODUCTO -->
            <div class="form-section">
                <div class="form-section-header">
                    <h3>1. Información del producto</h3>
                    <p>Datos principales de identificación y clasificación del artículo.</p>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">Nombre del producto</label>
                        <input type="text" id="name" name="name" maxlength="150" placeholder="Ej: Arroz 1kg, Paracetamol 500mg..." autocomplete="off" required>
                    </div>

                    <div class="form-group">
                        <label for="product-category">Categoría</label>
                        <select id="product-category" name="category" required>
                            <option value="">Seleccione una categoría</option>
                            <option value="Alimentario">Alimentario</option>
                            <option value="Medicinal">Medicinal</option>
                            <option value="Artículos de primera necesidad">Artículos de primera necesidad</option>
                            <option value="Limpieza">Limpieza</option>
                            <option value="Otros">Otros</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="house">Sede responsable</label>
                        <select id="house" name="house" required>
                            <option value="">Seleccione una sede</option>
                            <?php foreach ($sedesPermitidas as $sede): ?>
                                <option value="<?= htmlspecialchars($sede, ENT_QUOTES, "UTF-8") ?>">
                                    <?= htmlspecialchars($sede, ENT_QUOTES, "UTF-8") ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="expiration_date">Fecha de vencimiento</label>
                        <input type="date" id="expiration_date" name="expiration_date">
                    </div>
                </div>
            </div>

            <!-- BLOQUE 2: DETALLE DEL MOVIMIENTO / STOCK INICIAL -->
            <div class="form-section">
                <div class="form-section-header">
                    <h3>2. Movimiento y stock actual</h3>
                    <p>Ajusta el tipo de movimiento, stock y asigna un beneficiario opcional.</p>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="movement_type">Tipo de movimiento</label>
                        <select id="movement_type" name="movement_type" required>
                            <option value="entrada" selected>Entrada</option>
                            <option value="salida">Salida</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="stock">Stock</label>
                        <input type="number" id="stock" name="stock" min="0" step="1" value="0" required>
                        <small>Cantidad actual en almacén.</small>
                    </div>

                    <div class="form-group">
                        <label for="quantity">Cantidad</label>
                        <input type="number" id="quantity" name="quantity" min="0" step="1" value="0" required>
                    </div>

                    <div class="form-group">
                        <label for="beneficiary_id">Beneficiario (Opcional)</label>
                        <select id="beneficiary_id" name="beneficiary_id">
                            <option value="">Seleccionar beneficiario</option>
                            <!-- Se cargará dinámicamente por JS si es necesario -->
                        </select>
                        <small>Útil si este ajuste está asociado a una entrega directa.</small>
                    </div>
                </div>
            </div>

            <!-- BLOQUE 3: OBSERVACIONES GENERALES -->
            <div class="form-section">
                <div class="form-section-header">
                    <h3>3. Observaciones generales</h3>
                    <p>Notas adicionales sobre el producto o la operación realizada.</p>
                </div>

                <div class="form-grid">
                    <div class="form-group form-group-full">
                        <label for="observations">Notas / Comentarios</label>
                        <textarea id="observations" name="observations" rows="4" maxlength="2000" placeholder="Ingrese detalles o comentarios..."></textarea>
                    </div>
                </div>
            </div>

            <!-- ACCIONES -->
            <div class="form-actions">
                <button type="button" class="button-secondary" id="btn-cancel-edit-product" onclick="window.cargarVistaIntranet('inventario');">
                    Cancelar
                </button>
                <button type="submit" class="button-primary" id="btn-save-edit-product">
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>
</section>