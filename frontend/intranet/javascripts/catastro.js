/* ============================================================
   CÁRITAS 2.0 — CATASTRO.JS
============================================================ */

(function () {
    "use strict";

    let paginaActual = 1;
    let equiposFiltrados = [];
    let equipoAEliminar = null;
    let eliminandoEnCurso = false;
    const equiposPorPagina = 5;

    const nombresCategorias = {
        computadoras: "Computadoras",
        impresoras: "Impresoras",
        pantallas: "Pantallas",
        telefonos: "Teléfonos",
        videovigilancias: "Videovigilancia",
        accesorios: "Accesorios"
    };

    function obtenerElementosCatastro(contenedor) {
        const doc = contenedor || document;

        return {
            tabla: doc.querySelector("#cadastre-table"),
            tablaCuerpo: doc.querySelector("#cadastre-table-body"),
            buscador: doc.querySelector("#cadastre-search"),
            radiosSede: doc.querySelectorAll('input[name="catastro-sede"]'),
            radiosCategoria: doc.querySelectorAll('input[name="categoria"]'),
            paginacion: doc.querySelector("#pagination"),
            numerosPagina: doc.querySelector("#pagination-numbers"),
            anterior: doc.querySelector("#pagination-prev"),
            siguiente: doc.querySelector("#pagination-next"),
            informacion: doc.querySelector("#pagination-info"),
            botonCrear: doc.querySelector("#btn-crear-equipo"),
            filtroBoton: doc.querySelector("#filter-button"),
            filtroPanel: doc.querySelector("#filter-panel"),
            filtroFlecha: doc.querySelector("#filter-arrow"),
            modalDetalles: doc.querySelector("#modal-equipo"),
            modalCuerpo: doc.querySelector("#modal-body"),
            modalCerrar: doc.querySelector("#modal-close"),
            modalCerrarBoton: doc.querySelector("#modal-button-close"),
            modalEliminar: doc.querySelector("#delete-modal")
        };
    }

    function obtenerFilasCatastro(contenedor) {
        const doc = contenedor || document;
        const cuerpo = doc.querySelector("#cadastre-table-body");
        if (!cuerpo) return [];

        return Array.from(cuerpo.querySelectorAll("tr[data-category]"));
    }

    function notificar(tipo, titulo, mensaje) {
        if (typeof window.mostrarNotificacion === "function") {
            window.mostrarNotificacion(tipo, titulo, mensaje);
        } else {
            console[tipo === "error" ? "error" : "log"](`${titulo}: ${mensaje}`);
        }
    }

    function configurarFiltroDesplegableSedes(contenedor) {
        const elementos = obtenerElementosCatastro(contenedor);
        const boton = elementos.filtroBoton;
        const panel = elementos.filtroPanel;
        const flecha = elementos.filtroFlecha;

        if (!boton || !panel) return;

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

        if (!window._catastroCierreGlobalRegistrado) {
            window._catastroCierreGlobalRegistrado = true;
            document.addEventListener("click", (evento) => {
                const card = evento.target.closest(".catastro-location-card");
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
        return radio ? radio.value : "Todo";
    }

    function coincideSede(fila, elementos) {
        if (window.esHostMaster !== true) return true;
        const sede = obtenerSedeSeleccionada(elementos);
        return sede === "Todo" || obtenerSede(fila) === sede;
    }

    function filtrarCatastro(contenedor) {
        const elementos = obtenerElementosCatastro(contenedor);
        if (!elementos.tabla) return;

        const filas = obtenerFilasCatastro(contenedor);
        const texto = elementos.buscador ? elementos.buscador.value.trim().toLowerCase() : "";

        const categoriaRadio = Array.from(elementos.radiosCategoria).find(radio => radio.checked);
        const categoriaSeleccionada = categoriaRadio ? categoriaRadio.value : "Todo";

        equiposFiltrados = filas.filter((fila) => {
            if (!coincideSede(fila, elementos)) return false;

            const coincideCategoria =
                categoriaSeleccionada === "Todo" ||
                fila.dataset.category === categoriaSeleccionada;

            if (!coincideCategoria) return false;

            return !texto || fila.textContent.toLowerCase().includes(texto);
        });

        paginaActual = 1;
        mostrarPagina(contenedor);
    }

    function mostrarPagina(contenedor) {
        const elementos = obtenerElementosCatastro(contenedor);
        const filas = obtenerFilasCatastro(contenedor);

        if (!elementos.tabla) return;

        const total = equiposFiltrados.length;
        const totalPaginas = Math.ceil(total / equiposPorPagina);

        if (paginaActual > totalPaginas) {
            paginaActual = Math.max(1, totalPaginas);
        }
        if (paginaActual < 1) paginaActual = 1;

        filas.forEach(fila => { fila.hidden = true; });

        const inicio = (paginaActual - 1) * equiposPorPagina;
        const fin = Math.min(inicio + equiposPorPagina, total);

        equiposFiltrados.slice(inicio, fin).forEach(fila => {
            fila.hidden = false;
        });

        let cuerpoTabla = elementos.tablaCuerpo || (elementos.tabla ? elementos.tabla.querySelector("tbody") : null);
        let filaVacia = cuerpoTabla ? cuerpoTabla.querySelector(".catastro-fila-vacia-dinamica") : null;

        if (total === 0) {
            if (!filaVacia && cuerpoTabla) {
                filaVacia = document.createElement("tr");
                filaVacia.className = "catastro-fila-vacia-dinamica";
                const numColumnas = window.esHostMaster ? 8 : 7;
                filaVacia.innerHTML = `
                    <td colspan="${numColumnas}" class="catastro-empty">
                        No se encontraron equipos con los filtros seleccionados.
                    </td>
                `;
                cuerpoTabla.appendChild(filaVacia);
            }
            if (filaVacia) filaVacia.hidden = false;
        } else {
            if (filaVacia) filaVacia.hidden = true;
        }

        if (elementos.informacion) {
            elementos.informacion.textContent = total === 0
                ? "No se encontraron equipos."
                : `Mostrando ${inicio + 1} a ${fin} de ${total} equipos`;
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
        const elementos = obtenerElementosCatastro(contenedor);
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
        const elementos = obtenerElementosCatastro(contenedor);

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
                const totalPaginas = Math.ceil(equiposFiltrados.length / equiposPorPagina);
                if (paginaActual < totalPaginas) {
                    paginaActual++;
                    mostrarPagina(contenedor);
                }
            });
        }
    }

    function configurarFiltros(contenedor) {
        const elementos = obtenerElementosCatastro(contenedor);

        if (elementos.buscador) {
            const nuevoBuscador = elementos.buscador.cloneNode(true);
            elementos.buscador.parentNode.replaceChild(nuevoBuscador, elementos.buscador);
            nuevoBuscador.addEventListener("input", () => {
                filtrarCatastro(contenedor);
            });
        }

        elementos.radiosSede.forEach(radio => {
            const nuevoRadio = radio.cloneNode(true);
            radio.parentNode.replaceChild(nuevoRadio, radio);
            nuevoRadio.addEventListener("change", () => {
                if (nuevoRadio.checked) filtrarCatastro(contenedor);
            });
        });

        elementos.radiosCategoria.forEach(radio => {
            const nuevoRadioCat = radio.cloneNode(true);
            radio.parentNode.replaceChild(nuevoRadioCat, radio);
            nuevoRadioCat.addEventListener("change", () => {
                if (nuevoRadioCat.checked) filtrarCatastro(contenedor);
            });
        });
    }

    function abrirEdicionEquipo(tipo, id) {
        if (typeof window.cargarVistaIntranet !== "function") return;

        const equipoId = Number(id);

        if (
            !Number.isSafeInteger(equipoId) ||
            equipoId < 1 ||
            !tipo ||
            !Object.prototype.hasOwnProperty.call(nombresCategorias, tipo)
        ) {
            notificar(
                "error",
                "Equipo no válido",
                "No se pudo identificar el equipo seleccionado."
            );
            return;
        }

        window.cargarVistaIntranet("editar_equipo", true, {
            id: equipoId,
            categoria: tipo
        });
    }

    function abrirCreacionEquipo() {
        if (typeof window.cargarVistaIntranet !== "function") return;
        window.cargarVistaIntranet("ingresar_equipo", true);
    }

    function configurarCreacion(contenedor) {
        const boton = obtenerElementosCatastro(contenedor).botonCrear;
        if (!boton) return;

        const nuevoBoton = boton.cloneNode(true);
        boton.parentNode.replaceChild(nuevoBoton, boton);

        nuevoBoton.addEventListener("click", () => {
            abrirCreacionEquipo();
        });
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

    function abrirDetalles(boton, contenedor) {
        const elementos = obtenerElementosCatastro(contenedor);
        const modal = elementos.modalDetalles;
        const cuerpo = elementos.modalCuerpo;

        if (!modal || !cuerpo) return;

        let equipo;
        try {
            equipo = JSON.parse(boton.dataset.equipment || "{}");
        } catch (error) {
            console.error("No se pudieron leer los detalles:", error);
            notificar("error", "Error", "No se pudieron interpretar los datos del equipo.");
            return;
        }

        cuerpo.replaceChildren();

        const categoria = nombresCategorias[boton.dataset.equipmentType] || boton.dataset.equipmentType || "Equipo";
        const titulo = modal.querySelector("#modal-equipo-titulo");
        if (titulo) titulo.textContent = `Detalles: ${categoria}`;

        const rejilla = document.createElement("div");
        rejilla.className = "detail-grid";

        const campos = [
            ["ID técnico", "technical_id"],
            ["Categoría", "_nombre_categoria"],
            ["Marca y modelo", "brand_model"],
            ["Número de serie", "serial_number"],
            ["Sede", "house"],
            ["Ubicación", "location"],
            ["Estado operativo", "operational_status"],
            ["Tipo de teléfono", "phone_type"],
            ["Número telefónico", "phone_number"],
            ["IMEI", "imei"],
            ["Procesador", "processor"],
            ["Memoria RAM", "ram"],
            ["Almacenamiento", "storage"],
            ["Sistema operativo", "operating_system"],
            ["Tecnología de impresión", "printing_technology"],
            ["Formatos admitidos", "supported_formats"],
            ["Conectividad", "connectivity"],
            ["Consumibles", "consumables"],
            ["Tamaño y resolución", "inches_resolution"],
            ["Accesorios incluidos", "included_accessories"],
            ["Tipo de instalación", "installation_type"],
            ["Canales", "channels"],
            ["Cantidad", "quantity"],
            ["Fecha de registro", "created_at"]
        ];

        campos.forEach(([etiqueta, clave]) => {
            if (!(clave in equipo)) return;
            let valor = equipo[clave];
            if (clave === "house" && !valor) {
                valor = "Administración central";
            }
            agregarDetalle(rejilla, etiqueta, valor);
        });

        cuerpo.appendChild(rejilla);

        if (equipo.observations) {
            const observaciones = document.createElement("div");
            observaciones.className = "detail-observations";

            const tituloObservaciones = document.createElement("h3");
            tituloObservaciones.textContent = "Observaciones";

            const textoObservaciones = document.createElement("p");
            textoObservaciones.textContent = equipo.observations;

            observaciones.append(tituloObservaciones, textoObservaciones);
            cuerpo.appendChild(observaciones);
        }

        modal.classList.add("show");
        modal.setAttribute("aria-hidden", "false");

        const botonCerrar = elementos.modalCerrar;
        if (botonCerrar) botonCerrar.focus();
    }

    function cerrarDetalles(contenedor) {
        const doc = contenedor || document;
        const modal = obtenerElementosCatastro(doc).modalDetalles;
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
        const elementos = obtenerElementosCatastro(doc);
        const modal = elementos.modalDetalles;

        if (!modal) return;

        // Cerrar al hacer clic en el fondo oscuro del modal
        if (modal.dataset.listenerFondo !== "true") {
            modal.dataset.listenerFondo = "true";
            modal.addEventListener("click", (evento) => {
                if (evento.target === modal) {
                    cerrarDetalles(contenedor);
                }
            });
        }

        // Selección segura de los botones de cierre
        const botonesCierre = [
            elementos.modalCerrar,
            elementos.modalCerrarBoton,
            modal.querySelector("#modal-close"),
            modal.querySelector("#modal-button-close")
        ];

        botonesCierre.forEach(boton => {
            if (!boton || !boton.parentNode) return;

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
        const modal = obtenerElementosCatastro(contenedor).modalEliminar;
        if (!modal) return;

        modal.classList.remove("show");
        modal.setAttribute("aria-hidden", "true");
        equipoAEliminar = null;
    }

    function eliminarEquipo(boton, contenedor) {
        const id = Number(boton.dataset.equipmentId);
        const tipo = boton.dataset.equipmentType;
        const etiqueta = boton.dataset.equipmentLabel || "este equipo";

        if (!Number.isSafeInteger(id) || id < 1 || !tipo) {
            notificar("error", "Equipo no válido", "No se pudo identificar el equipo seleccionado.");
            return;
        }

        const modal = obtenerElementosCatastro(contenedor).modalEliminar;
        if (!modal) {
            notificar("error", "Modal no encontrado", "No se encontró la ventana de confirmación.");
            return;
        }

        equipoAEliminar = { id, tipo };

        const mensaje = modal.querySelector(".delete-modal p");
        if (mensaje) {
            mensaje.textContent = `¿Estás seguro de que deseas eliminar ${etiqueta}?`;
        }

        modal.classList.add("show");
        modal.setAttribute("aria-hidden", "false");

        const cancelar = modal.querySelector(".modal-cancel");
        if (cancelar) cancelar.focus();
    }

    async function confirmarEliminar(contenedor) {
        if (!equipoAEliminar || eliminandoEnCurso) return;

        eliminandoEnCurso = true;
        const seleccionado = { ...equipoAEliminar };
        const elementos = obtenerElementosCatastro(contenedor);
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
            datos.append("tipo", "catastro");
            datos.append("id", String(seleccionado.id));
            datos.append("categoria", seleccionado.tipo);

            const respuesta = await fetch("../includes/eliminacion.php", {
                method: "POST",
                body: datos,
                credentials: "same-origin",
                headers: { "Accept": "application/json" }
            });

            const resultado = await respuesta.json();

            if (!respuesta.ok || resultado.success !== true) {
                throw new Error(resultado.message || "No se pudo eliminar el equipo.");
            }

            cerrarModalEliminar(contenedor);

            notificar(
                "success",
                "Equipo eliminado",
                resultado.message || "El equipo fue eliminado correctamente."
            );

            if (typeof window.cargarVistaIntranet === "function") {
                window.cargarVistaIntranet("catastro");
            } else {
                window.location.reload();
            }
        } catch (error) {
            console.error("Error al eliminar equipo:", error);
            notificar("error", "Error al eliminar", error.message || "No se pudo eliminar el equipo.");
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
        const modal = obtenerElementosCatastro(contenedor).modalEliminar;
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
        const tabla = obtenerElementosCatastro(contenedor).tabla;
        if (!tabla) return;

        const nuevaTabla = tabla.cloneNode(true);
        tabla.parentNode.replaceChild(nuevaTabla, tabla);

        nuevaTabla.addEventListener("click", (evento) => {
            const boton = evento.target.closest("[data-action]");
            if (!boton || !nuevaTabla.contains(boton)) return;

            const accion = boton.dataset.action;
            const id = Number(boton.dataset.equipmentId);
            const tipo = boton.dataset.equipmentType;

            if (accion === "ver") {
                abrirDetalles(boton, contenedor);
                return;
            }

            if (accion === "editar") {
                abrirEdicionEquipo(tipo, id);
                return;
            }

            if (accion === "eliminar") {
                eliminarEquipo(boton, contenedor);
            }
        });
    }

    function inicializarCatastro(contenedor) {
        const elementos = obtenerElementosCatastro(contenedor);
        if (!elementos.tabla) return;

        configurarFiltroDesplegableSedes(contenedor);
        configurarFiltros(contenedor);
        configurarPaginacion(contenedor);
        configurarCreacion(contenedor);
        configurarModalDetalles(contenedor);
        configurarModalEliminar(contenedor);
        configurarAcciones(contenedor);

        filtrarCatastro(contenedor);
    }

    window.inicializarCatastro = inicializarCatastro;
    window.abrirEdicionEquipo = abrirEdicionEquipo;
    window.abrirCreacionEquipo = abrirCreacionEquipo;

    window.cerrarModalEliminarCatastro = function () {
        cerrarModalEliminar(document);
    };

    window.confirmarEliminarCatastro = function () {
        confirmarEliminar(document);
    };

})();