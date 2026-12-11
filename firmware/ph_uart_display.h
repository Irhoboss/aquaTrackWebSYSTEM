#pragma once
#include "ph_display_protocol.h"
#ifndef AQUATRACK_UNO_DISPLAY_ENABLED
#define AQUATRACK_UNO_DISPLAY_ENABLED false
#endif
#ifndef AQUATRACK_UNO_DISPLAY_TX
#define AQUATRACK_UNO_DISPLAY_TX 17
#endif

inline void setupUnoDisplay() {
#if AQUATRACK_UNO_DISPLAY_ENABLED
  static_assert(AQUATRACK_UNO_DISPLAY_TX == 17, "Uno UART wiring currently uses GPIO17 TX");
  Serial2.begin(9600, SERIAL_8N1, -1, AQUATRACK_UNO_DISPLAY_TX);
  Serial.println("UNO display: UART TX17, 9600 baud; real pH reports only");
#endif
}

inline void sendUnoDisplay(float ph, int mv, PhLedStatus classification) {
#if AQUATRACK_UNO_DISPLAY_ENABLED
  Serial2.print("AQPH1,");
  if (classification == PhLedStatus::Fault) Serial2.print("--");
  else Serial2.print(ph, 2);
  Serial2.print(','); Serial2.print(phDisplayCode(classification));
  Serial2.print(','); Serial2.println(mv);
  Serial.printf("UNO display: sent %s (%d mV)\n", phDisplayCode(classification), mv);
#endif
}
