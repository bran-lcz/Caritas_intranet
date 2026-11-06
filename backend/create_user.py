# ============================================================
# CÁRITAS 2.0 — SCRIPT PARA CREAR USUARIO HOST MASTER (POSTGRESQL)
# ============================================================

from database.models import create_tables_users
from table_data.users import create_user


def main():
    # Asegurar que las tablas existan en PostgreSQL
    create_tables_users()

    print("===================================")
    print("    Crear usuario Host Master")
    print("===================================")

    name = "Administrador"
    lastname = "Host"
    username = "admin"
    rut = "12345678-9"
    email = "coriab42@gmail.com"
    password = "123456"

    if not all([name, lastname, username, rut, email, password]):
        print("Error: todos los campos son obligatorios.")
        return

    if len(password) < 6:
        print("Error: usa una contraseña de al menos 6 caracteres.")
        return

    try:
        user_id = create_user(
            rut=rut,
            name=name,
            lastname=lastname,
            username=username,
            email=email,
            password=password,
            role="Host Master",
            house="Administración central"
        )

        print("\n¡Host Master creado correctamente!")
        print(f"ID del usuario: {user_id}")

    except Exception as e:
        print(
            f"\nError al registrar el usuario (es probable que el correo o usuario yaexistan): {e}"
        )


if __name__ == "__main__":
    main()
