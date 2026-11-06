/* ============================================================
   CÁRITAS 2.0 — INICIO.JS / DASHBOARD (CORREGIDO SPA Y DOM)
   ============================================================ */

(function () {
    "use strict";

    /* ========================================================
       VARIABLES GENERALES
    ======================================================== */

    let chartCatastroInstance = null;
    let chartBeneficiariosInstance = null;
    let chartInventarioInstance = null;

    let dashboardRequestController = null;

    /* ========================================================
       NOTIFICACIONES
    ======================================================== */

    function notificar(tipo, titulo, mensaje) {
        if (typeof window.mostrarNotificacion === "function") {
            window.mostrarNotificacion(tipo, titulo, mensaje);
        } else {
            console[tipo === "error" ? "error" : "log"](
                `${titulo}: ${mensaje}`
            );
        }
    }

    /* ========================================================
       UTILIDADES
    ======================================================== */

    function obtenerNumero(valor) {
        const numero = Number(valor);
        return Number.isFinite(numero) ? numero : 0;
    }

    function establecerTexto(elemento, valor) {
        if (!elemento) return;
        elemento.textContent = obtenerNumero(valor).toLocaleString("es-CL");
    }

    function establecerEstadoCarga(doc, cargando) {
        const boton = doc.querySelector("#btn-refresh-metrics");
        if (!boton) return;

        boton.disabled = cargando;
        boton.style.opacity = cargando ? "0.65" : "1";
        boton.style.cursor = cargando ? "wait" : "pointer";
    }

    function establecerMetricasIniciales(doc) {
        const elementos = [
            "#metric-total-users",
            "#metric-active-courses",
            "#metric-total-documents",
            "#metric-total-products"
        ];

        elementos.forEach(selector => {
            const elemento = doc.querySelector(selector);
            if (elemento) {
                elemento.textContent = "—";
            }
        });
    }

    /* ========================================================
       RENDERIZAR O ACTUALIZAR GRÁFICOS CHART.JS
    ======================================================== */

    function actualizarGraficos(eq, ben, inv) {
        const safeEq = eq || {};
        const safeBen = ben || {};
        const safeInv = inv || {};

        const prioridades = safeBen.priorities || {};
        const movements = safeInv.movements || {};

        if (typeof window.Chart !== "function") {
            console.error("Dashboard: Chart.js no está disponible.");
            return;
        }

        /* ====================================================
           1. GRÁFICO CATASTRO TÉCNICO
        ==================================================== */
        const ctxCatastro = document.getElementById("chartCatastro");
        if (ctxCatastro) {
            const catastroData = [
                obtenerNumero(safeEq.computers?.total),
                obtenerNumero(safeEq.printers?.total),
                obtenerNumero(safeEq.screens?.total),
                obtenerNumero(safeEq.phones?.total),
                obtenerNumero(safeEq.surveillance?.total),
                obtenerNumero(safeEq.accessories?.total)
            ];

            if (chartCatastroInstance) {
                chartCatastroInstance.destroy();
                chartCatastroInstance = null;
            }

            chartCatastroInstance = new window.Chart(ctxCatastro, {
                type: "doughnut",
                data: {
                    labels: ["Computadoras", "Impresoras", "Pantallas", "Teléfonos", "Videovigilancia", "Accesorios"],
                    datasets: [{
                        data: catastroData,
                        backgroundColor: ["#1D2442", "#28a745", "#17a2b8", "#ffc107", "#dc3545", "#6c757d"],
                        borderWidth: 2,
                        hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: "bottom", labels: { boxWidth: 12, padding: 15, font: { size: 11 } } } }
                }
            });
        }

        /* ====================================================
           2. GRÁFICO DE ATENCIÓN SOCIAL
        ==================================================== */
        const ctxBeneficiarios = document.getElementById("chartBeneficiarios");
        if (ctxBeneficiarios) {
            const benefData = [
                obtenerNumero(prioridades.low),
                obtenerNumero(prioridades.normal),
                obtenerNumero(prioridades.high),
                obtenerNumero(prioridades.urgent)
            ];

            if (chartBeneficiariosInstance) {
                chartBeneficiariosInstance.destroy();
                chartBeneficiariosInstance = null;
            }

            chartBeneficiariosInstance = new window.Chart(ctxBeneficiarios, {
                type: "doughnut",
                data: {
                    labels: ["Prioridad Baja", "Prioridad Normal", "Prioridad Alta", "Prioridad Urgente"],
                    datasets: [{
                        data: benefData,
                        backgroundColor: ["#28a745", "#007bff", "#fd7e14", "#dc3545"],
                        borderWidth: 2,
                        hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: "bottom", labels: { boxWidth: 12, padding: 15, font: { size: 11 } } } }
                }
            });
        }

        /* ====================================================
           3. GRÁFICO DE INVENTARIO (BARRAS)
        ==================================================== */
        const ctxInventario = document.getElementById("chartInventario");
        if (ctxInventario) {
            const inventarioData = [
                obtenerNumero(movements.entries),
                obtenerNumero(movements.exits)
            ];

            if (chartInventarioInstance) {
                chartInventarioInstance.destroy();
                chartInventarioInstance = null;
            }

            chartInventarioInstance = new window.Chart(ctxInventario, {
                type: "bar",
                data: {
                    labels: ["Entradas", "Salidas"],
                    datasets: [{
                        label: "Movimientos",
                        data: inventarioData,
                        backgroundColor: ["#28a745", "#dc3545"],
                        borderWidth: 1,
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: {
                            beginAtZero: true,
                            suggestedMax: 5,
                            ticks: { precision: 0 }
                        }
                    }
                }
            });
        }
    }

    /* ========================================================
       CARGAR MÉTRICAS DESDE EL PROXY PHP
    ======================================================== */

    async function cargarMetricasDashboard(contenedor) {
        const doc = contenedor || document;

        const selectSede = doc.querySelector("#dashboard-filter-house");
        const sedeSeleccionada = selectSede ? selectSede.value.trim() : "";

        const elUsers = doc.querySelector("#metric-total-users");
        const elCourses = doc.querySelector("#metric-active-courses");
        const elDocs = doc.querySelector("#metric-total-documents");
        const elProducts = doc.querySelector("#metric-total-products");

        if (dashboardRequestController) {
            dashboardRequestController.abort();
        }

        dashboardRequestController = new AbortController();
        const controller = dashboardRequestController;

        establecerEstadoCarga(doc, true);

        try {
            const url = new URL("../includes/api_proxy_dashboard.php", window.location.href);
            if (sedeSeleccionada !== "") {
                url.searchParams.set("house", sedeSeleccionada);
            }

            const respuesta = await fetch(url.toString(), {
                method: "GET",
                headers: { "Accept": "application/json" },
                credentials: "same-origin",
                cache: "no-store",
                signal: controller.signal
            });

            const textoRespuesta = await respuesta.text();
            let data;

            try {
                data = JSON.parse(textoRespuesta);
            } catch (error) {
                console.error("Respuesta cruda del servidor (no es JSON válido):", textoRespuesta);
                throw new Error("El servidor devolvió una respuesta inválida.");
            }

            if (!respuesta.ok || data.success !== true) {
                if (respuesta.status === 401) {
                    throw new Error("Tu sesión no es válida. Inicia sesión nuevamente.");
                }
                if (respuesta.status === 403) {
                    throw new Error("No tienes permiso para consultar esta sede.");
                }
                throw new Error(data.detail || "No se pudieron obtener las métricas.");
            }

            const m = data.metrics || {};
            const usersData = m.users || {};
            const trainingData = m.training || {};
            const docsData = m.documents || {};
            const invData = m.inventory || {};
            const eq = m.equipment || {};
            const ben = m.beneficiaries || {};

            establecerTexto(elUsers, usersData.total);
            establecerTexto(elCourses, trainingData.active_courses);
            establecerTexto(elDocs, docsData.total);
            establecerTexto(elProducts, invData.total_products);

            // Actualizar gráficos usando globalmente el DOM
            actualizarGraficos(eq, ben, invData);

        } catch (error) {
            if (error.name === "AbortError") return;

            console.error("Error al cargar métricas del Dashboard:", error);
            notificar("error", "Aviso del Sistema", error.message || "No se pudieron sincronizar las métricas.");
        } finally {
            if (dashboardRequestController === controller) {
                dashboardRequestController = null;
                establecerEstadoCarga(doc, false);
            }
        }
    }

    /* ========================================================
       INICIALIZAR DASHBOARD
    ======================================================== */

    function inicializarDashboard(contenedor) {
        const doc = contenedor || document;

        establecerMetricasIniciales(doc);
        cargarMetricasDashboard(doc);

        const btnRefresh = doc.querySelector("#btn-refresh-metrics");
        if (btnRefresh && btnRefresh.dataset.listener !== "true") {
            btnRefresh.dataset.listener = "true";
            btnRefresh.addEventListener("click", function () {
                notificar("success", "Actualizando", "Sincronizando métricas y gráficos...");
                cargarMetricasDashboard(doc);
            });
        }

        const selectSede = doc.querySelector("#dashboard-filter-house");
        if (selectSede && selectSede.dataset.listener !== "true") {
            selectSede.dataset.listener = "true";
            selectSede.addEventListener("change", function () {
                cargarMetricasDashboard(doc);
            });
        }
    }

    window.inicializarDashboard = inicializarDashboard;

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", function () {
            inicializarDashboard(document);
        });
    } else {
        inicializarDashboard(document);
    }

})();