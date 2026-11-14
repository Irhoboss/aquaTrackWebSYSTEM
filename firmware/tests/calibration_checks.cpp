#include "../ph_calibration.h"
constexpr PhCalibrationPoint a{6.86f, 3742.0f}, b{4.01f, 4207.0f}, c{9.18f, 3388.0f};
constexpr bool close(float x, float y) { return x-y < .001f && y-x < .001f; }
static_assert(phCalibrationValid(a,b,c,true), "Measured reference points must validate");
static_assert(close(phFromMv(3742,a,b,c,true),6.86f), "Middle anchor");
static_assert(close(phFromMv(4207,a,b,c,true),4.01f), "Acid anchor");
static_assert(close(phFromMv(3388,a,b,c,true),9.18f), "Alkaline anchor");
static_assert(close(phFromMv((3742+4207)/2.0f,a,b,c,true),(6.86f+4.01f)/2), "Acid interpolation");
static_assert(close(phFromMv((3742+3388)/2.0f,a,b,c,true),(6.86f+9.18f)/2), "Alkaline interpolation");
static_assert(!phCalibrationValid(a,{4.01f,3742},c,true), "Reject equal mV");
static_assert(!phCalibrationValid(a,b,{9.18f,4300},true), "Reject reversed third point");
static_assert(!phCalibrationValid(a,b,{9.18f,NAN},true), "Reject nonfinite third point");
static_assert(phCalibrationValid(a,b,{0,0},false), "Keep two-point configurations working");
static_assert(close(phFromMv(4207,a,b,{0,0},false),4.01f), "Two-point conversion");
static_assert(phCalibrationValid({6.86f,2000},{4.01f,1500},{9.18f,2400},true), "Allow opposite sensor direction");
