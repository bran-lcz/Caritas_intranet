/* ============================================================
   CÁRITAS 2.0 — ATENCIÓN SOCIAL.JS
============================================================ */

(function () {
    "use strict";

    let paginaActual = 1;
    let beneficiariosFiltrados = [];
    let beneficiarioAEliminar = null;
    let eliminandoEnCurso = false;
    const beneficiariosPorPagina = 5;

    function obtenerElementosSocial(contenedor) {
        const doc = contenedor || document;

        return {
            tabla: doc.querySelector("#beneficiaries-table-body"),
            buscador: doc.querySelector("#beneficiaries-search"),
            radiosSede: doc.querySelectorAll('input[name="house-filter"]'),
            paginacion: doc.querySelector("#pagination"),
            numerosPagina: doc.querySelector("#pagination-numbers"),
            anterior: doc.querySelector("#pagination-prev"),
            siguiente: doc.querySelector("#pagination-next"),
            informacion: doc.querySelector("#pagination-info"),
            botonCrear: doc.querySelector("#btn-nuevo-beneficiario"),
            filtroBoton: doc.querySelector("#filter-button"),
            filtroPanel: doc.querySelector("#filter-panel"),
            filtroFlecha: doc.querySelector("#filter-arrow"),
            modalDetalles: doc.querySelector("#beneficiary-modal"),
            modalCuerpo: doc.querySelector("#beneficiary-modal-body"),
            modalCerrar: doc.querySelector("#close-beneficiary-modal"),
            modalCerrarBoton: doc.querySelector("#btn-close-modal"),
            modalEliminar: doc.querySelector("#delete-modal")
        };
    }

    function obtenerFilasSociales(contenedor) {
        const tabla = (contenedor || document).querySelector("#beneficiaries-table-body");
        if (!tabla) return [];

        return Array.from(tabla.querySelectorAll("tr[data-house], tr:not(:has(.social-empty))"));
    }

    function notificar(tipo, titulo, mensaje) {
        if (typeof window.mostrarNotificacion === "function") {
            window.mostrarNotificacion(tipo, titulo, mensaje);
        } else {
            console[tipo === "error" ? "error" : "log"](`${titulo}: ${mensaje}`);
        }
    }

    function configurarFiltroDesplegableSedes(contenedor) {
        const elementos = obtenerElementosSocial(contenedor);
        const boton = elementos.filtroBoton;
        const panel = elementos.filtroPanel;
        const flecha = elementos.filtroFlecha;

        if (!boton || !panel) return;

        // Limpiar clones previos para evitar duplicidad de eventos al cambiar de vista
        const nuevoBoton = boton.cloneNode(true);
        boton.parentNode.replaceChild(nuevoBoton, boton);

        nuevoBoton.addEventListener("click", (evento) => {
            evento.stopPropagation();
            const panelActual = contenedor.querySelector("#filter-panel") || panel;
            const flechaActual = contenedor.querySelector("#filter-arrow") || flecha;

            if (!panelActual) return;

            const abierto = panelActual.classList.toggle("show");
            panelActual.hidden = !abierto;

            nuevoBoton.classList.toggle("active", abierto);
            nuevoBoton.setAttribute("aria-expanded", abierto ? "true" : "false");

            if (flechaActual) {
                flechaActual.textContent = abierto ? "▲" : "▼";
            }
        });

        // Cierre al hacer clic fuera del componente de filtro
        if (!window._socialCierreGlobalRegistrado) {
            window._socialCierreGlobalRegistrado = true;
            document.addEventListener("click", (evento) => {
                const card = evento.target.closest(".social-location-card");
                if (!card) {
                    document.querySelectorAll("#filter-panel.show").forEach(p => {
                        p.classList.remove("show");
                        p.hidden = true;
                    });
                    document.querySelectorAll("#filter-button.active").forEach(b => {
                        b.setAttribute("aria-expanded", "false");
                        b.classList.remove("active");
                    });
                    document.querySelectorAll("#filter-arrow").forEach(f => {
                        f.textContent = "▼";
                    });
                }
            });
        }
    }

    function obtenerSede(fila) {
        const sede = (fila.dataset.house || "").trim();
        return sede || "Administración central";
    }

    function obtenerSedeSeleccionada(elementos) {
        const radio = Array.from(elementos.radiosSede).find(elemento => elemento.checked);
        return radio ? radio.value : "Todos";
    }

    function coincideSede(fila, elementos) {
        if (window.esHostMaster !== true && window.esAdministracionCentral !== true) return true;
        const sede = obtenerSedeSeleccionada(elementos);
        return sede === "Todos" || obtenerSede(fila) === sede;
    }

    function filtrarBeneficiarios(contenedor) {
        const elementos = obtenerElementosSocial(contenedor);
        if (!elementos.tabla) return;

        const filas = obtenerFilasSociales(contenedor);
        const texto = elementos.buscador ? elementos.buscador.value.trim().toLowerCase() : "";

        beneficiariosFiltrados = filas.filter((fila) => {
            if (fila.querySelector(".social-empty")) return false;
            if (!coincideSede(fila, elementos)) return false;

            return !texto || fila.textContent.toLowerCase().includes(texto);
        });

        paginaActual = 1;
        mostrarPagina(contenedor);
    }

    function mostrarPagina(contenedor) {
        const elementos = obtenerElementosSocial(contenedor);
        const filas = obtenerFilasSociales(contenedor);

        if (!elementos.tabla) return;

        const total = beneficiariosFiltrados.length;
        const totalPaginas = Math.ceil(total / beneficiariosPorPagina);

        if (paginaActual > totalPaginas) {
            paginaActual = Math.max(1, totalPaginas);
        }
        if (paginaActual < 1) paginaActual = 1;

        filas.forEach(fila => {
            if (!fila.querySelector(".social-empty")) {
                fila.hidden = true;
            }
        });

        const inicio = (paginaActual - 1) * beneficiariosPorPagina;
        const fin = Math.min(inicio + beneficiariosPorPagina, total);

        beneficiariosFiltrados.slice(inicio, fin).forEach((fila, idx) => {
            fila.hidden = false;
            const celdaNumero = fila.querySelector(".user-number");
            if (celdaNumero) {
                celdaNumero.textContent = inicio + idx + 1;
            }
        });

        let filaVacia = elementos.tabla.querySelector(".social-fila-vacia-dinamica");

        if (total === 0) {
            if (!filaVacia) {
                filaVacia = document.createElement("tr");
                filaVacia.className = "social-fila-vacia-dinamica";
                const numColumnas = window.esHostMaster ? 9 : 8;
                filaVacia.innerHTML = `
                    <td colspan="${numColumnas}" class="social-empty">
                        No se encontraron beneficiarios con los filtros seleccionados.
                    </td>
                `;
                elementos.tabla.appendChild(filaVacia);
            }
            filaVacia.hidden = false;
        } else {
            if (filaVacia) filaVacia.hidden = true;
        }

        if (elementos.informacion) {
            elementos.informacion.textContent = total === 0
                ? "No se encontraron beneficiarios."
                : `Mostrando ${inicio + 1} a ${fin} de ${total} beneficiarios`;
        }

        crearBotonesPaginacion(totalPaginas, contenedor);

        if (elementos.anterior) {
            elementos.anterior.disabled = paginaActual <= 1 || totalPaginas === 0;
        }
        if (elementos.siguiente) {
            elementos.siguiente.disabled = paginaActual >= totalPaginas || totalPaginas === 0;
        }
        if (elementos.paginacion) {
            elementos.paginacion.style.display = totalPaginas <= 1 ? "none" : "flex";
        }
    }

    function crearBotonesPaginacion(totalPaginas, contenedor) {
        const elementos = obtenerElementosSocial(contenedor);
        const zona = elementos.numerosPagina;

        if (!zona) return;
        zona.replaceChildren();

        if (totalPaginas <= 1) return;

        function crearBoton(numero) {
            const boton = document.createElement("button");
            boton.type = "button";
            boton.className = `pagination-button pagination-number ${numero === paginaActual ? "active" : ""}`;
            boton.textContent = String(numero);
            boton.setAttribute("aria-label", `Página ${numero}`);

            if (numero === paginaActual) {
                boton.setAttribute("aria-current", "page");
            }

            boton.addEventListener("click", () => {
                paginaActual = numero;
                mostrarPagina(contenedor);
            });

            zona.appendChild(boton);
        }

        function crearPuntos() {
            const puntos = document.createElement("span");
            puntos.className = "pagination-dots";
            puntos.textContent = "…";
            zona.appendChild(puntos);
        }

        if (totalPaginas <= 5) {
            for (let i = 1; i <= totalPaginas; i++) crearBoton(i);
            return;
        }

        if (paginaActual <= 3) {
            for (let i = 1; i <= 4; i++) crearBoton(i);
            crearPuntos();
            crearBoton(totalPaginas);
            return;
        }

        if (paginaActual >= totalPaginas - 2) {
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
        const elementos = obtenerElementosSocial(contenedor);

        if (elementos.anterior) {
            const nuevoAnterior = elementos.anterior.cloneNode(true);
            elementos.anterior.parentNode.replaceChild(nuevoAnterior, elementos.anterior);
            nuevoAnterior.addEventListener("click", () => {
                if (paginaActual > 1) {
                    paginaActual--;
                    mostrarPagina(contenedor);
                }
            });
        }

        if (elementos.siguiente) {
            const nuevoSiguiente = elementos.siguiente.cloneNode(true);
            elementos.siguiente.parentNode.replaceChild(nuevoSiguiente, elementos.siguiente);
            nuevoSiguiente.addEventListener("click", () => {
                const totalPaginas = Math.ceil(beneficiariosFiltrados.length / beneficiariosPorPagina);
                if (paginaActual < totalPaginas) {
                    paginaActual++;
                    mostrarPagina(contenedor);
                }
            });
        }
    }

    function configurarFiltros(contenedor) {
        const elementos = obtenerElementosSocial(contenedor);

        if (elementos.buscador) {
            const nuevoBuscador = elementos.buscador.cloneNode(true);
            elementos.buscador.parentNode.replaceChild(nuevoBuscador, elementos.buscador);
            nuevoBuscador.addEventListener("input", () => {
                filtrarBeneficiarios(contenedor);
            });
        }

        elementos.radiosSede.forEach(radio => {
            const nuevoRadio = radio.cloneNode(true);
            radio.parentNode.replaceChild(nuevoRadio, radio);
            nuevoRadio.addEventListener("change", () => {
                if (nuevoRadio.checked) filtrarBeneficiarios(contenedor);
            });
        });
    }

    function configurarCreacion(contenedor) {
        const boton = obtenerElementosSocial(contenedor).botonCrear;
        if (!boton) return;

        const nuevoBoton = boton.cloneNode(true);
        boton.parentNode.replaceChild(nuevoBoton, boton);

        nuevoBoton.addEventListener("click", () => {
            if (typeof window.cargarVistaIntranet === "function") {
                window.cargarVistaIntranet("ingresar_beneficiario", true);
            }
        });
    }

    function abrirEdicionBeneficiario(id) {
        if (typeof window.cargarVistaIntranet !== "function") return;
        const beneficiarioId = Number(id);
        if (!Number.isSafeInteger(beneficiarioId) || beneficiarioId < 1) return;

        window.cargarVistaIntranet("editar_beneficiario", true, { id: beneficiarioId });
    }

    function agregarDetalle(contenedor, etiqueta, valor) {
        const elemento = document.createElement("div");
        elemento.className = "detail-item";

        const titulo = document.createElement("span");
        titulo.className = "detail-label";
        titulo.textContent = etiqueta;

        const contenido = document.createElement("strong");
        contenido.className = "detail-value";

        const texto = valor === null || valor === undefined || String(valor).trim() === ""
            ? "—"
            : String(valor);

        contenido.textContent = texto;

        elemento.append(titulo, contenido);
        contenedor.appendChild(elemento);
    }

    async function abrirDetalles(boton, contenedor) {
        const elementos = obtenerElementosSocial(contenedor);
        const modal = elementos.modalDetalles;
        const cuerpo = elementos.modalCuerpo;

        if (!modal || !cuerpo) return;

        let beneficiario;
        try {
            beneficiario = JSON.parse(boton.dataset.beneficiary || "{}");
        } catch (error) {
            console.error("No se pudieron leer los detalles:", error);
            return;
        }

        cuerpo.replaceChildren();

        const cargando = document.createElement("p");
        cargando.textContent = "Cargando información y expediente...";
        cuerpo.appendChild(cargando);

        modal.classList.add("show");
        modal.setAttribute("aria-hidden", "false");

        const rejilla = document.createElement("div");
        rejilla.className = "detail-grid";

        // Incluimos el RUT en los detalles del modal
        const campos = [
            ["RUT / DNI", "rut"],
            ["Nombre", "name"],
            ["Apellido", "lastname"],
            ["Sede", "house"],
            ["Teléfono", "phone"],
            ["Dirección", "address"],
            ["Comuna", "commune"],
            ["Situación social", "social_situation"],
            ["Programa", "program"],
            ["Prioridad", "priority"],
            ["Estado", "status"],
            ["Fecha de registro", "registration_date"]
        ];

        campos.forEach(([etiqueta, clave]) => {
            if (!(clave in beneficiario)) return;
            let valor = beneficiario[clave];
            if (clave === "house" && !valor) {
                valor = "Administración central";
            }
            agregarDetalle(rejilla, etiqueta, valor);
        });

        cuerpo.replaceChildren();
        cuerpo.appendChild(rejilla);

        const obsGeneral = beneficiario.observations || beneficiario.observaciones;
        if (obsGeneral && String(obsGeneral).trim() !== "") {
            const observaciones = document.createElement("div");
            observaciones.className = "detail-observations";
            observaciones.style.marginTop = "16px";

            const tituloObservaciones = document.createElement("h3");
            tituloObservaciones.textContent = "Observaciones generales";
            tituloObservaciones.style.fontSize = "13px";
            tituloObservaciones.style.color = "var(--caritas-blue)";
            tituloObservaciones.style.marginBottom = "8px";

            const textoObservaciones = document.createElement("p");
            textoObservaciones.textContent = obsGeneral;
            textoObservaciones.style.fontSize = "13px";
            textoObservaciones.style.color = "var(--text-muted)";
            textoObservaciones.style.whiteSpace = "pre-wrap";

            observaciones.append(tituloObservaciones, textoObservaciones);
            cuerpo.appendChild(observaciones);
        }

        let atenciones =
            beneficiario.attentions ||
            beneficiario.attention_history ||
            beneficiario.atenciones ||
            [];

        const seccionHistorial = document.createElement("section");
        seccionHistorial.className = "detail-history-section";
        seccionHistorial.style.marginTop = "20px";

        const encabezadoHistorial = document.createElement("div");
        encabezadoHistorial.className = "detail-history-heading";

        const tituloHistorial = document.createElement("h3");
        tituloHistorial.className = "detail-history-title";
        tituloHistorial.style.fontSize = "13px";
        tituloHistorial.style.color = "var(--caritas-blue)";
        tituloHistorial.style.marginBottom = "8px";

        const iconoHistorial = document.createElement("span");
        iconoHistorial.className = "detail-history-icon";
        iconoHistorial.setAttribute("aria-hidden", "true");
        iconoHistorial.textContent = "▤ ";

        tituloHistorial.append(
            iconoHistorial,
            document.createTextNode("Historial de atención")
        );

        const contadorHistorial = document.createElement("span");
        contadorHistorial.className = "detail-history-count";
        contadorHistorial.textContent = "…";

        encabezadoHistorial.append(tituloHistorial, contadorHistorial);
        seccionHistorial.appendChild(encabezadoHistorial);

        const contenidoHistorial = document.createElement("p");
        contenidoHistorial.className = "history-message";
        contenidoHistorial.textContent = "Cargando historial de atención...";
        seccionHistorial.appendChild(contenidoHistorial);

        cuerpo.appendChild(seccionHistorial);

        if (!Array.isArray(atenciones) || atenciones.length === 0) {
            try {
                const respuesta = await fetch(
                    `../includes/beneficiary_attentions.php?id=${encodeURIComponent(beneficiario.id)}`,
                    {
                        method: "GET",
                        credentials: "same-origin",
                        headers: {
                            "Accept": "application/json"
                        }
                    }
                );

                const resultado = await respuesta.json();

                if (!respuesta.ok) {
                    throw new Error(
                        resultado.message ||
                        "No se pudo consultar el historial."
                    );
                }

                atenciones = Array.isArray(resultado)
                    ? resultado
                    : resultado.attentions ||
                      resultado.atenciones ||
                      resultado.data ||
                      [];

                if (!Array.isArray(atenciones)) {
                    throw new Error(
                        "La API devolvió un formato de historial no válido."
                    );
                }
            } catch (error) {
                console.error("Error al cargar el historial:", error);
                contadorHistorial.textContent = "!";
                contenidoHistorial.classList.add("is-error");
                contenidoHistorial.textContent = error.message || "No se pudo cargar el historial.";
                return;
            }
        }

        if (atenciones.length === 0) {
            contadorHistorial.textContent = "0";
            contenidoHistorial.textContent = "Este beneficiario todavía no tiene atenciones registradas.";
            return;
        }

        contadorHistorial.textContent = String(atenciones.length);

        const contenedorTabla = document.createElement("div");
        contenedorTabla.className = "history-table-container";
        contenedorTabla.style.maxHeight = "220px";
        contenedorTabla.style.overflowY = "auto";
        contenedorTabla.style.border = "1px solid var(--border-color, #e2e8f0)";
        contenedorTabla.style.borderRadius = "8px";

        const tabla = document.createElement("table");
        tabla.className = "history-table";
        tabla.style.width = "100%";
        tabla.style.borderCollapse = "collapse";
        tabla.style.fontSize = "12px";

        const thead = document.createElement("thead");
        const filaCabecera = document.createElement("tr");
        filaCabecera.style.background = "var(--surface-bg, #f8fafc)";
        filaCabecera.style.textAlign = "left";

        ["Lugar / Parroquia", "Dirección", "Razón", "Fecha de Atencion"].forEach(texto => {
            const th = document.createElement("th");
            th.scope = "col";
            th.style.padding = "8px 10px";
            th.style.borderBottom = "1px solid #e2e8f0";
            th.textContent = texto;
            filaCabecera.appendChild(th);
        });

        thead.appendChild(filaCabecera);

        const tbody = document.createElement("tbody");

        atenciones.forEach(atencion => {
            const fila = document.createElement("tr");

            const lugar = atencion.location_type === "Parroquia"
                ? atencion.parish_name
                : atencion.site_name;

            const valores = [
                lugar || "—",
                atencion.address || "—",
                atencion.reason || atencion.request || "—",
                atencion.attention_date || atencion.created_at || "—"
            ];

            valores.forEach(valor => {
                const td = document.createElement("td");
                td.style.padding = "8px 10px";
                td.style.borderBottom = "1px solid #f1f5f9";
                td.textContent = String(valor);
                fila.appendChild(td);
            });

            tbody.appendChild(fila);
        });

        tabla.append(thead, tbody);
        contenedorTabla.replaceChildren(tabla);
        contenidoHistorial.replaceWith(contenedorTabla);

        const botonCerrar = elementos.modalCerrar;
        if (botonCerrar) botonCerrar.focus();
    }

    function cerrarDetalles(contenedor) {
        const doc = contenedor || document;
        const modal = doc.querySelector("#beneficiary-modal");
        if (!modal) return;

        modal.classList.remove("show");
        modal.setAttribute("aria-hidden", "true");
        modal.style.pointerEvents = "none";

        setTimeout(() => {
            modal.style.pointerEvents = "";
        }, 200);
    }

    function configurarModalDetalles(contenedor) {
        const doc = contenedor || document;
        const modal = doc.querySelector("#beneficiary-modal");

        if (!modal) return;

        if (modal.dataset.listenerFondo !== "true") {
            modal.dataset.listenerFondo = "true";
            modal.addEventListener("click", (evento) => {
                if (evento.target === modal) {
                    cerrarDetalles(contenedor);
                }
            });
        }

        const btnCerrarCruz = doc.querySelector("#close-beneficiary-modal");
        const btnCerrarBajo = doc.querySelector("#btn-close-modal");

        [btnCerrarCruz, btnCerrarBajo].forEach(boton => {
            if (!boton) return;

            const nuevoBoton = boton.cloneNode(true);
            boton.parentNode.replaceChild(nuevoBoton, boton);

            nuevoBoton.addEventListener("click", (e) => {
                e.preventDefault();
                e.stopPropagation();
                cerrarDetalles(contenedor);
            });
        });
    }

    function cerrarModalEliminar(contenedor) {
        const modal = obtenerElementosSocial(contenedor).modalEliminar;
        if (!modal) return;

        modal.classList.remove("show");
        modal.setAttribute("aria-hidden", "true");
        beneficiarioAEliminar = null;
    }

    function eliminarBeneficiario(boton, contenedor) {
        const id = Number(boton.dataset.beneficiaryId);
        const etiqueta = boton.dataset.beneficiaryLabel || "este beneficiario";

        if (!Number.isSafeInteger(id) || id < 1) {
            notificar("error", "Beneficiario no válido", "No se pudo identificar el beneficiario seleccionado.");
            return;
        }

        const modal = obtenerElementosSocial(contenedor).modalEliminar;
        if (!modal) {
            notificar("error", "Modal no encontrado", "No se encontró la ventana de confirmación.");
            return;
        }

        beneficiarioAEliminar = { id };

        const mensaje = modal.querySelector(".delete-modal p");
        if (mensaje) {
            mensaje.textContent = `¿Estás seguro de que deseas eliminar a ${etiqueta}?`;
        }

        modal.classList.add("show");
        modal.setAttribute("aria-hidden", "false");

        const cancelar = modal.querySelector(".modal-cancel");
        if (cancelar) cancelar.focus();
    }

    async function confirmarEliminar(contenedor) {
        if (!beneficiarioAEliminar || eliminandoEnCurso) return;

        eliminandoEnCurso = true;
        const seleccionado = { ...beneficiarioAEliminar };
        const elementos = obtenerElementosSocial(contenedor);
        const modal = elementos.modalEliminar;
        if (!modal) {
            eliminandoEnCurso = false;
            return;
        }

        const botonCancelar = modal.querySelector(".modal-cancel");
        const botonEliminar = modal.querySelector(".modal-delete");

        if (botonCancelar) botonCancelar.disabled = true;

        if (botonEliminar) {
            botonEliminar.disabled = true;
            botonEliminar.dataset.textoOriginal = botonEliminar.textContent;
            botonEliminar.textContent = "Eliminando...";
        }

        try {
            const datos = new FormData();
            datos.append("tipo", "beneficiario");
            datos.append("id", String(seleccionado.id));

            const respuesta = await fetch("../includes/eliminacion.php", {
                method: "POST",
                body: datos,
                credentials: "same-origin",
                headers: { "Accept": "application/json" }
            });

            const resultado = await respuesta.json();

            if (!respuesta.ok || resultado.success !== true) {
                throw new Error(resultado.message || "No se pudo eliminar el beneficiario.");
            }

            cerrarModalEliminar(contenedor);

            notificar(
                "success",
                "Beneficiario eliminado",
                resultado.message || "El beneficiario fue eliminado correctamente."
            );

            if (typeof window.cargarVistaIntranet === "function") {
                window.cargarVistaIntranet("atencion_social");
            } else {
                window.location.reload();
            }
        } catch (error) {
            console.error("Error al eliminar beneficiario:", error);
            notificar("error", "Error al eliminar", error.message || "No se pudo eliminar el beneficiario.");
        } finally {
            eliminandoEnCurso = false;

            if (botonCancelar) botonCancelar.disabled = false;

            if (botonEliminar) {
                botonEliminar.disabled = false;
                botonEliminar.textContent = botonEliminar.dataset.textoOriginal || "Eliminar";
            }
        }
    }

    function configurarModalEliminar(contenedor) {
        const modal = obtenerElementosSocial(contenedor).modalEliminar;
        if (!modal) return;

        const nuevoModal = modal.cloneNode(true);
        modal.parentNode.replaceChild(nuevoModal, modal);

        const cancelar = nuevoModal.querySelector(".modal-cancel");
        const confirmar = nuevoModal.querySelector(".modal-delete");

        if (cancelar) {
            cancelar.addEventListener("click", () => {
                cerrarModalEliminar(contenedor);
            });
        }

        if (confirmar) {
            confirmar.addEventListener("click", () => {
                confirmarEliminar(contenedor);
            });
        }

        nuevoModal.addEventListener("click", (evento) => {
            if (evento.target === nuevoModal) {
                cerrarModalEliminar(contenedor);
            }
        });
    }

    function configurarAcciones(contenedor) {
        const tabla = obtenerElementosSocial(contenedor).tabla;
        if (!tabla) return;

        const nuevaTabla = tabla.cloneNode(true);
        tabla.parentNode.replaceChild(nuevaTabla, tabla);

        nuevaTabla.addEventListener("click", (evento) => {
            const boton = evento.target.closest("[data-action]");
            if (!boton || !nuevaTabla.contains(boton)) return;

            const accion = boton.dataset.action;
            const id = boton.dataset.beneficiaryId;

            if (accion === "ver") {
                abrirDetalles(boton, contenedor);
                return;
            }

            if (accion === "editar") {
                abrirEdicionBeneficiario(id);
                return;
            }

            if (accion === "eliminar") {
                eliminarBeneficiario(boton, contenedor);
            }
        });
    }

    function inicializarAtencionSocial(contenedor) {
        const elementos = obtenerElementosSocial(contenedor);
        if (!elementos.tabla) return;

        configurarFiltroDesplegableSedes(contenedor);
        configurarFiltros(contenedor);
        configurarPaginacion(contenedor);
        configurarCreacion(contenedor);
        configurarModalDetalles(contenedor);
        configurarModalEliminar(contenedor);
        configurarAcciones(contenedor);

        filtrarBeneficiarios(contenedor);
    }

    window.inicializar = inicializarAtencionSocial;
    window.inicializarAtencionSocial = inicializarAtencionSocial;

    window.cerrarModalEliminarSocial = function () {
        cerrarModalEliminar(document);
    };

    window.confirmarEliminarSocial = function () {
        confirmarEliminar(document);
    };

})();