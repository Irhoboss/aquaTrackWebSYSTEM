#pragma once
#define AQUATRACK_TFT_ENABLED false // true for 1.8-inch SPI ST7735 128x160
#define AQUATRACK_UNO_DISPLAY_ENABLED false // true for ESP TX17 -> Uno D2 receiver
#define AQUATRACK_UNO_DISPLAY_TX 17
#define AQUATRACK_TFT_CS 32
#define AQUATRACK_TFT_RST 22
#define AQUATRACK_TFT_DC 12 // A0 on the display
#define AQUATRACK_TFT_MOSI 23 // SDA on this SPI display
#define AQUATRACK_TFT_SCK 18
#define AQUATRACK_TFT_TAB 2 // 0=green, 1=red, 2=black; adjust only if panel offsets/colors differ
#define AQUATRACK_TFT_ROTATION 1
#define AQUATRACK_TFT_PROFILE_TEST false // temporary startup-only panel diagnostic
#define AQUATRACK_USE_WIFI true // false = USB serial bridge; no ESP Wi-Fi needed
#define AQUATRACK_REPORT_INTERVAL_MS 10000 // fresh measurement and LED status every ten seconds
// Set only after identifying the actual LED wiring. -1 leaves that output disabled.
#define AQUATRACK_LED_GREEN_PIN -1
#define AQUATRACK_LED_YELLOW_PIN -1
#define AQUATRACK_LED_RED_PIN -1
#define AQUATRACK_LED_ACTIVE_HIGH true // LED cathode to GND, each LED has a series resistor
#define AQUATRACK_PH_MIN 6.5f // match the configured web-system range
#define AQUATRACK_PH_MAX 8.5f
#define AQUATRACK_DIVIDER_RATIO 0.60f // 10k/15k divider; use 0.50f for two 10k resistors

// Copy to config.local.h beside this file. Never commit config.local.h.
// ESP32-WROOM / DevKit, 2.4 GHz Wi-Fi. PC and ESP must share the LAN.
#define AQUATRACK_WIFI_SSID "YOUR_WIFI_NAME"
#define AQUATRACK_WIFI_PASSWORD "YOUR_WIFI_PASSWORD"
#define AQUATRACK_API_URL "http://192.168.1.77:8000/api/v1/readings"
#define AQUATRACK_DEVICE_ID "AQUATRACK-ESP32-001"
// Settings > ESP32 devices > New token. Device ID must match that device.
#define AQUATRACK_DEVICE_TOKEN "PASTE_DEVICE_TOKEN_HERE"

// Replace with module-side mV measured in the two calibration buffers.
#define AQUATRACK_CAL_PH_A 6.86f
#define AQUATRACK_CAL_MV_A 2500.0f
#define AQUATRACK_CAL_PH_B 4.01f
#define AQUATRACK_CAL_MV_B 3000.0f
// Optional measured alkaline reference. A must be between B and C in pH.
#define AQUATRACK_CAL_THREE_POINT false
#define AQUATRACK_CAL_PH_C 9.18f
#define AQUATRACK_CAL_MV_C 0.0f // replace with measured mV before enabling three-point mode
// Set true ONLY after entering measured calibration values above.
#define AQUATRACK_CALIBRATED false
