/* =========================================================
   CÁRITAS 2.0 — PARTICIPANTES_CURSO.JS
========================================================= */

(function () {
    "use strict";

    const API_OBTENER = "../includes/obtener_dato.php";
    const API_ACTUALIZAR = "../includes/actualizar_dato.php";
    const API_ELIMINAR = "../includes/eliminacion.php";

    let inscripcionIdAEliminar = null;
    let cursoIdActual = null;

    function mostrarNotificacionLocal(tipo, titulo, mensaje) {
        if (typeof window.mostrarNotificacion === "function") {
            window.mostrarNotificacion(tipo, titulo, mensaje);
        } else {
            console[tipo === "error" ? "error" : "log"](titulo + ": " + mensaje);
        }
    }

    function obtenerIdCurso(opciones) {
        const idOpciones = Number(opciones && opciones.id);
        if (Number.isSafeInteger(idOpciones) && idOpciones > 0) {
            return idOpciones;
        }

        const parametros = new URLSearchParams(window.location.search);
        const idUrl = Number(parametros.get("id"));
        if (Number.isSafeInteger(idUrl) && idUrl > 0) {
            return idUrl;
        }

        const contenedor = document.querySelector("[data-course-id]");
        const idData = Number(contenedor?.dataset?.courseId);
        if (Number.isSafeInteger(idData) && idData > 0) {
            return idData;
        }

        if (window.currentIntranetParams && Number(window.currentIntranetParams.id) > 0) {
            return Number(window.currentIntranetParams.id);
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

    function rellenarInformacionCurso(contenedor, cursoData) {
        const curso = cursoData.course || cursoData.curso || cursoData;

        const elTitulo = contenedor.querySelector("#course-detail-title");
        const elCategoria = contenedor.querySelector("#course-detail-category");
        const elModalidad = contenedor.querySelector("#course-detail-modality");
        const elDuracion = contenedor.querySelector("#course-detail-duration");
        const elDescripcion = contenedor.querySelector("#course-detail-description");
        const imgPreview = contenedor.querySelector("#course-detail-img");
        const imgPlaceholder = contenedor.querySelector("#course-detail-placeholder");

        if (elTitulo) elTitulo.textContent = curso.title || curso.titulo || "—";
        if (elCategoria) elCategoria.textContent = curso.category || curso.categoria || "General";
        if (elModalidad) elModalidad.textContent = curso.modality || curso.modalidad || "Online";
        if (elDuracion) elDuracion.textContent = (curso.duration || curso.duracion || 0) + " días";
        if (elDescripcion) elDescripcion.textContent = curso.description || curso.descripcion || "Sin descripción";

        const imagenUrl = curso.image_url || curso.imagen_url;
        if (imagenUrl && imagenUrl !== "null" && imagenUrl !== "NULL" && imgPreview) {
            let urlFinal = imagenUrl;
            if (!imagenUrl.startsWith("http")) {
                urlFinal = "/" + imagenUrl.replace(/^\/+/, ""); 
            }

            imgPreview.src = urlFinal;
            imgPreview.style.display = "block";
            if (imgPlaceholder) imgPlaceholder.style.display = "none";
        } else if (imgPlaceholder) {
            imgPlaceholder.style.display = "flex";
            if (imgPreview) imgPreview.style.display = "none";
        }
    }

    function rellenarTablaParticipantes(contenedor, participantes) {
        const tbody = contenedor.querySelector("#participants-table-body");
        const contador = contenedor.querySelector("#participants-count");

        if (contador) contador.textContent = participantes.length;
        if (!tbody) return;

        tbody.replaceChildren();

        if (!Array.isArray(participantes) || participantes.length === 0) {
            const tr = document.createElement("tr");
            tr.innerHTML = `<td colspan="8" class="social-empty">No hay participantes inscritos en este curso todavía.</td>`;
            tbody.appendChild(tr);
            return;
        }

        participantes.forEach((p, index) => {
            const tr = document.createElement("tr");

            const estado = p.enrollment_status || "Pendiente";
            const estadoLower = estado.toLowerCase();
            
            let badgeClass = "courses-semaforo-vigente";
            if (estadoLower === "rechazado") badgeClass = "courses-semaforo-vencido";
            if (estadoLower === "pendiente") badgeClass = "courses-semaforo-por-verificar";

            const fullName = `${p.first_name || ""} ${p.last_name || ""}`.trim();
            
            const esAprobado = estadoLower === "aprobado";
            const esRechazado = estadoLower === "rechazado";

            tr.innerHTML = `
                <td>${index + 1}</td>
                <td><strong>${escapeHtml(fullName)}</strong></td>
                <td>${escapeHtml(p.rut || "—")}</td>
                <td>${p.rsh_percentage !== null && p.rsh_percentage !== undefined ? escapeHtml(p.rsh_percentage) + "%" : "N/A"}</td>
                <td>${escapeHtml(p.email || "—")}</td>
                <td>${escapeHtml(p.phone || "—")}</td>
                <td>
                    <span class="courses-semaforo ${badgeClass}">
                        <span aria-hidden="true">●</span> ${escapeHtml(estado)}
                    </span>
                </td>
                <td style="text-align: center;">
                    <div class="actions" style="justify-content: center;" data-row-actions="${p.id}">
                        <button type="button" class="btn-action btn-accept" 
                            ${esAprobado ? 'disabled style="opacity: 0.4; cursor: not-allowed;"' : ''} 
                            onclick="window.cambiarEstadoInscripcion(${p.id}, 'Aprobado', this)">
                            ✓ Aceptar
                        </button>
                        <button type="button" class="btn-action btn-reject" 
                            ${esRechazado ? 'disabled style="opacity: 0.4; cursor: not-allowed;"' : ''} 
                            onclick="window.cambiarEstadoInscripcion(${p.id}, 'Rechazado', this)">
                            ✕ Rechazar
                        </button>
                        <button type="button" class="btn-action btn-delete" onclick="window.abrirModalEliminarInscripcion(${p.id}, '${escapeHtml(fullName).replace(/'/g, "\\'")}')">
                            🗑️ Eliminar
                        </button>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function mostrarError(contenedor, mensaje) {
        const carga = contenedor.querySelector("#participants-loading");
        const contenido = contenedor.querySelector("#participants-content");
        const errorBox = contenedor.querySelector("#participants-error");
        const textoError = contenedor.querySelector("#participants-error-text");

        if (carga) carga.style.display = "none";
        if (contenido) contenido.style.display = "none";
        if (errorBox) errorBox.style.display = "block";
        if (textoError) textoError.textContent = mensaje;
    }

    async function cargarDatosCursoYParticipantes(contenedor, id) {
        cursoIdActual = id;
        const carga = contenedor.querySelector("#participants-loading");
        const contenido = contenedor.querySelector("#participants-content");
        const errorBox = contenedor.querySelector("#participants-error");

        if (carga) carga.style.display = "block";
        if (contenido) contenido.style.display = "none";
        if (errorBox) errorBox.style.display = "none";

        try {
            const resCurso = await solicitarJSON(`${API_OBTENER}?tipo=curso&id=${encodeURIComponent(id)}`, { method: "GET" });
            rellenarInformacionCurso(contenedor, resCurso);

            const resParticipantes = await solicitarJSON(`${API_OBTENER}?tipo=participantes_curso&id=${encodeURIComponent(id)}`, { method: "GET" });
            const lista = resParticipantes.participants || resParticipantes.participantes || resParticipantes.data || [];
            rellenarTablaParticipantes(contenedor, lista);

            if (carga) carga.style.display = "none";
            if (contenido) contenido.style.display = "block";

        } catch (error) {
            console.error("Error al cargar participantes:", error);
            mostrarError(contenedor, error.message || "No se pudo cargar la información de participantes.");
        }
    }

    // =========================================================
    // ACCIONES DE ESTADO CON ESTADO DE CARGA ("Espere...")
    // =========================================================
    window.cambiarEstadoInscripcion = async function(id, nuevoEstado, botonClickeado) {
        const contenedorAcciones = document.querySelector(`[data-row-actions="${id}"]`);
        const botones = contenedorAcciones ? contenedorAcciones.querySelectorAll("button") : [];

        botones.forEach(b => {
            b.disabled = true;
            b.style.opacity = "0.5";
            b.style.cursor = "wait";
        });

        if (botonClickeado) {
            botonClickeado.dataset.textoOriginal = botonClickeado.innerHTML;
            botonClickeado.innerHTML = `⏳ Espere...`;
        }

        try {
            const resultado = await solicitarJSON(`${API_ACTUALIZAR}?tipo=inscripcion&id=${id}`, {
                method: "PUT",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({ enrollment_status: nuevoEstado })
            });

            if (resultado.success) {
                mostrarNotificacionLocal("success", "Éxito", "Estado actualizado y correo enviado correctamente.");
                if (cursoIdActual && typeof window.cargarVistaIntranet === "function") {
                    window.cargarVistaIntranet('participantes_curso', { id: cursoIdActual });
                } else {
                    location.reload();
                }
            } else {
                throw new Error(resultado.message || "No se pudo actualizar el estado.");
            }
        } catch (error) {
            console.error("Error:", error);
            mostrarNotificacionLocal("error", "Error", error.message || "Ocurrió un error al procesar la solicitud.");
            
            botones.forEach(b => {
                b.disabled = false;
                b.style.opacity = "1";
                b.style.cursor = "pointer";
            });
            if (botonClickeado && botonClickeado.dataset.textoOriginal) {
                botonClickeado.innerHTML = botonClickeado.dataset.textoOriginal;
            }
        }
    };

    // =========================================================
    // LÓGICA DEL MODAL DE ELIMINACIÓN
    // =========================================================
    window.abrirModalEliminarInscripcion = function(id, nombre) {
        inscripcionIdAEliminar = id;
        const modal = document.getElementById("delete-inscripcion-modal");
        const textoModal = document.getElementById("delete-inscripcion-text");
        if (textoModal) {
            textoModal.textContent = `¿Estás seguro de que deseas eliminar a ${nombre} de este curso?`;
        }
        if (modal) {
            modal.classList.add("show");
        }
    };

    document.addEventListener("click", async function(e) {
        if (e.target && e.target.id === "btn-cancel-delete-inscripcion") {
            const modal = document.getElementById("delete-inscripcion-modal");
            if (modal) modal.classList.remove("show");
            inscripcionIdAEliminar = null;
        }

        if (e.target && e.target.id === "btn-confirm-delete-inscripcion") {
            if (!inscripcionIdAEliminar) return;

            try {
                const formData = new URLSearchParams();
                formData.append("tipo", "inscripcion");
                formData.append("id", inscripcionIdAEliminar);

                const respuesta = await fetch(API_ELIMINAR, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded",
                        "Accept": "application/json"
                    },
                    body: formData.toString()
                });

                const texto = await respuesta.text();
                let resultado = {};
                if (texto) {
                    try { resultado = JSON.parse(texto); } catch (err) {}
                }

                if (!respuesta.ok || resultado.success === false) {
                    throw new Error(resultado.message || "No se pudo eliminar el registro.");
                }

                const modal = document.getElementById("delete-inscripcion-modal");
                if (modal) modal.classList.remove("show");
                mostrarNotificacionLocal("success", "Eliminado", resultado.message || "Registro eliminado correctamente.");

                if (cursoIdActual && typeof window.cargarVistaIntranet === "function") {
                    window.cargarVistaIntranet('participantes_curso', { id: cursoIdActual });
                } else {
                    location.reload();
                }
            } catch (error) {
                console.error("Error:", error);
                mostrarNotificacionLocal("error", "Error", error.message || "Ocurrió un error al intentar eliminar.");
            }
        }
    });

    window.inicializarParticipantesCurso = function (contenedor, opciones = {}) {
        const doc = contenedor || document;
        const id = obtenerIdCurso(opciones);

        if (!id) {
            mostrarError(doc, "No se recibió un ID válido del curso. Vuelve al catálogo y selecciona Participantes.");
            return;
        }

        doc.dataset.courseId = String(id);

        const botonVolver = doc.querySelector("#btn-volver-catalogo"); // <--- ¡Corregido a const!
        if (botonVolver) {
            botonVolver.addEventListener("click", function (e) {
                e.preventDefault();
                if (typeof window.cargarVistaIntranet === "function") {
                    window.cargarVistaIntranet("formacion");
                } else {
                    window.location.href = "intranet.php?vista=formacion";
                }
            });
        }

        cargarDatosCursoYParticipantes(doc, id);
    };

})();