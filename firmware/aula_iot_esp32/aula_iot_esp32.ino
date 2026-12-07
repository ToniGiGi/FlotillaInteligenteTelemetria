#include <DHT.h>
#include <math.h>
#include <WiFi.h>
#include <HTTPClient.h>

// SISTEMA INTELIGENTE DE MONITOREO
// DE CONDICIONES AMBIENTALES EN UN AULA
// + ENVIO DE LECTURAS A LA API DE LARAVEL

// ------ WIFI --------

const char* ssid = "TU_RED_WIFI";
const char* password = "TU_CONTRASENA_WIFI";

// ------ API LARAVEL --------
// IP de la computadora donde corre "php artisan serve"
const char* urlApi = "http://IP_DE_TU_PC:8000/api/lecturas";

// Codigo registrado en la tabla "dispositivos"
const char* codigoDispositivo = "ESP32-Aula-01";

// ------ PINES --------

#define DHT_PIN 5
#define DHT_TYPE DHT11
#define GAS_PIN 34

#define TRIG_PIN 26
#define ECHO_PIN 25

#define PIR_PIN 35

#define LED_VERDE 4
#define LED_ROJO 18
#define BUZZER 13


// LIMITES

//TEMPERATURA
const float TEMP_MIN = 20.0;
const float TEMP_MAX = 28.0;
//HUMEDAD
const float HUM_MIN = 30.0;
const float HUM_MAX = 65.0;
// DISTANCIA MINIMA
const float DIST_MIN = 20.0;
//LECTURA ADC DE 0 a 4095
const int GAS_MAX = 2755;

// SENSOR DHT

DHT dht(DHT_PIN, DHT_TYPE);

// FUNCION: CONECTAR WIFI (espera maximo 15 segundos)
void conectarWiFi() {
  Serial.print("Conectando a WiFi");
  WiFi.mode(WIFI_STA);
  WiFi.begin(ssid, password);

  unsigned long inicio = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - inicio < 15000) {
    delay(500);
    Serial.print(".");
  }
  Serial.println();

  if (WiFi.status() == WL_CONNECTED) {
    Serial.print("WiFi conectado. IP del ESP32: ");
    Serial.println(WiFi.localIP());
  } else {
    Serial.println("No se pudo conectar al WiFi (se reintentara)");
  }
}

// FUNCION: MEDIR DISTANCIA
float medirDistancia() {

  digitalWrite(TRIG_PIN, LOW);
  delayMicroseconds(2);

  digitalWrite(TRIG_PIN, HIGH);
  delayMicroseconds(10);
  digitalWrite(TRIG_PIN, LOW);

  unsigned long duracion =
    pulseIn(ECHO_PIN, HIGH, 30000);

  if (duracion == 0) {
    return -1;
  }

  float distancia =
    duracion * 0.0343 / 2.0;

  return distancia;
}

// FUNCION: CONVERTIR NUMERO A JSON (null si no es valido)
String numeroJson(float valor, bool valido) {
  if (!valido || isnan(valor)) {
    return "null";
  }
  return String(valor, 2);
}

// FUNCION: ENVIAR LECTURA A LA API
void enviarLectura(float temperatura, float humedad,
                   float distancia, bool movimiento, int gas) {

  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("API: sin WiFi, reintentando conexion...");
    WiFi.disconnect();
    WiFi.begin(ssid, password);
    return;
  }

  // La API acepta distancia entre 2 y 400 cm; fuera de eso se manda null
  bool distanciaValida = distancia >= 2 && distancia <= 400;

  String json = "{";
  json += "\"codigo\":\"" + String(codigoDispositivo) + "\",";
  json += "\"datos\":{";
  json += "\"temperatura_c\":" + numeroJson(temperatura, true) + ",";
  json += "\"humedad_pct\":" + numeroJson(humedad, true) + ",";
  json += "\"distancia_cm\":" + numeroJson(distancia, distanciaValida) + ",";
  json += "\"movimiento\":" + String(movimiento ? "true" : "false") + ",";
  json += "\"gas_adc\":" + String(gas);
  json += "}}";

  HTTPClient http;
  http.setTimeout(3000);
  http.begin(urlApi);
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Accept", "application/json");

  int codigoHttp = http.POST(json);

  if (codigoHttp == 201) {
    Serial.println("API: lectura guardada en la base de datos");
  } else if (codigoHttp > 0) {
    Serial.print("API: error HTTP ");
    Serial.println(codigoHttp);
    Serial.println(http.getString());
  } else {
    Serial.print("API: no se pudo conectar con el servidor (");
    Serial.print(http.errorToString(codigoHttp));
    Serial.println(")");
  }

  http.end();
}

// FUNCION: ESTADO NORMAL
void aulaNormal() {

  digitalWrite(LED_VERDE, HIGH);
  digitalWrite(LED_ROJO, LOW);

  noTone(BUZZER);

  Serial.println("ESTADO: AULA NORMAL");
  Serial.println("LED VERDE ENCENDIDO");
}

// FUNCION: ESTADO DE ALERTA
void aulaAlerta() {

  digitalWrite(LED_VERDE, LOW);
  digitalWrite(LED_ROJO, HIGH);
  //ACTIVAR BUZZER
  tone(BUZZER, 1500);
  delay(400);
  noTone(BUZZER);

  Serial.println("ESTADO:ALERTA");
  Serial.println("LED ROJO ENCENDIDO");
  Serial.println("BUZZER ACTIVADO");
}

// CONFIGURACION INICIAL

void setup() {

  Serial.begin(115200);

  //CONFIGURAR DHT
  dht.begin();

  //CONFIGURAR ULTRASONICO
  pinMode(TRIG_PIN, OUTPUT);
  pinMode(ECHO_PIN, INPUT);

  digitalWrite(TRIG_PIN, LOW);

  //CONFIGURAR PIR
  pinMode(PIR_PIN, INPUT);

  //CONFIGURAR SENSOR DE GAS
  pinMode(GAS_PIN, INPUT);

  //RESOLUCION ADC DE 12 BITS
  analogReadResolution(12);

  //CONFIGURAR LED
  pinMode(LED_VERDE, OUTPUT);
  pinMode(LED_ROJO, OUTPUT);
  //CONFIGURAR BUZZER
  pinMode(BUZZER, OUTPUT);

  digitalWrite(LED_VERDE, LOW);
  digitalWrite(LED_ROJO, LOW);

  noTone(BUZZER);

  Serial.println("=============");
  Serial.println("MONITOREO INTELIGENTE");
  Serial.println("DEL AULA");
  Serial.println("=============");

  conectarWiFi();

  //Esperar estabilizacion inicial
  delay(2500);
}

void loop() {
  bool alerta = false;

  // SENSOR DHT

  float temperatura = dht.readTemperature();
  float humedad = dht.readHumidity();

  // ULTRASONICO

  float distancia = medirDistancia();

  // SENSOR PIR

  bool movimiento = digitalRead(PIR_PIN) == HIGH;

  // SENSOR DE GAS

  int gas = analogRead(GAS_PIN);

  //PORCENTAJE DE ESCALA ADC
  float porcentajeGas = (gas / 4095.0) * 100.0;

  Serial.println();
  Serial.println("=====================");
  Serial.println("LECTURA DE SENSORES");
  Serial.println("=====================");

  // TEMPERATURA Y HUMEDAD
  if (isnan(temperatura) || isnan(humedad)) {

    Serial.println("ERROR: SENSOR DHT");
    alerta = true;
  } else {

    Serial.print("Temperatura: ");
    Serial.print(temperatura);
    Serial.println("C");

    Serial.print("Humedad: ");
    Serial.print(humedad);
    Serial.println("%");

    if (temperatura < TEMP_MIN || temperatura > TEMP_MAX) {
      Serial.println("ALERTA: TEMPERATURA FUERA DE RANGO");
      alerta = true;
    }

    if (humedad < HUM_MIN || humedad > HUM_MAX) {
      Serial.println("ALERTA: HUMEDAD FUERA DE RANGO");
      alerta = true;
    }
  }

  // DISTANCIA

  Serial.print("Distancia: ");
  Serial.print(distancia);
  Serial.println(" cm");

  if (distancia < 0) {
    Serial.println("ERROR: SENSOR ULTRASONICO");
    alerta = true;
  } else if (distancia <= DIST_MIN) {
    Serial.println("ALERTA: OBJETO MUY CERCANO");
    alerta = true;
  }

  // MOVIMIENTO

  Serial.print("Movimiento: ");

  if (movimiento) {
    Serial.println("DETECTADO");
  } else {
    Serial.println("NO DETECTADO");
  }

  // NIVEL DE GAS

  Serial.print("Nivel de gas ADC: ");
  Serial.println(gas);

  Serial.print("Porcentaje de escala: ");
  Serial.print(porcentajeGas, 1);
  Serial.println(" %");

  if (gas >= GAS_MAX) {
    Serial.println("ALERTA: NIVEL DE GAS ELEVADO");
    alerta = true;
  } else {
    Serial.println("Nivel de gas por debajo del umbral");
  }

  // CONTROL DE LED Y BUZZER

  Serial.println("----------------");

  if (alerta) {
    aulaAlerta();
  } else {
    aulaNormal();
  }

  // ENVIAR A LA BASE DE DATOS

  enviarLectura(temperatura, humedad, distancia, movimiento, gas);

  Serial.println("================");


  // Nueva lectura cada 2.5 segundos
  delay(2500);
}
