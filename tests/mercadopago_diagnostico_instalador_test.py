import importlib.util
import json
import os
from pathlib import Path
import tempfile
import unittest
from unittest.mock import patch


ROOT = Path(__file__).resolve().parents[1]
spec = importlib.util.spec_from_file_location('installer', ROOT / 'utilidades/instalar_diagnostico_mp.py')
installer = importlib.util.module_from_spec(spec)
spec.loader.exec_module(installer)


class InstallerTest(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory(prefix='solidaria-mp-installer-')
        self.folder = Path(self.tmp.name)
        self.package, self.target = self.folder / 'package', self.folder / 'target'
        self.target.mkdir()
        manifest = {'formato': 1, 'archivos': {}}
        for index, name in enumerate(installer.ARCHIVOS):
            source = self.package / 'archivos' / name
            source.parent.mkdir(parents=True, exist_ok=True)
            source.write_text('<?php // nuevo\n' if name.endswith('.php') else '# nuevo\n')
            before = None
            if index >= 4:
                target = self.target / name
                target.parent.mkdir(parents=True, exist_ok=True)
                target.write_text('original ' + name)
                before = installer.digest(target)
            manifest['archivos'][name] = {'antes': before, 'despues': installer.digest(source)}
        (self.package / 'manifest.json').write_text(json.dumps(manifest))
        self.private = self.target / 'config/mercadopago.local.php'
        self.private.write_text('configuracion privada ficticia sin cambios')

    def tearDown(self):
        self.tmp.cleanup()

    def backups(self, **kwargs):
        directory = self.folder / 'backup'
        directory.mkdir()
        return str(directory)

    def test_changed_server_or_activation_is_rejected_before_writing(self):
        file = self.target / 'app/servicios/MercadoPagoCliente.php'
        before = file.read_text()
        file.write_text('otra version')
        with self.assertRaisesRegex(ValueError, 'otra versión'):
            installer.planificar(self.package, self.target)
        file.write_text(before)
        activation = self.target / 'config/mercadopago.diagnostico.local.php'
        activation.write_text('ya existe')
        with self.assertRaisesRegex(ValueError, 'activación'):
            installer.planificar(self.package, self.target)
        self.assertFalse((self.target / installer.ARCHIVOS[0]).exists())

    def test_installs_once_without_touching_private_config_and_preserves_backup(self):
        previous = (self.target / 'config/mercadopago.php').read_bytes()
        with patch.object(installer.os, 'chown'), patch.object(installer.tempfile, 'mkdtemp', side_effect=self.backups):
            installer.instalar(self.package, self.target)
        self.assertEqual(installer.planificar(self.package, self.target), [])
        self.assertEqual(self.private.read_text(), 'configuracion privada ficticia sin cambios')
        self.assertTrue((self.target / '.gitignore').read_text().startswith('original .gitignore'))
        self.assertEqual((self.folder / 'backup/config/mercadopago.php').read_bytes(), previous)
        self.assertFalse((self.target / 'config/mercadopago.diagnostico.local.php').exists())
        self.assertEqual((self.target / '.diagnosticos/mercadopago').stat().st_mode & 0o777, 0o700)

    def test_partial_installation_rolls_back(self):
        calls = 0
        replace = os.replace
        def fail(source, target):
            nonlocal calls
            calls += 1
            if calls == 3:
                raise OSError('fallo simulado')
            return replace(source, target)
        before = {str(p.relative_to(self.target)): p.read_bytes() for p in self.target.rglob('*') if p.is_file()}
        with patch.object(installer.os, 'chown'), patch.object(installer.tempfile, 'mkdtemp', side_effect=self.backups), \
                patch.object(installer.os, 'replace', side_effect=fail):
            with self.assertRaises(OSError):
                installer.instalar(self.package, self.target)
        after = {str(p.relative_to(self.target)): p.read_bytes() for p in self.target.rglob('*') if p.is_file()}
        self.assertEqual(after, before)


if __name__ == '__main__':
    unittest.main()
