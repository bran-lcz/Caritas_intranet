/* ============================================================
   CÁRITAS 2.0 — INGRESAR EQUIPO
============================================================ */

(function () {
    "use strict";

    const API_PROXY = "../includes/creacion.php";

    const SEDES = [
        "Administración central",
        "Casa Cáritas",
        "Casa Esperanza",
        "Hogar San José"
    ];

    const ESTADOS = [
        "Activo",
        "Inactivo",
        "En reparación",
        "De baja"
    ];

    const CATEGORIAS = {
        computadoras: {
            label: "Computadoras",
            sections: [
                {
                    title: "Identificación técnica",
                    description: "Datos para identificar el equipo.",
                    fields: [
                        { name: "technical_id", label: "ID técnico", placeholder: "Ej. COMP-001", required: true },
                        { name: "category", label: "Tipo de computadora", type: "select", options: ["Desktop", "Notebook", "All-in-One", "Mini PC", "Servidor", "Otro"], required: true },
                        { name: "brand_model", label: "Marca y modelo", placeholder: "Ej. Dell OptiPlex", required: true },
                        { name: "serial_number", label: "Número de serie (S/N)", required: true }
                    ]
                },
                {
                    title: "Características técnicas",
                    description: "Especificaciones principales del equipo.",
                    fields: [
                        { name: "processor", label: "Procesador", placeholder: "Ej. Intel Core i5", required: true },
                        { name: "ram", label: "Memoria RAM", placeholder: "Ej. 16 GB", required: true },
                        { name: "storage", label: "Almacenamiento", placeholder: "Ej. SSD 512 GB", required: true },
                        { name: "operating_system", label: "Sistema operativo", placeholder: "Ej. Windows 11", required: true }
                    ]
                }
            ]
        },

        impresoras: {
            label: "Impresoras",
            sections: [
                {
                    title: "Identificación técnica",
                    description: "Identificación y tipo de impresora.",
                    fields: [
                        { name: "technical_id", label: "ID técnico", placeholder: "Ej. IMP-001", required: true },
                        { name: "category", label: "Tipo de impresora", type: "select", options: ["Impresora", "Multifuncional", "Plotter", "Térmica", "Láser", "Otro"], required: true },
                        { name: "brand_model", label: "Marca y modelo", required: true },
                        { name: "serial_number", label: "Número de serie (S/N)", required: true }
                    ]
                },
                {
                    title: "Características de impresión",
                    description: "Tecnología, conectividad y consumibles.",
                    fields: [
                        { name: "printing_technology", label: "Tecnología de impresión", placeholder: "Ej. Láser o inyección de tinta", required: true },
                        { name: "supported_formats", label: "Formatos compatibles", placeholder: "Ej. A4, carta, oficio", required: true },
                        { name: "connectivity", label: "Conectividad", placeholder: "Ej. USB, Wi-Fi, Ethernet", required: true },
                        { name: "consumables", label: "Consumibles", placeholder: "Ej. Tóner o cartuchos", required: true }
                    ]
                }
            ]
        },

        pantallas: {
            label: "Pantallas y monitores",
            sections: [
                {
                    title: "Identificación técnica",
                    description: "Identificación del monitor o pantalla.",
                    fields: [
                        { name: "technical_id", label: "ID técnico", placeholder: "Ej. PAN-001", required: true },
                        { name: "category", label: "Tipo de pantalla", type: "select", options: ["Monitor", "Televisor", "Otro"], required: true },
                        { name: "brand_model", label: "Marca y modelo", required: true },
                        { name: "serial_number", label: "Número de serie (S/N)", required: true }
                    ]
                },
                {
                    title: "Características de pantalla",
                    description: "Resolución, conexiones e instalación.",
                    fields: [
                        { name: "inches_resolution", label: "Pulgadas y resolución", placeholder: "Ej. 24 pulgadas, Full HD", required: true },
                        { name: "connectivity", label: "Conectividad", placeholder: "Ej. HDMI, DisplayPort, VGA", required: true },
                        { name: "included_accessories", label: "Accesorios incluidos", type: "textarea", required: false },
                        { name: "installation_type", label: "Tipo de instalación", placeholder: "Ej. Escritorio o mural", required: true }
                    ]
                }
            ]
        },

        telefonos: {
            label: "Teléfonos",
            sections: [
                {
                    title: "Identificación técnica",
                    description: "Datos de identificación y tipo de teléfono.",
                    fields: [
                        { name: "technical_id", label: "ID técnico", placeholder: "Ej. TEL-001", required: true },
                        { name: "phone_type", label: "Tipo de teléfono", type: "select", options: ["Fijo", "Inteligente"], required: true },
                        { name: "category", label: "Categoría", placeholder: "Ej. Telefonía institucional", required: true },
                        { name: "brand_model", label: "Marca y modelo", required: true },
                        { name: "serial_number", label: "Número de serie (S/N)", required: true }
                    ]
                },
                {
                    title: "Características de comunicación",
                    description: "Los datos de IMEI y sistema operativo son opcionales y no se requieren para teléfonos fijos.",
                    fields: [
                        { name: "phone_number", label: "Número telefónico", placeholder: "Ej. +56 55 ...", required: false },
                        { name: "imei", label: "IMEI", required: false },
                        { name: "operating_system", label: "Sistema operativo", placeholder: "Ej. Android o iOS", required: false },
                        { name: "connectivity", label: "Conectividad", placeholder: "Ej. Wi-Fi, 4G, Ethernet", required: true }
                    ]
                }
            ]
        },

        videovigilancias: {
            label: "Videovigilancia",
            sections: [
                {
                    title: "Identificación técnica",
                    description: "Identificación del equipo o sistema de vigilancia.",
                    fields: [
                        { name: "technical_id", label: "ID técnico", placeholder: "Ej. VID-001", required: true },
                        { name: "category", label: "Tipo de equipo", type: "select", options: ["DVR", "NVR", "Cámara", "Kit", "Otro"], required: true },
                        { name: "brand_model", label: "Marca y modelo", required: true },
                        { name: "serial_number", label: "Número de serie (S/N)", required: true }
                    ]
                },
                {
                    title: "Características de vigilancia",
                    description: "Información del sistema de videovigilancia.",
                    fields: [
                        { name: "channels", label: "Canales", placeholder: "Ej. 8 canales", required: true }
                    ]
                }
            ]
        },

        accesorios: {
            label: "Accesorios",
            sections: [
                {
                    title: "Identificación del accesorio",
                    description: "Identifica el tipo y modelo del accesorio.",
                    fields: [
                        { name: "technical_id", label: "ID técnico", placeholder: "Ej. ACC-001", required: true },
                        { name: "category", label: "Tipo de accesorio", type: "select", options: ["Teclado", "Mouse", "Parlantes", "Audífonos", "Webcam", "Mousepad", "Hub USB", "Otro"], required: true },
                        { name: "brand_model", label: "Marca y modelo", required: true },
                        { name: "quantity", label: "Cantidad", type: "number", min: "0", value: "1", required: true }
                    ]
                }
            ]
        }
    };

    function mostrarNotificacionLocal(tipo, titulo, mensaje) {
        if (typeof window.mostrarNotificacion === "function") {
            window.mostrarNotificacion(tipo, titulo, mensaje);
        } else {
            console[tipo === "error" ? "error" : "log"](titulo + ": " + mensaje);
        }
    }

    function escaparHTML(valor) {
        return String(valor ?? "").replace(/[&<>"']/g, function (caracter) {
            return {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            }[caracter];
        });
    }

    function crearCampo(campo) {
        const requerido = campo.required ? "required" : "";
        const marca = campo.required
            ? ' <span class="required-mark" aria-hidden="true">*</span>'
            : "";

        const valor = campo.value !== undefined
            ? `value="${escaparHTML(campo.value)}"`
            : "";

        const minimo = campo.min !== undefined
            ? `min="${escaparHTML(campo.min)}"`
            : "";

        let control = "";

        if (campo.type === "select") {
            const opciones = (campo.options || []).map(opcion =>
                `<option value="${escaparHTML(opcion)}">${escaparHTML(opcion)}</option>`
            ).join("");

            control = `
                <select id="equipo-${campo.name}"
                        name="${campo.name}"
                        ${requerido}>
                    <option value="">Selecciona una opción</option>
                    ${opciones}
                </select>`;
        } else if (campo.type === "textarea") {
            control = `
                <textarea id="equipo-${campo.name}"
                          name="${campo.name}"
                          maxlength="2000"
                          placeholder="${escaparHTML(campo.placeholder || "")}"></textarea>`;
        } else {
            const tipo = campo.type === "number" ? "number" : "text";

            control = `
                <input
                    type="${tipo}"
                    id="equipo-${campo.name}"
                    name="${campo.name}"
                    ${valor}
                    ${minimo}
                    ${requerido}
                    ${campo.name === "quantity" ? 'step="1"' : ""}
                    maxlength="${tipo === "number" ? "" : "200"}"
                    placeholder="${escaparHTML(campo.placeholder || "")}"
                >`;
        }

        return `
            <div class="input-group">
                <label for="equipo-${campo.name}">
                    ${escaparHTML(campo.label)}${marca}
                </label>
                ${control}
            </div>`;
    }

    function crearCampoComunSede() {
        const opciones = SEDES.map(sede =>
            `<option value="${escaparHTML(sede)}">${escaparHTML(sede)}</option>`
        ).join("");

        return `
            <div class="input-group">
                <label for="equipo-house">
                    Sede / Casa <span class="required-mark">*</span>
                </label>
                <select id="equipo-house" name="house" required>
                    <option value="">Selecciona una sede</option>
                    ${opciones}
                </select>
            </div>`;
    }

    function crearCampoComunUbicacion() {
        return `
            <div class="input-group">
                <label for="equipo-location">
                    Ubicación física <span class="required-mark">*</span>
                </label>
                <input
                    type="text"
                    id="equipo-location"
                    name="location"
                    maxlength="150"
                    placeholder="Ej. Oficina administrativa"
                    required
                >
            </div>`;
    }

    function crearCampoEstado() {
        const opciones = ESTADOS.map(estado =>
            `<option value="${escaparHTML(estado)}">${escaparHTML(estado)}</option>`
        ).join("");

        return `
            <div class="input-group">
                <label for="equipo-operational_status">
                    Estado operativo <span class="required-mark">*</span>
                </label>
                <select id="equipo-operational_status"
                        name="operational_status"
                        required>
                    ${opciones}
                </select>
            </div>`;
    }

    function crearSeccion(numero, titulo, descripcion, camposHTML) {
        return `
            <section class="dynamic-section">
                <div class="dynamic-section-header">
                    <span class="dynamic-section-number">${numero}</span>
                    <div>
                        <h3>${escaparHTML(titulo)}</h3>
                        <p>${escaparHTML(descripcion)}</p>
                    </div>
                </div>

                <div class="form-grid">
                    ${camposHTML}
                </div>
            </section>`;
    }

    function obtenerCampos(formulario) {
        const datos = {};

        formulario.querySelectorAll("[name]").forEach(campo => {
            if (campo.name === "equipment_type") {
                return;
            }

            if (campo.disabled) {
                return;
            }

            if (campo.type === "number") {
                datos[campo.name] = campo.value === ""
                    ? null
                    : Number(campo.value);
            } else {
                const valor = campo.value.trim();
                datos[campo.name] = valor === "" ? null : valor;
            }
        });

        return datos;
    }

    function inicializarIngresoEquipo(contenedor) {
        const doc = contenedor || document;
        const formulario = doc.querySelector("#ingresar-equipo-form");

        if (!formulario || formulario.dataset.jsInicializado === "true") {
            return;
        }

        formulario.dataset.jsInicializado = "true";

        const selector = formulario.querySelector("#equipment-type");
        const zonaDinamica = formulario.querySelector("#dynamic-form");
        const botonEnviar = formulario.querySelector("#ingresar-equipo-submit");
        const botonCancelar = formulario.querySelector("#cancelar-ingreso-equipo");
        const pagina = formulario.closest(".create-equipment-page");

        if (!selector || !zonaDinamica || !botonEnviar) {
            return;
        }

        function mostrarEstadoInicial() {
            zonaDinamica.innerHTML = `
                <div class="equipment-empty-state">
                    <div class="equipment-empty-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none">
                            <rect x="3" y="4" width="18" height="13" rx="2"/>
                            <path d="M8 21h8M12 17v4"/>
                        </svg>
                    </div>
                    <h3>Comencemos con el registro</h3>
                    <p>
                        Selecciona una categoría para completar la información
                        técnica del equipo.
                    </p>
                </div>`;
            botonEnviar.disabled = true;
        }

        function renderizarFormulario() {
            const tipo = selector.value;
            const configuracion = CATEGORIAS[tipo];

            if (!configuracion) {
                mostrarEstadoInicial();
                return;
            }

            let html = "";
            let numeroSeccion = 1;

            configuracion.sections.forEach(seccion => {
                const camposHTML = seccion.fields.map(crearCampo).join("");

                html += crearSeccion(
                    numeroSeccion++,
                    seccion.title,
                    seccion.description,
                    camposHTML
                );
            });

            const camposUbicacion =
                crearCampoComunSede() +
                crearCampoComunUbicacion() +
                crearCampoEstado();

            html += crearSeccion(
                numeroSeccion++,
                "Ubicación y estado",
                "Asigna el equipo a una sede e indica dónde se encuentra.",
                camposUbicacion
            );

            html += `
                <section class="dynamic-section">
                    <div class="dynamic-section-header">
                        <span class="dynamic-section-number">${numeroSeccion}</span>
                        <div>
                            <h3>Observaciones</h3>
                            <p>Información adicional que conviene dejar registrada.</p>
                        </div>
                    </div>
                    <div class="form-grid">
                        ${crearCampo({
                            name: "observations",
                            label: "Observaciones adicionales",
                            type: "textarea",
                            required: false
                        })}
                    </div>
                </section>`;

            zonaDinamica.innerHTML = html;

            const tipoTelefono = zonaDinamica.querySelector(
                '[name="phone_type"]'
            );

            if (tipoTelefono) {
                tipoTelefono.addEventListener("change", function () {
                    const esFijo = this.value === "Fijo";
                    const imei = zonaDinamica.querySelector('[name="imei"]');
                    const sistema = zonaDinamica.querySelector(
                        '[name="operating_system"]'
                    );

                    [imei, sistema].forEach(campo => {
                        if (campo) {
                            campo.disabled = esFijo;
                            campo.value = "";
                        }
                    });
                });
            }

            botonEnviar.disabled = false;
        }

        selector.addEventListener("change", renderizarFormulario);

        if (botonCancelar) {
            botonCancelar.addEventListener("click", function () {
                if (typeof window.cargarVistaIntranet === "function") {
                    window.cargarVistaIntranet("catastro");
                }
            });
        }

        formulario.addEventListener("submit", async function (evento) {
            evento.preventDefault();

            if (!formulario.reportValidity()) {
                return;
            }

            const tipo = selector.value;
            const datosEquipo = obtenerCampos(formulario);

            if (!CATEGORIAS[tipo]) {
                mostrarNotificacionLocal(
                    "error",
                    "Categoría no válida",
                    "Selecciona una categoría de equipo."
                );
                return;
            }

            const datos = {
                tipo: "catastro",
                categoria: tipo,
                equipment: datosEquipo
            };

            const textoOriginal = botonEnviar.textContent;
            botonEnviar.disabled = true;
            botonEnviar.textContent = "Registrando equipo...";

            if (pagina) {
                pagina.classList.add("processing");
            }

            try {
                const respuesta = await fetch(API_PROXY, {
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
                    console.error("Respuesta inesperada:", texto);
                    throw new Error(
                        "El servidor devolvió una respuesta inesperada."
                    );
                }

                if (!respuesta.ok || resultado.success !== true) {
                    throw new Error(
                        resultado.message || "No se pudo registrar el equipo."
                    );
                }

                mostrarNotificacionLocal(
                    "success",
                    "Equipo registrado",
                    resultado.message || "El equipo se registró correctamente."
                );

                formulario.reset();
                mostrarEstadoInicial();

                setTimeout(function () {
                    if (typeof window.cargarVistaIntranet === "function") {
                        window.cargarVistaIntranet("catastro");
                    }
                }, 800);

            } catch (error) {
                console.error("Error al registrar el equipo:", error);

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

        // 🔍 Detectar si viene un parámetro "tipo" en la URL y seleccionarlo automáticamente
        const paramsUrl = new URLSearchParams(window.location.search);
        const tipoUrl = paramsUrl.get("tipo");

        if (tipoUrl && CATEGORIAS[tipoUrl]) {
            selector.value = tipoUrl;
            renderizarFormulario();
        } else {
            mostrarEstadoInicial();
        }
    }

    window.inicializarIngresoEquipo = inicializarIngresoEquipo;

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", function () {
            inicializarIngresoEquipo(document);
        });
    } else {
        inicializarIngresoEquipo(document);
    }
})();