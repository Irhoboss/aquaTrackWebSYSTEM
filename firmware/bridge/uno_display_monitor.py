"""Read Uno USB diagnostics without changing/resetting the ESP32 UART sender."""
import argparse
import time

import serial


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--port', default='COM6')
    parser.add_argument('--seconds', type=float, default=22)
    args = parser.parse_args()
    if not 1 <= args.seconds <= 60:
        parser.error('--seconds must be between 1 and 60')
    port = serial.Serial()
    port.port, port.baudrate, port.timeout = args.port, 115200, 0.5
    port.dtr = port.rts = False
    frames = 0
    try:
        port.open()
        port.reset_input_buffer()  # Only observe new frames, not retained USB diagnostics.
        print(f'Listening to Uno {args.port} at 115200 baud.', flush=True)
        deadline = time.monotonic() + args.seconds
        while time.monotonic() < deadline:
            line = port.readline().decode('utf-8', errors='replace').strip()
            if line.startswith(('UNO_PH:', 'UNO_DISPLAY_')):
                print(line, flush=True)
                if line.startswith('UNO_PH:'):
                    frames += 1
        print(f'Uno accepted sensor frames observed: {frames}', flush=True)
    finally:
        port.close()


if __name__ == '__main__':
    main()
