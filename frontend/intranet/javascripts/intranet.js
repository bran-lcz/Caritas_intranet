document.addEventListener("DOMContentLoaded", () => {
    const contenido = document.getElementById("contenido-vista");
    const titulo = document.getElementById("titulo-vista");
    const subtitulo = document.getElementById("subtitulo-vista");
    const botonPerfil = document.getElementById("boton-perfil");
    const enlacesMenu = document.querySelectorAll(".menu a[data-vista]");

    if (!contenido || !titulo || !subtitulo) {
        console.error("No se encontraron los elementos principales de la intranet.");
        return;
    }

    /* ============================================================
       TÍTULOS DE LAS VISTAS
    ============================================================ */

    const titulos = {
        inicio: ["Inicio", "Panel principal"],
        perfil: ["Editar perfil", "Administra tu información personal"],
        usuarios: ["Usuarios", "Gestión de usuarios"],
        crear_usuario: ["Crear Usuarios", "Administrar usuarios"],
        editar_usuario: ["Editar Usuarios", "Administrar la información de los usuarios"],
        catastro: ["Catastro Técnico", "Gestión del catastro técnico"],
        ingresar_equipo: ["Ingresar Equipo", "Registrar un nuevo equipo tecnico"],
        editar_equipo: ["Editar Equipo", "Administrar la información del equipo"],
        inventario: ["Inventario", "Gestión de inventario"],
        ingresar_producto: ["Ingresar Producto", "Registrar un nuevo producto en bodega"],
        editar_producto: ["Editar Producto", "Modificar la información del producto"],
        atencion_social: ["Atención Social", "Gestión de atención social"],
        ingresar_beneficiario: ["Ingresar Beneficiario", "Registro de un nuevo beneficiario"],
        editar_beneficiario: ["Editar Beneficiario", "Administrar la información del beneficiario"],
        finanzas: ["Finanzas", "Gestión financiera"],
        crear_documento: ["Crear Documento", "Emisión de solicitudes y documentos financieros/RRHH"],
        formacion: ["Formación", "Cursos y actividades formativas"],
        ingresar_curso: ["Ingresar Curso", "Registro de un nuevo curso"],
        editar_curso: ["Editar Curso", "Administrar la información del curso"],
        participantes_curso: ["Participantes del Curso", "Listado de participantes inscritos en el curso"],
        explorador: ["Explorador de Archivos", "Auditoría de almacenamiento y sistema"]
    };

    /* ============================================================
       CSS DE CADA VISTA
    ============================================================ */

    const cssPorVista = {
        inicio: "inicio.css",
        perfil: "editar_perfil.css",
        usuarios: "usuarios.css",
        crear_usuario: "crear_usuario.css",
        editar_usuario: "editar_usuario.css",
        catastro: "catastro.css",
        ingresar_equipo: "ingresar_equipo.css",
        editar_equipo: "editar_equipo.css",
        inventario: "inventario.css",
        ingresar_producto: "ingresar_producto.css",
        editar_producto: "editar_producto.css",
        atencion_social: "atencion_social.css",
        ingresar_beneficiario: "ingresar_beneficiario.css",
        editar_beneficiario: "editar_beneficiario.css",
        finanzas: "finanzas.css",
        crear_documento: "crear_documento.css",
        formacion: "formacion.css",
        ingresar_curso: "ingresar_curso.css",
        editar_curso: "editar_curso.css",
        participantes_curso: "participantes_curso.css",
        explorador: "explorador.css"
    };

    /* ============================================================
       JAVASCRIPT DE CADA VISTA
    ============================================================ */

    const jsPorVista = {
        inicio: "inicio.js",
        perfil: "editar_perfil.js",
        usuarios: "usuarios.js",
        crear_usuario: "crear_usuario.js",
        editar_usuario: "editar_usuario.js",
        catastro: "catastro.js",
        ingresar_equipo: "ingresar_equipo.js",
        editar_equipo: "editar_equipo.js",
        atencion_social: "atencion_social.js",
        ingresar_beneficiario: "ingresar_beneficiario.js",
        editar_beneficiario: "editar_beneficiario.js",
        inventario: "inventario.js",
        ingresar_producto: "ingresar_producto.js",
        editar_producto: "editar_producto.js",
        finanzas: "finanzas.js",
        crear_documento: "crear_documento.js",
        formacion: "formacion.js",
        ingresar_curso: "ingresar_curso.js",
        editar_curso: "editar_curso.js",
        participantes_curso: "participantes_curso.js",
        explorador: "explorador.js"
    };

    const promesasJS = new Map();

    let cssActivo = null;
    let solicitudActual = 0;
    let controladorActual = null;

    /* ============================================================
       CARGAR CSS Y ESPERAR A QUE ESTÉ DISPONIBLE
    ============================================================ */

    function cargarCSSVista(vista, idSolicitud) {
        const archivoCSS = cssPorVista[vista];

        if (!archivoCSS) {
            if (idSolicitud === solicitudActual && cssActivo) {
                cssActivo.remove();
                cssActivo = null;
            }
            return Promise.resolve();
        }

        if (cssActivo?.dataset.archivo === archivoCSS) {
            return Promise.resolve();
        }

        return new Promise((resolve, reject) => {
            const link = document.createElement("link");

            link.rel = "stylesheet";
            // Al estar dentro de pages/intranet.php, subimos un nivel a ../css/
            link.href = `../css/${archivoCSS}`;
            link.dataset.vistaCss = vista;
            link.dataset.archivo = archivoCSS;

            link.onload = () => {
                if (idSolicitud !== solicitudActual) {
                    link.remove();
                    resolve();
                    return;
                }

                if (cssActivo) {
                    cssActivo.remove();
                }

                cssActivo = link;
                resolve();
            };

            link.onerror = () => {
                link.remove();
                reject(new Error(`No se pudo cargar el CSS: ../css/${archivoCSS}`));
            };

            document.head.appendChild(link);
        });
    }

    /* ============================================================
       CARGAR JAVASCRIPT SIN DUPLICAR ARCHIVOS
    ============================================================ */

    function cargarJSVista(vista) {
        const archivoJS = jsPorVista[vista];

        if (!archivoJS) {
            return Promise.resolve();
        }

        if (promesasJS.has(archivoJS)) {
            return promesasJS.get(archivoJS);
        }

        const promesa = new Promise((resolve, reject) => {
            const script = document.createElement("script");

            // Subimos un nivel desde pages/ a ../javascripts/
            script.src = `../javascripts/${archivoJS}`;
            script.dataset.vistaJs = vista;

            script.onload = () => resolve();

            script.onerror = () => {
                script.remove();
                promesasJS.delete(archivoJS);
                reject(new Error(`No se pudo cargar el JavaScript: ../javascripts/${archivoJS}`));
            };

            document.body.appendChild(script);
        });

        promesasJS.set(archivoJS, promesa);

        return promesa;
    }

    /* ============================================================
       ACTUALIZAR EL MENÚ
    ============================================================ */

    function actualizarMenu(vista) {
        enlacesMenu.forEach((enlace) => {
            const activo = enlace.dataset.vista === vista;

            enlace.classList.toggle("active", activo);

            if (activo) {
                enlace.setAttribute("aria-current", "page");
            } else {
                enlace.removeAttribute("aria-current");
            }
        });
    }

    /* ============================================================
       INICIALIZAR LA VISTA ACTUAL
    ============================================================ */

    function inicializarVista(vista, opciones = {}) {
        const inicializadores = {
            inicio: "inicializarDashboard",
            perfil: "inicializarEditarPerfil",
            usuarios: "inicializarUsuarios",
            crear_usuario: "inicializarCrearUsuario",
            editar_usuario: "inicializarEditarUsuario",
            catastro: "inicializarCatastro",
            ingresar_equipo: "inicializarIngresoEquipo",
            editar_equipo: "inicializarEditarEquipo",
            atencion_social: "inicializarAtencionSocial",
            ingresar_beneficiario: "inicializarIngresarBeneficiario",
            editar_beneficiario: "inicializarEditarBeneficiario",
            inventario: "inicializarInventario",
            ingresar_producto: "inicializarIngresarProducto",
            editar_producto: "inicializarEditarProducto",
            finanzas: "inicializarFinanzas",
            crear_documento: "inicializarCrearDocumento",
            formacion: "inicializarFormacion",
            ingresar_curso: "inicializarIngresarCurso",
            editar_curso: "inicializarEditarCurso",
            participantes_curso: "inicializarParticipantesCurso",
            explorador: "inicializarExplorador"
        };

        const nombreFuncion = inicializadores[vista];
        if (!nombreFuncion) {
            return;
        }

        const inicializador = window[nombreFuncion];
        if (typeof inicializador !== "function") {
            console.warn(
                `No se encontró ${nombreFuncion}(). Revisa ../javascripts/${jsPorVista[vista]}.`
            );
            return;
        }
        inicializador(contenido, opciones);
    }

    /* ============================================================
       MOSTRAR MENSAJE DE ERROR
    ============================================================ */

    function mostrarError(tituloError, mensaje) {
        contenido.innerHTML = `
            <div class="welcome-card">
                <h2>${tituloError}</h2>
                <p>${mensaje}</p>
            </div>
        `;
    }

    /* ============================================================
       EJECUTAR SCRIPTS INLINE INYECTADOS EN EL HTML
    ============================================================ */

    function ejecutarScriptsInyectados(contenedor) {
        const scripts = contenedor.querySelectorAll("script");
        scripts.forEach((scriptViejo) => {
            const scriptNuevo = document.createElement("script");
            Array.from(scriptViejo.attributes).forEach(attr => scriptNuevo.setAttribute(attr.name, attr.value));
            scriptNuevo.appendChild(document.createTextNode(scriptViejo.innerHTML));
            scriptViejo.parentNode.replaceChild(scriptNuevo, scriptViejo);
        });
    }

    /* ============================================================
       CARGAR Y MOSTRAR UNA VISTA
    ============================================================ */
    async function cargarVista(vista, actualizarHistorial = true, opciones = {}) {
        if (!titulos[vista]) {
            vista = "inicio";
        }

        // --- ¡ACTUALIZAR EL MENÚ AL INSTANTE DE LA SOLICITUD! ---
        actualizarMenu(vista);

        const idSolicitud = ++solicitudActual;

        if (controladorActual) {
            controladorActual.abort();
        }

        const controlador = new AbortController();
        controladorActual = controlador;

        // 1. Ocultamos suavemente el contenido actual PRIMERO
        contenido.style.transition = "opacity 0.12s ease";
        contenido.style.opacity = "0";
        contenido.setAttribute("aria-busy", "true");

        // Damos un pequeño respiro de 120ms para que la opacidad llegue a 0 
        await new Promise(resolve => setTimeout(resolve, 120));

        if (idSolicitud !== solicitudActual) return;

        try {
            const parametrosVista = new URLSearchParams({ vista });

            if (opciones.id !== undefined && opciones.id !== null) {
                parametrosVista.set("id", String(opciones.id));
            }

            if (opciones.categoria) {
                parametrosVista.set("categoria", opciones.categoria);
            }

            const urlVista = `contenido.php?${parametrosVista.toString()}`;
            console.log("Vista solicitada:", vista);
            console.log("ID recibido por la navegación:", opciones.id ?? "(sin ID)");
            console.log("URL solicitada:", urlVista);

            const peticionHTML = fetch(urlVista, {
                headers: {
                    "X-Requested-With": "XMLHttpRequest"
                },
                signal: controlador.signal
            });

            const promesaCSS = cargarCSSVista(vista, idSolicitud);
            const promesaJS = cargarJSVista(vista);
            const [respuesta] = await Promise.all([
                peticionHTML,
                promesaCSS,
                promesaJS
            ]);

            if (idSolicitud !== solicitudActual) return;

            if (respuesta.status === 401) {
                window.location.href = "../login.php";
                return;
            }

            if (respuesta.status === 403) {
                mostrarError(
                    "Acceso denegado",
                    "No tienes permiso para acceder a esta sección."
                );
                contenido.style.opacity = "1";
                return;
            }

            if (!respuesta.ok) {
                throw new Error(
                    `No se pudo cargar la sección. HTTP ${respuesta.status}`
                );
            }

            const html = await respuesta.text();

            if (idSolicitud !== solicitudActual) return;

            contenido.innerHTML = html;

            // Re-ejecutar scripts inline si los hubiera
            const scriptsInline = contenido.querySelectorAll("script");
            scriptsInline.forEach((scriptViejo) => {
                const scriptNuevo = document.createElement("script");
                Array.from(scriptViejo.attributes).forEach(attr => scriptNuevo.setAttribute(attr.name, attr.value));
                scriptNuevo.appendChild(document.createTextNode(scriptViejo.innerHTML));
                scriptViejo.parentNode.replaceChild(scriptNuevo, scriptViejo);
            });

            titulo.textContent = titulos[vista][0];
            subtitulo.textContent = titulos[vista][1];

            actualizarMenu(vista);

            inicializarVista(vista, opciones);

            if (actualizarHistorial) {
                // Construimos la URL desde la ruta base limpia (sin arrastrar parámetros de otras vistas)
                const url = new URL(window.location.pathname, window.location.origin);

                url.searchParams.set("vista", vista);

                if (opciones.id !== undefined && opciones.id !== null) {
                    url.searchParams.set("id", String(opciones.id));
                }

                if (opciones.categoria) {
                    url.searchParams.set("categoria", opciones.categoria);
                }

                if (opciones.tipo) {
                    url.searchParams.set("tipo", opciones.tipo);
                }

                history.pushState(
                    {
                        vista,
                        id: opciones.id ?? null,
                        categoria: opciones.categoria ?? null,
                        tipo: opciones.tipo ?? null
                    },
                    "",
                    url
                );
            }

        } catch (error) {
            if (error.name === "AbortError") return;

            if (idSolicitud !== solicitudActual) return;

            console.error("Error al cargar la vista:", error);

            mostrarError(
                "Error al cargar la sección",
                "No se pudo cargar la vista. Revisa la conexión y la consola."
            );

        } finally {
            if (idSolicitud === solicitudActual) {
                contenido.removeAttribute("aria-busy");
                
                // 2. Revelamos el nuevo contenido ya estilizado y listo
                setTimeout(() => {
                    contenido.style.opacity = "1";
                }, 30);
            }
        }
    }
    window.cargarVistaIntranet = cargarVista;

    /* ============================================================
       NAVEGACIÓN Y EVENTOS
    ============================================================ */

    enlacesMenu.forEach((enlace) => {
        enlace.addEventListener("click", (evento) => {
            evento.preventDefault();
            const vistaDestino = enlace.dataset.vista;
            
            // ¡Pintar el menú de inmediato al hacer clic!
            actualizarMenu(vistaDestino);
            
            // Cargar la vista con normalidad
            cargarVista(vistaDestino);
        });
    });

    if (botonPerfil) {
        botonPerfil.addEventListener("click", () => {
            cargarVista("perfil");
        });
    }

    window.addEventListener("popstate", (evento) => {
        const parametros = new URLSearchParams(window.location.search);

        const vista =
            evento.state?.vista ||
            parametros.get("vista") ||
            "inicio";

        const categoria =
            evento.state?.categoria ??
            parametros.get("categoria");

        const id = evento.state?.id ?? parametros.get("id");
        const tipo = evento.state?.tipo ?? parametros.get("tipo");

        cargarVista(vista, false, { id, categoria, tipo });
    });

    /* ============================================================
       CARGA INICIAL
    ============================================================ */

    const parametros = new URLSearchParams(window.location.search);
    const vistaInicial = parametros.get("vista") || "inicio";
    const idInicial = parametros.get("id");
    const categoriaInicial = parametros.get("categoria");
    const tipoInicial = parametros.get("tipo");

    cargarVista(vistaInicial, false, {
        ...(idInicial ? { id: idInicial } : {}),
        ...(categoriaInicial ? { categoria: categoriaInicial } : {}),
        ...(tipoInicial ? { tipo: tipoInicial } : {})
    });
});
