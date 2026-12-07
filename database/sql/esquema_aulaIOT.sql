--
-- PostgreSQL database dump
--

\restrict 4f3hDnLOgW1EswdEid55UDd6EmV94EM3Ifbyw4s7pNCsvYTx6EbFV3GzJeZuvE1

-- Dumped from database version 18.6
-- Dumped by pg_dump version 18.6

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
-- Name: fn_procesar_lectura(); Type: FUNCTION; Schema: public; Owner: -
--

CREATE FUNCTION public.fn_procesar_lectura() RETURNS trigger
    LANGUAGE plpgsql
    AS $$
BEGIN
    -- Solo las lecturas que aun no se han evaluado
    IF NOT NEW.procesado THEN
        CALL sp_evaluar_lectura(NEW.id);
    END IF;

    RETURN NULL;   -- AFTER trigger: el valor de retorno se ignora
END;
$$;


--
-- Name: sp_evaluar_lectura(integer); Type: PROCEDURE; Schema: public; Owner: -
--

CREATE PROCEDURE public.sp_evaluar_lectura(IN p_id_lectura integer)
    LANGUAGE plpgsql
    AS $$
DECLARE
    
    c_temp_max  CONSTANT NUMERIC := 28;
    c_hum_max   CONSTANT NUMERIC := 70;
    c_dist_min  CONSTANT NUMERIC := 20;
    c_gas_max   CONSTANT INT     := 2755;

    v_datos       JSONB;
    v_temperatura NUMERIC;
    v_humedad     NUMERIC;
    v_distancia   NUMERIC;
    v_gas         INT;
    v_hay_alerta  BOOLEAN := FALSE;
    v_mensaje     TEXT;
BEGIN
    SELECT datos INTO v_datos
    FROM lecturas
    WHERE id = p_id_lectura;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'La lectura % no existe', p_id_lectura;
    END IF;

    v_temperatura := (v_datos->>'temperatura_c')::NUMERIC;
    v_humedad     := (v_datos->>'humedad_pct')::NUMERIC;
    v_distancia   := (v_datos->>'distancia_cm')::NUMERIC;
    v_gas         := (v_datos->>'gas_adc')::INT;

    RAISE NOTICE '----- Lectura % -----', p_id_lectura;
    RAISE NOTICE 'Temp: % °C | Humedad: % %% | Distancia: % cm | Gas: % ADC',
                 v_temperatura, v_humedad, v_distancia, v_gas;

    IF v_temperatura > c_temp_max THEN
        v_hay_alerta := TRUE;
        v_mensaje := 'ALERTA: Temperatura alta (' || v_temperatura || ' °C)';
        RAISE NOTICE '%', v_mensaje;
        INSERT INTO alertas (id_lectura, id_severidad, descripcion)
        VALUES (p_id_lectura, 2, v_mensaje);               
    END IF;

    IF v_humedad > c_hum_max THEN
        v_hay_alerta := TRUE;
        v_mensaje := 'ALERTA: Humedad alta (' || v_humedad || ' %)';
        RAISE NOTICE '%', v_mensaje;
        INSERT INTO alertas (id_lectura, id_severidad, descripcion)
        VALUES (p_id_lectura, 1, v_mensaje);               
    END IF;

    IF v_distancia < c_dist_min THEN
        v_hay_alerta := TRUE;
        v_mensaje := 'ALERTA: Objeto o persona muy cerca (' || v_distancia || ' cm)';
        RAISE NOTICE '%', v_mensaje;
        INSERT INTO alertas (id_lectura, id_severidad, descripcion)
        VALUES (p_id_lectura, 2, v_mensaje);               
    END IF;

    IF v_gas >= c_gas_max THEN
        v_hay_alerta := TRUE;
        v_mensaje := 'ALERTA: Nivel de gas peligroso (' || v_gas || ' ADC)';
        RAISE NOTICE '%', v_mensaje;
        INSERT INTO alertas (id_lectura, id_severidad, descripcion)
        VALUES (p_id_lectura, 3, v_mensaje);              
    END IF;

    UPDATE lecturas
    SET id_estatus = CASE WHEN v_hay_alerta THEN 5 ELSE 4 END,
        procesado  = TRUE
    WHERE id = p_id_lectura;

    IF NOT v_hay_alerta THEN
        RAISE NOTICE 'Condiciones normales';
    END IF;
END;
$$;


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: alertas; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.alertas (
    id integer NOT NULL,
    id_lectura integer NOT NULL,
    fecha timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    id_severidad integer NOT NULL,
    descripcion character varying(200) NOT NULL,
    atendida boolean DEFAULT false NOT NULL
);


--
-- Name: alertas_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.alertas_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: alertas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.alertas_id_seq OWNED BY public.alertas.id;


--
-- Name: dispositivos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.dispositivos (
    id integer NOT NULL,
    codigo character varying(30) NOT NULL,
    id_ubicacion integer NOT NULL,
    id_estatus integer NOT NULL
);


--
-- Name: dispositivos_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.dispositivos_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: dispositivos_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.dispositivos_id_seq OWNED BY public.dispositivos.id;


--
-- Name: empleados; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.empleados (
    id integer NOT NULL,
    nombre character varying(60) NOT NULL,
    apellidos character varying(80) NOT NULL,
    puesto character varying(40) NOT NULL,
    telefono character varying(15),
    correo character varying(100),
    licencia character varying(2),
    licencia_vence date,
    fecha_ingreso date DEFAULT CURRENT_DATE NOT NULL,
    estatus character varying(20) DEFAULT 'Activo'::character varying NOT NULL,
    CONSTRAINT empleados_estatus_check CHECK (((estatus)::text = ANY ((ARRAY['Activo'::character varying, 'Vacaciones'::character varying, 'Incapacidad'::character varying, 'Baja'::character varying])::text[])))
);


--
-- Name: empleados_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.empleados_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: empleados_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.empleados_id_seq OWNED BY public.empleados.id;


--
-- Name: estatus; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.estatus (
    id integer NOT NULL,
    nombre character varying(30) NOT NULL
);


--
-- Name: estatus_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.estatus_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: estatus_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.estatus_id_seq OWNED BY public.estatus.id;


--
-- Name: lecturas; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.lecturas (
    id integer NOT NULL,
    id_dispositivo integer NOT NULL,
    fecha timestamp without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    datos jsonb NOT NULL,
    procesado boolean DEFAULT false NOT NULL,
    id_estatus integer DEFAULT 3 NOT NULL
);


--
-- Name: lecturas_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.lecturas_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: lecturas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.lecturas_id_seq OWNED BY public.lecturas.id;


--
-- Name: severidades; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.severidades (
    id integer NOT NULL,
    nombre character varying(30) NOT NULL
);


--
-- Name: severidades_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.severidades_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: severidades_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.severidades_id_seq OWNED BY public.severidades.id;


--
-- Name: ubicaciones; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.ubicaciones (
    id integer NOT NULL,
    nombre character varying(80) NOT NULL
);


--
-- Name: ubicaciones_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.ubicaciones_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: ubicaciones_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.ubicaciones_id_seq OWNED BY public.ubicaciones.id;


--
-- Name: vehiculos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.vehiculos (
    id integer NOT NULL,
    numero_economico character varying(20) NOT NULL,
    placas character varying(15) NOT NULL,
    marca character varying(40) NOT NULL,
    modelo character varying(40) NOT NULL,
    anio integer NOT NULL,
    tipo character varying(30) NOT NULL,
    color character varying(30),
    capacidad_tanque_l numeric(6,1) DEFAULT 60 NOT NULL,
    kilometraje integer DEFAULT 0 NOT NULL,
    estatus character varying(20) DEFAULT 'Disponible'::character varying NOT NULL,
    ruta character varying(120),
    id_empleado integer,
    id_dispositivo integer,
    fecha_alta date DEFAULT CURRENT_DATE NOT NULL,
    CONSTRAINT vehiculos_anio_check CHECK (((anio >= 1990) AND (anio <= 2100))),
    CONSTRAINT vehiculos_estatus_check CHECK (((estatus)::text = ANY ((ARRAY['En ruta'::character varying, 'Disponible'::character varying, 'Mantenimiento'::character varying, 'Fuera de servicio'::character varying])::text[]))),
    CONSTRAINT vehiculos_kilometraje_check CHECK ((kilometraje >= 0))
);


--
-- Name: vehiculos_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.vehiculos_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: vehiculos_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.vehiculos_id_seq OWNED BY public.vehiculos.id;


--
-- Name: alertas id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alertas ALTER COLUMN id SET DEFAULT nextval('public.alertas_id_seq'::regclass);


--
-- Name: dispositivos id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispositivos ALTER COLUMN id SET DEFAULT nextval('public.dispositivos_id_seq'::regclass);


--
-- Name: empleados id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.empleados ALTER COLUMN id SET DEFAULT nextval('public.empleados_id_seq'::regclass);


--
-- Name: estatus id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.estatus ALTER COLUMN id SET DEFAULT nextval('public.estatus_id_seq'::regclass);


--
-- Name: lecturas id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lecturas ALTER COLUMN id SET DEFAULT nextval('public.lecturas_id_seq'::regclass);


--
-- Name: severidades id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.severidades ALTER COLUMN id SET DEFAULT nextval('public.severidades_id_seq'::regclass);


--
-- Name: ubicaciones id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ubicaciones ALTER COLUMN id SET DEFAULT nextval('public.ubicaciones_id_seq'::regclass);


--
-- Name: vehiculos id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehiculos ALTER COLUMN id SET DEFAULT nextval('public.vehiculos_id_seq'::regclass);


--
-- Name: alertas alertas_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alertas
    ADD CONSTRAINT alertas_pkey PRIMARY KEY (id);


--
-- Name: dispositivos dispositivos_codigo_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispositivos
    ADD CONSTRAINT dispositivos_codigo_key UNIQUE (codigo);


--
-- Name: dispositivos dispositivos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispositivos
    ADD CONSTRAINT dispositivos_pkey PRIMARY KEY (id);


--
-- Name: empleados empleados_correo_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.empleados
    ADD CONSTRAINT empleados_correo_key UNIQUE (correo);


--
-- Name: empleados empleados_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.empleados
    ADD CONSTRAINT empleados_pkey PRIMARY KEY (id);


--
-- Name: estatus estatus_nombre_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.estatus
    ADD CONSTRAINT estatus_nombre_key UNIQUE (nombre);


--
-- Name: estatus estatus_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.estatus
    ADD CONSTRAINT estatus_pkey PRIMARY KEY (id);


--
-- Name: lecturas lecturas_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lecturas
    ADD CONSTRAINT lecturas_pkey PRIMARY KEY (id);


--
-- Name: severidades severidades_nombre_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.severidades
    ADD CONSTRAINT severidades_nombre_key UNIQUE (nombre);


--
-- Name: severidades severidades_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.severidades
    ADD CONSTRAINT severidades_pkey PRIMARY KEY (id);


--
-- Name: ubicaciones ubicaciones_nombre_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ubicaciones
    ADD CONSTRAINT ubicaciones_nombre_key UNIQUE (nombre);


--
-- Name: ubicaciones ubicaciones_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ubicaciones
    ADD CONSTRAINT ubicaciones_pkey PRIMARY KEY (id);


--
-- Name: vehiculos vehiculos_id_dispositivo_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehiculos
    ADD CONSTRAINT vehiculos_id_dispositivo_key UNIQUE (id_dispositivo);


--
-- Name: vehiculos vehiculos_id_empleado_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehiculos
    ADD CONSTRAINT vehiculos_id_empleado_key UNIQUE (id_empleado);


--
-- Name: vehiculos vehiculos_numero_economico_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehiculos
    ADD CONSTRAINT vehiculos_numero_economico_key UNIQUE (numero_economico);


--
-- Name: vehiculos vehiculos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehiculos
    ADD CONSTRAINT vehiculos_pkey PRIMARY KEY (id);


--
-- Name: vehiculos vehiculos_placas_key; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehiculos
    ADD CONSTRAINT vehiculos_placas_key UNIQUE (placas);


--
-- Name: lecturas trg_evaluar_lectura; Type: TRIGGER; Schema: public; Owner: -
--

CREATE TRIGGER trg_evaluar_lectura AFTER INSERT ON public.lecturas FOR EACH ROW EXECUTE FUNCTION public.fn_procesar_lectura();


--
-- Name: alertas alertas_id_lectura_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alertas
    ADD CONSTRAINT alertas_id_lectura_fkey FOREIGN KEY (id_lectura) REFERENCES public.lecturas(id);


--
-- Name: alertas alertas_id_severidad_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.alertas
    ADD CONSTRAINT alertas_id_severidad_fkey FOREIGN KEY (id_severidad) REFERENCES public.severidades(id);


--
-- Name: dispositivos dispositivos_id_estatus_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispositivos
    ADD CONSTRAINT dispositivos_id_estatus_fkey FOREIGN KEY (id_estatus) REFERENCES public.estatus(id);


--
-- Name: dispositivos dispositivos_id_ubicacion_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.dispositivos
    ADD CONSTRAINT dispositivos_id_ubicacion_fkey FOREIGN KEY (id_ubicacion) REFERENCES public.ubicaciones(id);


--
-- Name: lecturas lecturas_id_dispositivo_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lecturas
    ADD CONSTRAINT lecturas_id_dispositivo_fkey FOREIGN KEY (id_dispositivo) REFERENCES public.dispositivos(id);


--
-- Name: lecturas lecturas_id_estatus_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lecturas
    ADD CONSTRAINT lecturas_id_estatus_fkey FOREIGN KEY (id_estatus) REFERENCES public.estatus(id);


--
-- Name: vehiculos vehiculos_id_dispositivo_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehiculos
    ADD CONSTRAINT vehiculos_id_dispositivo_fkey FOREIGN KEY (id_dispositivo) REFERENCES public.dispositivos(id) ON DELETE SET NULL;


--
-- Name: vehiculos vehiculos_id_empleado_fkey; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.vehiculos
    ADD CONSTRAINT vehiculos_id_empleado_fkey FOREIGN KEY (id_empleado) REFERENCES public.empleados(id) ON DELETE SET NULL;


--
-- PostgreSQL database dump complete
--

\unrestrict 4f3hDnLOgW1EswdEid55UDd6EmV94EM3Ifbyw4s7pNCsvYTx6EbFV3GzJeZuvE1

