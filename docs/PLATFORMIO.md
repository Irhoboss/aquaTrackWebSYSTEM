# Connect the ESP32 using PlatformIO

**Current transport:** USB serial bridge with `AQUATRACK_USE_WIFI false`. Use [USB_BRIDGE.md](USB_BRIDGE.md) for the active setup. The Wi-Fi steps below are optional and are not needed to send reports over USB.

## Project and hardware

Open `C:\xampp\htdocs\aquaTrackWebSYSTEM\firmware` using PlatformIO > Open Project in VS Code. The checked-in `platformio.ini` targets the classic ESP32 DevKit / ESP32-WROOM-32 (`esp32dev`) with the Arduino framework. Confirm the board before uploading; ESP8266, C3 and S3 boards require different settings and pins.

The firmware reads the PH-4502C on GPIO34. Follow [HARDWARE.md](HARDWARE.md), including the voltage divider and common ground, before powering the circuit. Do not connect a 5 V analog output directly to GPIO34.

Read-only chip identification on COM5 confirmed **ESP32-D0WD-V3 revision 3.1**. No flash firmware was overwritten during identification.

PlatformIO board reference: https://docs.platformio.org/en/stable/boards/espressif32/esp32dev.html

## Local configuration

During this machine's setup, device `AQUATRACK-ESP32-PLATFORMIO` was registered and its token saved directly in the ignored `config.local.h`. Existing devices/tokens were left unchanged. Fill in Wi-Fi credentials in that file; there is no need to issue another token for this new device.

Copy `firmware/config.example.h` to `firmware/config.local.h` if the latter does not exist. Edit only the local file for credentials; Git ignores it and build artifacts.

- `AQUATRACK_WIFI_SSID` and `AQUATRACK_WIFI_PASSWORD`: the 2.4 GHz network shared by ESP and PC.
- `AQUATRACK_API_URL`: `http://<PC-LAN-IP>:8000/api/v1/readings`. Run `ipconfig` to check the IP; the PC was `192.168.1.77` during setup. This address can change.
- `AQUATRACK_DEVICE_ID`: exact device ID in AquaTrack > Settings > ESP32 devices.
- `AQUATRACK_DEVICE_TOKEN`: that device's token. Register a new device or use New token if the original token is unavailable. Regenerating invalidates the previous token.

The firmware stops with a configuration message if SSID/token are still placeholders. Do not use the obsolete `/api/readings`, `X-Device-Key`, or `ph` field: the active API uses `/api/v1/readings`, Bearer authentication, and `ph_value`.

## Start the backend for LAN access

From the system's root folder, run in a terminal and keep it open:

```powershell
& 'C:\xampp\php\php.exe' artisan serve --host=0.0.0.0 --port=8000
```

If a server already occupies port 8000 on `127.0.0.1`, stop that terminal's server with Ctrl+C and restart with the command above. Alternatively start on port 8002 and change `AQUATRACK_API_URL` to match. A loopback-only server cannot be reached by the ESP.

The active USB setup uses a server at **http://127.0.0.1:8002** and the bridge posts to `http://127.0.0.1:8002/api/v1/readings`. Port 8001 belongs to another system. The current server is local to this PC; the LAN steps above apply only to an optional direct Wi-Fi setup. For the active USB setup, follow USB_BRIDGE.md after a PC restart. No PLDT connection changes are required.

Open `http://<PC-LAN-IP>:8000/up` from another device on the same Wi-Fi to check LAN reachability. If blocked, check Windows Firewall's private-network permission for PHP and router client isolation. Allow only the network/port actually used.

## Build, upload, verify

The setup also installed a project-local PlatformIO Core under ignored `.tools`. From the `firmware` folder, `powershell -ExecutionPolicy Bypass -File .\pio.ps1 run` uses this Core and its downloaded packages. The same launcher accepts `device list`, `run --target upload --upload-port COM5`, and `device monitor --port COM5 --baud 115200` as arguments. The normal `pio` commands below work in a configured PlatformIO terminal.

1. In the PlatformIO terminal inside `firmware`, run `pio run` (or click Build). Initial build downloads the ESP32 platform/toolchain.
2. Connect the ESP with a data USB cable. Run `pio device list`. During setup, the CP210x USB bridge appeared on **COM5**; COM3 and COM4 were Bluetooth ports. Recheck after reconnecting.
3. Once the ESP model and port are confirmed, run `pio run --target upload --upload-port COM5`.
4. Run `pio device monitor --port COM5 --baud 115200`. Close other serial monitors before upload/monitor.
5. Look for `Wi-Fi OK` and `POST -> HTTP 201` with `Reading stored.`. The firmware reports immediately, then every ten seconds. Check AquaTrack > pH monitoring and Settings > ESP32 devices for last seen and firmware 1.1.0.

Before calibration, connection can still be verified: raw module mV is sent with `ph_value: null` and `sensor_status: error`. This intentionally appears as a sensor error. Use fresh calibration buffers as described in HARDWARE.md, enter both measured module-side voltages in `config.local.h`, then set `AQUATRACK_CALIBRATED true`, rebuild and upload to enable pH readings.

HTTP diagnostics: 401 = inactive/incorrect token; 403 = token/device ID mismatch; 404 = wrong API URL; 422 = invalid payload/time; 429 = rate limit; negative HTTP code = network/connection failure. HTTP 200 is an accepted duplicate. Queued samples require synchronized time, are held in RAM only, and are lost on power loss.

The backend reporting-interval setting is guidance only for this firmware; change `SEND_INTERVAL_MS` in the sketch if needed. Keep it at 60 seconds while validating the connection.
