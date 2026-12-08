#include <Arduino.h>
#include <SoftwareSerial.h>
#include <Adafruit_GFX.h>
#include <Adafruit_ST7735.h>
#include "../ph_display_protocol.h"

SoftwareSerial espSerial(2, 3); // RX D2; leave D3 unwired.
Adafruit_ST7735 tft(10, 9, 8); // CS, DC, RESET. MOSI D11, SCK D13.
static char line[56];
static size_t used = 0;
static bool overflowed = false, staleShown = false;
static uint32_t lastFrameAt = 0;
static const uint32_t staleAfterMs = 30000;
#include "../uno_display_ui.h"

void setup() {
  Serial.begin(115200);
  espSerial.begin(9600);
  tft.initR(INITR_BLACKTAB);
  tft.setRotation(1);
  tft.setTextWrap(false);
  drawDisplayBase();
  showState("WAITING ESP", UI_MUTED);
  lastFrameAt = millis();
  Serial.println("UNO_DISPLAY_READY: AQPH1 receiver, RX D2, 9600 baud");
}

void loop() {
  while (espSerial.available()) {
    const char ch = static_cast<char>(espSerial.read());
    if (ch == '\n') {
      if (used && line[used - 1] == '\r') --used;
      line[used] = '\0';
      PhDisplayFrame frame;
      if (!overflowed && decodePhDisplayFrame(line, frame)) {
        lastFrameAt = millis();
        staleShown = false;
        showFrame(frame);
      } else {
        showState("DATA ERROR", UI_RED);
        Serial.println("UNO_DISPLAY_ERROR: invalid UART frame");
      }
      used = 0;
      overflowed = false;
    } else if (!overflowed) {
      if (used < sizeof(line) - 1) line[used++] = ch;
      else overflowed = true;
    }
  }
  if (!staleShown && millis() - lastFrameAt >= staleAfterMs) {
    showState("NO ESP DATA", UI_AMBER);
    Serial.println("UNO_DISPLAY_STALE: no fresh frame for 30 seconds");
    staleShown = true;
  }
}
