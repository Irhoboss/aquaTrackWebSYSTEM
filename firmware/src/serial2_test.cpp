#include <Arduino.h>

void setup() {
  Serial2.begin(9600, SERIAL_8N1, -1, 17);
}

void loop() {
  Serial2.println("7.00");
  delay(1000);
}
