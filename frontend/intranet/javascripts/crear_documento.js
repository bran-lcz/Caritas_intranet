/* ============================================================
   CÁRITAS 2.0 — CREAR DOCUMENTO PDF (FINANZAS Y RRHH)
============================================================ */

(function () {
    "use strict";

    function notificarLocal(tipo, titulo, mensaje) {
        if (typeof window.mostrarNotificacion === "function") {
            window.mostrarNotificacion(tipo, titulo, mensaje);
        } else {
            console[tipo === "error" ? "error" : "log"](`${titulo}: ${mensaje}`);
        }
    }

    function adaptarFormularioPorTipo(docType, contenedor) {
        const grpAmount = contenedor.querySelector("#grp-amount");
        const grpDateStart = contenedor.querySelector("#grp-date-start");
        const grpDateEnd = contenedor.querySelector("#grp-date-end");
        const secPagoProveedor = contenedor.querySelector("#sec-pago-proveedor");
        const secHonorarios = contenedor.querySelector("#sec-honorarios");
        const grpRrhhExtra = contenedor.querySelector("#grp-rrhh-extra");
        const secBanco = contenedor.querySelector("#sec-banco");

        // Ocultar todo por defecto
        if (grpAmount) grpAmount.style.display = "none";
        if (grpDateStart) grpDateStart.style.display = "none";
        if (grpDateEnd) grpDateEnd.style.display = "none";
        if (secPagoProveedor) secPagoProveedor.style.display = "none";
        if (secHonorarios) secHonorarios.style.display = "none";
        if (grpRrhhExtra) grpRrhhExtra.style.display = "none";
        if (secBanco) secBanco.style.display = "none";

        // Mostrar según el trámite seleccionado
        switch (docType) {
            case "solicitud_pago":
                if (secPagoProveedor) secPagoProveedor.style.display = "block";
                if (grpAmount) grpAmount.style.display = "block";
                if (secBanco) secBanco.style.display = "block";
                break;

            case "solicitud_honorarios":
                if (secHonorarios) secHonorarios.style.display = "block";
                if (secBanco) secBanco.style.display = "block";
                break;

            case "reembolso":
            case "fondo_rendir":
                if (grpAmount) grpAmount.style.display = "block";
                if (secBanco) secBanco.style.display = "block";
                break;

            case "solicitud_vacaciones":
            case "permiso_goce":
            case "permiso_sin_goce":
                if (grpDateStart) grpDateStart.style.display = "block";
                if (grpDateEnd) grpDateEnd.style.display = "block";
                if (docType === "solicitud_vacaciones" && grpRrhhExtra) {
                    grpRrhhExtra.style.display = "block";
                }
                break;

            case "solicitud_prestamo":
                if (grpAmount) grpAmount.style.display = "block";
                if (grpRrhhExtra) grpRrhhExtra.style.display = "block";
                break;

            case "cert_antiguedad":
                if (grpRrhhExtra) grpRrhhExtra.style.display = "block";
                break;
        }
    }

    async function descargarDocumentoDirecto(docId, docType) {
        try {
            const urlDescarga = `../includes/api_proxy_finanzas.php?action=descargar&id=${docId}`;
            
            const respuesta = await fetch(urlDescarga, {
                method: "GET",
                credentials: "same-origin"
            });

            if (!respuesta.ok) throw new Error("No se pudo descargar el archivo.");

            const blob = await respuesta.blob();
            const blobUrl = window.URL.createObjectURL(blob);
            
            const tipoFormateado = docType ? docType.toUpperCase() : "DOCUMENTO";
            const nombreAmigable = `${tipoFormateado}_FIN-${docId}.pdf`;

            const link = document.createElement("a");
            link.href = blobUrl;
            link.download = nombreAmigable;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            window.URL.revokeObjectURL(blobUrl);

        } catch (error) {
            console.error("Error en la descarga interna:", error);
            // Alternativa de respaldo segura si falla el blob
            window.open(`${window.apiBaseUrl}/api/finanzas/documentos/${docId}/descargar`, "_blank");
        }
    }

    function inicializarCrearDocumento(contenedor) {
        const doc = contenedor || document;
        const formulario = doc.querySelector("#crear-documento-form");

        if (!formulario || formulario.dataset.jsInicializado === "true") {
            return;
        }

        formulario.dataset.jsInicializado = "true";

        const selectorTipo = formulario.querySelector("#document_type");
        const botonEnviar = formulario.querySelector("#btn-crear-doc-submit");
        const pagina = formulario.closest(".document-create-page") || formulario.closest(".courses-create-page");

        if (selectorTipo) {
            adaptarFormularioPorTipo(selectorTipo.value, doc);
            selectorTipo.addEventListener("change", function () {
                adaptarFormularioPorTipo(this.value, doc);
            });
        }

        if (!botonEnviar) return;

        formulario.addEventListener("submit", async function (evento) {
            evento.preventDefault();

            if (!formulario.reportValidity()) {
                return;
            }

            const textoOriginal = botonEnviar.textContent;
            botonEnviar.disabled = true;
            botonEnviar.textContent = "Generando PDF seguro...";

            if (pagina) {
                pagina.classList.add("processing");
            }

            try {
                const docType = selectorTipo ? selectorTipo.value : "solicitud_pago";
                
                const payload = {
                    document_type: docType,
                    applicant_name: formulario.querySelector("#applicant_name")?.value.trim() || "",
                    applicant_rut: formulario.querySelector("#applicant_rut")?.value.trim() || "",
                    applicant_charge: formulario.querySelector("#applicant_charge")?.value.trim() || "",
                    applicant_house: formulario.querySelector("#applicant_house")?.value.trim() || "",
                    document_date: formulario.querySelector("#document_date")?.value || "",
                    presentation_date: formulario.querySelector("#presentation_date")?.value || "",
                    
                    budget_number: formulario.querySelector("#budget_number")?.value.trim() || "",
                    rut_proveedor: formulario.querySelector("#rut_proveedor")?.value.trim() || "",
                    provider: formulario.querySelector("#provider")?.value.trim() || "",
                    account_to_charge: formulario.querySelector("#account_to_charge")?.value.trim() || "",
                    
                    mes_pago: formulario.querySelector("#mes_pago")?.value.trim() || "",
                    profession: formulario.querySelector("#profession")?.value.trim() || "",
                    n_boleta: formulario.querySelector("#n_boleta")?.value.trim() || "",
                    monto_mensual_bruto: parseFloat(formulario.querySelector("#monto_mensual_bruto")?.value) || 0,
                    
                    amount: parseFloat(formulario.querySelector("#amount")?.value) || 0,
                    reason: formulario.querySelector("#reason")?.value.trim() || "",
                    date_start: formulario.querySelector("#date_start")?.value || "",
                    date_end: formulario.querySelector("#date_end")?.value || "",
                    
                    contract_type: formulario.querySelector("#contract_type")?.value || "",
                    start_work_date: formulario.querySelector("#start_work_date")?.value || "",
                    vacation_balance: parseInt(formulario.querySelector("#vacation_balance")?.value) || 0,
                    loan_installments: parseInt(formulario.querySelector("#loan_installments")?.value) || 1,
                    
                    bank_name: formulario.querySelector("#bank_name")?.value.trim() || "",
                    account_type: formulario.querySelector("#account_type")?.value.trim() || "",
                    account_number: formulario.querySelector("#account_number")?.value.trim() || ""
                };

                const respuesta = await fetch("../includes/api_proxy_finanzas.php", {
                    method: "POST",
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
                    throw new Error("El servidor devolvió una respuesta inesperada.");
                }

                if (!respuesta.ok || resultado.success !== true) {
                    throw new Error(resultado.detail || resultado.message || "No se pudo generar el documento PDF.");
                }

                const docId = resultado.document.id;

                notificarLocal(
                    "success",
                    "Documento PDF generado",
                    "El comprobante se generó y guardó correctamente."
                );

                // Descarga limpia sin abrir pestañas externas
                await descargarDocumentoDirecto(docId, docType);

                setTimeout(function () {
                    if (typeof window.cargarVistaIntranet === "function") {
                        window.cargarVistaIntranet("finanzas");
                    } else {
                        window.location.href = "intranet.php?vista=finanzas";
                    }
                }, 800);

            } catch (error) {
                console.error("Error al emitir el documento:", error);
                notificarLocal(
                    "error",
                    "Error de Emisión",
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

    window.inicializarCrearDocumento = inicializarCrearDocumento;

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", function () {
            inicializarCrearDocumento(document);
        });
    } else {
        inicializarCrearDocumento(document);
    }
})();