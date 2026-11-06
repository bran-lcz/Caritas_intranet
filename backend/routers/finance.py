# ===========================================
# FINANZAS — ROUTER DE DOCUMENTOS PDF
# ===========================================

import hashlib
import os
import uuid

from datetime import datetime, timezone
from io import BytesIO
from pathlib import Path
from xml.sax.saxutils import escape

from fastapi import APIRouter, Depends, HTTPException, status
from fastapi.responses import FileResponse
from pydantic import BaseModel, Field
from reportlab.lib import colors
from reportlab.lib.enums import TA_CENTER, TA_LEFT
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
from reportlab.lib.units import mm
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, KeepTogether, Image

from security.dependencies import get_current_user
from table_data.finance import (
    create_generated_document,
    get_documents_by_user,
    get_document_by_id_for_user,
)


router = APIRouter(
    prefix="/api/finanzas",
    tags=["Finanzas"],
)


# ===========================================
# ALMACENAMIENTO PRIVADO
# ===========================================

BACKEND_DIR = Path(__file__).resolve().parent.parent

PRIVATE_DOCUMENTS_DIR = (
    BACKEND_DIR / "private_documents" / "finanzas"
).resolve()

# ===========================================
# RUTA DEL LOGOTIPO INSTITUCIONAL (ROBUSTA)
# ===========================================

# Probamos múltiples ubicaciones posibles para asegurar que siempre lo encuentre
posibles_rutas_logo = [
    BACKEND_DIR.parent / "frontend" / "img" / "logo_caritas.png",
    Path("frontend/img/logo_caritas.png"),
    Path("../frontend/img/logo_caritas.png"),
    BACKEND_DIR / "frontend" / "img" / "logo_caritas.png"
]

LOGO_PATH = None
for ruta in posibles_rutas_logo:
    resolved_ruta = ruta.resolve()
    if resolved_ruta.is_file():
        LOGO_PATH = resolved_ruta
        break

# if LOGO_PATH:
#     print(f"¡Logo encontrado exitosamente en: {LOGO_PATH}")
# else:
#     print("⚠️ ADVERTENCIA: No se pudo encontrar el archivo logo_caritas.png en ninguna ruta.")

def prepare_storage():
    PRIVATE_DOCUMENTS_DIR.mkdir(
        parents=True,
        exist_ok=True,
    )


def get_safe_document_path(storage_path):
    """
    Solo permite rutas relativas dentro del directorio
    privado de Finanzas.
    """
    relative_path = Path(storage_path)

    if relative_path.is_absolute():
        raise HTTPException(
            status_code=500,
            detail="La ruta del documento no es válida.",
        )

    if ".." in relative_path.parts:
        raise HTTPException(
            status_code=500,
            detail="La ruta del documento no es válida.",
        )

    base_dir = PRIVATE_DOCUMENTS_DIR.resolve()
    document_path = (base_dir / relative_path).resolve()

    if not document_path.is_relative_to(base_dir):
        raise HTTPException(
            status_code=500,
            detail="La ruta del documento no es válida.",
        )

    return document_path


# ===========================================
# MODELO DE DATOS PARA CREACIÓN DE DOCUMENTOS
# ===========================================

from pydantic import BaseModel, Field

class DocumentCreationData(BaseModel):
    document_type: str = Field(min_length=2, max_length=50)
    document_date: str = Field(min_length=2, max_length=50)
    presentation_date: str = Field(min_length=2, max_length=50)
    
    # 1. Datos Generales / Solicitante (Comunes para Reembolsos y Solicitudes)
    applicant_name: str | None = Field(default="", max_length=150)
    applicant_rut: str | None = Field(default="", max_length=50)
    applicant_charge: str | None = Field(default="", max_length=150)
    applicant_house: str | None = Field(default="", max_length=150)
    
    # 2. Campos específicos para Solicitud de Pago / Proveedores
    budget_number: str | None = Field(default="", max_length=50)
    rut_proveedor: str | None = Field(default="", max_length=50)
    responsible: str | None = Field(default="", max_length=150)
    provider: str | None = Field(default="", max_length=150)
    account_to_charge: str | None = Field(default="", max_length=100)
    intervention_area: str | None = Field(default="", max_length=150)
    dependency: str | None = Field(default="", max_length=150)
    contact: str | None = Field(default="", max_length=150)
    
    # 3. Detalle del pedido / Gasto
    service_description: str | None = Field(default="", max_length=1000)
    total_amount_contracted: float | None = Field(default=0.0)
    payment_date: str | None = Field(default="", max_length=50)
    paid_amount: float | None = Field(default=0.0)
    pending_balance: float | None = Field(default=0.0)
    payment_status: str | None = Field(default="PENDIENTE", max_length=50)
    
    # 4. Pago final, Recepción conforme y Observaciones
    is_final_payment: str | None = Field(default="No", max_length=10)
    has_reception_conforme: str | None = Field(default="No", max_length=10)
    service_observations: str | None = Field(default="", max_length=1000)
    
    # 5. Específico para Honorarios
    mes_pago: str | None = Field(default="", max_length=50)
    profession: str | None = Field(default="", max_length=100)
    program_name: str | None = Field(default="", max_length=100)
    budget_item: str | None = Field(default="", max_length=100)
    n_boleta: str | None = Field(default="", max_length=50)
    dias_mes: int | None = Field(default=30)
    dias_trabajados: int | None = Field(default=30)
    monto_mensual_bruto: float | None = Field(default=0.0)
    valor_dia: float | None = Field(default=0.0)
    descuento_inasistencia: float | None = Field(default=0.0)
    reemplazos: str | None = Field(default="", max_length=100)
    valor_reemplazo: float | None = Field(default=0.0)
    monto_reemplazo: float | None = Field(default=0.0)
    monto_honorarios: float | None = Field(default=0.0)
    descuento_adelanto: float | None = Field(default=0.0)
    total_pagar_liquido: float | None = Field(default=0.0)

    # 6. Datos Bancarios (Común en Reembolsos y Solicitudes)
    bank_name: str | None = Field(default="", max_length=100)
    account_type: str | None = Field(default="", max_length=50)
    account_number: str | None = Field(default="", max_length=50)
    account_holder_name: str | None = Field(default="", max_length=150)
    account_holder_rut: str | None = Field(default="", max_length=50)
    account_holder_email: str | None = Field(default="", max_length=150)
    
    # 7. Específicos para Recursos Humanos (RRHH)
    contract_type: str | None = Field(default="", max_length=50)       # Indefinido, Plazo Fijo, Obra o Faena
    start_work_date: str | None = Field(default="", max_length=50)   # Fecha de inicio de labores (Antigüedad)
    vacation_balance: int | None = Field(default=0)                    # Días de saldo disponibles (Vacaciones)
    loan_installments: int | None = Field(default=1)                   # Cuotas de devolución (Préstamos/Anticipos)

    # 8. Compatibilidad con campos generales anteriores
    recipient: str | None = Field(default=None, max_length=150)
    amount: float | None = Field(default=0.0)
    reason: str = Field(min_length=2, max_length=1000)
    date_start: str | None = Field(default=None, max_length=50)
    date_end: str | None = Field(default=None, max_length=50)


# ===========================================
# GENERACIÓN DINÁMICA DEL PDF
# ===========================================

# ===========================================
# GENERACIÓN DINÁMICA DEL PDF
# ===========================================

def generate_official_document_pdf(
    document_id: str,
    user_id: int,
    document_type: str,
    document_date: str,
    presentation_date: str,
    applicant_name: str = "Rossemary Ayala",
    applicant_rut: str = "25822166-4",
    applicant_charge: str = "Oficina Pastoral de Movilidad Humana",
    applicant_house: str = "Casa Esperanza",
    budget_number: str = "",
    rut_proveedor: str = "",
    provider: str = "",
    account_to_charge: str = "",
    mes_pago: str = "",
    profession: str = "",
    n_boleta: str = "",
    monto_mensual_bruto: float = 0.0,
    amount: float = 0.0,
    reason: str = "",
    date_start: str = "",
    date_end: str = "",
    contract_type: str = "",
    start_work_date: str = "",
    vacation_balance: int = 0,
    loan_installments: int = 1,
    bank_name: str = "",
    account_type: str = "",
    account_number: str = "",
    # Datos institucionales de la empresa
    company_name: str = "Fundación Casa Cáritas",
    company_rut: str = "65.179.155-3",
    approver_name: str = "Administración Cáritas",
    approver_charge: str = "Dirección / Finanzas",
    approver_rut: str = "65.179.155-3",
) -> bytes:
    buffer = BytesIO()

    # Documento A4 con márgenes de 18mm
    document = SimpleDocTemplate(
        buffer,
        pagesize=A4,
        rightMargin=18 * mm,
        leftMargin=18 * mm,
        topMargin=18 * mm,
        bottomMargin=18 * mm,
        title="Comprobante Institucional",
        author="Cáritas 2.0",
    )

    styles = getSampleStyleSheet()

    title_text = "CÁRITAS 2.0"
    subtitles_map = {
        "solicitud_pago": "SOLICITUD DE PAGO / PROVEEDORES",
        "solicitud_honorarios": "SOLICITUD DE PAGO DE HONORARIOS",
        "reembolso": "SOLICITUD DE REEMBOLSO DE GASTOS",
        "fondo_rendir": "RENDICIÓN DE FONDOS POR RENDIR",
        "cert_antiguedad": "CERTIFICADO DE ANTIGÜEDAD LABORAL",
        "solicitud_vacaciones": "SOLICITUD DE VACACIONES",
        "solicitud_prestamo": "SOLICITUD DE PRÉSTAMO / ANTICIPO",
        "permiso_goce": "SOLICITUD DE PERMISO ADMINISTRATIVA",
        "permiso_sin_goce": "SOLICITUD DE PERMISO SIN GOCE DE SUELDO",
    }
    subtitle_text = subtitles_map.get(document_type, "SOLICITUD / TRÁMITE ADMINISTRATIVO")

    style_title = ParagraphStyle(
        "CaritasTitle",
        parent=styles["Title"],
        fontName="Helvetica-Bold",
        fontSize=18,
        leading=22,
        alignment=TA_CENTER,
        textColor=colors.HexColor("#262E53"),
        spaceAfter=4,
    )

    style_subtitle = ParagraphStyle(
        "CaritasSubTitle",
        parent=styles["Normal"],
        fontName="Helvetica-Bold",
        fontSize=11,
        leading=15,
        alignment=TA_CENTER,
        textColor=colors.HexColor("#555555"),
        spaceAfter=12,
    )

    style_section_h3 = ParagraphStyle(
        "CaritasSectionH3",
        parent=styles["Normal"],
        fontName="Helvetica-Bold",
        fontSize=11,
        leading=14,
        textColor=colors.HexColor("#262E53"),
        spaceBefore=10,
        spaceAfter=4,
    )

    style_cell_label = ParagraphStyle(
        "CellLabel",
        parent=styles["Normal"],
        fontName="Helvetica-Bold",
        fontSize=9,
        leading=12,
        textColor=colors.HexColor("#262E53"),
    )

    style_cell_val = ParagraphStyle(
        "CellVal",
        parent=styles["Normal"],
        fontName="Helvetica",
        fontSize=9,
        leading=12,
        textColor=colors.HexColor("#333333"),
    )

    style_signature_title = ParagraphStyle(
        "SigTitle",
        parent=styles["Normal"],
        fontName="Helvetica-Bold",
        fontSize=9,
        leading=12,
        alignment=TA_CENTER,
        textColor=colors.HexColor("#262E53"),
    )

    style_signature_text = ParagraphStyle(
        "SigText",
        parent=styles["Normal"],
        fontName="Helvetica",
        fontSize=8,
        leading=11,
        alignment=TA_CENTER,
        textColor=colors.HexColor("#444444"),
    )

    story = []

    # 1. ENCABEZADO CON LOGOTIPO
    if LOGO_PATH and LOGO_PATH.is_file():
        try:
            logo = Image(str(LOGO_PATH), width=43.4 * mm, height=13.5 * mm)
            logo.hAlign = 'LEFT'
            story.append(logo)
            story.append(Spacer(1, 6))
        except Exception as e:
            print("Error al incrustar el logo en el PDF:", e)

    story.append(Paragraph(title_text, style_title))
    story.append(Paragraph(subtitle_text, style_subtitle))

    # =========================================================
    # SECCIÓN 1: DATOS GENERALES / FOLIO
    # =========================================================
    story.append(Paragraph("Datos Generales del Trámite", style_section_h3))
    
    tabla_folio = [
        [Paragraph("N° Folio Documento", style_cell_label), Paragraph(f"DOC-{document_id}", style_cell_val)],
        [Paragraph("Fecha del Comprobante", style_cell_label), Paragraph(escape(document_date), style_cell_val)],
        [Paragraph("Fecha de Presentación (Sistema)", style_cell_label), Paragraph(escape(presentation_date), style_cell_val)],
    ]
    t_folio = Table(tabla_folio, colWidths=[55 * mm, 119 * mm])
    t_folio.setStyle(TableStyle([
        ("BACKGROUND", (0, 0), (0, -1), colors.HexColor("#F4F6F9")),
        ("GRID", (0, 0), (-1, -1), 0.5, colors.HexColor("#DEE2E6")),
        ("VALIGN", (0, 0), (-1, -1), "TOP"),
        ("TOPPADDING", (0, 0), (-1, -1), 5),
        ("BOTTOMPADDING", (0, 0), (-1, -1), 5),
        ("LEFTPADDING", (0, 0), (-1, -1), 6),
        ("RIGHTPADDING", (0, 0), (-1, -1), 6),
    ]))
    story.append(t_folio)
    story.append(Spacer(1, 6))

    # =========================================================
    # SECCIÓN 2: DATOS DEL SOLICITANTE
    # =========================================================
    story.append(Paragraph("Datos del Solicitante", style_section_h3))
    
    tabla_solicitante = [
        [Paragraph("Nombre Completo", style_cell_label), Paragraph(escape(applicant_name), style_cell_val)],
        [Paragraph("RUN / RUT", style_cell_label), Paragraph(escape(applicant_rut), style_cell_val)],
        [Paragraph("Cargo / Función", style_cell_label), Paragraph(escape(applicant_charge), style_cell_val)],
        [Paragraph("Sede / Programa", style_cell_label), Paragraph(escape(applicant_house), style_cell_val)],
    ]
    t_solicitante = Table(tabla_solicitante, colWidths=[55 * mm, 119 * mm])
    t_solicitante.setStyle(TableStyle([
        ("BACKGROUND", (0, 0), (0, -1), colors.HexColor("#F4F6F9")),
        ("GRID", (0, 0), (-1, -1), 0.5, colors.HexColor("#DEE2E6")),
        ("VALIGN", (0, 0), (-1, -1), "TOP"),
        ("TOPPADDING", (0, 0), (-1, -1), 5),
        ("BOTTOMPADDING", (0, 0), (-1, -1), 5),
        ("LEFTPADDING", (0, 0), (-1, -1), 6),
        ("RIGHTPADDING", (0, 0), (-1, -1), 6),
    ]))
    story.append(t_solicitante)
    story.append(Spacer(1, 6))

    # =========================================================
    # SECCIÓN 3: IDENTIFICACIÓN DE LA EMPRESA (NUEVA TABLA CENTRAL)
    # =========================================================
    story.append(Paragraph("Identificación de la Entidad / Empleador", style_section_h3))
    
    tabla_empresa = [
        [Paragraph("Razón Social / Entidad", style_cell_label), Paragraph(escape(company_name), style_cell_val)],
        [Paragraph("RUT Institucional", style_cell_label), Paragraph(escape(company_rut), style_cell_val)],
    ]
    t_empresa = Table(tabla_empresa, colWidths=[55 * mm, 119 * mm])
    t_empresa.setStyle(TableStyle([
        ("BACKGROUND", (0, 0), (0, -1), colors.HexColor("#F4F6F9")),
        ("GRID", (0, 0), (-1, -1), 0.5, colors.HexColor("#DEE2E6")),
        ("VALIGN", (0, 0), (-1, -1), "TOP"),
        ("TOPPADDING", (0, 0), (-1, -1), 5),
        ("BOTTOMPADDING", (0, 0), (-1, -1), 5),
        ("LEFTPADDING", (0, 0), (-1, -1), 6),
        ("RIGHTPADDING", (0, 0), (-1, -1), 6),
    ]))
    story.append(t_empresa)
    story.append(Spacer(1, 6))

    # =========================================================
    # SECCIÓN 4: DETALLES ESPECÍFICOS SEGÚN EL TRÁMITE
    # =========================================================
    if document_type == "solicitud_pago":
        story.append(Paragraph("Detalle de Proveedores / Presupuesto", style_section_h3))
        tabla_detalles = [
            [Paragraph("N° Presupuesto", style_cell_label), Paragraph(escape(budget_number or "N/A"), style_cell_val)],
            [Paragraph("RUT Proveedor", style_cell_label), Paragraph(escape(rut_proveedor or "N/A"), style_cell_val)],
            [Paragraph("Proveedor / Empresa", style_cell_label), Paragraph(escape(provider or "N/A"), style_cell_val)],
            [Paragraph("Cuenta a Imputar", style_cell_label), Paragraph(escape(account_to_charge or "N/A"), style_cell_val)],
            [Paragraph("Monto Solicitado", style_cell_label), Paragraph(f"${amount:,.0f}".replace(",", "."), style_cell_val)],
        ]
        t_detalles = Table(tabla_detalles, colWidths=[55 * mm, 119 * mm])
        t_detalles.setStyle(TableStyle([
            ("BACKGROUND", (0, 0), (0, -1), colors.HexColor("#F4F6F9")),
            ("GRID", (0, 0), (-1, -1), 0.5, colors.HexColor("#DEE2E6")),
            ("VALIGN", (0, 0), (-1, -1), "TOP"),
            ("TOPPADDING", (0, 0), (-1, -1), 5),
            ("BOTTOMPADDING", (0, 0), (-1, -1), 5),
            ("LEFTPADDING", (0, 0), (-1, -1), 6),
            ("RIGHTPADDING", (0, 0), (-1, -1), 6),
        ]))
        story.append(t_detalles)
        story.append(Spacer(1, 6))

    elif document_type == "solicitud_honorarios":
        story.append(Paragraph("Detalle de Honorarios", style_section_h3))
        tabla_detalles = [
            [Paragraph("Mes de Pago", style_cell_label), Paragraph(escape(mes_pago or "N/A"), style_cell_val)],
            [Paragraph("Profesión / Cargo", style_cell_label), Paragraph(escape(profession or "N/A"), style_cell_val)],
            [Paragraph("N° de Boleta", style_cell_label), Paragraph(escape(n_boleta or "N/A"), style_cell_val)],
            [Paragraph("Monto Mensual Bruto", style_cell_label), Paragraph(f"${monto_mensual_bruto:,.0f}".replace(",", "."), style_cell_val)],
        ]
        t_detalles = Table(tabla_detalles, colWidths=[55 * mm, 119 * mm])
        t_detalles.setStyle(TableStyle([
            ("BACKGROUND", (0, 0), (0, -1), colors.HexColor("#F4F6F9")),
            ("GRID", (0, 0), (-1, -1), 0.5, colors.HexColor("#DEE2E6")),
            ("VALIGN", (0, 0), (-1, -1), "TOP"),
            ("TOPPADDING", (0, 0), (-1, -1), 5),
            ("BOTTOMPADDING", (0, 0), (-1, -1), 5),
            ("LEFTPADDING", (0, 0), (-1, -1), 6),
            ("RIGHTPADDING", (0, 0), (-1, -1), 6),
        ]))
        story.append(t_detalles)
        story.append(Spacer(1, 6))

    elif document_type in ["solicitud_vacaciones", "permiso_goce", "permiso_sin_goce"]:
        story.append(Paragraph("Período del Trámite de RRHH", style_section_h3))
        tabla_detalles = [
            [Paragraph("Fecha de Inicio", style_cell_label), Paragraph(escape(date_start or "N/A"), style_cell_val)],
            [Paragraph("Fecha de Término / Retorno", style_cell_label), Paragraph(escape(date_end or "N/A"), style_cell_val)],
        ]
        if document_type == "solicitud_vacaciones":
            tabla_detalles.append([Paragraph("Saldo de Días Disponibles", style_cell_label), Paragraph(str(vacation_balance), style_cell_val)])
            tabla_detalles.append([Paragraph("Tipo de Contrato", style_cell_label), Paragraph(escape(contract_type or "N/A"), style_cell_val)])

        t_detalles = Table(tabla_detalles, colWidths=[55 * mm, 119 * mm])
        t_detalles.setStyle(TableStyle([
            ("BACKGROUND", (0, 0), (0, -1), colors.HexColor("#F4F6F9")),
            ("GRID", (0, 0), (-1, -1), 0.5, colors.HexColor("#DEE2E6")),
            ("VALIGN", (0, 0), (-1, -1), "TOP"),
            ("TOPPADDING", (0, 0), (-1, -1), 5),
            ("BOTTOMPADDING", (0, 0), (-1, -1), 5),
            ("LEFTPADDING", (0, 0), (-1, -1), 6),
            ("RIGHTPADDING", (0, 0), (-1, -1), 6),
        ]))
        story.append(t_detalles)
        story.append(Spacer(1, 6))

    elif document_type == "solicitud_prestamo":
        story.append(Paragraph("Detalle de Préstamo / Anticipo", style_section_h3))
        tabla_detalles = [
            [Paragraph("Monto Solicitado", style_cell_label), Paragraph(f"${amount:,.0f}".replace(",", "."), style_cell_val)],
            [Paragraph("Cuotas de Devolución", style_cell_label), Paragraph(f"{loan_installments} cuotas", style_cell_val)],
            [Paragraph("Tipo de Contrato", style_cell_label), Paragraph(escape(contract_type or "N/A"), style_cell_val)],
        ]
        t_detalles = Table(tabla_detalles, colWidths=[55 * mm, 119 * mm])
        t_detalles.setStyle(TableStyle([
            ("BACKGROUND", (0, 0), (0, -1), colors.HexColor("#F4F6F9")),
            ("GRID", (0, 0), (-1, -1), 0.5, colors.HexColor("#DEE2E6")),
            ("VALIGN", (0, 0), (-1, -1), "TOP"),
            ("TOPPADDING", (0, 0), (-1, -1), 5),
            ("BOTTOMPADDING", (0, 0), (-1, -1), 5),
            ("LEFTPADDING", (0, 0), (-1, -1), 6),
            ("RIGHTPADDING", (0, 0), (-1, -1), 6),
        ]))
        story.append(t_detalles)
        story.append(Spacer(1, 6))

    elif document_type == "cert_antiguedad":
        story.append(Paragraph("Información de Antigüedad Laboral", style_section_h3))
        tabla_detalles = [
            [Paragraph("Tipo de Contrato", style_cell_label), Paragraph(escape(contract_type or "N/A"), style_cell_val)],
            [Paragraph("Fecha de Inicio de Labores", style_cell_label), Paragraph(escape(start_work_date or "N/A"), style_cell_val)],
        ]
        t_detalles = Table(tabla_detalles, colWidths=[55 * mm, 119 * mm])
        t_detalles.setStyle(TableStyle([
            ("BACKGROUND", (0, 0), (0, -1), colors.HexColor("#F4F6F9")),
            ("GRID", (0, 0), (-1, -1), 0.5, colors.HexColor("#DEE2E6")),
            ("VALIGN", (0, 0), (-1, -1), "TOP"),
            ("TOPPADDING", (0, 0), (-1, -1), 5),
            ("BOTTOMPADDING", (0, 0), (-1, -1), 5),
            ("LEFTPADDING", (0, 0), (-1, -1), 6),
            ("RIGHTPADDING", (0, 0), (-1, -1), 6),
        ]))
        story.append(t_detalles)
        story.append(Spacer(1, 6))

    elif amount > 0:
        story.append(Paragraph("Detalle del Monto", style_section_h3))
        tabla_detalles = [
            [Paragraph("Monto Solicitado", style_cell_label), Paragraph(f"${amount:,.0f}".replace(",", "."), style_cell_val)],
        ]
        t_detalles = Table(tabla_detalles, colWidths=[55 * mm, 119 * mm])
        t_detalles.setStyle(TableStyle([
            ("BACKGROUND", (0, 0), (0, -1), colors.HexColor("#F4F6F9")),
            ("GRID", (0, 0), (-1, -1), 0.5, colors.HexColor("#DEE2E6")),
            ("VALIGN", (0, 0), (-1, -1), "TOP"),
            ("TOPPADDING", (0, 0), (-1, -1), 5),
            ("BOTTOMPADDING", (0, 0), (-1, -1), 5),
            ("LEFTPADDING", (0, 0), (-1, -1), 6),
            ("RIGHTPADDING", (0, 0), (-1, -1), 6),
        ]))
        story.append(t_detalles)
        story.append(Spacer(1, 6))

    # =========================================================
    # SECCIÓN 5: DATOS BANCARIOS (Si Aplica)
    # =========================================================
    if bank_name or account_number:
        story.append(Paragraph("Datos Bancarios", style_section_h3))
        tabla_banco = [
            [Paragraph("Banco", style_cell_label), Paragraph(escape(bank_name or "N/A"), style_cell_val)],
            [Paragraph("Tipo de Cuenta", style_cell_label), Paragraph(escape(account_type or "N/A"), style_cell_val)],
            [Paragraph("N° de Cuenta", style_cell_label), Paragraph(escape(account_number or "N/A"), style_cell_val)],
        ]
        t_banco = Table(tabla_banco, colWidths=[55 * mm, 119 * mm])
        t_banco.setStyle(TableStyle([
            ("BACKGROUND", (0, 0), (0, -1), colors.HexColor("#F4F6F9")),
            ("GRID", (0, 0), (-1, -1), 0.5, colors.HexColor("#DEE2E6")),
            ("VALIGN", (0, 0), (-1, -1), "TOP"),
            ("TOPPADDING", (0, 0), (-1, -1), 5),
            ("BOTTOMPADDING", (0, 0), (-1, -1), 5),
            ("LEFTPADDING", (0, 0), (-1, -1), 6),
            ("RIGHTPADDING", (0, 0), (-1, -1), 6),
        ]))
        story.append(t_banco)
        story.append(Spacer(1, 6))

    # =========================================================
    # SECCIÓN 6: OBSERVACIONES / JUSTIFICACIÓN
    # =========================================================
    if reason:
        story.append(Paragraph("Observación / Justificación", style_section_h3))
        tabla_razon = [
            [Paragraph(escape(reason), style_cell_val)],
        ]
        t_razon = Table(tabla_razon, colWidths=[174 * mm])
        t_razon.setStyle(TableStyle([
            ("BACKGROUND", (0, 0), (0, -1), colors.HexColor("#F4F6F9")),
            ("GRID", (0, 0), (-1, -1), 0.5, colors.HexColor("#DEE2E6")),
            ("VALIGN", (0, 0), (-1, -1), "TOP"),
            ("TOPPADDING", (0, 0), (-1, -1), 6),
            ("BOTTOMPADDING", (0, 0), (-1, -1), 6),
            ("LEFTPADDING", (0, 0), (-1, -1), 6),
            ("RIGHTPADDING", (0, 0), (-1, -1), 6),
        ]))
        story.append(t_razon)
        story.append(Spacer(1, 25))

    # =========================================================
    # SECCIÓN 7: BLOQUE DE FIRMAS
    # =========================================================
    celda_firma_1 = [
        Paragraph("__________________________________", style_signature_title),
        Spacer(1, 3),
        Paragraph("Firma Solicitante", style_signature_title),
        Spacer(1, 3),
        Paragraph(escape(applicant_name), style_signature_text),
        Paragraph(escape(applicant_charge), style_signature_text),
        Paragraph(f"RUT: {escape(applicant_rut)}", style_signature_text),
    ]

    celda_firma_2 = [
        Paragraph("__________________________________", style_signature_title),
        Spacer(1, 3),
        Paragraph("Firma Autorización / V°B°", style_signature_title),
        Spacer(1, 3),
        Paragraph(escape(approver_name), style_signature_text),
        Paragraph(escape(approver_charge), style_signature_text),
        Paragraph(f"RUT: {escape(approver_rut)}", style_signature_text),
    ]

    tabla_firmas = Table([[celda_firma_1, celda_firma_2]], colWidths=[87 * mm, 87 * mm])
    tabla_firmas.setStyle(
        TableStyle([
            ("VALIGN", (0, 0), (-1, -1), "TOP"),
            ("ALIGN", (0, 0), (-1, -1), "CENTER"),
            ("LEFTPADDING", (0, 0), (-1, -1), 4),
            ("RIGHTPADDING", (0, 0), (-1, -1), 4),
        ])
    )

    story.append(KeepTogether(tabla_firmas))

    document.build(story)
    return buffer.getvalue()


# ===========================================
# ENDPOINT PARA GENERAR Y GUARDAR DOCUMENTO
# ===========================================

@router.post(
    "/documentos/solicitud-pago/generar",
    status_code=status.HTTP_201_CREATED,
)
def generate_payment_request(
    data: DocumentCreationData,
    current_user=Depends(get_current_user),
):
    user_id = int(current_user["id"])
    created_at = datetime.now(timezone.utc).isoformat()

    prepare_storage()

    filename = f"{uuid.uuid4().hex}.pdf"
    relative_path = filename
    document_path = get_safe_document_path(relative_path)

    pdf_bytes = generate_official_document_pdf(
        document_id=filename.removesuffix(".pdf"),
        user_id=user_id,
        document_type=data.document_type,
        document_date=data.document_date,
        presentation_date=data.presentation_date,
        applicant_name=data.applicant_name or "",
        applicant_rut=data.applicant_rut or "",
        applicant_charge=data.applicant_charge or "",
        applicant_house=data.applicant_house or "",
        budget_number=data.budget_number or "",
        rut_proveedor=data.rut_proveedor or "",
        provider=data.provider or "",
        account_to_charge=data.account_to_charge or "",
        mes_pago=data.mes_pago or "",
        profession=data.profession or "",
        n_boleta=data.n_boleta or "",
        monto_mensual_bruto=data.monto_mensual_bruto or 0.0,
        amount=data.amount or 0.0,
        reason=data.reason or "",
        date_start=data.date_start or "",
        date_end=data.date_end or "",
        contract_type=data.contract_type or "",
        start_work_date=data.start_work_date or "",
        vacation_balance=data.vacation_balance or 0,
        loan_installments=data.loan_installments or 1,
        bank_name=data.bank_name or "",
        account_type=data.account_type or "",
        account_number=data.account_number or "",
        company_name="Fundación Casa Cáritas",
        company_rut="65.179.155-3",
    )

    file_hash = hashlib.sha256(pdf_bytes).hexdigest()
    file_size = len(pdf_bytes)

    # ---------------------------------------------------------
    # DETECTAR AUTOMÁTICAMENTE SI ES DE RRHH O FINANZAS
    # ---------------------------------------------------------
    tipos_rrhh = [
        "cert_antiguedad", 
        "solicitud_vacaciones", 
        "solicitud_prestamo", 
        "permiso_goce", 
        "permiso_sin_goce"
    ]
    
    modulo_asignado = "rrhh" if data.document_type in tipos_rrhh else "finanzas"

    temporary_path = document_path.with_name(
        f".{uuid.uuid4().hex}.tmp"
    )

    try:
        with open(temporary_path, "xb") as file:
            file.write(pdf_bytes)
            file.flush()
            os.fsync(file.fileno())

        os.replace(temporary_path, document_path)

        document_id = create_generated_document(
            user_id=user_id,
            module=modulo_asignado,  # <--- Aquí se asigna dinámicamente "rrhh" o "finanzas"
            document_type=data.document_type,
            related_id=None,
            filename=filename,
            storage_path=relative_path,
            mime_type="application/pdf",
            file_size=file_size,
            sha256=file_hash,
            status="Generado",
            created_at=created_at,
        )

        return {
            "success": True,
            "message": "Documento PDF generado y guardado.",
            "document": {
                "id": document_id,
                "module": modulo_asignado,
                "document_type": data.document_type,
                "filename": filename,
                "file_size": file_size,
                "status": "Generado",
                "created_at": created_at,
            },
        }

    except Exception:
        temporary_path.unlink(missing_ok=True)
        document_path.unlink(missing_ok=True)
        raise


# ===========================================
# LISTAR DOCUMENTOS PROPIOS
# ===========================================

@router.get("/documentos")
def list_finance_documents(
    current_user=Depends(get_current_user),
):
    user_id = int(current_user["id"])
    documents = get_documents_by_user(user_id)

    return {
        "success": True,
        "documents": documents,
    }


# ===========================================
# DESCARGAR DOCUMENTO PROPIO
# ===========================================

@router.get("/documentos/{document_id}/descargar")
def download_finance_document(
    document_id: int,
    current_user=Depends(get_current_user),
):
    user_id = int(current_user["id"])

    document = get_document_by_id_for_user(
        document_id=document_id,
        user_id=user_id,
    )

    if document is None:
        raise HTTPException(
            status_code=404,
            detail="Documento no encontrado.",
        )

    document_path = get_safe_document_path(
        document["storage_path"]
    )

    if not document_path.is_file():
        raise HTTPException(
            status_code=404,
            detail="El archivo PDF ya no está disponible.",
        )

    digest = hashlib.sha256()

    with open(document_path, "rb") as file:
        for chunk in iter(lambda: file.read(1024 * 1024), b""):
            digest.update(chunk)

    if digest.hexdigest() != document["sha256"]:
        raise HTTPException(
            status_code=500,
            detail="No se pudo verificar la integridad del documento.",
        )

    return FileResponse(
        path=document_path,
        media_type="application/pdf",
        filename=document["filename"],
        headers={
            "Cache-Control": "private, no-store",
            "X-Content-Type-Options": "nosniff",
        },
    )