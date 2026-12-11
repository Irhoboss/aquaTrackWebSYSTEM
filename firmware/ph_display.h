#pragma once
#ifndef AQUATRACK_TFT_ENABLED
#define AQUATRACK_TFT_ENABLED false
#endif
#ifndef AQUATRACK_TFT_PROFILE_TEST
#define AQUATRACK_TFT_PROFILE_TEST false
#endif

#if AQUATRACK_TFT_ENABLED
#include <SPI.h>
#include <TFT_eSPI.h>
#define ST77XX_RED TFT_RED
#define ST77XX_GREEN TFT_GREEN
#define ST77XX_BLUE TFT_BLUE
#define ST77XX_BLACK TFT_BLACK
#define ST77XX_WHITE TFT_WHITE
#define ST77XX_CYAN TFT_CYAN
#define ST77XX_YELLOW TFT_YELLOW
static_assert(AQUATRACK_TFT_TAB >= 0 && AQUATRACK_TFT_TAB <= 2, "Select a valid ST7735 panel tab");
static_assert(AQUATRACK_TFT_ROTATION >= 0 && AQUATRACK_TFT_ROTATION <= 3, "Rotation must be 0-3");
// Hardware SPI runs at 1 MHz for initialization and drawing. This display
// is write-only; MISO is disabled. Pins come from tft_setup.h.
static TFT_eSPI phScreen;

void setupPhDisplay() {
  delay(500); // Allow the separate panel supply to settle before reset/init.
  phScreen.init();
  setup_t displaySetup;
  phScreen.getSetup(displaySetup); // Read back the library's compiled settings.
  Serial.printf("TFT: CS=%d DC/A0=%d RESET=%d SDA=%d SCK=%d\n",
    displaySetup.pin_tft_cs, displaySetup.pin_tft_dc, displaySetup.pin_tft_rst,
    displaySetup.pin_tft_mosi, displaySetup.pin_tft_clk);
  Serial.println("TFT: TFT_eSPI hardware SPI at 1 MHz, black-tab profile.");
  phScreen.setRotation(AQUATRACK_TFT_ROTATION);
  phScreen.setTextWrap(false);
  const uint16_t testColors[] = {ST77XX_RED, ST77XX_GREEN, ST77XX_BLUE};
  Serial.println("TFT: running red/green/blue screen test.");
  for (uint16_t color : testColors) {
    phScreen.fillScreen(color);
    delay(900);
  }
  phScreen.fillScreen(ST77XX_BLACK);
  phScreen.setTextColor(ST77XX_CYAN);
  phScreen.setTextSize(2);
  phScreen.setCursor(8, 8);
  phScreen.print("AquaTrack");
  phScreen.setTextSize(1);
  phScreen.setTextColor(ST77XX_WHITE);
  phScreen.setCursor(8, 43);
  phScreen.print("Waiting for probe...");
  Serial.println("TFT: 1 MHz screen test finished; appearance needs visual confirmation.");
}

void updatePhDisplay(float ph, int mv, const char* sensorStatus) {
  const bool valid = strcmp(sensorStatus, "ok") == 0 && isfinite(ph) && ph >= 0 && ph <= 14;
  const char* label = !valid ? "SENSOR ERROR" : ph < AQUATRACK_PH_MIN ? "LOW pH"
    : ph > AQUATRACK_PH_MAX ? "HIGH pH" : "IN RANGE";
  const uint16_t color = !valid ? ST77XX_RED : ph < AQUATRACK_PH_MIN ? ST77XX_YELLOW
    : ph > AQUATRACK_PH_MAX ? ST77XX_RED : ST77XX_GREEN;
  phScreen.fillRect(0, 30, phScreen.width(), phScreen.height()-30, ST77XX_BLACK);
  phScreen.setTextColor(ST77XX_WHITE);
  phScreen.setTextSize(1);
  phScreen.setCursor(8, 32);
  phScreen.print("pH LEVEL");
  phScreen.setTextSize(3);
  phScreen.setTextColor(color);
  phScreen.setCursor(8, 47);
  if (valid) phScreen.print(ph, 2); else phScreen.print("--.--");
  phScreen.setTextSize(1);
  phScreen.setCursor(8, 78);
  phScreen.print(label);
  phScreen.setTextColor(ST77XX_WHITE);
  phScreen.setCursor(8, 95);
  phScreen.print("Signal: "); phScreen.print(mv); phScreen.print(" mV");
  phScreen.setCursor(8, 112);
  phScreen.print("Update: "); phScreen.print(AQUATRACK_REPORT_INTERVAL_MS/1000); phScreen.print("s");
}
#else
void setupPhDisplay() {}
void updatePhDisplay(float, int, const char*) {}
#endif
