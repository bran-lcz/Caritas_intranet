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

<section class="social-page inventory-create-page">
    <div class="beneficiaries-header">
        <div class="beneficiaries-heading">
            <div class="breadcrumb">
                <a href="?vista=inventario" onclick="event.preventDefault(); window.cargarVistaIntranet('inventario');">Inventario</a>
                <span>/</span>
                <span>Nuevo producto y movimiento</span>
            </div>
            <div>
                <h2>Gestión de Almacén</h2>
                <p>Registra un nuevo producto junto con su movimiento o lote inicial en el inventario.</p>
            </div>
        </div>
    </div>

    <div class="beneficiary-form-card">
        <form id="product-form">
            <input type="hidden" name="tipo" value="inventario">

            <!-- BLOQUE 1: INFORMACIÓN DEL PRODUCTO -->
            <div class="form-section">
                <div class="form-section-header">
                    <h3>1. Información del producto</h3>
                    <p>Datos principales para dar de alta el artículo en el almacén.</p>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">Nombre del producto</label>
                        <input type="text" id="name" name="name" maxlength="150" placeholder="Ej: Arroz 1kg, Paracetamol 500mg..." autocomplete="off" required>
                    </div>

                    <div class="form-group">
                        <label for="category">Categoría</label>
                        <select id="category" name="category" required>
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
                                <option
                                    value="<?= htmlspecialchars($sede, ENT_QUOTES, "UTF-8") ?>"
                                    <?= $sede === $sedeActual ? "selected" : "" ?>
                                >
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
                    <h3>2. Movimiento y stock inicial</h3>
                    <p>Define la cantidad inicial y el tipo de movimiento con el que ingresa el producto.</p>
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
                        <small>Cantidad correspondiente a este registro inicial.</small>
                    </div>

                    <div class="form-group">
                        <label for="quantity">Cantidad</label> <!-- <--- Cambiado aquí -->
                        <input type="number" id="quantity" name="quantity" min="0" step="1" value="0" required> <!-- <--- Cambiado aquí -->
                    </div>

                    <div class="form-group">
                        <label for="beneficiary_id">Beneficiario (Opcional)</label>
                        <select id="beneficiary_id" name="beneficiary_id">
                            <option value="">Seleccionar beneficiario</option>
                            <!-- Se cargará dinámicamente por JS -->
                        </select>
                        <small>Útil si el primer movimiento está asociado a una entrega directa.</small>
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

            <!-- BOTONES DE ACCIÓN -->
            <div class="form-actions">
                <button type="button" class="button-secondary" id="btn-cancel" onclick="window.cargarVistaIntranet('inventario');">
                    Cancelar
                </button>
                <button type="submit" class="button-primary" id="btn-save">
                    Guardar producto
                </button>
            </div>
        </form>
    </div>
</section>