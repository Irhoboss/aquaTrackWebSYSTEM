#pragma once
#include <math.h>

enum class PhLedStatus { Normal, Low, High, Fault };

inline PhLedStatus phLedStatus(float ph, bool sensorOk, float minimum, float maximum) {
  if (!sensorOk || !isfinite(ph) || ph < 0.0f || ph > 14.0f) return PhLedStatus::Fault;
  if (ph < minimum) return PhLedStatus::Low;
  if (ph > maximum) return PhLedStatus::High;
  return PhLedStatus::Normal;
}
