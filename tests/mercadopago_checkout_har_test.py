import importlib.util
import json
from pathlib import Path
import unittest


ROOT = Path(__file__).resolve().parents[1]
spec = importlib.util.spec_from_file_location('har', ROOT / 'utilidades/diagnosticar_checkout_har.py')
har = importlib.util.module_from_spec(spec)
spec.loader.exec_module(har)


class CheckoutHarTest(unittest.TestCase):
    def entry(self):
        return {'startedDateTime': '2026-11-24T15:00:00-03:00',
                'request': {'url': 'https://www.mercadopago.com.ar/checkout/v1/recover/error?code=NO_PUBLICAR', 'method': 'POST',
                            'headers': [{'name': 'Authorization', 'value': 'APP_USR-NO_PUBLICAR'}]},
                'response': {'status': 400, 'headers': [{'name': 'X-Request-Id', 'value': '11111111-1111-4111-8111-111111111111'},
                                                     {'name': 'Set-Cookie', 'value': 'SESION_PRIVADA'}],
                             'content': {'mimeType': 'application/json', 'text': json.dumps({'error': 'payment_creation_failed', 'access_token': 'TOKEN_PRIVADO'})}}}

    def test_only_uuid_trace_and_timezone_are_exported(self):
        report = har.analizar({'log': {'entries': [self.entry()]}})
        row = report['solicitudes'][0]
        self.assertEqual(row['x_request_id'], '11111111-1111-4111-8111-111111111111')
        self.assertEqual(row['fecha_inicio_utc'], '2026-11-24T18:00:00.000+00:00')
        self.assertEqual(row['codigos_conocidos'], ['payment_creation_failed'])
        text = json.dumps(report)
        for secret in ['NO_PUBLICAR', 'SESION_PRIVADA', 'TOKEN_PRIVADO', 'https://']:
            self.assertNotIn(secret, text)

    def test_ambiguous_headers_and_naive_dates_are_not_guessed(self):
        entry = self.entry()
        entry['startedDateTime'] = '2026-11-24T15:00:00'
        entry['response']['headers'].append({'name': 'x-request-id', 'value': '22222222-2222-4222-8222-222222222222'})
        row = har.analizar({'log': {'entries': [entry]}})['solicitudes'][0]
        self.assertIsNone(row['fecha_inicio_utc'])
        self.assertIsNone(row['x_request_id'])
        entry['response']['headers'] = [{'name': 'x-request-id', 'value': 'APP_USR-CREDENCIAL_PRIVADA'}]
        self.assertIsNone(har.analizar({'log': {'entries': [entry]}})['solicitudes'][0]['x_request_id'])


if __name__ == '__main__':
    unittest.main()
