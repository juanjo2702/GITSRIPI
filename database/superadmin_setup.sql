-- Script para agregar el rol Superadmin y un usuario de prueba
-- Ejecutar este script en la base de datos

-- 1. Insertar rol Académico si no existe (ID 4)
INSERT INTO rols (id, nombre, descripcion, created_at, updated_at)
SELECT 4, 'Academico', 'Estudiante con permisos para crear, gestionar y aplicar encuestas.', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM rols WHERE id = 4);

-- 2. Insertar rol Superadmin si no existe (ID 5)
INSERT INTO rols (id, nombre, descripcion, created_at, updated_at)
SELECT 5, 'Superadmin', 'Gestiona nuevos usuarios admin y funcionalidades exclusivas.', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM rols WHERE id = 5);

-- 3. Crear un usuario Superadmin de prueba (opcional)
-- Usuario: superadmin
-- Contraseña: superadmin123 (cambiar después del primer login)
INSERT INTO usuarios (rol_id, nombres, apellidos, usuario, password, estado, password_changed_at, created_at, updated_at)
SELECT 5, 'SUPER', 'ADMIN', 'superadmin', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/LewY5GyYQYIXgK0Ky', 1, NULL, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM usuarios WHERE usuario = 'superadmin');

-- Nota: La contraseña hasheada corresponde a 'superadmin123'
-- El usuario deberá cambiar su contraseña en el primer inicio de sesión
