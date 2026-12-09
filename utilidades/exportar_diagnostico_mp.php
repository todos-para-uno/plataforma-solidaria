<?php
// Solo CLI: no crea órdenes, no canjea códigos y nunca selecciona tokens de BD.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../app/servicios/MercadoPagoDiagnostico.php';
$directorio = __DIR__ . '/../.diagnosticos/mercadopago';
try {
    if ($argc === 2 && $argv[1] === '--preparar') {
        require_once __DIR__ . '/../config/mercadopago.php';
        $config = configuracionMercadoPago();
        if (($config['diagnostico_http'] ?? false) !== true || $config['produccion'] !== false) {
            throw new RuntimeException('Habilitá primero el diagnóstico privado en modo de prueba.');
        }
        new MercadoPagoDiagnostico($directorio, $config['clave_cifrado'], $config['client_id'], $config['client_secret']);
        clearstatcache(true, $directorio . '/eventos.jsonl');
        if (filesize($directorio . '/eventos.jsonl') >= MercadoPagoDiagnostico::LIMITE_BYTES) {
            throw new RuntimeException('El registro privado alcanzó su límite; exportalo antes de archivarlo.');
        }
        echo 'Diagnóstico preparado. Modo de cobro: ' . ($config['modo_cobro'] === 'oauth' ? 'OAuth' : 'demo con credencial directa') . ". Sin llamadas a Mercado Pago.\n";
        exit;
    }
    if ($argc > 2 || ($argc === 2 && !str_starts_with($argv[1], '--desde='))) {
        throw new RuntimeException('Uso: php utilidades/exportar_diagnostico_mp.php [--desde=2026-11-24T15:00:00Z | --preparar]');
    }
    $desde = $argc === 2 ? substr($argv[1], 8) : null;
    if ($desde !== null && !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})$/D', $desde)) {
        throw new RuntimeException('La fecha debe usar ISO 8601 con zona horaria explícita.');
    }
    $desde = $desde === null ? null : new DateTimeImmutable($desde);
    $archivo = $directorio . '/eventos.jsonl';
    if (is_link($archivo) || !is_file($archivo) || filesize($archivo) > MercadoPagoDiagnostico::LIMITE_BYTES) {
        throw new RuntimeException('Todavía no hay un registro de diagnóstico legible.');
    }
    $f = @fopen($archivo, 'rb');
    if (!$f) throw new RuntimeException('No se pudo leer el diagnóstico privado.');
    $campos = array_flip(['formato', 'fecha', 'zona_horaria', 'evento_id', 'operacion', 'http', 'resultado', 'x_request_id',
        'client_id', 'test_token_enviado', 'user_id', 'scope', 'token_type', 'credencial_ref', 'renovacion_ref',
        'renovacion_anterior_ref', 'order_id', 'aplicacion_efectiva', 'estado', 'detalle_estado', 'error_codigo', 'error_mensaje', 'errores']);
    $eventos = [];
    try {
        if (!flock($f, LOCK_SH)) throw new RuntimeException('No se pudo leer el diagnóstico privado.');
        while (($linea = fgets($f)) !== false) {
            $evento = json_decode($linea, true, 32, JSON_THROW_ON_ERROR);
            if (!is_array($evento) || ($evento['formato'] ?? null) !== 1 || !is_string($evento['fecha'] ?? null)) {
                throw new RuntimeException('El registro de diagnóstico tiene un formato incompatible.');
            }
            if ($desde === null || new DateTimeImmutable($evento['fecha']) >= $desde) $eventos[] = array_intersect_key($evento, $campos);
        }
    } finally { flock($f, LOCK_UN); fclose($f); }
    echo json_encode(['fuente' => 'captura_http_sanitizada', 'generado_en' => gmdate('c'), 'eventos' => $eventos,
        'nota' => 'Canje inicial y renovaciones son eventos distintos. Las referencias HMAC correlacionan credenciales sin revelar sus valores. No es una copia de los cuerpos completos ni captura errores internos del navegador de Mercado Pago.'],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), "\n";
} catch (Throwable $e) {
    // No imprimir excepciones de configuración, rutas internas ni contenido JSON.
    fwrite(STDERR, "No se pudo preparar o exportar el diagnóstico. Revisá el modo de prueba, permisos, fecha y existencia del registro privado.\n");
    exit(1);
}
