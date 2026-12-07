#include <DHT.h>
#include <math.h>

// =====================================================
// FLOTILLA INTELIGENTE - RASTREADOR IoT DE LA UNIDAD ECO-101
// Los sensores del aula se interpretan como sensores de
// un vehiculo. Mismas formulas y limites que el dashboard
// de Laravel (app/Services/FlotaTelemetria.php).
//
//   DHT temperatura -> temperatura de motor  (30 + 2.5 x °C)
//   DHT humedad     -> humedad en cabina     (igual)
//   HC-SR04         -> distancia frontal     (cm / 10 = metros)
//   MQ gas          -> gases en cabina       (ADC x 0.25 = ppm)
//   PIR             -> conductor en cabina
//   Velocidad, combustible, bateria y GPS se simulan.
// =====================================================

// ------ PINES (iguales al diagrama) ------
#define DHT_PIN   5
#define DHT_TYPE  DHT22     // Wokwi usa DHT22. En el circuito fisico es DHT11
#define GAS_PIN   34
#define TRIG_PIN  26
#define ECHO_PIN  25
#define PIR_PIN   35
#define LED_VERDE 4
#define LED_ROJO  18
#define BUZZER    13

const unsigned long INTERVALO_MS = 2500;

// Acelera solo lo simulado (combustible, GPS, bateria).
// 1 = tiempo real. Pon 60 para ver bajar el combustible rapido.
const float FACTOR_TIEMPO = 1.0;

// ------ DATOS DE LA UNIDAD ------
const char* UNIDAD      = "ECO-101";
const char* VEHICULO    = "Nissan NP300 2022";
const char* DISPOSITIVO = "ESP32-Aula-01";
const char* RUTA        = "Querétaro → San Juan del Río";
const int   ID_VEHICULO = 1;

// Coordenadas de la ruta (simulada)
const float LAT_A = 20.5888, LON_A = -100.3899;   // Querétaro
const float LAT_B = 20.3880, LON_B =  -99.9960;   // San Juan del Río

// ------ LIMITES (iguales a Laravel) ------
const float VEL_MAX     = 110;   // km/h
const float MOTOR_MAX   = 100;   // °C   (= 28 °C del sensor)
const float COMB_MIN    = 15;    // %
const float BAT_MIN     = 12;    // V
const float DIST_MIN_M  = 2;     // m    (= 20 cm del sensor)
const float GASES_MAX   = 688;   // ppm  (= 2755 ADC del sensor)
const float HUM_MAX     = 70;    // %

DHT dht(DHT_PIN, DHT_TYPE);

struct Telemetria {
  // Lectura cruda de los sensores
  float tempC, humPct, distCm;
  int   gasAdc;
  bool  pir;
  // Datos del vehiculo
  float motorC, humCabina, distM, gasesPpm;
  float velocidad, combustible, bateria;
  float lat, lon;
  int   progreso;
  bool  regreso;
};

struct Alerta {
  const char* nombre;
  int   severidad;      // 1 Baja, 2 Media, 3 Alta
  float valor;
  float limite;
  const char* unidad;
};

Alerta alertas[7];
int numAlertas = 0;
unsigned long numLectura = 0;
unsigned long ultimaLectura = 0;

// =====================================================
// LECTURA DE SENSORES
// =====================================================
float leerDistanciaCm() {
  digitalWrite(TRIG_PIN, LOW);
  delayMicroseconds(2);
  digitalWrite(TRIG_PIN, HIGH);
  delayMicroseconds(10);
  digitalWrite(TRIG_PIN, LOW);

  unsigned long duracion = pulseIn(ECHO_PIN, HIGH, 30000);
  if (duracion == 0) return NAN;

  float cm = duracion * 0.0343 / 2.0;
  if (cm < 2 || cm > 400) return NAN;
  return cm;
}

// =====================================================
// INTERPRETACION: SENSOR -> VEHICULO
// =====================================================
Telemetria interpretar() {
  Telemetria x;

  // 1. Sensores reales
  x.tempC  = dht.readTemperature();
  x.humPct = dht.readHumidity();
  x.distCm = leerDistanciaCm();
  x.gasAdc = analogRead(GAS_PIN);
  x.pir    = digitalRead(PIR_PIN) == HIGH;

  // 2. Traduccion al vehiculo
  x.motorC    = isnan(x.tempC)  ? NAN : 30 + 2.5 * x.tempC;
  x.humCabina = x.humPct;
  x.distM     = isnan(x.distCm) ? NAN : x.distCm / 10.0;
  x.gasesPpm  = x.gasAdc * 0.25;

  // 3. Simulados (mismas funciones que Laravel)
  float t = millis() / 1000.0 * FACTOR_TIEMPO;
  float s = ID_VEHICULO * 1.7;

  // Velocidad de crucero; si hay algo a menos de 1 m del
  // ultrasonico, la unidad frena
  float crucero = 78 + 12 * sin(t / 240 + s) + 6 * sin(t / 37 + 2 * s) + 3 * sin(t / 11 + 3 * s);
  if (!isnan(x.distCm) && x.distCm < 100) {
    x.velocidad = max(0.0f, (x.distCm - 10) * 0.95f);
  } else {
    x.velocidad = crucero;
  }

  // Combustible: tanque lleno cada 6 horas
  float fase = fmod(t + ID_VEHICULO * 5400, 21600) / 21600.0;
  x.combustible = 96 - fase * 86;

  x.bateria = 13.9 + 0.12 * sin(t / 300 + s) + 0.05 * sin(t / 17 + s);

  // GPS: va y regresa por la ruta cada 3 horas
  float ciclo = fmod(t + ID_VEHICULO * 2000, 10800) / 10800.0;
  float prog  = ciclo < 0.5 ? ciclo * 2 : (1 - ciclo) * 2;
  float curva = 0.02 * sin(prog * PI * 3);
  x.lat = LAT_A + (LAT_B - LAT_A) * prog + curva;
  x.lon = LON_A + (LON_B - LON_A) * prog - curva;
  x.progreso = round(prog * 100);
  x.regreso  = ciclo >= 0.5;

  return x;
}

// =====================================================
// ALERTAS
// =====================================================
void agregarAlerta(const char* nombre, int sev, float valor, float limite, const char* unidad) {
  alertas[numAlertas++] = { nombre, sev, valor, limite, unidad };
}

void evaluar(const Telemetria& x) {
  numAlertas = 0;
  if (x.velocidad > VEL_MAX)                       agregarAlerta("Exceso de velocidad",          3, x.velocidad,   VEL_MAX,    "km/h");
  if (x.gasesPpm > GASES_MAX)                      agregarAlerta("Gases peligrosos en cabina",   3, x.gasesPpm,    GASES_MAX,  "ppm");
  if (!isnan(x.motorC) && x.motorC > MOTOR_MAX)    agregarAlerta("Temperatura de motor elevada", 2, x.motorC,      MOTOR_MAX,  "°C");
  if (!isnan(x.distM) && x.distM < DIST_MIN_M)     agregarAlerta("Riesgo de colisión frontal",   2, x.distM,       DIST_MIN_M, "m");
  if (x.bateria < BAT_MIN)                         agregarAlerta("Batería baja",                 2, x.bateria,     BAT_MIN,    "V");
  if (!isnan(x.humCabina) && x.humCabina > HUM_MAX)agregarAlerta("Humedad alta en cabina",       1, x.humCabina,   HUM_MAX,    "%");
  if (x.combustible < COMB_MIN)                    agregarAlerta("Combustible bajo",             1, x.combustible, COMB_MIN,   "%");
}

int severidadMaxima() {
  int m = 0;
  for (int i = 0; i < numAlertas; i++) m = max(m, alertas[i].severidad);
  return m;
}

const char* nombreSeveridad(int s) {
  return s == 3 ? "ALTA" : s == 2 ? "MEDIA" : "BAJA";
}

// LED verde = todo normal. LED rojo = hay alerta.
// Buzzer: ALTA = tono largo, MEDIA = pitido corto, BAJA = sin sonido
void actuar() {
  int sev = severidadMaxima();
  digitalWrite(LED_VERDE, sev == 0 ? HIGH : LOW);
  digitalWrite(LED_ROJO,  sev == 0 ? LOW  : HIGH);

  if (sev == 3) {
    tone(BUZZER, 2000, 900);
  } else if (sev == 2) {
    tone(BUZZER, 1500, 150);
  } else {
    noTone(BUZZER);
  }
}

// =====================================================
// MONITOR SERIE
// =====================================================
String num(float v, int dec) {
  return isnan(v) ? String("--") : String(v, dec);
}

String jsonNum(float v, int dec) {
  return isnan(v) ? String("null") : String(v, dec);
}

const char* marca(bool fuera) {
  return fuera ? "ALERTA" : "OK";
}

void imprimir(const Telemetria& x) {
  Serial.println();
  Serial.println("================================================================");
  Serial.printf (" %s · %s · lectura #%lu\n", UNIDAD, VEHICULO, numLectura);
  Serial.printf (" Ruta %s · %d %% del trayecto (%s)\n", RUTA, x.progreso, x.regreso ? "regreso" : "ida");
  Serial.printf (" GPS %.4f, %.4f (simulado)\n", x.lat, x.lon);
  Serial.println("----------------------------------------------------------------");
  Serial.println(" SENSOR             LECTURA      ->  DATO DEL VEHICULO");
  Serial.println("----------------------------------------------------------------");
  Serial.printf (" DHT temperatura    %7s °C   ->  Motor        %6s °C    %s\n",
                 num(x.tempC, 1).c_str(), num(x.motorC, 1).c_str(), marca(!isnan(x.motorC) && x.motorC > MOTOR_MAX));
  Serial.printf (" DHT humedad        %7s %%    ->  Hum. cabina  %6s %%     %s\n",
                 num(x.humPct, 0).c_str(), num(x.humCabina, 0).c_str(), marca(!isnan(x.humCabina) && x.humCabina > HUM_MAX));
  Serial.printf (" HC-SR04            %7s cm   ->  Dist. frontal%6s m     %s\n",
                 num(x.distCm, 1).c_str(), num(x.distM, 2).c_str(), marca(!isnan(x.distM) && x.distM < DIST_MIN_M));
  Serial.printf (" MQ gas             %7d ADC  ->  Gases        %6s ppm   %s\n",
                 x.gasAdc, num(x.gasesPpm, 0).c_str(), marca(x.gasesPpm > GASES_MAX));
  Serial.printf (" PIR                %7s      ->  Conductor    %s\n",
                 x.pir ? "SI" : "NO", x.pir ? "en cabina" : "no detectado");
  Serial.println("----------------------------------------------------------------");
  Serial.printf (" (simulado)                      ->  Velocidad    %6s km/h  %s\n",
                 num(x.velocidad, 0).c_str(), marca(x.velocidad > VEL_MAX));
  Serial.printf (" (simulado)                      ->  Combustible  %6s %%     %s\n",
                 num(x.combustible, 0).c_str(), marca(x.combustible < COMB_MIN));
  Serial.printf (" (simulado)                      ->  Batería      %6s V     %s\n",
                 num(x.bateria, 2).c_str(), marca(x.bateria < BAT_MIN));
  Serial.println("----------------------------------------------------------------");

  if (numAlertas == 0) {
    Serial.println(" ESTADO: NORMAL · LED verde");
  } else {
    Serial.printf (" ESTADO: ALERTA %s · LED rojo%s\n", nombreSeveridad(severidadMaxima()),
                   severidadMaxima() >= 2 ? " + buzzer" : "");
    for (int i = 0; i < numAlertas; i++) {
      Alerta& a = alertas[i];
      Serial.printf ("   [%s] %s: %s %s (límite %s %s)\n", nombreSeveridad(a.severidad), a.nombre,
                     num(a.valor, 1).c_str(), a.unidad, num(a.limite, 0).c_str(), a.unidad);
    }
  }

  // Documento JSONB, como la tabla "telemetria" del proyecto
  String j = "{\"tipo\":\"" + String(numAlertas ? "EVENTO" : "LECTURA") + "\"";
  j += ",\"unidad\":\"" + String(UNIDAD) + "\",\"dispositivo\":\"" + String(DISPOSITIVO) + "\"";
  j += ",\"ubicacion\":{\"lat\":" + String(x.lat, 5) + ",\"lon\":" + String(x.lon, 5) + "}";
  j += ",\"metricas\":{\"velocidad_kmh\":" + jsonNum(x.velocidad, 1);
  j += ",\"temp_motor_c\":" + jsonNum(x.motorC, 1);
  j += ",\"combustible_pct\":" + jsonNum(x.combustible, 1);
  j += ",\"bateria_v\":" + jsonNum(x.bateria, 2);
  j += ",\"distancia_m\":" + jsonNum(x.distM, 2);
  j += ",\"gases_ppm\":" + jsonNum(x.gasesPpm, 0);
  j += ",\"humedad_pct\":" + jsonNum(x.humCabina, 0);
  j += ",\"conductor\":" + String(x.pir ? "true" : "false") + "}";
  if (numAlertas) {
    j += ",\"evento\":[";
    for (int i = 0; i < numAlertas; i++) {
      if (i) j += ",";
      j += "{\"nombre\":\"" + String(alertas[i].nombre) + "\",\"gravedad\":\"" + nombreSeveridad(alertas[i].severidad) +
           "\",\"valor_registrado\":" + jsonNum(alertas[i].valor, 2) + ",\"valor_limite\":" + jsonNum(alertas[i].limite, 2) + "}";
    }
    j += "]";
  }
  j += "}";
  Serial.println(" JSON: " + j);
}

// =====================================================
void setup() {
  Serial.begin(115200);
  dht.begin();

  pinMode(TRIG_PIN, OUTPUT);
  pinMode(ECHO_PIN, INPUT);
  pinMode(PIR_PIN, INPUT);
  pinMode(LED_VERDE, OUTPUT);
  pinMode(LED_ROJO, OUTPUT);
  pinMode(BUZZER, OUTPUT);
  digitalWrite(TRIG_PIN, LOW);

  Serial.println();
  Serial.println("Flotilla Inteligente · rastreador IoT de la unidad ECO-101");
  Serial.println("Prueba: sube la temperatura del DHT arriba de 28 °C, acerca el");
  Serial.println("ultrasónico a menos de 20 cm, sube el gas o activa el PIR.");
}

void loop() {
  if (millis() - ultimaLectura < INTERVALO_MS && numLectura > 0) return;
  ultimaLectura = millis();
  numLectura++;

  Telemetria x = interpretar();
  evaluar(x);
  actuar();
  imprimir(x);
}
