"""Forward real AquaTrack USB reports to the existing authenticated Laravel API."""
import argparse
from datetime import datetime, timezone
import json
from pathlib import Path
import re
import sqlite3
import time
import urllib.error
import urllib.request

import serial

ROOT = Path(__file__).resolve().parents[2]
PREFIX = b'AQUATRACK_READING '


def credentials(path):
    text = Path(path).read_text(encoding='utf-8-sig')
    values = []
    for name in ('AQUATRACK_DEVICE_ID', 'AQUATRACK_DEVICE_TOKEN'):
        match = re.search(r'^#define\s+' + name + r'\s+("[^"\r\n]*")', text, re.M)
        if not match:
            raise ValueError(f'Missing {name} in local config.')
        value = json.loads(match[1])
        if not value or value == 'PASTE_DEVICE_TOKEN_HERE':
            raise ValueError(f'Configure {name} first.')
        values.append(value)
    return values


def open_queue(path):
    Path(path).parent.mkdir(parents=True, exist_ok=True)
    db = sqlite3.connect(path)
    db.execute('''CREATE TABLE IF NOT EXISTS reports (
        id INTEGER PRIMARY KEY, device TEXT NOT NULL, measured_at TEXT NOT NULL,
        payload TEXT NOT NULL, state TEXT NOT NULL DEFAULT 'pending',
        UNIQUE(device, measured_at))''')
    db.commit()
    return db


def enqueue(db, line, device_id, now=None):
    if not line.startswith(PREFIX):
        return False
    try:
        sample = json.loads(line[len(PREFIX):])
    except (ValueError, UnicodeError):
        return False
    if not isinstance(sample, dict) or sample.get('device_id') != device_id:
        return False
    # Without a board NTP clock, timestamp once at USB receipt, never at each retry.
    sample.setdefault('measured_at', (now or datetime.now(timezone.utc)).isoformat(timespec='seconds'))
    try:
        payload = json.dumps(sample, allow_nan=False, separators=(',', ':'))
        with db:
            cursor = db.execute(
                'INSERT OR IGNORE INTO reports(device, measured_at, payload) VALUES (?, ?, ?)',
                (device_id, sample['measured_at'], payload),
            )
        return cursor.rowcount == 1
    except (ValueError, sqlite3.IntegrityError):
        return False


def deliver_one(db, api_url, token, send=urllib.request.urlopen):
    row = db.execute("SELECT id, payload FROM reports WHERE state='pending' ORDER BY id LIMIT 1").fetchone()
    if not row:
        return 1
    request = urllib.request.Request(api_url, data=row[1].encode('utf-8'), headers={
        'Content-Type': 'application/json', 'Accept': 'application/json',
        'Authorization': 'Bearer ' + token,
    }, method='POST')
    try:
        with send(request, timeout=10) as response:
            code = response.status
            # Do not treat redirects/HTML login pages as accepted sensor reports.
            body = json.loads(response.read())
            if code not in (200, 201) or not isinstance(body, dict) or body.get('success') is not True:
                print('API did not confirm the report; kept in local queue.', flush=True)
                return 15
            with db:
                db.execute("UPDATE reports SET state='accepted' WHERE id=?", (row[0],))
            data = body.get('data')
            status = data.get('status') if isinstance(data, dict) else 'unknown'
            print(f'HTTP {code}: report {row[0]} accepted, sensor status={status}.', flush=True)
            return 1  # Drain backlog faster than the live two-second sampling interval.
    except urllib.error.HTTPError as error:
        if error.code == 422:
            with db:
                db.execute("UPDATE reports SET state='rejected' WHERE id=?", (row[0],))
            print(f'HTTP 422: report {row[0]} retained locally as rejected; check calibration/payload/time.', flush=True)
            return 1
        print(f'HTTP {error.code}: report retained in queue; check API/device token if 401/403.', flush=True)
        return 60 if error.code == 429 else 15
    except (urllib.error.URLError, OSError, ValueError):
        print('API unavailable or invalid response; report retained in local queue.', flush=True)
        return 15


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--port', default='COM5')
    parser.add_argument('--baud', default=115200, type=int)
    parser.add_argument('--api-url', default='http://127.0.0.1:8002/api/v1/readings')
    parser.add_argument('--config', type=Path, default=ROOT / 'firmware/config.local.h')
    parser.add_argument('--database', type=Path, default=ROOT / '.tools/esp-bridge.sqlite')
    args = parser.parse_args()
    device_id, _ = credentials(args.config)
    db = open_queue(args.database)
    port = None
    next_connect = next_send = 0
    print(f'USB bridge: {args.port} -> {args.api_url}; device={device_id}.', flush=True)
    try:
        while True:
            if port is None and time.monotonic() >= next_connect:
                try:
                    port = serial.Serial()
                    port.port, port.baudrate, port.timeout = args.port, args.baud, 0.5
                    port.dtr = port.rts = False
                    port.open()
                    print(f'Listening on {args.port}. Keep other serial monitors closed.', flush=True)
                except (serial.SerialException, OSError):
                    if port:
                        port.close()
                    port = None
                    next_connect = time.monotonic() + 5
                    print(f'{args.port} unavailable/busy; waiting for the ESP USB connection.', flush=True)
            if port is not None:
                try:
                    line = port.readline(4096)
                    if line.startswith((b'ADC pin: ', b'Calibration required:', b'Sensor status: ', b'LED test: ', b'TFT: ', b'UNO display: ')):
                        print('ESP: ' + line.decode('utf-8', errors='replace').strip(), flush=True)
                    if enqueue(db, line, device_id):
                        print('Received sensor report over USB; saved to local queue.', flush=True)
                except (serial.SerialException, OSError):
                    port.close()
                    port = None
                    next_connect = time.monotonic() + 5
                    print('USB disconnected; queued reports are retained.', flush=True)
            else:
                time.sleep(0.5)
            if time.monotonic() >= next_send:
                current_device, token = credentials(args.config)
                if current_device != device_id:
                    raise ValueError('Device ID changed; restart the USB bridge.')
                next_send = time.monotonic() + deliver_one(db, args.api_url, token)
    except KeyboardInterrupt:
        print('USB bridge stopped; queue saved.', flush=True)
    finally:
        if port is not None:
            port.close()
        db.close()


if __name__ == '__main__':
    main()
