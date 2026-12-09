"""Pruebas del exportador y la activación en una copia temporal, sin BD ni red."""
import json
from pathlib import Path
import shutil
import subprocess
import tempfile
import unittest


ROOT = Path(__file__).resolve().parents[1]


class DiagnosticoCliTest(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory(prefix='solidaria-mp-cli-')
        self.root = Path(self.tmp.name)
        for name in ['config/mercadopago.php', 'app/servicios/MercadoPagoDiagnostico.php', 'utilidades/exportar_diagnostico_mp.php']:
            target = self.root / name
            target.parent.mkdir(parents=True, exist_ok=True)
            shutil.copyfile(ROOT / name, target)
        (self.root / 'public_php').mkdir()
        (self.root / 'config/mercadopago.local.php').write_text("<?php return ['produccion'=>false, 'clave_cifrado'=>'clave-ficticia-para-pruebas', 'client_id'=>'123456789', 'client_secret'=>'secreto-ficticio'];")
        (self.root / 'config/mercadopago.prueba.local.php').write_text("<?php return ['modo_cobro'=>'prueba_oficial', 'prueba_access_cifrado'=>'cifrado-ficticio'];")

    def tearDown(self):
        self.tmp.cleanup()

    def php(self, code):
        return subprocess.run(['php', '-r', code], cwd=self.root, capture_output=True, text=True, check=True)

    def exporter(self, *args):
        return subprocess.run(['php', 'utilidades/exportar_diagnostico_mp.php', *args], cwd=self.root, capture_output=True, text=True)

    def activate(self, extra=''):
        (self.root / 'config/mercadopago.diagnostico.local.php').write_text("<?php return ['habilitado'=>true" + extra + '];')

    def config(self):
        return json.loads(self.php("require 'config/mercadopago.php'; $c=configuracionMercadoPago(); echo json_encode(['modo'=>$c['modo_cobro'],'registro'=>$c['diagnostico_http'],'secreto_intacto'=>$c['client_secret']==='secreto-ficticio','demo_intacta'=>$c['prueba_access_cifrado']==='cifrado-ficticio']);").stdout)

    def test_defaults_and_temporary_oauth_override(self):
        self.assertEqual(self.config(), dict(modo='prueba_oficial', registro=False, secreto_intacto=True, demo_intacta=True))
        self.activate()
        self.assertEqual(self.config()['modo'], 'prueba_oficial')
        self.activate(", 'usar_oauth'=>true, 'client_secret'=>'NO_REEMPLAZAR', 'prueba_access_cifrado'=>'NO_REEMPLAZAR'")
        self.assertEqual(self.config(), dict(modo='oauth', registro=True, secreto_intacto=True, demo_intacta=True))
        (self.root / 'config/mercadopago.diagnostico.local.php').unlink()
        self.assertEqual(self.config()['modo'], 'prueba_oficial')

    def test_production_is_rejected(self):
        self.activate(", 'usar_oauth'=>true")
        (self.root / 'config/mercadopago.local.php').write_text("<?php return ['produccion'=>true];")
        self.assertNotEqual(self.exporter('--preparar').returncode, 0)
        self.assertFalse((self.root / '.diagnosticos').exists())

    def test_preflight_export_filter_and_corruption(self):
        self.activate()
        result = self.exporter('--preparar')
        self.assertEqual(result.returncode, 0, result.stderr)
        self.assertIn('credencial directa', result.stdout)
        self.php("require 'app/servicios/MercadoPagoDiagnostico.php'; $d=new MercadoPagoDiagnostico(__DIR__.'/.diagnosticos/mercadopago','clave-ficticia-para-pruebas','123456789'); $d->registrar('POST','/oauth/token',['grant_type'=>'authorization_code'],null,null,201,'11111111-1111-4111-8111-111111111111',['user_id'=>'987654321','token_type'=>'Bearer','scope'=>'offline_access payments write','access_token'=>'APP_USR-NUNCA_PUBLICAR_FICTICIO'], 'respuesta');")
        result = self.exporter()
        self.assertEqual(result.returncode, 0, result.stderr)
        exported = json.loads(result.stdout)
        self.assertEqual(exported['eventos'][0]['http'], 201)
        self.assertEqual(exported['eventos'][0]['operacion'], 'oauth_authorization_code')
        self.assertNotIn('APP_USR-', result.stdout)
        self.assertNotIn('access_token', result.stdout)
        self.assertEqual(json.loads(self.exporter('--desde=2099-01-01T00:00:00Z').stdout)['eventos'], [])
        self.assertNotEqual(self.exporter('--desde=ayer').returncode, 0)
        log = self.root / '.diagnosticos/mercadopago/eventos.jsonl'
        with log.open('a') as file:
            file.write('{"access_token":"NO_MOSTRAR_FICTICIO"}\n')
        result = self.exporter()
        self.assertNotEqual(result.returncode, 0)
        self.assertNotIn('NO_MOSTRAR_FICTICIO', result.stdout + result.stderr)


if __name__ == '__main__':
    unittest.main()
