#include <WiFi.h>
#include <HTTPClient.h>

const char* ssid      = "TU_WIFI_SSID";
const char* password  = "TU_WIFI_PASSWORD";
const char* serverUrl = "http://3.23.127.10/alarma/save_data.php";

const int sensorPin   = 34;
const int numSamples  = 20;
const int umbral      = 3000;

int estadoAlarma = 0;

void setup() {
  Serial.begin(115200);
  WiFi.begin(ssid, password);

  Serial.print("Conectando WiFi");
  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
  }
  Serial.println("\nWiFi OK");
}

void loop() {
  long suma = 0;
  for (int i = 0; i < numSamples; i++) {
    suma += analogRead(sensorPin);
    delayMicroseconds(100);
  }
  int valor = suma / numSamples;

  int alarma = (valor >= umbral) ? 1 : 0;

  if (alarma && !estadoAlarma) {
    Serial.println("!!! ALARMA !!! Umbral superado");
  } else if (!alarma && estadoAlarma) {
    Serial.println("--- Alarma desactivada ---");
  }
  estadoAlarma = alarma;

  Serial.print("Sensor: ");
  Serial.print(valor);
  Serial.print("  Umbral: ");
  Serial.print(umbral);
  Serial.print("  Alarma: ");
  Serial.println(alarma ? "ACTIVA" : "INACTIVA");

  if (WiFi.status() == WL_CONNECTED) {
    HTTPClient http;
    http.begin(serverUrl);
    http.addHeader("Content-Type", "application/x-www-form-urlencoded");

    String postData = "valor=" + String(valor) +
                      "&umbral=" + String(umbral) +
                      "&alarma=" + String(alarma);

    int httpCode = http.POST(postData);

    if (httpCode > 0) {
      String resp = http.getString();
      if (resp.startsWith("RESET")) {
        Serial.println("Servidor ordeno reset de alarma");
        estadoAlarma = 0;
      }
    }
    http.end();
  }

  delay(1000);
}
