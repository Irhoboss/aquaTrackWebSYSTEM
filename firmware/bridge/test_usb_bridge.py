from datetime import datetime, timedelta, timezone
import json
from pathlib import Path
import tempfile
import unittest
from unittest.mock import Mock
import urllib.error

from usb_bridge import deliver_one, enqueue, open_queue


class Response:
    status = 201

    def __enter__(self):
        return self

    def __exit__(self, *args):
        pass

    def read(self):
        return b'{"success":true,"data":{"status":"sensor_error"}}'


class UsbBridgeTests(unittest.TestCase):
    def setUp(self):
        temp = tempfile.TemporaryDirectory()
        self.addCleanup(temp.cleanup)
        self.path = Path(temp.name) / 'queue.sqlite'
        self.db = open_queue(self.path)
        self.addCleanup(lambda: self.db.close())
        self.time = datetime(2026, 11, 12, tzinfo=timezone.utc)
        self.line = b'AQUATRACK_READING ' + json.dumps({
            'device_id': 'ESP-USB', 'ph_value': None, 'temperature': None,
            'raw_voltage_mv': 5258, 'sensor_status': 'disconnected', 'firmware': '1.2.0-usb',
        }).encode()

    def test_accepts_only_matching_device_reports_and_deduplicates_usb_receipts(self):
        self.assertFalse(enqueue(self.db, b'Sensor status: error', 'ESP-USB', self.time))
        self.assertFalse(enqueue(self.db, self.line, 'OTHER-ESP', self.time))
        self.assertFalse(enqueue(self.db, b'AQUATRACK_READING invalid JSON', 'ESP-USB', self.time))
        self.assertTrue(enqueue(self.db, self.line, 'ESP-USB', self.time))
        self.assertFalse(enqueue(self.db, self.line, 'ESP-USB', self.time))
        self.assertEqual(self.db.execute('SELECT count(*) FROM reports').fetchone()[0], 1)

    def test_network_failure_survives_restart_and_retry_preserves_timestamp_and_null_ph(self):
        enqueue(self.db, self.line, 'ESP-USB', self.time)
        send = Mock(side_effect=[urllib.error.URLError('offline'), Response()])
        deliver_one(self.db, 'http://localhost/api/v1/readings', 'test-token', send)
        first_payload = send.call_args.args[0].data
        self.db.close()
        self.db = open_queue(self.path)
        self.assertEqual(self.db.execute('SELECT state FROM reports').fetchone()[0], 'pending')
        deliver_one(self.db, 'http://localhost/api/v1/readings', 'test-token', send)
        self.assertEqual(send.call_args.args[0].data, first_payload)
        sample = json.loads(first_payload)
        self.assertEqual(sample['measured_at'], '2026-11-12T00:00:00+00:00')
        self.assertIsNone(sample['ph_value'])
        self.assertEqual(sample['sensor_status'], 'disconnected')
        self.assertEqual(send.call_args.args[0].get_header('Authorization'), 'Bearer test-token')
        self.assertEqual(self.db.execute('SELECT state FROM reports').fetchone()[0], 'accepted')

    def test_auth_or_rate_limit_keeps_reading_pending_and_invalid_payload_is_retained(self):
        enqueue(self.db, self.line, 'ESP-USB', self.time)
        for code in (401, 403, 429):
            send = Mock(side_effect=urllib.error.HTTPError('http://localhost', code, 'error', {}, None))
            delay = deliver_one(self.db, 'http://localhost/api/v1/readings', 'test-token', send)
            self.assertGreaterEqual(delay, 15)
            self.assertEqual(self.db.execute('SELECT state FROM reports').fetchone()[0], 'pending')
        send = Mock(side_effect=urllib.error.HTTPError('http://localhost', 422, 'invalid', {}, None))
        deliver_one(self.db, 'http://localhost/api/v1/readings', 'test-token', send)
        self.assertEqual(self.db.execute('SELECT state FROM reports').fetchone()[0], 'rejected')

    def test_two_second_reports_can_drain_without_accumulating_backlog(self):
        for index in range(30):
            self.assertTrue(enqueue(self.db, self.line, 'ESP-USB', self.time + timedelta(seconds=index * 2)))
        send = Mock(side_effect=lambda *args, **kwargs: Response())
        for _ in range(30):
            # Delivery must be faster than the sampling interval to catch up after an outage.
            self.assertLess(deliver_one(self.db, 'http://localhost/api/v1/readings', 'test-token', send), 2)
        self.assertEqual(self.db.execute("SELECT count(*) FROM reports WHERE state='pending'").fetchone()[0], 0)
        self.assertEqual(self.db.execute("SELECT count(*) FROM reports WHERE state='accepted'").fetchone()[0], 30)


if __name__ == '__main__':
    unittest.main()
