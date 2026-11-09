/* =========================================================
   CÁRITAS 2.0 - USUARIOS.JS
========================================================= */
(function () {
    "use strict";
    let usuarioAEliminar = null;
    let paginaActual = 1;
    let usuariosFiltrados = [];
    let sedeActual = "Todo";
    const usuariosPorPagina = 5;

    function obtenerElementosUsuarios(contenedor) {
        const doc = contenedor || document;
        return {
            buscador: doc.querySelector("#user-search"),
            tablaUsuarios: doc.querySelector("#users-table"),
            pagination: doc.querySelector("#pagination"),
            paginationNumbers: doc.querySelector("#pagination-numbers"),
            paginationPrev: doc.querySelector("#pagination-prev"),
            paginationNext: doc.querySelector("#pagination-next"),
            paginationInfo: doc.querySelector("#pagination-info"),
            deleteModal: document.querySelector("#delete-modal")
        };
    }

    function obtenerFilasUsuarios(contenedor) {
        const tablaUsuarios = (contenedor || document).querySelector("#users-table");
        if (!tablaUsuarios) return [];
        return Array.from(tablaUsuarios.querySelectorAll("tr[data-user-id]"));
    }

    function obtenerSedeFila(fila) {
        const house = (fila.dataset.house || "").trim();
        return house === "" ? "Administración central" : house;
    }

    function coincideSede(fila) {
        if (window.esHostMaster !== true && window.esAdministracionCentral !== true) return true;
        if (sedeActual === "Todo") return true;
        return obtenerSedeFila(fila) === sedeActual;
    }

    function cambiarSede(nuevaSede, contenedor) {
        if (window.esHostMaster !== true && window.esAdministracionCentral !== true) return;
        sedeActual = nuevaSede;
        window.sedeActual = nuevaSede;
        paginaActual = 1;
        filtrarUsuarios(contenedor);
    }

    function configurarSelectorSede(contenedor) {
        const radios = (contenedor || document).querySelectorAll('input[name="sede"]');
        radios.forEach((radio) => {
            if (radio.dataset.listenerSede === "true") return;
            radio.dataset.listenerSede = "true";
            radio.addEventListener("change", function () {
                if (!this.checked) return;
                cambiarSede(this.value, contenedor);
            });
        });
    }

    function actualizarRadioSede(contenedor) {
        if (window.esHostMaster !== true && window.esAdministracionCentral !== true) return;
        const radios = (contenedor || document).querySelectorAll('input[name="sede"]');
        radios.forEach(radio => {
            radio.checked = radio.value === sedeActual;
        });
    }

    function filtrarUsuarios(contenedor) {
        const elementos = obtenerElementosUsuarios(contenedor);
        if (!elementos.tablaUsuarios) return;
        const filas = obtenerFilasUsuarios(contenedor);
        const textoBusqueda = elementos.buscador ? elementos.buscador.value.trim().toLowerCase() : "";
        usuariosFiltrados = filas.filter((fila) => {
            if (!coincideSede(fila)) return false;
            if (!textoBusqueda) return true;
            return fila.textContent.toLowerCase().includes(textoBusqueda);
        });
        paginaActual = 1;
        mostrarPagina(contenedor);
    }

    function mostrarPagina(contenedor) {
        const elementos = obtenerElementosUsuarios(contenedor);
        const filas = obtenerFilasUsuarios(contenedor);
        if (!elementos.pagination || !elementos.paginationInfo) return;
        const totalUsuarios = usuariosFiltrados.length;
        const totalPaginas = Math.ceil(totalUsuarios / usuariosPorPagina);
        if (paginaActual > totalPaginas && totalPaginas > 0) paginaActual = totalPaginas;
        if (paginaActual < 1) paginaActual = 1;
        filas.forEach(fila => { fila.style.display = "none"; });
        const inicio = (paginaActual - 1) * usuariosPorPagina;
        const fin = inicio + usuariosPorPagina;
        const filasPagina = usuariosFiltrados.slice(inicio, fin);
        filasPagina.forEach((fila, index) => {
            fila.style.display = "";
            const numero = inicio + index + 1;
            const numeroCelda = fila.querySelector(".user-number");
            if (numeroCelda) numeroCelda.textContent = numero;
        });
        if (totalUsuarios === 0) {
            elementos.paginationInfo.textContent = "No se encontraron usuarios.";
        } else {
            const mostrandoDesde = inicio + 1;
            const mostrandoHasta = Math.min(fin, totalUsuarios);
            elementos.paginationInfo.textContent = `Mostrando ${mostrandoDesde} a ${mostrandoHasta} de ${totalUsuarios} usuarios`;
        }
        crearBotonesPaginacion(totalPaginas, contenedor);
        if (elementos.paginationPrev) elementos.paginationPrev.disabled = paginaActual <= 1 || totalPaginas === 0;
        if (elementos.paginationNext) elementos.paginationNext.disabled = paginaActual >= totalPaginas || totalPaginas === 0;
        elementos.pagination.style.display = totalPaginas <= 1 ? "none" : "flex";
    }

    function crearBotonesPaginacion(totalPaginas, contenedor) {
        const elementos = obtenerElementosUsuarios(contenedor);
        if (!elementos.paginationNumbers) return;
        elementos.paginationNumbers.innerHTML = "";
        if (totalPaginas <= 0) return;
        function crearBoton(pagina) {
            const boton = document.createElement("button");
            boton.type = "button";
            boton.className = `pagination-button pagination-number ${pagina === paginaActual ? "active" : ""}`;
            boton.textContent = pagina;
            boton.addEventListener("click", () => {
                paginaActual = pagina;
                mostrarPagina(contenedor);
            });
            elementos.paginationNumbers.appendChild(boton);
        }
        function crearPuntos() {
            const puntos = document.createElement("span");
            puntos.className = "pagination-dots";
            puntos.textContent = "...";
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
        const elementos = obtenerElementosUsuarios(contenedor);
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
                const totalPaginas = Math.ceil(usuariosFiltrados.length / usuariosPorPagina);
                if (paginaActual < totalPaginas) {
                    paginaActual++;
                    mostrarPagina(contenedor);
                }
            });
        }
    }

    function configurarBuscador(contenedor) {
        const elementos = obtenerElementosUsuarios(contenedor);
        if (!elementos.buscador || elementos.buscador.dataset.listener === "true") return;
        elementos.buscador.dataset.listener = "true";
        elementos.buscador.addEventListener("input", () => {
            filtrarUsuarios(contenedor);
        });
    }

    function editarUsuario(id) {
        const idUsuario = Number(id);
        if (!Number.isSafeInteger(idUsuario) || idUsuario < 1) {
            console.error("ID de usuario no válido:", id);
            return;
        }
        window.cargarVistaIntranet("editar_usuario", true, { id: idUsuario });
    }
    window.editarUsuario = editarUsuario;

    function eliminarUsuario(id) {
        usuarioAEliminar = id;
        const modal = document.getElementById("delete-modal");
        if (modal) {
            modal.classList.add("show");
            modal.style.display = "flex"; // Asegura que se muestre si usa flex en CSS
        }
    }

    function cerrarModalEliminar() {
        const modal = document.getElementById("delete-modal");
        if (modal) {
            modal.classList.remove("show");
            modal.style.display = "none";
        }
        usuarioAEliminar = null;
    }

    async function confirmarEliminar() {
        if (!usuarioAEliminar) return;
        const idUsuario = usuarioAEliminar;
        const modal = document.getElementById("delete-modal");
        if (!modal) return;

        // Selectores flexibles para encontrar los botones del modal
        const botonCancelar = modal.querySelector(".modal-cancel") || modal.querySelector("button[data-action='cancel']") || modal.querySelector("button:not(.modal-delete)");
        const botonEliminar = modal.querySelector(".modal-delete") || modal.querySelector("button[data-action='delete']") || modal.querySelector(".btn-danger");

        modal.classList.add("processing");
        if (botonCancelar) botonCancelar.disabled = true;
        if (botonEliminar) {
            botonEliminar.disabled = true;
            botonEliminar.dataset.textoOriginal = botonEliminar.textContent;
            botonEliminar.textContent = "Eliminando...";
        }

        try {
            const datos = new FormData();
            datos.append("tipo", "usuario");
            datos.append("id", String(idUsuario));
            
            const respuesta = await fetch("../includes/eliminacion.php", {
                method: "POST",
                body: datos,
                credentials: "same-origin",
                headers: { "Accept": "application/json" }
            });
            
            const data = await respuesta.json();
            if (!respuesta.ok || data.success !== true) {
                throw new Error(data.message || "No se pudo eliminar el usuario.");
            }

            cerrarModalEliminar();

            if (typeof mostrarNotificacion === "function") {
                mostrarNotificacion("success", "Usuario eliminado", data.message || "El usuario fue eliminado correctamente.");
            }

            if (typeof window.cargarVistaIntranet === "function") {
                window.cargarVistaIntranet("usuarios");
            } else {
                const contenedorActual = document.getElementById("contenido-vista");
                filtrarUsuarios(contenedorActual);
            }
        } catch (error) {
            console.error("Error al eliminar usuario:", error);
            if (typeof mostrarNotificacion === "function") {
                mostrarNotificacion("error", "Error al eliminar", error.message || "No se pudo eliminar el usuario.");
            }
        } finally {
            modal.classList.remove("processing");
            if (botonCancelar) botonCancelar.disabled = false;
            if (botonEliminar) {
                botonEliminar.disabled = false;
                botonEliminar.textContent = botonEliminar.dataset.textoOriginal || "Eliminar";
            }
            usuarioAEliminar = null;
        }
    }

    function configurarModalEliminacion(contenedor) {
        const modal = document.getElementById("delete-modal");
        if (!modal || modal.dataset.listenerConfigured === "true") return;
        modal.dataset.listenerConfigured = "true";

        // Botón de cancelar genérico dentro del modal
        const botonCancelar = modal.querySelector(".modal-cancel") || modal.querySelector("button[data-action='cancel']");
        if (botonCancelar) {
            botonCancelar.addEventListener("click", (e) => {
                e.preventDefault();
                cerrarModalEliminar();
            });
        }

        // Botón de confirmar eliminación dentro del modal
        const botonConfirmar = modal.querySelector(".modal-delete") || modal.querySelector("button[data-action='delete']");
        if (botonConfirmar) {
            // Reemplazamos el nodo para limpiar listeners duplicados anteriores
            const nuevoBoton = botonConfirmar.cloneNode(true);
            botonConfirmar.parentNode.replaceChild(nuevoBoton, botonConfirmar);
            nuevoBoton.addEventListener("click", (e) => {
                e.preventDefault();
                confirmarEliminar();
            });
        }
    }

    function inicializarUsuarios(contenedor) {
        const elementos = obtenerElementosUsuarios(contenedor);
        if (!elementos.tablaUsuarios) return;
        sedeActual = window.sedeActual || "Todo";
        paginaActual = 1;
        configurarSelectorSede(contenedor);
        actualizarRadioSede(contenedor);
        configurarPaginacion(contenedor);
        configurarBuscador(contenedor);
        configurarModalEliminacion(contenedor);
        filtrarUsuarios(contenedor);
    }

    window.inicializarUsuarios = inicializarUsuarios;
    window.eliminarUsuario = eliminarUsuario;
    window.confirmarEliminar = confirmarEliminar;
    window.editarUsuario = editarUsuario;
})();
