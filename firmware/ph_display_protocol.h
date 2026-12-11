#pragma once
#include <stdlib.h>
#include <string.h>
#include "ph_led_status.h"

// AQPH1,<pH or -->,<NORMAL|LOW|HIGH|SENSOR_ERROR>,<module mV>\n
struct PhDisplayFrame {
  float ph;
  unsigned int mv;
  PhLedStatus classification;
};

inline const char* phDisplayCode(PhLedStatus status) {
  switch (status) {
    case PhLedStatus::Normal: return "NORMAL";
    case PhLedStatus::Low: return "LOW";
    case PhLedStatus::High: return "HIGH";
    default: return "SENSOR_ERROR";
  }
}

inline bool decodePhDisplayFrame(char* line, PhDisplayFrame& output) {
  char* fields[4] = {line, nullptr, nullptr, nullptr};
  for (unsigned i = 1; i < 4; ++i) {
    char* comma = strchr(fields[i - 1], ',');
    if (!comma) return false;
    *comma = '\0';
    fields[i] = comma + 1;
  }
  if (strchr(fields[3], ',') || strcmp(fields[0], "AQPH1")) return false;
  PhLedStatus status;
  if (!strcmp(fields[2], "NORMAL")) status = PhLedStatus::Normal;
  else if (!strcmp(fields[2], "LOW")) status = PhLedStatus::Low;
  else if (!strcmp(fields[2], "HIGH")) status = PhLedStatus::High;
  else if (!strcmp(fields[2], "SENSOR_ERROR")) status = PhLedStatus::Fault;
  else return false;
  char* end = nullptr;
  const long mv = strtol(fields[3], &end, 10);
  if (end == fields[3] || *end || mv < 0 || mv > 10000) return false;
  float ph = NAN;
  if (status == PhLedStatus::Fault) {
    if (strcmp(fields[1], "--")) return false;
  } else {
    ph = strtod(fields[1], &end);
    if (end == fields[1] || *end || !isfinite(ph) || ph < 0 || ph > 14) return false;
  }
  output = {ph, static_cast<unsigned int>(mv), status};
  return true;
}
