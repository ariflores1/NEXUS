-- Tabla para adjuntos de mensajes (no modifica mensaje_chat)
CREATE TABLE IF NOT EXISTS bdnexus.mensaje_archivo (
    id_archivo SERIAL PRIMARY KEY,
    mensaje_id INTEGER NOT NULL REFERENCES bdnexus.mensaje_chat(id_mensaje) ON DELETE CASCADE,
    nombre_original VARCHAR(255) NOT NULL,
    ruta TEXT NOT NULL,
    mime VARCHAR(100) NOT NULL,
    tamano INTEGER NOT NULL,
    tipo_general VARCHAR(20) NOT NULL, -- 'image','audio','file'
    creado TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
-- Ejecutar estas consultas en tu base de datos PostgreSQL

-- Tabla para votaciones
CREATE TABLE bdnexus.votacion (
    id_votacion SERIAL PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,
    descripcion TEXT,
    fecha_inicio TIMESTAMP NOT NULL,
    fecha_cierre TIMESTAMP NOT NULL,
    usuario_id INTEGER REFERENCES bdnexus.usuario(id_usuario),
    fecha_creacion TIMESTAMP DEFAULT NOW(),
    estado VARCHAR(20) DEFAULT 'activa'
);

-- Tabla para opciones de votación
CREATE TABLE bdnexus.opcion_votacion (
    id_opcion SERIAL PRIMARY KEY,
    votacion_id INTEGER REFERENCES bdnexus.votacion(id_votacion) ON DELETE CASCADE,
    texto_opcion VARCHAR(255) NOT NULL
);

-- Tabla para votos
CREATE TABLE bdnexus.voto (
    id_voto SERIAL PRIMARY KEY,
    votacion_id INTEGER REFERENCES bdnexus.votacion(id_votacion) ON DELETE CASCADE,
    opcion_id INTEGER REFERENCES bdnexus.opcion_votacion(id_opcion) ON DELETE CASCADE,
    usuario_id INTEGER REFERENCES bdnexus.usuario(id_usuario),
    fecha_voto TIMESTAMP DEFAULT NOW(),
    UNIQUE(votacion_id, usuario_id) -- Evita votos duplicados
);
-- Agregar columnas faltantes a la tabla votacion
ALTER TABLE bdnexus.votacion 
ADD COLUMN IF NOT EXISTS fecha_cierre TIMESTAMP;

ALTER TABLE bdnexus.votacion 
ADD COLUMN IF NOT EXISTS fecha_inicio TIMESTAMP;

ALTER TABLE bdnexus.votacion 
ADD COLUMN IF NOT EXISTS descripcion TEXT;

ALTER TABLE bdnexus.votacion 
ADD COLUMN IF NOT EXISTS estado VARCHAR(20) DEFAULT 'activa';

ALTER TABLE bdnexus.votacion 
ADD COLUMN IF NOT EXISTS fecha_creacion TIMESTAMP DEFAULT NOW();

-- Ver la estructura de la tabla votacion
SELECT column_name, data_type, is_nullable, column_default
FROM information_schema.columns 
WHERE table_schema = 'bdnexus' AND table_name = 'votacion'
ORDER BY ordinal_position;

-- Eliminar tablas si existen (en orden correcto por dependencias)
DROP TABLE IF EXISTS bdnexus.voto CASCADE;
DROP TABLE IF EXISTS bdnexus.opcion_votacion CASCADE;
DROP TABLE IF EXISTS bdnexus.votacion CASCADE;

-- Crear tabla de votaciones
CREATE TABLE bdnexus.votacion (
    id_votacion SERIAL PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,
    descripcion TEXT,
    fecha_inicio TIMESTAMP NOT NULL,
    fecha_cierre TIMESTAMP NOT NULL,
    usuario_id INTEGER REFERENCES bdnexus.usuario(id_usuario),
    fecha_creacion TIMESTAMP DEFAULT NOW(),
    estado VARCHAR(20) DEFAULT 'activa'
);

-- Crear tabla de opciones
CREATE TABLE bdnexus.opcion_votacion (
    id_opcion SERIAL PRIMARY KEY,
    votacion_id INTEGER REFERENCES bdnexus.votacion(id_votacion) ON DELETE CASCADE,
    texto_opcion VARCHAR(255) NOT NULL
);

-- Crear tabla de votos
CREATE TABLE bdnexus.voto (
    id_voto SERIAL PRIMARY KEY,
    votacion_id INTEGER REFERENCES bdnexus.votacion(id_votacion) ON DELETE CASCADE,
    opcion_id INTEGER REFERENCES bdnexus.opcion_votacion(id_opcion) ON DELETE CASCADE,
    usuario_id INTEGER REFERENCES bdnexus.usuario(id_usuario),
    fecha_voto TIMESTAMP DEFAULT NOW(),
    UNIQUE(votacion_id, usuario_id)
);


-- PRIMERO: Verificar qué tablas de votación tienes AHORA
SELECT table_name, table_type 
FROM information_schema.tables 
WHERE table_schema = 'bdnexus' 
AND (table_name LIKE '%voto%' OR table_name LIKE '%votacion%')
ORDER BY table_name;

-- SEGUNDO: Recrear SOLO las que faltan de forma segura
-- Tabla votacion (si no existe)
CREATE TABLE IF NOT EXISTS bdnexus.votacion (
    id_votacion SERIAL PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,
    descripcion TEXT,
    fecha_inicio TIMESTAMP NOT NULL DEFAULT NOW(),
    fecha_cierre TIMESTAMP NOT NULL DEFAULT (NOW() + INTERVAL '7 days'),
    usuario_id INTEGER REFERENCES bdnexus.usuario(id_usuario),
    fecha_creacion TIMESTAMP DEFAULT NOW(),
    estado VARCHAR(20) DEFAULT 'activa'
);

-- Tabla opcion_votacion (si no existe)  
CREATE TABLE IF NOT EXISTS bdnexus.opcion_votacion (
    id_opcion SERIAL PRIMARY KEY,
    votacion_id INTEGER REFERENCES bdnexus.votacion(id_votacion) ON DELETE CASCADE,
    texto_opcion VARCHAR(255) NOT NULL
);

-- Tabla voto (si no existe)
CREATE TABLE IF NOT EXISTS bdnexus.voto (
    id_voto SERIAL PRIMARY KEY,
    votacion_id INTEGER REFERENCES bdnexus.votacion(id_votacion) ON DELETE CASCADE,
    opcion_id INTEGER REFERENCES bdnexus.opcion_votacion(id_opcion) ON DELETE CASCADE,
    usuario_id INTEGER REFERENCES bdnexus.usuario(id_usuario),
    fecha_voto TIMESTAMP DEFAULT NOW(),
    UNIQUE(votacion_id, usuario_id)
);

-- TERCERO: Verificar que se crearon correctamente
SELECT table_name 
FROM information_schema.tables 
WHERE table_schema = 'bdnexus' 
AND table_name IN ('votacion', 'opcion_votacion', 'voto');