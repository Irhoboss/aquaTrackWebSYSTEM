#pragma once
// Keep the independently compiled TFT_eSPI library on the same local pin map.
#if __has_include("config.local.h")
#include "config.local.h"
#else
#include "config.example.h"
#endif
#define USER_SETUP_LOADED
#define ST7735_DRIVER
#define ST7735_BLACKTAB
#define TFT_WIDTH 128
#define TFT_HEIGHT 160
#ifndef TFT_CS
#define TFT_CS AQUATRACK_TFT_CS
#endif
#ifndef TFT_DC
#define TFT_DC AQUATRACK_TFT_DC
#endif
#ifndef TFT_RST
#define TFT_RST AQUATRACK_TFT_RST
#endif
#ifndef TFT_MOSI
#define TFT_MOSI AQUATRACK_TFT_MOSI
#endif
#ifndef TFT_SCLK
#define TFT_SCLK AQUATRACK_TFT_SCK
#endif
#define TFT_MISO -1
#define SPI_FREQUENCY 1000000
#define LOAD_GLCD
