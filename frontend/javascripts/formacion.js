       (function () {
            "use strict";

            const botonMenu = document.getElementById("menu-toggle");
            const navegacion = document.getElementById("main-nav");

            if (!botonMenu || !navegacion) {
                return;
            }

            botonMenu.addEventListener("click", function () {
                const menuAbierto = navegacion.classList.toggle("is-open");

                botonMenu.setAttribute(
                    "aria-expanded",
                    String(menuAbierto)
                );

                botonMenu.setAttribute(
                    "aria-label",
                    menuAbierto
                        ? "Cerrar menú de navegación"
                        : "Abrir menú de navegación"
                );

                botonMenu.textContent = menuAbierto ? "×" : "☰";
            });

            navegacion.querySelectorAll("a").forEach(function (enlace) {
                enlace.addEventListener("click", function () {
                    navegacion.classList.remove("is-open");
                    botonMenu.setAttribute("aria-expanded", "false");
                    botonMenu.setAttribute(
                        "aria-label",
                        "Abrir menú de navegación"
                    );
                    botonMenu.textContent = "☰";
                });
            });
        })();