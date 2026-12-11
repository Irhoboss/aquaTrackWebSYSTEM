// Temporary electrical diagnostic. No SPI, Wi-Fi, ADC or API reports.
#include <Arduino.h>
#include <ctype.h>
#include <string.h>

struct Signal { const char* name; int pin; };
static constexpr Signal signals[] = {
  {"CS", AQUATRACK_TFT_CS}, {"RESET", AQUATRACK_TFT_RST},
  {"A0", AQUATRACK_TFT_DC}, {"SDA", AQUATRACK_TFT_MOSI},
  {"SCK", AQUATRACK_TFT_SCK}
};
constexpr bool outputAllowed(int pin) {
  return pin == 4 || pin == 5 || (pin >= 12 && pin <= 19) ||
    pin == 21 || pin == 22 || pin == 23 || (pin >= 25 && pin <= 27) ||
    pin == 32 || pin == 33;
}
// Recursion keeps this compile-time validation compatible with Arduino C++11.
constexpr bool validPins(unsigned i = 0, unsigned j = 0) {
  return i >= 5 || (outputAllowed(signals[i].pin) &&
    (j < i ? signals[i].pin != signals[j].pin && validPins(i, j + 1)
           : validPins(i + 1, 0)));
}
static_assert(validPins(), "Diagnostic needs distinct, output-capable TFT GPIOs");
static constexpr uint32_t phaseMs = 2000;
static constexpr uint32_t idleLimitMs = 180000;
static int selected = -1;
static bool high = false;
static uint32_t phaseAt = 0, commandAt = 0;
static char command[24];
static size_t commandLength = 0;
static bool overflowed = false;

void stopSignal() {
  if (selected >= 0) {
    digitalWrite(signals[selected].pin, LOW);
    pinMode(signals[selected].pin, INPUT);
  }
  selected = -1;
  high = false;
}

void printStatus() {
  if (selected < 0) Serial.println("TFT_DIAG: STOPPED; all signal pins INPUT");
  else Serial.printf("TFT_DIAG: %s GPIO%d %s\n", signals[selected].name,
    signals[selected].pin, high ? "HIGH" : "LOW");
}

void selectSignal(int index) {
  stopSignal();
  selected = index;
  digitalWrite(signals[index].pin, LOW);
  pinMode(signals[index].pin, OUTPUT);
  high = true;
  digitalWrite(signals[index].pin, HIGH);
  phaseAt = commandAt = millis();
  printStatus();
}

void handleCommand() {
  command[commandLength] = '\0';
  if (overflowed) {
    stopSignal();
    Serial.println("TFT_DIAG: command too long; STOPPED");
    return;
  }
  if (!commandLength) return;
  if (!strcmp(command, "STOP")) { stopSignal(); printStatus(); return; }
  if (!strcmp(command, "STATUS")) { printStatus(); return; }
  if (!strcmp(command, "HELP")) {
    Serial.println("TFT_DIAG: commands CS RESET A0 SDA SCK STATUS STOP HELP");
    return;
  }
  for (unsigned i = 0; i < 5; ++i) {
    if (!strcmp(command, signals[i].name)) { selectSignal(i); return; }
  }
  stopSignal();
  Serial.println("TFT_DIAG: unknown command; STOPPED");
}

void setup() {
  Serial.begin(115200);
  for (const auto& signal : signals) pinMode(signal.pin, INPUT);
  delay(250);
  Serial.println("TFT_DIAG: ready; NO sensor/API reports; defaults to STOPPED");
  Serial.println("TFT_DIAG: use LED with 330 ohm resistor; signal pins only");
  for (const auto& signal : signals)
    Serial.printf("TFT_DIAG: map %s GPIO%d\n", signal.name, signal.pin);
  printStatus();
}

void loop() {
  while (Serial.available()) {
    const char ch = static_cast<char>(Serial.read());
    if (ch == '\n' || ch == '\r') {
      handleCommand();
      commandLength = 0;
      overflowed = false;
    } else if (!overflowed) {
      if (commandLength < sizeof(command) - 1)
        command[commandLength++] = static_cast<char>(toupper(static_cast<unsigned char>(ch)));
      else overflowed = true;
    }
  }
  const uint32_t now = millis();
  if (selected >= 0 && now - commandAt >= idleLimitMs) {
    stopSignal();
    Serial.println("TFT_DIAG: 180-second timeout; STOPPED");
  }
  if (selected >= 0 && now - phaseAt >= phaseMs) {
    high = !high;
    digitalWrite(signals[selected].pin, high ? HIGH : LOW);
    phaseAt = now;
    printStatus();
  }
  delay(1);
}
