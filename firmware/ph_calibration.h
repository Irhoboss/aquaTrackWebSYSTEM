#pragma once
#include <math.h>

struct PhCalibrationPoint { float ph; float mv; };

constexpr bool phPointValid(PhCalibrationPoint p) {
  return __builtin_isfinite(p.ph) && __builtin_isfinite(p.mv)
    && p.ph >= 0.0f && p.ph <= 14.0f && p.mv >= 0.0f && p.mv <= 6000.0f;
}
constexpr bool phSpanValid(float a, float b) {
  return a - b > 1.0f || b - a > 1.0f;
}
// A is the middle buffer, B the acidic buffer, C the alkaline buffer.
// Accept either output-voltage direction, but reject duplicate/non-monotonic points.
constexpr bool phCalibrationValid(PhCalibrationPoint a, PhCalibrationPoint b,
                                   PhCalibrationPoint c, bool threePoints) {
  return phPointValid(a) && phPointValid(b) && a.ph != b.ph && phSpanValid(a.mv, b.mv)
    && (!threePoints || (phPointValid(c) && b.ph < a.ph && a.ph < c.ph
      && phSpanValid(a.mv, c.mv) && (b.mv - a.mv) * (a.mv - c.mv) > 0.0f));
}
constexpr float phInterpolate(float mv, PhCalibrationPoint a, PhCalibrationPoint b) {
  return a.ph + (b.ph - a.ph) * (mv - a.mv) / (b.mv - a.mv);
}
constexpr float phFromMv(float mv, PhCalibrationPoint a, PhCalibrationPoint b,
                          PhCalibrationPoint c, bool threePoints) {
  return !phCalibrationValid(a, b, c, threePoints) ? NAN
    : (!threePoints || (mv - a.mv) * (b.mv - a.mv) >= 0.0f
      ? phInterpolate(mv, a, b) : phInterpolate(mv, a, c));
}
