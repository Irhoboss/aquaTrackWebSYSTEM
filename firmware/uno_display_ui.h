#pragma once
// 160x128 landscape layout, classic GFX font. No RAM framebuffer on the Uno.
static const uint16_t UI_BG = 0x0843, UI_CARD = 0x1107, UI_BORDER = 0x21AA;
static const uint16_t UI_TEXT = 0xEF7E, UI_MUTED = 0x8C51;
static const uint16_t UI_MINT = 0x47D3, UI_AMBER = 0xFE49, UI_RED = 0xFAEB;
static const uint16_t UI_GREEN_BG = 0x11E6, UI_AMBER_BG = 0x2982, UI_RED_BG = 0x3005;
static char uiValue[8] = "", uiBadge[16] = "", uiLink[5] = "";
static char uiFooterLeft[24] = "", uiFooterRight[14] = "";
static uint16_t uiBadgeColor = 0, uiLinkColor = 0;
static bool uiFooterCentered = false;
static_assert(5 * 6 * 4 <= 140, "Largest pH value must fit its card");
static_assert((sizeof("SENSOR ERROR") - 1) * 6 * 2 <= 148, "Longest badge must fit");

void drawDisplayBase() {
  tft.fillScreen(UI_BG);
  tft.fillTriangle(9, 10, 12, 5, 15, 10, UI_MINT);
  tft.fillCircle(12, 12, 3, UI_MINT);
  tft.setTextColor(UI_TEXT);
  tft.setTextSize(1);
  tft.setCursor(22, 8);
  tft.print(F("AquaTrack"));
  tft.drawFastHLine(8, 20, 144, UI_BORDER);
  tft.fillRoundRect(6, 25, 148, 58, 8, UI_CARD);
  tft.drawRoundRect(6, 25, 148, 58, 8, UI_BORDER);
  tft.setTextColor(UI_MUTED);
  tft.setCursor(14, 31);
  tft.print(F("pH LEVEL"));
}

void drawDisplayValue(const char* value) {
  if (!strcmp(uiValue, value)) return;
  tft.fillRect(10, 42, 140, 34, UI_CARD);
  tft.setTextSize(4);
  tft.setTextColor(UI_TEXT);
  tft.setCursor((160 - static_cast<int>(strlen(value)) * 24) / 2, 43);
  tft.print(value);
  strcpy(uiValue, value);
}

void drawDisplayBadge(const char* label, uint16_t color, uint16_t background) {
  if (!strcmp(uiBadge, label) && uiBadgeColor == color) return;
  tft.fillRoundRect(6, 88, 148, 21, 6, background);
  tft.drawRoundRect(6, 88, 148, 21, 6, color);
  tft.setTextSize(2);
  tft.setTextColor(color);
  tft.setCursor((160 - static_cast<int>(strlen(label)) * 12) / 2, 91);
  tft.print(label);
  strcpy(uiBadge, label);
  uiBadgeColor = color;
}

void drawDisplayLink(const char* label, uint16_t color) {
  if (!strcmp(uiLink, label) && uiLinkColor == color) return;
  tft.fillRect(115, 4, 39, 14, UI_BG);
  tft.fillCircle(119, 11, 2, color);
  tft.setTextSize(1);
  tft.setTextColor(color);
  tft.setCursor(125, 7);
  tft.print(label);
  strcpy(uiLink, label);
  uiLinkColor = color;
}

void drawDisplayFooter(const char* left, const char* right, bool centered = false) {
  if (!strcmp(uiFooterLeft, left) && !strcmp(uiFooterRight, right)
      && centered == uiFooterCentered) return;
  tft.fillRect(6, 113, 148, 15, UI_BG);
  tft.setTextSize(1);
  tft.setTextColor(UI_MUTED);
  tft.setCursor(centered ? (160 - static_cast<int>(strlen(left)) * 6) / 2 : 8, 116);
  tft.print(left);
  if (!centered) {
    tft.setCursor(152 - static_cast<int>(strlen(right)) * 6, 116);
    tft.print(right);
  }
  strcpy(uiFooterLeft, left);
  strcpy(uiFooterRight, right);
  uiFooterCentered = centered;
}

void showState(const char* label, uint16_t color) {
  const bool waiting = !strcmp(label, "WAITING ESP");
  const bool offline = !strcmp(label, "NO ESP DATA");
  drawDisplayValue("--.--");
  drawDisplayBadge(label, color, waiting ? UI_CARD : offline ? UI_AMBER_BG : UI_RED_BG);
  drawDisplayLink(waiting ? "WAIT" : offline ? "OFF" : "ERR", color);
  drawDisplayFooter(waiting ? "Waiting for ESP32" : offline ? "Check UART link"
    : "Check UART data", "", true);
}

void showFrame(const PhDisplayFrame& frame) {
  const bool valid = frame.classification != PhLedStatus::Fault;
  const bool high = frame.classification == PhLedStatus::High;
  const bool low = frame.classification == PhLedStatus::Low;
  const uint16_t color = !valid || high ? UI_RED : low ? UI_AMBER : UI_MINT;
  const uint16_t background = !valid || high ? UI_RED_BG : low ? UI_AMBER_BG : UI_GREEN_BG;
  const char* label = !valid ? "SENSOR ERROR" : high ? "HIGH pH" : low ? "LOW pH" : "NORMAL";
  char value[8] = "--.--", signal[14];
  if (valid) dtostrf(frame.ph, 1, 2, value);
  snprintf(signal, sizeof(signal), "%umV", frame.mv);
  drawDisplayValue(value);
  drawDisplayBadge(label, color, background);
  drawDisplayLink("LIVE", UI_MINT);
  drawDisplayFooter(valid ? "10s update" : "Check probe", signal);
  Serial.print(F("UNO_PH: ph=")); Serial.print(valid ? value : "--");
  Serial.print(F(" classification=")); Serial.print(phDisplayCode(frame.classification));
  Serial.print(F(" signal_mv=")); Serial.println(frame.mv);
}
