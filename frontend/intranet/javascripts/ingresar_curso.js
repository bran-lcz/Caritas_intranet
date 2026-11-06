/* =========================================================
   CÁRITAS 2.0 — INGRESAR CURSO
========================================================= */

(function () {
    "use strict";

    const API_PROXY = "../includes/creacion.php";

    function mostrarNotificacionLocal(tipo, titulo, mensaje) {
        if (typeof window.mostrarNotificacion === "function") {
            window.mostrarNotificacion(tipo, titulo, mensaje);
        } else {
            console[tipo === "error" ? "error" : "log"](titulo + ": " + mensaje);
        }
    }

    function inicializarIngresarCurso(contenedor) {
        const doc = contenedor || document;
        const formulario = doc.querySelector("#crear-curso-form");

        if (!formulario || formulario.dataset.jsInicializado === "true") {
            return;
        }

        formulario.dataset.jsInicializado = "true";

        const botonEnviar = formulario.querySelector("#crear-curso-submit");
        const pagina = formulario.closest(".create-equipment-page, .create-user-page, .courses-create-page");

        if (!botonEnviar) return;

        formulario.addEventListener("submit", async function (evento) {
            evento.preventDefault();

            if (!formulario.reportValidity()) {
                return;
            }

            const textoOriginal = botonEnviar.textContent;
            botonEnviar.disabled = true;
            botonEnviar.textContent = "Registrando curso...";

            if (pagina) {
                pagina.classList.add("processing");
            }

            try {
                let imageUrl = null;
                const inputFile = formulario.querySelector("#course_image");

                // 1. Subir imagen a través del proxy PHP centralizado
                if (inputFile && inputFile.files && inputFile.files.length > 0) {
                    const formDataImg = new FormData();
                    formDataImg.append("file", inputFile.files[0]);
                    formDataImg.append("tipo_archivo", "imagen");

                    const respImg = await fetch("../includes/down_load_img_doc.php?action=upload", {
                        method: "POST",
                        credentials: "same-origin",
                        body: formDataImg
                    });

                    const textoImg = await respImg.text();
                    let dataImg;
                    try {
                        dataImg = JSON.parse(textoImg);
                    } catch {
                        throw new Error("Respuesta inválida al subir la imagen.");
                    }

                    if (!respImg.ok || dataImg.success !== true) {
                        throw new Error(dataImg.detail || dataImg.message || "No se pudo subir la imagen del curso.");
                    }

                    imageUrl = dataImg.storage_key;
                }

                // 2. Construir el paquete de datos para includes/creacion.php
                const datosCurso = {
                    title: formulario.querySelector("#title").value.trim(),
                    category: formulario.querySelector("#category").value.trim(),
                    modality: formulario.querySelector("#modality").value,
                    duration: parseInt(formulario.querySelector("#duration").value, 10) || 1,
                    description: formulario.querySelector("#description").value.trim(), // Captura completa sin recortes
                    image_url: imageUrl,
                    is_active: parseInt(formulario.querySelector("#is_active").value, 10) === 1 ? 1 : 0
                };

                const payload = {
                    tipo: "curso",
                    ...datosCurso
                };

                const respuesta = await fetch(API_PROXY, {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json"
                    },
                    body: JSON.stringify(payload)
                });

                const texto = await respuesta.text();
                let resultado;

                try {
                    resultado = JSON.parse(texto);
                } catch {
                    console.error("Respuesta inesperada:", texto);
                    throw new Error("El servidor devolvió una respuesta inesperada.");
                }

                if (!respuesta.ok || resultado.success !== true) {
                    throw new Error(resultado.message || "No se pudo registrar el curso.");
                }

                mostrarNotificacionLocal(
                    "success",
                    "Curso registrado",
                    resultado.message || "El curso fue registrado correctamente."
                );

                formulario.reset();

                setTimeout(function () {
                    if (typeof window.cargarVistaIntranet === "function") {
                        window.cargarVistaIntranet("formacion");
                    } else {
                        window.location.href = "?vista=formacion";
                    }
                }, 800);

            } catch (error) {
                console.error("Error al registrar el curso:", error);
                mostrarNotificacionLocal(
                    "error",
                    "Error al registrar",
                    error.message || "No se pudo conectar con el servidor."
                );
            } finally {
                botonEnviar.disabled = false;
                botonEnviar.textContent = textoOriginal;

                if (pagina) {
                    pagina.classList.remove("processing");
                }
            }
        });
    }

    window.inicializarIngresarCurso = inicializarIngresarCurso;

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", function () {
            inicializarIngresarCurso(document);
        });
    } else {
        inicializarIngresarCurso(document);
    }
})();