--
-- PostgreSQL database dump
--

\restrict nPv28ML7o3O7HO5yL60d8VxBPqPryy7AgPpFEKhowmpM3c2wASmsEYhqQzWnWRF

-- Dumped from database version 17.6
-- Dumped by pg_dump version 17.6

-- Started on 2025-10-29 23:42:23

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- TOC entry 6 (class 2615 OID 25593)
-- Name: bdnexus; Type: SCHEMA; Schema: -; Owner: postgres
--

CREATE SCHEMA bdnexus;


ALTER SCHEMA bdnexus OWNER TO postgres;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- TOC entry 219 (class 1259 OID 25604)
-- Name: acceso_vehicular; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.acceso_vehicular (
    fecha_salida timestamp without time zone,
    id_acceso integer NOT NULL,
    vehiculo_id integer,
    fecha_ingreso timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE bdnexus.acceso_vehicular OWNER TO postgres;

--
-- TOC entry 218 (class 1259 OID 25603)
-- Name: acceso_vehicular_id_acceso_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.acceso_vehicular_id_acceso_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.acceso_vehicular_id_acceso_seq OWNER TO postgres;

--
-- TOC entry 5390 (class 0 OID 0)
-- Dependencies: 218
-- Name: acceso_vehicular_id_acceso_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.acceso_vehicular_id_acceso_seq OWNED BY bdnexus.acceso_vehicular.id_acceso;


--
-- TOC entry 221 (class 1259 OID 25612)
-- Name: alerta_seguridad; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.alerta_seguridad (
    personal_id integer,
    id_alerta integer NOT NULL,
    nivel_alerta character varying(20),
    descripcion text NOT NULL,
    fecha_alerta timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE bdnexus.alerta_seguridad OWNER TO postgres;

--
-- TOC entry 220 (class 1259 OID 25611)
-- Name: alerta_seguridad_id_alerta_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.alerta_seguridad_id_alerta_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.alerta_seguridad_id_alerta_seq OWNER TO postgres;

--
-- TOC entry 5391 (class 0 OID 0)
-- Dependencies: 220
-- Name: alerta_seguridad_id_alerta_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.alerta_seguridad_id_alerta_seq OWNED BY bdnexus.alerta_seguridad.id_alerta;


--
-- TOC entry 289 (class 1259 OID 26264)
-- Name: anuncio; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.anuncio (
    id_anuncio integer NOT NULL,
    titulo character varying(200) NOT NULL,
    contenido text NOT NULL,
    tipo character varying(50) DEFAULT 'general'::character varying,
    usuario_id integer,
    fecha_publicacion timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    fecha_expiracion date,
    prioridad character varying(20) DEFAULT 'normal'::character varying,
    estado character varying(20) DEFAULT 'activo'::character varying
);


ALTER TABLE bdnexus.anuncio OWNER TO postgres;

--
-- TOC entry 288 (class 1259 OID 26263)
-- Name: anuncio_id_anuncio_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.anuncio_id_anuncio_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.anuncio_id_anuncio_seq OWNER TO postgres;

--
-- TOC entry 5392 (class 0 OID 0)
-- Dependencies: 288
-- Name: anuncio_id_anuncio_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.anuncio_id_anuncio_seq OWNED BY bdnexus.anuncio.id_anuncio;


--
-- TOC entry 223 (class 1259 OID 25622)
-- Name: area; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.area (
    nombre character varying(100) NOT NULL,
    capacidad integer,
    servicio_id integer,
    descripcion text,
    id_area integer NOT NULL
);


ALTER TABLE bdnexus.area OWNER TO postgres;

--
-- TOC entry 222 (class 1259 OID 25621)
-- Name: area_id_area_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.area_id_area_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.area_id_area_seq OWNER TO postgres;

--
-- TOC entry 5393 (class 0 OID 0)
-- Dependencies: 222
-- Name: area_id_area_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.area_id_area_seq OWNED BY bdnexus.area.id_area;


--
-- TOC entry 225 (class 1259 OID 25631)
-- Name: auditoria; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.auditoria (
    fecha timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    operacion character varying(20),
    tabla_afectada character varying(100),
    datos_nuevos jsonb,
    usuario_id integer,
    datos_anteriores jsonb,
    id_auditoria integer NOT NULL
);


ALTER TABLE bdnexus.auditoria OWNER TO postgres;

--
-- TOC entry 224 (class 1259 OID 25630)
-- Name: auditoria_id_auditoria_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.auditoria_id_auditoria_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.auditoria_id_auditoria_seq OWNER TO postgres;

--
-- TOC entry 5394 (class 0 OID 0)
-- Dependencies: 224
-- Name: auditoria_id_auditoria_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.auditoria_id_auditoria_seq OWNED BY bdnexus.auditoria.id_auditoria;


--
-- TOC entry 313 (class 1259 OID 26515)
-- Name: avisos; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.avisos (
    id_aviso integer NOT NULL,
    tipo_aviso character varying(50) DEFAULT 'incidencia'::character varying,
    titulo character varying(255) NOT NULL,
    descripcion text NOT NULL,
    prioridad character varying(20),
    estado character varying(50) DEFAULT 'activo'::character varying,
    fecha_creacion timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    id_incidente integer,
    ubicacion character varying(255)
);


ALTER TABLE bdnexus.avisos OWNER TO postgres;

--
-- TOC entry 312 (class 1259 OID 26514)
-- Name: avisos_id_aviso_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.avisos_id_aviso_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.avisos_id_aviso_seq OWNER TO postgres;

--
-- TOC entry 5395 (class 0 OID 0)
-- Dependencies: 312
-- Name: avisos_id_aviso_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.avisos_id_aviso_seq OWNED BY bdnexus.avisos.id_aviso;


--
-- TOC entry 227 (class 1259 OID 25641)
-- Name: bloqueo_area; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.bloqueo_area (
    area_id integer,
    motivo text NOT NULL,
    fecha_inicio date NOT NULL,
    fecha_fin date NOT NULL,
    fecha_creacion timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    id_bloqueo integer NOT NULL
);


ALTER TABLE bdnexus.bloqueo_area OWNER TO postgres;

--
-- TOC entry 226 (class 1259 OID 25640)
-- Name: bloqueo_area_id_bloqueo_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.bloqueo_area_id_bloqueo_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.bloqueo_area_id_bloqueo_seq OWNER TO postgres;

--
-- TOC entry 5396 (class 0 OID 0)
-- Dependencies: 226
-- Name: bloqueo_area_id_bloqueo_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.bloqueo_area_id_bloqueo_seq OWNED BY bdnexus.bloqueo_area.id_bloqueo;


--
-- TOC entry 318 (class 1259 OID 33834)
-- Name: boleta_pago_id_boleta_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.boleta_pago_id_boleta_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.boleta_pago_id_boleta_seq OWNER TO postgres;

--
-- TOC entry 295 (class 1259 OID 26354)
-- Name: buzon_digital; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.buzon_digital (
    id_queja integer NOT NULL,
    usuario_id integer,
    residente_id integer,
    tipo character varying(50) NOT NULL,
    asunto character varying(200) NOT NULL,
    descripcion text NOT NULL,
    archivos_adjuntos jsonb,
    fecha_creacion timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    estado character varying(20) DEFAULT 'pendiente'::character varying,
    respuesta_admin text,
    fecha_respuesta timestamp without time zone,
    admin_id integer
);


ALTER TABLE bdnexus.buzon_digital OWNER TO postgres;

--
-- TOC entry 294 (class 1259 OID 26353)
-- Name: buzon_digital_id_queja_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.buzon_digital_id_queja_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.buzon_digital_id_queja_seq OWNER TO postgres;

--
-- TOC entry 5397 (class 0 OID 0)
-- Dependencies: 294
-- Name: buzon_digital_id_queja_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.buzon_digital_id_queja_seq OWNED BY bdnexus.buzon_digital.id_queja;


--
-- TOC entry 229 (class 1259 OID 25651)
-- Name: clasificacion_incidencia; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.clasificacion_incidencia (
    fecha_clasificacion timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    id_clasificacion integer NOT NULL,
    incidencia_id integer,
    personal_id integer,
    tipo_id integer
);


ALTER TABLE bdnexus.clasificacion_incidencia OWNER TO postgres;

--
-- TOC entry 228 (class 1259 OID 25650)
-- Name: clasificacion_incidencia_id_clasificacion_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.clasificacion_incidencia_id_clasificacion_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.clasificacion_incidencia_id_clasificacion_seq OWNER TO postgres;

--
-- TOC entry 5398 (class 0 OID 0)
-- Dependencies: 228
-- Name: clasificacion_incidencia_id_clasificacion_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.clasificacion_incidencia_id_clasificacion_seq OWNED BY bdnexus.clasificacion_incidencia.id_clasificacion;


--
-- TOC entry 279 (class 1259 OID 25994)
-- Name: comunicacion_anuncio; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.comunicacion_anuncio (
    id_anuncio integer NOT NULL,
    titulo character varying(255),
    contenido text,
    autor_id integer,
    fecha timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE bdnexus.comunicacion_anuncio OWNER TO postgres;

--
-- TOC entry 278 (class 1259 OID 25993)
-- Name: comunicacion_anuncio_id_anuncio_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.comunicacion_anuncio_id_anuncio_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.comunicacion_anuncio_id_anuncio_seq OWNER TO postgres;

--
-- TOC entry 5399 (class 0 OID 0)
-- Dependencies: 278
-- Name: comunicacion_anuncio_id_anuncio_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.comunicacion_anuncio_id_anuncio_seq OWNED BY bdnexus.comunicacion_anuncio.id_anuncio;


--
-- TOC entry 285 (class 1259 OID 26023)
-- Name: comunicacion_buzon; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.comunicacion_buzon (
    id_buzon integer NOT NULL,
    usuario_id integer,
    tipo character varying(50),
    titulo character varying(255),
    mensaje text,
    estado character varying(50) DEFAULT 'Pendiente'::character varying,
    respuesta text,
    fecha timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE bdnexus.comunicacion_buzon OWNER TO postgres;

--
-- TOC entry 284 (class 1259 OID 26022)
-- Name: comunicacion_buzon_id_buzon_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.comunicacion_buzon_id_buzon_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.comunicacion_buzon_id_buzon_seq OWNER TO postgres;

--
-- TOC entry 5400 (class 0 OID 0)
-- Dependencies: 284
-- Name: comunicacion_buzon_id_buzon_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.comunicacion_buzon_id_buzon_seq OWNED BY bdnexus.comunicacion_buzon.id_buzon;


--
-- TOC entry 287 (class 1259 OID 26034)
-- Name: comunicacion_chat; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.comunicacion_chat (
    id_mensaje integer NOT NULL,
    usuario_id integer,
    nombre_usuario character varying(200),
    mensaje text,
    fecha timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE bdnexus.comunicacion_chat OWNER TO postgres;

--
-- TOC entry 286 (class 1259 OID 26033)
-- Name: comunicacion_chat_id_mensaje_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.comunicacion_chat_id_mensaje_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.comunicacion_chat_id_mensaje_seq OWNER TO postgres;

--
-- TOC entry 5401 (class 0 OID 0)
-- Dependencies: 286
-- Name: comunicacion_chat_id_mensaje_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.comunicacion_chat_id_mensaje_seq OWNED BY bdnexus.comunicacion_chat.id_mensaje;


--
-- TOC entry 281 (class 1259 OID 26004)
-- Name: comunicacion_votacion; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.comunicacion_votacion (
    id_votacion integer NOT NULL,
    titulo character varying(255),
    descripcion text,
    opciones jsonb,
    fecha_creacion timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    activa boolean DEFAULT true
);


ALTER TABLE bdnexus.comunicacion_votacion OWNER TO postgres;

--
-- TOC entry 280 (class 1259 OID 26003)
-- Name: comunicacion_votacion_id_votacion_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.comunicacion_votacion_id_votacion_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.comunicacion_votacion_id_votacion_seq OWNER TO postgres;

--
-- TOC entry 5402 (class 0 OID 0)
-- Dependencies: 280
-- Name: comunicacion_votacion_id_votacion_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.comunicacion_votacion_id_votacion_seq OWNED BY bdnexus.comunicacion_votacion.id_votacion;


--
-- TOC entry 283 (class 1259 OID 26015)
-- Name: comunicacion_voto; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.comunicacion_voto (
    id_voto integer NOT NULL,
    votacion_id integer,
    usuario_id integer,
    opcion character varying(255),
    fecha timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE bdnexus.comunicacion_voto OWNER TO postgres;

--
-- TOC entry 282 (class 1259 OID 26014)
-- Name: comunicacion_voto_id_voto_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.comunicacion_voto_id_voto_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.comunicacion_voto_id_voto_seq OWNER TO postgres;

--
-- TOC entry 5403 (class 0 OID 0)
-- Dependencies: 282
-- Name: comunicacion_voto_id_voto_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.comunicacion_voto_id_voto_seq OWNED BY bdnexus.comunicacion_voto.id_voto;


--
-- TOC entry 297 (class 1259 OID 26380)
-- Name: config_notificacion; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.config_notificacion (
    id_config integer NOT NULL,
    tipo_evento character varying(100) NOT NULL,
    titulo character varying(200) NOT NULL,
    mensaje text NOT NULL,
    canal character varying(50) DEFAULT 'ambos'::character varying,
    activo boolean DEFAULT true,
    usuario_creador integer,
    fecha_creacion timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE bdnexus.config_notificacion OWNER TO postgres;

--
-- TOC entry 296 (class 1259 OID 26379)
-- Name: config_notificacion_id_config_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.config_notificacion_id_config_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.config_notificacion_id_config_seq OWNER TO postgres;

--
-- TOC entry 5404 (class 0 OID 0)
-- Dependencies: 296
-- Name: config_notificacion_id_config_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.config_notificacion_id_config_seq OWNED BY bdnexus.config_notificacion.id_config;


--
-- TOC entry 231 (class 1259 OID 25659)
-- Name: configuracion_sistema; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.configuracion_sistema (
    descripcion text,
    clave character varying(100) NOT NULL,
    id_config integer NOT NULL,
    valor text
);


ALTER TABLE bdnexus.configuracion_sistema OWNER TO postgres;

--
-- TOC entry 230 (class 1259 OID 25658)
-- Name: configuracion_sistema_id_config_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.configuracion_sistema_id_config_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.configuracion_sistema_id_config_seq OWNER TO postgres;

--
-- TOC entry 5405 (class 0 OID 0)
-- Dependencies: 230
-- Name: configuracion_sistema_id_config_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.configuracion_sistema_id_config_seq OWNED BY bdnexus.configuracion_sistema.id_config;


--
-- TOC entry 233 (class 1259 OID 25668)
-- Name: consumo; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.consumo (
    fecha_consumo timestamp with time zone DEFAULT now(),
    codigo_qr character varying(255),
    residente_id integer,
    estado character varying(50) DEFAULT 'pendiente'::character varying,
    id_consumo integer NOT NULL,
    monto_total numeric,
    cantidad numeric DEFAULT 1,
    precio_unitario numeric DEFAULT 0,
    created_at timestamp with time zone DEFAULT now(),
    tipo_consumo character varying(100),
    descripcion text
);


ALTER TABLE bdnexus.consumo OWNER TO postgres;

--
-- TOC entry 232 (class 1259 OID 25667)
-- Name: consumo_id_consumo_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.consumo_id_consumo_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.consumo_id_consumo_seq OWNER TO postgres;

--
-- TOC entry 5406 (class 0 OID 0)
-- Dependencies: 232
-- Name: consumo_id_consumo_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.consumo_id_consumo_seq OWNED BY bdnexus.consumo.id_consumo;


--
-- TOC entry 316 (class 1259 OID 33821)
-- Name: consumos_generales_id_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.consumos_generales_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.consumos_generales_id_seq OWNER TO postgres;

--
-- TOC entry 317 (class 1259 OID 33822)
-- Name: consumos_generales; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.consumos_generales (
    concepto character varying(255) NOT NULL,
    fecha_creacion timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    mes_vigencia date DEFAULT CURRENT_DATE,
    id integer DEFAULT nextval('bdnexus.consumos_generales_id_seq'::regclass) NOT NULL,
    monto_base numeric DEFAULT 0,
    descripcion_extra text,
    monto_extra numeric DEFAULT 0
);


ALTER TABLE bdnexus.consumos_generales OWNER TO postgres;

--
-- TOC entry 235 (class 1259 OID 25682)
-- Name: departamento; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.departamento (
    direccion text,
    metros_cuadrados numeric,
    estado character varying(50) DEFAULT 'disponible'::character varying,
    tipo character varying(50),
    created_at timestamp with time zone DEFAULT now(),
    num_pisos integer,
    codigo character varying(50),
    id_departamento bigint NOT NULL,
    num_puertas integer,
    piso integer
);


ALTER TABLE bdnexus.departamento OWNER TO postgres;

--
-- TOC entry 234 (class 1259 OID 25681)
-- Name: departamento_id_departamento_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.departamento_id_departamento_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.departamento_id_departamento_seq OWNER TO postgres;

--
-- TOC entry 5407 (class 0 OID 0)
-- Dependencies: 234
-- Name: departamento_id_departamento_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.departamento_id_departamento_seq OWNED BY bdnexus.departamento.id_departamento;


--
-- TOC entry 237 (class 1259 OID 25693)
-- Name: factura; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.factura (
    id_factura integer NOT NULL,
    codigo_control character varying(50),
    total numeric,
    pago_id integer,
    fecha_emision date DEFAULT CURRENT_DATE,
    nit_cliente character varying(20)
);


ALTER TABLE bdnexus.factura OWNER TO postgres;

--
-- TOC entry 236 (class 1259 OID 25692)
-- Name: factura_id_factura_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.factura_id_factura_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.factura_id_factura_seq OWNER TO postgres;

--
-- TOC entry 5408 (class 0 OID 0)
-- Dependencies: 236
-- Name: factura_id_factura_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.factura_id_factura_seq OWNED BY bdnexus.factura.id_factura;


--
-- TOC entry 239 (class 1259 OID 25703)
-- Name: fecha_bloqueada; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.fecha_bloqueada (
    motivo text,
    area_id integer,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    id_bloqueo integer NOT NULL,
    fecha_fin date NOT NULL,
    fecha_inicio date NOT NULL
);


ALTER TABLE bdnexus.fecha_bloqueada OWNER TO postgres;

--
-- TOC entry 238 (class 1259 OID 25702)
-- Name: fecha_bloqueada_id_bloqueo_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.fecha_bloqueada_id_bloqueo_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.fecha_bloqueada_id_bloqueo_seq OWNER TO postgres;

--
-- TOC entry 5409 (class 0 OID 0)
-- Dependencies: 238
-- Name: fecha_bloqueada_id_bloqueo_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.fecha_bloqueada_id_bloqueo_seq OWNED BY bdnexus.fecha_bloqueada.id_bloqueo;


--
-- TOC entry 241 (class 1259 OID 25713)
-- Name: incidencia; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.incidencia (
    residente_id integer,
    estado character varying(20) DEFAULT 'Pendiente'::character varying,
    descripcion text NOT NULL,
    id_incidencia integer NOT NULL,
    fecha_reporte timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE bdnexus.incidencia OWNER TO postgres;

--
-- TOC entry 240 (class 1259 OID 25712)
-- Name: incidencia_id_incidencia_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.incidencia_id_incidencia_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.incidencia_id_incidencia_seq OWNER TO postgres;

--
-- TOC entry 5410 (class 0 OID 0)
-- Dependencies: 240
-- Name: incidencia_id_incidencia_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.incidencia_id_incidencia_seq OWNED BY bdnexus.incidencia.id_incidencia;


--
-- TOC entry 309 (class 1259 OID 26493)
-- Name: incidente; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.incidente (
    id integer NOT NULL,
    tipo character varying(100) NOT NULL,
    prioridad character varying(50),
    titulo character varying(255) NOT NULL,
    descripcion text NOT NULL,
    ubicacion character varying(255),
    contacto character varying(100),
    archivo character varying(255),
    fecha_reporte timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    estado character varying(50) DEFAULT 'PENDIENTE'::character varying,
    tecnico_asignado character varying(100)
);


ALTER TABLE bdnexus.incidente OWNER TO postgres;

--
-- TOC entry 308 (class 1259 OID 26492)
-- Name: incidente_id_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.incidente_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.incidente_id_seq OWNER TO postgres;

--
-- TOC entry 5411 (class 0 OID 0)
-- Dependencies: 308
-- Name: incidente_id_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.incidente_id_seq OWNED BY bdnexus.incidente.id;


--
-- TOC entry 243 (class 1259 OID 25724)
-- Name: log_actividad; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.log_actividad (
    accion text NOT NULL,
    id_log integer NOT NULL,
    usuario_id integer,
    fecha timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE bdnexus.log_actividad OWNER TO postgres;

--
-- TOC entry 242 (class 1259 OID 25723)
-- Name: log_actividad_id_log_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.log_actividad_id_log_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.log_actividad_id_log_seq OWNER TO postgres;

--
-- TOC entry 5412 (class 0 OID 0)
-- Dependencies: 242
-- Name: log_actividad_id_log_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.log_actividad_id_log_seq OWNED BY bdnexus.log_actividad.id_log;


--
-- TOC entry 301 (class 1259 OID 26419)
-- Name: mensaje_archivo; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.mensaje_archivo (
    id_archivo integer NOT NULL,
    mensaje_id integer NOT NULL,
    nombre_original character varying(255) NOT NULL,
    ruta text NOT NULL,
    mime character varying(100) NOT NULL,
    tamano integer NOT NULL,
    tipo_general character varying(20) NOT NULL,
    creado timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE bdnexus.mensaje_archivo OWNER TO postgres;

--
-- TOC entry 300 (class 1259 OID 26418)
-- Name: mensaje_archivo_id_archivo_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.mensaje_archivo_id_archivo_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.mensaje_archivo_id_archivo_seq OWNER TO postgres;

--
-- TOC entry 5413 (class 0 OID 0)
-- Dependencies: 300
-- Name: mensaje_archivo_id_archivo_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.mensaje_archivo_id_archivo_seq OWNED BY bdnexus.mensaje_archivo.id_archivo;


--
-- TOC entry 293 (class 1259 OID 26337)
-- Name: mensaje_chat; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.mensaje_chat (
    id_mensaje integer NOT NULL,
    usuario_id integer,
    mensaje text NOT NULL,
    fecha_envio timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    tipo character varying(20) DEFAULT 'texto'::character varying,
    archivo_url character varying(500),
    leido boolean DEFAULT false
);


ALTER TABLE bdnexus.mensaje_chat OWNER TO postgres;

--
-- TOC entry 292 (class 1259 OID 26336)
-- Name: mensaje_chat_id_mensaje_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.mensaje_chat_id_mensaje_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.mensaje_chat_id_mensaje_seq OWNER TO postgres;

--
-- TOC entry 5414 (class 0 OID 0)
-- Dependencies: 292
-- Name: mensaje_chat_id_mensaje_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.mensaje_chat_id_mensaje_seq OWNED BY bdnexus.mensaje_chat.id_mensaje;


--
-- TOC entry 245 (class 1259 OID 25735)
-- Name: notificacion; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.notificacion (
    id_notificacion integer NOT NULL,
    usuario_id integer,
    mensaje text NOT NULL,
    leido boolean DEFAULT false,
    fecha timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE bdnexus.notificacion OWNER TO postgres;

--
-- TOC entry 244 (class 1259 OID 25734)
-- Name: notificacion_id_notificacion_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.notificacion_id_notificacion_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.notificacion_id_notificacion_seq OWNER TO postgres;

--
-- TOC entry 5415 (class 0 OID 0)
-- Dependencies: 244
-- Name: notificacion_id_notificacion_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.notificacion_id_notificacion_seq OWNED BY bdnexus.notificacion.id_notificacion;


--
-- TOC entry 299 (class 1259 OID 26397)
-- Name: notificacion_push; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.notificacion_push (
    id_notificacion integer NOT NULL,
    usuario_id integer,
    titulo character varying(200) NOT NULL,
    mensaje text NOT NULL,
    tipo character varying(50) DEFAULT 'general'::character varying,
    fecha_envio timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    leido boolean DEFAULT false,
    url_accion character varying(500)
);


ALTER TABLE bdnexus.notificacion_push OWNER TO postgres;

--
-- TOC entry 298 (class 1259 OID 26396)
-- Name: notificacion_push_id_notificacion_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.notificacion_push_id_notificacion_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.notificacion_push_id_notificacion_seq OWNER TO postgres;

--
-- TOC entry 5416 (class 0 OID 0)
-- Dependencies: 298
-- Name: notificacion_push_id_notificacion_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.notificacion_push_id_notificacion_seq OWNED BY bdnexus.notificacion_push.id_notificacion;


--
-- TOC entry 305 (class 1259 OID 26451)
-- Name: opcion_votacion; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.opcion_votacion (
    id_opcion integer NOT NULL,
    votacion_id integer,
    texto_opcion character varying(255) NOT NULL
);


ALTER TABLE bdnexus.opcion_votacion OWNER TO postgres;

--
-- TOC entry 304 (class 1259 OID 26450)
-- Name: opcion_votacion_id_opcion_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.opcion_votacion_id_opcion_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.opcion_votacion_id_opcion_seq OWNER TO postgres;

--
-- TOC entry 5417 (class 0 OID 0)
-- Dependencies: 304
-- Name: opcion_votacion_id_opcion_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.opcion_votacion_id_opcion_seq OWNED BY bdnexus.opcion_votacion.id_opcion;


--
-- TOC entry 247 (class 1259 OID 25746)
-- Name: pago; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.pago (
    estado_pago character varying(50) DEFAULT 'pendiente'::character varying,
    monto numeric NOT NULL,
    residente_id integer,
    factura_id bigint,
    created_at timestamp with time zone DEFAULT now(),
    fecha_pago timestamp with time zone DEFAULT now(),
    codigo_transaccion character varying(255),
    servicio_id integer,
    metodo_pago character varying(100),
    reserva_id integer,
    referencia character varying(255),
    estado character varying(20) DEFAULT 'Pendiente'::character varying,
    id_pago integer NOT NULL,
    consumo_general_id integer,
    concepto text
);


ALTER TABLE bdnexus.pago OWNER TO postgres;

--
-- TOC entry 246 (class 1259 OID 25745)
-- Name: pago_id_pago_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.pago_id_pago_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.pago_id_pago_seq OWNER TO postgres;

--
-- TOC entry 5418 (class 0 OID 0)
-- Dependencies: 246
-- Name: pago_id_pago_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.pago_id_pago_seq OWNED BY bdnexus.pago.id_pago;


--
-- TOC entry 314 (class 1259 OID 33804)
-- Name: pagos_nomina_id_pago_nomina_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.pagos_nomina_id_pago_nomina_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.pagos_nomina_id_pago_nomina_seq OWNER TO postgres;

--
-- TOC entry 315 (class 1259 OID 33805)
-- Name: pagos_nomina; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.pagos_nomina (
    monto numeric NOT NULL,
    fecha_pago date DEFAULT CURRENT_DATE,
    "año_pagado" integer,
    personal_id integer,
    mes_pagado character varying(20),
    id_pago_nomina integer DEFAULT nextval('bdnexus.pagos_nomina_id_pago_nomina_seq'::regclass) NOT NULL,
    estado character varying(20) DEFAULT 'completado'::character varying,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE bdnexus.pagos_nomina OWNER TO postgres;

--
-- TOC entry 249 (class 1259 OID 25759)
-- Name: personal_seguridad; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.personal_seguridad (
    turno character varying(20),
    telefono character varying(15),
    nombre character varying(100) NOT NULL,
    id_personal integer NOT NULL
);


ALTER TABLE bdnexus.personal_seguridad OWNER TO postgres;

--
-- TOC entry 248 (class 1259 OID 25758)
-- Name: personal_seguridad_id_personal_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.personal_seguridad_id_personal_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.personal_seguridad_id_personal_seq OWNER TO postgres;

--
-- TOC entry 5419 (class 0 OID 0)
-- Dependencies: 248
-- Name: personal_seguridad_id_personal_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.personal_seguridad_id_personal_seq OWNED BY bdnexus.personal_seguridad.id_personal;


--
-- TOC entry 251 (class 1259 OID 25766)
-- Name: prediccion_morosidad; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.prediccion_morosidad (
    residente_id integer,
    fecha_prediccion timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    id_prediccion integer NOT NULL,
    probabilidad numeric
);


ALTER TABLE bdnexus.prediccion_morosidad OWNER TO postgres;

--
-- TOC entry 250 (class 1259 OID 25765)
-- Name: prediccion_morosidad_id_prediccion_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.prediccion_morosidad_id_prediccion_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.prediccion_morosidad_id_prediccion_seq OWNER TO postgres;

--
-- TOC entry 5420 (class 0 OID 0)
-- Dependencies: 250
-- Name: prediccion_morosidad_id_prediccion_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.prediccion_morosidad_id_prediccion_seq OWNED BY bdnexus.prediccion_morosidad.id_prediccion;


--
-- TOC entry 253 (class 1259 OID 25776)
-- Name: registro_attempts; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.registro_attempts (
    id integer NOT NULL,
    "timestamp" timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    success boolean DEFAULT false,
    ip_address character varying(45) NOT NULL,
    email character varying(255)
);


ALTER TABLE bdnexus.registro_attempts OWNER TO postgres;

--
-- TOC entry 252 (class 1259 OID 25775)
-- Name: registro_attempts_id_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.registro_attempts_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.registro_attempts_id_seq OWNER TO postgres;

--
-- TOC entry 5421 (class 0 OID 0)
-- Dependencies: 252
-- Name: registro_attempts_id_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.registro_attempts_id_seq OWNED BY bdnexus.registro_attempts.id;


--
-- TOC entry 255 (class 1259 OID 25785)
-- Name: registro_camara; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.registro_camara (
    ubicacion character varying(100),
    archivo_video character varying(255),
    id_registro integer NOT NULL,
    fecha_registro timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE bdnexus.registro_camara OWNER TO postgres;

--
-- TOC entry 254 (class 1259 OID 25784)
-- Name: registro_camara_id_registro_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.registro_camara_id_registro_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.registro_camara_id_registro_seq OWNER TO postgres;

--
-- TOC entry 5422 (class 0 OID 0)
-- Dependencies: 254
-- Name: registro_camara_id_registro_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.registro_camara_id_registro_seq OWNED BY bdnexus.registro_camara.id_registro;


--
-- TOC entry 257 (class 1259 OID 25793)
-- Name: reserva; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.reserva (
    area_id integer,
    fecha_reserva date NOT NULL,
    residente_id integer,
    hora_inicio time without time zone NOT NULL,
    notas text,
    id_reserva integer NOT NULL,
    visitante_id integer,
    hora_fin time without time zone NOT NULL,
    estado_reserva character varying(20) DEFAULT 'Pendiente'::character varying
);


ALTER TABLE bdnexus.reserva OWNER TO postgres;

--
-- TOC entry 256 (class 1259 OID 25792)
-- Name: reserva_id_reserva_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.reserva_id_reserva_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.reserva_id_reserva_seq OWNER TO postgres;

--
-- TOC entry 5423 (class 0 OID 0)
-- Dependencies: 256
-- Name: reserva_id_reserva_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.reserva_id_reserva_seq OWNED BY bdnexus.reserva.id_reserva;


--
-- TOC entry 259 (class 1259 OID 25803)
-- Name: residente; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.residente (
    id_residente integer NOT NULL,
    estado character varying(50) DEFAULT 'activo'::character varying,
    usuario_id integer,
    fecha_salida date,
    departamento_id bigint,
    fecha_ingreso date,
    created_at timestamp with time zone DEFAULT now(),
    nombre character varying(200),
    telefono character varying(50),
    bloque character varying(10),
    documento character varying(100),
    email character varying(200)
);


ALTER TABLE bdnexus.residente OWNER TO postgres;

--
-- TOC entry 258 (class 1259 OID 25802)
-- Name: residente_id_residente_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.residente_id_residente_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.residente_id_residente_seq OWNER TO postgres;

--
-- TOC entry 5424 (class 0 OID 0)
-- Dependencies: 258
-- Name: residente_id_residente_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.residente_id_residente_seq OWNED BY bdnexus.residente.id_residente;


--
-- TOC entry 261 (class 1259 OID 25814)
-- Name: rol; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.rol (
    descripcion text,
    id_rol integer NOT NULL,
    nombre character varying(50) NOT NULL
);


ALTER TABLE bdnexus.rol OWNER TO postgres;

--
-- TOC entry 260 (class 1259 OID 25813)
-- Name: rol_id_rol_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.rol_id_rol_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.rol_id_rol_seq OWNER TO postgres;

--
-- TOC entry 5425 (class 0 OID 0)
-- Dependencies: 260
-- Name: rol_id_rol_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.rol_id_rol_seq OWNED BY bdnexus.rol.id_rol;


--
-- TOC entry 263 (class 1259 OID 25823)
-- Name: servicio; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.servicio (
    descripcion text,
    id_servicio integer NOT NULL,
    nombre character varying(100) NOT NULL,
    costo numeric
);


ALTER TABLE bdnexus.servicio OWNER TO postgres;

--
-- TOC entry 262 (class 1259 OID 25822)
-- Name: servicio_id_servicio_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.servicio_id_servicio_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.servicio_id_servicio_seq OWNER TO postgres;

--
-- TOC entry 5426 (class 0 OID 0)
-- Dependencies: 262
-- Name: servicio_id_servicio_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.servicio_id_servicio_seq OWNED BY bdnexus.servicio.id_servicio;


--
-- TOC entry 311 (class 1259 OID 26504)
-- Name: tecnicos; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.tecnicos (
    id integer NOT NULL,
    nombre character varying(100) NOT NULL,
    especialidad character varying(50),
    email character varying(100) NOT NULL,
    telefono character varying(20),
    disponible boolean DEFAULT true,
    fecha_registro timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE bdnexus.tecnicos OWNER TO postgres;

--
-- TOC entry 310 (class 1259 OID 26503)
-- Name: tecnicos_id_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.tecnicos_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.tecnicos_id_seq OWNER TO postgres;

--
-- TOC entry 5427 (class 0 OID 0)
-- Dependencies: 310
-- Name: tecnicos_id_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.tecnicos_id_seq OWNED BY bdnexus.tecnicos.id;


--
-- TOC entry 265 (class 1259 OID 25832)
-- Name: ticket; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.ticket (
    asignado_a integer,
    created_at timestamp with time zone DEFAULT now(),
    estado character varying(50) DEFAULT 'abierto'::character varying,
    id_ticket integer NOT NULL,
    titulo character varying(255),
    creado_por integer,
    descripcion text
);


ALTER TABLE bdnexus.ticket OWNER TO postgres;

--
-- TOC entry 264 (class 1259 OID 25831)
-- Name: ticket_id_ticket_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.ticket_id_ticket_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.ticket_id_ticket_seq OWNER TO postgres;

--
-- TOC entry 5428 (class 0 OID 0)
-- Dependencies: 264
-- Name: ticket_id_ticket_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.ticket_id_ticket_seq OWNED BY bdnexus.ticket.id_ticket;


--
-- TOC entry 267 (class 1259 OID 25843)
-- Name: tipo_incidencia; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.tipo_incidencia (
    nombre character varying(100) NOT NULL,
    id_tipo integer NOT NULL,
    descripcion text
);


ALTER TABLE bdnexus.tipo_incidencia OWNER TO postgres;

--
-- TOC entry 266 (class 1259 OID 25842)
-- Name: tipo_incidencia_id_tipo_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.tipo_incidencia_id_tipo_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.tipo_incidencia_id_tipo_seq OWNER TO postgres;

--
-- TOC entry 5429 (class 0 OID 0)
-- Dependencies: 266
-- Name: tipo_incidencia_id_tipo_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.tipo_incidencia_id_tipo_seq OWNED BY bdnexus.tipo_incidencia.id_tipo;


--
-- TOC entry 269 (class 1259 OID 25852)
-- Name: token_recuperacion; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.token_recuperacion (
    expiracion timestamp without time zone NOT NULL,
    usuario_id integer,
    token text NOT NULL,
    id_token integer NOT NULL
);


ALTER TABLE bdnexus.token_recuperacion OWNER TO postgres;

--
-- TOC entry 268 (class 1259 OID 25851)
-- Name: token_recuperacion_id_token_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.token_recuperacion_id_token_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.token_recuperacion_id_token_seq OWNER TO postgres;

--
-- TOC entry 5430 (class 0 OID 0)
-- Dependencies: 268
-- Name: token_recuperacion_id_token_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.token_recuperacion_id_token_seq OWNED BY bdnexus.token_recuperacion.id_token;


--
-- TOC entry 271 (class 1259 OID 25861)
-- Name: usuario; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.usuario (
    email_cifrado text,
    nombre character varying(100) NOT NULL,
    email character varying(150) NOT NULL,
    id_usuario integer NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    rol_id integer,
    nombre_cifrado text,
    password_hash text NOT NULL,
    telefono character varying(15),
    telefono_cifrado text
);


ALTER TABLE bdnexus.usuario OWNER TO postgres;

--
-- TOC entry 270 (class 1259 OID 25860)
-- Name: usuario_id_usuario_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.usuario_id_usuario_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.usuario_id_usuario_seq OWNER TO postgres;

--
-- TOC entry 5431 (class 0 OID 0)
-- Dependencies: 270
-- Name: usuario_id_usuario_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.usuario_id_usuario_seq OWNED BY bdnexus.usuario.id_usuario;


--
-- TOC entry 273 (class 1259 OID 25871)
-- Name: vehiculo; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.vehiculo (
    modelo character varying(50),
    id_vehiculo integer NOT NULL,
    placa character varying(10) NOT NULL,
    residente_id integer
);


ALTER TABLE bdnexus.vehiculo OWNER TO postgres;

--
-- TOC entry 272 (class 1259 OID 25870)
-- Name: vehiculo_id_vehiculo_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.vehiculo_id_vehiculo_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.vehiculo_id_vehiculo_seq OWNER TO postgres;

--
-- TOC entry 5432 (class 0 OID 0)
-- Dependencies: 272
-- Name: vehiculo_id_vehiculo_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.vehiculo_id_vehiculo_seq OWNED BY bdnexus.vehiculo.id_vehiculo;


--
-- TOC entry 275 (class 1259 OID 25879)
-- Name: visita; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.visita (
    visitante_id integer,
    residente_id integer,
    fecha_salida timestamp without time zone,
    fecha_ingreso timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    id_visita integer NOT NULL
);


ALTER TABLE bdnexus.visita OWNER TO postgres;

--
-- TOC entry 274 (class 1259 OID 25878)
-- Name: visita_id_visita_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.visita_id_visita_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.visita_id_visita_seq OWNER TO postgres;

--
-- TOC entry 5433 (class 0 OID 0)
-- Dependencies: 274
-- Name: visita_id_visita_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.visita_id_visita_seq OWNED BY bdnexus.visita.id_visita;


--
-- TOC entry 277 (class 1259 OID 25887)
-- Name: visitante; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.visitante (
    ci character varying(15) NOT NULL,
    motivo_visita text,
    telefono character varying(15),
    nombre character varying(100) NOT NULL,
    id_visitante integer NOT NULL
);


ALTER TABLE bdnexus.visitante OWNER TO postgres;

--
-- TOC entry 276 (class 1259 OID 25886)
-- Name: visitante_id_visitante_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.visitante_id_visitante_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.visitante_id_visitante_seq OWNER TO postgres;

--
-- TOC entry 5434 (class 0 OID 0)
-- Dependencies: 276
-- Name: visitante_id_visitante_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.visitante_id_visitante_seq OWNED BY bdnexus.visitante.id_visitante;


--
-- TOC entry 303 (class 1259 OID 26435)
-- Name: votacion; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.votacion (
    id_votacion integer NOT NULL,
    titulo character varying(255) NOT NULL,
    descripcion text,
    fecha_inicio timestamp without time zone DEFAULT now(),
    fecha_cierre timestamp without time zone DEFAULT (now() + '7 days'::interval),
    usuario_id integer,
    fecha_creacion timestamp without time zone DEFAULT now(),
    estado character varying(20) DEFAULT 'activa'::character varying
);


ALTER TABLE bdnexus.votacion OWNER TO postgres;

--
-- TOC entry 302 (class 1259 OID 26434)
-- Name: votacion_id_votacion_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.votacion_id_votacion_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.votacion_id_votacion_seq OWNER TO postgres;

--
-- TOC entry 5435 (class 0 OID 0)
-- Dependencies: 302
-- Name: votacion_id_votacion_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.votacion_id_votacion_seq OWNED BY bdnexus.votacion.id_votacion;


--
-- TOC entry 307 (class 1259 OID 26463)
-- Name: voto; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.voto (
    id_voto integer NOT NULL,
    votacion_id integer,
    opcion_id integer,
    usuario_id integer,
    fecha_voto timestamp without time zone DEFAULT now()
);


ALTER TABLE bdnexus.voto OWNER TO postgres;

--
-- TOC entry 306 (class 1259 OID 26462)
-- Name: voto_id_voto_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.voto_id_voto_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.voto_id_voto_seq OWNER TO postgres;

--
-- TOC entry 5436 (class 0 OID 0)
-- Dependencies: 306
-- Name: voto_id_voto_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.voto_id_voto_seq OWNED BY bdnexus.voto.id_voto;


--
-- TOC entry 291 (class 1259 OID 26312)
-- Name: voto_usuario; Type: TABLE; Schema: bdnexus; Owner: postgres
--

CREATE TABLE bdnexus.voto_usuario (
    id_voto integer NOT NULL,
    votacion_id integer,
    usuario_id integer,
    opcion_id integer,
    fecha_voto timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);


ALTER TABLE bdnexus.voto_usuario OWNER TO postgres;

--
-- TOC entry 290 (class 1259 OID 26311)
-- Name: voto_usuario_id_voto_seq; Type: SEQUENCE; Schema: bdnexus; Owner: postgres
--

CREATE SEQUENCE bdnexus.voto_usuario_id_voto_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE bdnexus.voto_usuario_id_voto_seq OWNER TO postgres;

--
-- TOC entry 5437 (class 0 OID 0)
-- Dependencies: 290
-- Name: voto_usuario_id_voto_seq; Type: SEQUENCE OWNED BY; Schema: bdnexus; Owner: postgres
--

ALTER SEQUENCE bdnexus.voto_usuario_id_voto_seq OWNED BY bdnexus.voto_usuario.id_voto;


--
-- TOC entry 4888 (class 2604 OID 25607)
-- Name: acceso_vehicular id_acceso; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.acceso_vehicular ALTER COLUMN id_acceso SET DEFAULT nextval('bdnexus.acceso_vehicular_id_acceso_seq'::regclass);


--
-- TOC entry 4890 (class 2604 OID 25615)
-- Name: alerta_seguridad id_alerta; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.alerta_seguridad ALTER COLUMN id_alerta SET DEFAULT nextval('bdnexus.alerta_seguridad_id_alerta_seq'::regclass);


--
-- TOC entry 4964 (class 2604 OID 26267)
-- Name: anuncio id_anuncio; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.anuncio ALTER COLUMN id_anuncio SET DEFAULT nextval('bdnexus.anuncio_id_anuncio_seq'::regclass);


--
-- TOC entry 4892 (class 2604 OID 25625)
-- Name: area id_area; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.area ALTER COLUMN id_area SET DEFAULT nextval('bdnexus.area_id_area_seq'::regclass);


--
-- TOC entry 4894 (class 2604 OID 25635)
-- Name: auditoria id_auditoria; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.auditoria ALTER COLUMN id_auditoria SET DEFAULT nextval('bdnexus.auditoria_id_auditoria_seq'::regclass);


--
-- TOC entry 5002 (class 2604 OID 26518)
-- Name: avisos id_aviso; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.avisos ALTER COLUMN id_aviso SET DEFAULT nextval('bdnexus.avisos_id_aviso_seq'::regclass);


--
-- TOC entry 4896 (class 2604 OID 25645)
-- Name: bloqueo_area id_bloqueo; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.bloqueo_area ALTER COLUMN id_bloqueo SET DEFAULT nextval('bdnexus.bloqueo_area_id_bloqueo_seq'::regclass);


--
-- TOC entry 4975 (class 2604 OID 26357)
-- Name: buzon_digital id_queja; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.buzon_digital ALTER COLUMN id_queja SET DEFAULT nextval('bdnexus.buzon_digital_id_queja_seq'::regclass);


--
-- TOC entry 4898 (class 2604 OID 25655)
-- Name: clasificacion_incidencia id_clasificacion; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.clasificacion_incidencia ALTER COLUMN id_clasificacion SET DEFAULT nextval('bdnexus.clasificacion_incidencia_id_clasificacion_seq'::regclass);


--
-- TOC entry 4952 (class 2604 OID 25997)
-- Name: comunicacion_anuncio id_anuncio; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.comunicacion_anuncio ALTER COLUMN id_anuncio SET DEFAULT nextval('bdnexus.comunicacion_anuncio_id_anuncio_seq'::regclass);


--
-- TOC entry 4959 (class 2604 OID 26026)
-- Name: comunicacion_buzon id_buzon; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.comunicacion_buzon ALTER COLUMN id_buzon SET DEFAULT nextval('bdnexus.comunicacion_buzon_id_buzon_seq'::regclass);


--
-- TOC entry 4962 (class 2604 OID 26037)
-- Name: comunicacion_chat id_mensaje; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.comunicacion_chat ALTER COLUMN id_mensaje SET DEFAULT nextval('bdnexus.comunicacion_chat_id_mensaje_seq'::regclass);


--
-- TOC entry 4954 (class 2604 OID 26007)
-- Name: comunicacion_votacion id_votacion; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.comunicacion_votacion ALTER COLUMN id_votacion SET DEFAULT nextval('bdnexus.comunicacion_votacion_id_votacion_seq'::regclass);


--
-- TOC entry 4957 (class 2604 OID 26018)
-- Name: comunicacion_voto id_voto; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.comunicacion_voto ALTER COLUMN id_voto SET DEFAULT nextval('bdnexus.comunicacion_voto_id_voto_seq'::regclass);


--
-- TOC entry 4978 (class 2604 OID 26383)
-- Name: config_notificacion id_config; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.config_notificacion ALTER COLUMN id_config SET DEFAULT nextval('bdnexus.config_notificacion_id_config_seq'::regclass);


--
-- TOC entry 4899 (class 2604 OID 25662)
-- Name: configuracion_sistema id_config; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.configuracion_sistema ALTER COLUMN id_config SET DEFAULT nextval('bdnexus.configuracion_sistema_id_config_seq'::regclass);


--
-- TOC entry 4902 (class 2604 OID 25673)
-- Name: consumo id_consumo; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.consumo ALTER COLUMN id_consumo SET DEFAULT nextval('bdnexus.consumo_id_consumo_seq'::regclass);


--
-- TOC entry 4908 (class 2604 OID 25687)
-- Name: departamento id_departamento; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.departamento ALTER COLUMN id_departamento SET DEFAULT nextval('bdnexus.departamento_id_departamento_seq'::regclass);


--
-- TOC entry 4909 (class 2604 OID 25696)
-- Name: factura id_factura; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.factura ALTER COLUMN id_factura SET DEFAULT nextval('bdnexus.factura_id_factura_seq'::regclass);


--
-- TOC entry 4912 (class 2604 OID 25707)
-- Name: fecha_bloqueada id_bloqueo; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.fecha_bloqueada ALTER COLUMN id_bloqueo SET DEFAULT nextval('bdnexus.fecha_bloqueada_id_bloqueo_seq'::regclass);


--
-- TOC entry 4914 (class 2604 OID 25717)
-- Name: incidencia id_incidencia; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.incidencia ALTER COLUMN id_incidencia SET DEFAULT nextval('bdnexus.incidencia_id_incidencia_seq'::regclass);


--
-- TOC entry 4996 (class 2604 OID 26496)
-- Name: incidente id; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.incidente ALTER COLUMN id SET DEFAULT nextval('bdnexus.incidente_id_seq'::regclass);


--
-- TOC entry 4916 (class 2604 OID 25727)
-- Name: log_actividad id_log; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.log_actividad ALTER COLUMN id_log SET DEFAULT nextval('bdnexus.log_actividad_id_log_seq'::regclass);


--
-- TOC entry 4986 (class 2604 OID 26422)
-- Name: mensaje_archivo id_archivo; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.mensaje_archivo ALTER COLUMN id_archivo SET DEFAULT nextval('bdnexus.mensaje_archivo_id_archivo_seq'::regclass);


--
-- TOC entry 4971 (class 2604 OID 26340)
-- Name: mensaje_chat id_mensaje; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.mensaje_chat ALTER COLUMN id_mensaje SET DEFAULT nextval('bdnexus.mensaje_chat_id_mensaje_seq'::regclass);


--
-- TOC entry 4918 (class 2604 OID 25738)
-- Name: notificacion id_notificacion; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.notificacion ALTER COLUMN id_notificacion SET DEFAULT nextval('bdnexus.notificacion_id_notificacion_seq'::regclass);


--
-- TOC entry 4982 (class 2604 OID 26400)
-- Name: notificacion_push id_notificacion; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.notificacion_push ALTER COLUMN id_notificacion SET DEFAULT nextval('bdnexus.notificacion_push_id_notificacion_seq'::regclass);


--
-- TOC entry 4993 (class 2604 OID 26454)
-- Name: opcion_votacion id_opcion; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.opcion_votacion ALTER COLUMN id_opcion SET DEFAULT nextval('bdnexus.opcion_votacion_id_opcion_seq'::regclass);


--
-- TOC entry 4925 (class 2604 OID 25753)
-- Name: pago id_pago; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.pago ALTER COLUMN id_pago SET DEFAULT nextval('bdnexus.pago_id_pago_seq'::regclass);


--
-- TOC entry 4926 (class 2604 OID 25762)
-- Name: personal_seguridad id_personal; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.personal_seguridad ALTER COLUMN id_personal SET DEFAULT nextval('bdnexus.personal_seguridad_id_personal_seq'::regclass);


--
-- TOC entry 4928 (class 2604 OID 25770)
-- Name: prediccion_morosidad id_prediccion; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.prediccion_morosidad ALTER COLUMN id_prediccion SET DEFAULT nextval('bdnexus.prediccion_morosidad_id_prediccion_seq'::regclass);


--
-- TOC entry 4929 (class 2604 OID 25779)
-- Name: registro_attempts id; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.registro_attempts ALTER COLUMN id SET DEFAULT nextval('bdnexus.registro_attempts_id_seq'::regclass);


--
-- TOC entry 4932 (class 2604 OID 25788)
-- Name: registro_camara id_registro; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.registro_camara ALTER COLUMN id_registro SET DEFAULT nextval('bdnexus.registro_camara_id_registro_seq'::regclass);


--
-- TOC entry 4934 (class 2604 OID 25796)
-- Name: reserva id_reserva; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.reserva ALTER COLUMN id_reserva SET DEFAULT nextval('bdnexus.reserva_id_reserva_seq'::regclass);


--
-- TOC entry 4936 (class 2604 OID 25806)
-- Name: residente id_residente; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.residente ALTER COLUMN id_residente SET DEFAULT nextval('bdnexus.residente_id_residente_seq'::regclass);


--
-- TOC entry 4939 (class 2604 OID 25817)
-- Name: rol id_rol; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.rol ALTER COLUMN id_rol SET DEFAULT nextval('bdnexus.rol_id_rol_seq'::regclass);


--
-- TOC entry 4940 (class 2604 OID 25826)
-- Name: servicio id_servicio; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.servicio ALTER COLUMN id_servicio SET DEFAULT nextval('bdnexus.servicio_id_servicio_seq'::regclass);


--
-- TOC entry 4999 (class 2604 OID 26507)
-- Name: tecnicos id; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.tecnicos ALTER COLUMN id SET DEFAULT nextval('bdnexus.tecnicos_id_seq'::regclass);


--
-- TOC entry 4943 (class 2604 OID 25837)
-- Name: ticket id_ticket; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.ticket ALTER COLUMN id_ticket SET DEFAULT nextval('bdnexus.ticket_id_ticket_seq'::regclass);


--
-- TOC entry 4944 (class 2604 OID 25846)
-- Name: tipo_incidencia id_tipo; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.tipo_incidencia ALTER COLUMN id_tipo SET DEFAULT nextval('bdnexus.tipo_incidencia_id_tipo_seq'::regclass);


--
-- TOC entry 4945 (class 2604 OID 25855)
-- Name: token_recuperacion id_token; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.token_recuperacion ALTER COLUMN id_token SET DEFAULT nextval('bdnexus.token_recuperacion_id_token_seq'::regclass);


--
-- TOC entry 4946 (class 2604 OID 25864)
-- Name: usuario id_usuario; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.usuario ALTER COLUMN id_usuario SET DEFAULT nextval('bdnexus.usuario_id_usuario_seq'::regclass);


--
-- TOC entry 4948 (class 2604 OID 25874)
-- Name: vehiculo id_vehiculo; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.vehiculo ALTER COLUMN id_vehiculo SET DEFAULT nextval('bdnexus.vehiculo_id_vehiculo_seq'::regclass);


--
-- TOC entry 4950 (class 2604 OID 25883)
-- Name: visita id_visita; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.visita ALTER COLUMN id_visita SET DEFAULT nextval('bdnexus.visita_id_visita_seq'::regclass);


--
-- TOC entry 4951 (class 2604 OID 25890)
-- Name: visitante id_visitante; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.visitante ALTER COLUMN id_visitante SET DEFAULT nextval('bdnexus.visitante_id_visitante_seq'::regclass);


--
-- TOC entry 4988 (class 2604 OID 26438)
-- Name: votacion id_votacion; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.votacion ALTER COLUMN id_votacion SET DEFAULT nextval('bdnexus.votacion_id_votacion_seq'::regclass);


--
-- TOC entry 4994 (class 2604 OID 26466)
-- Name: voto id_voto; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.voto ALTER COLUMN id_voto SET DEFAULT nextval('bdnexus.voto_id_voto_seq'::regclass);


--
-- TOC entry 4969 (class 2604 OID 26315)
-- Name: voto_usuario id_voto; Type: DEFAULT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.voto_usuario ALTER COLUMN id_voto SET DEFAULT nextval('bdnexus.voto_usuario_id_voto_seq'::regclass);


--
-- TOC entry 5285 (class 0 OID 25604)
-- Dependencies: 219
-- Data for Name: acceso_vehicular; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5287 (class 0 OID 25612)
-- Dependencies: 221
-- Data for Name: alerta_seguridad; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5355 (class 0 OID 26264)
-- Dependencies: 289
-- Data for Name: anuncio; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--

INSERT INTO bdnexus.anuncio (id_anuncio, titulo, contenido, tipo, usuario_id, fecha_publicacion, fecha_expiracion, prioridad, estado) VALUES (1, 'ambiente cerrado', 'por mantenimineto', 'emergencia', 2, '2025-10-19 09:15:54.066639', '2025-10-19', 'normal', 'activo');
INSERT INTO bdnexus.anuncio (id_anuncio, titulo, contenido, tipo, usuario_id, fecha_publicacion, fecha_expiracion, prioridad, estado) VALUES (2, 'sala de juegos', 'mantenimiento mensual', 'general', 1, '2025-10-19 10:34:00.486393', NULL, 'normal', 'activo');
INSERT INTO bdnexus.anuncio (id_anuncio, titulo, contenido, tipo, usuario_id, fecha_publicacion, fecha_expiracion, prioridad, estado) VALUES (3, 'cierre de predios', 'no habra reservas en areas sociales como:gimnasio,area de juegos,etc', 'general', 1, '2025-10-19 10:55:26.60628', NULL, 'urgente', 'activo');
INSERT INTO bdnexus.anuncio (id_anuncio, titulo, contenido, tipo, usuario_id, fecha_publicacion, fecha_expiracion, prioridad, estado) VALUES (4, 'abcdeefgt', 'gpougfn', 'general', 1, '2025-10-19 12:11:39.260521', NULL, 'alta', 'activo');
INSERT INTO bdnexus.anuncio (id_anuncio, titulo, contenido, tipo, usuario_id, fecha_publicacion, fecha_expiracion, prioridad, estado) VALUES (5, 'color de pared', 'fedfsdfazs', 'general', 1, '2025-10-21 23:18:17.419764', NULL, 'urgente', 'activo');
INSERT INTO bdnexus.anuncio (id_anuncio, titulo, contenido, tipo, usuario_id, fecha_publicacion, fecha_expiracion, prioridad, estado) VALUES (6, 'color', '123456789', 'general', 1, '2025-10-21 23:20:01.141561', NULL, 'normal', 'activo');
INSERT INTO bdnexus.anuncio (id_anuncio, titulo, contenido, tipo, usuario_id, fecha_publicacion, fecha_expiracion, prioridad, estado) VALUES (7, 'a', 'fafaskki', 'general', 1, '2025-10-21 23:48:39.742761', NULL, 'urgente', 'activo');
INSERT INTO bdnexus.anuncio (id_anuncio, titulo, contenido, tipo, usuario_id, fecha_publicacion, fecha_expiracion, prioridad, estado) VALUES (8, 'gth', 'crghyy', 'general', 1, '2025-10-22 08:44:06.236176', NULL, 'urgente', 'activo');
INSERT INTO bdnexus.anuncio (id_anuncio, titulo, contenido, tipo, usuario_id, fecha_publicacion, fecha_expiracion, prioridad, estado) VALUES (9, 'ergth', 'gtr', 'general', 1, '2025-10-22 10:16:41.311418', NULL, 'normal', 'activo');
INSERT INTO bdnexus.anuncio (id_anuncio, titulo, contenido, tipo, usuario_id, fecha_publicacion, fecha_expiracion, prioridad, estado) VALUES (10, 'color de pared', '123', 'general', 1, '2025-10-22 20:27:16.569671', NULL, 'urgente', 'activo');
INSERT INTO bdnexus.anuncio (id_anuncio, titulo, contenido, tipo, usuario_id, fecha_publicacion, fecha_expiracion, prioridad, estado) VALUES (11, 'Corte de agua programada', 'sdf', 'general', 1, '2025-10-22 22:47:43.844691', NULL, 'normal', 'activo');
INSERT INTO bdnexus.anuncio (id_anuncio, titulo, contenido, tipo, usuario_id, fecha_publicacion, fecha_expiracion, prioridad, estado) VALUES (12, 'Corte de luz programada', 'tomar en cuenta', 'general', 1, '2025-10-22 22:50:45.836058', NULL, 'urgente', 'activo');
INSERT INTO bdnexus.anuncio (id_anuncio, titulo, contenido, tipo, usuario_id, fecha_publicacion, fecha_expiracion, prioridad, estado) VALUES (13, 'Corte de gas programada', 'tomar en cuenta', 'general', 1, '2025-10-22 22:51:34.15279', NULL, 'urgente', 'activo');


--
-- TOC entry 5289 (class 0 OID 25622)
-- Dependencies: 223
-- Data for Name: area; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5291 (class 0 OID 25631)
-- Dependencies: 225
-- Data for Name: auditoria; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5379 (class 0 OID 26515)
-- Dependencies: 313
-- Data for Name: avisos; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--

INSERT INTO bdnexus.avisos (id_aviso, tipo_aviso, titulo, descripcion, prioridad, estado, fecha_creacion, id_incidente, ubicacion) VALUES (1, 'incidencia', 'Nueva incidencia reportada: piscina', 'esta sucia - Ubicacion: Torre A', 'Media', 'activo', '2025-10-23 10:26:25.320646', 1, 'Torre A');
INSERT INTO bdnexus.avisos (id_aviso, tipo_aviso, titulo, descripcion, prioridad, estado, fecha_creacion, id_incidente, ubicacion) VALUES (2, 'incidencia', 'Nueva incidencia reportada: color de pared', 'c - Ubicacion: a', 'Media', 'activo', '2025-10-23 10:35:11.556944', 2, 'a');
INSERT INTO bdnexus.avisos (id_aviso, tipo_aviso, titulo, descripcion, prioridad, estado, fecha_creacion, id_incidente, ubicacion) VALUES (3, 'incidencia', 'Nueva incidencia reportada: p5', 'p5 - Ubicacion: p5', 'Media', 'activo', '2025-10-23 12:42:26.710488', 3, 'p5');
INSERT INTO bdnexus.avisos (id_aviso, tipo_aviso, titulo, descripcion, prioridad, estado, fecha_creacion, id_incidente, ubicacion) VALUES (4, 'incidencia', 'Nueva incidencia reportada: mantenimiendo ascesorn', 'mantenimiento asceson sBA 25 - Ubicacion: p5', 'Alta', 'activo', '2025-10-23 13:29:23.072069', 4, 'p5');
INSERT INTO bdnexus.avisos (id_aviso, tipo_aviso, titulo, descripcion, prioridad, estado, fecha_creacion, id_incidente, ubicacion) VALUES (5, 'incidencia', 'Nueva incidencia reportada: MANTEMIENTO ASCENSOR', 'MANTENIMIENTO ASCENSOR - Ubicacion: TODO EL EDIFICIO', 'Alta', 'activo', '2025-10-23 13:37:15.314548', 5, 'TODO EL EDIFICIO');


--
-- TOC entry 5293 (class 0 OID 25641)
-- Dependencies: 227
-- Data for Name: bloqueo_area; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5361 (class 0 OID 26354)
-- Dependencies: 295
-- Data for Name: buzon_digital; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--

INSERT INTO bdnexus.buzon_digital (id_queja, usuario_id, residente_id, tipo, asunto, descripcion, archivos_adjuntos, fecha_creacion, estado, respuesta_admin, fecha_respuesta, admin_id) VALUES (1, 2, 1, 'queja', 'abcde', 'abcdefghij', NULL, '2025-10-19 11:20:28.807911', 'respondido', 'ok', '2025-10-19 11:29:57.813174', 1);
INSERT INTO bdnexus.buzon_digital (id_queja, usuario_id, residente_id, tipo, asunto, descripcion, archivos_adjuntos, fecha_creacion, estado, respuesta_admin, fecha_respuesta, admin_id) VALUES (2, 2, 1, 'queja', 'asdfgh123', 'xrfcxt7u7u', NULL, '2025-10-19 11:50:52.938454', 'respondido', 'h', '2025-10-19 11:51:12.311399', 1);
INSERT INTO bdnexus.buzon_digital (id_queja, usuario_id, residente_id, tipo, asunto, descripcion, archivos_adjuntos, fecha_creacion, estado, respuesta_admin, fecha_respuesta, admin_id) VALUES (3, 2, 1, 'queja', 'piscina sucia', 'errer4frt5', NULL, '2025-10-19 12:13:07.007775', 'respondido', 'ya ya', '2025-10-19 12:46:39.382564', 1);
INSERT INTO bdnexus.buzon_digital (id_queja, usuario_id, residente_id, tipo, asunto, descripcion, archivos_adjuntos, fecha_creacion, estado, respuesta_admin, fecha_respuesta, admin_id) VALUES (4, 2, 1, 'queja', 'piscina sucia', 'errer4frt5', NULL, '2025-10-19 12:13:07.123992', 'respondido', 's', '2025-10-21 21:56:21.783745', 1);
INSERT INTO bdnexus.buzon_digital (id_queja, usuario_id, residente_id, tipo, asunto, descripcion, archivos_adjuntos, fecha_creacion, estado, respuesta_admin, fecha_respuesta, admin_id) VALUES (6, 2, 1, 'sugerencia', 'piscina sucia', 'dfg', NULL, '2025-10-22 20:25:54.889609', 'respondido', 'bien', '2025-10-22 20:26:11.285576', 1);
INSERT INTO bdnexus.buzon_digital (id_queja, usuario_id, residente_id, tipo, asunto, descripcion, archivos_adjuntos, fecha_creacion, estado, respuesta_admin, fecha_respuesta, admin_id) VALUES (7, 2, 1, 'queja', 'Administracion cerrada', 'siempre', NULL, '2025-10-22 23:02:40.340039', 'respondido', 'lo arreglaremos', '2025-10-22 23:03:03.833372', 1);
INSERT INTO bdnexus.buzon_digital (id_queja, usuario_id, residente_id, tipo, asunto, descripcion, archivos_adjuntos, fecha_creacion, estado, respuesta_admin, fecha_respuesta, admin_id) VALUES (5, 2, 1, 'sugerencia', 'ghujkom,j', 'vibhnonpnpnp', NULL, '2025-10-21 21:56:59.842002', 'respondido', 'a', '2025-10-22 23:03:19.540474', 1);


--
-- TOC entry 5295 (class 0 OID 25651)
-- Dependencies: 229
-- Data for Name: clasificacion_incidencia; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5345 (class 0 OID 25994)
-- Dependencies: 279
-- Data for Name: comunicacion_anuncio; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--

INSERT INTO bdnexus.comunicacion_anuncio (id_anuncio, titulo, contenido, autor_id, fecha) VALUES (1, 'hola', 'ascensor suspendido', 1, '2025-10-17 22:38:52.041245');


--
-- TOC entry 5351 (class 0 OID 26023)
-- Dependencies: 285
-- Data for Name: comunicacion_buzon; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5353 (class 0 OID 26034)
-- Dependencies: 287
-- Data for Name: comunicacion_chat; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--

INSERT INTO bdnexus.comunicacion_chat (id_mensaje, usuario_id, nombre_usuario, mensaje, fecha) VALUES (1, 1, 'ariatna', 'hola', '2025-10-17 22:39:22.89597');


--
-- TOC entry 5347 (class 0 OID 26004)
-- Dependencies: 281
-- Data for Name: comunicacion_votacion; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5349 (class 0 OID 26015)
-- Dependencies: 283
-- Data for Name: comunicacion_voto; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5363 (class 0 OID 26380)
-- Dependencies: 297
-- Data for Name: config_notificacion; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5297 (class 0 OID 25659)
-- Dependencies: 231
-- Data for Name: configuracion_sistema; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5299 (class 0 OID 25668)
-- Dependencies: 233
-- Data for Name: consumo; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5383 (class 0 OID 33822)
-- Dependencies: 317
-- Data for Name: consumos_generales; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5301 (class 0 OID 25682)
-- Dependencies: 235
-- Data for Name: departamento; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5303 (class 0 OID 25693)
-- Dependencies: 237
-- Data for Name: factura; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5305 (class 0 OID 25703)
-- Dependencies: 239
-- Data for Name: fecha_bloqueada; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5307 (class 0 OID 25713)
-- Dependencies: 241
-- Data for Name: incidencia; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5375 (class 0 OID 26493)
-- Dependencies: 309
-- Data for Name: incidente; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--

INSERT INTO bdnexus.incidente (id, tipo, prioridad, titulo, descripcion, ubicacion, contacto, archivo, fecha_reporte, estado, tecnico_asignado) VALUES (2, 'Electricidad', 'Media', 'color de pared', 'c', 'a', '', NULL, '2025-10-23 10:35:11.540722', 'CERRADO', 'Juan Pérez');
INSERT INTO bdnexus.incidente (id, tipo, prioridad, titulo, descripcion, ubicacion, contacto, archivo, fecha_reporte, estado, tecnico_asignado) VALUES (1, 'Mantenimiento', 'Media', 'piscina', 'esta sucia', 'Torre A', '', NULL, '2025-10-23 10:26:25.30838', 'PENDIENTE', 'Juan Pérez');
INSERT INTO bdnexus.incidente (id, tipo, prioridad, titulo, descripcion, ubicacion, contacto, archivo, fecha_reporte, estado, tecnico_asignado) VALUES (3, 'Electricidad', 'Media', 'p5', 'p5', 'p5', '789654', 'uploads/68fa5af29d402_1761237746.jpeg', '2025-10-23 12:42:26.655462', 'PENDIENTE', NULL);
INSERT INTO bdnexus.incidente (id, tipo, prioridad, titulo, descripcion, ubicacion, contacto, archivo, fecha_reporte, estado, tecnico_asignado) VALUES (4, 'Mantenimiento', 'Alta', 'mantenimiendo ascesorn', 'mantenimiento asceson sBA 25', 'p5', '789654', NULL, '2025-10-23 13:29:23.049462', 'CERRADO', 'Juan Pérez');
INSERT INTO bdnexus.incidente (id, tipo, prioridad, titulo, descripcion, ubicacion, contacto, archivo, fecha_reporte, estado, tecnico_asignado) VALUES (5, 'Mantenimiento', 'Alta', 'MANTEMIENTO ASCENSOR', 'MANTENIMIENTO ASCENSOR', 'TODO EL EDIFICIO', '123456789', 'uploads/68fa67cb46fd2_1761241035.jpeg', '2025-10-23 13:37:15.296047', 'CERRADO', NULL);


--
-- TOC entry 5309 (class 0 OID 25724)
-- Dependencies: 243
-- Data for Name: log_actividad; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--

INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 1, 1, '2025-10-16 14:41:41.867092');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 2, 1, '2025-10-16 14:47:04.927182');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 3, 1, '2025-10-17 19:22:51.720577');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 4, 1, '2025-10-18 18:36:35.803924');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 5, 1, '2025-10-18 19:08:16.316891');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 6, 2, '2025-10-18 19:13:30.670923');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 7, 1, '2025-10-19 08:17:19.853081');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 8, 2, '2025-10-19 09:11:47.219047');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 9, 1, '2025-10-19 09:13:16.0682');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 10, 1, '2025-10-21 17:15:09.242943');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 11, 2, '2025-10-21 17:35:42.071683');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 12, 1, '2025-10-21 22:39:50.774639');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 13, 2, '2025-10-22 08:23:30.713139');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 14, 1, '2025-10-22 08:25:08.297483');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 15, 1, '2025-10-22 13:40:39.424165');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 16, 2, '2025-10-22 13:40:50.464068');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 17, 1, '2025-10-22 18:55:33.423666');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 18, 2, '2025-10-22 20:25:09.640867');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 19, 2, '2025-10-23 06:50:24.025941');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 20, 1, '2025-10-23 12:23:22.163606');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 21, 1, '2025-10-24 12:38:15.48268');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 22, 2, '2025-10-24 18:26:33.288798');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 23, 1, '2025-10-24 18:29:49.959019');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 24, 2, '2025-10-24 20:02:37.637756');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 25, 2, '2025-10-25 15:45:13.348965');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 26, 2, '2025-10-25 18:55:16.822004');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 27, 2, '2025-10-28 17:36:37.244032');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 28, 2, '2025-10-29 17:17:03.253144');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 29, 1, '2025-10-29 21:16:44.936356');
INSERT INTO bdnexus.log_actividad (accion, id_log, usuario_id, fecha) VALUES ('Inicio de sesión exitoso', 30, 2, '2025-10-29 22:36:59.675935');


--
-- TOC entry 5367 (class 0 OID 26419)
-- Dependencies: 301
-- Data for Name: mensaje_archivo; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--

INSERT INTO bdnexus.mensaje_archivo (id_archivo, mensaje_id, nombre_original, ruta, mime, tamano, tipo_general, creado) VALUES (1, 15, 'fachada.jpeg', 'uploads/chat/2d4a2f053cf2dbfb.jpeg', 'image/jpeg', 73056, 'image', '2025-10-21 19:09:57.002217');
INSERT INTO bdnexus.mensaje_archivo (id_archivo, mensaje_id, nombre_original, ruta, mime, tamano, tipo_general, creado) VALUES (2, 35, 'fachada.jpeg', 'uploads/chat/bcaa5e9a678ee786.jpeg', 'image/jpeg', 73056, 'image', '2025-10-21 20:14:33.986282');
INSERT INTO bdnexus.mensaje_archivo (id_archivo, mensaje_id, nombre_original, ruta, mime, tamano, tipo_general, creado) VALUES (3, 47, 'fachada.jpeg', 'uploads/chat/51d17b937446bb53.jpeg', 'image/jpeg', 73056, 'image', '2025-10-21 23:22:27.94956');
INSERT INTO bdnexus.mensaje_archivo (id_archivo, mensaje_id, nombre_original, ruta, mime, tamano, tipo_general, creado) VALUES (4, 48, 'fachada.jpeg', 'uploads/chat/1f0c1f039ecb0e70.jpeg', 'image/jpeg', 73056, 'image', '2025-10-21 23:22:49.047246');
INSERT INTO bdnexus.mensaje_archivo (id_archivo, mensaje_id, nombre_original, ruta, mime, tamano, tipo_general, creado) VALUES (5, 51, 'fachada.jpeg', 'uploads/chat/c852f0ae88c3d6be.jpeg', 'image/jpeg', 73056, 'image', '2025-10-22 11:40:50.775768');
INSERT INTO bdnexus.mensaje_archivo (id_archivo, mensaje_id, nombre_original, ruta, mime, tamano, tipo_general, creado) VALUES (6, 58, 'fachada.jpeg', 'uploads/chat/083f19d9db9e00bf.jpeg', 'image/jpeg', 73056, 'image', '2025-10-22 22:46:50.44484');
INSERT INTO bdnexus.mensaje_archivo (id_archivo, mensaje_id, nombre_original, ruta, mime, tamano, tipo_general, creado) VALUES (7, 61, 'jardin.jpeg', 'uploads/chat/8f1c2096f0bf8c5d.jpeg', 'image/jpeg', 14963, 'image', '2025-10-23 12:30:11.183249');


--
-- TOC entry 5359 (class 0 OID 26337)
-- Dependencies: 293
-- Data for Name: mensaje_chat; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--

INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (1, 2, 'hola admi', '2025-10-19 09:12:09.13144', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (2, 1, 'hola residente', '2025-10-19 09:13:37.778995', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (3, 2, 'todo biene', '2025-10-19 09:14:03.19203', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (4, 1, 'que bueno...', '2025-10-19 10:32:55.265688', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (5, 1, 'buenas....', '2025-10-19 10:52:44.905647', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (6, 2, 'hola', '2025-10-19 12:11:02.672101', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (7, 2, '1', '2025-10-21 18:01:13.239077', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (8, 1, '2', '2025-10-21 18:01:22.34113', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (9, 2, '3', '2025-10-21 18:01:27.96839', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (10, 2, '3', '2025-10-21 18:01:30.400133', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (11, 2, '5', '2025-10-21 18:26:37.98058', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (12, 2, 'a', '2025-10-21 18:26:53.626549', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (13, 1, '1', '2025-10-21 18:40:32.153534', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (14, 2, '2', '2025-10-21 18:44:38.378856', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (15, 2, '', '2025-10-21 19:09:57.002217', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (18, 2, '', '2025-10-21 19:13:57.902179', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (22, 2, '', '2025-10-21 19:37:14.432149', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (23, 2, '123', '2025-10-21 19:51:43.138975', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (24, 2, '', '2025-10-21 19:51:49.87993', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (25, 2, '', '2025-10-21 19:51:50.731292', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (26, 2, '', '2025-10-21 19:51:51.008056', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (27, 2, '', '2025-10-21 19:51:51.327077', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (28, 2, 'HOLAAAA', '2025-10-21 20:08:09.237854', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (29, 2, ',,,', '2025-10-21 20:08:28.87349', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (30, 2, 'A', '2025-10-21 20:09:14.360306', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (31, 1, 'M', '2025-10-21 20:10:15.157089', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (32, 1, 'S', '2025-10-21 20:13:16.318299', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (33, 1, 'K', '2025-10-21 20:13:57.274774', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (34, 2, 'A', '2025-10-21 20:14:08.402536', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (35, 1, '', '2025-10-21 20:14:33.986282', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (36, 1, '.', '2025-10-21 20:29:20.657931', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (37, 1, 'm', '2025-10-21 20:29:32.086646', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (38, 2, 'O', '2025-10-21 20:39:57.195268', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (39, 2, 'F', '2025-10-21 20:58:59.380838', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (40, 2, '...', '2025-10-21 21:08:41.259303', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (41, 2, '.', '2025-10-21 21:22:07.693131', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (42, 1, 'n', '2025-10-21 21:22:17.969236', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (43, 1, 'h', '2025-10-21 21:43:31.339293', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (44, 2, 'x', '2025-10-21 22:20:36.232384', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (45, 1, 'a', '2025-10-21 23:22:04.753749', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (46, 2, 'b', '2025-10-21 23:22:16.920491', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (47, 1, '', '2025-10-21 23:22:27.94956', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (48, 2, '', '2025-10-21 23:22:49.047246', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (49, 1, 'hola', '2025-10-22 10:16:16.239736', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (50, 2, 'hola', '2025-10-22 11:40:32.694492', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (51, 1, '', '2025-10-22 11:40:50.775768', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (52, 2, 'g', '2025-10-22 14:32:16.53348', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (53, 1, 'hola', '2025-10-22 20:24:09.335163', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (54, 1, 'hola', '2025-10-22 22:45:45.248876', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (55, 2, 'todo bien', '2025-10-22 22:46:00.010245', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (56, 2, 'a', '2025-10-22 22:46:23.902338', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (57, 1, 'x', '2025-10-22 22:46:39.507147', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (58, 1, '', '2025-10-22 22:46:50.44484', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (60, 2, 'HOLA...', '2025-10-23 12:29:59.776837', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (61, 1, '', '2025-10-23 12:30:11.183249', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (62, 1, 'hola', '2025-10-24 17:59:06.580083', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (63, 1, 'como estan?', '2025-10-24 17:59:13.275029', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (64, 2, 'chat', '2025-10-25 16:05:46.575257', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (65, 1, 'como están?', '2025-10-25 19:32:21.960481', 'texto', NULL, false);
INSERT INTO bdnexus.mensaje_chat (id_mensaje, usuario_id, mensaje, fecha_envio, tipo, archivo_url, leido) VALUES (66, 2, '...', '2025-10-28 18:32:30.041372', 'texto', NULL, false);


--
-- TOC entry 5311 (class 0 OID 25735)
-- Dependencies: 245
-- Data for Name: notificacion; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--

INSERT INTO bdnexus.notificacion (id_notificacion, usuario_id, mensaje, leido, fecha) VALUES (1, 1, 'Nuevo anuncio: hola', false, '2025-10-17 22:38:52.068013');
INSERT INTO bdnexus.notificacion (id_notificacion, usuario_id, mensaje, leido, fecha) VALUES (2, 1, 'como estas', false, '2025-10-18 19:37:48.146444');
INSERT INTO bdnexus.notificacion (id_notificacion, usuario_id, mensaje, leido, fecha) VALUES (3, 1, 'todo bien...', false, '2025-10-18 19:38:22.459455');
INSERT INTO bdnexus.notificacion (id_notificacion, usuario_id, mensaje, leido, fecha) VALUES (4, 1, '...', false, '2025-10-18 19:40:40.20495');


--
-- TOC entry 5365 (class 0 OID 26397)
-- Dependencies: 299
-- Data for Name: notificacion_push; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5371 (class 0 OID 26451)
-- Dependencies: 305
-- Data for Name: opcion_votacion; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--

INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (1, 58, 'hoy');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (2, 58, 'mañana');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (3, 59, 'hoy');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (4, 59, 'mañana');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (5, 60, 'a');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (6, 60, 'b');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (7, 60, 'c');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (8, 61, 'azul,blanco');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (9, 61, 'rojo');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (10, 62, 'azul,blanco');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (11, 62, 'rojo');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (12, 63, 'a');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (13, 63, 'b');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (14, 64, 'a');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (15, 64, 'b');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (16, 65, 'a');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (17, 65, 'b');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (18, 66, 'a');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (19, 66, 'b');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (20, 67, 'a');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (21, 67, 'b');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (22, 68, 'a');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (23, 68, 'b');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (24, 69, 'a');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (25, 69, 'f');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (26, 69, 'e');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (27, 70, '1');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (28, 70, '2');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (29, 70, '3');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (30, 71, '1');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (31, 71, '2');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (32, 71, '3');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (33, 72, '1');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (34, 72, '2');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (35, 73, 'azul');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (36, 73, 'blanco');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (37, 74, '1');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (38, 74, '2');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (39, 74, '3');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (40, 75, '1');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (41, 75, '22');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (42, 75, '333');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (43, 75, '4444');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (44, 76, '1');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (45, 76, '2 2');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (46, 76, '3 3 3');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (47, 76, '4 4 4 4');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (48, 77, '1');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (49, 77, '2 2');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (50, 77, '33333');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (51, 77, '44444');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (52, 78, '1');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (53, 78, '2');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (54, 78, '3');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (55, 78, '4');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (56, 79, '1');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (57, 79, '2');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (58, 79, '3');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (59, 79, '4');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (60, 80, 'a');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (61, 80, 'b');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (62, 80, 'c');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (63, 81, 'a');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (64, 81, 's');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (65, 81, '4');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (66, 82, 'a');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (67, 82, 's');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (68, 82, '2');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (69, 83, 'a');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (70, 83, 's');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (71, 83, 'hg');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (72, 84, 'a');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (73, 84, 's');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (74, 84, 'j');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (75, 84, '1');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (76, 85, 'a');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (77, 85, 's');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (78, 85, 'g');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (79, 86, 'a');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (80, 86, 's');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (81, 86, 'rtf');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (82, 87, '1');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (83, 87, 'n');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (84, 87, 'k');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (85, 88, 'qe');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (86, 88, 'cfrg');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (87, 88, 'eff');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (88, 89, 'a');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (89, 89, 'b');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (90, 89, 'c');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (91, 90, 'a');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (92, 90, 'b');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (93, 90, 'n');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (94, 90, 'v');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (95, 91, 'f');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (96, 91, 'g');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (97, 91, 'h');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (98, 91, 'j');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (99, 92, '1');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (100, 92, '2');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (101, 92, '3');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (102, 92, '4');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (103, 93, '1');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (104, 93, '2');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (105, 93, '3');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (106, 93, '4');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (107, 94, 'r');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (108, 94, 't');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (109, 94, 'y');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (110, 94, 'u');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (111, 95, 'r');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (112, 95, 't');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (113, 96, 'e');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (114, 96, 'r');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (115, 96, 'j');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (116, 97, 'g');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (117, 97, 't');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (118, 97, 'e');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (119, 97, 'y');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (120, 98, '1');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (121, 98, '2');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (122, 98, '3');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (123, 98, '4');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (124, 99, '1');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (125, 99, '2');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (126, 99, '3');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (127, 99, '4');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (128, 100, 'v');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (129, 100, 'b');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (130, 100, 'n');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (131, 101, '3');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (132, 101, '2');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (133, 102, 'd');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (134, 102, 'f');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (135, 102, 't');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (136, 103, 'jik');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (137, 103, 'lop');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (138, 103, 'cvf');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (139, 104, '1');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (140, 104, '2');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (141, 104, '3');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (142, 104, '4');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (143, 105, 'azul');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (144, 105, 'hoy');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (145, 106, 'azul');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (146, 106, 'hoy');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (147, 106, 'cv');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (148, 107, 'azul,blanco');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (149, 107, 'hoydf');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (150, 107, 'cvb');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (151, 108, '1');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (152, 108, '2');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (153, 108, '3');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (154, 109, '7');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (155, 109, '8xw');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (156, 109, 'wx');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (157, 109, 'x');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (158, 110, '7');
INSERT INTO bdnexus.opcion_votacion (id_opcion, votacion_id, texto_opcion) VALUES (159, 110, '8xw');


--
-- TOC entry 5313 (class 0 OID 25746)
-- Dependencies: 247
-- Data for Name: pago; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5381 (class 0 OID 33805)
-- Dependencies: 315
-- Data for Name: pagos_nomina; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5315 (class 0 OID 25759)
-- Dependencies: 249
-- Data for Name: personal_seguridad; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5317 (class 0 OID 25766)
-- Dependencies: 251
-- Data for Name: prediccion_morosidad; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5319 (class 0 OID 25776)
-- Dependencies: 253
-- Data for Name: registro_attempts; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--

INSERT INTO bdnexus.registro_attempts (id, "timestamp", success, ip_address, email) VALUES (1, '2025-10-16 14:38:32.529715', true, '::1', 'ariatnamano@gmail.com');
INSERT INTO bdnexus.registro_attempts (id, "timestamp", success, ip_address, email) VALUES (2, '2025-10-18 19:11:08.327982', true, '::1', 'mikaelagomes424@gmail.com');


--
-- TOC entry 5321 (class 0 OID 25785)
-- Dependencies: 255
-- Data for Name: registro_camara; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5323 (class 0 OID 25793)
-- Dependencies: 257
-- Data for Name: reserva; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5325 (class 0 OID 25803)
-- Dependencies: 259
-- Data for Name: residente; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--

INSERT INTO bdnexus.residente (id_residente, estado, usuario_id, fecha_salida, departamento_id, fecha_ingreso, created_at, nombre, telefono, bloque, documento, email) VALUES (1, 'activo', 2, NULL, NULL, NULL, '2025-10-19 11:20:07.678393-04', 'mika', NULL, NULL, NULL, 'mikaelagomes424@gmail.com');


--
-- TOC entry 5327 (class 0 OID 25814)
-- Dependencies: 261
-- Data for Name: rol; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--

INSERT INTO bdnexus.rol (descripcion, id_rol, nombre) VALUES ('rol con todos los privilegios', 1, 'administrador');
INSERT INTO bdnexus.rol (descripcion, id_rol, nombre) VALUES ('rol para empleados del sistema', 2, 'personal');
INSERT INTO bdnexus.rol (descripcion, id_rol, nombre) VALUES ('rol de usuarios residentes', 3, 'residente');


--
-- TOC entry 5329 (class 0 OID 25823)
-- Dependencies: 263
-- Data for Name: servicio; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5377 (class 0 OID 26504)
-- Dependencies: 311
-- Data for Name: tecnicos; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--

INSERT INTO bdnexus.tecnicos (id, nombre, especialidad, email, telefono, disponible, fecha_registro) VALUES (2, 'María González', 'Plomería', 'mapdan00@gmail.com', '6553605', true, '2025-10-23 10:25:06.846954');
INSERT INTO bdnexus.tecnicos (id, nombre, especialidad, email, telefono, disponible, fecha_registro) VALUES (3, 'Carlos Rodríguez', 'Mantenimiento General', 'salasomar189@gmail.com', '78850600', true, '2025-10-23 10:25:06.846954');
INSERT INTO bdnexus.tecnicos (id, nombre, especialidad, email, telefono, disponible, fecha_registro) VALUES (4, 'Ana Martínez', 'Seguridad', 'lunaluisalv@gmail.com', '78845800', true, '2025-10-23 10:25:06.846954');
INSERT INTO bdnexus.tecnicos (id, nombre, especialidad, email, telefono, disponible, fecha_registro) VALUES (5, 'Equipo de Mantenimiento', 'General', 'karinaquisbert250@gmail.com', '76550482', true, '2025-10-23 10:25:06.846954');
INSERT INTO bdnexus.tecnicos (id, nombre, especialidad, email, telefono, disponible, fecha_registro) VALUES (1, 'Juan Pérez', 'Electricidad', 'karinarosales884@gmail.com', '78875280', true, '2025-10-23 10:25:06.846954');


--
-- TOC entry 5331 (class 0 OID 25832)
-- Dependencies: 265
-- Data for Name: ticket; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5333 (class 0 OID 25843)
-- Dependencies: 267
-- Data for Name: tipo_incidencia; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5335 (class 0 OID 25852)
-- Dependencies: 269
-- Data for Name: token_recuperacion; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--

INSERT INTO bdnexus.token_recuperacion (expiracion, usuario_id, token, id_token) VALUES ('2025-10-17 14:38:32.518492', 1, 'eca6f6ab10a9b64d31a62d760cd6d4d456d774a4fa616bfec1212203bff662da', 1);
INSERT INTO bdnexus.token_recuperacion (expiracion, usuario_id, token, id_token) VALUES ('2025-10-19 19:11:08.324445', 2, '3fb3a5f9ae8624218623aca6480462f4da3bce8e7488c4031c8d4aed4fe5cb29', 2);


--
-- TOC entry 5337 (class 0 OID 25861)
-- Dependencies: 271
-- Data for Name: usuario; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--

INSERT INTO bdnexus.usuario (email_cifrado, nombre, email, id_usuario, created_at, rol_id, nombre_cifrado, password_hash, telefono, telefono_cifrado) VALUES ('sAkYavkOP9GAmg2WLwslQmhGM2hITGN3U3hPOW5WaXpzQ1dzQUFEc0IydzBSYUMxc0NEY2pLRXVhVDA9', 'ariatna', 'ariatnamano@gmail.com', 1, '2025-10-16 14:38:32.49963', 1, 'vFQBf7yB38S1supqVPt7XUQ3TzZiZzByK1dZbzZWSXF0ZG9qdVE9PQ==', '$2y$10$wR5us/7cgdmKLwPrpg8XEefOu2f3gSeyQ2wi4dG6dRLmCU2MR4lGW', '79114403', 'dF4nooc4ei/96Jq9HThrS0ozUHZYbXNyMnFHbk9jT1V2NE5hcWc9PQ==');
INSERT INTO bdnexus.usuario (email_cifrado, nombre, email, id_usuario, created_at, rol_id, nombre_cifrado, password_hash, telefono, telefono_cifrado) VALUES ('C0MhK2L1NXo0roIIe/7gITJCZHV4RWJwTmRWQUc4Z1NkTmZrdmx6VkcxdysyTW9Ba2N0UURaMExzUzQ9', 'mika', 'mikaelagomes424@gmail.com', 2, '2025-10-18 19:11:08.308532', 2, 'JvfwkRoPBMmWOSb+wXdN7GdBZDAwaENBN2JPMGIxRXE4MGgvTEE9PQ==', '$2y$10$nnFRBcAHkWDOAfUNBVSahef.d4ZbYIB9eqDIYKnIuWXGi2f52fLT2', '61114068', '0Zy8uAEyAORt+jowiVlgvjZzdi9yRXNZSDV2cDZxV0JyMC9ENVE9PQ==');


--
-- TOC entry 5339 (class 0 OID 25871)
-- Dependencies: 273
-- Data for Name: vehiculo; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5341 (class 0 OID 25879)
-- Dependencies: 275
-- Data for Name: visita; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5343 (class 0 OID 25887)
-- Dependencies: 277
-- Data for Name: visitante; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5369 (class 0 OID 26435)
-- Dependencies: 303
-- Data for Name: votacion; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--

INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (62, 'color de pared', '', '2025-10-22 15:10:11.358147', '2025-10-24 00:00:00', 1, '2025-10-22 15:10:11.358147', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (61, 'color de pared', '', '2025-10-22 15:07:26.97915', '2025-10-24 00:00:00', 1, '2025-10-22 15:07:26.97915', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (60, '12345678', 'abcd', '2025-10-22 15:04:44.487979', '2025-10-23 00:00:00', 1, '2025-10-22 15:04:44.487979', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (63, 'sala de juegos', '', '2025-10-22 15:16:47.81102', '2025-10-24 00:00:00', 1, '2025-10-22 15:16:47.81102', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (59, 'Día de Asamblea', '', '2025-10-22 15:03:01.201688', '2025-10-24 00:00:00', 1, '2025-10-22 15:03:01.201688', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (58, 'Día de Asamblea', '', '2025-10-22 14:57:09.346071', '2025-10-24 00:00:00', 1, '2025-10-22 14:57:09.346071', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (64, 'color de pared', '', '2025-10-22 15:20:00.631404', '2025-10-23 00:00:00', 1, '2025-10-22 15:20:00.631404', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (67, 'color de pared', '', '2025-10-22 15:34:47.253625', '2025-10-24 23:59:59', 1, '2025-10-22 15:34:47.253625', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (66, 'color de pared', '', '2025-10-22 15:34:26.042025', '2025-10-24 23:59:59', 1, '2025-10-22 15:34:26.042025', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (65, 'color de pared', '', '2025-10-22 15:29:39.402365', '2025-10-24 00:00:00', 1, '2025-10-22 15:29:39.402365', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (68, 'color de pared', '', '2025-10-22 15:38:58.476156', '2025-10-24 00:00:00', 1, '2025-10-22 15:38:58.476156', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (69, 'color de pared', '', '2025-10-22 15:40:29.734539', '2025-10-24 00:00:00', 1, '2025-10-22 15:40:29.734539', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (71, 'Día de Asamblea', '', '2025-10-22 15:58:15.774634', '2025-10-23 00:00:00', 1, '2025-10-22 15:58:15.774634', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (93, 'color de pared', '', '2025-10-22 19:35:59.29597', '2025-10-24 23:59:59', 1, '2025-10-22 19:35:59.29597', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (72, 'color de pared', '', '2025-10-22 15:59:39.712503', '2025-10-24 00:00:00', 1, '2025-10-22 15:59:39.712503', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (70, 'Día de Asamblea', '', '2025-10-22 15:55:27.260878', '2025-10-24 00:00:00', 1, '2025-10-22 15:55:27.260878', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (73, 'color de pared', '', '2025-10-22 17:12:06.16699', '2025-10-24 00:00:00', 1, '2025-10-22 17:12:06.16699', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (74, 'abcdefg', 'b', '2025-10-22 17:13:47.8687', '2025-10-23 00:00:00', 1, '2025-10-22 17:13:47.8687', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (75, '123456', 'abcde', '2025-10-22 17:17:36.17558', '2025-10-23 00:00:00', 1, '2025-10-22 17:17:36.17558', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (76, '1234', 'ABCD', '2025-10-22 17:25:11.600951', '2025-10-24 00:00:00', 1, '2025-10-22 17:25:11.600951', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (77, '1234', 'ADFDF', '2025-10-22 17:28:51.773267', '2025-10-24 00:00:00', 1, '2025-10-22 17:28:51.773267', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (78, 'color de pared', '', '2025-10-22 17:51:53.238753', '2025-10-23 00:00:00', 1, '2025-10-22 17:51:53.238753', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (79, 'color de pared', '', '2025-10-22 17:59:23.402566', '2025-10-23 00:00:00', 1, '2025-10-22 17:59:23.402566', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (80, 'color de pared', '', '2025-10-22 18:11:48.982425', '2025-10-24 00:00:00', 1, '2025-10-22 18:11:48.982425', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (81, 'color de pared', '', '2025-10-22 18:19:14.051123', '2025-10-25 00:00:00', 1, '2025-10-22 18:19:14.051123', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (82, 'color de pared', '', '2025-10-22 18:32:36.4766', '2025-10-25 00:00:00', 1, '2025-10-22 18:32:36.4766', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (83, 'color de pared', '', '2025-10-22 18:33:46.556727', '2025-10-25 00:00:00', 1, '2025-10-22 18:33:46.556727', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (84, 'color de pared', '', '2025-10-22 18:35:49.680584', '2025-10-25 00:00:00', 1, '2025-10-22 18:35:49.680584', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (85, 'color de pared', '', '2025-10-22 18:46:40.00841', '2025-10-25 00:00:00', 1, '2025-10-22 18:46:40.00841', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (86, 'color de pared', '', '2025-10-22 18:50:53.56421', '2025-10-25 00:00:00', 1, '2025-10-22 18:50:53.56421', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (87, 'color de pared', 'gh', '2025-10-22 18:54:21.443216', '2025-10-25 00:00:00', 1, '2025-10-22 18:54:21.443216', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (88, 'frg', '', '2025-10-22 18:56:04.956641', '2025-10-24 00:00:00', 1, '2025-10-22 18:56:04.956641', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (90, 'Día de Asamblea', '', '2025-10-22 19:05:13.371904', '2025-10-24 00:00:00', 1, '2025-10-22 19:05:13.371904', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (89, 'Día de Asamblea', '', '2025-10-22 18:57:26.702832', '2025-10-24 00:00:00', 1, '2025-10-22 18:57:26.702832', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (92, 'color de pared', '', '2025-10-22 19:08:49.495106', '2025-10-24 00:00:00', 1, '2025-10-22 19:08:49.495106', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (91, 'asd', '', '2025-10-22 19:06:39.006476', '2025-10-25 00:00:00', 1, '2025-10-22 19:06:39.006476', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (95, 'Día de Asamblea', '', '2025-10-22 19:39:41.973517', '2025-10-24 23:59:59', 1, '2025-10-22 19:39:41.973517', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (96, 'njmk', '', '2025-10-22 19:40:14.301175', '2025-10-24 23:59:59', 1, '2025-10-22 19:40:14.301175', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (94, 'Día de Asamblea', '', '2025-10-22 19:39:06.714335', '2025-10-24 23:59:59', 1, '2025-10-22 19:39:06.714335', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (98, '1589', '', '2025-10-22 19:43:34.379986', '2025-11-01 00:00:00', 1, '2025-10-22 19:43:34.379986', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (97, 'efgv', '', '2025-10-22 19:43:04.527462', '2025-10-24 00:00:00', 1, '2025-10-22 19:43:04.527462', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (102, 'vbn', '', '2025-10-22 20:13:34.546789', '2025-10-31 00:00:00', 1, '2025-10-22 20:13:34.546789', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (101, 'color de pared', '', '2025-10-22 20:13:06.492016', '2025-10-24 00:00:00', 1, '2025-10-22 20:13:06.492016', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (100, 'assd', '', '2025-10-22 20:11:19.439695', '2025-10-26 00:00:00', 1, '2025-10-22 20:11:19.439695', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (99, 'erty', '', '2025-10-22 20:10:33.799895', '2025-10-24 00:00:00', 1, '2025-10-22 20:10:33.799895', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (105, 'color de pared', 'aasd', '2025-10-22 22:04:42.664428', '2025-10-23 10:05:00', 1, '2025-10-22 22:04:42.664428', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (104, 'rtg', '', '2025-10-22 20:23:21.915749', '2025-10-24 00:00:00', 1, '2025-10-22 20:23:21.915749', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (103, 'color de rejas', '', '2025-10-22 20:22:53.077263', '2025-10-24 00:00:00', 1, '2025-10-22 20:22:53.077263', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (107, 'vfg', 'asad', '2025-10-22 22:15:50.651283', '2025-10-23 12:00:00', 1, '2025-10-22 22:15:50.651283', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (106, 'color de pared', 'asd', '2025-10-22 22:10:34.758079', '2025-10-23 12:00:00', 1, '2025-10-22 22:10:34.758079', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (108, 'color de pared', 'asd', '2025-10-22 22:41:06.932547', '2025-10-23 12:00:00', 1, '2025-10-22 22:41:06.932547', 'activa');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (109, 'jmk', 'bhn', '2025-10-22 22:42:03.858089', '2025-10-24 02:45:00', 1, '2025-10-22 22:42:03.858089', 'eliminada');
INSERT INTO bdnexus.votacion (id_votacion, titulo, descripcion, fecha_inicio, fecha_cierre, usuario_id, fecha_creacion, estado) VALUES (110, 'jmk', 'n', '2025-10-24 18:04:47.746696', '2025-10-31 20:06:00', 1, '2025-10-24 18:04:47.746696', 'activa');


--
-- TOC entry 5373 (class 0 OID 26463)
-- Dependencies: 307
-- Data for Name: voto; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--

INSERT INTO bdnexus.voto (id_voto, votacion_id, opcion_id, usuario_id, fecha_voto) VALUES (1, 59, 3, 2, '2025-10-22 15:03:35.614821');
INSERT INTO bdnexus.voto (id_voto, votacion_id, opcion_id, usuario_id, fecha_voto) VALUES (2, 60, 5, 2, '2025-10-22 15:05:23.640583');
INSERT INTO bdnexus.voto (id_voto, votacion_id, opcion_id, usuario_id, fecha_voto) VALUES (3, 68, 22, 2, '2025-10-22 15:39:12.110568');
INSERT INTO bdnexus.voto (id_voto, votacion_id, opcion_id, usuario_id, fecha_voto) VALUES (4, 70, 28, 2, '2025-10-22 15:56:02.573971');
INSERT INTO bdnexus.voto (id_voto, votacion_id, opcion_id, usuario_id, fecha_voto) VALUES (5, 71, 31, 2, '2025-10-22 15:58:34.265878');
INSERT INTO bdnexus.voto (id_voto, votacion_id, opcion_id, usuario_id, fecha_voto) VALUES (6, 72, 33, 2, '2025-10-22 15:59:52.34391');
INSERT INTO bdnexus.voto (id_voto, votacion_id, opcion_id, usuario_id, fecha_voto) VALUES (7, 73, 35, 2, '2025-10-22 17:12:25.503191');
INSERT INTO bdnexus.voto (id_voto, votacion_id, opcion_id, usuario_id, fecha_voto) VALUES (8, 74, 38, 2, '2025-10-22 17:14:26.689593');
INSERT INTO bdnexus.voto (id_voto, votacion_id, opcion_id, usuario_id, fecha_voto) VALUES (9, 75, 42, 2, '2025-10-22 17:17:56.955179');
INSERT INTO bdnexus.voto (id_voto, votacion_id, opcion_id, usuario_id, fecha_voto) VALUES (10, 105, 143, 2, '2025-10-22 22:05:06.020012');
INSERT INTO bdnexus.voto (id_voto, votacion_id, opcion_id, usuario_id, fecha_voto) VALUES (11, 107, 148, 2, '2025-10-22 22:27:52.507914');
INSERT INTO bdnexus.voto (id_voto, votacion_id, opcion_id, usuario_id, fecha_voto) VALUES (12, 108, 151, 2, '2025-10-22 22:41:23.603546');
INSERT INTO bdnexus.voto (id_voto, votacion_id, opcion_id, usuario_id, fecha_voto) VALUES (13, 109, 154, 2, '2025-10-22 23:02:07.415797');
INSERT INTO bdnexus.voto (id_voto, votacion_id, opcion_id, usuario_id, fecha_voto) VALUES (14, 110, 158, 2, '2025-10-29 19:05:26.511194');


--
-- TOC entry 5357 (class 0 OID 26312)
-- Dependencies: 291
-- Data for Name: voto_usuario; Type: TABLE DATA; Schema: bdnexus; Owner: postgres
--



--
-- TOC entry 5438 (class 0 OID 0)
-- Dependencies: 218
-- Name: acceso_vehicular_id_acceso_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.acceso_vehicular_id_acceso_seq', 1, false);


--
-- TOC entry 5439 (class 0 OID 0)
-- Dependencies: 220
-- Name: alerta_seguridad_id_alerta_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.alerta_seguridad_id_alerta_seq', 1, false);


--
-- TOC entry 5440 (class 0 OID 0)
-- Dependencies: 288
-- Name: anuncio_id_anuncio_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.anuncio_id_anuncio_seq', 13, true);


--
-- TOC entry 5441 (class 0 OID 0)
-- Dependencies: 222
-- Name: area_id_area_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.area_id_area_seq', 1, false);


--
-- TOC entry 5442 (class 0 OID 0)
-- Dependencies: 224
-- Name: auditoria_id_auditoria_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.auditoria_id_auditoria_seq', 1, false);


--
-- TOC entry 5443 (class 0 OID 0)
-- Dependencies: 312
-- Name: avisos_id_aviso_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.avisos_id_aviso_seq', 5, true);


--
-- TOC entry 5444 (class 0 OID 0)
-- Dependencies: 226
-- Name: bloqueo_area_id_bloqueo_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.bloqueo_area_id_bloqueo_seq', 1, false);


--
-- TOC entry 5445 (class 0 OID 0)
-- Dependencies: 318
-- Name: boleta_pago_id_boleta_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.boleta_pago_id_boleta_seq', 1, false);


--
-- TOC entry 5446 (class 0 OID 0)
-- Dependencies: 294
-- Name: buzon_digital_id_queja_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.buzon_digital_id_queja_seq', 7, true);


--
-- TOC entry 5447 (class 0 OID 0)
-- Dependencies: 228
-- Name: clasificacion_incidencia_id_clasificacion_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.clasificacion_incidencia_id_clasificacion_seq', 1, false);


--
-- TOC entry 5448 (class 0 OID 0)
-- Dependencies: 278
-- Name: comunicacion_anuncio_id_anuncio_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.comunicacion_anuncio_id_anuncio_seq', 1, true);


--
-- TOC entry 5449 (class 0 OID 0)
-- Dependencies: 284
-- Name: comunicacion_buzon_id_buzon_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.comunicacion_buzon_id_buzon_seq', 1, false);


--
-- TOC entry 5450 (class 0 OID 0)
-- Dependencies: 286
-- Name: comunicacion_chat_id_mensaje_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.comunicacion_chat_id_mensaje_seq', 1, true);


--
-- TOC entry 5451 (class 0 OID 0)
-- Dependencies: 280
-- Name: comunicacion_votacion_id_votacion_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.comunicacion_votacion_id_votacion_seq', 1, false);


--
-- TOC entry 5452 (class 0 OID 0)
-- Dependencies: 282
-- Name: comunicacion_voto_id_voto_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.comunicacion_voto_id_voto_seq', 1, false);


--
-- TOC entry 5453 (class 0 OID 0)
-- Dependencies: 296
-- Name: config_notificacion_id_config_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.config_notificacion_id_config_seq', 1, false);


--
-- TOC entry 5454 (class 0 OID 0)
-- Dependencies: 230
-- Name: configuracion_sistema_id_config_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.configuracion_sistema_id_config_seq', 1, false);


--
-- TOC entry 5455 (class 0 OID 0)
-- Dependencies: 232
-- Name: consumo_id_consumo_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.consumo_id_consumo_seq', 1, false);


--
-- TOC entry 5456 (class 0 OID 0)
-- Dependencies: 316
-- Name: consumos_generales_id_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.consumos_generales_id_seq', 1, false);


--
-- TOC entry 5457 (class 0 OID 0)
-- Dependencies: 234
-- Name: departamento_id_departamento_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.departamento_id_departamento_seq', 1, false);


--
-- TOC entry 5458 (class 0 OID 0)
-- Dependencies: 236
-- Name: factura_id_factura_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.factura_id_factura_seq', 1, false);


--
-- TOC entry 5459 (class 0 OID 0)
-- Dependencies: 238
-- Name: fecha_bloqueada_id_bloqueo_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.fecha_bloqueada_id_bloqueo_seq', 1, false);


--
-- TOC entry 5460 (class 0 OID 0)
-- Dependencies: 240
-- Name: incidencia_id_incidencia_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.incidencia_id_incidencia_seq', 1, false);


--
-- TOC entry 5461 (class 0 OID 0)
-- Dependencies: 308
-- Name: incidente_id_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.incidente_id_seq', 5, true);


--
-- TOC entry 5462 (class 0 OID 0)
-- Dependencies: 242
-- Name: log_actividad_id_log_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.log_actividad_id_log_seq', 30, true);


--
-- TOC entry 5463 (class 0 OID 0)
-- Dependencies: 300
-- Name: mensaje_archivo_id_archivo_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.mensaje_archivo_id_archivo_seq', 7, true);


--
-- TOC entry 5464 (class 0 OID 0)
-- Dependencies: 292
-- Name: mensaje_chat_id_mensaje_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.mensaje_chat_id_mensaje_seq', 66, true);


--
-- TOC entry 5465 (class 0 OID 0)
-- Dependencies: 244
-- Name: notificacion_id_notificacion_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.notificacion_id_notificacion_seq', 4, true);


--
-- TOC entry 5466 (class 0 OID 0)
-- Dependencies: 298
-- Name: notificacion_push_id_notificacion_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.notificacion_push_id_notificacion_seq', 1, false);


--
-- TOC entry 5467 (class 0 OID 0)
-- Dependencies: 304
-- Name: opcion_votacion_id_opcion_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.opcion_votacion_id_opcion_seq', 159, true);


--
-- TOC entry 5468 (class 0 OID 0)
-- Dependencies: 246
-- Name: pago_id_pago_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.pago_id_pago_seq', 1, false);


--
-- TOC entry 5469 (class 0 OID 0)
-- Dependencies: 314
-- Name: pagos_nomina_id_pago_nomina_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.pagos_nomina_id_pago_nomina_seq', 1, false);


--
-- TOC entry 5470 (class 0 OID 0)
-- Dependencies: 248
-- Name: personal_seguridad_id_personal_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.personal_seguridad_id_personal_seq', 1, false);


--
-- TOC entry 5471 (class 0 OID 0)
-- Dependencies: 250
-- Name: prediccion_morosidad_id_prediccion_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.prediccion_morosidad_id_prediccion_seq', 1, false);


--
-- TOC entry 5472 (class 0 OID 0)
-- Dependencies: 252
-- Name: registro_attempts_id_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.registro_attempts_id_seq', 2, true);


--
-- TOC entry 5473 (class 0 OID 0)
-- Dependencies: 254
-- Name: registro_camara_id_registro_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.registro_camara_id_registro_seq', 1, false);


--
-- TOC entry 5474 (class 0 OID 0)
-- Dependencies: 256
-- Name: reserva_id_reserva_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.reserva_id_reserva_seq', 1, false);


--
-- TOC entry 5475 (class 0 OID 0)
-- Dependencies: 258
-- Name: residente_id_residente_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.residente_id_residente_seq', 1, true);


--
-- TOC entry 5476 (class 0 OID 0)
-- Dependencies: 260
-- Name: rol_id_rol_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.rol_id_rol_seq', 1, false);


--
-- TOC entry 5477 (class 0 OID 0)
-- Dependencies: 262
-- Name: servicio_id_servicio_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.servicio_id_servicio_seq', 1, false);


--
-- TOC entry 5478 (class 0 OID 0)
-- Dependencies: 310
-- Name: tecnicos_id_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.tecnicos_id_seq', 5, true);


--
-- TOC entry 5479 (class 0 OID 0)
-- Dependencies: 264
-- Name: ticket_id_ticket_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.ticket_id_ticket_seq', 1, false);


--
-- TOC entry 5480 (class 0 OID 0)
-- Dependencies: 266
-- Name: tipo_incidencia_id_tipo_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.tipo_incidencia_id_tipo_seq', 1, false);


--
-- TOC entry 5481 (class 0 OID 0)
-- Dependencies: 268
-- Name: token_recuperacion_id_token_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.token_recuperacion_id_token_seq', 2, true);


--
-- TOC entry 5482 (class 0 OID 0)
-- Dependencies: 270
-- Name: usuario_id_usuario_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.usuario_id_usuario_seq', 2, true);


--
-- TOC entry 5483 (class 0 OID 0)
-- Dependencies: 272
-- Name: vehiculo_id_vehiculo_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.vehiculo_id_vehiculo_seq', 1, false);


--
-- TOC entry 5484 (class 0 OID 0)
-- Dependencies: 274
-- Name: visita_id_visita_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.visita_id_visita_seq', 1, false);


--
-- TOC entry 5485 (class 0 OID 0)
-- Dependencies: 276
-- Name: visitante_id_visitante_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.visitante_id_visitante_seq', 1, false);


--
-- TOC entry 5486 (class 0 OID 0)
-- Dependencies: 302
-- Name: votacion_id_votacion_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.votacion_id_votacion_seq', 110, true);


--
-- TOC entry 5487 (class 0 OID 0)
-- Dependencies: 306
-- Name: voto_id_voto_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.voto_id_voto_seq', 14, true);


--
-- TOC entry 5488 (class 0 OID 0)
-- Dependencies: 290
-- Name: voto_usuario_id_voto_seq; Type: SEQUENCE SET; Schema: bdnexus; Owner: postgres
--

SELECT pg_catalog.setval('bdnexus.voto_usuario_id_voto_seq', 1, false);


--
-- TOC entry 5016 (class 2606 OID 25610)
-- Name: acceso_vehicular acceso_vehicular_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.acceso_vehicular
    ADD CONSTRAINT acceso_vehicular_pkey PRIMARY KEY (id_acceso);


--
-- TOC entry 5018 (class 2606 OID 25620)
-- Name: alerta_seguridad alerta_seguridad_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.alerta_seguridad
    ADD CONSTRAINT alerta_seguridad_pkey PRIMARY KEY (id_alerta);


--
-- TOC entry 5086 (class 2606 OID 26275)
-- Name: anuncio anuncio_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.anuncio
    ADD CONSTRAINT anuncio_pkey PRIMARY KEY (id_anuncio);


--
-- TOC entry 5020 (class 2606 OID 25629)
-- Name: area area_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.area
    ADD CONSTRAINT area_pkey PRIMARY KEY (id_area);


--
-- TOC entry 5022 (class 2606 OID 25639)
-- Name: auditoria auditoria_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.auditoria
    ADD CONSTRAINT auditoria_pkey PRIMARY KEY (id_auditoria);


--
-- TOC entry 5119 (class 2606 OID 26525)
-- Name: avisos avisos_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.avisos
    ADD CONSTRAINT avisos_pkey PRIMARY KEY (id_aviso);


--
-- TOC entry 5024 (class 2606 OID 25649)
-- Name: bloqueo_area bloqueo_area_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.bloqueo_area
    ADD CONSTRAINT bloqueo_area_pkey PRIMARY KEY (id_bloqueo);


--
-- TOC entry 5096 (class 2606 OID 26363)
-- Name: buzon_digital buzon_digital_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.buzon_digital
    ADD CONSTRAINT buzon_digital_pkey PRIMARY KEY (id_queja);


--
-- TOC entry 5026 (class 2606 OID 25657)
-- Name: clasificacion_incidencia clasificacion_incidencia_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.clasificacion_incidencia
    ADD CONSTRAINT clasificacion_incidencia_pkey PRIMARY KEY (id_clasificacion);


--
-- TOC entry 5076 (class 2606 OID 26002)
-- Name: comunicacion_anuncio comunicacion_anuncio_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.comunicacion_anuncio
    ADD CONSTRAINT comunicacion_anuncio_pkey PRIMARY KEY (id_anuncio);


--
-- TOC entry 5082 (class 2606 OID 26032)
-- Name: comunicacion_buzon comunicacion_buzon_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.comunicacion_buzon
    ADD CONSTRAINT comunicacion_buzon_pkey PRIMARY KEY (id_buzon);


--
-- TOC entry 5084 (class 2606 OID 26042)
-- Name: comunicacion_chat comunicacion_chat_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.comunicacion_chat
    ADD CONSTRAINT comunicacion_chat_pkey PRIMARY KEY (id_mensaje);


--
-- TOC entry 5078 (class 2606 OID 26013)
-- Name: comunicacion_votacion comunicacion_votacion_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.comunicacion_votacion
    ADD CONSTRAINT comunicacion_votacion_pkey PRIMARY KEY (id_votacion);


--
-- TOC entry 5080 (class 2606 OID 26021)
-- Name: comunicacion_voto comunicacion_voto_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.comunicacion_voto
    ADD CONSTRAINT comunicacion_voto_pkey PRIMARY KEY (id_voto);


--
-- TOC entry 5098 (class 2606 OID 26390)
-- Name: config_notificacion config_notificacion_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.config_notificacion
    ADD CONSTRAINT config_notificacion_pkey PRIMARY KEY (id_config);


--
-- TOC entry 5028 (class 2606 OID 25666)
-- Name: configuracion_sistema configuracion_sistema_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.configuracion_sistema
    ADD CONSTRAINT configuracion_sistema_pkey PRIMARY KEY (id_config);


--
-- TOC entry 5030 (class 2606 OID 25680)
-- Name: consumo consumo_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.consumo
    ADD CONSTRAINT consumo_pkey PRIMARY KEY (id_consumo);


--
-- TOC entry 5123 (class 2606 OID 33833)
-- Name: consumos_generales consumos_generales_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.consumos_generales
    ADD CONSTRAINT consumos_generales_pkey PRIMARY KEY (id);


--
-- TOC entry 5032 (class 2606 OID 25691)
-- Name: departamento departamento_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.departamento
    ADD CONSTRAINT departamento_pkey PRIMARY KEY (id_departamento);


--
-- TOC entry 5034 (class 2606 OID 25701)
-- Name: factura factura_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.factura
    ADD CONSTRAINT factura_pkey PRIMARY KEY (id_factura);


--
-- TOC entry 5036 (class 2606 OID 25711)
-- Name: fecha_bloqueada fecha_bloqueada_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.fecha_bloqueada
    ADD CONSTRAINT fecha_bloqueada_pkey PRIMARY KEY (id_bloqueo);


--
-- TOC entry 5038 (class 2606 OID 25722)
-- Name: incidencia incidencia_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.incidencia
    ADD CONSTRAINT incidencia_pkey PRIMARY KEY (id_incidencia);


--
-- TOC entry 5113 (class 2606 OID 26501)
-- Name: incidente incidente_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.incidente
    ADD CONSTRAINT incidente_pkey PRIMARY KEY (id);


--
-- TOC entry 5040 (class 2606 OID 25732)
-- Name: log_actividad log_actividad_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.log_actividad
    ADD CONSTRAINT log_actividad_pkey PRIMARY KEY (id_log);


--
-- TOC entry 5102 (class 2606 OID 26427)
-- Name: mensaje_archivo mensaje_archivo_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.mensaje_archivo
    ADD CONSTRAINT mensaje_archivo_pkey PRIMARY KEY (id_archivo);


--
-- TOC entry 5094 (class 2606 OID 26347)
-- Name: mensaje_chat mensaje_chat_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.mensaje_chat
    ADD CONSTRAINT mensaje_chat_pkey PRIMARY KEY (id_mensaje);


--
-- TOC entry 5042 (class 2606 OID 25744)
-- Name: notificacion notificacion_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.notificacion
    ADD CONSTRAINT notificacion_pkey PRIMARY KEY (id_notificacion);


--
-- TOC entry 5100 (class 2606 OID 26407)
-- Name: notificacion_push notificacion_push_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.notificacion_push
    ADD CONSTRAINT notificacion_push_pkey PRIMARY KEY (id_notificacion);


--
-- TOC entry 5107 (class 2606 OID 26456)
-- Name: opcion_votacion opcion_votacion_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.opcion_votacion
    ADD CONSTRAINT opcion_votacion_pkey PRIMARY KEY (id_opcion);


--
-- TOC entry 5044 (class 2606 OID 25757)
-- Name: pago pago_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.pago
    ADD CONSTRAINT pago_pkey PRIMARY KEY (id_pago);


--
-- TOC entry 5121 (class 2606 OID 33815)
-- Name: pagos_nomina pagos_nomina_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.pagos_nomina
    ADD CONSTRAINT pagos_nomina_pkey PRIMARY KEY (id_pago_nomina);


--
-- TOC entry 5046 (class 2606 OID 25764)
-- Name: personal_seguridad personal_seguridad_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.personal_seguridad
    ADD CONSTRAINT personal_seguridad_pkey PRIMARY KEY (id_personal);


--
-- TOC entry 5048 (class 2606 OID 25774)
-- Name: prediccion_morosidad prediccion_morosidad_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.prediccion_morosidad
    ADD CONSTRAINT prediccion_morosidad_pkey PRIMARY KEY (id_prediccion);


--
-- TOC entry 5050 (class 2606 OID 25783)
-- Name: registro_attempts registro_attempts_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.registro_attempts
    ADD CONSTRAINT registro_attempts_pkey PRIMARY KEY (id);


--
-- TOC entry 5052 (class 2606 OID 25791)
-- Name: registro_camara registro_camara_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.registro_camara
    ADD CONSTRAINT registro_camara_pkey PRIMARY KEY (id_registro);


--
-- TOC entry 5054 (class 2606 OID 25801)
-- Name: reserva reserva_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.reserva
    ADD CONSTRAINT reserva_pkey PRIMARY KEY (id_reserva);


--
-- TOC entry 5056 (class 2606 OID 25812)
-- Name: residente residente_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.residente
    ADD CONSTRAINT residente_pkey PRIMARY KEY (id_residente);


--
-- TOC entry 5058 (class 2606 OID 25821)
-- Name: rol rol_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.rol
    ADD CONSTRAINT rol_pkey PRIMARY KEY (id_rol);


--
-- TOC entry 5060 (class 2606 OID 25830)
-- Name: servicio servicio_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.servicio
    ADD CONSTRAINT servicio_pkey PRIMARY KEY (id_servicio);


--
-- TOC entry 5115 (class 2606 OID 26513)
-- Name: tecnicos tecnicos_nombre_key; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.tecnicos
    ADD CONSTRAINT tecnicos_nombre_key UNIQUE (nombre);


--
-- TOC entry 5117 (class 2606 OID 26511)
-- Name: tecnicos tecnicos_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.tecnicos
    ADD CONSTRAINT tecnicos_pkey PRIMARY KEY (id);


--
-- TOC entry 5062 (class 2606 OID 25841)
-- Name: ticket ticket_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.ticket
    ADD CONSTRAINT ticket_pkey PRIMARY KEY (id_ticket);


--
-- TOC entry 5064 (class 2606 OID 25850)
-- Name: tipo_incidencia tipo_incidencia_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.tipo_incidencia
    ADD CONSTRAINT tipo_incidencia_pkey PRIMARY KEY (id_tipo);


--
-- TOC entry 5066 (class 2606 OID 25859)
-- Name: token_recuperacion token_recuperacion_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.token_recuperacion
    ADD CONSTRAINT token_recuperacion_pkey PRIMARY KEY (id_token);


--
-- TOC entry 5068 (class 2606 OID 25869)
-- Name: usuario usuario_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.usuario
    ADD CONSTRAINT usuario_pkey PRIMARY KEY (id_usuario);


--
-- TOC entry 5070 (class 2606 OID 25876)
-- Name: vehiculo vehiculo_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.vehiculo
    ADD CONSTRAINT vehiculo_pkey PRIMARY KEY (id_vehiculo);


--
-- TOC entry 5072 (class 2606 OID 25885)
-- Name: visita visita_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.visita
    ADD CONSTRAINT visita_pkey PRIMARY KEY (id_visita);


--
-- TOC entry 5074 (class 2606 OID 25894)
-- Name: visitante visitante_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.visitante
    ADD CONSTRAINT visitante_pkey PRIMARY KEY (id_visitante);


--
-- TOC entry 5104 (class 2606 OID 26444)
-- Name: votacion votacion_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.votacion
    ADD CONSTRAINT votacion_pkey PRIMARY KEY (id_votacion);


--
-- TOC entry 5109 (class 2606 OID 26469)
-- Name: voto voto_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.voto
    ADD CONSTRAINT voto_pkey PRIMARY KEY (id_voto);


--
-- TOC entry 5090 (class 2606 OID 26318)
-- Name: voto_usuario voto_usuario_pkey; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.voto_usuario
    ADD CONSTRAINT voto_usuario_pkey PRIMARY KEY (id_voto);


--
-- TOC entry 5092 (class 2606 OID 26320)
-- Name: voto_usuario voto_usuario_votacion_id_usuario_id_key; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.voto_usuario
    ADD CONSTRAINT voto_usuario_votacion_id_usuario_id_key UNIQUE (votacion_id, usuario_id);


--
-- TOC entry 5111 (class 2606 OID 26471)
-- Name: voto voto_votacion_id_usuario_id_key; Type: CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.voto
    ADD CONSTRAINT voto_votacion_id_usuario_id_key UNIQUE (votacion_id, usuario_id);


--
-- TOC entry 5105 (class 1259 OID 26489)
-- Name: idx_opcion_votacion_votacion; Type: INDEX; Schema: bdnexus; Owner: postgres
--

CREATE INDEX idx_opcion_votacion_votacion ON bdnexus.opcion_votacion USING btree (votacion_id);


--
-- TOC entry 5087 (class 1259 OID 26488)
-- Name: idx_voto_usuario_usuario; Type: INDEX; Schema: bdnexus; Owner: postgres
--

CREATE INDEX idx_voto_usuario_usuario ON bdnexus.voto_usuario USING btree (usuario_id);


--
-- TOC entry 5088 (class 1259 OID 26487)
-- Name: idx_voto_usuario_votacion; Type: INDEX; Schema: bdnexus; Owner: postgres
--

CREATE INDEX idx_voto_usuario_votacion ON bdnexus.voto_usuario USING btree (votacion_id);


--
-- TOC entry 5124 (class 2606 OID 26276)
-- Name: anuncio anuncio_usuario_id_fkey; Type: FK CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.anuncio
    ADD CONSTRAINT anuncio_usuario_id_fkey FOREIGN KEY (usuario_id) REFERENCES bdnexus.usuario(id_usuario);


--
-- TOC entry 5138 (class 2606 OID 26526)
-- Name: avisos avisos_id_incidente_fkey; Type: FK CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.avisos
    ADD CONSTRAINT avisos_id_incidente_fkey FOREIGN KEY (id_incidente) REFERENCES bdnexus.incidente(id) ON DELETE CASCADE;


--
-- TOC entry 5127 (class 2606 OID 26374)
-- Name: buzon_digital buzon_digital_admin_id_fkey; Type: FK CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.buzon_digital
    ADD CONSTRAINT buzon_digital_admin_id_fkey FOREIGN KEY (admin_id) REFERENCES bdnexus.usuario(id_usuario);


--
-- TOC entry 5128 (class 2606 OID 26369)
-- Name: buzon_digital buzon_digital_residente_id_fkey; Type: FK CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.buzon_digital
    ADD CONSTRAINT buzon_digital_residente_id_fkey FOREIGN KEY (residente_id) REFERENCES bdnexus.residente(id_residente);


--
-- TOC entry 5129 (class 2606 OID 26364)
-- Name: buzon_digital buzon_digital_usuario_id_fkey; Type: FK CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.buzon_digital
    ADD CONSTRAINT buzon_digital_usuario_id_fkey FOREIGN KEY (usuario_id) REFERENCES bdnexus.usuario(id_usuario);


--
-- TOC entry 5130 (class 2606 OID 26391)
-- Name: config_notificacion config_notificacion_usuario_creador_fkey; Type: FK CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.config_notificacion
    ADD CONSTRAINT config_notificacion_usuario_creador_fkey FOREIGN KEY (usuario_creador) REFERENCES bdnexus.usuario(id_usuario);


--
-- TOC entry 5132 (class 2606 OID 26428)
-- Name: mensaje_archivo mensaje_archivo_mensaje_id_fkey; Type: FK CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.mensaje_archivo
    ADD CONSTRAINT mensaje_archivo_mensaje_id_fkey FOREIGN KEY (mensaje_id) REFERENCES bdnexus.mensaje_chat(id_mensaje) ON DELETE CASCADE;


--
-- TOC entry 5126 (class 2606 OID 26348)
-- Name: mensaje_chat mensaje_chat_usuario_id_fkey; Type: FK CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.mensaje_chat
    ADD CONSTRAINT mensaje_chat_usuario_id_fkey FOREIGN KEY (usuario_id) REFERENCES bdnexus.usuario(id_usuario);


--
-- TOC entry 5131 (class 2606 OID 26408)
-- Name: notificacion_push notificacion_push_usuario_id_fkey; Type: FK CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.notificacion_push
    ADD CONSTRAINT notificacion_push_usuario_id_fkey FOREIGN KEY (usuario_id) REFERENCES bdnexus.usuario(id_usuario);


--
-- TOC entry 5134 (class 2606 OID 26457)
-- Name: opcion_votacion opcion_votacion_votacion_id_fkey; Type: FK CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.opcion_votacion
    ADD CONSTRAINT opcion_votacion_votacion_id_fkey FOREIGN KEY (votacion_id) REFERENCES bdnexus.votacion(id_votacion) ON DELETE CASCADE;


--
-- TOC entry 5133 (class 2606 OID 26445)
-- Name: votacion votacion_usuario_id_fkey; Type: FK CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.votacion
    ADD CONSTRAINT votacion_usuario_id_fkey FOREIGN KEY (usuario_id) REFERENCES bdnexus.usuario(id_usuario);


--
-- TOC entry 5135 (class 2606 OID 26477)
-- Name: voto voto_opcion_id_fkey; Type: FK CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.voto
    ADD CONSTRAINT voto_opcion_id_fkey FOREIGN KEY (opcion_id) REFERENCES bdnexus.opcion_votacion(id_opcion) ON DELETE CASCADE;


--
-- TOC entry 5136 (class 2606 OID 26482)
-- Name: voto voto_usuario_id_fkey; Type: FK CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.voto
    ADD CONSTRAINT voto_usuario_id_fkey FOREIGN KEY (usuario_id) REFERENCES bdnexus.usuario(id_usuario);


--
-- TOC entry 5125 (class 2606 OID 26326)
-- Name: voto_usuario voto_usuario_usuario_id_fkey; Type: FK CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.voto_usuario
    ADD CONSTRAINT voto_usuario_usuario_id_fkey FOREIGN KEY (usuario_id) REFERENCES bdnexus.usuario(id_usuario);


--
-- TOC entry 5137 (class 2606 OID 26472)
-- Name: voto voto_votacion_id_fkey; Type: FK CONSTRAINT; Schema: bdnexus; Owner: postgres
--

ALTER TABLE ONLY bdnexus.voto
    ADD CONSTRAINT voto_votacion_id_fkey FOREIGN KEY (votacion_id) REFERENCES bdnexus.votacion(id_votacion) ON DELETE CASCADE;


-- Completed on 2025-10-29 23:42:25

--
-- PostgreSQL database dump complete
--

\unrestrict nPv28ML7o3O7HO5yL60d8VxBPqPryy7AgPpFEKhowmpM3c2wASmsEYhqQzWnWRF

