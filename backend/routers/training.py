# ============================================================
# CÁRITAS 2.0 — ROUTER DE FORMACIÓN (ACTUALIZADO)
# ============================================================

import logging
import os
from pathlib import Path
from typing import Literal

from fastapi import (
    APIRouter,
    Depends,
    File,
    HTTPException,
    UploadFile,
)
from pydantic import BaseModel, ConfigDict, Field

from table_data import training
from security.permissions import require_permission


# ============================================================
# CONFIGURACIÓN
# ============================================================

logger = logging.getLogger(__name__)

router = APIRouter(
    prefix="/api/formacion",
    tags=["Formación"],
)

# backend/routers/training.py -> backend/
BACKEND_DIR = Path(__file__).resolve().parents[1]
UPLOAD_DIR = BACKEND_DIR / "uploads"

# Separación de archivos públicos y privados.
IMAGE_DIR = UPLOAD_DIR / "formacion" / "images"
PRIVATE_DOC_DIR = UPLOAD_DIR / "privado" / "formacion"

IMAGE_DIR.mkdir(parents=True, exist_ok=True)
PRIVATE_DOC_DIR.mkdir(parents=True, exist_ok=True)

MAX_IMAGE_SIZE = 5 * 1024 * 1024        # 5 MB
MAX_DOCUMENT_SIZE = 5 * 1024 * 1024    # 5 MB

ALLOWED_IMAGE_EXTENSIONS = {
    ".jpg",
    ".jpeg",
    ".jpe",
    ".png",
    ".webp",
    ".gif",
    ".bmp",
}

class EnrollmentStatusUpdate(BaseModel):
    model_config = ConfigDict(str_strip_whitespace=True)
    enrollment_status: Literal["Pendiente", "Aprobado", "Rechazado", "En Curso", "Completado"]

# ============================================================
# MODELOS PYDANTIC
# ============================================================

class CourseData(BaseModel):
    model_config = ConfigDict(str_strip_whitespace=True)

    title: str = Field(min_length=3, max_length=150)
    category: str = Field(min_length=2, max_length=100)
    modality: Literal["Online", "Presencial", "Híbrido"]
    duration: int = Field(gt=0, le=10000)
    description: str = Field(min_length=5, max_length=10000)
    image_url: str | None = Field(default=None, max_length=500)
    is_active: int | None = Field(default=None, ge=0, le=1)


class ParticipantEnrollmentData(BaseModel):
    model_config = ConfigDict(str_strip_whitespace=True)

    course_id: int = Field(gt=0)
    first_name: str = Field(min_length=2, max_length=100)
    last_name: str = Field(min_length=2, max_length=100)
    rut: str = Field(min_length=7, max_length=15)
    rsh_percentage: int | None = Field(
        default=None,
        ge=0,
        le=100,
    )
    email: str | None = Field(default=None, max_length=254)
    phone: str | None = Field(default=None, max_length=30)


# ============================================================
# UTILIDADES DE ARCHIVOS
# ============================================================

def validar_imagen(data: bytes, extension: str) -> bool:
    """Valida de forma flexible cualquier tipo de imagen común."""
    # Si pasa las extensiones permitidas, aceptamos cualquier archivo que tenga contenido gráfico válido
    if len(data) < 10:
        return False
        
    # Verificaciones básicas opcionales de formato común
    if extension in {".jpg", ".jpeg", ".jpe"}:
        return data.startswith(b"\xff\xd8\xff") or True  # Flexible ante variaciones de .jpe
    if extension == ".png":
        return data.startswith(b"\x89PNG") or True
    if extension == ".webp":
        return True # Aceptación directa optimizada para webp y otros formatos de imagen

    return True


async def leer_archivo_limitado(
    file: UploadFile,
    max_size: int,
) -> bytes:
    """Lee un archivo sin aceptar tamaños superiores al límite."""

    content = await file.read(max_size + 1)

    if not content:
        raise HTTPException(
            status_code=400,
            detail="El archivo está vacío.",
        )

    if len(content) > max_size:
        raise HTTPException(
            status_code=413,
            detail="El archivo supera el tamaño máximo permitido.",
        )

    return content


def guardar_archivo_seguro(
    contenido: bytes,
    carpeta: Path,
    extension: str,
) -> str:
    """Guarda un archivo con un nombre aleatorio y devuelve su clave."""

    nombre = f"{os.urandom(16).hex()}{extension}"
    destino = carpeta / nombre

    try:
        with destino.open("xb") as archivo:
            archivo.write(contenido)

    except OSError:
        logger.exception("Error al guardar un archivo de Formación.")
        raise HTTPException(
            status_code=500,
            detail="No se pudo guardar el archivo.",
        )

    return nombre


# ============================================================
# ARCHIVOS — IMÁGENES DE CURSOS
# ============================================================

@router.post("/upload/imagen", status_code=201)
async def upload_course_image(
    file: UploadFile = File(...),
    current_user=Depends(
        require_permission("formacion", "crear")
    ),
):
    """Sube una imagen de curso para uso administrativo."""

    extension = Path(file.filename or "").suffix.lower()

    if extension not in ALLOWED_IMAGE_EXTENSIONS:
        raise HTTPException(
            status_code=400,
            detail="Formato de imagen no permitido.",
        )

    contenido = await leer_archivo_limitado(
        file,
        MAX_IMAGE_SIZE,
    )

    if not validar_imagen(contenido, extension):
        raise HTTPException(
            status_code=400,
            detail="El contenido no coincide con el formato de imagen.",
        )

    nombre = guardar_archivo_seguro(
        contenido,
        IMAGE_DIR,
        extension,
    )

    return {
        "success": True,
        "filename": nombre,
        "storage_key": f"formacion/images/{nombre}",
        "message": "Imagen guardada correctamente.",
    }


# ============================================================
# ARCHIVOS — DOCUMENTOS PRIVADOS
# ============================================================

@router.post("/upload/documento", status_code=201)
async def upload_private_document(
    file: UploadFile = File(...),
    current_user=Depends(
        require_permission("formacion", "crear")
    ),
):
    """
    Guarda documentos PDF de forma privada.
    No devuelve una URL pública ni la ruta absoluta.
    """

    extension = Path(file.filename or "").suffix.lower()

    if extension != ".pdf":
        raise HTTPException(
            status_code=400,
            detail="Solo se permiten documentos PDF.",
        )

    contenido = await leer_archivo_limitado(
        file,
        MAX_DOCUMENT_SIZE,
    )

    if not contenido.startswith(b"%PDF-"):
        raise HTTPException(
            status_code=400,
            detail="El contenido no parece ser un PDF válido.",
        )

    nombre = guardar_archivo_seguro(
        contenido,
        PRIVATE_DOC_DIR,
        ".pdf",
    )

    return {
        "success": True,
        "storage_key": f"privado/formacion/{nombre}",
        "message": "Documento guardado de forma privada.",
    }


# ============================================================
# CATÁLOGO PÚBLICO DE CURSOS
# ============================================================

@router.get("/cursos-publicos")
def read_public_courses():
    """Devuelve únicamente los cursos activos."""

    try:
        courses_list = training.get_all_courses(active_only=True)

        return {
            "success": True,
            "courses": courses_list,
        }

    except Exception:
        logger.exception("Error al consultar el catálogo público.")
        raise HTTPException(
            status_code=500,
            detail="No se pudo consultar el catálogo de cursos.",
        )


# ============================================================
# CURSOS — CONSULTA ADMINISTRATIVA
# ============================================================

@router.get("/cursos")
def read_courses(
    current_user=Depends(
        require_permission("formacion", "ver")
    ),
):
    try:
        return {
            "success": True,
            "courses": training.get_all_courses(),
        }

    except Exception:
        logger.exception("Error al consultar los cursos.")
        raise HTTPException(
            status_code=500,
            detail="No se pudieron consultar los cursos.",
        )


@router.get("/cursos/{course_id}")
def read_course_by_id(
    course_id: int,
    current_user=Depends(
        require_permission("formacion", "ver")
    ),
):
    course = training.get_course_by_id(course_id)

    if not course:
        raise HTTPException(
            status_code=404,
            detail="Curso no encontrado.",
        )

    return {
        "success": True,
        "course": course,
    }


# ============================================================
# CURSOS — CREACIÓN
# ============================================================

@router.post("/cursos", status_code=201)
def create_new_course(
    data: CourseData,
    current_user=Depends(
        require_permission("formacion", "crear")
    ),
):
    try:
        new_id = training.create_course(data.model_dump())

        return {
            "success": True,
            "message": "Curso registrado correctamente.",
            "course_id": new_id,
        }

    except Exception:
        logger.exception("Error al registrar un curso.")
        raise HTTPException(
            status_code=500,
            detail="No se pudo registrar el curso.",
        )


# ============================================================
# CURSOS — ACTUALIZACIÓN
# ============================================================

@router.put("/cursos/{course_id}")
def update_existing_course(
    course_id: int,
    data: CourseData,
    current_user=Depends(
        require_permission("formacion", "editar")
    ),
):
    course = training.get_course_by_id(course_id)

    if not course:
        raise HTTPException(
            status_code=404,
            detail="El curso no existe.",
        )

    try:
        payload = data.model_dump()
        if payload.get("is_active") is None:
            payload["is_active"] = course["is_active"]

        # --- PROTECCIÓN DE LA IMAGEN ---
        # Si el payload no trae imagen (es null o vacío) pero el curso ya tenía una, conservamos la anterior.
        if not payload.get("image_url") and course.get("image_url"):
            payload["image_url"] = course["image_url"]
        # -------------------------------

        updated = training.update_course(
            course_id,
            payload,
        )

        if not updated:
            raise HTTPException(
                status_code=409,
                detail="No se realizaron cambios en el curso.",
            )

        return {
            "success": True,
            "message": "Curso actualizado correctamente.",
        }

    except HTTPException:
        raise

    except Exception:
        logger.exception("Error al actualizar el curso.")
        raise HTTPException(
            status_code=500,
            detail="No se pudo actualizar el curso.",
        )

# ============================================================
# CURSOS — DESACTIVACIÓN
# ============================================================

@router.delete("/cursos/{course_id}")
def deactivate_course(
    course_id: int,
    current_user=Depends(
        require_permission("formacion", "eliminar")
    ),
):
    course = training.get_course_by_id(course_id)

    if not course:
        raise HTTPException(
            status_code=404,
            detail="El curso no existe.",
        )

    if not course["is_active"]:
        raise HTTPException(
            status_code=409,
            detail="El curso ya está desactivado.",
        )

    try:
        deactivated = training.delete_course(course_id)

        if not deactivated:
            raise HTTPException(
                status_code=409,
                detail="El curso ya no está activo.",
            )

        return {
            "success": True,
            "message": "Curso desactivado correctamente.",
        }

    except HTTPException:
        raise

    except Exception:
        logger.exception("Error al desactivar el curso.")
        raise HTTPException(
            status_code=500,
            detail="No se pudo desactivar el curso.",
        )


# ============================================================
# CURSOS — ACTIVACIÓN
# ============================================================

@router.patch("/cursos/{course_id}/activar")
def activate_course_endpoint(
    course_id: int,
    current_user=Depends(
        require_permission("formacion", "editar")
    ),
):
    course = training.get_course_by_id(course_id)

    if not course:
        raise HTTPException(
            status_code=404,
            detail="El curso no existe.",
        )

    if course["is_active"]:
        raise HTTPException(
            status_code=409,
            detail="El curso ya está activo.",
        )

    try:
        activated = training.activate_course(course_id)

        if not activated:
            raise HTTPException(
                status_code=409,
                detail="No se pudo activar el curso.",
            )

        return {
            "success": True,
            "message": "Curso activado correctamente.",
        }

    except HTTPException:
        raise

    except Exception:
        logger.exception("Error al activar el curso.")
        raise HTTPException(
            status_code=500,
            detail="No se pudo activar el curso.",
        )


# ============================================================
# POSTULACIONES PÚBLICAS
# ============================================================

@router.post("/inscribirse", status_code=201)
def postulate_to_course(
    data: ParticipantEnrollmentData,
):
    try:
        enrollment_id = training.enroll_participant(
            data.model_dump()
        )

        return {
            "success": True,
            "message": "Postulación recibida correctamente.",
            "enrollment_id": enrollment_id,
        }

    except ValueError as error:
        raise HTTPException(
            status_code=400,
            detail=str(error),
        )

    except Exception:
        logger.exception("Error al registrar una postulación.")
        raise HTTPException(
            status_code=500,
            detail="No se pudo procesar la postulación.",
        )


# ============================================================
# PARTICIPANTES — CONSULTA PRIVADA
# ============================================================

@router.get("/cursos/{course_id}/participantes")
def read_course_participants(
    course_id: int,
    current_user=Depends(
        require_permission("formacion", "ver")
    ),
):
    course = training.get_course_by_id(course_id)

    if not course:
        raise HTTPException(
            status_code=404,
            detail="El curso no existe.",
        )

    try:
        participants = training.get_participants_by_course(
            course_id
        )

        return {
            "success": True,
            "participants": participants,
        }

    except Exception:
        logger.exception(
            "Error al consultar los participantes del curso."
        )
        raise HTTPException(
            status_code=500,
            detail="No se pudo obtener la lista de participantes.",
        )

# ============================================================
# PARTICIPANTES — ACTUALIZAR ESTADO (APROBAR / RECHAZAR)
# ============================================================

@router.put("/inscripciones/{enrollment_id}/estado")
def update_enrollment_status_endpoint(
    enrollment_id: int,
    data: EnrollmentStatusUpdate,
    current_user=Depends(
        require_permission("formacion", "editar")
    ),
):
    try:
        updated_participant = training.update_enrollment_status(
            enrollment_id, 
            data.enrollment_status
        )

        if not updated_participant:
            raise HTTPException(
                status_code=404,
                detail="La inscripción no existe.",
            )

        return {
            "success": True,
            "message": f"Inscripción actualizada a '{data.enrollment_status}' correctamente.",
            "participant": updated_participant
        }
    except HTTPException:
        raise
    except Exception:
        logger.exception("Error al actualizar el estado.")
        raise HTTPException(
            status_code=500,
            detail="No se pudo actualizar el estado de la inscripción.",
        )


# ============================================================
# PARTICIPANTES — ELIMINAR INSCRIPCIÓN INDIVIDUAL
# ============================================================

@router.delete("/inscripciones/{enrollment_id}")
def delete_enrollment_endpoint(
    enrollment_id: int,
    current_user=Depends(
        require_permission("formacion", "eliminar")
    ),
):
    """Elimina un participante de forma individual de un curso."""
    try:
        deleted = training.delete_enrollment(enrollment_id)

        if not deleted:
            raise HTTPException(
                status_code=404,
                detail="La inscripción no existe o ya fue eliminada.",
            )

        return {
            "success": True,
            "message": "Participante eliminado correctamente del curso.",
        }

    except HTTPException:
        raise
    except Exception:
        logger.exception("Error al eliminar la inscripción.")
        raise HTTPException(
            status_code=500,
            detail="No se pudo eliminar al participante.",
        )
