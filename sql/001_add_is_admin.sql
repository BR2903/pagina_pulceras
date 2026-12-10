-- Migración: rol de administrador en la tabla usuarios.
-- Ejecutar UNA vez en la base de datos (local y JawsDB) ANTES de desplegar este cambio.
ALTER TABLE usuarios ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0;

-- Marcar tu cuenta como administrador (reemplaza el email por el de tu cuenta admin):
-- UPDATE usuarios SET is_admin = 1 WHERE email = 'TU_EMAIL_ADMIN';
