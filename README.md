# Flotilla Inteligente — Telemetría IoT

Sistema IoT que monitorea las condiciones de operación de los vehículos de una flotilla. Un ESP32 con sensores actúa como rastreador de la unidad ECO-101 y envía cada lectura a una API en Laravel. La API la guarda en PostgreSQL como documento JSONB, y un trigger la evalúa y genera alertas automáticas. Un dashboard web muestra la telemetría en vivo.

```
Sensores → ESP32 → WiFi → API Laravel → PostgreSQL → Dashboard
```

## Tecnologías

- ESP32 con DHT11, HC-SR04, sensor de gas MQ, PIR, LEDs y buzzer
- Laravel 13 (PHP 8.4)
- PostgreSQL 18, con JSONB, procedimiento almacenado, función y trigger
- Simulación en Wokwi

## Estructura

| Carpeta | Contenido |
|---|---|
| `app/Http/Controllers` | API de lecturas, dashboard de flotilla y catálogos |
| `app/Services/FlotaTelemetria.php` | Traduce la lectura cruda del sensor a datos del vehículo |
| `resources/views` | Dashboard, vehículos, empleados y tablero del aula (`/aula`) |
| `database/sql` | Esquema de la base, catálogos, tablas de flotilla y trigger |
| `firmware/aula_iot_esp32` | Sketch del prototipo físico |
| `firmware/flotilla_wokwi` | Sketch de la simulación en Wokwi |

## Instalación

1. Instala las dependencias:
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```
2. Crea la base `aulaIOT` en PostgreSQL y configura en `.env` `DB_CONNECTION=pgsql`, `DB_DATABASE=aulaIOT`, `DB_USERNAME` y `DB_PASSWORD`.
3. Carga la estructura y los catálogos:
   ```bash
   psql -U postgres -d aulaIOT -f database/sql/esquema_aulaIOT.sql
   psql -U postgres -d aulaIOT -f database/sql/catalogos_aulaIOT.sql
   ```
4. Levanta el servidor, accesible desde la red local para el ESP32:
   ```bash
   php artisan serve --host=0.0.0.0 --port=8000
   ```
5. En `firmware/aula_iot_esp32/aula_iot_esp32.ino` pon tu red WiFi, su contraseña y la IP de tu computadora. Después sube el sketch desde Arduino IDE.

## Rutas principales

| Ruta | Descripción |
|---|---|
| `/dashboard` | Dashboard de la flotilla, con KPIs, gráficas y alertas |
| `/vehiculos`, `/empleados` | Catálogos con altas, cambios y bajas |
| `/aula` | Tablero del aula con Google Charts |
| `POST /api/lecturas` | Recibe las lecturas del ESP32 |
| `GET /api/flota` | Datos que consume el dashboard cada 3 s |

## Automatización en la base

Al insertar una lectura, el trigger `trg_evaluar_lectura` llama a la función `fn_procesar_lectura()`. Esa función ejecuta el procedimiento `sp_evaluar_lectura`, que compara cada valor del JSONB con su límite, crea las alertas con su severidad y marca la lectura como Normal o Alerta.
