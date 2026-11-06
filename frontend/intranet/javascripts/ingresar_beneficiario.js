/* ============================================================
   CÁRITAS 2.0 — INGRESAR BENEFICIARIO
============================================================ */

(function () {
    "use strict";

    const API_PROXY = "../includes/creacion.php";

    function obtenerFormularioBeneficiario(contenedor) {
        const doc = contenedor || document;
        return doc.querySelector("#beneficiary-form");
    }

    function inicializarIngresarBeneficiario(contenedor) {
        const formulario = obtenerFormularioBeneficiario(contenedor);

        if (!formulario) {
            console.error("No se encontró el formulario de ingreso de beneficiario.");
            return;
        }

        if (formulario.dataset.jsInicializado === "true") {
            return;
        }

        const botonGuardar = formulario.querySelector("#btn-save");
        const botonCancelar = formulario.querySelector("#btn-cancel");
        const botonAgregarAtencion = formulario.querySelector("#btn-add-attention");
        const contenedorFilas = formulario.querySelector("#attention-rows");
        const contenedorTablaScroll = formulario.querySelector(".history-table-container");

        if (!botonGuardar || !botonCancelar || !botonAgregarAtencion || !contenedorFilas) {
            console.error("Faltan controles del formulario de beneficiario.");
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

        function navegarAAtencionSocial() {
            if (typeof window.cargarVistaIntranet === "function") {
                window.cargarVistaIntranet("atencion_social");
            } else {
                window.location.href = "?vista=atencion_social";
            }
        }

        function obtenerFilasAtencion() {
            return Array.from(contenedorFilas.querySelectorAll(".attention-row"));
        }

        function actualizarBotonesEliminar() {
            const filas = obtenerFilasAtencion();
            filas.forEach(function (fila) {
                const botonEliminar = fila.querySelector(".history-remove-button");
                if (botonEliminar) {
                    botonEliminar.disabled = enviando || filas.length === 1;
                }
            });
        }

        function configurarAlternarParroquia(fila) {
            const checkbox = fila.querySelector(".attention-parish-check");
            const selectLugar = fila.querySelector(".attention-location");
            const inputParroquia = fila.querySelector(".attention-parish");

            if (!checkbox || !selectLugar || !inputParroquia) return;

            checkbox.addEventListener("change", function () {
                if (checkbox.checked) {
                    selectLugar.style.display = "none";
                    selectLugar.value = "";
                    selectLugar.removeAttribute("required");

                    inputParroquia.style.display = "block";
                    inputParroquia.setAttribute("required", "required");
                    inputParroquia.focus();
                } else {
                    inputParroquia.style.display = "none";
                    inputParroquia.value = "";
                    inputParroquia.removeAttribute("required");

                    selectLugar.style.display = "block";
                    selectLugar.setAttribute("required", "required");
                    selectLugar.focus();
                }
            });
        }

        function crearFilaAtencion() {
            const fila = document.createElement("tr");
            fila.className = "attention-row";

            fila.innerHTML = `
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
                    <button type="button" class="history-remove-button" aria-label="Eliminar fila de atención" title="Eliminar fila">
                        −
                    </button>
                </td>
            `;

            configurarAlternarParroquia(fila);
            return fila;
        }

        function obtenerHistorialAtencion() {
            return obtenerFilasAtencion().map(function (fila) {
                const checkboxParroquia = fila.querySelector(".attention-parish-check");
                const esParroquia = checkboxParroquia ? checkboxParroquia.checked : false;
                
                const selectLugar = fila.querySelector(".attention-location");
                const inputParroquia = fila.querySelector(".attention-parish");
                const inputDireccion = fila.querySelector(".attention-address");
                const textareaRazon = fila.querySelector(".attention-observations");

                const lugarSelect = selectLugar ? selectLugar.value.trim() : "";
                const parroquiaInput = inputParroquia ? inputParroquia.value.trim() : "";
                const direccion = inputDireccion ? inputDireccion.value.trim() : "";
                const observaciones = textareaRazon ? textareaRazon.value.trim() : "";

                // Selecciona el lugar adecuado según la opción elegida
                const lugarFinal = esParroquia ? parroquiaInput : lugarSelect;

                return {
                    is_parish: esParroquia,
                    location: lugarFinal,
                    address: direccion || null,
                    observations: observaciones
                };
            });
        }

        function obtenerDatosBeneficiario() {
            const filas = obtenerHistorialAtencion();

            return {
                tipo: "beneficiario",
                rut: formulario.elements.rut.value.trim(), // <--- Capturando RUT
                name: formulario.elements.name.value.trim(),
                lastname: formulario.elements.lastname.value.trim(),
                phone: formulario.elements.phone.value.trim() || null,
                address: formulario.elements.address.value.trim() || null,
                commune: formulario.elements.commune.value.trim() || null,
                house: formulario.elements.house.value,
                social_situation: formulario.elements.social_situation.value,
                program: formulario.elements.program.value || null,
                status: formulario.elements.status.value,
                priority: formulario.elements.priority.value,
                observations: formulario.elements.observations.value.trim() || null,
                attention_history: filas
            };
        }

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
            botonAgregarAtencion.disabled = estado;
            botonGuardar.textContent = estado ? "Registrando..." : "Registrar beneficiario";

            formulario.querySelectorAll("input, select, textarea, .history-remove-button").forEach(function (control) {
                control.disabled = estado;
            });
            actualizarBotonesEliminar();
        }

        const filaInicial = contenedorFilas.querySelector(".attention-row");
        if (filaInicial) {
            configurarAlternarParroquia(filaInicial);
        }

        botonAgregarAtencion.addEventListener("click", function () {
            if (enviando) return;

            const fila = crearFilaAtencion();
            contenedorFilas.appendChild(fila);
            actualizarBotonesEliminar();

            if (contenedorTablaScroll) {
                contenedorTablaScroll.scrollTop = contenedorTablaScroll.scrollHeight;
            }

            fila.querySelector(".attention-location").focus();
        });

        contenedorFilas.addEventListener("click", function (event) {
            const boton = event.target.closest(".history-remove-button");
            if (!boton || enviando) return;

            const filas = obtenerFilasAtencion();
            if (filas.length <= 1) return;

            const fila = boton.closest(".attention-row");
            if (fila) {
                fila.remove();
            }
            actualizarBotonesEliminar();
        });

        botonCancelar.addEventListener("click", function () {
            if (!enviando) navegarAAtencionSocial();
        });

        formulario.addEventListener("submit", async function (event) {
            event.preventDefault();

            if (enviando || !formulario.reportValidity()) return;

            const datos = obtenerDatosBeneficiario();

            const historialIncompleto = datos.attention_history.some(function (atencion) {
                return !atencion.location || !atencion.observations;
            });

            if (historialIncompleto) {
                mostrarNotificacion("warning", "Historial incompleto", "Completa el lugar/parroquia y la razón de cada atención.");
                return;
            }

            cambiarEstadoEnvio(true);

            try {
                const response = await fetch(API_PROXY, {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "Accept": "application/json",
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify(datos)
                });

                const data = await leerRespuesta(response);

                if (response.status === 401) {
                    mostrarNotificacion("error", "Sesión expirada", "Inicia sesión nuevamente para continuar.");
                    window.location.href = "../../login.php";
                    return;
                }

                if (response.status === 403) {
                    throw new Error(obtenerMensajeError(data, "No tienes permiso para registrar este beneficiario."));
                }

                if (!response.ok || data.success !== true) {
                    throw new Error(obtenerMensajeError(data, "No se pudo registrar el beneficiario."));
                }

                const beneficiarioId = data.id || (data.beneficiary && data.beneficiary.id);

                if (!beneficiarioId) {
                    throw new Error("El servidor no confirmó el identificador del beneficiario.");
                }

                mostrarNotificacion("success", "Beneficiario registrado", data.message || "El beneficiario y su historial fueron guardados correctamente.");
                navegarAAtencionSocial();

            } catch (error) {
                console.error("Error al registrar beneficiario:", error);
                mostrarNotificacion("error", "No se pudo completar el registro", error.message || "Ocurrió un error inesperado.");
            } finally {
                cambiarEstadoEnvio(false);
            }
        });

        actualizarBotonesEliminar();
    }

    window.inicializarIngresarBeneficiario = inicializarIngresarBeneficiario;

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", function () {
            inicializarIngresarBeneficiario(document);
        });
    } else {
        inicializarIngresarBeneficiario(document);
    }
})();