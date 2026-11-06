/* ============================================================
   CÁRITAS 2.0 — INVENTARIO Y BODEGA.JS
============================================================ */

(function () {
    "use strict";

    let paginaActual = 1;
    let inventarioFiltrado = [];
    let productoAEliminar = null;
    let eliminandoEnCurso = false;
    const itemsPorPagina = 5;

    function obtenerElementosInventario(contenedor) {
        const doc = contenedor || document;

        return {
            tabla: doc.querySelector("#inventory-table-body"),
            buscador: doc.querySelector("#inventory-search"),
            radiosSede: doc.querySelectorAll('input[name="house-filter"]'),
            filtroMovimiento: doc.querySelector("#filter-movement"),
            filtroEstado: doc.querySelector("#filter-status"),
            filtroStock: doc.querySelector("#filter-stock"),
            stockValue: doc.querySelector("#stock-value"),
            filtroCantidad: doc.querySelector("#filter-quantity"),
            quantityValue: doc.querySelector("#quantity-value"),
            paginacion: doc.querySelector("#pagination"),
            numerosPagina: doc.querySelector("#pagination-numbers"),
            anterior: doc.querySelector("#pagination-prev"),
            siguiente: doc.querySelector("#pagination-next"),
            informacion: doc.querySelector("#pagination-info"),
            botonCrear: doc.querySelector("#btn-nuevo-producto"),
            filtroBoton: doc.querySelector("#filter-button"),
            filtroPanel: doc.querySelector("#filter-panel"),
            filtroFlecha: doc.querySelector("#filter-arrow"),
            modalDetalles: doc.querySelector("#inventory-modal"),
            modalCuerpo: doc.querySelector("#inventory-modal-body"),
            modalCerrar: doc.querySelector("#close-inventory-modal"),
            modalCerrarBoton: doc.querySelector("#btn-close-modal"),
            modalEliminar: doc.querySelector("#delete-inventory-modal")
        };
    }

    function obtenerFilasInventario(contenedor) {
        const tabla = (contenedor || document).querySelector("#inventory-table-body");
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
        const elementos = obtenerElementosInventario(contenedor);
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

        if (!window._inventoryCierreGlobalRegistrado) {
            window._inventoryCierreGlobalRegistrado = true;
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
        const radios = (elementos && elementos.radiosSede && elementos.radiosSede.length > 0) 
            ? elementos.radiosSede 
            : document.querySelectorAll('input[name="house-filter"]');
            
        const radio = Array.from(radios).find(elemento => elemento.checked);
        return radio ? radio.value : "Todo";
    }

    function coincideSede(fila, elementos) {
        if (window.esHostMaster !== true) return true;
        const sede = obtenerSedeSeleccionada(elementos);
        
        if (!sede || sede === "Todos" || sede === "Todo") return true;
        
        return obtenerSede(fila) === sede;
    }

    function calcularEstadoVencimiento(fechaVencimientoStr) {
        if (!fechaVencimientoStr || fechaVencimientoStr === "null" || fechaVencimientoStr === "Sin fecha" || fechaVencimientoStr === "—") {
            return { texto: "Sin fecha", clase: "inventory-semaforo-sin-fecha" };
        }

        let partes;
        if (fechaVencimientoStr.includes("-")) {
            partes = fechaVencimientoStr.split("-");
        } else if (fechaVencimientoStr.includes("/")) {
            partes = fechaVencimientoStr.split("/");
        } else {
            return { texto: "Sin fecha", clase: "inventory-semaforo-sin-fecha" };
        }

        let anio, mes, dia;
        if (partes[0].length === 4) {
            anio = parseInt(partes[0], 10);
            mes = parseInt(partes[1], 10) - 1;
            dia = parseInt(partes[2], 10);
        } else {
            dia = parseInt(partes[0], 10);
            mes = parseInt(partes[1], 10) - 1;
            anio = parseInt(partes[2], 10);
        }

        const fechaVenc = new Date(anio, mes, dia);
        if (isNaN(fechaVenc.getTime())) {
            return { texto: "Sin fecha", clase: "inventory-semaforo-sin-fecha" };
        }

        const hoy = new Date();
        hoy.setHours(0, 0, 0, 0);

        const diferenciaTiempo = fechaVenc.getTime() - hoy.getTime();
        const diferenciaDias = Math.ceil(diferenciaTiempo / (1000 * 3600 * 24));

        if (diferenciaDias < 0) {
            return { texto: "Vencido", clase: "inventory-semaforo-vencido" };
        } else if (diferenciaDias <= 30) {
            return { texto: "Por vencer", clase: "inventory-semaforo-por-vencer" };
        } else {
            return { texto: "Vigente", clase: "inventory-semaforo-vigente" };
        }
    }

    function aplicarEstadosVencimientoTabla(contenedor) {
        const filas = obtenerFilasInventario(contenedor);
        const esMaster = window.esHostMaster === true;
        const indiceVencimiento = esMaster ? 7 : 6;
        const indiceEstado = esMaster ? 8 : 7;

        filas.forEach(fila => {
            if (fila.querySelector(".social-empty")) return;
            const celdas = fila.querySelectorAll("td");
            
            const celdaVencimiento = celdas[indiceVencimiento];
            const celdaEstado = celdas[indiceEstado];

            if (celdaVencimiento && celdaEstado) {
                const fechaTexto = celdaVencimiento.textContent.trim();
                const resultado = calcularEstadoVencimiento(fechaTexto);

                const badge = celdaEstado.querySelector(".inventory-semaforo") || document.createElement("span");
                badge.className = `inventory-semaforo ${resultado.clase}`;
                badge.innerHTML = `● ${resultado.texto}`;

                if (!celdaEstado.contains(badge)) {
                    celdaEstado.replaceChildren(badge);
                }
            }
        });
    }

    function verificarAlertasVencimientoVisuales(contenedor) {
        if (sessionStorage.getItem("alerta_inventario_mostrada") === "true") {
            return;
        }

        const filas = obtenerFilasInventario(contenedor);
        let contadorVencidos = 0;
        let contadorPorVencer = 0;

        filas.forEach(fila => {
            if (fila.querySelector(".social-empty")) return;
            const celdaEstado = fila.querySelector(".inventory-semaforo");
            if (celdaEstado) {
                if (celdaEstado.classList.contains("inventory-semaforo-vencido")) {
                    contadorVencidos++;
                } else if (celdaEstado.classList.contains("inventory-semaforo-por-vencer")) {
                    contadorPorVencer++;
                }
            }
        });

        if (contadorVencidos > 0) {
            notificar("error", "¡Alerta de Inventario!", `Hay ${contadorVencidos} producto(s) vencido(s) en el almacén.`);
            sessionStorage.setItem("alerta_inventario_mostrada", "true");
        } else if (contadorPorVencer > 0) {
            notificar("warning", "Aviso de Vencimiento", `Hay ${contadorPorVencer} producto(s) por vencer en los próximos 30 días.`);
            sessionStorage.setItem("alerta_inventario_mostrada", "true");
        }
    }

    function inicializarRangosFiltros(contenedor, filas) {
        const elementos = obtenerElementosInventario(contenedor);
        let maxStock = 0;
        let maxCantidad = 0;

        filas.forEach(fila => {
            if (fila.querySelector(".social-empty")) return;
            const celdas = fila.querySelectorAll("td");
            const stockVal = parseInt(celdas[3]?.textContent || "0", 10);
            const cantVal = parseInt(celdas[4]?.textContent || "0", 10);

            if (!isNaN(stockVal) && stockVal > maxStock) maxStock = stockVal;
            if (!isNaN(cantVal) && cantVal > maxCantidad) maxCantidad = cantVal;
        });

        if (elementos.filtroStock) {
            elementos.filtroStock.min = "0";
            elementos.filtroStock.max = String(maxStock > 0 ? maxStock : 100);
            if (!elementos.filtroStock.value) elementos.filtroStock.value = "0";
            if (elementos.stockValue) elementos.stockValue.textContent = elementos.filtroStock.value === "0" ? "Todo" : `≥ ${elementos.filtroStock.value}`;
        }

        if (elementos.filtroCantidad) {
            elementos.filtroCantidad.min = "0";
            elementos.filtroCantidad.max = String(maxCantidad > 0 ? maxCantidad : 100);
            if (!elementos.filtroCantidad.value) elementos.filtroCantidad.value = "0";
            if (elementos.quantityValue) elementos.quantityValue.textContent = elementos.filtroCantidad.value === "0" ? "Todo" : `≥ ${elementos.filtroCantidad.value}`;
        }
    }

    function filtrarInventario(contenedor) {
        const elementos = obtenerElementosInventario(contenedor);
        if (!elementos.tabla) return;

        const filas = obtenerFilasInventario(contenedor);
        
        if (elementos.filtroStock && (!elementos.filtroStock.max || elementos.filtroStock.max === "0")) {
            inicializarRangosFiltros(contenedor, filas);
        }

        const texto = elementos.buscador ? elementos.buscador.value.trim().toLowerCase() : "";
        const movimientoVal = elementos.filtroMovimiento ? elementos.filtroMovimiento.value.toLowerCase() : "todos";
        const estadoVal = elementos.filtroEstado ? elementos.filtroEstado.value.toLowerCase() : "todos";
        
        const stockMinimo = elementos.filtroStock ? parseInt(elementos.filtroStock.value, 10) : 0;
        const cantidadMinima = elementos.filtroCantidad ? parseInt(elementos.filtroCantidad.value, 10) : 0;

        inventarioFiltrado = filas.filter((fila) => {
            if (fila.querySelector(".social-empty")) return false;
            if (!coincideSede(fila, elementos)) return false;

            const textoFila = fila.textContent.toLowerCase();
            if (texto && !textoFila.includes(texto)) {
                return false;
            }

            if (movimientoVal !== "todos") {
                const celdaMovimiento = fila.querySelectorAll("td")[2];
                const textoMov = celdaMovimiento ? celdaMovimiento.textContent.trim().toLowerCase() : "";
                if (!textoMov.includes(movimientoVal)) {
                    return false;
                }
            }

            if (estadoVal !== "todos") {
                const celdaEstado = fila.querySelector(".inventory-semaforo");
                if (celdaEstado) {
                    const claseEstado = celdaEstado.className.toLowerCase();
                    if (!claseEstado.includes(estadoVal)) {
                        return false;
                    }
                }
            }

            if (stockMinimo > 0) {
                const celdaStock = fila.querySelectorAll("td")[3];
                const valStock = parseInt(celdaStock?.textContent || "0", 10);
                if (isNaN(valStock) || valStock < stockMinimo) {
                    return false;
                }
            }

            if (cantidadMinima > 0) {
                const celdaCantidad = fila.querySelectorAll("td")[4];
                const valCant = parseInt(celdaCantidad?.textContent || "0", 10);
                if (isNaN(valCant) || valCant < cantidadMinima) {
                    return false;
                }
            }

            return true;
        });

        paginaActual = 1;
        mostrarPagina(contenedor);
    }

    function mostrarPagina(contenedor) {
        const elementos = obtenerElementosInventario(contenedor);
        const filas = obtenerFilasInventario(contenedor);

        if (!elementos.tabla) return;

        const total = inventarioFiltrado.length;
        const totalPaginas = Math.ceil(total / itemsPorPagina);

        if (paginaActual > totalPaginas) {
            paginaActual = Math.max(1, totalPaginas);
        }
        if (paginaActual < 1) paginaActual = 1;

        filas.forEach(fila => {
            if (!fila.querySelector(".social-empty")) {
                fila.hidden = true;
            }
        });

        const inicio = (paginaActual - 1) * itemsPorPagina;
        const fin = Math.min(inicio + itemsPorPagina, total);

        inventarioFiltrado.slice(inicio, fin).forEach((fila, idx) => {
            fila.hidden = false;
            const celdaNumero = fila.querySelector("td");
            if (celdaNumero) {
                celdaNumero.textContent = inicio + idx + 1;
            }
        });

        let filaVacia = elementos.tabla.querySelector(".social-fila-vacia-dinamica");
        const numColumnas = window.esHostMaster ? 11 : 10;

        if (total === 0) {
            const mensajeVacio = filas.length === 0 
                ? "No hay productos registrados en esta sede." 
                : "No se encontraron productos con los filtros seleccionados.";

            if (!filaVacia) {
                filaVacia = document.createElement("tr");
                filaVacia.className = "social-fila-vacia-dinamica";
                filaVacia.innerHTML = `
                    <td colspan="${numColumnas}" class="social-empty">
                        ${mensajeVacio}
                    </td>
                `;
                elementos.tabla.appendChild(filaVacia);
            } else {
                filaVacia.innerHTML = `
                    <td colspan="${numColumnas}" class="social-empty">
                        ${mensajeVacio}
                    </td>
                `;
            }
            filaVacia.hidden = false;
        } else {
            if (filaVacia) filaVacia.hidden = true;
        }

        if (elementos.informacion) {
            elementos.informacion.textContent = total === 0
                ? "No se encontraron productos."
                : `Mostrando ${inicio + 1} a ${fin} de ${total} productos`;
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
        const elementos = obtenerElementosInventario(contenedor);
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
        const elementos = obtenerElementosInventario(contenedor);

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
                const totalPaginas = Math.ceil(inventarioFiltrado.length / itemsPorPagina);
                if (paginaActual < totalPaginas) {
                    paginaActual++;
                    mostrarPagina(contenedor);
                }
            });
        }
    }

    function configurarFiltros(contenedor) {
        const elementos = obtenerElementosInventario(contenedor);

        if (elementos.buscador) {
            const nuevoBuscador = elementos.buscador.cloneNode(true);
            elementos.buscador.parentNode.replaceChild(nuevoBuscador, elementos.buscador);
            nuevoBuscador.addEventListener("input", () => {
                filtrarInventario(contenedor);
            });
        }

        elementos.radiosSede.forEach(radio => {
            const nuevoRadio = radio.cloneNode(true);
            radio.parentNode.replaceChild(nuevoRadio, radio);
            nuevoRadio.addEventListener("change", () => {
                if (nuevoRadio.checked) filtrarInventario(contenedor);
            });
        });

        if (elementos.filtroMovimiento) {
            const nuevoMov = elementos.filtroMovimiento.cloneNode(true);
            elementos.filtroMovimiento.parentNode.replaceChild(nuevoMov, elementos.filtroMovimiento);
            nuevoMov.addEventListener("change", () => filtrarInventario(contenedor));
        }

        if (elementos.filtroEstado) {
            const nuevoEst = elementos.filtroEstado.cloneNode(true);
            elementos.filtroEstado.parentNode.replaceChild(nuevoEst, elementos.filtroEstado);
            nuevoEst.addEventListener("change", () => filtrarInventario(contenedor));
        }

        if (elementos.filtroStock) {
            const nuevoStock = elementos.filtroStock.cloneNode(true);
            elementos.filtroStock.parentNode.replaceChild(nuevoStock, elementos.filtroStock);
            nuevoStock.addEventListener("input", (e) => {
                const val = e.target.value;
                if (elementos.stockValue) {
                    elementos.stockValue.textContent = val === "0" ? "Todo" : `≥ ${val}`;
                }
                filtrarInventario(contenedor);
            });
        }

        if (elementos.filtroCantidad) {
            const nuevaCant = elementos.filtroCantidad.cloneNode(true);
            elementos.filtroCantidad.parentNode.replaceChild(nuevaCant, elementos.filtroCantidad);
            nuevaCant.addEventListener("input", (e) => {
                const val = e.target.value;
                if (elementos.quantityValue) {
                    elementos.quantityValue.textContent = val === "0" ? "Todo" : `≥ ${val}`;
                }
                filtrarInventario(contenedor);
            });
        }
    }

    function abrirEdicionProducto(id) {
        if (typeof window.cargarVistaIntranet !== "function") return;
        const productoId = Number(id);
        if (!Number.isSafeInteger(productoId) || productoId < 1) return;

        window.cargarVistaIntranet("editar_producto", true, { id: productoId });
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
        const elementos = obtenerElementosInventario(contenedor);
        const modal = elementos.modalDetalles;
        const cuerpo = elementos.modalCuerpo;

        if (!modal || !cuerpo) return;

        let producto;
        try {
            producto = JSON.parse(boton.dataset.product || "{}");
        } catch (error) {
            console.error("No se pudieron leer los detalles del producto:", error);
            return;
        }

        cuerpo.replaceChildren();

        const rejilla = document.createElement("div");
        rejilla.className = "detail-grid";

        const campos = [
            ["Producto", "name"],
            ["Categoría", "category"],
            ["Sede", "house"],
            ["Stock actual", "stock"],
            ["Beneficiario", "beneficiary_name"],
            ["Fecha de Vencimiento", "expiration_date"],
            ["Estado (Semáforo)", "status"],
            ["Fecha de Creación", "created_at"],
            ["Última Actualización", "updated_at"]
        ];

        campos.forEach(([etiqueta, clave]) => {
            if (!(clave in producto)) return;
            let valor = producto[clave];
            if (clave === "house" && !valor) {
                valor = "Administración central";
            }
            agregarDetalle(rejilla, etiqueta, valor);
        });

        cuerpo.appendChild(rejilla);

        const obsGeneral = producto.observations;
        if (obsGeneral && String(obsGeneral).trim() !== "") {
            const observaciones = document.createElement("div");
            observaciones.className = "detail-observations";
            observaciones.style.marginTop = "16px";

            const tituloObservaciones = document.createElement("h3");
            tituloObservaciones.textContent = "Observaciones";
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

        modal.classList.add("show");
        modal.setAttribute("aria-hidden", "false");

        const botonCerrar = elementos.modalCerrar;
        if (botonCerrar) botonCerrar.focus();
    }

    function cerrarDetalles(contenedor) {
        const doc = contenedor || document;
        const modal = doc.querySelector("#inventory-modal");
        if (!modal) return;

        // 1. Quitamos la clase .show para activar el desvanecimiento CSS (fade out)
        modal.classList.remove("show");
        modal.setAttribute("aria-hidden", "true");

        // 2. Opcional: aseguramos el pointer-events de inmediato para que no estorbe
        modal.style.pointerEvents = "none";

        // 3. Dejamos que la transición CSS corra suavemente sus 200ms antes de resetear
        setTimeout(() => {
            modal.style.pointerEvents = "";
        }, 200);
    }

    function configurarModalDetalles(contenedor) {
        const doc = contenedor || document;
        const modal = doc.querySelector("#inventory-modal");

        if (!modal) return;

        // Asegurar que el fondo oscuro cierre el modal limpiamente
        if (modal.dataset.listenerFondo !== "true") {
            modal.dataset.listenerFondo = "true";
            modal.addEventListener("click", (evento) => {
                if (evento.target === modal) {
                    cerrarDetalles(contenedor);
                }
            });
        }

        // Seleccionar los botones de cierre explícitos por sus IDs exactos del PHP
        const btnCerrarCruz = doc.querySelector("#close-inventory-modal");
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
        const modal = obtenerElementosInventario(contenedor).modalEliminar;
        if (!modal) return;

        modal.classList.remove("show");
        modal.setAttribute("aria-hidden", "true");
        productoAEliminar = null;
    }

    function eliminarProducto(boton, contenedor) {
        const id = Number(boton.dataset.productId);
        const etiqueta = boton.dataset.productLabel || "este producto";

        if (!Number.isSafeInteger(id) || id < 1) {
            notificar("error", "Producto no válido", "No se pudo identificar el producto seleccionado.");
            return;
        }

        const modal = obtenerElementosInventario(contenedor).modalEliminar;
        if (!modal) {
            notificar("error", "Modal no encontrado", "No se encontró la ventana de confirmación.");
            return;
        }

        productoAEliminar = { id };

        const mensaje = modal.querySelector(".delete-modal p span");
        if (mensaje) {
            mensaje.textContent = etiqueta;
        }

        modal.classList.add("show");
        modal.setAttribute("aria-hidden", "false");

        const cancelar = modal.querySelector(".modal-cancel");
        if (cancelar) cancelar.focus();
    }

    async function confirmarEliminar(contenedor) {
        if (!productoAEliminar || eliminandoEnCurso) return;

        eliminandoEnCurso = true;
        const seleccionado = { ...productoAEliminar };
        const elementos = obtenerElementosInventario(contenedor);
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
            const formData = new URLSearchParams();
            formData.append("tipo", "inventario");
            formData.append("id", seleccionado.id);

            const respuesta = await fetch("../includes/eliminacion.php", {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded",
                    "Accept": "application/json"
                },
                body: formData
            });

            const resultado = await respuesta.json().catch(() => ({}));

            if (!respuesta.ok || resultado.success !== true) {
                throw new Error(resultado.message || "No se pudo eliminar el producto.");
            }

            cerrarModalEliminar(contenedor);

            notificar(
                "success",
                "Producto eliminado",
                resultado.message || "El producto fue eliminado correctamente."
            );

            if (typeof window.cargarVistaIntranet === "function") {
                window.cargarVistaIntranet("inventario");
            } else {
                window.location.reload();
            }
        } catch (error) {
            console.error("Error al eliminar producto:", error);
            notificar("error", "Error al eliminar", error.message || "No se pudo eliminar el producto.");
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
        const modal = obtenerElementosInventario(contenedor).modalEliminar;
        if (!modal) return;

        const nuevoModal = modal.cloneNode(true);
        modal.parentNode.replaceChild(nuevoModal, modal);

        const cancelar = nuevoModal.querySelector("#btn-cancel-delete");
        const confirmar = nuevoModal.querySelector("#btn-confirm-delete");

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
        const tabla = obtenerElementosInventario(contenedor).tabla;
        if (!tabla) return;

        const nuevaTabla = tabla.cloneNode(true);
        tabla.parentNode.replaceChild(nuevaTabla, tabla);

        nuevaTabla.addEventListener("click", (evento) => {
            const boton = evento.target.closest("[data-action]");
            if (!boton || !nuevaTabla.contains(boton)) return;

            const accion = boton.dataset.action;
            const id = boton.dataset.productId;

            if (accion === "ver") {
                abrirDetalles(boton, contenedor);
                return;
            }

            if (accion === "editar") {
                abrirEdicionProducto(id);
                return;
            }

            if (accion === "eliminar") {
                eliminarProducto(boton, contenedor);
            }
        });
    }

    function inicializarInventario(contenedor) {
        const elementos = obtenerElementosInventario(contenedor);
        if (!elementos.tabla) return;

        aplicarEstadosVencimientoTabla(contenedor);
        verificarAlertasVencimientoVisuales(contenedor);

        configurarFiltroDesplegableSedes(contenedor);
        configurarFiltros(contenedor);
        configurarPaginacion(contenedor);
        configurarModalDetalles(contenedor);
        configurarModalEliminar(contenedor);
        configurarAcciones(contenedor);

        const filas = obtenerFilasInventario(contenedor);
        inicializarRangosFiltros(contenedor, filas);
        filtrarInventario(contenedor);
    }

    window.inicializarInventario = inicializarInventario;

})();