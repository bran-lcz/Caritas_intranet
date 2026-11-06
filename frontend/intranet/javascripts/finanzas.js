/* =========================================================
   CÁRITAS 2.0 — FINANZAS.JS
========================================================= */

(function () {
    "use strict";

    /* =========================================================
       VARIABLES DE ESTADO LOCAL
    ========================================================= */
    const documentosPorPagina = 5;

    let paginaActual = 1;
    let documentosFiltrados = [];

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
    function obtenerElementosFinanzas(contenedor) {
        const doc = contenedor || document;
        return {
            buscador: doc.querySelector("#finance-search"),
            tablaFinanzas: doc.querySelector(".beneficiaries-table"),
            cuerpoTabla: doc.querySelector("#finance-table-body"),
            pagination: doc.querySelector("#pagination"),
            paginationNumbers: doc.querySelector("#pagination-numbers"),
            paginationPrev: doc.querySelector("#pagination-prev"),
            paginationNext: doc.querySelector("#pagination-next"),
            paginationInfo: doc.querySelector("#pagination-info")
        };
    }

    /* =========================================================
       OBTENER FILAS
    ========================================================= */
    function obtenerFilasDocumentos(contenedor) {
        const doc = contenedor || document;
        return Array.from(doc.querySelectorAll("#finance-table-body tr[data-document-id]"));
    }

    /* =========================================================
       FILTRAR DOCUMENTOS
    ========================================================= */
    function filtrarDocumentos(contenedor) {
        const elementos = obtenerElementosFinanzas(contenedor);
        if (!elementos.cuerpoTabla) return;

        const filas = obtenerFilasDocumentos(contenedor);
        const textoBusqueda = elementos.buscador ? elementos.buscador.value.trim().toLowerCase() : "";

        documentosFiltrados = filas.filter((fila) => {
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
        const elementos = obtenerElementosFinanzas(contenedor);
        const filas = obtenerFilasDocumentos(contenedor);

        if (!elementos.pagination || !elementos.paginationInfo) return;

        const totalDocumentos = documentosFiltrados.length;
        const totalPaginas = Math.ceil(totalDocumentos / documentosPorPagina);

        if (paginaActual > totalPaginas && totalPaginas > 0) paginaActual = totalPaginas;
        if (paginaActual < 1) paginaActual = 1;

        filas.forEach(fila => { fila.style.display = "none"; });

        const inicio = (paginaActual - 1) * documentosPorPagina;
        const fin = inicio + documentosPorPagina;

        const filasPagina = documentosFiltrados.slice(inicio, fin);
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

        if (totalDocumentos === 0) {
            elementos.paginationInfo.textContent = "No se encontraron documentos.";
        } else {
            const mostrandoDesde = inicio + 1;
            const mostrandoHasta = Math.min(fin, totalDocumentos);
            elementos.paginationInfo.textContent = `Mostrando ${mostrandoDesde} a ${mostrandoHasta} de ${totalDocumentos} documentos`;
        }

        crearBotonesPaginacion(totalPaginas, contenedor);

        if (elementos.paginationPrev) elementos.paginationPrev.disabled = paginaActual <= 1 || totalPaginas === 0;
        if (elementos.paginationNext) elementos.paginationNext.disabled = paginaActual >= totalPaginas || totalPaginas === 0;

        elementos.pagination.style.display = totalPaginas <= 1 ? "none" : "flex";
    }

    function crearBotonesPaginacion(totalPaginas, contenedor) {
        const elementos = obtenerElementosFinanzas(contenedor);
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
        const elementos = obtenerElementosFinanzas(contenedor);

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
                const totalPaginas = Math.ceil(documentosFiltrados.length / documentosPorPagina);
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
        const elementos = obtenerElementosFinanzas(contenedor);
        if (!elementos.buscador || elementos.buscador.dataset.listener === "true") return;

        elementos.buscador.dataset.listener = "true";
        elementos.buscador.addEventListener("input", () => {
            filtrarDocumentos(contenedor);
        });
    }

    /* =========================================================
       ACCIONES DE DOCUMENTOS (DESCARGA CON NOMBRE AMIGABLE)
    ========================================================= */
    async function descargarDocumento(id, botonElemento) {
        const idDocumento = Number(id);
        if (!Number.isSafeInteger(idDocumento) || idDocumento < 1) return;

        // Extraer info de la fila para armar un nombre personalizado (ej: Solicitud_pago_Juan_Perez.pdf)
        const fila = botonElemento ? botonElemento.closest("tr") : null;
        let nombreAmigable = `Documento_FIN_${idDocumento}.pdf`;

        if (fila) {
            const celdas = fila.querySelectorAll("td");
            if (celdas.length >= 4) {
                const tipoDoc = celdas[3].textContent.trim().replace(/\s+/g, "_");
                const usuarioNombre = window.usuarioActualNombre || "Colaborador";
                nombreAmigable = `${tipoDoc}_(${usuarioNombre})_FIN-${idDocumento}.pdf`;
            }
        }

        notificar("success", "Descargando", "El documento se está descargando...");

        try {
            const urlDescarga = `../includes/api_proxy_finanzas.php?action=descargar&id=${idDocumento}`;
            
            // Hacemos fetch para descargar el blob y forzar el nombre amigable en el navegador
            const respuesta = await fetch(urlDescarga, {
                method: "GET",
                credentials: "same-origin"
            });

            if (!respuesta.ok) throw new Error("No se pudo descargar el archivo.");

            const blob = await respuesta.blob();
            const blobUrl = window.URL.createObjectURL(blob);
            
            const link = document.createElement("a");
            link.href = blobUrl;
            link.download = nombreAmigable;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            window.URL.revokeObjectURL(blobUrl);

        } catch (error) {
            console.error("Error en la descarga:", error);
            notificar("error", "Error", "No se pudo completar la descarga del documento.");
            // Alternativa directa si falla el blob
            window.open(`${window.apiBaseUrl}/api/finanzas/documentos/${idDocumento}/descargar`, "_blank");
        }
    }

    /* =========================================================
       CONFIGURAR ACCIONES DE LA TABLA
    ========================================================= */
    function configurarAccionesTabla(contenedor) {
        const doc = contenedor || document;
        const cuerpoTabla = doc.querySelector("#finance-table-body");

        if (!cuerpoTabla || cuerpoTabla.dataset.listener === "true") return;
        cuerpoTabla.dataset.listener = "true";

        cuerpoTabla.addEventListener("click", function (evento) {
            const boton = evento.target.closest("button[data-action]");
            if (!boton || !cuerpoTabla.contains(boton)) return;

            const accion = boton.dataset.action;
            const id = boton.dataset.documentId;

            if (!id) return;

            if (accion === "descargar") {
                descargarDocumento(id, boton);
            }
        });
    }

    /* =========================================================
       INICIALIZAR VISTA DE FINANZAS
    ========================================================= */
    function inicializarFinanzas(contenedor) {
        const elementos = obtenerElementosFinanzas(contenedor);
        if (!elementos.cuerpoTabla) return;

        paginaActual = 1;

        configurarPaginacion(contenedor);
        configurarBuscador(contenedor);
        configurarAccionesTabla(contenedor);

        filtrarDocumentos(contenedor);
    }

    /* =========================================================
       EXPONER A WINDOW
    ========================================================= */
    window.inicializarFinanzas = inicializarFinanzas;
    window.descargarDocumento = descargarDocumento;

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", function () {
            inicializarFinanzas(document);
        });
    } else {
        inicializarFinanzas(document);
    }
})();