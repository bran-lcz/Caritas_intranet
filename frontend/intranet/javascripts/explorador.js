/* ============================================================
   CÁRITAS 2.0 — EXPLORADOR UNIFICADO (GESTIÓN + EDITOR + VISTA TABLET + AUDITOR IA + SELECCIÓN MÚLTIPLE)
============================================================ */

(function () {
    "use strict";

    let rutaActual = "";
    let archivoActualPath = "";
    let vistaCuadricula = false; // Estado inicial: Tabla (False) / Cuadrícula (True)
    let cacheItems = [];        // Almacena temporalmente los ítems actuales
    let elementosSeleccionados = new Set(); // Almacena las rutas (paths) seleccionadas
    let elementosSeleccionadosTrash = new Set(); // Set independiente para la papelera
    let modoPapelera = false; // Controla si estamos viendo la papelera o el explorador normal
    let cacheTrashItems = []; // Almacena los ítems de la papelera

    // --- ESTADO DEL PORTAPAPELES (Copiar / Mover) ---
    let portapapeles = {
        activo: null, // null, "copy", "move"
        path: "",
        nombre: ""
    };

    function formatearBytes(bytes) {
        if (bytes === 0 || isNaN(bytes)) return "0 B";
        const k = 1024;
        const unidades = ["B", "KB", "MB", "GB", "TB"];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + " " + unidades[i];
    }

    function formatearFecha(timestamp) {
        if (!timestamp) return "—";
        const fecha = new Date(timestamp * 1000);
        return fecha.toLocaleString("es-CL", {
            year: "numeric",
            month: "2-digit",
            day: "2-digit",
            hour: "2-digit",
            minute: "2-digit"
        });
    }

    function limpiarTodasLasBarrasFlotantes() {
        const barraNormal = document.getElementById("batch-action-bar");
        const barraTrash = document.getElementById("batch-trash-action-bar");
        const barraClipboard = document.getElementById("clipboard-bar");
        
        if (barraNormal) barraNormal.style.display = "none";
        if (barraTrash) barraTrash.style.display = "none";
        elementosSeleccionados.clear();
        elementosSeleccionadosTrash.clear();
    }

    /* ============================================================
        MODAL EDITOR DE CÓDIGO CON CONSOLA DE AUDITORÍA INTELIGENTE
    ============================================================ */
    function crearModalEditorDOM() {
        if (document.getElementById("editor-modal")) return;

        const modalHTML = `
        <div class="modal-overlay" id="editor-modal" aria-hidden="true" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7); z-index: 9999; align-items: center; justify-content: center; padding: 20px;">
            <div class="editor-modal-container" style="background: #1e1e1e; width: 100%; max-width: 1050px; height: 88vh; border-radius: 10px; display: flex; flex-direction: column; box-shadow: 0 10px 25px rgba(0,0,0,0.5); overflow: hidden; border: 1px solid #333;">
                <header class="editor-modal-header" style="background: #2d2d2d; padding: 12px 20px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #3f3f46;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span id="editor-file-icon" style="font-size: 16px;">💻</span>
                        <h3 id="editor-file-title" style="margin: 0; font-size: 13px; font-family: monospace; color: #4ec9b0;">archivo.txt</h3>
                    </div>
                    <button type="button" id="close-editor-modal" style="background: none; border: none; color: #a1a1aa; font-size: 18px; cursor: pointer; padding: 4px 8px;">✕</button>
                </header>
                
                <div class="editor-modal-body" style="flex: 1; display: flex; overflow: hidden; background: #1e1e1e; position: relative;">
                    <div id="container-codigo-view" style="display: flex; width: 100%; height: 100%; position: relative;">
                        <div id="editor-line-numbers" style="width: 50px; background: #1e1e1e; color: #858585; font-family: 'Cascadia Code', Consolas, monospace; font-size: 13px; line-height: 1.5; padding: 15px 5px 15px 10px; text-align: right; user-select: none; border-right: 1px solid #333; overflow: hidden; white-space: pre;">1</div>
                        <div style="flex: 1; display: flex; flex-direction: column; overflow: hidden; position: relative;">
                            <textarea id="editor-textarea" spellcheck="false" style="width: 100%; height: 100%; background: #1e1e1e; color: #d4d4d4; font-family: 'Cascadia Code', Consolas, monospace; font-size: 13px; padding: 15px; border: none; outline: none; resize: none; line-height: 1.5; white-space: pre; overflow: auto;"></textarea>
                        </div>
                    </div>

                    <div id="container-multimedia-view" style="display: none; width: 100%; height: 100%; align-items: center; justify-content: center; padding: 20px; background: #121212; overflow: auto;">
                        <div id="multimedia-content-wrapper" style="max-width: 100%; max-height: 100%; display: flex; align-items: center; justify-content: center;"></div>
                    </div>

                    <div id="audit-console" style="display: none; position: absolute; bottom: 0; left: 0; right: 0; background: #141414; border-top: 1px solid #333; padding: 10px 15px; max-height: 150px; overflow-y: auto; font-family: monospace; font-size: 12px; color: #f87171; z-index: 5;">
                        <div style="font-weight: bold; color: #94a3b8; margin-bottom: 5px;">Resultados de Auditoría Estática:</div>
                        <div id="audit-results-content">Sin errores detectados.</div>
                    </div>
                </div>

                <footer class="editor-modal-footer" style="background: #2d2d2d; padding: 12px 20px; display: flex; align-items: center; justify-content: space-between; border-top: 1px solid #3f3f46;">
                    <span id="editor-status" style="font-size: 12px; color: #94a3b8;">Modo edición activo</span>
                    <div style="display: flex; gap: 10px;" id="footer-actions-container">
                        <button type="button" id="btn-audit-code" style="background: #0284c7; color: #fff; border: none; padding: 6px 14px; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 600;">🔍 Auditar Código</button>
                        <button type="button" id="btn-cancel-editor" style="background: #3f3f46; color: #fff; border: none; padding: 6px 14px; border-radius: 6px; cursor: pointer; font-size: 13px;">Cerrar</button>
                        <button type="button" id="btn-save-editor" style="background: #28a745; color: #fff; border: none; padding: 6px 14px; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 600;">💾 Guardar Cambios</button>
                    </div>
                </footer>
            </div>
        </div>`;

        document.body.insertAdjacentHTML("beforeend", modalHTML);

        document.getElementById("close-editor-modal").addEventListener("click", cerrarModalEditor);
        document.getElementById("btn-cancel-editor").addEventListener("click", cerrarModalEditor);
        document.getElementById("btn-save-editor").addEventListener("click", guardarArchivoEditor);
        document.getElementById("btn-audit-code").addEventListener("click", auditarCodigoActual);

        const textarea = document.getElementById("editor-textarea");
        const lineNumbers = document.getElementById("editor-line-numbers");

        function actualizarLineas() {
            const lineas = textarea.value.split("\n").length;
            let textoLineas = "";
            for (let i = 1; i <= lineas; i++) {
                textoLineas += i + "\n";
            }
            lineNumbers.textContent = textoLineas;
        }

        textarea.addEventListener("input", actualizarLineas);
        textarea.addEventListener("scroll", function() {
            lineNumbers.scrollTop = textarea.scrollTop;
        });
    }

    function cerrarModalEditor() {
        const modal = document.getElementById("editor-modal");
        if (modal) {
            modal.style.display = "none";
            modal.setAttribute("aria-hidden", "true");
        }
    }

    async function abrirArchivoTexto(path) {
        const extension = path.split('.').pop().toLowerCase();
        
        const tiposImagenes = ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'ico', 'bmp'];
        const tiposVideos = ['mp4', 'webm', 'ogg', 'mov', 'avi'];
        const tiposAudio = ['mp3', 'wav', 'aac', 'flac', 'm4a'];
        const tiposDocumentosPdf = ['pdf'];
        const tiposDocumentosOffice = ['docx', 'doc', 'xlsx', 'xls', 'pptx', 'ppt'];

        crearModalEditorDOM();
        archivoActualPath = path;
        document.getElementById("editor-file-title").textContent = path;

        const codigoView = document.getElementById("container-codigo-view");
        const multimediaView = document.getElementById("container-multimedia-view");
        const multimediaWrapper = document.getElementById("multimedia-content-wrapper");
        const statusEl = document.getElementById("editor-status");
        const auditBtn = document.getElementById("btn-audit-code");
        const saveBtn = document.getElementById("btn-save-editor");
        const iconEl = document.getElementById("editor-file-icon");

        multimediaWrapper.innerHTML = "";
        const rawUrl = `../includes/api_file_explorer.php?action=raw&path=${encodeURIComponent(path)}&t=${Date.now()}`;

        if (tiposImagenes.includes(extension)) {
            iconEl.textContent = "🖼️";
            codigoView.style.display = "none";
            multimediaView.style.display = "flex";
            multimediaView.style.padding = "0px";
            auditBtn.style.display = "none";
            saveBtn.style.display = "none";
            statusEl.textContent = "Visor de Imágenes Inteligente";

            multimediaWrapper.style.width = "100%";
            multimediaWrapper.style.height = "100%";
            multimediaWrapper.style.position = "relative";
            multimediaWrapper.style.overflow = "hidden";
            multimediaWrapper.style.display = "flex";
            multimediaWrapper.style.alignItems = "center";
            multimediaWrapper.style.justifyContent = "center";
            multimediaWrapper.style.background = "#0b0b0b";

            let escalaActual = 1;
            let distanciaTactilInicial = 0;

            multimediaWrapper.innerHTML = `
                <div id="zoom-controls" style="position: absolute; top: 15px; right: 15px; background: rgba(30,30,30,0.85); padding: 8px 12px; border-radius: 8px; display: flex; align-items: center; gap: 10px; z-index: 10; border: 1px solid #3f3f46; backdrop-filter: blur(5px); font-family: monospace; color: #4ec9b0; font-size: 12px;">
                    <span id="zoom-nivel-txt">100%</span>
                    <button type="button" id="btn-zoom-in" style="background: #2d2d2d; color: #fff; border: 1px solid #4f46e5; width: 26px; height: 26px; border-radius: 4px; cursor: pointer; font-weight: bold;" title="Acercar">+</button>
                    <button type="button" id="btn-zoom-out" style="background: #2d2d2d; color: #fff; border: 1px solid #4f46e5; width: 26px; height: 26px; border-radius: 4px; cursor: pointer; font-weight: bold;" title="Alejar">-</button>
                    <button type="button" id="btn-zoom-reset" style="background: #2d2d2d; color: #fff; border: 1px solid #3f3f46; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 11px;" title="Ajustar / 1:1">Auto</button>
                </div>
                <div id="imagen-viewport" style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; overflow: auto; position: relative;">
                    <img id="imagen-visor-zoom" src="${rawUrl}" alt="${path}" style="max-width: 90%; max-height: 85vh; object-fit: contain; transition: transform 0.05s ease-out; border-radius: 6px; box-shadow: 0 8px 24px rgba(0,0,0,0.6); cursor: grab;">
                </div>
            `;

            abrirModalContenedor();

            const imgEl = document.getElementById("imagen-visor-zoom");
            const viewportEl = document.getElementById("imagen-viewport");
            const txtNivel = document.getElementById("zoom-nivel-txt");

            function actualizarZoom(nuevaEscala) {
                escalaActual = Math.max(0.2, Math.min(10, nuevaEscala));
                imgEl.style.transform = `scale(${escalaActual})`;
                txtNivel.textContent = `${Math.round(escalaActual * 100)}%`;

                if (escalaActual > 1.2) {
                    imgEl.style.maxWidth = "none";
                    imgEl.style.maxHeight = "none";
                } else {
                    imgEl.style.maxWidth = "90%";
                    imgEl.style.maxHeight = "85vh";
                }
            }

            viewportEl.addEventListener("wheel", (e) => {
                if (e.ctrlKey) {
                    e.preventDefault();
                    const delta = e.deltaY < 0 ? 0.15 : -0.15;
                    actualizarZoom(escalaActual + delta);
                }
            }, { passive: false });

            viewportEl.addEventListener("touchstart", (e) => {
                if (e.touches.length === 2) {
                    distanciaTactilInicial = Math.hypot(
                        e.touches[0].clientX - e.touches[1].clientX,
                        e.touches[0].clientY - e.touches[1].clientY
                    );
                }
            }, { passive: true });

            viewportEl.addEventListener("touchmove", (e) => {
                if (e.touches.length === 2) {
                    e.preventDefault();
                    const distanciaActual = Math.hypot(
                        e.touches[0].clientX - e.touches[1].clientX,
                        e.touches[0].clientY - e.touches[1].clientY
                    );
                    const factor = distanciaActual / distanciaTactilInicial;
                    distanciaTactilInicial = distanciaActual;
                    actualizarZoom(escalaActual * factor);
                }
            }, { passive: false });

            document.getElementById("btn-zoom-in").addEventListener("click", () => actualizarZoom(escalaActual + 0.25));
            document.getElementById("btn-zoom-out").addEventListener("click", () => actualizarZoom(escalaActual - 0.25));
            document.getElementById("btn-zoom-reset").addEventListener("click", () => {
                escalaActual = 1;
                imgEl.style.maxWidth = "90%";
                imgEl.style.maxHeight = "85vh";
                imgEl.style.transform = "scale(1)";
                txtNivel.textContent = "100%";
            });

            return;
        }

        if (tiposVideos.includes(extension)) {
            iconEl.textContent = "🎬";
            codigoView.style.display = "none";
            multimediaView.style.display = "flex";
            multimediaView.style.padding = "20px";
            auditBtn.style.display = "none";
            saveBtn.style.display = "none";
            statusEl.textContent = "Reproductor de Video";

            multimediaWrapper.style.width = "auto";
            multimediaWrapper.style.height = "auto";
            multimediaWrapper.innerHTML = `<video controls autoplay style="max-width: 100%; max-height: 75vh; border-radius: 6px; outline: none;"><source src="${rawUrl}" type="video/${extension}">Tu navegador no soporta reproducción de video.</video>`;
            abrirModalContenedor();
            return;
        }

        if (tiposAudio.includes(extension)) {
            iconEl.textContent = "🎵";
            codigoView.style.display = "none";
            multimediaView.style.display = "flex";
            multimediaView.style.padding = "20px";
            auditBtn.style.display = "none";
            saveBtn.style.display = "none";
            statusEl.textContent = "Reproductor de Audio";

            multimediaWrapper.style.width = "auto";
            multimediaWrapper.style.height = "auto";
            multimediaWrapper.innerHTML = `
                <div style="text-align: center; background: #252526; padding: 30px; border-radius: 12px; border: 1px solid #333;">
                    <div style="font-size: 50px; margin-bottom: 15px;">🎧</div>
                    <div style="font-family: monospace; color: #4ec9b0; margin-bottom: 20px; font-size: 14px;">${path}</div>
                    <audio controls autoplay style="width: 300px;"><source src="${rawUrl}" type="audio/${extension}"></audio>
                </div>`;
            abrirModalContenedor();
            return;
        }

        if (tiposDocumentosPdf.includes(extension)) {
            iconEl.textContent = "📄";
            codigoView.style.display = "none";
            multimediaView.style.display = "flex";
            multimediaView.style.padding = "0px"; 
            auditBtn.style.display = "none";
            saveBtn.style.display = "none";
            statusEl.textContent = "Visor de Documentos PDF";

            multimediaWrapper.style.width = "100%";
            multimediaWrapper.style.height = "100%";
            multimediaWrapper.innerHTML = `<iframe src="${rawUrl}" style="width: 100%; height: 100%; border: none;"></iframe>`;
            abrirModalContenedor();
            return;
        }

        if (tiposDocumentosOffice.includes(extension)) {
            iconEl.textContent = "📊";
            codigoView.style.display = "none";
            multimediaView.style.display = "flex";
            multimediaView.style.padding = "20px";
            auditBtn.style.display = "none";
            saveBtn.style.display = "none";
            statusEl.textContent = "Documento de Office";

            const nombreArchivoReal = path.split('/').pop();
            multimediaWrapper.style.width = "auto";
            multimediaWrapper.style.height = "auto";
            multimediaWrapper.innerHTML = `
                <div style="text-align: center; background: #252526; padding: 40px; border-radius: 12px; border: 1px solid #333;">
                    <div style="font-size: 50px; margin-bottom: 15px;">📑</div>
                    <div style="font-family: monospace; color: #4ec9b0; margin-bottom: 15px; font-size: 14px;">${path}</div>
                    <p style="color: #a1a1aa; font-size: 13px; margin-bottom: 20px;">Los archivos de Word o Excel se gestionan mediante descarga directa.</p>
                    <a href="${rawUrl}" download="${nombreArchivoReal}" style="background: #0284c7; color: #fff; text-decoration: none; padding: 10px 20px; border-radius: 6px; font-weight: bold; font-size: 13px;">📥 Descargar ${nombreArchivoReal}</a>
                </div>`;
            abrirModalContenedor();
            return;
        }

        iconEl.textContent = "💻";
        codigoView.style.display = "flex";
        multimediaView.style.display = "none";
        auditBtn.style.display = "inline-block";
        saveBtn.style.display = "inline-block";
        statusEl.textContent = "Modo edición activo";

        try {
            const respuesta = await fetch(`../includes/api_file_explorer.php?action=content&path=${encodeURIComponent(path)}`, {
                method: "GET",
                headers: { 
                    "Accept": "application/json",
                    "Authorization": "Bearer " + (window.explorerAccessToken || "")
                }
            });

            const data = await respuesta.json();
            if (!respuesta.ok || !data.success) {
                throw new Error(data.detail || "No se pudo leer el archivo.");
            }

            const textarea = document.getElementById("editor-textarea");
            textarea.value = data.content || "";
            textarea.dispatchEvent(new Event("input"));

            abrirModalContenedor();
        } catch (error) {
            alert("Aviso: " + error.message);
        }
    }

    function abrirModalContenedor() {
        const consoleEl = document.getElementById("audit-console");
        if (consoleEl) consoleEl.style.display = "none";

        const modal = document.getElementById("editor-modal");
        modal.style.display = "flex";
        modal.setAttribute("aria-hidden", "false");
    }

    async function auditarCodigoActual() {
        const contenido = document.getElementById("editor-textarea").value;
        const statusEl = document.getElementById("editor-status");
        const consoleEl = document.getElementById("audit-console");
        const resultsEl = document.getElementById("audit-results-content");

        statusEl.textContent = "Auditando sintaxis...";
        consoleEl.style.display = "block";
        resultsEl.innerHTML = "<span style='color: #94a3b8;'>Analizando código...</span>";

        try {
            const respuesta = await fetch("../includes/api_file_explorer.php?action=audit", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "Authorization": "Bearer " + (window.explorerAccessToken || "")
                },
                body: JSON.stringify({
                    path: archivoActualPath,
                    content: contenido
                })
            });

            const data = await respuesta.json();
            if (!respuesta.ok || !data.success) {
                throw new Error(data.detail || "No se pudo completar la auditoría.");
            }

            if (data.valid) {
                resultsEl.innerHTML = "<span style='color: #4ade80;'>✔ ¡Sintaxis perfecta! No se encontraron errores ni advertencias de mantenimiento.</span>";
                statusEl.textContent = "Auditoría superada con éxito";
            } else {
                let htmlErrores = "";
                data.errors.forEach(err => {
                    htmlErrores += `<div>• [Línea ${err.line}] ${err.message}</div>`;
                });
                resultsEl.innerHTML = htmlErrores;
                statusEl.textContent = "Se encontraron advertencias de sintaxis";
            }
        } catch (error) {
            resultsEl.innerHTML = `<span style='color: #f87171;'>Error en la ejecución de la auditoría: ${error.message}</span>`;
            statusEl.textContent = "Error de auditoría";
        }
    }

    async function guardarArchivoEditor() {
        const contenido = document.getElementById("editor-textarea").value;
        const statusEl = document.getElementById("editor-status");
        statusEl.textContent = "Guardando cambios...";

        try {
            const respuesta = await fetch("../includes/api_file_explorer.php?action=content", {
                method: "PUT",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "Authorization": "Bearer " + (window.explorerAccessToken || "")
                },
                body: JSON.stringify({
                    path: archivoActualPath,
                    content: contenido
                })
            });

            const data = await respuesta.json();
            if (!respuesta.ok || !data.success) {
                throw new Error(data.detail || "No se pudo guardar el archivo.");
            }

            statusEl.textContent = "¡Guardado correctamente!";
            setTimeout(() => {
                cerrarModalEditor();
            }, 800);
        } catch (error) {
            statusEl.textContent = "Error al guardar.";
            alert("Error: " + error.message);
        }
    }

    function renderizarVista() {
        const tableContainer = document.getElementById("view-table-container");
        const gridContainer = document.getElementById("view-grid-container");
        const tbody = document.getElementById("explorer-table-body");
        const gridBody = document.getElementById("explorer-grid-body");
        const btnToggle = document.getElementById("btn-toggle-view");

        if (!tableContainer || !gridContainer) return;

        if (vistaCuadricula) {
            tableContainer.style.display = "none";
            gridContainer.style.display = "block";
            if (btnToggle) btnToggle.textContent = "📄 Cambiar a Lista";

            gridBody.innerHTML = "";
            if (cacheItems.length === 0) {
                gridBody.innerHTML = `<div style="grid-column: 1 / -1; text-align: center; color: #a1a1aa;">Esta carpeta está vacía.</div>`;
                return;
            }

            cacheItems.forEach(item => {
                const card = document.createElement("div");
                const estaSeleccionado = elementosSeleccionados.has(item.path);
                
                card.style.cssText = `display: flex; flex-direction: column; align-items: center; background: ${estaSeleccionado ? '#1e293b' : '#252526'}; padding: 15px; border-radius: 8px; cursor: pointer; text-align: center; transition: background 0.2s; position: relative; border: 1px solid ${estaSeleccionado ? '#0284c7' : '#333'};`;

                const checkbox = document.createElement("input");
                checkbox.type = "checkbox";
                checkbox.checked = estaSeleccionado;
                checkbox.style.cssText = "position: absolute; top: 10px; left: 10px; width: 16px; height: 16px; cursor: pointer;";
                
                checkbox.addEventListener("click", (e) => {
                    e.stopPropagation();
                    if (checkbox.checked) {
                        elementosSeleccionados.add(item.path);
                    } else {
                        elementosSeleccionados.delete(item.path);
                    }
                    actualizarBarraSeleccion();
                    renderizarVista();
                });

                const icon = document.createElement("span");
                icon.style.fontSize = "36px";
                icon.textContent = item.is_dir ? "📁" : "📄";

                const name = document.createElement("span");
                name.style.cssText = "margin-top: 8px; font-size: 12px; color: #d4d4d4; word-break: break-all; max-width: 100%; font-family: monospace;";
                name.textContent = item.name;

                card.append(checkbox, icon, name);
                
                card.addEventListener("click", (e) => {
                    e.preventDefault();
                    if (item.is_dir) {
                        cargarDirectorio(item.path);
                    } else {
                        abrirArchivoTexto(item.path);
                    }
                });

                gridBody.appendChild(card);
            });

        } else {
            tableContainer.style.display = "block";
            gridContainer.style.display = "none";
            if (btnToggle) btnToggle.textContent = "🔲 Cambiar a Cuadrícula";

            tbody.innerHTML = "";
            if (cacheItems.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" class="social-empty">Esta carpeta está vacía.</td></tr>`;
                return;
            }

            cacheItems.forEach(item => {
                const tr = document.createElement("tr");
                const estaSeleccionado = elementosSeleccionados.has(item.path);
                if (estaSeleccionado) tr.style.backgroundColor = "rgba(2, 132, 199, 0.08)";

                const tdCheck = document.createElement("td");
                tdCheck.style.textAlign = "center";
                const checkbox = document.createElement("input");
                checkbox.type = "checkbox";
                checkbox.checked = estaSeleccionado;
                checkbox.style.cursor = "pointer";
                checkbox.addEventListener("click", (e) => {
                    e.stopPropagation();
                    if (checkbox.checked) {
                        elementosSeleccionados.add(item.path);
                    } else {
                        elementosSeleccionados.delete(item.path);
                    }
                    actualizarBarraSeleccion();
                    renderizarVista();
                });
                tdCheck.appendChild(checkbox);

                const tdTipo = document.createElement("td");
                tdTipo.style.textAlign = "center";
                tdTipo.style.fontSize = "16px";
                tdTipo.textContent = item.is_dir ? "📁" : "📄";

                const tdNombre = document.createElement("td");
                const link = document.createElement("a");
                link.href = "#";
                link.style.textDecoration = "none";

                if (item.is_dir) {
                    link.style.fontWeight = "600";
                    link.style.color = "var(--caritas-blue)";
                    link.textContent = item.name;
                    link.addEventListener("click", (e) => {
                        e.preventDefault();
                        cargarDirectorio(item.path);
                    });
                } else {
                    link.style.color = "var(--text-main, #212529)";
                    link.textContent = item.name;
                    link.addEventListener("click", (e) => {
                        e.preventDefault();
                        abrirArchivoTexto(item.path);
                    });
                }
                tdNombre.appendChild(link);

                const tdTamano = document.createElement("td");
                tdTamano.textContent = item.is_dir ? "—" : formatearBytes(item.size);

                const tdModFinal = document.createElement("td");
                tdModFinal.textContent = formatearFecha(item.modified);

                const tdAcciones = document.createElement("td");
                tdAcciones.className = "acciones-cell";
                tdAcciones.innerHTML = `
                    <div class="explorer-acciones-container">
                        <button type="button" class="btn-accion-table btn-accion-copiar" title="Copiar">📋</button>
                        <button type="button" class="btn-accion-table btn-accion-mover" title="Mover">↗️</button>
                        <button type="button" class="btn-accion-table btn-eliminar btn-accion-eliminar" title="Eliminar">🗑️</button>
                    </div>
                `;

                tdAcciones.querySelector(".btn-accion-copiar").addEventListener("click", (e) => {
                    e.stopPropagation();
                    iniciarPortapapeles("copy", item.path, item.name);
                });
                tdAcciones.querySelector(".btn-accion-mover").addEventListener("click", (e) => {
                    e.stopPropagation();
                    iniciarPortapapeles("move", item.path, item.name);
                });
                tdAcciones.querySelector(".btn-accion-eliminar").addEventListener("click", (e) => {
                    e.stopPropagation();
                    eliminarElemento(item.path, item.name);
                });

                tr.append(tdCheck, tdTipo, tdNombre, tdTamano, tdModFinal, tdAcciones);
                tbody.appendChild(tr);
            });
        }
    }

    function crearBarraSeleccionDOM() {
        if (document.getElementById("batch-action-bar")) return;

        const barraHTML = `
        <div id="batch-action-bar" style="display: none; position: fixed; bottom: 25px; left: 350px; background: rgba(37, 37, 38, 0.95); backdrop-filter: blur(8px); color: #fff; padding: 8px 16px; border-radius: 25px; box-shadow: 0 6px 20px rgba(0,0,0,0.6); z-index: 9998; align-items: center; gap: 12px; border: 1px solid #4f46e5; font-family: monospace; font-size: 13px; transition: all 0.2s ease;">
            <span id="batch-counter" style="color: #4ec9b0; font-weight: bold;">0 seleccionados</span>
            <div style="height: 16px; width: 1px; background: #444;"></div>
            <div style="display: flex; gap: 6px;">
                <button type="button" id="batch-btn-copy" class="batch-btn" style="background: #2d2d2d; color: #fff; border: 1px solid #3f3f46; padding: 5px 10px; border-radius: 6px; cursor: pointer;" title="Copiar seleccionados">📋 Copiar</button>
                <button type="button" id="batch-btn-move" class="batch-btn" style="background: #2d2d2d; color: #fff; border: 1px solid #3f3f46; padding: 5px 10px; border-radius: 6px; cursor: pointer;" title="Mover seleccionados">↗️ Mover</button>
                <button type="button" id="batch-btn-delete" class="batch-btn" style="background: #7f1d1d; color: #fca5a5; border: 1px solid #ef4444; padding: 5px 10px; border-radius: 6px; cursor: pointer;" title="Eliminar seleccionados">🗑️ Eliminar</button>
            </div>
        </div>`;

        document.body.insertAdjacentHTML("beforeend", barraHTML);

        document.getElementById("batch-btn-copy").addEventListener("click", () => ejecutarAccionLote("copy"));
        document.getElementById("batch-btn-move").addEventListener("click", () => ejecutarAccionLote("move"));
        document.getElementById("batch-btn-delete").addEventListener("click", () => ejecutarAccionLote("delete"));
    }

    function actualizarBarraSeleccion() {
        crearBarraSeleccionDOM();
        const barra = document.getElementById("batch-action-bar");
        const counter = document.getElementById("batch-counter");

        if (elementosSeleccionados.size > 0) {
            counter.textContent = `${elementosSeleccionados.size} seleccionado(s)`;
            if (barra) barra.style.display = "flex";
        } else {
            if (barra) barra.style.display = "none";
        }
    }

    async function ejecutarAccionLote(accion) {
        if (elementosSeleccionados.size === 0) return;

        const pathsArray = Array.from(elementosSeleccionados);

        if (accion === "delete") {
            if (!confirm(`¿Estás seguro de enviar los ${pathsArray.length} elementos seleccionados a la papelera?`)) return;

            try {
                const promesas = pathsArray.map(pathItem => 
                    fetch("../includes/api_file_explorer.php?action=delete", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json",
                            "Authorization": "Bearer " + (window.explorerAccessToken || "")
                        },
                        body: JSON.stringify({ path: pathItem })
                    }).then(res => res.json())
                );

                await Promise.all(promesas);

                elementosSeleccionados.clear();
                actualizarBarraSeleccion();
                cargarDirectorio(rutaActual);
            } catch (error) {
                alert("Error al eliminar en lote: " + error.message);
            }
        } else if (accion === "copy" || accion === "move") {
            const primerPath = pathsArray[0];
            const nombrePrimer = primerPath.split('/').pop();
            const restoCount = pathsArray.length - 1;
            const textoNombre = restoCount > 0 ? `${nombrePrimer} y ${restoCount} más` : nombrePrimer;
            
            iniciarPortapapeles(accion, primerPath, textoNombre);
            portapapeles.pathsMultiples = pathsArray;
        }
    }

    async function subirArchivosAlServidor(files) {
        if (!files || files.length === 0) return;

        const formData = new FormData();
        formData.append("path", rutaActual);
        
        for (let i = 0; i < files.length; i++) {
            formData.append("files", files[i]);
        }

        try {
            const respuesta = await fetch("../includes/api_file_explorer.php?action=upload", {
                method: "POST",
                headers: {
                    "Authorization": "Bearer " + (window.explorerAccessToken || "")
                },
                body: formData
            });

            const data = await respuesta.json();
            if (!respuesta.ok || !data.success) {
                throw new Error(data.detail ? JSON.stringify(data.detail) : "Error al subir los archivos.");
            }

            cargarDirectorio(rutaActual);
        } catch (error) {
            alert("Error de subida: " + error.message);
        }
    }

    function inicializarDragAndDrop(contenedor) {
        const doc = contenedor || document;
        const dropZone = doc.querySelector("#drop-zone-container");
        if (!dropZone || dropZone.dataset.dropListener === "true") return;
        dropZone.dataset.dropListener = "true";

        ["dragenter", "dragover", "dragleave", "drop"].forEach(eventName => {
            dropZone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
            }, false);
        });

        ["dragenter", "dragover"].forEach(eventName => {
            dropZone.addEventListener(eventName, () => {
                dropZone.classList.add("drag-over");
            }, false);
        });

        ["dragleave", "drop"].forEach(eventName => {
            dropZone.addEventListener(eventName, () => {
                dropZone.classList.remove("drag-over");
            }, false);
        });

        dropZone.addEventListener("drop", (e) => {
            const dt = e.dataTransfer;
            const files = dt.files;
            subirArchivosAlServidor(files);
        }, false);
    }

    function iniciarCreacionCarpeta() {
        if (document.getElementById("input-creacion-temp")) return;

        if (vistaCuadricula) {
            const gridBody = document.getElementById("explorer-grid-body");
            const card = document.createElement("div");
            card.id = "input-creacion-temp";
            card.style.cssText = "display: flex; flex-direction: column; align-items: center; background: #252526; padding: 15px; border-radius: 8px; text-align: center; border: 2px dashed #0284c7;";
            
            card.innerHTML = `
                <span style="font-size: 36px;">📁</span>
                <input type="text" id="nombre-temp-input" placeholder="Nombre carpeta..." style="margin-top: 8px; width: 100%; background: #1e1e1e; color: #fff; border: 1px solid #0284c7; padding: 4px; border-radius: 4px; font-size: 12px; font-family: monospace; text-align: center;" autofocus>
            `;
            gridBody.prepend(card);
            activarEventosInputTemporal("folder");
        } else {
            const tbody = document.getElementById("explorer-table-body");
            const tr = document.createElement("tr");
            tr.id = "input-creacion-temp";
            
            tr.innerHTML = `
                <td></td>
                <td style="text-align: center; font-size: 16px;">📁</td>
                <td colspan="4">
                    <input type="text" id="nombre-temp-input" placeholder="Escribe el nombre de la carpeta y presiona Enter..." style="width: 100%; background: #1e1e1e; color: #fff; border: 1px solid #0284c7; padding: 6px; border-radius: 4px; font-size: 13px; font-family: monospace;" autofocus>
                </td>
            `;
            tbody.prepend(tr);
            activarEventosInputTemporal("folder");
        }
    }

    function iniciarCreacionArchivo() {
        if (document.getElementById("input-creacion-temp")) return;

        if (vistaCuadricula) {
            const gridBody = document.getElementById("explorer-grid-body");
            const card = document.createElement("div");
            card.id = "input-creacion-temp";
            card.style.cssText = "display: flex; flex-direction: column; align-items: center; background: #252526; padding: 15px; border-radius: 8px; text-align: center; border: 2px dashed #4f46e5;";
            
            card.innerHTML = `
                <span style="font-size: 36px;">📄</span>
                <input type="text" id="nombre-temp-input" placeholder="ej. script.py" style="margin-top: 8px; width: 100%; background: #1e1e1e; color: #fff; border: 1px solid #4f46e5; padding: 4px; border-radius: 4px; font-size: 12px; font-family: monospace; text-align: center;" autofocus>
            `;
            gridBody.prepend(card);
            activarEventosInputTemporal("file");
        } else {
            const tbody = document.getElementById("explorer-table-body");
            const tr = document.createElement("tr");
            tr.id = "input-creacion-temp";
            
            tr.innerHTML = `
                <td></td>
                <td style="text-align: center; font-size: 16px;">📄</td>
                <td colspan="4">
                    <input type="text" id="nombre-temp-input" placeholder="Escribe el nombre del archivo (ej. index.php) y presiona Enter..." style="width: 100%; background: #1e1e1e; color: #fff; border: 1px solid #4f46e5; padding: 6px; border-radius: 4px; font-size: 13px; font-family: monospace;" autofocus>
                </td>
            `;
            tbody.prepend(tr);
            activarEventosInputTemporal("file");
        }
    }

    function activarEventosInputTemporal(tipo) {
        const input = document.getElementById("nombre-temp-input");
        if (!input) return;

        input.focus();

        const confirmarCreacion = async () => {
            const valor = input.value.trim();
            const elementoTemp = document.getElementById("input-creacion-temp");
            if (elementoTemp) elementoTemp.remove();

            if (!valor) return;

            if (tipo === "folder") {
                await ejecutarCrearCarpeta(valor);
            } else {
                await ejecutarCrearArchivo(valor);
            }
        };

        input.addEventListener("keydown", (e) => {
            if (e.key === "Enter") {
                e.preventDefault();
                confirmarCreacion();
            } else if (e.key === "Escape") {
                const elementoTemp = document.getElementById("input-creacion-temp");
                if (elementoTemp) elementoTemp.remove();
            }
        });

        input.addEventListener("blur", () => {
            setTimeout(() => {
                const elementoTemp = document.getElementById("input-creacion-temp");
                if (elementoTemp && document.activeElement !== input) {
                    elementoTemp.remove();
                }
            }, 200);
        });
    }

    async function ejecutarCrearCarpeta(nombreCarpeta) {
        try {
            const respuesta = await fetch("../includes/api_file_explorer.php?action=folder", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Authorization": "Bearer " + (window.explorerAccessToken || "")
                },
                body: JSON.stringify({
                    path: rutaActual,
                    folder_name: nombreCarpeta
                })
            });

            const data = await respuesta.json();
            if (!respuesta.ok || !data.success) {
                throw new Error(data.detail || "No se pudo crear la carpeta.");
            }

            cargarDirectorio(rutaActual);
        } catch (error) {
            alert("Error: " + error.message);
        }
    }

    async function ejecutarCrearArchivo(nombreArchivo) {
        try {
            const respuesta = await fetch("../includes/api_file_explorer.php?action=file-create", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Authorization": "Bearer " + (window.explorerAccessToken || "")
                },
                body: JSON.stringify({
                    path: rutaActual,
                    filename: nombreArchivo
                })
            });

            const data = await respuesta.json();
            if (!respuesta.ok || !data.success) {
                throw new Error(data.detail || "No se pudo crear el archivo.");
            }

            await cargarDirectorio(rutaActual);
            abrirArchivoTexto(data.path);
        } catch (error) {
            alert("Error: " + error.message);
        }
    }

    async function cargarPapelera() {
        const tbody = document.getElementById("explorer-table-body");
        const lblPath = document.getElementById("explorer-current-path");
        const btnUp = document.getElementById("btn-explorer-up");
        const tituloEl = document.getElementById("explorer-title");
        const subtituloEl = document.getElementById("explorer-subtitle");
        const breadcrumbEl = document.getElementById("explorer-breadcrumb-text");
        const toolbarSec = document.getElementById("explorer-toolbar-section");
        const metricsWrapper = document.getElementById("explorer-metrics-wrapper");

        if (!tbody) return;

        limpiarTodasLasBarrasFlotantes();
        modoPapelera = true;

        if (tituloEl) tituloEl.textContent = "Papelera de Reciclaje";
        if (subtituloEl) subtituloEl.textContent = "Elementos eliminados listos para ser restaurados o borrados definitivamente.";
        if (breadcrumbEl) breadcrumbEl.textContent = "Mantenimiento / Papelera";
        if (lblPath) lblPath.textContent = ".trash (Papelera)";
        if (btnUp) btnUp.style.display = "none";
        
        if (metricsWrapper) metricsWrapper.style.display = "none";
        if (toolbarSec) {
            toolbarSec.innerHTML = `
                <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                    <strong style="color: #d97706;">📁 Vista de Elementos Eliminados</strong>
                    <button type="button" id="btn-volver-explorador" class="button-primary" style="background-color: #4f46e5;">
                        ⬅ Volver al Explorador
                    </button>
                </div>
            `;
            document.getElementById("btn-volver-explorador").addEventListener("click", () => {
                limpiarTodasLasBarrasFlotantes();
                modoPapelera = false;
                if (tituloEl) tituloEl.textContent = "Explorador de Archivos y Entorno";
                if (subtituloEl) subtituloEl.textContent = "Audita la estructura de directorios del proyecto y vigila el consumo de almacenamiento en tiempo real.";
                if (breadcrumbEl) breadcrumbEl.textContent = "Mantenimiento / Explorador de Almacenamiento";
                if (metricsWrapper) metricsWrapper.style.display = "grid";
                
                if (toolbarSec) {
                    toolbarSec.innerHTML = `
                        <div class="explorer-path-wrapper">
                            <strong>Ruta actual:</strong>
                            <span id="explorer-current-path">.</span>
                        </div>
                        <div class="explorer-actions-wrapper" style="border-top: none; padding-top: 0; justify-content: space-between; display: flex; align-items: center; width: 100%; flex-wrap: wrap; gap: 10px;">
                            <div style="display: flex; gap: 10px; align-items: center;">
                                <button type="button" class="button-primary" id="btn-explorer-up" style="display: none;">
                                    ⬆ Carpeta Superior
                                </button>
                                <button type="button" id="btn-nueva-carpeta" style="background: #0284c7; color: #fff; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 600;">
                                    📁 Nueva Carpeta
                                </button>
                                <button type="button" id="btn-nuevo-archivo" style="background: #4f46e5; color: #fff; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 600;">
                                    📄 Nuevo Archivo
                                </button>
                                <label for="input-file-upload" style="background: #28a745; color: #fff; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; margin: 0;">
                                    📤 Subir
                                </label>
                                <input type="file" id="input-file-upload" style="display: none;" multiple>
                            </div>
                            <button type="button" id="btn-toggle-view" class="button-primary" style="background-color: #4f46e5;">
                                🔲 Cambiar a Cuadrícula
                            </button>
                        </div>
                    `;
                }
                inicializarExplorador();
                cargarDirectorio("");
            });
        }

        tbody.innerHTML = `<tr><td colspan="6" class="social-empty">Cargando papelera...</td></tr>`;

        try {
            const respuesta = await fetch("../includes/api_file_explorer.php?action=trash", {
                method: "GET",
                headers: {
                    "Accept": "application/json",
                    "Authorization": "Bearer " + (window.explorerAccessToken || "")
                },
                credentials: "same-origin"
            });

            const data = await respuesta.json();
            if (!respuesta.ok || data.success !== true) {
                throw new Error(data.detail || "No se pudo acceder a la papelera.");
            }

            cacheTrashItems = data.items || [];
            renderizarVistaPapelera();

        } catch (error) {
            console.error("Error en papelera:", error);
            tbody.innerHTML = `<tr><td colspan="6" class="social-empty" style="color: var(--danger-color, #dc3545);">${error.message}</td></tr>`;
        }
    }

    function renderizarVistaPapelera() {
        const tbody = document.getElementById("explorer-table-body");
        if (!tbody) return;

        tbody.innerHTML = "";

        if (cacheTrashItems.length === 0) {
            tbody.innerHTML = `<tr><td colspan="6" class="social-empty">La papelera está vacía. 🗑️✨</td></tr>`;
            actualizarBarraSeleccionTrash();
            return;
        }

        cacheTrashItems.forEach(item => {
            const tr = document.createElement("tr");
            const estaSeleccionado = elementosSeleccionadosTrash.has(item.full_trash_path);
            if (estaSeleccionado) tr.style.backgroundColor = "rgba(217, 119, 6, 0.08)";

            const tdCheck = document.createElement("td");
            tdCheck.style.textAlign = "center";
            const checkbox = document.createElement("input");
            checkbox.type = "checkbox";
            checkbox.checked = estaSeleccionado;
            checkbox.style.cursor = "pointer";
            
            checkbox.addEventListener("click", (e) => {
                e.stopPropagation();
                if (checkbox.checked) {
                    elementosSeleccionadosTrash.add(item.full_trash_path);
                } else {
                    elementosSeleccionadosTrash.delete(item.full_trash_path);
                }
                actualizarBarraSeleccionTrash();
                renderizarVistaPapelera();
            });
            tdCheck.appendChild(checkbox);

            const tdTipo = document.createElement("td");
            tdTipo.style.textAlign = "center";
            tdTipo.style.fontSize = "16px";
            tdTipo.textContent = item.is_dir ? "📁" : "📄";

            const tdNombre = document.createElement("td");
            const spanName = document.createElement("span");
            spanName.style.fontFamily = "monospace";
            spanName.style.color = "#d4d4d4";
            spanName.textContent = item.path; 
            tdNombre.appendChild(spanName);

            const tdTamano = document.createElement("td");
            tdTamano.textContent = item.is_dir ? "—" : formatearBytes(item.size);

            const tdModFinal = document.createElement("td");
            tdModFinal.textContent = formatearFecha(item.modified);

            const tdAcciones = document.createElement("td");
            tdAcciones.className = "acciones-cell";
            tdAcciones.innerHTML = `
                <div class="explorer-acciones-container">
                    <button type="button" class="btn-accion-table" id="btn-restaurar" style="background: #28a745; color: #fff; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 11px;" title="Restaurar a origen">🔄 Restaurar</button>
                    <button type="button" class="btn-accion-table" id="btn-borrar-def" style="background: #7f1d1d; color: #fca5a5; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 11px;" title="Borrar definitivo">❌ Eliminar</button>
                </div>
            `;

            tdAcciones.querySelector("#btn-restaurar").addEventListener("click", (e) => {
                e.stopPropagation();
                ejecutarRestauracion(item.path);
            });
            tdAcciones.querySelector("#btn-borrar-def").addEventListener("click", (e) => {
                e.stopPropagation();
                ejecutarEliminacionDefinitiva(item.full_trash_path);
            });

            tr.append(tdCheck, tdTipo, tdNombre, tdTamano, tdModFinal, tdAcciones);
            tbody.appendChild(tr);
        });
    }

    function actualizarBarraSeleccionTrash() {
        let barra = document.getElementById("batch-trash-action-bar");
        if (!barra) {
            const barraHTML = `
            <div id="batch-trash-action-bar" style="display: none; position: fixed; bottom: 25px; left: 350px; background: rgba(37, 37, 38, 0.95); backdrop-filter: blur(8px); color: #fff; padding: 8px 16px; border-radius: 25px; box-shadow: 0 6px 20px rgba(0,0,0,0.6); z-index: 9998; align-items: center; gap: 12px; border: 1px solid #d97706; font-family: monospace; font-size: 13px;">
                <span id="batch-trash-counter" style="color: #fbbf24; font-weight: bold;">0 seleccionados</span>
                <div style="height: 16px; width: 1px; background: #444;"></div>
                <div style="display: flex; gap: 8px;">
                    <button type="button" id="batch-trash-btn-delete" style="background: #7f1d1d; color: #fca5a5; border: 1px solid #ef4444; padding: 5px 10px; border-radius: 6px; cursor: pointer;" title="Eliminar definitivamente seleccionados">🗑️ Borrar Definitivo</button>
                </div>
            </div>`;
            document.body.insertAdjacentHTML("beforeend", barraHTML);

            document.getElementById("batch-trash-btn-delete").addEventListener("click", async () => {
                if (elementosSeleccionadosTrash.size === 0) return;
                if (!confirm(`¿Estás seguro de eliminar permanentemente los ${elementosSeleccionadosTrash.size} elementos seleccionados?`)) return;

                try {
                    const promesas = Array.from(elementosSeleccionadosTrash).map(fullPath => 
                        fetch("../includes/api_file_explorer.php?action=trash-delete", {
                            method: "DELETE",
                            headers: {
                                "Content-Type": "application/json",
                                "Authorization": "Bearer " + (window.explorerAccessToken || "")
                            },
                            body: JSON.stringify({ path: fullPath })
                        }).then(res => res.json())
                    );

                    await Promise.all(promesas);
                    elementosSeleccionadosTrash.clear();
                    actualizarBarraSeleccionTrash();
                    cargarPapelera();
                } catch (error) {
                    alert("Error al borrar en lote: " + error.message);
                }
            });
            barra = document.getElementById("batch-trash-action-bar");
        }

        const counter = document.getElementById("batch-trash-counter");
        if (elementosSeleccionadosTrash.size > 0) {
            counter.textContent = `${elementosSeleccionadosTrash.size} seleccionado(s)`;
            barra.style.display = "flex";
        } else {
            barra.style.display = "none";
        }
    }

    async function ejecutarRestauracion(trashPath) {
        try {
            const respuesta = await fetch("../includes/api_file_explorer.php?action=trash-restore", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Authorization": "Bearer " + (window.explorerAccessToken || "")
                },
                body: JSON.stringify({ trash_path: trashPath })
            });

            const data = await respuesta.json();
            if (!respuesta.ok || !data.success) {
                throw new Error(data.detail || "No se pudo restaurar el elemento.");
            }

            cargarPapelera();
        } catch (error) {
            alert("Error al restaurar: " + error.message);
        }
    }

    async function ejecutarEliminacionDefinitiva(fullTrashPath) {
        if (!confirm("¿Estás seguro de eliminar este elemento permanentemente? Esta acción no se puede deshacer.")) return;

        try {
            const respuesta = await fetch("../includes/api_file_explorer.php?action=trash-delete", {
                method: "DELETE",
                headers: {
                    "Content-Type": "application/json",
                    "Authorization": "Bearer " + (window.explorerAccessToken || "")
                },
                body: JSON.stringify({ path: fullTrashPath })
            });

            const data = await respuesta.json();
            if (!respuesta.ok || !data.success) {
                throw new Error(data.detail || "No se pudo eliminar definitivamente.");
            }

            cargarPapelera();
        } catch (error) {
            alert("Error al eliminar definitivamente: " + error.message);
        }
    }

    function iniciarPortapapeles(accion, path, nombre) {
        portapapeles.activo = accion;
        portapapeles.path = path;
        portapapeles.nombre = nombre;
        
        mostrarBarraPortapapelesFlotante();
        renderizarVista();
    }

    function mostrarBarraPortapapelesFlotante() {
        let barra = document.getElementById("clipboard-bar");
        if (!barra) {
            barra = document.createElement("div");
            barra.id = "clipboard-bar";
            barra.style.cssText = "position: fixed; bottom: 20px; right: 20px; background: #252526; color: #fff; padding: 12px 20px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.5); z-index: 10000; display: flex; align-items: center; gap: 15px; border: 1px solid #4f46e5; font-family: monospace; font-size: 13px;";
            document.body.appendChild(barra);
        }

        const accionTexto = portapapeles.activo === "copy" ? "Copiar" : "Mover";
        barra.innerHTML = `
            <span>📋 [${accionTexto}] <b>${portapapeles.nombre}</b> listo. Entra a destino y pega.</span>
            <button type="button" id="btn-pegar-aqui" style="background: #28a745; color: #fff; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-weight: bold;">Pegar Aquí</button>
            <button type="button" id="btn-cancelar-clipboard" style="background: #dc3545; color: #fff; border: none; padding: 6px 10px; border-radius: 4px; cursor: pointer;">✕</button>
        `;

        document.getElementById("btn-pegar-aqui").addEventListener("click", ejecutarPegado);
        document.getElementById("btn-cancelar-clipboard").addEventListener("click", cancelarPortapapeles);
    }

    function cancelarPortapapeles() {
        portapapeles = { activo: null, path: "", nombre: "" };
        const barra = document.getElementById("clipboard-bar");
        if (barra) barra.remove();
        renderizarVista();
    }

    async function ejecutarPegado() {
        if (!portapapeles.activo) return;

        const listaPaths = portapapeles.pathsMultiples && portapapeles.pathsMultiples.length > 0 
            ? portapapeles.pathsMultiples 
            : [portapapeles.path];

        const endpoint = portapapeles.activo === "copy" ? "copy" : "move";

        try {
            const promesas = listaPaths.map(sourcePath => 
                fetch(`../includes/api_file_explorer.php?action=${endpoint}`, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Authorization": "Bearer " + (window.explorerAccessToken || "")
                    },
                    body: JSON.stringify({
                        source_path: sourcePath,
                        target_path: rutaActual === "" ? "." : rutaActual
                    })
                }).then(res => res.json())
            );

            await Promise.all(promesas);

            cancelarPortapapeles();
            cargarDirectorio(rutaActual);
        } catch (error) {
            alert("Error en operación por lote: " + error.message);
        }
    }

    async function eliminarElemento(path, nombre) {
        if (!confirm(`¿Estás seguro de eliminar "${nombre}"?`)) return;

        try {
            const respuesta = await fetch("../includes/api_file_explorer.php?action=delete", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Authorization": "Bearer " + (window.explorerAccessToken || "")
                },
                body: JSON.stringify({ path: path })
            });

            const data = await respuesta.json();
            if (!respuesta.ok || !data.success) {
                throw new Error(data.detail || "No se pudo eliminar el elemento.");
            }

            cargarDirectorio(rutaActual);
        } catch (error) {
            alert("Error: " + error.message);
        }
    }

    async function cargarDirectorio(subruta = "") {
        const tbody = document.getElementById("explorer-table-body");
        const lblPath = document.getElementById("explorer-current-path");
        const btnUp = document.getElementById("btn-explorer-up");

        if (!tbody) return;

        tbody.innerHTML = `<tr><td colspan="6" class="social-empty">Leyendo directorio...</td></tr>`;

        try {
            const url = `../includes/api_file_explorer.php?action=explore${subruta ? "&path=" + encodeURIComponent(subruta) : ""}`;
            
            const respuesta = await fetch(url, {
                method: "GET",
                headers: {
                    "Accept": "application/json",
                    "Authorization": "Bearer " + (window.explorerAccessToken || "")
                },
                credentials: "same-origin"
            });

            const data = await respuesta.json();

            if (!respuesta.ok || data.success !== true) {
                throw new Error(data.detail || "No se pudo acceder al directorio.");
            }

            rutaActual = data.current_path || ".";
            if (lblPath) lblPath.textContent = rutaActual;

            if (btnUp) {
                if (rutaActual !== "." && rutaActual !== "") {
                    btnUp.style.display = "inline-flex";
                } else {
                    btnUp.style.display = "none";
                }
            }

            if (data.storage) {
                const elTotal = document.getElementById("storage-total");
                const elUsed = document.getElementById("storage-used");
                const elFree = document.getElementById("storage-free");

                if (elTotal) elTotal.textContent = formatearBytes(data.storage.total);
                if (elUsed) elUsed.textContent = formatearBytes(data.storage.used);
                if (elFree) elFree.textContent = formatearBytes(data.storage.free);
            }

            cacheItems = data.items || [];
            cacheItems.sort((a, b) => {
                if (a.is_dir === b.is_dir) {
                    return a.name.localeCompare(b.name);
                }
                return a.is_dir ? -1 : 1;
            });

            elementosSeleccionados.clear();
            actualizarBarraSeleccion();

            renderizarVista();

        } catch (error) {
            console.error("Error en explorador:", error);
            tbody.innerHTML = `<tr><td colspan="6" class="social-empty" style="color: var(--danger-color, #dc3545);">${error.message || "Error al conectar con el servidor."}</td></tr>`;
        }
    }

    function inicializarExplorador(contenedor) {
        const doc = contenedor || document;
        const btnUp = doc.querySelector("#btn-explorer-up");
        const btnToggle = doc.querySelector("#btn-toggle-view");

        if (btnUp && btnUp.dataset.listener !== "true") {
            btnUp.dataset.listener = "true";
            btnUp.addEventListener("click", () => {
                const partes = rutaActual.split("/");
                partes.pop();
                const nuevaRuta = partes.join("/");
                cargarDirectorio(nuevaRuta === "" ? "." : nuevaRuta);
            });
        }

        if (btnToggle && btnToggle.dataset.listener !== "true") {
            btnToggle.dataset.listener = "true";
            btnToggle.addEventListener("click", () => {
                vistaCuadricula = !vistaCuadricula;
                renderizarVista();
            });
        }

        cargarDirectorio("");

        const btnNuevaCarpeta = doc.querySelector("#btn-nueva-carpeta");
        if (btnNuevaCarpeta && btnNuevaCarpeta.dataset.listener !== "true") {
            btnNuevaCarpeta.dataset.listener = "true";
            btnNuevaCarpeta.addEventListener("click", iniciarCreacionCarpeta);
        }

        const btnNuevoArchivo = doc.querySelector("#btn-nuevo-archivo");
        if (btnNuevoArchivo && btnNuevoArchivo.dataset.listener !== "true") {
            btnNuevoArchivo.dataset.listener = "true";
            btnNuevoArchivo.addEventListener("click", iniciarCreacionArchivo);
        }

        const inputFile = doc.querySelector("#input-file-upload");
        if (inputFile && inputFile.dataset.listener !== "true") {
            inputFile.dataset.listener = "true";
            inputFile.addEventListener("change", (e) => {
                const files = e.target.files;
                if (files && files.length > 0) {
                    subirArchivosAlServidor(files);
                }
                inputFile.value = "";
            });
        }

        inicializarDragAndDrop(doc);

        const btnToggleTrash = doc.querySelector("#btn-toggle-trash");
        if (btnToggleTrash && btnToggleTrash.dataset.listener !== "true") {
            btnToggleTrash.dataset.listener = "true";
            btnToggleTrash.addEventListener("click", () => {
                cargarPapelera();
            });
        }
    }

    window.inicializarExplorador = inicializarExplorador;
    window.inicializar = inicializarExplorador;

})();