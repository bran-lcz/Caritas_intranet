// =========================================================
// SISTEMA GLOBAL DE NOTIFICACIONES
// =========================================================


// =========================================================
// VARIABLES
// =========================================================
let temporizadorNotificacion = null;


// =========================================================
// GUARDAR NOTIFICACIÓN
// =========================================================
function guardarNotificacion(tipo, titulo, mensaje) {
    sessionStorage.setItem(
        "notificacion",
        JSON.stringify({
            tipo: tipo,
            titulo: titulo,
            mensaje: mensaje
        })
    );
}


// =========================================================
// OBTENER MENSAJE DE ERROR DE FASTAPI
// =========================================================
function obtenerMensajeError(data, mensajePorDefecto) {
    if (!data) {return mensajePorDefecto;}
    if (Array.isArray(data.detail)) {
        return data.detail
            .map(error => {
                const campo = error.loc
                    ? error.loc[error.loc.length - 1]
                    : "campo";
                return `${campo}: ${error.msg}`;
            })
            .join(" | ");
    }

    if (data.detail) {return data.detail;}
    if (data.message) {return data.message;}
    return mensajePorDefecto;
}


// =========================================================
// MOSTRAR NOTIFICACIÓN
// =========================================================
function mostrarNotificacion(tipo, titulo, mensaje) {
    const notification = document.getElementById("notification");
    const icon = document.getElementById("notification-icon");
    const title = document.getElementById("notification-title");
    const message = document.getElementById("notification-message");

    // =====================================================
    // VERIFICAR ELEMENTOS
    // =====================================================
    if (!notification || !icon || !title || !message) {
        console.error("No se encontraron los elementos de la notificación.");
        return;
    }

    // =====================================================
    // CANCELAR TEMPORIZADOR ANTERIOR
    // =====================================================
    if (temporizadorNotificacion) {
        clearTimeout(
            temporizadorNotificacion
        );
        temporizadorNotificacion = null;
    }

    // =====================================================
    // LIMPIAR TIPOS ANTERIORES
    // =====================================================
    notification.classList.remove(
        "notification-success",
        "notification-error",
        "notification-warning",
        "notification-info"
    );


    // =====================================================
    // AGREGAR TIPO
    // =====================================================
    notification.classList.add(`notification-${tipo}`);

    // =====================================================
    // TÍTULO Y MENSAJE
    // =====================================================
    title.textContent = titulo;
    message.textContent = mensaje;


    // =====================================================
    // ICONO
    // =====================================================
    if (tipo === "success") {icon.textContent = "✓";} 
    else if (tipo === "warning") {icon.textContent = "!";} 
    else if (tipo === "error") {icon.textContent = "×";} 
    else {icon.textContent = "i";}


    // =====================================================
    // MOSTRAR
    // =====================================================
    notification.classList.add("show");

    // =====================================================
    // CERRAR AUTOMÁTICAMENTE
    // =====================================================
    temporizadorNotificacion =
        setTimeout(
            () => {
                cerrarNotificacion();
            },
            4500
        );
}

// =========================================================
// CERRAR NOTIFICACIÓN
// =========================================================
function cerrarNotificacion() {
    const notification = document.getElementById( "notification");
    if (!notification) {return;}

    // =====================================================
    // CANCELAR TEMPORIZADOR
    // =====================================================
    if (temporizadorNotificacion) {
        clearTimeout(temporizadorNotificacion);
        temporizadorNotificacion = null;
    }

    // =====================================================
    // OCULTAR
    // =====================================================
    notification.classList.remove("show");
}


// =========================================================
// CARGAR NOTIFICACIÓN DESDE SESSION STORAGE
// =========================================================
function cargarNotificacion() {
    const notificacion =sessionStorage.getItem("notificacion");

    // =====================================================
    // NO EXISTE
    // =====================================================
    if (!notificacion) {return;}
    try {
        const datos =JSON.parse(notificacion);

        // =================================================
        // VERIFICAR DATOS
        // =================================================
        if (!datos.tipo || !datos.titulo || !datos.mensaje) {
            console.warn("La notificación almacenada no tiene un formato válido.");
            return;
        }

        // =================================================
        // MOSTRAR
        // =================================================
        mostrarNotificacion(datos.tipo, datos.titulo, datos.mensaje);

    } catch (error) {
        console.error("Error al leer la notificación:",error);

    } finally {

        // ================================================
        // ELIMINAR DEL SESSION STORAGE
        // ================================================
        sessionStorage.removeItem("notificacion");
    }
}

document.addEventListener("DOMContentLoaded", () => {
    cargarNotificacion();
});