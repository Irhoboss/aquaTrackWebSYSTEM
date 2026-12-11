# Local pH screen

The 1.8-inch 128x160 SPI screen is configured with the TFT_eSPI ST7735 driver. The picture identifies its interface and resolution, not the controller marking; confirm the panel variant visually after upload.

| TFT label | ESP32 connection |
| --- | --- |
| VCC | 3V3 |
| GND | GND |
| CS | P32 |
| RESET | P22 |
| A0 (DC) | P12 |
| SDA (SPI MOSI, not I2C) | P23 |
| SCK | P18 |
| LED | 3V3 through the separate 100-ohm backlight resistor in the wiring diagram |

VCC connects directly to the shared 3V3 node; only the LED backlight branch passes through its resistor. SD-card pins are unused. Disconnect USB before wiring. Keep the pH module supply, divider and LED indicator pins as already configured.

Enable `AQUATRACK_TFT_ENABLED` in ignored `firmware/config.local.h`. The example config leaves it disabled. PlatformIO installs TFT_eSPI from `platformio.ini` and force-includes `tft_setup.h` when compiling the library and sketch. Arduino IDE builds need the same TFT_eSPI setup; they do not automatically use PlatformIO build flags.

The current diagnostic uses the ST7735 black-tab profile in `tft_setup.h`. `AQUATRACK_TFT_ROTATION` is 0-3 (1 is landscape). The earlier tab/profile-test settings no longer select profiles in this backend.

The screen shows the same smoothed pH used for USB/API reporting and LEDs. It updates when a new sample is taken (currently every 10 seconds), with the configured range status and raw module-side mV. Invalid samples show `--.--` and `SENSOR ERROR`, never a previous pH value presented as current. Local display operation does not require the PC bridge, but recording readings in the system still does.

The display now uses hardware SPI at 1 MHz during initialization and drawing, with MISO disabled for this write-only display. At boot it fills the screen red, green, then blue before drawing the pH view. No synthetic pH reports are sent. This replaces the earlier software SPI and four-profile diagnostic after those produced no readable screen. Serial startup messages confirm commands were issued, not that the panel received them.

The user confirmed the current wiring on December 8: CS=P32 and A0/DC=P12. The earlier firmware used P21/P19, which did not match those connections. Local config now uses the confirmed pins and prints the effective pin map at boot. Visual confirmation is still required after upload.
`pio_tft_setup.py` passes the configured GPIO numbers as compiler definitions so a pin-map change also rebuilds the cached display library. The boot log reads back the library settings with `getSetup()` rather than merely printing sketch macros.

## Temporary LED signal diagnostic

Normal `esp32dev` builds exclude `src/tft_signal_test.cpp`. The separate `tft_signal_test` environment compiles only that source, with no display initialization, pH measurements or API reports. Stop the USB bridge and other serial monitors before uploading it:

```powershell
powershell -ExecutionPolicy Bypass -File firmware/pio.ps1 run -e tft_signal_test --target upload
.tools/pio/Scripts/python.exe firmware/bridge/tft_signal_test.py --signal CS --seconds 6 --keep-running
```

Commands are `CS`, `RESET`, `A0`, `SDA`, `SCK`, `STATUS`, `STOP`, `HELP`. Only the selected signal becomes OUTPUT and alternates HIGH/LOW every two seconds; other signal pins remain INPUT. Boot starts STOPPED. STOP, invalid/overlong commands and the 180-second selection timeout release the output to INPUT. The serial helper defaults to STOP on exit; `--keep-running` leaves a selected output active until STOP or the firmware timeout. Opening the helper does not intentionally reset the board. It checks the `TFT_DIAG:` response before sending output commands.

Use an LED in series with 330 ohms, cathode to common ESP GND. First verify that this probe lights from 3V3. Then test CS, RESET, A0, SDA and SCK in order at their TFT-side breadboard nodes, avoiding VCC/LED pins and shorts between adjacent contacts. Disconnect USB while arranging wires; reconnecting starts STOPPED, so reselect the signal afterward. Record the observed result for each side. Blinking at the ESP side but not the TFT side points to the intervening connection; passing these slow tests does not prove SPI integrity or a healthy TFT controller.

After removing the LED probe, restore with `firmware/pio.ps1 run -e esp32dev --target upload` and restart the normal USB bridge to port 8002. Observe the RGB boot test and actual pH/status text. The web system may show the device offline while this diagnostic runs. Calibration and the normal ten-second measurement interval are unchanged.

## Live ESP32-to-Uno display

The normal esp32dev firmware measures calibrated pH and, when AQUATRACK_UNO_DISPLAY_ENABLED is true, sends the same sample and LED classification from GPIO17 at 9600 baud. The local configuration enables this output and disables the direct ESP32 SPI display; the TFT is now driven by the Uno. Calibration and the ten-second sample interval are preserved.

The uno_serial_test environment now builds the live receiver (the existing environment name is retained). Wire ESP32 GPIO17 to Uno D2 and share GND; leave Uno D3 unwired. TFT pins are CS=D10, A0/DC=D9, RESET=D8, SDA/MOSI=D11 and SCK=D13, through the user-confirmed 5V-to-3.3V signal conversion. Power/backlight wiring remains separate from signal conversion.

UART frames are newline terminated: `AQPH1,<pH or -->,<NORMAL|LOW|HIGH|SENSOR_ERROR>,<module mV>`. The Uno rejects legacy bare values such as `7.00`, malformed/overlong frames, nonfinite or out-of-range pH and invalid status tokens. Invalid sensor reports show no numeric pH; UART failures show DATA ERROR, and thirty seconds without a valid frame shows NO ESP DATA. A fresh frame restores the live view. The Uno USB log at 115200 baud reports each accepted frame as `UNO_PH` for end-to-end verification. Read it with `firmware/bridge/uno_display_monitor.py --seconds 22` using the project Python, while no other Uno serial monitor is open.

Classification is calculated by the ESP32 using the same thresholds and validity as the LEDs: below 6.5 LOW pH, inclusive 6.5-8.5 NORMAL, above 8.5 HIGH pH, invalid SENSOR ERROR. These thresholds are configurable in the ESP32 local settings. The displayed pH is rounded to two decimals.

Upload esp32dev to COM5 and uno_serial_test to COM6. Resume the PC USB bridge on COM5 to store real reports on port 8002. Do not use the separate fixed-value serial2_test environment for normal operation; it remains only as the earlier user-requested UART test.

## Uno screen layout

The 160x128 landscape view uses a navy background, AquaTrack header with live/link indicator, a large centered pH value and a classification badge (mint normal, amber low, coral high/error). Waiting, invalid UART and stale-data states replace the numeric value with dashes. The footer shows the ten-second update interval and probe mV, or a short action hint. Drawing is limited to regions whose text/status changed to reduce flicker without allocating a framebuffer on the Uno.
