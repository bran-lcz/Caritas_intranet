/* ============================================================
   CÁRITAS 2.0 - EDITAR EQUIPO
============================================================ */

(function () {
    "use strict";

    const API_OBTENER = "/../includes/obtener_dato.php";
    const API_ACTUALIZAR = "/../includes/actualizar_dato.php";

    const SEDES = [
        "Administración central",
        "Casa Cáritas",
        "Casa Esperanza",
        "Hogar San José"
    ];

    const ESTADOS = [
        "Activo",
        "Inactivo",
        "En reparación",
        "De baja"
    ];

    const CATEGORIAS = {
        computadoras: {
            nombre: "Computadora",
            campos: [
                { id: "technical_id", label: "ID técnico" },
                { id: "category", label: "Categoría" },
                { id: "brand_model", label: "Marca y modelo" },
                { id: "serial_number", label: "Número de serie" },
                { id: "house", label: "Sede", tipo: "select", opciones: SEDES },
                { id: "processor", label: "Procesador" },
                { id: "ram", label: "Memoria RAM" },
                { id: "storage", label: "Almacenamiento" },
                { id: "operating_system", label: "Sistema operativo" },
                { id: "location", label: "Ubicación" },
                { id: "operational_status", label: "Estado operativo", tipo: "select", opciones: ESTADOS },
                { id: "observations", label: "Observaciones", tipo: "textarea", opcional: true }
            ]
        },

        impresoras: {
            nombre: "Impresora",
            campos: [
                { id: "technical_id", label: "ID técnico" },
                { id: "category", label: "Categoría" },
                { id: "brand_model", label: "Marca y modelo" },
                { id: "serial_number", label: "Número de serie" },
                { id: "house", label: "Sede", tipo: "select", opciones: SEDES },
                { id: "printing_technology", label: "Tecnología de impresión" },
                { id: "supported_formats", label: "Formatos compatibles" },
                { id: "connectivity", label: "Conectividad" },
                { id: "consumables", label: "Consumibles" },
                { id: "location", label: "Ubicación" },
                { id: "operational_status", label: "Estado operativo", tipo: "select", opciones: ESTADOS },
                { id: "observations", label: "Observaciones", tipo: "textarea", opcional: true }
            ]
        },

        pantallas: {
            nombre: "Pantalla",
            campos: [
                { id: "technical_id", label: "ID técnico" },
                { id: "category", label: "Categoría" },
                { id: "brand_model", label: "Marca y modelo" },
                { id: "serial_number", label: "Número de serie" },
                { id: "house", label: "Sede", tipo: "select", opciones: SEDES },
                { id: "inches_resolution", label: "Pulgadas y resolución" },
                { id: "connectivity", label: "Conectividad" },
                { id: "included_accessories", label: "Accesorios incluidos", opcional: true },
                { id: "installation_type", label: "Tipo de instalación" },
                { id: "location", label: "Ubicación" },
                { id: "operational_status", label: "Estado operativo", tipo: "select", opciones: ESTADOS },
                { id: "observations", label: "Observaciones", tipo: "textarea", opcional: true }
            ]
        },

        telefonos: {
            nombre: "Teléfono",
            campos: [
                { id: "technical_id", label: "ID técnico" },
                {
                    id: "phone_type",
                    label: "Tipo de teléfono",
                    tipo: "select",
                    opciones: ["Fijo", "Inteligente"]
                },
                { id: "category", label: "Categoría" },
                { id: "brand_model", label: "Marca y modelo" },
                { id: "serial_number", label: "Número de serie" },
                { id: "house", label: "Sede", tipo: "select", opciones: SEDES },
                { id: "phone_number", label: "Número telefónico", opcional: true },
                { id: "imei", label: "IMEI", opcional: true },
                { id: "operating_system", label: "Sistema operativo", opcional: true },
                { id: "connectivity", label: "Conectividad" },
                { id: "location", label: "Ubicación" },
                { id: "operational_status", label: "Estado operativo", tipo: "select", opciones: ESTADOS },
                { id: "observations", label: "Observaciones", tipo: "textarea", opcional: true }
            ]
        },

        videovigilancias: {
            nombre: "Equipo de videovigilancia",
            campos: [
                { id: "technical_id", label: "ID técnico" },
                { id: "category", label: "Categoría" },
                { id: "brand_model", label: "Marca y modelo" },
                { id: "serial_number", label: "Número de serie" },
                { id: "house", label: "Sede", tipo: "select", opciones: SEDES },
                { id: "channels", label: "Canales" },
                { id: "location", label: "Ubicación" },
                { id: "operational_status", label: "Estado operativo", tipo: "select", opciones: ESTADOS },
                { id: "observations", label: "Observaciones", tipo: "textarea", opcional: true }
            ]
        },

        accesorios: {
            nombre: "Accesorio",
            campos: [
                { id: "technical_id", label: "ID técnico" },
                { id: "category", label: "Categoría" },
                { id: "brand_model", label: "Marca y modelo" },
                { id: "house", label: "Sede", tipo: "select", opciones: SEDES },
                { id: "quantity", label: "Cantidad", tipo: "number" },
                { id: "location", label: "Ubicación" },
                { id: "operational_status", label: "Estado operativo", tipo: "select", opciones: ESTADOS },
                { id: "observations", label: "Observaciones", tipo: "textarea", opcional: true }
            ]
        }
    };

    function escaparHTML(valor) {
        return String(valor ?? "").replace(/[&<>"']/g, caracter => ({
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#39;"
        })[caracter]);
    }

    function crearURL(base, parametros) {
        const consulta = new URLSearchParams(parametros);
        return `${base}?${consulta.toString()}`;
    }

    async function solicitarJSON(url, opciones = {}) {
        const respuesta = await fetch(url, {
            credentials: "same-origin",
            cache: "no-store",
            ...opciones,
            headers: {
                Accept: "application/json",
                ...(opciones.headers || {})
            }
        });

        const texto = await respuesta.text();
        let resultado;

        try {
            resultado = JSON.parse(texto);
        } catch {
            throw new Error("El servidor devolvió una respuesta inesperada.");
        }

        if (!respuesta.ok || resultado.success !== true) {
            throw new Error(
                typeof resultado.message === "string"
                    ? resultado.message
                    : "No se pudo completar la operación."
            );
        }

        return resultado;
    }

    function mostrarError(elemento, mensaje) {
        if (!elemento) return;
        elemento.textContent = mensaje;
        elemento.hidden = false;
        elemento.style.display = "block";
    }

    function limpiarError(elemento) {
        if (!elemento) return;
        elemento.textContent = "";
        elemento.hidden = true;
        elemento.style.display = "none";
    }

    function crearCampo(campo, equipo) {
        const valor = equipo[campo.id] ?? "";
        const idCampo = `edit-field-${campo.id}`;

        let control = "";

        if (campo.tipo === "select") {
            const opciones = campo.opciones.map(opcion => `
                <option
                    value="${escaparHTML(opcion)}"
                    ${String(valor) === opcion ? "selected" : ""}
                >${escaparHTML(opcion)}</option>
            `).join("");

            control = `
                <select
                    id="${idCampo}"
                    name="${campo.id}"
                    ${campo.opcional ? "" : "required"}
                >
                    ${opciones}
                </select>
            `;
        } else if (campo.tipo === "textarea") {
            control = `
                <textarea
                    id="${idCampo}"
                    name="${campo.id}"
                    rows="4"
                    maxlength="2000"
                    ${campo.opcional ? "" : "required"}
                >${escaparHTML(valor)}</textarea>
            `;
        } else {
            control = `
                <input
                    id="${idCampo}"
                    name="${campo.id}"
                    type="${campo.tipo || "text"}"
                    value="${escaparHTML(valor)}"
                    ${campo.tipo === "number" ? 'min="0" step="1"' : ""}
                    ${campo.opcional ? "" : "required"}
                >
            `;
        }

        return `
            <div class="input-group">
                <label for="${idCampo}">
                    ${escaparHTML(campo.label)}
                </label>
                ${control}
            </div>
        `;
    }

    function renderizarCampos(contenedor, configuracion, equipo) {
        contenedor.innerHTML = `
            <section class="dynamic-section">
                <h3>Información del equipo</h3>
                <div class="form-grid">
                    ${configuracion.campos.map(campo => crearCampo(campo, equipo)).join("")}
                </div>
            </section>
        `;
    }

    window.inicializarEditarEquipo = async function (
        contenedor,
        opciones = {}
    ) {
        const pagina = contenedor.querySelector("#editar-equipo-page");

        if (!pagina) return;

        const formulario = pagina.querySelector("#form-editar-equipo");
        const campos = pagina.querySelector("#edit-equipment-fields");
        const carga = pagina.querySelector("#edit-equipment-loading");
        const alerta = pagina.querySelector("#edit-equipment-error");
        const botonGuardar = pagina.querySelector("#btn-guardar-edicion");
        const botonCancelar = pagina.querySelector("#btn-cancelar-edicion");

        // Asegurar estado inicial seguro
        if (botonGuardar) {
            botonGuardar.disabled = true;
        }

        function ocultarCarga() {
            if (carga) {
                carga.hidden = true;
                carga.style.display = "none";
            }
        }

        const parametrosURL = new URLSearchParams(window.location.search);

        const categoria = String(
            opciones.categoria ??
            opciones.tipo ??
            pagina.dataset.tipo ??
            parametrosURL.get("categoria") ??
            parametrosURL.get("tipo") ??
            ""
        ).trim();

        const idRecibido =
            opciones.id ??
            pagina.dataset.id ??
            parametrosURL.get("id");

        const id = (
            idRecibido !== null &&
            idRecibido !== undefined &&
            String(idRecibido).trim() !== ""
        )
            ? Number(idRecibido)
            : NaN;

        const configuracion = CATEGORIAS[categoria];

        if (!configuracion || !Number.isSafeInteger(id) || id < 1) {
            ocultarCarga();
            mostrarError(
                alerta,
                "No se pudo identificar el equipo. Regresa al Catastro Técnico e inténtalo nuevamente."
            );
            return;
        }

        if (botonCancelar) {
            botonCancelar.addEventListener("click", evento => {
                evento.preventDefault();
                if (typeof window.cargarVistaIntranet === "function") {
                    window.cargarVistaIntranet("catastro");
                } else {
                    window.location.href = "intranet.php?vista=catastro";
                }
            });
        }

        if (formulario) {
            formulario.addEventListener("input", () => {
                limpiarError(alerta);
            });
        }

        /* ====================================================
           CARGAR DATOS EXISTENTES
        ==================================================== */

        try {
            const url = crearURL(API_OBTENER, {
                tipo: "catastro",
                id,
                categoria
            });

            const resultado = await solicitarJSON(url);

            if (!resultado.equipment ||
                typeof resultado.equipment !== "object") {
                throw new Error(
                    "La respuesta no contiene los datos del equipo."
                );
            }

            renderizarCampos(
                campos,
                configuracion,
                resultado.equipment
            );

            if (campos) {
                campos.hidden = false;
                campos.style.display = "block";
            }

            ocultarCarga();

            // Desbloquear el botón explícitamente tras cargar con éxito
            if (botonGuardar) {
                botonGuardar.disabled = false;
            }

            // Lógica condicional para teléfonos (Fijo vs Inteligente)
            const tipoTelefonoSelect = campos.querySelector('[name="phone_type"]');
            if (tipoTelefonoSelect) {
                const manejarTelefonoFijo = () => {
                    const esFijo = tipoTelefonoSelect.value === "Fijo";
                    const imeiInput = campos.querySelector('[name="imei"]');
                    const sistemaInput = campos.querySelector('[name="operating_system"]');

                    [imeiInput, sistemaInput].forEach(input => {
                        if (input) {
                            input.disabled = esFijo;
                            if (esFijo) {
                                input.value = "";
                            }
                        }
                    });
                };
                manejarTelefonoFijo();
                tipoTelefonoSelect.addEventListener("change", manejarTelefonoFijo);
            }

        } catch (error) {
            ocultarCarga();
            mostrarError(
                alerta,
                error.message || "No se pudo cargar el equipo."
            );
            return;
        }

        /* ====================================================
           GUARDAR CAMBIOS
        ==================================================== */

        if (formulario) {
            formulario.addEventListener("submit", async evento => {
                evento.preventDefault();

                if (botonGuardar && botonGuardar.disabled) {
                    return;
                }

                limpiarError(alerta);

                const textoOriginal = botonGuardar ? botonGuardar.textContent : "Guardar cambios";

                if (botonGuardar) {
                    botonGuardar.disabled = true;
                    botonGuardar.textContent = "Guardando...";
                }

                try {
                    const datosFormulario = new FormData(formulario);
                    const datos = {};

                    configuracion.campos.forEach(campo => {
                        const inputElem = formulario.querySelector(`[name="${campo.id}"]`);
                        if (inputElem && inputElem.disabled) {
                            return; // Omitir campos deshabilitados
                        }

                        const valor = datosFormulario.get(campo.id);

                        if (campo.tipo === "number") {
                            datos[campo.id] = valor === "" ? null : Number(valor);
                        } else if (campo.opcional && !String(valor ?? "").trim()) {
                            datos[campo.id] = null;
                        } else {
                            datos[campo.id] = String(valor ?? "").trim();
                        }
                    });

                    const url = crearURL(API_ACTUALIZAR, {
                        tipo: "catastro",
                        id,
                        categoria
                    });

                    const resultado = await solicitarJSON(url, {
                        method: "PUT",
                        headers: {
                            "Content-Type": "application/json"
                        },
                        body: JSON.stringify(datos)
                    });

                    if (typeof window.mostrarNotificacion === "function") {
                        window.mostrarNotificacion(
                            "success",
                            "Equipo actualizado",
                            resultado.message || "Los cambios se guardaron correctamente."
                        );
                    }

                    setTimeout(() => {
                        if (typeof window.cargarVistaIntranet === "function") {
                            window.cargarVistaIntranet("catastro");
                        } else {
                            window.location.href = "intranet.php?vista=catastro";
                        }
                    }, 800);

                } catch (error) {
                    mostrarError(
                        alerta,
                        error.message || "No se pudieron guardar los cambios."
                    );
                } finally {
                    if (botonGuardar) {
                        botonGuardar.textContent = textoOriginal;
                        botonGuardar.disabled = false;
                    }
                }
            });
        }
    };

})();