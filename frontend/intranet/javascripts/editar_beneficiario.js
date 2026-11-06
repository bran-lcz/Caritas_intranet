/* ============================================================
   CÁRITAS 2.0 — EDITAR BENEFICIARIO
============================================================ */

(function () {
    "use strict";

    const API_OBTENER = "../includes/obtener_dato.php";
    const API_ACTUALIZAR = "../includes/actualizar_dato.php";
    const API_HISTORIAL = "../includes/beneficiary_attentions.php";
    const API_GESTIONAR_ATENCION = "../includes/crear_eliminar_atencion_beneficiario.php";
    let atencionGuardando = false;
    let atencionAEliminar = null; // <--- Variable para rastrear la atención seleccionada para eliminar

    const SEDES = [
        "Administración central",
        "Casa Cáritas",
        "Casa Esperanza",
        "Hogar San José",
        "Parroquia"
    ];

    const SITUACIONES = [
        "Persona en situación de calle",
        "Familia vulnerable",
        "Familia migrante",
        "Adulto mayor",
        "Madre embarazada",
        "Niño o niña",
        "Otra situación"
    ];

    const PROGRAMAS = [
        "Maternidad e Infancia",
        "Ruta Calle",
        "Adulto Mayor",
        "Atención Migrante y Familias",
        "Trabajadores y Familias Vulnerables"
    ];

    const ESTADOS = ["Activo", "Inactivo"];
    const PRIORIDADES = ["Baja", "Normal", "Alta", "Urgente"];

    function mostrarNotificacionLocal(tipo, titulo, mensaje) {
        if (typeof window.mostrarNotificacion === "function") {
            window.mostrarNotificacion(tipo, titulo, mensaje);
        } else {
            console[tipo === "error" ? "error" : "log"](
                titulo + ": " + mensaje
            );
        }
    }

    function escaparHTML(valor) {
        return String(valor ?? "").replace(/[&<>"']/g, function (caracter) {
            return {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            }[caracter];
        });
    }

    function obtenerIdBeneficiario(opciones) {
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
        const respuesta = await fetch(url, {
            credentials: "same-origin",
            headers: {
                "Accept": "application/json",
                ...(opciones && opciones.headers ? opciones.headers : {})
            },
            ...opciones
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
                resultado.message ||
                resultado.detail ||
                `La solicitud falló (${respuesta.status}).`
            );
        }

        if (resultado && resultado.success === false) {
            throw new Error(
                resultado.message ||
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

        if (
            valorNormalizado !== "" &&
            opcionesPermitidas &&
            opcionesPermitidas.includes(valorNormalizado)
        ) {
            const opcion = document.createElement("option");
            opcion.value = valorNormalizado;
            opcion.textContent = valorNormalizado;
            select.appendChild(opcion);
            select.value = valorNormalizado;
        } else if (valorNormalizado !== "") {
            const opcion = document.createElement("option");
            opcion.value = valorNormalizado;
            opcion.textContent = valorNormalizado;
            select.appendChild(opcion);
            select.value = valorNormalizado;
        } else {
            select.value = "";
        }
    }

    function rellenarFormulario(formulario, beneficiario) {
        const campos = [
            "rut",
            "name",
            "lastname",
            "phone",
            "address",
            "commune",
            "social_situation",
            "program",
            "status",
            "priority",
            "observations"
        ];

        campos.forEach(function (nombre) {
            const campo = formulario.elements.namedItem(nombre);

            if (!campo) {
                return;
            }

            campo.value = beneficiario[nombre] ?? "";
        });

        seleccionarValor(
            formulario.querySelector("#house"),
            beneficiario.house,
            SEDES
        );

        seleccionarValor(
            formulario.querySelector("#social_situation"),
            beneficiario.social_situation,
            SITUACIONES
        );

        seleccionarValor(
            formulario.querySelector("#program"),
            beneficiario.program,
            PROGRAMAS
        );

        seleccionarValor(
            formulario.querySelector("#status"),
            beneficiario.status || "Activo",
            ESTADOS
        );

        seleccionarValor(
            formulario.querySelector("#priority"),
            beneficiario.priority || "Normal",
            PRIORIDADES
        );

        formulario.querySelector("#beneficiary-id").value =
            String(beneficiario.id);
    }

    function obtenerMensajeError(resultado, mensajePorDefecto) {
        if (!resultado) {
            return mensajePorDefecto;
        }

        if (typeof resultado.message === "string") {
            return resultado.message;
        }

        if (typeof resultado.detail === "string") {
            return resultado.detail;
        }

        if (Array.isArray(resultado.detail)) {
            return resultado.detail
                .map(function (error) {
                    return error.msg || "Dato no válido.";
                })
                .join(" ");
        }

        return mensajePorDefecto;
    }

    function mostrarErrorCarga(contenedor, mensaje) {
        const carga = contenedor.querySelector(
            "#beneficiary-edit-loading"
        );

        const formulario = contenedor.querySelector(
            "#beneficiary-edit-form"
        );

        const error = contenedor.querySelector(
            "#beneficiary-edit-error"
        );

        const texto = contenedor.querySelector(
            "#beneficiary-edit-error-text"
        );

        if (carga) {
            carga.hidden = true;
        }

        if (formulario) {
            formulario.hidden = true;
        }

        if (error) {
            error.hidden = false;
        }

        if (texto) {
            texto.textContent = mensaje;
        }
    }

    function ocultarErrorCarga(contenedor) {
        const error = contenedor.querySelector(
            "#beneficiary-edit-error"
        );

        if (error) {
            error.hidden = true;
        }
    }

    function mostrarEstadoHistorial(contenedor, estado, mensaje) {
        const carga = contenedor.querySelector("#beneficiary-history-loading");
        const error = contenedor.querySelector("#beneficiary-history-error");
        const vacio = contenedor.querySelector("#beneficiary-history-empty");
        const contenido = contenedor.querySelector("#beneficiary-history-content");
        const textoError = contenedor.querySelector("#beneficiary-history-error-text");

        if (carga) carga.hidden = estado !== "cargando";
        if (error) error.hidden = estado !== "error";
        if (vacio) vacio.hidden = estado !== "vacio";
        if (contenido) contenido.hidden = estado !== "contenido";
        if (textoError && mensaje) textoError.textContent = mensaje;
    }

    function configurarAlternarParroquia(fila) {
        const checkbox = fila.querySelector(".attention-parish-check");
        const selectLugar = fila.querySelector(".attention-location");
        const inputParroquia = fila.querySelector(".attention-parish");

        if (!checkbox || !selectLugar || !inputParroquia) {
            return;
        }

        const esBloqueada = fila.dataset.saved === "true" || checkbox.disabled;

        function actualizarCampos() {
            const esParroquia = checkbox.checked;

            selectLugar.style.display = esParroquia ? "none" : "block";
            inputParroquia.style.display = esParroquia ? "block" : "none";

            if (!esBloqueada) {
                selectLugar.disabled = esParroquia;
                inputParroquia.disabled = !esParroquia;

                selectLugar.required = !esParroquia;
                inputParroquia.required = esParroquia;

                if (esParroquia) {
                    selectLugar.value = "";
                } else {
                    inputParroquia.value = "";
                }
            } else {
                selectLugar.disabled = true;
                inputParroquia.disabled = true;
            }
        }

        if (!esBloqueada) {
            checkbox.addEventListener("change", actualizarCampos);
        }
        actualizarCampos();
    }

    function crearFilaAtencion(atencion = null) {
        const fila = document.createElement("tr");
        fila.className = "attention-row";

        const esExistente = Boolean(atencion);
        const esParroquia = esExistente && (
            String(atencion.location_type || "").toLowerCase() === "parroquia" ||
            Boolean(atencion.parish_name)
        );

        const lugar = esParroquia ? "" : (atencion?.site_name || atencion?.location || "");
        const parroquia = esParroquia ? (atencion?.parish_name || atencion?.location || "") : "";
        const direccion = atencion?.address || "";
        const motivo = atencion?.reason || atencion?.request || atencion?.observations || "";

        if (esExistente) {
            fila.dataset.attentionId = String(atencion.id);
            fila.dataset.saved = "true";
        } else {
            fila.dataset.saved = "false";
        }

        fila.innerHTML = `
            <td>
                <label class="visually-hidden">Lugar de atención</label>
                <select name="attention_location[]" class="attention-location" ${esExistente ? "disabled" : (esParroquia ? "style='display:none;'" : "required")}>
                    <option value="">Seleccione una sede</option>
                    <option value="Administración central" ${lugar === "Administración central" ? "selected" : ""}>Administración central</option>
                    <option value="Casa Cáritas" ${lugar === "Casa Cáritas" ? "selected" : ""}>Casa Cáritas</option>
                    <option value="Casa Esperanza" ${lugar === "Casa Esperanza" ? "selected" : ""}>Casa Esperanza</option>
                    <option value="Hogar San José" ${lugar === "Hogar San José" ? "selected" : ""}>Hogar San José</option>
                    <option value="Parroquia" ${lugar === "Parroquia" ? "selected" : ""}>Parroquia</option>
                </select>
                <input type="text" name="attention_parish[]" class="attention-parish" placeholder="Nombre de la Parroquia" value="${escaparHTML(parroquia)}" ${esExistente ? "disabled" : (esParroquia ? "" : "style='display: none;' disabled")} maxlength="150">
                <label class="checkbox-group" style="margin-top: 6px; display: flex; align-items: center; gap: 6px; font-size: 13px; cursor: pointer;">
                    <input type="checkbox" class="attention-parish-check" value="1" ${esParroquia ? "checked" : ""} ${esExistente ? "disabled" : ""}>
                    Es Parroquia
                </label>
            </td>
            <td>
                <label class="visually-hidden">Dirección</label>
                <input type="text" name="attention_address[]" class="attention-address" placeholder="Ej: Calle Yaru 2702" value="${escaparHTML(direccion)}" maxlength="250" ${esExistente ? "disabled" : ""}>
            </td>
            <td>
                <label class="visually-hidden">Razón</label>
                <textarea name="attention_observations[]" class="attention-observations" rows="2" maxlength="1000" placeholder="Detalle la atención..." required ${esExistente ? "disabled" : ""}>${escaparHTML(motivo)}</textarea>
            </td>
            <td class="history-actions-cell">
                ${esExistente ? `
                    <button type="button" class="history-remove-button" aria-label="Eliminar atención" title="Eliminar atención" data-action="delete">
                        −
                    </button>
                ` : `
                    <div style="display: flex; gap: 6px; justify-content: center; align-items: center;">
                        <button type="button" class="history-save-button" aria-label="Registrar atención" title="Registrar nueva atención" style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border: 1px solid #B8E5B8; border-radius: 8px; background: #F5FFF5; color: #34A634; font-size: 20px; line-height: 1; cursor: pointer;">
                            ✓
                        </button>
                        <button type="button" class="history-remove-local-button" aria-label="Eliminar fila" title="Eliminar esta fila vacía" style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border: 1px solid #E5B8B8; border-radius: 8px; background: #FFF5F5; color: #A63434; font-size: 22px; line-height: 1; cursor: pointer;">
                            −
                        </button>
                    </div>
                `}
            </td>
        `;

        configurarAlternarParroquia(fila);
        return fila;
    }

    function renderizarHistorial(contenedor, atenciones) {
        const cuerpo = contenedor.querySelector("#attention-rows");
        if (!cuerpo) return;

        cuerpo.replaceChildren();

        if (!Array.isArray(atenciones) || atenciones.length === 0) {
            mostrarEstadoHistorial(contenedor, "vacio");
            return;
        }

        atenciones.forEach(function (atencion) {
            cuerpo.appendChild(crearFilaAtencion(atencion));
        });

        mostrarEstadoHistorial(contenedor, "contenido");
    }

    async function cargarHistorial(contenedor, id) {
        mostrarEstadoHistorial(contenedor, "cargando");

        try {
            const url = API_HISTORIAL + "?id=" + encodeURIComponent(id);
            const resultado = await solicitarJSON(url, { method: "GET" });

            let atenciones = Array.isArray(resultado)
                ? resultado
                : (resultado.attentions || resultado.atenciones || resultado.data || []);

            renderizarHistorial(contenedor, atenciones);
        } catch (error) {
            console.error("Error al cargar el historial:", error);
            mostrarEstadoHistorial(contenedor, "error", error.message || "No se pudo cargar el historial.");
        }
    }

    async function registrarAtencionNueva(contenedor, idBeneficiario, fila, boton) {
        if (atencionGuardando) return;

        const checkbox = fila.querySelector(".attention-parish-check");
        const selectLugar = fila.querySelector(".attention-location");
        const inputParroquia = fila.querySelector(".attention-parish");
        const campoDireccion = fila.querySelector(".attention-address");
        const campoMotivo = fila.querySelector(".attention-observations");

        const esParroquia = Boolean(checkbox?.checked);
        const datosAtencion = {
            location_type: esParroquia ? "Parroquia" : "Sede",
            site_name: esParroquia ? null : (selectLugar?.value.trim() || null),
            parish_name: esParroquia ? (inputParroquia?.value.trim() || null) : null,
            address: campoDireccion?.value.trim() || null,
            request: "Solicitud de asistencia social",
            reason: campoMotivo?.value.trim() || null,
            attention_date: null
        };

        if ((esParroquia && !datosAtencion.parish_name) || (!esParroquia && !datosAtencion.site_name)) {
            mostrarNotificacionLocal("warning", "Lugar incompleto", esParroquia ? "Ingrese el nombre de la parroquia." : "Seleccione una sede.");
            return;
        }

        if (!datosAtencion.reason) {
            mostrarNotificacionLocal("warning", "Falta la razón", "Ingrese los antecedentes de la atención.");
            return;
        }

        atencionGuardando = true;
        boton.disabled = true;
        boton.textContent = "…";

        try {
            await solicitarJSON(
                API_GESTIONAR_ATENCION + "?id=" + encodeURIComponent(idBeneficiario),
                {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(datosAtencion)
                }
            );

            mostrarNotificacionLocal("success", "Atención registrada", "La atención se agregó correctamente al historial.");
            await cargarHistorial(contenedor, idBeneficiario);
        } catch (error) {
            console.error("Error al registrar atención:", error);
            mostrarNotificacionLocal("error", "No se pudo registrar", error.message || "Ocurrió un error.");
            boton.disabled = false;
            boton.textContent = "✓";
        } finally {
            atencionGuardando = false;
        }
    }

    function eliminarAtencion(contenedor, idBeneficiario, fila, boton) {
        if (atencionGuardando) return;

        const todasLasFilas = contenedor.querySelectorAll(".attention-row");
        if (todasLasFilas.length <= 1) {
            mostrarNotificacionLocal(
                "warning", 
                "No se puede eliminar", 
                "El beneficiario debe mantener al menos una atención registrada en su historial."
            );
            return;
        }

        const atencionId = Number(fila.dataset.attentionId);
        if (!Number.isInteger(atencionId) || atencionId < 1) return;

        atencionAEliminar = { idBeneficiario, atencionId, fila, boton };

        const modalEliminar = contenedor.querySelector("#delete-modal") || document.querySelector("#delete-modal");
        if (!modalEliminar) {
            const modalGlobal = document.querySelector("#delete-modal");
            if (modalGlobal) {
                modalGlobal.classList.add("show");
                modalGlobal.setAttribute("aria-hidden", "false");
            }
            return;
        }

        const textoModal = modalEliminar.querySelector("#delete-beneficiary-text") || modalEliminar.querySelector("p");
        if (textoModal) {
            textoModal.textContent = "¿Estás seguro de que deseas eliminar esta atención del historial?";
        }

        modalEliminar.classList.add("show");
        modalEliminar.setAttribute("aria-hidden", "false");
    }

    async function confirmarEliminacionAtencion(contenedor) {
        if (!atencionAEliminar || atencionGuardando) return;

        const { idBeneficiario, atencionId, fila, boton } = atencionAEliminar;
        const modalEliminar = contenedor.querySelector("#delete-modal") || document.querySelector("#delete-modal");

        atencionGuardando = true;
        if (boton) {
            boton.disabled = true;
            boton.textContent = "…";
        }

        try {
            await solicitarJSON(
                API_GESTIONAR_ATENCION + "?id=" + encodeURIComponent(idBeneficiario) + "&atencion_id=" + encodeURIComponent(atencionId),
                { method: "DELETE" }
            );

            if (modalEliminar) {
                modalEliminar.classList.remove("show");
                modalEliminar.setAttribute("aria-hidden", "true");
            }

            mostrarNotificacionLocal("success", "Atención eliminada", "La atención se eliminó correctamente.");
            await cargarHistorial(contenedor, idBeneficiario);
        } catch (error) {
            console.error("Error al eliminar atención:", error);
            mostrarNotificacionLocal("error", "No se pudo eliminar", error.message || "Ocurrió un error.");
            if (boton) {
                boton.disabled = false;
                boton.textContent = "−";
            }
        } finally {
            atencionGuardando = false;
            atencionAEliminar = null;
        }
    }

    function configurarModalEliminacionAtencion(contenedor) {
        const modalEliminar = contenedor.querySelector("#delete-modal") || document.querySelector("#delete-modal");
        if (!modalEliminar) return;

        const botonCancelar = modalEliminar.querySelector("#btn-cancel-delete") || modalEliminar.querySelector(".modal-cancel");
        const botonConfirmar = modalEliminar.querySelector("#btn-confirm-delete") || modalEliminar.querySelector(".modal-delete");

        botonCancelar?.addEventListener("click", function () {
            modalEliminar.classList.remove("show");
            modalEliminar.setAttribute("aria-hidden", "true");
            atencionAEliminar = null;
        });

        botonConfirmar?.addEventListener("click", function () {
            confirmarEliminacionAtencion(contenedor);
        });

        modalEliminar.addEventListener("click", function (evento) {
            if (evento.target === modalEliminar) {
                modalEliminar.classList.remove("show");
                modalEliminar.setAttribute("aria-hidden", "true");
                atencionAEliminar = null;
            }
        });
    }

    function configurarEventosHistorial(contenedor, idBeneficiario) {
        const botonAgregar = contenedor.querySelector("#btn-add-attention");
        const cuerpo = contenedor.querySelector("#attention-rows");
        const tablaScroll = contenedor.querySelector(".history-table-container");

        configurarModalEliminacionAtencion(contenedor);

        botonAgregar?.addEventListener("click", function () {
            if (atencionGuardando) return;

            const fila = crearFilaAtencion();
            cuerpo.appendChild(fila);

            mostrarEstadoHistorial(contenedor, "contenido");

            if (tablaScroll) {
                tablaScroll.scrollTop = tablaScroll.scrollHeight;
            }

            fila.querySelector(".attention-location")?.focus();
        });

        cuerpo?.addEventListener("click", function (evento) {
            const botonGuardar = evento.target.closest(".history-save-button");
            const botonEliminarLocal = evento.target.closest(".history-remove-local-button");
            const botonRemoto = evento.target.closest(".history-remove-button");

            const fila = evento.target.closest(".attention-row");
            if (!fila || atencionGuardando) return;

            if (botonGuardar) {
                registrarAtencionNueva(contenedor, idBeneficiario, fila, botonGuardar);
                return;
            }

            if (botonEliminarLocal) {
                fila.remove();
                const totalFilas = cuerpo.querySelectorAll(".attention-row");
                if (totalFilas.length === 0) {
                    mostrarEstadoHistorial(contenedor, "vacio");
                }
                return;
            }

            if (botonRemoto) {
                eliminarAtencion(contenedor, idBeneficiario, fila, botonRemoto);
                return;
            }
        });

        contenedor.querySelector("#btn-retry-history")?.addEventListener("click", function () {
            cargarHistorial(contenedor, idBeneficiario);
        });
    }

    function obtenerDatosFormulario(formulario) {
        const datos = {};

        datos.rut = formulario.elements.namedItem("rut").value.trim();
        datos.name = formulario.elements.namedItem("name").value.trim();
        datos.lastname = formulario.elements.namedItem("lastname").value.trim();
        
        const phoneInput = formulario.elements.namedItem("phone");
        datos.phone = phoneInput && phoneInput.value.trim() !== "" ? phoneInput.value.trim() : null;

        const addressInput = formulario.elements.namedItem("address");
        datos.address = addressInput && addressInput.value.trim() !== "" ? addressInput.value.trim() : null;

        const communeInput = formulario.elements.namedItem("commune");
        datos.commune = communeInput && communeInput.value.trim() !== "" ? communeInput.value.trim() : null;

        datos.house = formulario.elements.namedItem("house").value;
        datos.social_situation = formulario.elements.namedItem("social_situation").value;

        const programInput = formulario.elements.namedItem("program");
        datos.program = programInput && programInput.value !== "" ? programInput.value : null;

        datos.status = formulario.elements.namedItem("status").value;
        datos.priority = formulario.elements.namedItem("priority").value;

        const observationsInput = formulario.elements.namedItem("observations");
        datos.observations = observationsInput && observationsInput.value.trim() !== "" ? observationsInput.value.trim() : null;

        return datos;
    }

    function configurarEventos(contenedor, formulario, id) {
        const botonCancelar = contenedor.querySelector(
            "#btn-cancel-edit-beneficiary"
        );

        const botonReintentar = contenedor.querySelector(
            "#btn-retry-beneficiary"
        );

        const botonGuardar = contenedor.querySelector(
            "#btn-save-edit-beneficiary"
        );

        const pagina = contenedor.querySelector(
            ".beneficiary-edit-page"
        );

        if (botonCancelar) {
            botonCancelar.addEventListener("click", function () {
                if (typeof window.cargarVistaIntranet === "function") {
                    window.cargarVistaIntranet("atencion_social");
                }
            });
        }

        if (botonReintentar) {
            botonReintentar.addEventListener("click", function () {
                cargarBeneficiario(contenedor, formulario, id);
            });
        }

        configurarEventosHistorial(contenedor, id);

        formulario.addEventListener("submit", async function (evento) {
            evento.preventDefault();

            if (!formulario.reportValidity()) {
                return;
            }

            const datosBeneficiario = obtenerDatosFormulario(formulario);
            const textoOriginal = botonGuardar.textContent;

            botonGuardar.disabled = true;
            botonGuardar.textContent = "Guardando cambios...";

            if (pagina) {
                pagina.classList.add("processing");
            }

            try {
                const resultado = await solicitarJSON(
                    API_ACTUALIZAR +
                        "?tipo=beneficiario&id=" + encodeURIComponent(id),
                    {
                        method: "PUT",
                        headers: {
                            "Content-Type": "application/json"
                        },
                        body: JSON.stringify(datosBeneficiario)
                    }
                );

                mostrarNotificacionLocal(
                    "success",
                    "Beneficiario actualizado",
                    resultado.message ||
                        "Los datos del beneficiario se actualizaron correctamente."
                );

                setTimeout(function () {
                    if (typeof window.cargarVistaIntranet === "function") {
                        window.cargarVistaIntranet("atencion_social");
                    }
                }, 800);

            } catch (error) {
                console.error("Error al actualizar beneficiario:", error);

                mostrarNotificacionLocal(
                    "error",
                    "Error al actualizar",
                    error.message ||
                        "No se pudieron guardar los cambios."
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

    async function cargarBeneficiario(contenedor, formulario, id) {
        const carga = contenedor.querySelector(
            "#beneficiary-edit-loading"
        );

        if (carga) {
            carga.hidden = false;
        }

        ocultarErrorCarga(contenedor);

        formulario.hidden = true;

        try {
            const url = API_OBTENER +
                "?tipo=beneficiario&id=" + encodeURIComponent(id);

            const resultado = await solicitarJSON(url, {
                method: "GET"
            });

            const beneficiario = resultado.beneficiario ||
                resultado.data ||
                resultado;

            if (
                !beneficiario ||
                typeof beneficiario !== "object" ||
                Array.isArray(beneficiario) ||
                Number(beneficiario.id) !== id
            ) {
                throw new Error(
                    "El servidor no devolvió los datos esperados del beneficiario."
                );
            }

            rellenarFormulario(formulario, beneficiario);

            if (carga) {
                carga.hidden = true;
            }

            formulario.hidden = false;

            await cargarHistorial(contenedor, id);

        } catch (error) {
            console.error("Error al cargar beneficiario:", error);

            mostrarErrorCarga(
                contenedor,
                obtenerMensajeError(
                    { message: error.message },
                    "No se pudo cargar el beneficiario."
                )
            );
        }
    }

    function inicializarEditarBeneficiario(contenedor, opciones = {}) {
        const doc = contenedor || document;
        const formulario = doc.querySelector("#beneficiary-edit-form");

        if (!formulario || formulario.dataset.jsInicializado === "true") {
            return;
        }

        formulario.dataset.jsInicializado = "true";

        const id = obtenerIdBeneficiario(opciones);

        if (!id) {
            mostrarErrorCarga(
                doc,
                "No se recibió un ID válido del beneficiario. Vuelve a Atención Social y selecciona Editar."
            );
            return;
        }

        configurarEventos(doc, formulario, id);

        cargarBeneficiario(doc, formulario, id);
    }

    window.inicializarEditarBeneficiario = inicializarEditarBeneficiario;

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", function () {
            inicializarEditarBeneficiario(document);
        });
    } else {
        inicializarEditarBeneficiario(document);
    }

})();