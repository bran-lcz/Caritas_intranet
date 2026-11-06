/* ============================================================
   CÁRITAS 2.0 — INGRESAR PRODUCTO Y MOVIMIENTO
============================================================ */

(function () {
    "use strict";

    const API_PROXY = "../includes/creacion.php";
    const BENEFICIARIES_PROXY_URL = "../includes/obtener_beneficiarios.php";

    function obtenerFormularioProducto(contenedor) {
        const doc = contenedor || document;
        return doc.querySelector("#product-form");
    }

    function inicializarIngresarProducto(contenedor) {
        const formulario = obtenerFormularioProducto(contenedor);

        if (!formulario) {
            console.error("No se encontró el formulario de ingreso de producto.");
            return;
        }

        if (formulario.dataset.jsInicializado === "true") {
            return;
        }

        const botonGuardar = formulario.querySelector("#btn-save");
        const botonCancelar = formulario.querySelector("#btn-cancel");
        const beneficiarySelect = formulario.querySelector("#beneficiary_id");
        const movementTypeSelect = formulario.querySelector("#movement_type");

        if (!botonGuardar || !botonCancelar || !beneficiarySelect || !movementTypeSelect) {
            console.error("Faltan controles del formulario de inventario.");
            return;
        }

        formulario.dataset.jsInicializado = "true";
        let enviando = false;

        function mostrarNotificacion(tipo, titulo, mensaje) {
            if (typeof window.mostrarNotificacion === "function") {
                window.mostrarNotificacion(tipo, titulo, mensaje);
                return;
            }
            if (typeof window.guardarNotificacion === "function") {
                window.guardarNotificacion(tipo, titulo, mensaje);
                return;
            }
            console.warn(titulo + ": " + mensaje);
        }

        function navegarAInventario() {
            if (typeof window.cargarVistaIntranet === "function") {
                window.cargarVistaIntranet("inventario");
            } else {
                window.location.href = "?vista=inventario";
            }
        }

        async function cargarBeneficiarios() {
            try {
                const response = await fetch(BENEFICIARIES_PROXY_URL, {
                    method: "GET",
                    credentials: "same-origin",
                    headers: { "Accept": "application/json" }
                });

                if (!response.ok) {
                    throw new Error(`Error HTTP ${response.status}`);
                }

                const data = await response.json();
                const beneficiaries = Array.isArray(data) ? data : (data.beneficiaries || data.data || []);

                beneficiarySelect.innerHTML = `
                    <option value="">Seleccionar beneficiario</option>
                `;

                beneficiaries.forEach(beneficiary => {
                    const option = document.createElement("option");
                    option.value = beneficiary.id; // <--- El value guarda el ID (ej: 4)
                    // Muestra el nombre bonito en el desplegable
                    option.textContent = `${beneficiary.name} ${beneficiary.lastname || beneficiary.surname || ""}`.trim();
                    beneficiarySelect.appendChild(option);
                });
            } catch (error) {
                console.error("Error al cargar beneficiarios:", error);
                beneficiarySelect.innerHTML = `
                    <option value="">No fue posible cargar los beneficiarios</option>
                `;
            }
        }

        function actualizarBeneficiario() {
            const tipo = movementTypeSelect.value;
            
            if (tipo === "salida") {
                beneficiarySelect.disabled = false;
                beneficiarySelect.required = true;
            } else {
                beneficiarySelect.value = "";
                beneficiarySelect.disabled = true;  // <--- Se bloquea si no es salida
                beneficiarySelect.required = false;
            }
        }

        movementTypeSelect.addEventListener("change", actualizarBeneficiario);
        actualizarBeneficiario(); // Ejecutar al cargar para establecer el estado inicial correcto
        cargarBeneficiarios();

        function obtenerMensajeError(data, fallback) {
            if (!data) return fallback;
            if (typeof data.message === "string" && data.message.trim()) return data.message;
            if (typeof data.detail === "string" && data.detail.trim()) return data.detail;
            if (Array.isArray(data.detail)) {
                return data.detail.map(function (error) {
                    return error.msg || "Error de validación.";
                }).join(" ");
            }
            return fallback;
        }

        async function leerRespuesta(response) {
            const texto = await response.text();
            if (!texto) return {};
            try {
                return JSON.parse(texto);
            } catch (error) {
                throw new Error("El servidor devolvió una respuesta que no es JSON.");
            }
        }

        function cambiarEstadoEnvio(estado) {
            enviando = estado;
            formulario.classList.toggle("processing", estado);
            botonGuardar.disabled = estado;
            botonCancelar.disabled = estado;
            botonGuardar.textContent = estado ? "Guardando..." : "Guardar producto";

            formulario.querySelectorAll("input, select, textarea").forEach(function (control) {
                control.disabled = estado;
            });
        }

        botonCancelar.addEventListener("click", function () {
            if (!enviando) navegarAInventario();
        });

        formulario.addEventListener("submit", async function (event) {
            event.preventDefault();

            if (enviando || !formulario.reportValidity()) return;

            const name = formulario.elements.name.value.trim();
            const category = formulario.elements.category.value;
            const house = formulario.elements.house.value;
            const stock = Number(formulario.elements.stock.value);
            const quantity = Number(formulario.elements.quantity.value);
            const movementType = movementTypeSelect.value;
            const expirationDate = formulario.elements.expiration_date.value;
            const observations = formulario.elements.observations.value.trim();
            const beneficiaryValue = beneficiarySelect.value;
            const beneficiaryId = beneficiaryValue ? Number(beneficiaryValue) : null;

            if (movementType === "salida" && beneficiaryId === null) {
                mostrarNotificacion("warning", "Beneficiario requerido", "Debes seleccionar un beneficiario para una salida.");
                return;
            }

            if (movementType === "salida" && quantity > stock) {
                mostrarNotificacion("warning", "Stock insuficiente", "No puedes registrar una salida mayor al stock disponible.");
                return;
            }

            // Estructura adaptada para enviar el producto con su movimiento simultáneo
            const payload = {
                tipo: "inventario",
                name: name,
                category: category,
                house: house,
                stock: stock,
                expiration_date: expirationDate || null,
                observations: observations || null,
                movements: [
                    {
                        movement_type: movementType,
                        quantity: quantity,
                        beneficiary_id: beneficiaryId,
                        observations: observations || "Movimiento inicial de registro."
                    }
                ]
            };

            cambiarEstadoEnvio(true);

            try {
                const response = await fetch(API_PROXY, {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "Accept": "application/json",
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify(payload)
                });

                const data = await leerRespuesta(response);

                if (response.status === 401) {
                    mostrarNotificacion("error", "Sesión expirada", "Inicia sesión nuevamente para continuar.");
                    window.location.href = "../../login.php";
                    return;
                }

                if (response.status === 403) {
                    throw new Error(obtenerMensajeError(data, "No tienes permiso para registrar este producto."));
                }

                if (!response.ok || data.success !== true) {
                    throw new Error(obtenerMensajeError(data, "No fue posible registrar el producto."));
                }

                mostrarNotificacion("success", "Producto registrado", data.message || `${name} fue registrado correctamente.`);
                navegarAInventario();

            } catch (error) {
                console.error("Error al registrar producto:", error);
                mostrarNotificacion("error", "No se pudo completar el registro", error.message || "Ocurrió un error inesperado.");
            } finally {
                cambiarEstadoEnvio(false);
            }
        });
    }

    window.inicializarIngresarProducto = inicializarIngresarProducto;

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", function () {
            inicializarIngresarProducto(document);
        });
    } else {
        inicializarIngresarProducto(document);
    }
})();