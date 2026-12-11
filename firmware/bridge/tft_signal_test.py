"""Select one diagnostic output, observe transitions, then release it by default."""
import argparse
import time

import serial


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--port', default='COM5')
    parser.add_argument('--signal', required=True,
                        choices=['CS', 'RESET', 'A0', 'SDA', 'SCK', 'STATUS', 'STOP', 'HELP'])
    parser.add_argument('--seconds', type=float, default=6)
    parser.add_argument('--keep-running', action='store_true',
                        help='Leave selected output blinking until STOP or firmware timeout (180s)')
    args = parser.parse_args()
    if not 1 <= args.seconds <= 120:
        parser.error('--seconds must be between 1 and 120')
    port = serial.Serial()
    port.port, port.baudrate, port.timeout = args.port, 115200, 0.25
    port.dtr = port.rts = False
    identity = False
    try:
        port.open()
        port.reset_input_buffer()
        # Request a tagged identity before ever sending an output command.
        port.write(b'STATUS\n')
        deadline = time.monotonic() + 4
        while time.monotonic() < deadline:
            line = port.readline().decode('utf-8', errors='replace').strip()
            if line.startswith('TFT_DIAG:'):
                print(line, flush=True)
                identity = True
                break
        if not identity:
            raise RuntimeError('No TFT_DIAG response; diagnostic command was not sent')
        port.write((args.signal + '\n').encode('ascii'))
        deadline = time.monotonic() + args.seconds
        while time.monotonic() < deadline:
            line = port.readline().decode('utf-8', errors='replace').strip()
            if line.startswith('TFT_DIAG:'):
                print(line, flush=True)
    finally:
        if port.is_open:
            if identity and not args.keep_running:
                port.write(b'STOP\n')
                port.flush()
            port.close()


if __name__ == '__main__':
    main()
