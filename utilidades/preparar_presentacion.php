<?php
/** Construye una copia ficticia para Apache, sin secretos del entorno. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$raiz = dirname(__DIR__);
$destino = $argv[1] ?? $raiz . '/output/presentacion-offline/todosparauno-presentacion';
if (file_exists($destino)) {
    fwrite(STDERR, "El destino ya existe. Se conserva sin sobrescribir; elegí otra carpeta.\n");
    exit(1);
}
if (!mkdir($destino, 0755, true) && !is_dir($destino)) throw new RuntimeException('No se pudo crear el destino.');
$git = proc_open(['git', 'ls-files', '-z'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $raiz);
$lista = stream_get_contents($pipes[1]); fclose($pipes[1]); fclose($pipes[2]);
if (proc_close($git) !== 0) throw new RuntimeException('No se pudo obtener la lista de archivos públicos.');
$app = $destino . '/aplicacion';
foreach (explode("\0", $lista) as $nombre) {
    if ($nombre === '') continue;
    $permitido = preg_match('~^(app/|public_php/|lib/PHPMailer/|data/geografia/|config/)~', $nombre)
        || in_array($nombre, ['data/usuarios/.htaccess', 'data/usuarios/.gitignore'], true);
    if (!$permitido || str_contains($nombre, '..') || str_contains($nombre, '.local.php') || is_link($raiz . '/' . $nombre)) continue;
    $p = $app . '/' . $nombre;
    if (!is_dir(dirname($p))) mkdir(dirname($p), 0755, true);
    if (!copy($raiz . '/' . $nombre, $p)) throw new RuntimeException('No se pudo copiar un archivo público.');
}
$escribirConfig = static function (string $nombre, array $datos) use ($app): void {
    file_put_contents($app . '/config/' . $nombre, '<?php return ' . var_export($datos, true) . ";\n");
};
$escribirConfig('demo.local.php', ['en_preparacion' => false]);
$escribirConfig('correo.local.php', ['habilitado' => false, 'host' => '', 'usuario' => '', 'password' => '']);
$escribirConfig('mercadopago.local.php', ['habilitado' => false, 'produccion' => false, 'client_id' => '', 'client_secret' => '', 'clave_cifrado' => '', 'webhook_secret' => '', 'url_publica' => '', 'modo_cobro' => 'oauth', 'diagnostico_http' => false, 'diagnostico_oauth' => false]);
$escribirConfig('conexion.local.php', ['dsn' => 'mysql:host=localhost;dbname=todosparauno_presentacion;charset=utf8mb4', 'usuario' => 'root', 'password' => '']);

// La copia offline no descarga bibliotecas, mapas ni direcciones de terceros.
foreach (['crear_campana.php', 'punto_entrega.php'] as $nombre) {
    $p = $app . '/app/vistas/' . $nombre;
    $html = file_get_contents($p);
    $html = preg_replace('~^<link rel="stylesheet" href="https://unpkg\.com/leaflet[^\n]+\n~m', '', $html, -1, $links);
    $html = preg_replace('~^<script src="https://unpkg\.com/leaflet[^\n]+\n~m', '', $html, -1, $scripts);
    if ($links !== 1 || $scripts !== 1) throw new RuntimeException('Cambió la plantilla de mapas; revisar el respaldo.');
    file_put_contents($p, $html);
}
$p = $app . '/app/vistas/campana.php';
$html = file_get_contents($p);
$html = preg_replace('~^\s*<iframe class="mapa-entrega"[^\n]+\n~m', "                        <p class=\"campo-ayuda\">El mapa interactivo requiere conexión. La dirección y las referencias de entrega se muestran arriba.</p>\n", $html, -1, $iframes);
$html = preg_replace('~^\s*<p><a target="_blank"[^\n]+Abrir ubicación en el mapa[^\n]+\n~m', '', $html, -1, $enlacesMapa);
if ($iframes !== 1 || $enlacesMapa !== 1) throw new RuntimeException('Cambió el detalle del mapa; revisar el respaldo.');
$html = preg_replace('~<a class="boton boton-donar boton-ancho"[^\n]+Donar a esta campaña</a>~', '<p class="texto-secundario">Los aportes de dinero se completan en Mercado Pago y requieren conexión a internet.</p>', $html, -1, $botonesPago);
if ($botonesPago !== 1) throw new RuntimeException('Cambió el enlace de pago; revisar el respaldo.');
file_put_contents($p, $html);
$p = $app . '/app/seguridad/CabecerasSeguridad.php';
$css = file_get_contents($p);
$css = preg_replace('~ https://unpkg\.com/leaflet[^"\s]+| https://tile\.openstreetmap\.org| https://photon\.komoot\.io~', '', $css);
$css = str_replace('frame-src https://www.openstreetmap.org', "frame-src 'none'", $css);
file_put_contents($p, $css);

$sql = file_get_contents($raiz . '/database/schema.sql');
$sql = preg_replace('/\ACREATE DATABASE IF NOT EXISTS todosparauno;\RUSE todosparauno;/', "CREATE DATABASE IF NOT EXISTS todosparauno_presentacion;\nUSE todosparauno_presentacion;", $sql, -1, $reemplazos);
if ($reemplazos !== 1) throw new RuntimeException('Cambió el encabezado del esquema; revisar el respaldo.');
file_put_contents($destino . '/base-demostracion.sql', $sql);
copy(__DIR__ . '/instalar_presentacion_apache.sh', $destino . '/INSTALAR_EN_APACHE_DEBIAN.sh');
chmod($destino . '/INSTALAR_EN_APACHE_DEBIAN.sh', 0755);
file_put_contents($destino . '/ABRIR_EN_DEBIAN.html', '<!doctype html><html lang="es"><meta charset="utf-8"><title>Abrir todospara.uno</title><h1>todospara.uno</h1><p>Después de instalar la copia, <a href="http://localhost/todosparauno-presentacion/">abrir la presentación local</a>.</p></html>');
file_put_contents($destino . '/LEEME.txt', <<<'GUIA'
TODOSPARA.UNO — RESPALDO PARA PRESENTAR SIN INTERNET

Esta copia usa las siete campañas, fotos y cuentas ficticias de demostración.
No contiene credenciales reales ni una copia de la base del VPS. Los cambios
que hagas acá no se sincronizan con la web. "Metal líquido" no está incluida.

DEBIAN CON APACHE Y MARIADB YA INSTALADOS
1. En esta carpeta, ejecutá una sola vez:
   sudo bash INSTALAR_EN_APACHE_DEBIAN.sh
2. Abrí http://localhost/todosparauno-presentacion/
3. En próximos encendidos, si fuera necesario:
   sudo systemctl start apache2 mariadb
4. Desactivá el wifi y ensayá el recorrido completo antes de la presentación.
La instalación crea una base y un usuario exclusivos. No reemplaza tu proyecto,
no toca la base de desarrollo y no descarga programas. Se sirve solo a clientes
locales. No requiere Python ni un proceso de Python abierto.

WINDOWS CON XAMPP YA PREPARADO
Necesitás Apache y MySQL/MariaDB, PHP compatible con el proyecto y pdo_mysql,
mbstring, fileinfo y GD. Probar en esa computadora antes de la presentación.
1. Copiá la carpeta "aplicacion" como:
   C:\xampp\htdocs\todosparauno-presentacion
2. Iniciá Apache y MySQL en XAMPP.
3. Desde phpMyAdmin local, importá una sola vez "base-demostracion.sql" en una
   instalación que no tenga ya la base todosparauno_presentacion.
4. Abrí http://localhost/todosparauno-presentacion/public_php/
La conexión de ejemplo es localhost, root y contraseña vacía: corresponde al
XAMPP local de demostración. Si esa instalación usa otros datos, ajustar solo
aplicacion/config/conexion.local.php. No usar credenciales reales del VPS.
Esta alternativa supone la computadora preparada; no es un ejecutable autónomo.
No exponer el XAMPP de la presentación a una red pública.

RECORRIDO DE CINCO MINUTOS
- Entrar como ana@todosparauno.test (creadora).
- Buscar "Abrigo" y abrir "Abrigo para el invierno".
- Mostrar las fotos, los objetivos y las referencias de entrega.
- Registrar 2 camperas recibidas de bruno@todosparauno.test.
- Volver a la campaña para mostrar el progreso.
- En otro navegador, entrar como bruno@todosparauno.test y abrir Mis donaciones.
Contraseña de todas las cuentas ficticias: Demo2026!

QUÉ FUNCIONA SIN INTERNET
Inicio, búsqueda, fotos, registro/ingreso, perfiles, campañas existentes,
recepción de insumos, progreso, historiales y administración.

QUÉ SIGUE NECESITANDO INTERNET
Mercado Pago, mapas interactivos, búsqueda de direcciones y compartir en redes.
El mapa no se intenta cargar; se conserva la dirección y referencia de entrega.
Para esta demo conviene usar una campaña ya preparada. El correo SMTP queda
deshabilitado; Contacto puede guardar consultas localmente.

PROYECTOR
Probar el cable HDMI/adaptador antes. En Debian, abrir la configuración de
Pantallas y elegir duplicar. El proyector no necesita conexión a internet.
Llevar esta carpeta, el video promocional y el PDF en un pendrive.
GUIA
);
$hashes = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($destino, FilesystemIterator::SKIP_DOTS));
foreach ($it as $archivo) {
    if ($archivo->isFile()) {
        $rel = substr($archivo->getPathname(), strlen($destino) + 1);
        $hashes[$rel] = hash_file('sha256', $archivo->getPathname());
    }
}
ksort($hashes);
file_put_contents($destino . '/MANIFIESTO.sha256', implode('', array_map(static fn ($rel, $hash) => $hash . '  ' . $rel . "\n", array_keys($hashes), array_values($hashes))));
echo "Respaldo preparado en: $destino\n", count($hashes), " archivos. Sin configuraciones privadas del entorno.\n";
