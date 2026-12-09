#!/usr/bin/env python3
"""Instala solo el registro de soporte; comprueba hashes antes de modificar el VPS."""
import datetime
import hashlib
import json
import os
from pathlib import Path
import pwd
import shutil
import subprocess
import sys
import tempfile


ARCHIVOS = [
    'app/servicios/MercadoPagoDiagnostico.php',
    'app/servicios/MercadoPagoRespuestaHttp.php',
    'utilidades/exportar_diagnostico_mp.php',
    'config/mercadopago.diagnostico.ejemplo.php',
    'app/servicios/MercadoPagoCliente.php',
    'app/servicios/MercadoPagoServicio.php',
    'config/mercadopago.php',
    '.gitignore',
]
EXCLUSIONES = ['/config/mercadopago.diagnostico.local.php', '/.diagnosticos/', '/.env', '/.env.*', '!/.env.example']


def digest(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def planificar(paquete, destino):
    destino = destino.resolve(strict=True)
    manifest = json.loads((paquete / 'manifest.json').read_text())
    if manifest.get('formato') != 1 or set(manifest.get('archivos', {})) != set(ARCHIVOS):
        raise ValueError('El manifiesto no coincide con los archivos permitidos.')
    pendientes = []
    for name in ARCHIVOS:
        expected = manifest['archivos'][name]
        source, target = paquete / 'archivos' / name, destino / name
        if source.is_symlink() or not source.is_file() or digest(source) != expected['despues']:
            raise ValueError('El paquete no pasó la verificación: ' + name)
        if target.is_symlink() or not target.resolve().is_relative_to(destino):
            raise ValueError('La ruta de destino no es válida: ' + name)
        if name == '.gitignore':
            if target.exists() and not target.is_file():
                raise ValueError('El archivo .gitignore no es válido.')
            lines = target.read_text().splitlines() if target.exists() else []
            if not all(line in lines for line in EXCLUSIONES):
                pendientes.append(name)
            continue
        actual = digest(target) if target.is_file() else None
        if actual == expected['despues']:
            continue
        if actual != expected['antes'] or (target.exists() and not target.is_file()):
            raise ValueError('El servidor tiene otra versión; no se cambió nada: ' + name)
        pendientes.append(name)
    activacion = destino / 'config/mercadopago.diagnostico.local.php'
    if 'config/mercadopago.php' in pendientes and (activacion.exists() or activacion.is_symlink()):
        raise ValueError('Ya existe un archivo de activación; revisar antes de instalar. No se cambió nada.')
    for directory in [destino / '.diagnosticos', destino / '.diagnosticos/mercadopago']:
        if directory.is_symlink() or not directory.resolve().is_relative_to(destino):
            raise ValueError('La carpeta privada de diagnóstico no es válida.')
    return pendientes


def instalar(paquete, destino):
    pendientes = planificar(paquete, destino)
    # Revisar todos los PHP antes de instalar el primer archivo.
    for name in ARCHIVOS:
        if name.endswith('.php'):
            result = subprocess.run(['php', '-l', str(paquete / 'archivos' / name)], capture_output=True)
            if result.returncode:
                raise ValueError('La sintaxis PHP no pasó la revisión: ' + name)
    if not pendientes:
        print('El registro de soporte ya está instalado; no se activó ninguna prueba.')
        return
    account = pwd.getpwnam('www-data')
    backup = Path(tempfile.mkdtemp(prefix='respaldo-mp-diagnostico-' + datetime.date.today().isoformat() + '-', dir=Path.home()))
    previous = {}
    installed = []
    try:
        for name in pendientes:
            target = destino / name
            if target.exists():
                original = backup / name
                original.parent.mkdir(parents=True, exist_ok=True)
                shutil.copy2(target, original)
                previous[name] = target.stat()
        for directory in [destino / '.diagnosticos', destino / '.diagnosticos/mercadopago']:
            directory.mkdir(mode=0o700, exist_ok=True)
            directory.chmod(0o700)
            os.chown(directory, account.pw_uid, account.pw_gid)
        for name in pendientes:
            target = destino / name
            target.parent.mkdir(parents=True, exist_ok=True)
            descriptor, temporary = tempfile.mkstemp(prefix='.mp-install-', dir=target.parent)
            try:
                with os.fdopen(descriptor, 'wb') as file:
                    if name == '.gitignore':
                        original = target.read_text() if target.exists() else ''
                        missing = [line for line in EXCLUSIONES if line not in original.splitlines()]
                        file.write((original.rstrip('\n') + '\n' + '\n'.join(missing) + '\n').encode())
                    else:
                        file.write((paquete / 'archivos' / name).read_bytes())
                    file.flush()
                    os.fsync(file.fileno())
                info = previous.get(name)
                os.chmod(temporary, (info.st_mode & 0o777) if info else 0o640)
                os.chown(temporary, info.st_uid if info else 0, info.st_gid if info else account.pw_gid)
                os.replace(temporary, target)
                installed.append(name)
            finally:
                if os.path.exists(temporary):
                    os.unlink(temporary)
        for name in ARCHIVOS:
            if name == '.gitignore':
                valid = all(line in (destino / name).read_text().splitlines() for line in EXCLUSIONES)
            else:
                valid = digest(destino / name) == digest(paquete / 'archivos' / name)
            if not valid:
                raise ValueError('No se pudo verificar la instalación completa.')
    except BaseException:
        for name in reversed(installed):
            target = destino / name
            if name in previous:
                shutil.copy2(backup / name, target)
                info = previous[name]
                os.chown(target, info.st_uid, info.st_gid)
            else:
                target.unlink()
        print('Se recuperaron los archivos anteriores.', file=sys.stderr)
        raise
    print('Registro de soporte instalado. Respaldo: ' + str(backup))
    print('No se modificaron credenciales, el modo de cobro ni la base de datos.')
    print('La captura queda desactivada hasta instalar el archivo privado de activación.')


if __name__ == '__main__':
    if os.geteuid() != 0:
        raise SystemExit('Ejecutar con sudo python3 instalar.py')
    try:
        instalar(Path(__file__).resolve().parent, Path('/srv/plataforma-solidaria'))
    except (ValueError, OSError, KeyError) as error:
        raise SystemExit(str(error))
