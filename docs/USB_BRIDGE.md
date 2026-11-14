# ESP32 connected to AquaTrack over USB

The active transport is **ESP32 → USB/COM5 → Python bridge → Laravel API → pH monitoring**. The PLDT connection and hotspot are not needed for this transport. Keep the USB data cable connected and the PC awake.

Open `http://127.0.0.1:8002/monitoring` on this PC and sign in with the administrator account. Port **8001 belongs to a different system**; AquaTrack and its bridge use **8002**. The page polls every second, while the ESP sends a fresh measurement every ten seconds. Under normal local conditions a measurement appears within about 1�6 seconds. The live indicator shows measurement age and warns after 30 seconds without a fresh report; it also reports connection failures. During calibration, watch **Probe signal (mV)** and the latest report time; the pH value and chart remain empty until calibrated, valid pH measurements arrive.

Hardware verification succeeded: the real ESP report returned HTTP 201, the backend recorded firmware `1.2.0-usb`, and the device's `last_seen_at` updated through the bridge. The first report had `sensor_status: disconnected`, `ph_value: null`, and derived module voltage 5258 mV, so the backend correctly classified it as `sensor_error`. Connection is working; wiring/signal conditioning and calibration still need attention before valid pH measurements.

`firmware/config.local.h` has `AQUATRACK_USE_WIFI false`. The installed firmware emits one `AQUATRACK_READING {JSON}` line immediately after boot and every ten seconds. It does not attempt Wi-Fi. The bridge reads the device ID/token from this ignored local header and attaches the existing Bearer authentication when sending to the API; the token is never printed on serial or in logs.

## Start after a PC restart

From `C:\xampp\htdocs\aquaTrackWebSYSTEM`, keep these two terminals open:

```powershell
# Terminal 1: local Laravel server
& 'C:\xampp\php\php.exe' artisan serve --host=127.0.0.1 --port=8002
```

```powershell
# Terminal 2: USB bridge
powershell -ExecutionPolicy Bypass -File .\firmware\start-usb-bridge.ps1
```

If the existing server is already running on port 8002, reuse it and start only the bridge. During setup, the bridge was started as a hidden process; its output is in `.tools/esp-usb-bridge.out.log`, errors in `.tools/esp-usb-bridge.err.log`, and launcher PID in `.tools/esp-usb-bridge.pid`. Run one bridge only. Do not open PlatformIO/Arduino/Thonny serial monitors at the same time.

Success in the bridge log is **`HTTP 201: ... accepted`** (or HTTP 200 for an accepted duplicate). Verify Settings > ESP32 devices shows the device reporting, firmware `1.2.0-usb`, and pH monitoring shows its latest report. The API sees the bridge's PC address (`127.0.0.1`) rather than an ESP Wi-Fi address.

## Reports and recovery

- Reports are measurements from the ESP, not simulated pH. Without calibration or a valid sensor signal, pH remains null and the backend records a sensor error.
- With no board NTP clock in USB mode, the bridge timestamps a report once at receipt using the PC's UTC time. Retrying keeps that timestamp so the API can deduplicate.
- Incoming reports are stored in `.tools/esp-bridge.sqlite`. Network/API failures keep reports pending across bridge restarts. HTTP 401/403 requires fixing the device token/ID; HTTP 429 backs off; HTTP 422 retains the invalid report locally with `rejected` state. Old timestamps are still subject to the API's seven-day limit.
- The bridge retries reconnecting after USB is unplugged. Reports made while the PC/bridge is off or the USB cable is unplugged cannot be recovered by this transport.
- Stop the bridge with Ctrl+C before uploading firmware or opening another serial monitor. For the setup's hidden background process, identify its process tree from `.tools/esp-usb-bridge.pid` in Task Manager and stop that bridge before uploading. Reopen it afterward.

## Build and upload

With the bridge stopped, run from the `firmware` folder:

```powershell
powershell -ExecutionPolicy Bypass -File .\pio.ps1 run --target upload
```

COM5 is the identified ESP32-D0WD-V3. If Windows assigns another port, update `platformio.ini` and pass `-Port COMx` to `start-usb-bridge.ps1`.

The project-local Python already has pyserial. For another PC, install Python and `firmware/bridge/requirements.txt`, then invoke `firmware/bridge/usb_bridge.py` with that interpreter. Queue tests: `python -m unittest discover -s firmware/bridge -p test_usb_bridge.py -v`.

## Sensor setup

Follow `HARDWARE.md` for the PH-4502C voltage divider, common ground, and two-point buffer calibration. Do not set `AQUATRACK_CALIBRATED true` until measured buffer values are entered. A sensor error in the dashboard can coexist with a working USB connection; inspect the raw voltage and wiring instead of treating it as a valid pH reading.

## Live reporting

Firmware uses AQUATRACK_REPORT_INTERVAL_MS (default 10000 ms; minimum 2000 ms). USB delivery drains queued reports at up to one per second; the device API permits 120 requests/minute, including retries and heartbeat. Reports remain stored in history; at ten-second sampling this is about 8,640 reports per day per device. The probe itself needs time to settle after moving between liquids; faster updates do not establish calibration accuracy.
