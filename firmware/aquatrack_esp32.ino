/*
 * AquaTrack ESP32 firmware  -  PH-4502C pH module -> Laravel API (HTTP POST)
 *
 * Board : ESP32 DevKit (ESP32-WROOM-32), Arduino core for ESP32 2.x / 3.x
 * Sensor: PH-4502C module + BNC pH probe, analog pin "Po"
 *
 * !!! WIRING / VOLTAGE (read docs/HARDWARE.md before powering) !!!
 *  - The PH-4502C is powered from 5 V and its Po output can swing up to ~5 V.
 *  - The ESP32 ADC is NOT 5 V tolerant (3.3 V max, linear only up to ~3.1 V with 11 dB attenuation).
 *  - Put a voltage divider between Po and the ADC pin:  Po --[R1 10k]--+--[R2 15k]-- GND,  ADC pin at the "+" node.
 *    Ratio = R2/(R1+R2) = 0.6  ->  5.0 V becomes 3.0 V.  Add a 100 nF capacitor from the ADC pin to GND.
 *  - ESP32 GND, module GND and probe ground must be common.
 *  - Use an ADC1 pin (GPIO32-39). ADC2 cannot be used while Wi-Fi is on.
 *  - Verify the real Po voltage with a multimeter first (probe in pH 7 buffer: roughly 2.5 V on most modules,
 *    adjust the offset trimmer if needed).  Never assume it is safe.
 */
#include <WiFi.h>
#include <HTTPClient.h>
#include <time.h>
#include <math.h>
#include "ph_led_status.h"
#include "ph_calibration.h"
#if __has_include("config.local.h")
#include "config.local.h"
#else
#include "config.example.h"
#endif
#ifndef AQUATRACK_USE_WIFI
#define AQUATRACK_USE_WIFI true
#endif
#ifndef AQUATRACK_DIVIDER_RATIO
#define AQUATRACK_DIVIDER_RATIO 0.60f
#endif
#ifndef AQUATRACK_REPORT_INTERVAL_MS
#define AQUATRACK_REPORT_INTERVAL_MS 10000
#endif
#ifndef AQUATRACK_CAL_THREE_POINT
#define AQUATRACK_CAL_THREE_POINT false
#endif
#ifndef AQUATRACK_CAL_PH_C
#define AQUATRACK_CAL_PH_C 9.18f
#define AQUATRACK_CAL_MV_C 0.0f
#endif
static_assert(AQUATRACK_REPORT_INTERVAL_MS >= 2000, "Reporting interval must be at least two seconds.");
#ifndef AQUATRACK_LED_GREEN_PIN
#define AQUATRACK_LED_GREEN_PIN -1
#define AQUATRACK_LED_YELLOW_PIN -1
#define AQUATRACK_LED_RED_PIN -1
#endif
#ifndef AQUATRACK_LED_ACTIVE_HIGH
#define AQUATRACK_LED_ACTIVE_HIGH true
#endif
#ifndef AQUATRACK_PH_MIN
#define AQUATRACK_PH_MIN 6.5f
#define AQUATRACK_PH_MAX 8.5f
#endif
constexpr bool ledPinAllowed(int pin) {
  return pin == -1 || pin == 13 || pin == 14 || pin == 18 || pin == 19 || pin == 21
    || pin == 22 || pin == 23 || pin == 25 || pin == 26 || pin == 27 || pin == 32 || pin == 33;
}
static_assert(ledPinAllowed(AQUATRACK_LED_GREEN_PIN) && ledPinAllowed(AQUATRACK_LED_YELLOW_PIN)
  && ledPinAllowed(AQUATRACK_LED_RED_PIN), "Use free output GPIOs for LEDs; avoid ADC, flash, USB and boot pins.");
static_assert((AQUATRACK_LED_GREEN_PIN < 0 || AQUATRACK_LED_GREEN_PIN != AQUATRACK_LED_YELLOW_PIN)
  && (AQUATRACK_LED_GREEN_PIN < 0 || AQUATRACK_LED_GREEN_PIN != AQUATRACK_LED_RED_PIN)
  && (AQUATRACK_LED_YELLOW_PIN < 0 || AQUATRACK_LED_YELLOW_PIN != AQUATRACK_LED_RED_PIN), "LED pins must be distinct.");
static_assert(AQUATRACK_PH_MIN >= 0 && AQUATRACK_PH_MAX <= 14 && AQUATRACK_PH_MIN <= AQUATRACK_PH_MAX,
  "Check LED pH thresholds.");

PhLedStatus currentLedStatus = PhLedStatus::Fault;

void writeLed(int pin, bool on) {
  if (pin >= 0) digitalWrite(pin, (on == AQUATRACK_LED_ACTIVE_HIGH) ? HIGH : LOW);
}

void updateLeds() {
  writeLed(AQUATRACK_LED_GREEN_PIN, currentLedStatus == PhLedStatus::Normal);
  writeLed(AQUATRACK_LED_YELLOW_PIN, currentLedStatus == PhLedStatus::Low);
  writeLed(AQUATRACK_LED_RED_PIN, currentLedStatus == PhLedStatus::High
    || (currentLedStatus == PhLedStatus::Fault && (millis() / 500) % 2 == 0));
}

void setupLeds() {
  const int pins[] = {AQUATRACK_LED_GREEN_PIN, AQUATRACK_LED_YELLOW_PIN, AQUATRACK_LED_RED_PIN};
  for (int pin : pins) if (pin >= 0) {
    writeLed(pin, false);
    pinMode(pin, OUTPUT);
  }
  // Brief boot test separates LED wiring problems from pH classification.
  const char* names[] = {"green", "yellow", "red"};
  for (int i = 0; i < 3; ++i) if (pins[i] >= 0) {
    Serial.printf("LED test: %s GPIO%d ON\n", names[i], pins[i]);
    writeLed(pins[i], true);
    delay(1500);
    writeLed(pins[i], false);
    delay(200);
  }
  updateLeds();
}
static_assert(AQUATRACK_DIVIDER_RATIO > 0.0f && AQUATRACK_DIVIDER_RATIO <= 1.0f,
              "Divider ratio must be greater than zero and at most one.");

// ======================= USER CONFIGURATION =======================
const char* WIFI_SSID     = AQUATRACK_WIFI_SSID;
const char* WIFI_PASSWORD = AQUATRACK_WIFI_PASSWORD;

// Laravel API. For XAMPP/artisan on your PC use its LAN IP (not "localhost"): e.g. php artisan serve --host=0.0.0.0
const char* API_URL       = AQUATRACK_API_URL;
const char* DEVICE_ID     = AQUATRACK_DEVICE_ID;
const char* DEVICE_TOKEN  = AQUATRACK_DEVICE_TOKEN;
const char* FIRMWARE_VER  = AQUATRACK_USE_WIFI ? "1.2.0-wifi" : "1.2.0-usb";

const uint32_t SEND_INTERVAL_MS = AQUATRACK_REPORT_INTERVAL_MS;

// ---- ADC / signal conditioning ----
const int   PH_PIN            = 34;        // ADC1_CH6, input-only pin
const float DIVIDER_RATIO     = AQUATRACK_DIVIDER_RATIO; // R2/(R1+R2): 0.50 for two 10k resistors; 0.60 for 10k/15k.
const int   SAMPLES           = 25;        // samples per measurement (median filtered)
const float EMA_ALPHA         = 0.25f;     // smoothing between measurements (0..1, lower = smoother)

// ---- Two-point calibration (module-side millivolts, i.e. BEFORE the divider) ----
// 1) Rinse probe, put it in buffer A (pH 6.86 or 7.00), wait to stabilise, read "Module mV" in Serial Monitor -> CAL_MV_A
// 2) Rinse, put it in buffer B (pH 4.01), wait, read "Module mV"                                            -> CAL_MV_B
// Use fresh, in-date buffer solutions at the same temperature. Re-calibrate regularly.
const float CAL_PH_A = AQUATRACK_CAL_PH_A; const float CAL_MV_A = AQUATRACK_CAL_MV_A;
const float CAL_PH_B = AQUATRACK_CAL_PH_B; const float CAL_MV_B = AQUATRACK_CAL_MV_B;
const PhCalibrationPoint PH_CAL_A = {CAL_PH_A, CAL_MV_A};
const PhCalibrationPoint PH_CAL_B = {CAL_PH_B, CAL_MV_B};
const PhCalibrationPoint PH_CAL_C = {AQUATRACK_CAL_PH_C, AQUATRACK_CAL_MV_C};

// ---- Sensor sanity limits ----
const float MODULE_MV_MIN   = 100.0f;      // below -> sensor/wiring fault
const float MODULE_MV_MAX   = 4900.0f;     // above -> saturated / fault
const float MAX_NOISE_MV    = 60.0f;       // spread (max-min of middle samples) above this -> unstable/disconnected
const float PH_VALID_MIN    = 0.0f, PH_VALID_MAX = 14.0f;

const long  TZ_OFFSET_SEC   = 8 * 3600;    // Philippines UTC+8
// =================================================================

struct Sample { float ph; int mv; const char* status; char ts[32]; bool hasTs; };
#include "ph_display.h"
#include "ph_uart_display.h"
const int QUEUE_MAX = 20;
Sample queueBuf[QUEUE_MAX];
int queueLen = 0;

float emaPh = NAN;
uint32_t lastSend = 0;

// ---------- helpers ----------
bool timeSynced() { return time(nullptr) > 1700000000; }

bool isoNow(char* out, size_t n) {
  if (!timeSynced()) return false;
  time_t t = time(nullptr) + TZ_OFFSET_SEC;
  struct tm tmv; gmtime_r(&t, &tmv);
  strftime(out, n, "%Y-%m-%dT%H:%M:%S+08:00", &tmv);
  return true;
}

void connectWifi() {
  if (WiFi.status() == WL_CONNECTED) return;
  Serial.printf("Wi-Fi: connecting to %s ", WIFI_SSID);
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  uint32_t t0 = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - t0 < 20000) { delay(500); }
  if (WiFi.status() == WL_CONNECTED) {
    Serial.printf("\nWi-Fi OK, IP %s\n", WiFi.localIP().toString().c_str());
    configTime(0, 0, "pool.ntp.org", "time.google.com");   // keep system clock in UTC; we format +08:00 ourselves
  } else {
    Serial.printf("\nWi-Fi failed, status %d (will retry)\n", (int)WiFi.status());
    // Cancel the failed attempt before scanning/retrying a hotspot that started later.
    WiFi.disconnect(false, false);
    delay(200);
    int found = WiFi.scanNetworks(false, true);
    Serial.printf("2.4 GHz scan result: %d access points (negative means scan failed)\n", found);
    bool targetVisible = false;
    for (int i = 0; i < found; i++) {
      if (WiFi.SSID(i).equalsIgnoreCase(WIFI_SSID)) {
        targetVisible = WiFi.SSID(i) == WIFI_SSID;
        Serial.printf("Matching hotspot visible: SSID [%s], channel %d, RSSI %d dBm, auth %d\n",
                      WiFi.SSID(i).c_str(), WiFi.channel(i), WiFi.RSSI(i), (int)WiFi.encryptionType(i));
      }
    }
    if (!targetVisible) Serial.println("Configured SSID not found in 2.4 GHz scan. Check hotspot power, band and exact SSID.");
    WiFi.scanDelete();
  }
}

int cmpInt(const void* a, const void* b) { return *(const int*)a - *(const int*)b; }

// Reads the pin, returns the MEDIAN millivolt at the ADC pin and the spread of the middle samples.
int readAdcMv(float& spreadMv) {
  int v[SAMPLES];
  for (int i = 0; i < SAMPLES; i++) { v[i] = analogReadMilliVolts(PH_PIN); delay(8); }
  qsort(v, SAMPLES, sizeof(int), cmpInt);
  int lo = SAMPLES / 4, hi = SAMPLES - SAMPLES / 4 - 1;      // drop the extreme quarters
  spreadMv = (v[hi] - v[lo]) / DIVIDER_RATIO;
  return v[SAMPLES / 2];
}

// Optional three-point calibration uses one linear segment on each side of buffer A.
float mvToPh(float moduleMv) {
  return phFromMv(moduleMv, PH_CAL_A, PH_CAL_B, PH_CAL_C, AQUATRACK_CAL_THREE_POINT);
}

// Takes one measurement. status: "ok" | "disconnected" | "error". NEVER invents a value.
bool measure(float& ph, int& moduleMv, const char*& status) {
  float spread;
  int adcMv = readAdcMv(spread);
  moduleMv = (int)(adcMv / DIVIDER_RATIO);
  Serial.printf("ADC pin: %d mV | Module mV: %d | noise: %.0f mV\n", adcMv, moduleMv, spread);

  if (moduleMv < MODULE_MV_MIN || moduleMv > MODULE_MV_MAX) { status = "disconnected"; return false; }
  if (spread > MAX_NOISE_MV)                                { status = "error";        return false; }
  // Send raw mV but no guessed pH until calibration is entered.
  if (!AQUATRACK_CALIBRATED || !phCalibrationValid(PH_CAL_A, PH_CAL_B, PH_CAL_C, AQUATRACK_CAL_THREE_POINT)) {
    Serial.println("Calibration required: update config.local.h; pH will be null.");
    status = "error"; return false;
  }

  float raw = mvToPh((float)moduleMv);
  if (isnan(raw) || raw < PH_VALID_MIN - 1.0f || raw > PH_VALID_MAX + 1.0f) { status = "error"; return false; }

  emaPh = isnan(emaPh) ? raw : (EMA_ALPHA * raw + (1.0f - EMA_ALPHA) * emaPh);
  ph = emaPh; status = "ok";
  return true;
}

// Identical payload for Wi-Fi HTTP and the USB serial bridge. No token on serial.
String readingJson(const Sample& s) {
  String body = "{\"device_id\":\"" + String(DEVICE_ID) + "\",";
  if (strcmp(s.status, "ok") == 0) body += "\"ph_value\":" + String(s.ph, 2) + ","; else body += "\"ph_value\":null,";
  body += "\"temperature\":null,";                                   // no temperature sensor installed
  body += "\"raw_voltage_mv\":" + String(s.mv) + ",";
  body += "\"sensor_status\":\"" + String(s.status) + "\",";
  body += "\"firmware\":\"" + String(FIRMWARE_VER) + "\"";
  if (s.hasTs) body += ",\"measured_at\":\"" + String(s.ts) + "\"";
  body += "}";
  return body;
}

// ---------- HTTP ----------
// Only 200/201 mean stored/duplicate. Discard 422; retry other failures later.
bool postReading(const Sample& s) {
  if (WiFi.status() != WL_CONNECTED) return false;
  HTTPClient http;
  http.setTimeout(8000);
  if (!http.begin(API_URL)) return false;
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Accept", "application/json");
  http.addHeader("Authorization", String("Bearer ") + DEVICE_TOKEN);

  int code = http.POST(readingJson(s));
  Serial.printf("POST -> HTTP %d\n", code);
  if (code == 200 || code == 201) {
    Serial.println(http.getString()); http.end(); return true;
  }
  if (code > 0) Serial.println(http.getString());
  if (code == 401 || code == 403) Serial.println("Check active device token and matching DEVICE_ID.");
  if (code == 404) Serial.println("Check API_URL: must end in /api/v1/readings.");
  if (code == 422) { http.end(); return true; }
  http.end();
  return false;   // network error or 5xx: keep in queue
}

void enqueue(const Sample& s) {
  if (queueLen == QUEUE_MAX) { memmove(&queueBuf[0], &queueBuf[1], sizeof(Sample) * (QUEUE_MAX - 1)); queueLen--; }  // drop oldest
  queueBuf[queueLen++] = s;
}

void flushQueue() {
  int sent = 0;
  while (queueLen > 0 && sent < 5) {
    if (!postReading(queueBuf[0])) return;
    memmove(&queueBuf[0], &queueBuf[1], sizeof(Sample) * (queueLen - 1));
    queueLen--;
    sent++;
  }
}

void setup() {
  Serial.begin(115200);
  setupUnoDisplay();
  setupPhDisplay();
  setupLeds();
  if (AQUATRACK_USE_WIFI) WiFi.onEvent([](WiFiEvent_t event, WiFiEventInfo_t info) {
    Serial.printf("\nWi-Fi disconnect reason: %u\n", info.wifi_sta_disconnected.reason);
  }, ARDUINO_EVENT_WIFI_STA_DISCONNECTED);
  if (AQUATRACK_USE_WIFI && (strcmp(WIFI_SSID, "YOUR_WIFI_NAME") == 0 || strlen(WIFI_SSID) == 0
      || strcmp(DEVICE_TOKEN, "PASTE_DEVICE_TOKEN_HERE") == 0 || strlen(DEVICE_TOKEN) == 0)) {
    Serial.println("Configure firmware/config.local.h with Wi-Fi, API URL, device ID and token first.");
    while (true) delay(1000);
  }
  analogReadResolution(12);
  analogSetPinAttenuation(PH_PIN, ADC_11db);
  pinMode(PH_PIN, INPUT);
  if (AQUATRACK_USE_WIFI) connectWifi();
  else {
    WiFi.mode(WIFI_OFF);
    Serial.println("AquaTrack USB mode: send serial reports to the PC bridge; Wi-Fi is off.");
  }
  lastSend = millis() - SEND_INTERVAL_MS;   // first reading right away
}

void loop() {
  updateLeds();
  if (AQUATRACK_USE_WIFI) connectWifi();
  if (millis() - lastSend >= SEND_INTERVAL_MS) {
    lastSend = millis();
    Sample s{}; float ph = NAN; int mv = 0; const char* st = "error";
    measure(ph, mv, st);
    updatePhDisplay(ph, mv, st);
    currentLedStatus = phLedStatus(ph, strcmp(st, "ok") == 0, AQUATRACK_PH_MIN, AQUATRACK_PH_MAX);
    sendUnoDisplay(ph, mv, currentLedStatus);
    updateLeds();
    s.ph = ph; s.mv = mv; s.status = st; s.hasTs = isoNow(s.ts, sizeof(s.ts));
    if (strcmp(st, "ok") == 0) Serial.printf("pH %.2f\n", ph); else Serial.printf("Sensor status: %s (nothing faked)\n", st);

    if (AQUATRACK_USE_WIFI) {
      if (postReading(s)) flushQueue();
      else if (s.hasTs) enqueue(s);   // only queue when we have a real timestamp
    } else {
      Serial.println(String("AQUATRACK_READING ") + readingJson(s));
    }
  }
  delay(200);
}
