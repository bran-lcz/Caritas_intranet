
# ============================================================
# CÁRITAS 2.0 — ROUTER DE DASHBOARD
# ============================================================

import logging

from fastapi import APIRouter, Depends, HTTPException, Query

from security.permissions import require_permission
from table_data.dashboard import get_dashboard_metrics


logger = logging.getLogger(__name__)

router = APIRouter(
    prefix="/api/dashboard",
    tags=["Dashboard"],
)


@router.get("/metrics")
def dashboard_metrics(
    house: str | None = Query(default=None),
    current_user=Depends(require_permission("dashboard", "ver")),
):
    """
    Devuelve las métricas generales del sistema.

    Host Master y Administración Central:
        Pueden consultar todas las sedes o seleccionar una específica.

    Otros usuarios:
        Solamente pueden consultar su propia sede.
    """

    try:
        user_role = str(current_user["role"]).strip().lower()
        user_house = current_user["house"]
        user_house_clean = str(user_house).strip() if user_house else ""

        is_host_master = user_role == "host master"
        
        # Roles de administración central que tienen acceso global al dashboard
        roles_centrales = {
            "presidente",
            "secretaría ejecutiva",
            "encargado de voluntariado",
            "administración"
        }
        
        is_admin_central = is_host_master or user_role in roles_centrales or user_house_clean == "" or user_house_clean == "Administración central"

        # ----------------------------------------------------
        # VALIDAR ALCANCE DE SEDE
        # ----------------------------------------------------

        if is_admin_central:
            selected_house = house
        else:
            if not user_house:
                raise HTTPException(
                    status_code=403,
                    detail="Tu cuenta no tiene una sede asignada para consultar el Dashboard.",
                )

            if house is not None and house != user_house:
                raise HTTPException(
                    status_code=403,
                    detail="No tienes permiso para consultar las métricas de esta sede.",
                )

            selected_house = user_house

        # ----------------------------------------------------
        # CONSULTAR MÉTRICAS
        # ----------------------------------------------------

        return get_dashboard_metrics(selected_house)

    except HTTPException:
        raise

    except Exception:
        logger.exception(
            "Error al consultar las métricas del Dashboard."
        )

        raise HTTPException(
            status_code=500,
            detail="No se pudieron obtener las métricas del Dashboard.",
        )
