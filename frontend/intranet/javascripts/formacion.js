/* =========================================================
   CÁRITAS 2.0 — FORMACION.JS
========================================================= */

(function () {
    "use strict";

    /* =========================================================
       VARIABLES DE ESTADO LOCAL
    ========================================================= */
    const cursosPorPagina = 5;

    let cursoAProcesar = null;
    let estadoObjetivo = 0; // 1 para activar, 0 para desactivar
    let paginaActual = 1;
    let cursosFiltrados = [];
    let eliminandoEnCurso = false;

    /* =========================================================
       NOTIFICACIONES Y UTILIDADES
    ========================================================= */
    function notificar(tipo, titulo, mensaje) {
        if (typeof window.mostrarNotificacion === "function") {
            window.mostrarNotificacion(tipo, titulo, mensaje);
        } else {
            console[tipo === "error" ? "error" : "log"](`${titulo}: ${mensaje}`);
        }
    }

    /* =========================================================
       OBTENER ELEMENTOS
    ========================================================= */
    function obtenerElementosFormacion(contenedor) {
        const doc = contenedor || document;
        return {
            buscador: doc.querySelector("#course-search"),
            tablaCursos: doc.querySelector(".beneficiaries-table"),
            cuerpoTabla: doc.querySelector("#course-table-body"),
            pagination: doc.querySelector("#pagination"),
            paginationNumbers: doc.querySelector("#pagination-numbers"),
            paginationPrev: doc.querySelector("#pagination-prev"),
            paginationNext: doc.querySelector("#pagination-next"),
            paginationInfo: doc.querySelector("#pagination-info"),
            deleteModal: doc.querySelector("#delete-course-modal")
        };
    }

    /* =========================================================
       OBTENER FILAS
    ========================================================= */
    function obtenerFilasCursos(contenedor) {
        const doc = contenedor || document;
        return Array.from(doc.querySelectorAll("#course-table-body tr[data-course-id]"));
    }

    /* =========================================================
       FILTRAR CURSOS
    ========================================================= */
    function filtrarCursos(contenedor) {
        const elementos = obtenerElementosFormacion(contenedor);
        if (!elementos.cuerpoTabla) return;

        const filas = obtenerFilasCursos(contenedor);
        const textoBusqueda = elementos.buscador ? elementos.buscador.value.trim().toLowerCase() : "";

        cursosFiltrados = filas.filter((fila) => {
            if (!textoBusqueda) return true;
            const textoFila = (fila.dataset.search || fila.textContent).toLowerCase();
            return textoFila.includes(textoBusqueda);
        });

        paginaActual = 1;
        mostrarPagina(contenedor);
    }

    /* =========================================================
       MOSTRAR PÁGINA (PAGINACIÓN)
    ========================================================= */
    function mostrarPagina(contenedor) {
        const elementos = obtenerElementosFormacion(contenedor);
        const filas = obtenerFilasCursos(contenedor);

        if (!elementos.pagination || !elementos.paginationInfo) return;

        const totalCursos = cursosFiltrados.length;
        const totalPaginas = Math.ceil(totalCursos / cursosPorPagina);

        if (paginaActual > totalPaginas && totalPaginas > 0) paginaActual = totalPaginas;
        if (paginaActual < 1) paginaActual = 1;

        filas.forEach(fila => { fila.style.display = "none"; });

        const inicio = (paginaActual - 1) * cursosPorPagina;
        const fin = inicio + cursosPorPagina;

        const filasPagina = cursosFiltrados.slice(inicio, fin);
        filasPagina.forEach((fila, index) => {
            fila.style.display = "";
            const numero = inicio + index + 1;
            const numeroCelda = fila.querySelector("td");
            if (numeroCelda) {
                const primerHijo = numeroCelda.querySelector("strong") ? null : numeroCelda;
                if (primerHijo && !primerHijo.querySelector("strong")) {
                    primerHijo.textContent = numero;
                }
            }
        });

        if (totalCursos === 0) {
            elementos.paginationInfo.textContent = "No se encontraron cursos.";
        } else {
            const mostrandoDesde = inicio + 1;
            const mostrandoHasta = Math.min(fin, totalCursos);
            elementos.paginationInfo.textContent = `Mostrando ${mostrandoDesde} a ${mostrandoHasta} de ${totalCursos} cursos`;
        }

        crearBotonesPaginacion(totalPaginas, contenedor);

        if (elementos.paginationPrev) elementos.paginationPrev.disabled = paginaActual <= 1 || totalPaginas === 0;
        if (elementos.paginationNext) elementos.paginationNext.disabled = paginaActual >= totalPaginas || totalPaginas === 0;

        elementos.pagination.style.display = totalPaginas <= 1 ? "none" : "flex";
    }

    function crearBotonesPaginacion(totalPaginas, contenedor) {
        const elementos = obtenerElementosFormacion(contenedor);
        if (!elementos.paginationNumbers) return;

        elementos.paginationNumbers.replaceChildren();
        if (totalPaginas <= 0) return;

        function crearBoton(pagina) {
            const boton = document.createElement("button");
            boton.type = "button";
            boton.className = `pagination-button pagination-number ${pagina === paginaActual ? "active" : ""}`;
            boton.textContent = String(pagina);

            if (pagina === paginaActual) {
                boton.setAttribute("aria-current", "page");
            }

            boton.addEventListener("click", () => {
                paginaActual = pagina;
                mostrarPagina(contenedor);
            });

            elementos.paginationNumbers.appendChild(boton);
        }

        function crearPuntos() {
            const puntos = document.createElement("span");
            puntos.className = "pagination-dots";
            puntos.textContent = "…";
            elementos.paginationNumbers.appendChild(puntos);
        }

        if (totalPaginas <= 5) {
            for (let i = 1; i <= totalPaginas; i++) crearBoton(i);
            return;
        }

        if (paginaActual <= 4) {
            for (let i = 1; i <= 4; i++) crearBoton(i);
            crearPuntos();
            crearBoton(totalPaginas);
            return;
        }

        if (paginaActual >= totalPaginas - 3) {
            crearBoton(1);
            crearPuntos();
            for (let i = totalPaginas - 3; i <= totalPaginas; i++) crearBoton(i);
            return;
        }

        crearBoton(1);
        crearPuntos();
        crearBoton(paginaActual - 1);
        crearBoton(paginaActual);
        crearBoton(paginaActual + 1);
        crearPuntos();
        crearBoton(totalPaginas);
    }

    function configurarPaginacion(contenedor) {
        const elementos = obtenerElementosFormacion(contenedor);

        if (elementos.paginationPrev && elementos.paginationPrev.dataset.listener !== "true") {
            elementos.paginationPrev.dataset.listener = "true";
            elementos.paginationPrev.addEventListener("click", () => {
                if (paginaActual > 1) {
                    paginaActual--;
                    mostrarPagina(contenedor);
                }
            });
        }

        if (elementos.paginationNext && elementos.paginationNext.dataset.listener !== "true") {
            elementos.paginationNext.dataset.listener = "true";
            elementos.paginationNext.addEventListener("click", () => {
                const totalPaginas = Math.ceil(cursosFiltrados.length / cursosPorPagina);
                if (paginaActual < totalPaginas) {
                    paginaActual++;
                    mostrarPagina(contenedor);
                }
            });
        }
    }

    /* =========================================================
       BUSCADOR
    ========================================================= */
    function configurarBuscador(contenedor) {
        const elementos = obtenerElementosFormacion(contenedor);
        if (!elementos.buscador || elementos.buscador.dataset.listener === "true") return;

        elementos.buscador.dataset.listener = "true";
        elementos.buscador.addEventListener("input", () => {
            filtrarCursos(contenedor);
        });
    }

    /* =========================================================
       NAVEGACIÓN / ACCIONES DE CURSOS
    ========================================================= */
    function editarCurso(id) {
        const idCurso = Number(id);
        if (!Number.isSafeInteger(idCurso) || idCurso < 1) return;

        if (typeof window.cargarVistaIntranet === "function") {
            window.cargarVistaIntranet("editar_curso", true, { id: idCurso });
        }
    }

    function verParticipantes(id) {
        const idCurso = Number(id);
        if (!Number.isSafeInteger(idCurso) || idCurso < 1) return;

        if (typeof window.cargarVistaIntranet === "function") {
            window.cargarVistaIntranet("participantes_curso", true, { id: idCurso });
        }
    }

    /* =========================================================
       MODAL UNIFICADO (ACTIVAR / DESACTIVAR)
    ========================================================= */
    function abrirModalEstadoCurso(id, nombreCurso, activar) {
        cursoAProcesar = id;
        estadoObjetivo = activar ? 1 : 0;

        const modal = document.getElementById("delete-course-modal");
        const nombreSpan = document.getElementById("delete-course-name");
        const tituloModal = modal ? modal.querySelector("h3") : null;
        const textoP = modal ? modal.querySelector("p") : null;
        const aviso = modal ? modal.querySelector(".delete-warning") : null;
        const btnConfirmar = modal ? modal.querySelector("#btn-confirm-delete") : null;
        const icono = modal ? modal.querySelector(".delete-icon") : null;

        if (nombreSpan && nombreCurso) {
            nombreSpan.textContent = nombreCurso;
        }

        if (activar) {
            if (tituloModal) tituloModal.textContent = "¿Activar curso?";
            if (textoP) textoP.innerHTML = `¿Estás seguro de que deseas activar <span id="delete-course-name">${nombreCurso}</span>?`;
            if (aviso) aviso.textContent = "El curso volverá a estar disponible en el sistema.";
            if (btnConfirmar) {
                btnConfirmar.textContent = "Activar";
                btnConfirmar.style.backgroundColor = "#28a745";
            }
            if (icono) {
                icono.textContent = "✓";
                icono.style.color = "#28a745";
                icono.style.borderColor = "#28a745";
                icono.style.background = "rgba(40, 167, 69, 0.1)";
            }
        } else {
            if (tituloModal) tituloModal.textContent = "¿Desactivar curso?";
            if (textoP) textoP.innerHTML = `¿Estás seguro de que deseas desactivar <span id="delete-course-name">${nombreCurso}</span>?`;
            if (aviso) aviso.textContent = "El curso dejará de estar disponible. El historial de participantes debe conservarse.";
            if (btnConfirmar) {
                btnConfirmar.textContent = "Desactivar";
                btnConfirmar.style.backgroundColor = "";
            }
            if (icono) {
                icono.textContent = "!";
                icono.style.color = "";
                icono.style.borderColor = "";
                icono.style.background = "";
            }
        }

        if (modal) {
            modal.removeAttribute("hidden");
            modal.setAttribute("aria-hidden", "false");
            modal.classList.add("show");
        }
    }

    function cerrarModalDesactivar() {
        const modal = document.getElementById("delete-course-modal");
        if (modal) {
            modal.classList.remove("show");
            modal.setAttribute("aria-hidden", "true");
            modal.hidden = true;
        }
        cursoAProcesar = null;
    }

    async function confirmarDesactivacion() {
        if (!cursoAProcesar || eliminandoEnCurso) return;

        const modal = document.getElementById("delete-course-modal");
        const botonCancelar = modal ? modal.querySelector("#btn-cancel-delete") : null;
        const botonConfirmar = modal ? modal.querySelector("#btn-confirm-delete") : null;

        eliminandoEnCurso = true;
        if (modal) modal.classList.add("processing");
        if (botonCancelar) botonCancelar.disabled = true;
        if (botonConfirmar) {
            botonConfirmar.disabled = true;
            botonConfirmar.dataset.textoOriginal = botonConfirmar.textContent;
            botonConfirmar.textContent = estadoObjetivo === 1 ? "Activando..." : "Desactivando...";
        }

        try {
            const fila = document.querySelector(`tr[data-course-id="${cursoAProcesar}"]`);
            if (!fila) {
                throw new Error("No se encontró la información del curso en la tabla.");
            }

            const celdas = fila.querySelectorAll("td");
            const title = celdas[1] ? celdas[1].textContent.trim() : "";
            const category = celdas[2] ? celdas[2].textContent.trim() : "";
            const modality = celdas[3] ? celdas[3].textContent.trim() : "";
            // Cambiado de "h" a "d" para capturar correctamente la duración en días
            const durationTexto = celdas[4] ? celdas[4].textContent.replace("d", "").trim() : "1";
            const duration = parseInt(durationTexto, 10) || 1;
            const description = celdas[6] ? celdas[6].textContent.trim() : "";

            const payloadActualizado = {
                title: title || "Curso sin título",
                category: category || "General",
                modality: modality || "Online",
                duration: duration,
                description: description || "Sin descripción",
                image_url: null,
                is_active: estadoObjetivo
            };

            const respuesta = await fetch(`../includes/actualizar_dato.php?tipo=curso&id=${encodeURIComponent(cursoAProcesar)}`, {
                method: "PUT",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json"
                },
                body: JSON.stringify(payloadActualizado)
            });

            const texto = await respuesta.text();
            let data;
            try {
                data = JSON.parse(texto);
            } catch {
                throw new Error("El servidor devolvió una respuesta inesperada.");
            }

            if (!respuesta.ok || data.success !== true) {
                throw new Error(data.message || "No se pudo actualizar el estado del curso.");
            }

            cerrarModalDesactivar();
            notificar("success", estadoObjetivo === 1 ? "Curso activado" : "Curso desactivado", data.message || "El curso fue actualizado correctamente.");

            if (typeof window.cargarVistaIntranet === "function") {
                window.cargarVistaIntranet("formacion");
            } else {
                window.location.reload();
            }

        } catch (error) {
            console.error("Error al cambiar estado del curso:", error);
            notificar("error", "Error", error.message || "Ocurrió un error inesperado.");
        } finally {
            eliminandoEnCurso = false;
            if (modal) modal.classList.remove("processing");
            if (botonCancelar) botonCancelar.disabled = false;
            if (botonConfirmar) {
                botonConfirmar.disabled = false;
                botonConfirmar.textContent = botonConfirmar.dataset.textoOriginal || "Desactivar";
            }
            cursoAProcesar = null;
        }
    }

    function desactivarCursoModal(id, nombreCurso) {
        abrirModalEstadoCurso(id, nombreCurso, false);
    }

    function activarCurso(id, nombreCurso) {
        abrirModalEstadoCurso(id, nombreCurso, true);
    }

    /* =========================================================
       CONFIGURAR ACCIONES DE LA TABLA Y MODAL
    ========================================================= */
    function configurarAccionesTabla(contenedor) {
        const doc = contenedor || document;
        const cuerpoTabla = doc.querySelector("#course-table-body");

        if (!cuerpoTabla || cuerpoTabla.dataset.listener === "true") return;
        cuerpoTabla.dataset.listener = "true";

        cuerpoTabla.addEventListener("click", function (evento) {
            const boton = evento.target.closest("button[data-action]");
            if (!boton || !cuerpoTabla.contains(boton)) return;

            const accion = boton.dataset.action;
            const id = boton.dataset.courseId;

            if (!id) return;

            switch (accion) {
                case "participantes":
                    verParticipantes(id);
                    break;
                case "editar":
                    editarCurso(id);
                    break;
                case "desactivar":
                    desactivarCursoModal(id, boton.dataset.courseLabel || "este curso");
                    break;
                case "activar":
                    activarCurso(id, boton.dataset.courseLabel || "este curso");
                    break;
            }
        });

        const modal = document.getElementById("delete-course-modal");
        if (modal && modal.dataset.listener !== "true") {
            modal.dataset.listener = "true";
            const btnCancelar = modal.querySelector("#btn-cancel-delete");
            const btnConfirmar = modal.querySelector("#btn-confirm-delete");

            if (btnCancelar) {
                btnCancelar.addEventListener("click", cerrarModalDesactivar);
            }
            if (btnConfirmar) {
                btnConfirmar.addEventListener("click", confirmarDesactivacion);
            }
            modal.addEventListener("click", function (e) {
                if (e.target === modal) cerrarModalDesactivar();
            });
        }
    }

    /* =========================================================
       INICIALIZAR VISTA DE FORMACIÓN
    ========================================================= */
    function inicializarFormacion(contenedor) {
        const elementos = obtenerElementosFormacion(contenedor);
        if (!elementos.cuerpoTabla) return;

        paginaActual = 1;

        configurarPaginacion(contenedor);
        configurarBuscador(contenedor);
        configurarAccionesTabla(contenedor);

        filtrarCursos(contenedor);
    }

    /* =========================================================
       EXPONER A WINDOW
    ========================================================= */
    window.inicializarFormacion = inicializarFormacion;
    window.editarCurso = editarCurso;
    window.verParticipantes = verParticipantes;
    window.activarCurso = activarCurso;
    window.desactivarCursoModal = desactivarCursoModal;
    window.confirmarDesactivacion = confirmarDesactivacion;

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", function () {
            inicializarFormacion(document);
        });
    } else {
        inicializarFormacion(document);
    }
})();