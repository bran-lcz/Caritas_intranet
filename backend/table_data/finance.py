# ===========================================
# FINANZAS — DATOS DE DOCUMENTOS
# ===========================================

from database.database import get_connection


def create_generated_document(
    user_id,
    module,
    document_type,
    related_id,
    filename,
    storage_path,
    mime_type,
    file_size,
    sha256,
    status,
    created_at,
):
    connection = get_connection()

    try:
        cursor = connection.execute(
            """
            INSERT INTO generated_documents (
                user_id,
                module,
                document_type,
                related_id,
                filename,
                storage_path,
                mime_type,
                file_size,
                sha256,
                status,
                created_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            """,
            (
                user_id,
                module,
                document_type,
                related_id,
                filename,
                storage_path,
                mime_type,
                file_size,
                sha256,
                status,
                created_at,
            ),
        )

        connection.commit()
        return cursor.lastrowid

    except Exception:
        connection.rollback()
        raise

    finally:
        connection.close()


def get_documents_by_user(user_id):
    connection = get_connection()

    try:
        rows = connection.execute(
            """
            SELECT
                id,
                user_id,
                module,
                document_type,
                related_id,
                filename,
                mime_type,
                file_size,
                sha256,
                status,
                created_at,
                updated_at
            FROM generated_documents
            WHERE user_id = ?
            ORDER BY id DESC
            """,
            (user_id,),
        ).fetchall()

        return [dict(row) for row in rows]

    finally:
        connection.close()


def get_document_by_id_for_user(document_id, user_id):
    connection = get_connection()

    try:
        row = connection.execute(
            """
            SELECT
                id,
                user_id,
                module,
                document_type,
                filename,
                storage_path,
                mime_type,
                file_size,
                sha256,
                status,
                created_at
            FROM generated_documents
            WHERE id = ?
              AND user_id = ?
            LIMIT 1
            """,
            (document_id, user_id),
        ).fetchone()

        return dict(row) if row else None

    finally:
        connection.close()