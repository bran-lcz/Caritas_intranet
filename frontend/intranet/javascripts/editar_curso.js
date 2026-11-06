/* ============================================================
   CÁRITAS 2.0 — EDITAR CURSO
============================================================ */

(function () {
    "use strict";

    const API_OBTENER = "../includes/obtener_dato.php";
    const API_ACTUALIZAR = "../includes/actualizar_dato.php";
    const API_UPLOAD = "../includes/down_load_img_doc.php";

    const MODALIDADES = [
        "Online",
        "Presencial",
        "Híbrido"
    ];

    function mostrarNotificacionLocal(tipo, titulo, mensaje) {
        if (typeof window.mostrarNotificacion === "function") {
            window.mostrarNotificacion(tipo, titulo, mensaje);
        } else {
            console[tipo === "error" ? "error" : "log"](titulo + ": " + mensaje);
        }
    }

    function obtenerIdCurso(opciones) {
        const idOpciones = Number(opciones && opciones.id);
        if (Number.isSafeInteger(idOpciones) && idOpciones > 0) {
            return idOpciones;
        }

        const parametros = new URLSearchParams(window.location.search);
        const idUrl = Number(parametros.get("id"));
        if (Number.isSafeInteger(idUrl) && idUrl > 0) {
            return idUrl;
        }

        const form = document.querySelector("#editar-curso-form");
        const idData = Number(form?.dataset?.cursoId);
        if (Number.isSafeInteger(idData) && idData > 0) {
            return idData;
        }

        if (window.currentIntranetParams && Number(window.currentIntranetParams.id) > 0) {
            return Number(window.currentIntranetParams.id);
        }

        return null;
    }

    async function solicitarJSON(url, opciones) {
        const respuesta = await fetch(url, {
            credentials: "same-origin",
            headers: {
                "Accept": "application/json",
                ...(opciones && opciones.headers ? opciones.headers : {})
            },
            ...opciones
        });

        const texto = await respuesta.text();
        let resultado = {};

        if (texto) {
            try {
                resultado = JSON.parse(texto);
            } catch {
                console.warn("Respuesta no JSON del servidor:", texto);
            }
        }

        if (!respuesta.ok) {
            throw new Error(
                resultado.message ||
                resultado.detail ||
                `La solicitud falló (${respuesta.status}).`
            );
        }

        if (resultado && resultado.success === false) {
            throw new Error(
                resultado.message ||
                "La operación no pudo completarse."
            );
        }

        return resultado;
    }

    function seleccionarValor(select, valor, opcionesPermitidas) {
        if (!select) return;

        const valorNormalizado = String(valor ?? "").trim();
        const existe = Array.from(select.options).some(function (opcion) {
            return opcion.value === valorNormalizado;
        });

        if (existe || valorNormalizado !== "") {
            select.value = valorNormalizado;
        } else {
            select.value = "";
        }
    }

    function rellenarFormulario(formulario, curso) {
        const datosCurso = curso.course || curso.curso || curso;

        const titulo = datosCurso.title ?? datosCurso.titulo ?? "";
        const categoria = datosCurso.category ?? datosCurso.categoria ?? "";
        const modalidad = datosCurso.modality ?? datosCurso.modalidad ?? "";
        const duracion = datosCurso.duration ?? datosCurso.duracion ?? "";
        const descripcion = datosCurso.description ?? datosCurso.descripcion ?? "";
        const imagenUrl = datosCurso.image_url ?? datosCurso.imagen_url ?? "";

        const campoTitle = formulario.elements.namedItem("title");
        const campoCategory = formulario.elements.namedItem("category");
        const campoDuration = formulario.elements.namedItem("duration");
        const campoDescription = formulario.elements.namedItem("description");

        if (campoTitle) campoTitle.value = titulo;
        if (campoCategory) campoCategory.value = categoria;
        if (campoDuration) campoDuration.value = duracion;
        if (campoDescription) campoDescription.value = descripcion; // Carga completa del texto largo

        const selectModality = formulario.querySelector("#modality");
        if (selectModality) {
            selectModality.value = modalidad;
        }

        const imgPreview = formulario.querySelector("#image-preview");
        const placeholder = formulario.querySelector("#preview-placeholder");

        if (imagenUrl && imagenUrl !== "null" && imagenUrl !== "NULL" && imgPreview && placeholder) {
            const urlFinalImagen = imagenUrl.startsWith("http") 
                ? imagenUrl 
                : `${window.apiBaseUrl}/uploads/${imagenUrl}`;

            imgPreview.src = urlFinalImagen;
            imgPreview.style.display = "block";
            placeholder.style.display = "none";
        }
    }

    function mostrarErrorCarga(contenedor, mensaje) {
        const carga = contenedor.querySelector("#curso-edit-loading");
        const formulario = contenedor.querySelector("#editar-curso-form");
        const error = contenedor.querySelector("#curso-edit-error");
        const texto = contenedor.querySelector("#curso-edit-error-text");

        if (carga) {
            carga.hidden = true;
            carga.style.display = "none";
        }
        if (formulario) {
            formulario.hidden = true;
            formulario.style.display = "none";
        }
        if (error) {
            error.hidden = false;
            error.style.display = "block";
        }
        if (texto) {
            texto.textContent = mensaje;
        }
    }

    function ocultarErrorCarga(contenedor) {
        const error = contenedor.querySelector("#curso-edit-error");
        if (error) {
            error.hidden = true;
            error.style.display = "none";
        }
    }

    function configurarPrevisualizacionImagen(contenedor) {
        const inputArchivo = contenedor.querySelector("#course_image");
        const imgPreview = contenedor.querySelector("#image-preview");
        const placeholder = contenedor.querySelector("#preview-placeholder");

        if (!inputArchivo || !imgPreview) return;

        inputArchivo.addEventListener("change", function (event) {
            const archivo = event.target.files[0];
            if (archivo) {
                const lector = new FileReader();
                lector.onload = function (e) {
                    imgPreview.src = e.target.result;
                    imgPreview.style.display = "block";
                    if (placeholder) placeholder.style.display = "none";
                };
                lector.readAsDataURL(archivo);
            } else {
                imgPreview.src = "";
                imgPreview.style.display = "none";
                if (placeholder) placeholder.style.display = "block";
            }
        });
    }

    async function subirImagenSiExiste(formulario) {
        const inputArchivo = formulario.querySelector("#course_image");
        if (!inputArchivo || !inputArchivo.files || inputArchivo.files.length === 0) {
            return null;
        }

        const formData = new FormData();
        formData.append("file", inputArchivo.files[0]);
        formData.append("tipo_archivo", "imagen");
        formData.append("action", "upload");

        const respuesta = await fetch(API_UPLOAD, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Accept": "application/json"
            },
            body: formData
        });

        const texto = await respuesta.text();
        let resultado = {};
        try {
            resultado = JSON.parse(texto);
        } catch {
            throw new Error("Respuesta inválida al subir la imagen.");
        }

        if (!respuesta.ok || !resultado.success) {
            throw new Error(resultado.message || "No se pudo subir la imagen.");
        }

        return resultado.storage_key || resultado.filename;
    }

    async function obtenerDatosFormulario(formulario) {
        const datos = {};

        datos.title = formulario.elements.namedItem("title").value.trim();
        datos.category = formulario.elements.namedItem("category").value.trim();
        datos.modality = formulario.elements.namedItem("modality").value;
        datos.duration = Number(formulario.elements.namedItem("duration").value || 1);
        datos.description = formulario.elements.namedItem("description").value.trim(); // Captura completa
        datos.is_active = 1;

        const nuevaImagenKey = await subirImagenSiExiste(formulario);
        if (nuevaImagenKey) {
            datos.image_url = nuevaImagenKey;
        } else {
            datos.image_url = null;
        }

        return datos;
    }

    function configurarEventos(contenedor, formulario, id) {
        const botonCancelar = contenedor.querySelector("#cancelar-editar-curso");
        const botonGuardar = contenedor.querySelector("#editar-curso-submit");
        const botonReintentar = contenedor.querySelector("#btn-retry-curso");
        const pagina = contenedor.querySelector(".courses-create-page");

        if (botonCancelar) {
            botonCancelar.addEventListener("click", function (evento) {
                evento.preventDefault();
                if (typeof window.cargarVistaIntranet === "function") {
                    window.cargarVistaIntranet("formacion");
                } else {
                    window.location.href = "intranet.php?vista=formacion";
                }
            });
        }

        if (botonReintentar) {
            botonReintentar.addEventListener("click", function () {
                cargarCurso(contenedor, formulario, id);
            });
        }

        configurarPrevisualizacionImagen(contenedor);

        formulario.addEventListener("submit", async function (evento) {
            evento.preventDefault();

            if (!formulario.reportValidity()) return;

            const textoOriginal = botonGuardar ? botonGuardar.textContent : "Guardar cambios";
            if (botonGuardar) {
                botonGuardar.disabled = true;
                botonGuardar.textContent = "Guardando cambios...";
            }

            if (pagina) pagina.classList.add("processing");

            try {
                const datosCurso = await obtenerDatosFormulario(formulario);

                const resultado = await solicitarJSON(
                    API_ACTUALIZAR + "?tipo=curso&id=" + encodeURIComponent(id),
                    {
                        method: "PUT",
                        headers: { "Content-Type": "application/json" },
                        body: JSON.stringify(datosCurso)
                    }
                );

                if (typeof window.mostrarNotificacion === "function") {
                    window.mostrarNotificacion(
                        "success",
                        "Curso actualizado",
                        resultado.message || "Los datos del curso se actualizaron correctamente."
                    );
                }

                setTimeout(function () {
                    if (typeof window.cargarVistaIntranet === "function") {
                        window.cargarVistaIntranet("formacion");
                    } else {
                        window.location.href = "intranet.php?vista=formacion";
                    }
                }, 800);

            } catch (error) {
                console.error("Error al actualizar curso:", error);
                mostrarNotificacionLocal(
                    "error",
                    "Error al actualizar",
                    error.message || "No se pudieron guardar los cambios."
                );
            } finally {
                if (botonGuardar) {
                    botonGuardar.disabled = false;
                    botonGuardar.textContent = textoOriginal;
                }
                if (pagina) pagina.classList.remove("processing");
            }
        });
    }

    async function cargarCurso(contenedor, formulario, id) {
        const carga = contenedor.querySelector("#curso-edit-loading");
        if (carga) {
            carga.hidden = false;
            carga.style.display = "block";
        }

        ocultarErrorCarga(contenedor);
        if (formulario) {
            formulario.hidden = true;
            formulario.style.display = "none";
        }

        try {
            const url = API_OBTENER + "?tipo=curso&id=" + encodeURIComponent(id);
            const resultado = await solicitarJSON(url, { method: "GET" });

            const curso = resultado.curso || resultado.data || resultado;

            if (!curso || typeof curso !== "object" || Array.isArray(curso)) {
                throw new Error("El servidor no devolvió los datos esperados del curso.");
            }

            rellenarFormulario(formulario, curso);

            if (carga) {
                carga.hidden = true;
                carga.style.display = "none";
            }
            if (formulario) {
                formulario.hidden = false;
                formulario.style.display = "block";
            }

        } catch (error) {
            console.error("Error al cargar curso:", error);
            mostrarErrorCarga(
                contenedor,
                error.message || "No se pudo cargar la información del curso."
            );
        }
    }

    window.inicializarEditarCurso = function (contenedor, opciones = {}) {
        const doc = contenedor || document;
        const formulario = doc.querySelector("#editar-curso-form");

        if (!formulario) return;

        const id = obtenerIdCurso(opciones);

        if (!id) {
            mostrarErrorCarga(
                doc,
                "No se recibió un ID válido del curso. Vuelve a Formación y selecciona Editar."
            );
            return;
        }

        formulario.dataset.cursoId = String(id);

        configurarEventos(doc, formulario, id);
        cargarCurso(doc, formulario, id);
    };

})();