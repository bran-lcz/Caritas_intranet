/* ============================================================
   CÁRITAS 2.0 — EDITAR PRODUCTO
============================================================ */

(function () {
    "use strict";

    const BENEFICIARIES_PROXY_URL = "../includes/obtener_beneficiarios.php";

    const CATEGORIAS = [
        "Alimentario",
        "Medicinal",
        "Artículos de primera necesidad",
        "Limpieza",
        "Otros"
    ];

    function mostrarNotificacionLocal(tipo, titulo, mensaje) {
        if (typeof window.mostrarNotificacion === "function") {
            window.mostrarNotificacion(tipo, titulo, mensaje);
        } else {
            console[tipo === "error" ? "error" : "log"](
                titulo + ": " + mensaje
            );
        }
    }

    function obtenerIdProducto(opciones) {
        const idOpciones = Number(opciones && opciones.id);

        if (
            Number.isSafeInteger(idOpciones) &&
            idOpciones > 0
        ) {
            return idOpciones;
        }

        const parametros = new URLSearchParams(window.location.search);
        const idUrl = Number(parametros.get("id"));

        if (
            Number.isSafeInteger(idUrl) &&
            idUrl > 0
        ) {
            return idUrl;
        }

        return null;
    }

    async function solicitarJSON(url, opciones) {
        const headers = {
            "Accept": "application/json",
            ...(opciones && opciones.headers ? opciones.headers : {})
        };

        const respuesta = await fetch(url, {
            credentials: "same-origin",
            ...opciones,
            headers
        });

        const texto = await respuesta.text();
        let resultado = {};

        if (texto) {
            try {
                resultado = JSON.parse(texto);
            } catch {
                console.warn("Respuesta no JSON del servidor:", texto);
            }
        }

        if (!respuesta.ok) {
            throw new Error(
                resultado.detail ||
                resultado.message ||
                `La solicitud falló (${respuesta.status}).`
            );
        }

        if (resultado && resultado.success === false) {
            throw new Error(
                resultado.message ||
                resultado.detail ||
                "La operación no pudo completarse."
            );
        }

        return resultado;
    }

    function seleccionarValor(select, valor, opcionesPermitidas) {
        if (!select) {
            return;
        }

        const valorNormalizado = String(valor ?? "");

        const existe = Array.from(select.options).some(function (opcion) {
            return opcion.value === valorNormalizado;
        });

        if (existe) {
            select.value = valorNormalizado;
            return;
        }

        if (valorNormalizado !== "") {
            const opcion = document.createElement("option");
            opcion.value = valorNormalizado;
            opcion.textContent = valorNormalizado;
            select.appendChild(opcion);
            select.value = valorNormalizado;
        } else {
            select.value = "";
        }
    }

    async function cargarBeneficiarios(beneficiarySelect, idBeneficiarioActual) {
        if (!beneficiarySelect) return;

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
                option.value = String(beneficiary.id);
                option.textContent = `${beneficiary.name} ${beneficiary.lastname || beneficiary.surname || ""}`.trim();
                beneficiarySelect.appendChild(option);
            });

            if (idBeneficiarioActual !== undefined && idBeneficiarioActual !== null) {
                beneficiarySelect.value = String(idBeneficiarioActual);
            }
        } catch (error) {
            console.error("Error al cargar beneficiarios:", error);
            beneficiarySelect.innerHTML = `
                <option value="">No fue posible cargar los beneficiarios</option>
            `;
        }
    }

    function rellenarFormulario(formulario, producto) {
        const campos = [
            "name",
            "category",
            "house",
            "stock",
            "expiration_date",
            "observations"
        ];

        campos.forEach(function (nombre) {
            const campo = formulario.elements.namedItem(nombre);

            if (!campo) {
                return;
            }

            if (nombre === "expiration_date") {
                campo.value = producto[nombre] ? producto[nombre].split("T")[0] : "";
            } else {
                campo.value = producto[nombre] ?? "";
            }
        });

        // Asignar tipo de movimiento (entrada / salida)
        const movementTypeSelect = formulario.querySelector("#movement_type");
        if (movementTypeSelect) {
            movementTypeSelect.value = producto.movement || producto.movement_type || "entrada";
            movementTypeSelect.dispatchEvent(new Event("change"));
        }

        // Asignar cantidad del movimiento
        const inputQuantity = formulario.elements.namedItem("quantity");
        if (inputQuantity) {
            inputQuantity.value = producto.quantity ?? producto.stock ?? 0;
        }

        // Asignar beneficiario actual de forma segura
        const beneficiarySelect = formulario.querySelector("#beneficiary_id");
        if (beneficiarySelect) {
            if (producto.beneficiary_id !== undefined && producto.beneficiary_id !== null) {
                beneficiarySelect.value = String(producto.beneficiary_id);
            } else {
                beneficiarySelect.value = "";
            }
        }

        seleccionarValor(
            formulario.querySelector("#product-category"),
            producto.category,
            CATEGORIAS
        );

        const selectSede = formulario.querySelector("#house");
        if (selectSede) {
            seleccionarValor(selectSede, producto.house, []);
        }

        formulario.querySelector("#product-id").value = String(producto.id);
    }

    function mostrarErrorCarga(contenedor, mensaje) {
        const carga = contenedor.querySelector("#product-edit-loading");
        const formulario = contenedor.querySelector("#product-edit-form");
        const error = contenedor.querySelector("#product-edit-error");
        const texto = contenedor.querySelector("#product-edit-error-text");

        if (carga) carga.hidden = true;
        if (formulario) formulario.hidden = true;
        if (error) error.hidden = false;
        if (texto) texto.textContent = mensaje;
    }

    function ocultarErrorCarga(contenedor) {
        const error = contenedor.querySelector("#product-edit-error");
        if (error) error.hidden = true;
    }

    function obtenerDatosFormulario(formulario) {
        const movementTypeSelect = formulario.querySelector("#movement_type");
        const beneficiarySelect = formulario.querySelector("#beneficiary_id");

        const datos = {};

        datos.name = formulario.elements.namedItem("name").value.trim();
        datos.category = formulario.elements.namedItem("category").value;
        datos.house = formulario.elements.namedItem("house").value;
        datos.stock = Number(formulario.elements.namedItem("stock").value || 0);

        const expirationInput = formulario.elements.namedItem("expiration_date");
        datos.expiration_date = expirationInput && expirationInput.value.trim() !== "" ? expirationInput.value.trim() : null;

        const observationsInput = formulario.elements.namedItem("observations");
        datos.observations = observationsInput && observationsInput.value.trim() !== "" ? observationsInput.value.trim() : null;

        // Si se incluye lógica de movimiento simultáneo en la edición
        if (movementTypeSelect && beneficiarySelect) {
            const movementType = movementTypeSelect.value;
            const quantity = Number(formulario.elements.namedItem("quantity")?.value || 0);
            const beneficiaryValue = beneficiarySelect.value;
            const beneficiaryId = beneficiaryValue ? Number(beneficiaryValue) : null;

            datos.movements = [
                {
                    movement_type: movementType,
                    quantity: quantity,
                    beneficiary_id: beneficiaryId,
                    observations: datos.observations || "Actualización de producto y movimiento."
                }
            ];
        }

        return datos;
    }

    function configurarEventos(contenedor, formulario, id) {
        const botonReintentar = contenedor.querySelector("#btn-retry-product");
        const botonGuardar = contenedor.querySelector("#btn-save-edit-product");
        const pagina = contenedor.querySelector(".inventory-edit-page");
        const movementTypeSelect = formulario.querySelector("#movement_type");
        const beneficiarySelect = formulario.querySelector("#beneficiary_id");

        if (movementTypeSelect && beneficiarySelect) {
            function actualizarBeneficiario() {
                const tipo = movementTypeSelect.value;
                if (tipo === "salida") {
                    beneficiarySelect.disabled = false;
                    beneficiarySelect.required = true;
                } else {
                    beneficiarySelect.value = "";
                    beneficiarySelect.disabled = true;
                    beneficiarySelect.required = false;
                }
            }
            movementTypeSelect.addEventListener("change", actualizarBeneficiario);
            actualizarBeneficiario();
        }

        if (botonReintentar) {
            botonReintentar.addEventListener("click", function () {
                cargarProducto(contenedor, formulario, id);
            });
        }

        formulario.addEventListener("submit", async function (evento) {
            evento.preventDefault();

            if (!formulario.reportValidity()) {
                return;
            }

            const datosProducto = obtenerDatosFormulario(formulario);
            const textoOriginal = botonGuardar.textContent;

            botonGuardar.disabled = true;
            botonGuardar.textContent = "Guardando cambios...";

            if (pagina) {
                pagina.classList.add("processing");
            }

            try {
                const resultado = await solicitarJSON(
                    `../includes/actualizar_dato.php?tipo=inventario&id=${encodeURIComponent(id)}`,
                    {
                        method: "PUT",
                        headers: {
                            "Content-Type": "application/json"
                        },
                        body: JSON.stringify(datosProducto)
                    }
                );

                mostrarNotificacionLocal(
                    "success",
                    "Producto actualizado",
                    resultado.message || "El producto se actualizó correctamente."
                );

                setTimeout(function () {
                    if (typeof window.cargarVistaIntranet === "function") {
                        window.cargarVistaIntranet("inventario");
                    } else {
                        window.location.href = "?vista=inventario";
                    }
                }, 800);

            } catch (error) {
                console.error("Error al actualizar producto:", error);

                mostrarNotificacionLocal(
                    "error",
                    "Error al actualizar",
                    error.message || "No se pudieron guardar los cambios."
                );

            } finally {
                botonGuardar.disabled = false;
                botonGuardar.textContent = textoOriginal;

                if (pagina) {
                    pagina.classList.remove("processing");
                }
            }
        });
    }

    async function cargarProducto(contenedor, formulario, id) {
        const carga = contenedor.querySelector("#product-edit-loading");

        if (carga) {
            carga.hidden = false;
        }

        ocultarErrorCarga(contenedor);
        formulario.hidden = true;

        try {
            const resultado = await solicitarJSON(
                `../includes/obtener_dato.php?tipo=inventario&id=${encodeURIComponent(id)}`,
                {
                    method: "GET"
                }
            );

            const producto = resultado.product || resultado.producto || resultado;

            if (
                !producto ||
                typeof producto !== "object" ||
                Array.isArray(producto) ||
                Number(producto.id) !== id
            ) {
                throw new Error("El servidor no devolvió los datos esperados del producto.");
            }

            // Cargar beneficiarios y luego rellenar formulario
            const beneficiarySelect = formulario.querySelector("#beneficiary_id");
            await cargarBeneficiarios(beneficiarySelect, producto.beneficiary_id);

            rellenarFormulario(formulario, producto);

            if (carga) {
                carga.hidden = true;
            }

            formulario.hidden = false;

        } catch (error) {
            console.error("Error al cargar producto:", error);

            mostrarErrorCarga(
                contenedor,
                error.message || "No se pudo cargar el producto."
            );
        }
    }

    function inicializarEditarProducto(contenedor, opciones = {}) {
        const doc = contenedor || document;
        const formulario = doc.querySelector("#product-edit-form");

        if (!formulario || formulario.dataset.jsInicializado === "true") {
            return;
        }

        formulario.dataset.jsInicializado = "true";

        const id = obtenerIdProducto(opciones);

        if (!id) {
            mostrarErrorCarga(
                doc,
                "No se recibió un ID válido del producto. Vuelve a Inventario y selecciona Editar."
            );
            return;
        }

        configurarEventos(doc, formulario, id);
        cargarProducto(doc, formulario, id);
    }

    window.inicializarEditarProducto = inicializarEditarProducto;

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", function () {
            inicializarEditarProducto(document);
        });
    } else {
        inicializarEditarProducto(document);
    }

})();