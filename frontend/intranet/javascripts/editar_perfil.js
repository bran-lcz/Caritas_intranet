// ============================================================
// EDITAR PERFIL
// ============================================================

document.addEventListener("submit", async (event) => {
    // Escuchar únicamente cuando el formulario enviado sea #form-editar-perfil
    if (!event.target || event.target.id !== "form-editar-perfil") {
        return;
    }

    // Prevenir recarga nativa del formulario
    event.preventDefault();

    // ====================================================
    // OBTENER VALORES DE CAMPOS
    // ====================================================
    const nombre = document.getElementById("nombre")?.value.trim() || "";
    const apellido = document.getElementById("apellido")?.value.trim() || "";
    const rut = document.getElementById("rut")?.value.trim() || "";
    const username = document.getElementById("username")?.value.trim() || "";
    const email = document.getElementById("email")?.value.trim() || "";

    const passwordActual = document.getElementById("password_actual")?.value || "";
    const passwordNueva = document.getElementById("password_nueva")?.value || "";
    const passwordConfirmar = document.getElementById("password_confirmar")?.value || "";

    // ====================================================
    // COMPROBAR CONTRASEÑAS
    // ====================================================
    if (passwordNueva !== "" && passwordNueva !== passwordConfirmar) {
        mostrarNotificacion(
            "error",
            "Contraseñas",
            "Las nuevas contraseñas no coinciden."
        );
        return;
    }

    // ====================================================
    // ARMAR PAYLOAD DE DATOS
    // ====================================================
    const datos = {
        name: nombre,
        lastname: apellido,
        username: username,
        rut: rut,
        email: email
    };

    if (passwordNueva !== "") {
        datos.current_password = passwordActual;
        datos.new_password = passwordNueva;
    }

    // ====================================================
    // ENVIAR PETICIÓN A PHP
    // ====================================================
    try {
        // Ruta absoluta para evitar fallos de ruta según la vista activa
        const response = await fetch("/includes/actualizar_perfil.php", {
            method: "PUT",
            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json"
            },
            body: JSON.stringify(datos)
        });

        const textoRespuesta = await response.text();
        let resultado;

        try {
            resultado = JSON.parse(textoRespuesta);
        } catch (e) {
            console.error("Respuesta no es JSON válido:", textoRespuesta);
            mostrarNotificacion(
                "error",
                "Error de Servidor",
                "El servidor devolvió una respuesta inesperada."
            );
            return; // Interrumpe la ejecución para no caer en el catch externo
        }

        if (!response.ok || !resultado.success) {
            mostrarNotificacion(
                "error",
                "No se pudo actualizar",
                resultado.message ?? "Ocurrió un error al actualizar el perfil."
            );
            return;
        }

        // =================================================
        // ÉXITO: ACTUALIZAR TOPBAR, GUARDAR NOTIFICACIÓN Y REDIRECCIONAR
        // =================================================

        // Actualizar el nombre en la topbar
        const botonPerfilTexto = document.querySelector("#boton-perfil span:last-child");
        if (botonPerfilTexto && resultado.user && resultado.user.username) {
            botonPerfilTexto.textContent = resultado.user.username;
        }

        // Determinar el mensaje según si se modificó la contraseña
        const mensajeExito = passwordNueva !== ""
            ? "Tu información y contraseña se actualizaron correctamente."
            : "Tu información de perfil se actualizó correctamente.";

        guardarNotificacion(
            "success",
            "Perfil actualizado",
            mensajeExito
        );

        // Redireccionar automáticamente al inicio de la intranet
        window.location.href = "intranet/pages/intranet.php?vista=inicio";

    } catch (error) {
        console.error("Error en la conexión:", error);

        mostrarNotificacion(
            "error",
            "Error",
            "No se pudo conectar con el servidor."
        );
    }
});