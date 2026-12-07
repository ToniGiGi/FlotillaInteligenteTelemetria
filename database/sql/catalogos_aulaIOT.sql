--
-- PostgreSQL database dump
--

\restrict dD6XMw4wDvjIcon4EJ5aQD8XgB7bNtUqMAlN4nemclL95GYtL62Q8I7IpjFVFWy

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
-- Data for Name: estatus; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.estatus VALUES (1, 'Activo');
INSERT INTO public.estatus VALUES (2, 'Inactivo');
INSERT INTO public.estatus VALUES (3, 'Pendiente');
INSERT INTO public.estatus VALUES (4, 'Normal');
INSERT INTO public.estatus VALUES (5, 'Alerta');


--
-- Data for Name: ubicaciones; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.ubicaciones VALUES (1, 'Laboratorio de IoT');
INSERT INTO public.ubicaciones VALUES (2, 'Laboratorio Computo A2');
INSERT INTO public.ubicaciones VALUES (3, 'Laboratorio Computo A1');


--
-- Data for Name: dispositivos; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.dispositivos VALUES (1, 'ESP32-Aula-01', 1, 1);
INSERT INTO public.dispositivos VALUES (2, 'ESP32-Aula-02', 2, 1);
INSERT INTO public.dispositivos VALUES (3, 'ESP32-Aula-03', 3, 2);


--
-- Data for Name: severidades; Type: TABLE DATA; Schema: public; Owner: -
--

INSERT INTO public.severidades VALUES (1, 'Baja');
INSERT INTO public.severidades VALUES (2, 'Media');
INSERT INTO public.severidades VALUES (3, 'Alta');


--
-- Name: dispositivos_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.dispositivos_id_seq', 3, true);


--
-- Name: estatus_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.estatus_id_seq', 5, true);


--
-- Name: severidades_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.severidades_id_seq', 3, true);


--
-- Name: ubicaciones_id_seq; Type: SEQUENCE SET; Schema: public; Owner: -
--

SELECT pg_catalog.setval('public.ubicaciones_id_seq', 3, true);


--
-- PostgreSQL database dump complete
--

\unrestrict dD6XMw4wDvjIcon4EJ5aQD8XgB7bNtUqMAlN4nemclL95GYtL62Q8I7IpjFVFWy

