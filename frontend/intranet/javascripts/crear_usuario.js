/* ============================================================
   CÁRITAS 2.0 - CREAR_USUARIO.JS
============================================================ */
(function () {
    "use strict";

    function inicializarCrearUsuario(contenedor) {
        const doc = contenedor || document;
        const formulario = doc.querySelector("#crear-usuario-form");

        if (!formulario) {
            return;
        }

        if (formulario.dataset.jsInicializado === "true") {
            return;
        }

        formulario.dataset.jsInicializado = "true";

        /* ====================================================
           CONTROL DINÁMICO DE ROLES Y SEDES (PARROQUIA / CASAS)
        ==================================================== */
        const esParroquiaCheck = formulario.querySelector("#es_parroquia");
        const houseSelect = formulario.querySelector("#house");
        const roleSelect = formulario.querySelector("#role");

        let rolesPorSede = {};
        try {
            rolesPorSede = JSON.parse(formulario.dataset.rolesSede || "{}");
        } catch (e) {
            console.error("Error al parsear los roles por sede:", e);
        }

        function actualizarRoles() {
            let sedeSeleccionada = "";

            if (esParroquiaCheck && esParroquiaCheck.checked) {
                sedeSeleccionada = "Parroquia";
            } else if (houseSelect) {
                sedeSeleccionada = houseSelect.value;
            }

            const rolesDisponibles = rolesPorSede[sedeSeleccionada] || [];

            if (roleSelect) {
                roleSelect.innerHTML = "";

                if (rolesDisponibles.length === 0) {
                    const option = document.createElement("option");
                    option.value = "";
                    option.textContent = "Selecciona primero una sede";
                    roleSelect.appendChild(option);
                    roleSelect.disabled = true;
                    return;
                }

                const defaultOption = document.createElement("option");
                defaultOption.value = "";
                defaultOption.textContent = "Selecciona un rol";
                roleSelect.appendChild(defaultOption);

                rolesDisponibles.forEach(function(nombreRol) {
                    const option = document.createElement("option");
                    option.value = nombreRol;
                    option.textContent = nombreRol;
                    roleSelect.appendChild(option);
                });

                roleSelect.disabled = false;
            }
        }

        if (houseSelect) {
            houseSelect.addEventListener("change", actualizarRoles);
        }

        if (esParroquiaCheck) {
            esParroquiaCheck.addEventListener("change", function() {
                if (esParroquiaCheck.checked) {
                    houseSelect.disabled = true;
                    houseSelect.value = "";
                } else {
                    houseSelect.disabled = false;
                }
                actualizarRoles();
            });
        }

        actualizarRoles();

        /* ====================================================
           BOTÓN CANCELAR
        ==================================================== */
        const botonCancelar = doc.querySelector("#cancelar-crear-usuario");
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

        /* ====================================================
           EVENTO SUBMIT DEL FORMULARIO
        ==================================================== */
        formulario.addEventListener("submit", async function (event) {
            event.preventDefault();

            const obtenerValor = (selector) =>
                formulario.querySelector(selector)?.value.trim() || "";

            const rut = obtenerValor("#rut");
            const username = obtenerValor("#username");
            const name = obtenerValor("#name");
            const lastname = obtenerValor("#lastname");
            const email = obtenerValor("#email");
            const role = obtenerValor("#role");
            
            // --- DETECCIÓN INTELIGENTE DE SEDE (PARROQUIA VS SELECT) ---
            const esParroquia = esParroquiaCheck?.checked || false;
            const house = esParroquia ? "Parroquia" : obtenerValor("#house");
            // -----------------------------------------------------------

            const status = obtenerValor("#status");
            const password = formulario.querySelector("#password")?.value || "";
            const passwordConfirmar = formulario.querySelector("#password_confirmar")?.value || "";

            /* ================================================
               VALIDACIONES DE FRONTEND
            ================================================ */
            if (!rut || !username || !name || !lastname || !email || !role || !password) {
                if (typeof mostrarNotificacion === "function") {
                    mostrarNotificacion(
                        "error",
                        "Campos incompletos",
                        "Por favor, completa todos los campos obligatorios, incluyendo el RUT."
                    );
                }
                return;
            }

            // 🛡️ VALIDACIÓN DE LONGITUD MÍNIMA EXIGIDA POR PYDANTIC (Mínimo 3 caracteres)
            if (name.length < 3 || lastname.length < 3 || username.length < 3) {
                if (typeof mostrarNotificacion === "function") {
                    mostrarNotificacion(
                        "error",
                        "Campos muy cortos",
                        "El nombre, apellido y nombre de usuario deben tener al menos 3 caracteres."
                    );
                }
                return;
            }

            if (password !== passwordConfirmar) {
                if (typeof mostrarNotificacion === "function") {
                    mostrarNotificacion(
                        "error",
                        "Contraseñas",
                        "Las contraseñas no coinciden."
                    );
                }
                return;
            }

            if (password.length < 6) {
                if (typeof mostrarNotificacion === "function") {
                    mostrarNotificacion(
                        "error",
                        "Contraseña muy corta",
                        "La contraseña debe tener al menos 6 caracteres."
                    );
                }
                return;
            }

            // Payload que incluye el RUT y la sede correcta para FastAPI / creacion.php
            const datos = {
                tipo: "usuario",
                rut: rut,
                username: username,
                name: name,
                lastname: lastname,
                email: email,
                role: role,
                house: house !== "" ? house : null,
                status: status || "Activo",
                password: password
            };

            const botonEnviar = formulario.querySelector('[type="submit"]');
            const textoOriginal = botonEnviar?.textContent;

            if (botonEnviar) {
                botonEnviar.disabled = true;
                botonEnviar.textContent = "Creando usuario...";
            }

            formulario.classList.add("processing");

            try {
                const respuesta = await fetch("../includes/creacion.php", {
                    method: "POST",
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
                    console.error("Servidor no devolvió JSON válido:", texto);
                    throw new Error("El servidor devolvió una respuesta inesperada.");
                }

                if (!respuesta.ok || resultado.success !== true) {
                    throw new Error(
                        resultado.message || "No se pudo crear el usuario."
                    );
                }

                if (typeof mostrarNotificacion === "function") {
                    mostrarNotificacion(
                        "success",
                        "Usuario creado",
                        resultado.message || "El usuario fue creado correctamente."
                    );
                }

                formulario.reset();

                setTimeout(() => {
                    if (typeof window.cargarVistaIntranet === "function") {
                        window.cargarVistaIntranet("usuarios");
                    } else {
                        window.location.href = "intranet.php?vista=usuarios";
                    }
                }, 800);

            } catch (error) {
                console.error("Error al crear usuario:", error);

                if (typeof mostrarNotificacion === "function") {
                    mostrarNotificacion(
                        "error",
                        "Error al crear",
                        error.message || "No se pudo conectar con el servidor."
                    );
                }

            } finally {
                if (botonEnviar) {
                    botonEnviar.disabled = false;
                    botonEnviar.textContent = textoOriginal || "Crear usuario";
                }

                formulario.classList.remove("processing");
            }
        });
    }

    window.inicializarCrearUsuario = inicializarCrearUsuario;

})();