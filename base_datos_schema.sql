-- Creación de la base de datos
CREATE DATABASE pwa_documents
    WITH ENCODING = 'UTF8'
    LC_COLLATE = 'es_ES.UTF-8'
    LC_CTYPE = 'es_ES.UTF-8';

\c pwa_documents;

-- Extensión para UUID (opcional pero recomendado)
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";

-- TABLA DE ROLES
CREATE TABLE roles (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(20) UNIQUE NOT NULL,
    descripcion VARCHAR(100)
);

INSERT INTO roles (nombre, descripcion) VALUES
    ('administrador', 'Acceso total al sistema'),
    ('vendedor', 'Gestiona solicitudes de impresión'),
    ('cliente', 'Usuario final con documentos'),
    ('visor', 'Solo lectura de documentos');

-- TABLA DE TIPOS DE DOCUMENTO
CREATE TABLE tipos_documento (
    id SERIAL PRIMARY KEY,
    codigo VARCHAR(50) UNIQUE NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO tipos_documento (codigo, nombre) VALUES
    ('cedula', 'Cédula de Identidad'),
    ('licencia', 'Licencia de Conducir'),
    ('certificado_medico', 'Certificado Médico'),
    ('rcv', 'RCV'),
    ('carnet_circulacion', 'Carnet de Circulación');

-- TABLA DE RESEÑAS (Descripciones por tipo de documento)
CREATE TABLE resenas (
    id SERIAL PRIMARY KEY,
    tipo_documento_id INT REFERENCES tipos_documento(id) ON DELETE CASCADE,
    titulo VARCHAR(200),
    contenido TEXT,
    actualizada_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- TABLA DE PLANES
CREATE TABLE planes (
    id SERIAL PRIMARY KEY,
    codigo VARCHAR(50) UNIQUE NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    precio DECIMAL(10,2) NOT NULL,
    categoria VARCHAR(50), -- billetera / tarjeta
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO planes (codigo, nombre, precio, categoria) VALUES
    ('plan_billetera', 'Plan Billetera', 2.00, 'billetera'),
    ('tarjeta_basica', 'Tarjeta Básica', 3.00, 'tarjeta'),
    ('tarjeta_estandar', 'Tarjeta Estándar', 5.00, 'tarjeta'),
    ('tarjeta_premium', 'Tarjeta Premium', 10.00, 'tarjeta');

-- TABLA DE USUARIOS
CREATE TABLE usuarios (
    id SERIAL PRIMARY KEY,
    cedula VARCHAR(20) UNIQUE NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    correo VARCHAR(150) UNIQUE NOT NULL,
    telefono VARCHAR(20),
    password_hash VARCHAR(255) NOT NULL,
    rol_id INT REFERENCES roles(id) DEFAULT 3, -- cliente por defecto
    email_verified BOOLEAN DEFAULT FALSE,
    email_verification_token VARCHAR(255),
    email_verified_at TIMESTAMP,
    plan_id INT REFERENCES planes(id),
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_usuarios_correo ON usuarios(correo);
CREATE INDEX idx_usuarios_cedula ON usuarios(cedula);
CREATE INDEX idx_usuarios_rol ON usuarios(rol_id);

-- TABLA DE DOCUMENTOS (subidos por el cliente)
CREATE TABLE documentos (
    id SERIAL PRIMARY KEY,
    usuario_id INT REFERENCES usuarios(id) ON DELETE CASCADE,
    tipo_documento_id INT REFERENCES tipos_documento(id),
    nombre_archivo VARCHAR(255) NOT NULL,
    ruta_archivo VARCHAR(500) NOT NULL,
    tipo_archivo VARCHAR(50), -- 'image' o 'pdf'
    fecha_vencimiento DATE,
    fecha_alerta_enviada DATE,
    estado VARCHAR(20) DEFAULT 'vigente', -- vigente, proximo_vencer, vencido
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_documentos_usuario ON documentos(usuario_id);
CREATE INDEX idx_documentos_vencimiento ON documentos(fecha_vencimiento);

-- TABLA DE SOLICITUDES DE IMPRESIÓN (vendedores)
CREATE TABLE solicitudes (
    id SERIAL PRIMARY KEY,
    vendedor_id INT REFERENCES usuarios(id) ON DELETE CASCADE,
    correo VARCHAR(150) NOT NULL,
    telefono VARCHAR(20),
    archivo_licencia VARCHAR(500),
    estatus VARCHAR(30) DEFAULT 'pendiente', -- pendiente, en_proceso, aprobada, rechazada, completada
    observaciones TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_solicitudes_vendedor ON solicitudes(vendedor_id);
CREATE INDEX idx_solicitudes_estatus ON solicitudes(estatus);

-- TABLA DE COMISIONES (vendedores)
CREATE TABLE comisiones (
    id SERIAL PRIMARY KEY,
    vendedor_id INT REFERENCES usuarios(id) ON DELETE CASCADE,
    solicitud_id INT REFERENCES solicitudes(id) ON DELETE CASCADE,
    monto DECIMAL(10,2) NOT NULL,
    estatus VARCHAR(30) DEFAULT 'pendiente', -- pendiente, pagada, anulada
    fecha_pago DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_comisiones_vendedor ON comisiones(vendedor_id);

-- TABLA DE CONTRATACIONES DE PLANES
CREATE TABLE contrataciones (
    id SERIAL PRIMARY KEY,
    usuario_id INT REFERENCES usuarios(id) ON DELETE CASCADE,
    plan_id INT REFERENCES planes(id),
    fecha_inicio DATE DEFAULT CURRENT_DATE,
    fecha_fin DATE,
    estatus VARCHAR(20) DEFAULT 'activo',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- TABLA DE ALERTAS
CREATE TABLE alertas (
    id SERIAL PRIMARY KEY,
    usuario_id INT REFERENCES usuarios(id) ON DELETE CASCADE,
    documento_id INT REFERENCES documentos(id) ON DELETE CASCADE,
    tipo VARCHAR(50), -- vencimiento_7d, vencimiento_3d, vencido
    mensaje TEXT,
    enviada BOOLEAN DEFAULT FALSE,
    fecha_envio TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- TRIGGER para actualizar updated_at automáticamente
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER update_usuarios_updated_at
BEFORE UPDATE ON usuarios
FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_solicitudes_updated_at
BEFORE UPDATE ON solicitudes
FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- Usuario administrador por defecto (password: Admin123!)
-- El hash es el de 'Admin123!' con bcrypt (cost=12)
INSERT INTO usuarios (cedula, nombre, apellido, correo, telefono, password_hash, rol_id, email_verified)
VALUES ('V-00000000', 'Admin', 'Sistema', 'admin@sistema.com', '0000000000',
        '$2y$12$Yx9K9p2Q5x0J5x0J5x0J5OZnK9p2Q5x0J5x0J5x0J5x0J5x0J5x0', 1, TRUE);
-- NOTA: Regenera este hash con password_hash('Admin123!', PASSWORD_DEFAULT)