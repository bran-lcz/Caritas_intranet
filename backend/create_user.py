import sqlite3

from database.models import create_tables_users
from table_data.users import create_user


def main():
    # Asegurar que la base de datos y la tabla existan
    create_tables_users()

    print("===================================")
    print("   Crear usuario Host Master")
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
            name= name,
            lastname= lastname,
            username= username,
            rut = rut,
            email= email,
            password= password,
            role= "Host Master",
            house= "Administración central"
        )

        print("\n¡Host Master creado correctamente!")
        print(f"ID del usuario: {user_id}")

    except sqlite3.IntegrityError:
        print(
            "\nError: ese nombre de usuario o correo "
            "ya está registrado."
        )


if __name__ == "__main__":
    main()