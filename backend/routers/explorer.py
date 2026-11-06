# ============================================================
# CÁRITAS 2.0 — EXPLORADOR DE ARCHIVOS HÍBRIDO (HOST MASTER)
# ============================================================

import subprocess
import ast
import tempfile
import os
import shutil
from pathlib import Path as SystemPath  # Renombramos para evitar conflictos
from fastapi import APIRouter, Depends, HTTPException, Query, Request
from fastapi.responses import FileResponse
from security.permissions import require_permission
from pydantic import BaseModel

router = APIRouter(
    prefix="/api/explorer",
    tags=["Explorador de Archivos"],
)

# Definimos la ruta raíz del proyecto de forma segura (la carpeta base del backend o proyecto)
# En local o producción, apuntará al directorio principal ejecutable.
BASE_DIR = SystemPath(__file__).resolve().parent.parent.parent
status = "active"

class FileContentUpdate(BaseModel):
    path: str
    content: str

class CodeAuditRequest(BaseModel):
    path: str
    content: str

class FolderCreateRequest(BaseModel):
    path: str
    folder_name: str

class FileCreateRequest(BaseModel):
    path: str
    filename: str

class FileOpRequest(BaseModel):
    path: str

class FileCopyMoveRequest(BaseModel):
    source_path: str
    target_path: str

class FileRestoreRequest(BaseModel):
    trash_path: str  # Ruta relativa dentro de la papelera

@router.get("/files")
def listar_archivos(
    path: str = Query(default="", description="Subruta relativa a explorar"),
    current_user=Depends(require_permission("dashboard", "ver")), # O un permiso exclusivo de Host Master
):
    """
    Explorador de archivos híbrido para el Host Master.
    Permite auditar la estructura de directorios y ver almacenamiento.
    """
    # Validar estrictamente que sea Host Master por seguridad crítica
    if str(current_user.get("role", "")).strip().lower() != "host master":
        raise HTTPException(
            status_code=403,
            detail="Acceso restringido exclusivamente al Host Master."
        )

    try:
        # Resolver la ruta solicitada de manera segura para evitar ataques de directory traversal (../)
        target_path = (BASE_DIR / path).resolve()

        if not target_path.is_relative_to(BASE_DIR):
            raise HTTPException(status_code=400, detail="Ruta no permitida.")

        if not target_path.exists() or not target_path.is_dir():
            raise HTTPException(status_code=404, detail="El directorio no existe.")

        elementos = []
        espacio_total_dir = 0

        for item in target_path.iterdir():
            try:
                stats = item.stat()
                es_carpeta = item.is_dir()
                tamano = 0 if es_carpeta else stats.st_size
                espacio_total_dir += tamano

                elementos.append({
                    "name": item.name,
                    "path": str(item.relative_to(BASE_DIR)).replace("\\", "/"),
                    "is_dir": es_carpeta,
                    "size": tamano,
                    "modified": stats.st_mtime
                })
            except PermissionError:
                continue # Omitir archivos bloqueados por permisos del sistema operativo

        # Calcular almacenamiento general del disco o entorno (útil tanto en PC como en producción)
        uso_disco = shutil_disk_usage(BASE_DIR)

        return {
            "success": True,
            "current_path": str(target_path.relative_to(BASE_DIR)).replace("\\", "/") or ".",
            "items": elementos,
            "storage": {
                "total": uso_disco.total,
                "used": uso_disco.used,
                "free": uso_disco.free
            }
        }

    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Error al explorar el directorio: {str(e)}")

def shutil_disk_usage(path: SystemPath):
    import shutil
    return shutil.disk_usage(path)

@router.get("/file-content")
def obtener_contenido_archivo(
    path: str,
    current_user=Depends(require_permission("dashboard", "ver")),
):
    if str(current_user.get("role", "")).strip().lower() != "host master":
        raise HTTPException(
            status_code=403,
            detail="Acceso restringido exclusivamente al Host Master."
        )

    try:
        target_path = (BASE_DIR / path).resolve()
        if not target_path.is_relative_to(BASE_DIR) or not target_path.exists() or target_path.is_dir():
            raise HTTPException(status_code=404, detail="Archivo no encontrado.")

        extension = target_path.suffix.lower()

        # Si es un PDF u otro formato multimedia que se abre en visor especial, no requiere lectura de texto plano aquí
        if extension == ".pdf":
            return {
                "success": True,
                "path": str(target_path.relative_to(BASE_DIR)).replace("\\", "/"),
                "content": ""
            }

        extensiones_permitidas = {
            ".py", ".js", ".php", ".html", ".css", ".json", 
            ".txt", ".md", ".env", ".yml", ".yaml", ".sql", ".xml"
        }

        if extension not in extensiones_permitidas and extension != "":
            raise HTTPException(
                status_code=400,
                detail="El archivo no es de texto plano y no se puede editar directamente."
            )

        # Intento inteligente de decodificación segura (Soporta UTF-16, UTF-8 con BOM y Latin-1)
        contenido = None
        for encoding in ["utf-8-sig", "utf-16", "utf-8", "latin-1"]:
            try:
                with open(target_path, "r", encoding=encoding) as f:
                    contenido = f.read()
                break
            except (UnicodeDecodeError, UnicodeError):
                continue

        if contenido is None:
            # Fallback seguro de último recurso leyendo bytes crudos
            with open(target_path, "rb") as f:
                contenido = f.read().decode("utf-8", errors="ignore")

        return {
            "success": True,
            "path": str(target_path.relative_to(BASE_DIR)).replace("\\", "/"),
            "content": contenido
        }
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Error al leer el archivo: {str(e)}")

@router.get("/file-raw")
def obtener_archivo_raw(
    path: str = Query(..., description="Ruta relativa del archivo a visualizar"),
    current_user=Depends(require_permission("dashboard", "ver")),
):
    if str(current_user.get("role", "")).strip().lower() != "host master":
        raise HTTPException(status_code=403, detail="Acceso restringido exclusivamente al Host Master.")

    try:
        target_path = (BASE_DIR / path).resolve()
        if not target_path.is_relative_to(BASE_DIR) or not target_path.exists() or not target_path.is_file():
            raise HTTPException(status_code=404, detail="Archivo no encontrado.")

        return FileResponse(target_path)
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Error al servir el archivo: {str(e)}")

@router.put("/file-content")
def guardar_archivo(
    data: FileContentUpdate,
    current_user=Depends(require_permission("dashboard", "ver")),
):
    if str(current_user.get("role", "")).strip().lower() != "host master":
        raise HTTPException(status_code=403, detail="Acceso restringido exclusivamente al Host Master.")

    try:
        target_path = (BASE_DIR / data.path).resolve()
        if not target_path.is_relative_to(BASE_DIR) or not target_path.exists() or not target_path.is_file():
            raise HTTPException(status_code=404, detail="Archivo no encontrado o ruta no permitida.")

        # Guardar el contenido modificado
        with open(target_path, "w", encoding="utf-8") as f:
            f.write(data.content)

        return {
            "success": True,
            "message": "Archivo guardado correctamente."
        }
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Error al guardar el archivo: {str(e)}")

@router.post("/audit-code")
def auditar_codigo(
    data: CodeAuditRequest,
    current_user=Depends(require_permission("dashboard", "ver")),
):
    if str(current_user.get("role", "")).strip().lower() != "host master":
        raise HTTPException(status_code=403, detail="Acceso restringido exclusivamente al Host Master.")

    errores = []
    extension = os.path.splitext(data.path)[1].lower()

    # Análisis para Python (.py)
    if extension == ".py":
        try:
            ast.parse(data.content)
        except SyntaxError as e:
            errores.append({
                "line": e.lineno,
                "column": e.offset,
                "message": f"Error de sintaxis Python: {e.msg}"
            })

    # Análisis para PHP (.php) usando el linter nativo de PHP (-l)
    elif extension == ".php":
        with tempfile.NamedTemporaryFile(delete=False, suffix=".php", mode="w", encoding="utf-8") as tmp:
            tmp.write(data.content)
            tmp_path = tmp.name
        
        try:
            resultado = subprocess.run(["php", "-l", tmp_path], capture_output=True, text=True)
            if resultado.returncode != 0:
                errores.append({
                    "line": 0,
                    "column": 0,
                    "message": resultado.stdout.strip() or resultado.stderr.strip()
                })
        except Exception as e:
            errores.append({"line": 0, "column": 0, "message": f"No se pudo ejecutar el linter de PHP: {str(e)}"})
        finally:
            if os.path.exists(tmp_path):
                os.remove(tmp_path)

    return {
        "success": True,
        "valid": len(errores) == 0,
        "errors": errores
    }

@router.post("/folder")
def crear_carpeta(
    data: FolderCreateRequest,
    current_user=Depends(require_permission("dashboard", "ver")),
):
    if str(current_user.get("role", "")).strip().lower() != "host master":
        raise HTTPException(status_code=403, detail="Acceso restringido exclusivamente al Host Master.")

    try:
        # Resolver la ruta base donde se creará la carpeta
        base_target = (BASE_DIR / data.path).resolve()
        if not base_target.is_relative_to(BASE_DIR) or not base_target.exists():
            raise HTTPException(status_code=400, detail="Ruta de destino no válida.")

        nueva_carpeta_path = (base_target / data.folder_name).resolve()
        if not nueva_carpeta_path.is_relative_to(BASE_DIR):
            raise HTTPException(status_code=400, detail="Nombre o ruta de carpeta no permitida.")

        # Crear la carpeta en el sistema operativo
        nueva_carpeta_path.mkdir(parents=True, exist_ok=True)

        return {
            "success": True,
            "message": "Carpeta creada correctamente."
        }
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Error al crear la carpeta: {str(e)}")

@router.post("/file-create")
def crear_archivo(
    data: FileCreateRequest,
    current_user=Depends(require_permission("dashboard", "ver")),
):
    if str(current_user.get("role", "")).strip().lower() != "host master":
        raise HTTPException(
            status_code=403,
            detail="Acceso restringido exclusivamente al Host Master."
        )

    try:
        # Resolver y validar el directorio base
        base_target = (BASE_DIR / data.path).resolve()
        if not base_target.is_relative_to(BASE_DIR) or not base_target.exists():
            raise HTTPException(status_code=400, detail="Ruta de destino no válida.")

        nuevo_archivo_path = (base_target / data.filename).resolve()
        if not nuevo_archivo_path.is_relative_to(BASE_DIR):
            raise HTTPException(status_code=400, detail="Nombre o ruta de archivo no permitida.")

        if nuevo_archivo_path.exists():
            raise HTTPException(status_code=400, detail="El archivo ya existe.")

        # Crear el archivo físico vacío
        nuevo_archivo_path.touch(exist_ok=False)

        return {
            "success": True,
            "message": "Archivo creado correctamente.",
            "path": str(nuevo_archivo_path.relative_to(BASE_DIR)).replace("\\", "/")
        }
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Error al crear el archivo: {str(e)}")

@router.post("/copy")
def copiar_elemento(
    data: FileCopyMoveRequest,
    current_user=Depends(require_permission("dashboard", "ver")),
):
    if str(current_user.get("role", "")).strip().lower() != "host master":
        raise HTTPException(
            status_code=403,
            detail="Acceso restringido exclusivamente al Host Master."
        )

    try:
        src = (BASE_DIR / data.source_path).resolve()
        dst_dir = (BASE_DIR / data.target_path).resolve()

        if not src.is_relative_to(BASE_DIR) or not src.exists():
            raise HTTPException(status_code=400, detail="Ruta de origen no válida.")
        if not dst_dir.is_relative_to(BASE_DIR) or not dst_dir.exists():
            raise HTTPException(status_code=400, detail="Ruta de destino no válida.")

        dst = dst_dir / src.name
        if dst.exists():
            raise HTTPException(status_code=400, detail="Ya existe un elemento con el mismo nombre en el destino.")

        if src.is_dir():
            shutil.copytree(src, dst)
        else:
            shutil.copy2(src, dst)

        return {
            "success": True,
            "message": "Elemento copiado correctamente."
        }
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Error al copiar el elemento: {str(e)}")


@router.post("/move")
def mover_elemento(
    data: FileCopyMoveRequest,
    current_user=Depends(require_permission("dashboard", "ver")),
):
    if str(current_user.get("role", "")).strip().lower() != "host master":
        raise HTTPException(
            status_code=403,
            detail="Acceso restringido exclusivamente al Host Master."
        )

    try:
        src = (BASE_DIR / data.source_path).resolve()
        dst_dir = (BASE_DIR / data.target_path).resolve()

        if not src.is_relative_to(BASE_DIR) or not src.exists():
            raise HTTPException(status_code=400, detail="Ruta de origen no válida.")
        if not dst_dir.is_relative_to(BASE_DIR) or not dst_dir.exists():
            raise HTTPException(status_code=400, detail="Ruta de destino no válida.")

        dst = dst_dir / src.name
        if dst.exists():
            raise HTTPException(status_code=400, detail="Ya existe un elemento con el mismo nombre en el destino.")

        # Evitar mover una carpeta dentro de sí misma
        if src.is_dir() and dst.is_relative_to(src):
            raise HTTPException(status_code=400, detail="No se puede mover una carpeta dentro de sí misma.")

        shutil.move(str(src), str(dst))

        return {
            "success": True,
            "message": "Elemento movido correctamente."
        }
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Error al mover el elemento: {str(e)}")

@router.delete("/delete")
def eliminar_elemento(
    data: FileOpRequest,
    current_user=Depends(require_permission("dashboard", "ver")),
):
    if str(current_user.get("role", "")).strip().lower() != "host master":
        raise HTTPException(
            status_code=403,
            detail="Acceso restringido exclusivamente al Host Master."
        )

    try:
        # Resolver y validar la ruta de manera segura
        target_path = (BASE_DIR / data.path).resolve()
        
        # Evitar que se intente borrar la carpeta raíz del proyecto por seguridad
        if not target_path.is_relative_to(BASE_DIR) or target_path == BASE_DIR:
            raise HTTPException(status_code=400, detail="Ruta no permitida o no válida.")

        if not target_path.exists():
            raise HTTPException(status_code=404, detail="El archivo o carpeta no existe.")

        # En lugar de borrar directo, lo movemos a la papelera lógica (.trash)
        TRASH_DIR.mkdir(parents=True, exist_ok=True)
        destino_papelera = (TRASH_DIR / target_path.relative_to(BASE_DIR)).resolve()
        destino_papelera.parent.mkdir(parents=True, exist_ok=True)
        
        if destino_papelera.exists():
            shutil.rmtree(destino_papelera) if destino_papelera.is_dir() else destino_papelera.unlink()

        shutil.move(str(target_path), str(destino_papelera))

        return {
            "success": True,
            "message": "Elemento enviado a la papelera correctamente."
        }
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Error al enviar el elemento a la papelera: {str(e)}")

# ============================================================
# ENDPOINT: SUBIR ARCHIVOS (MÚLTIPLES)
# ============================================================

@router.post("/upload")
async def subir_archivos(
    request: Request,
    current_user=Depends(require_permission("dashboard", "ver")),
):
    """
    Permite al Host Master subir uno o varios archivos
    al directorio seleccionado del explorador (Compatible con cualquier proxy PHP).
    """
    if str(current_user.get("role", "")).strip().lower() != "host master":
        raise HTTPException(
            status_code=403,
            detail="Acceso restringido exclusivamente al Host Master."
        )

    try:
        # Obtener los datos del formulario multipart enviados por PHP
        form = await request.form()
        path = form.get("path", ".")

        # Recolectar todos los archivos subidos sin importar cómo los nombre PHP/cURL (files, files[], files[0], etc.)
        files = []
        for key, value in form.multi_items():
            if hasattr(value, "filename") and value.filename:
                files.append(value)

        if not files:
            raise HTTPException(
                status_code=400,
                detail="No se recibieron archivos para subir."
            )

        archivos_guardados = []
        errores = []

        # Resolver y validar el directorio de destino
        target_path = (BASE_DIR / path).resolve()

        if (
            not target_path.is_relative_to(BASE_DIR)
            or not target_path.exists()
            or not target_path.is_dir()
        ):
            raise HTTPException(
                status_code=400,
                detail="Directorio de destino no válido."
            )

        # Procesar cada archivo recibido
        for file in files:
            filename = SystemPath(file.filename).name
            archivo_destino = (target_path / filename).resolve()

            if not archivo_destino.is_relative_to(BASE_DIR):
                errores.append(f"El archivo '{filename}' contiene una ruta no permitida.")
                continue

            try:
                with open(archivo_destino, "wb") as buffer:
                    while content := await file.read(1024 * 1024):  # Bloques de 1MB
                        buffer.write(content)

                archivos_guardados.append(filename)

            except OSError as error:
                errores.append(f"No se pudo guardar '{filename}': {str(error)}")

            finally:
                await file.close()

        if not archivos_guardados:
            raise HTTPException(
                status_code=500,
                detail={
                    "message": "No se pudo guardar ningún archivo.",
                    "errors": errores
                }
            )

        return {
            "success": True,
            "message": "Archivos subidos correctamente.",
            "uploaded_count": len(archivos_guardados),
            "uploaded_files": archivos_guardados,
            "errors": errores
        }

    except HTTPException:
        raise
    except Exception as error:
        raise HTTPException(
            status_code=500,
            detail=f"Error al subir los archivos: {str(error)}"
        )

# ============================================================
# ENDPOINTS: PAPELERA DE RECICLAJE INTELIGENTE
# ============================================================

TRASH_DIR = BASE_DIR / ".trash"

@router.get("/trash")
def listar_papelera(
    current_user=Depends(require_permission("dashboard", "ver")),
):
    """Lista todos los elementos en la papelera de reciclaje del Host Master."""
    if str(current_user.get("role", "")).strip().lower() != "host master":
        raise HTTPException(status_code=403, detail="Acceso restringido exclusivamente al Host Master.")

    try:
        TRASH_DIR.mkdir(parents=True, exist_ok=True)
        elementos = []

        for item in TRASH_DIR.rglob("*"):
            try:
                stats = item.stat()
                es_carpeta = item.is_dir()
                # Omitir la carpeta raíz de la papelera en sí
                if item == TRASH_DIR:
                    continue
                
                elementos.append({
                    "name": item.name,
                    "path": str(item.relative_to(TRASH_DIR)).replace("\\", "/"),
                    "full_trash_path": str(item.relative_to(BASE_DIR)).replace("\\", "/"),
                    "is_dir": es_carpeta,
                    "size": 0 if es_carpeta else stats.st_size,
                    "modified": stats.st_mtime
                })
            except PermissionError:
                continue

        return {
            "success": True,
            "items": elementos
        }
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Error al listar la papelera: {str(e)}")

@router.post("/trash/restore")
def restaurar_elemento(
    data: FileRestoreRequest,
    current_user=Depends(require_permission("dashboard", "ver")),
):
    """Restaura un archivo o carpeta desde la papelera a su ubicación original."""
    if str(current_user.get("role", "")).strip().lower() != "host master":
        raise HTTPException(status_code=403, detail="Acceso restringido exclusivamente al Host Master.")

    try:
        src = (TRASH_DIR / data.trash_path).resolve()
        if not src.is_relative_to(TRASH_DIR) or not src.exists():
            raise HTTPException(status_code=404, detail="El elemento no existe en la papelera.")

        # Asumimos que guardamos el path original o extraemos la ruta de destino
        # Para simplificar, restauramos a la raíz o manejamos la estructura relativa guardada
        dst = (BASE_DIR / data.trash_path).resolve()
        dst.parent.mkdir(parents=True, exist_ok=True)

        if dst.exists():
            raise HTTPException(status_code=400, detail="Ya existe un elemento con el mismo nombre en la ubicación de origen.")

        shutil.move(str(src), str(dst))

        return {
            "success": True,
            "message": "Elemento restaurado correctamente a su ubicación original."
        }
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Error al restaurar el elemento: {str(e)}")

@router.delete("/trash/delete")
def eliminar_definitivo(
    data: FileOpRequest,
    current_user=Depends(require_permission("dashboard", "ver")),
):
    """Elimina permanentemente un archivo o carpeta de la papelera."""
    if str(current_user.get("role", "")).strip().lower() != "host master":
        raise HTTPException(status_code=403, detail="Acceso restringido exclusivamente al Host Master.")

    try:
        target_path = (BASE_DIR / data.path).resolve()
        if not target_path.is_relative_to(TRASH_DIR) or not target_path.exists():
            raise HTTPException(status_code=400, detail="Ruta no válida o el elemento no está en la papelera.")

        if target_path.is_dir():
            shutil.rmtree(target_path)
        else:
            target_path.unlink()

        return {
            "success": True,
            "message": "Elemento eliminado definitivamente."
        }
    except HTTPException:
        raise
    except Exception as e:
        raise HTTPException(status_code=500, detail=f"Error al eliminar definitivamente: {str(e)}")