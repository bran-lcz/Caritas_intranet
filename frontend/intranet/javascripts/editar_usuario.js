/* ============================================================
   CÁRITAS 2.0
   EDITAR_USUARIO.JS (Definitivo y Sincronizado con RUT)
============================================================ */

(function () {
    "use strict";

    const ROLES_POR_SEDE = {
        "Administración central": [
            "Presidente",
            "Secretaría Ejecutiva",
            "Encargado de Voluntariado",
            "Administración"
        ],
        "Casa Cáritas": [
            "Coordinadora de Casa",
            "Ayuda Fraterna"
        ],
        "Casa Esperanza": [
            "Coordinadora de Casa"
        ],
        "Hogar San José": [
            "Director Administrativo",
            "Director Técnico"
        ],
        "Parroquia": [
            "Encargado Parroquial",
            "Ayuda Fraterna"
        ]
    };

    function inicializarEditarUsuario(contenedor) {
        const doc = contenedor || document;
        const seccionPagina = doc.querySelector(".edit-user-page");
        const formulario = doc.querySelector("#editar-usuario-form");
        const contenedorCargando = doc.querySelector("#editar-usuario-cargando");
        const contenedorError = doc.querySelector("#editar-usuario-error");
        const mensajeFeedback = doc.querySelector("#editar-usuario-mensaje");

        if (!formulario || !seccionPagina) {
            return;
        }

        if (formulario.dataset.jsInicializado === "true") {
            return;
        }
        formulario.dataset.jsInicializado = "true";

        let userId = seccionPagina.dataset.userId;
        if (!userId) {
            const params = new URLSearchParams(window.location.search);
            userId = params.get("id");
        }

        if (!userId) {
            mostrarErrorGeneral("No se encontró el ID del usuario a editar.");
            return;
        }

        const inputHouse = doc.querySelector("#edit-house");
        const inputRole = doc.querySelector("#edit-role");
        const esParroquiaCheck = doc.querySelector("#edit-es_parroquia");
        const botonCancelar = doc.querySelector("#editar-usuario-cancelar");

        function actualizarRoles(rolSeleccionado = "") {
            if (!inputHouse || !inputRole) return;
            
            let sedeSeleccionada = "";
            if (esParroquiaCheck && esParroquiaCheck.checked) {
                sedeSeleccionada = "Parroquia";
            } else {
                sedeSeleccionada = inputHouse.value;
            }

            const rolesPermitidos = ROLES_POR_SEDE[sedeSeleccionada] || [];

            inputRole.innerHTML = "";

            const defaultOption = document.createElement("option");
            defaultOption.value = "";
            defaultOption.textContent = rolesPermitidos.length === 0 ? "Selecciona una sede primero" : "Selecciona un rol";
            inputRole.appendChild(defaultOption);

            rolesPermitidos.forEach((nombreRol) => {
                const option = document.createElement("option");
                option.value = nombreRol;
                option.textContent = nombreRol;
                if (nombreRol === rolSeleccionado) {
                    option.selected = true;
                }
                inputRole.appendChild(option);
            });

            inputRole.disabled = rolesPermitidos.length === 0;
        }

        if (inputHouse) {
            inputHouse.addEventListener("change", () => {
                actualizarRoles();
            });
        }

        if (esParroquiaCheck) {
            esParroquiaCheck.addEventListener("change", () => {
                if (esParroquiaCheck.checked) {
                    inputHouse.disabled = true;
                    inputHouse.value = "";
                } else {
                    inputHouse.disabled = false;
                }
                actualizarRoles();
            });
        }

        if (botonCancelar) {
            botonCancelar.addEventListener("click", (e) => {
                e.preventDefault();
                if (typeof window.cargarVistaIntranet === "function") {
                    window.cargarVistaIntranet("usuarios");
                } else {
                    window.location.href = "intranet.php?vista=usuarios";
                }
            });
        }

        async function cargarDatosUsuario() {
            try {
                const respuesta = await fetch(`../includes/obtener_dato.php?tipo=usuario&id=${userId}`, {
                    method: "GET",
                    headers: { "Accept": "application/json" }
                });

                if (!respuesta.ok) {
                    throw new Error("No se pudieron obtener los datos del usuario.");
                }

                const resultado = await respuesta.json();
                if (!resultado.success || !resultado.user) {
                    throw new Error(resultado.message || "Usuario no encontrado.");
                }

                const usuario = resultado.user;

                const val = (id, valor) => {
                    const el = doc.querySelector(id);
                    if (el) el.value = valor;
                };

                val("#edit-rut", usuario.rut || ""); // <--- Cargar RUT
                val("#edit-name", usuario.name || "");
                val("#edit-lastname", usuario.lastname || "");
                val("#edit-username", usuario.username || "");
                val("#edit-email", usuario.email || "");
                val("#edit-status", usuario.status || "Activo");
                
                if (inputHouse) {
                    if (usuario.house === "Parroquia") {
                        if (esParroquiaCheck) {
                            esParroquiaCheck.checked = true;
                            inputHouse.disabled = true;
                            inputHouse.value = "";
                        }
                    } else {
                        inputHouse.value = usuario.house !== null ? usuario.house : "";
                    }
                }

                actualizarRoles(usuario.role || "");

                actualizarRoles(usuario.role || "");

                if (contenedorCargando) contenedorCargando.hidden = true;
                formulario.hidden = false;

            } catch (error) {
                console.error("Error al cargar usuario:", error);
                mostrarErrorGeneral(error.message || "Error al conectar con el servidor.");
            }
        }

        function mostrarErrorGeneral(mensaje) {
            if (contenedorCargando) contenedorCargando.hidden = true;
            if (contenedorError) {
                contenedorError.textContent = mensaje;
                contenedorError.hidden = false;
            }
        }

        formulario.addEventListener("submit", async function (event) {
            event.preventDefault();

            const obtenerValor = (selector) => formulario.querySelector(selector)?.value.trim() || "";

            const rut = obtenerValor("#edit-rut"); // <--- Capturar RUT
            const name = obtenerValor("#edit-name");
            const lastname = obtenerValor("#edit-lastname");
            const username = obtenerValor("#edit-username");
            const email = obtenerValor("#edit-email");
            const password = formulario.querySelector("#edit-password")?.value || "";
            const esParroquia = esParroquiaCheck?.checked || false;
            const house = esParroquia ? "Parroquia" : obtenerValor("#edit-house");
            const role = obtenerValor("#edit-role");
            const status = obtenerValor("#edit-status");

            if (!rut || !name || !lastname || !username || !email || !role) {
                mostrarMensajeFeedback("error", "Por favor, completa todos los campos obligatorios, incluyendo el RUT.");
                return;
            }

            // Datos limpios incluyendo el RUT
            const datos = {
                rut: rut, // <--- Enviando RUT
                name: name,
                lastname: lastname,
                username: username,
                email: email,
                role: role,
                house: house !== "" ? house : null,
                status: status
            };

            if (password !== "") {
                if (password.length < 6) {
                    mostrarMensajeFeedback("error", "La nueva contraseña debe tener al menos 6 caracteres.");
                    return;
                }
                datos.password = password;
            } else {
                datos.password = null;
            }

            const botonGuardar = formulario.querySelector("#editar-usuario-guardar");
            const textoOriginal = botonGuardar?.textContent;

            if (botonGuardar) {
                botonGuardar.disabled = true;
                botonGuardar.textContent = "Guardando...";
            }
            seccionPagina.classList.add("processing");
            if (mensajeFeedback) mensajeFeedback.hidden = true;

            try {
                const respuesta = await fetch(`../includes/actualizar_dato.php?tipo=usuario&id=${userId}`, {
                    method: "PUT",
                    credentials: "same-origin",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json"
                    },
                    body: JSON.stringify(datos)
                });

                const texto = await respuesta.text();
                let resultado;

                try {
                    resultado = JSON.parse(texto);
                } catch {
                    throw new Error("El servidor devolvió una respuesta inesperada.");
                }

                if (!respuesta.ok || resultado.success !== true) {
                    throw new Error(resultado.message || "No se pudo actualizar el usuario.");
                }

                if (typeof mostrarNotificacion === "function") {
                    mostrarNotificacion(
                        "success",
                        "Usuario actualizado",
                        resultado.message || "Los cambios se guardaron correctamente."
                    );
                }

                setTimeout(() => {
                    if (typeof window.cargarVistaIntranet === "function") {
                        window.cargarVistaIntranet("usuarios");
                    } else {
                        window.location.href = "intranet.php?vista=usuarios";
                    }
                }, 800);

            } catch (error) {
                console.error("Error al actualizar usuario:", error);
                mostrarMensajeFeedback("error", error.message || "No se pudo conectar con el servidor.");
            } finally {
                if (botonGuardar) {
                    botonGuardar.disabled = false;
                    botonGuardar.textContent = textoOriginal || "Guardar cambios";
                }
                seccionPagina.classList.remove("processing");
            }
        });

        function mostrarMensajeFeedback(tipo, mensaje) {
            if (!mensajeFeedback) return;
            mensajeFeedback.className = `edit-user-message ${tipo}`;
            mensajeFeedback.textContent = mensaje;
            mensajeFeedback.hidden = false;
        }

        cargarDatosUsuario();
    }

    window.inicializarEditarUsuario = inicializarEditarUsuario;

})();