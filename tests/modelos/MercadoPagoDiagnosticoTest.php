<?php
require_once __DIR__ . '/../../app/servicios/MercadoPagoCliente.php';
require_once __DIR__ . '/../../utilidades/TestUtils.php';

function mercadoPagoDiagnosticoTest(): void
{
    $dir = sys_get_temp_dir() . '/solidaria-mp-diagnostico-' . bin2hex(random_bytes(8));
    $clave = base64_encode(random_bytes(32));
    $secreto = 'secreto-cliente-ficticio-no-publicar';
    $access = 'APP_USR-access-original-ficticio-no-publicar';
    $refresh = 'refresh-original-ficticio-no-publicar';
    $accessNuevo = 'APP_USR-access-renovado-ficticio-no-publicar';
    $refreshNuevo = 'refresh-renovado-ficticio-no-publicar';
    $code = 'TG-codigo-ficticio-no-publicar';
    $verifier = 'verifier-ficticio-no-publicar-' . str_repeat('v', 43);
    $scope = 'offline_access payments read write urn:mp:online:order:payment/read-write';
    $leer = static fn () => array_map(static fn ($linea) => json_decode($linea, true, 32, JSON_THROW_ON_ERROR), file($dir . '/eventos.jsonl', FILE_IGNORE_NEW_LINES));
    $logAnterior = ini_get('error_log');
    try {
        $diagnostico = new MercadoPagoDiagnostico($dir, $clave, '123456789', $secreto);
        $http = new MercadoPagoRespuestaHttp(201, json_encode(['access_token' => $access, 'refresh_token' => $refresh,
            'user_id' => 987654321, 'scope' => $scope, 'token_type' => 'Bearer', 'campo_extra' => 'NO_GUARDAR_ESTE_CAMPO'], JSON_THROW_ON_ERROR), '11111111-1111-4111-8111-111111111111');
        $cliente = new MercadoPagoCliente(static function () use (&$http) { return $http; }, $diagnostico);
        $peticion = ['client_id' => '123456789', 'client_secret' => $secreto, 'grant_type' => 'authorization_code',
            'code' => $code, 'code_verifier' => $verifier, 'test_token' => false];
        $recibida = $cliente->solicitar('POST', '/oauth/token', $peticion);
        $primero = $leer()[0];
        TestUtils::comprobar($recibida['access_token'] === $access && $primero['http'] === 201, 'Conserva el contrato del cliente y registra el HTTP real, sin asumir 200.');
        TestUtils::comprobar($primero['scope'] === $scope && $primero['token_type'] === 'Bearer' && $primero['user_id'] === '987654321', 'Captura los tres campos OAuth originales y la capitalización de token_type.');
        TestUtils::comprobar($primero['operacion'] === 'oauth_authorization_code' && $primero['test_token_enviado'] === false, 'Identifica el canje inicial y test_token sin repetir variantes.');
        TestUtils::comprobar($primero['zona_horaria'] === 'UTC' && str_ends_with($primero['fecha'], '+00:00'), 'Registra fecha con zona horaria explícita, independiente de la base.');
        TestUtils::comprobar((fileperms($dir) & 0777) === 0700 && (fileperms($dir . '/eventos.jsonl') & 0777) === 0600, 'El directorio y el registro tienen permisos privados.');

        $http = new MercadoPagoRespuestaHttp(200, json_encode(['access_token' => $accessNuevo, 'refresh_token' => $refreshNuevo,
            'user_id' => 987654321, 'scope' => $scope . ' extra', 'token_type' => 'bearer'], JSON_THROW_ON_ERROR), '22222222-2222-4222-8222-222222222222');
        $cliente->solicitar('POST', '/oauth/token', ['grant_type' => 'refresh_token', 'client_id' => '123456789', 'refresh_token' => $refresh]);
        $eventos = $leer(); $renovacion = $eventos[1];
        TestUtils::comprobar($eventos[0] === $primero && $renovacion['operacion'] === 'oauth_refresh_token', 'Una renovación agrega un evento y nunca reemplaza la captura inicial.');
        TestUtils::comprobar($renovacion['renovacion_anterior_ref'] === $primero['renovacion_ref'] && $renovacion['credencial_ref'] !== $primero['credencial_ref'], 'Correlaciona la rotación con HMAC, sin guardar credenciales.');

        $order = 'ORDTST01PRUEBA20261124';
        $http = new MercadoPagoRespuestaHttp(201, json_encode(['id' => $order, 'status' => 'created',
            'integration_data' => ['application_id' => '123456789']], JSON_THROW_ON_ERROR), '33333333-3333-4333-8333-333333333333');
        $cliente->solicitar('POST', '/v1/orders', ['payer' => ['email' => 'privado@example.invalid']], $accessNuevo, '44444444-4444-4444-8444-444444444444');
        $creacion = $leer()[2];
        TestUtils::comprobar($creacion['order_id'] === $order && $creacion['credencial_ref'] === $renovacion['credencial_ref'] && $creacion['aplicacion_efectiva'] === '123456789', 'La order identifica la credencial realmente usada y la aplicación devuelta por la API.');
        $http = new MercadoPagoRespuestaHttp(200, json_encode(['id' => $order, 'status' => 'failed', 'status_detail' => 'payment_creation_failed'], JSON_THROW_ON_ERROR));
        $cliente->solicitar('GET', '/v1/orders/' . $order, null, $accessNuevo);
        TestUtils::comprobar($leer()[3]['detalle_estado'] === 'payment_creation_failed', 'Conserva el estado consultado sin deducir acreditación del redirect.');

        $mensaje = implode(' ', [$secreto, $code, $verifier, $access, $refresh, rawurlencode($secreto), 'privado@example.invalid', 'https://host.invalid/?code=oculto', '5555 5555 5555 4444']);
        $http = new MercadoPagoRespuestaHttp(400, json_encode(['error' => 'invalid_grant', 'message' => 'Detalle ' . $mensaje,
            'errors' => [['code' => 'invalid_request', 'message' => $mensaje, 'valor_arbitrario' => $access]],
            'access_token' => $access, 'refresh_token' => $refresh], JSON_THROW_ON_ERROR), "cabecera\nno-valida");
        try { $cliente->solicitar('POST', '/oauth/token', $peticion); throw new LogicException('Faltó rechazar HTTP 400.'); }
        catch (MercadoPagoErrorApi $e) { TestUtils::comprobar($e->estadoHttp === 400 && $e->errorOAuth === 'invalid_grant', 'El diagnóstico no cambia los errores seguros de la aplicación.'); }
        $fallo = $leer()[4];
        TestUtils::comprobar($fallo['error_codigo'] === 'invalid_grant' && $fallo['x_request_id'] === null && str_contains($fallo['error_mensaje'], '[REDACTADO]'), 'Sanea mensajes seleccionados y rechaza cabeceras con saltos de línea.');
        $texto = file_get_contents($dir . '/eventos.jsonl');
        foreach ([$clave, $secreto, $access, $refresh, $accessNuevo, $refreshNuevo, $code, $verifier, rawurlencode($secreto), 'privado@example.invalid', '5555 5555 5555 4444', 'valor_arbitrario', 'NO_GUARDAR_ESTE_CAMPO'] as $privado) {
            TestUtils::comprobar(!str_contains($texto, $privado), 'No persiste un valor privado ni una propiedad ajena a la lista permitida.');
        }

        foreach ([new MercadoPagoRespuestaHttp(502, '<html>' . $access . '</html>'), new MercadoPagoRespuestaHttp(0, false)] as $http) {
            try { $cliente->solicitar('POST', '/oauth/token', $peticion); throw new LogicException('Faltó rechazar respuesta inválida.'); }
            catch (RuntimeException $e) { /* error seguro original */ }
        }
        $eventos = $leer();
        TestUtils::comprobar($eventos[5]['http'] === 502 && $eventos[5]['resultado'] === 'json_invalido' && $eventos[6]['http'] === null, 'No confunde HTML ni errores de transporte con un canje exitoso.');
        $antes = count($eventos);
        (new MercadoPagoCliente(static fn () => ['dato' => 'simulado'], $diagnostico))->solicitar('GET', '/users/me');
        TestUtils::comprobar(count($leer()) === $antes, 'El transporte antiguo de datos no inventa metadatos HTTP.');
        $scopeLargo = str_repeat('payments ', 400);
        $http = new MercadoPagoRespuestaHttp(200, json_encode(['scope' => $scopeLargo], JSON_THROW_ON_ERROR));
        $cliente->solicitar('POST', '/oauth/token', $peticion);
        $eventos = $leer();
        TestUtils::comprobar(end($eventos)['scope'] === $scopeLargo, 'No recorta el scope original a la longitud máxima de los mensajes de error.');
        $f = fopen($dir . '/eventos.jsonl', 'ab'); ftruncate($f, MercadoPagoDiagnostico::LIMITE_BYTES); fclose($f);
        ini_set('error_log', $dir . '/error.log');
        $http = new MercadoPagoRespuestaHttp(200, json_encode(['access_token' => $accessNuevo], JSON_THROW_ON_ERROR));
        TestUtils::comprobar($cliente->solicitar('POST', '/oauth/token', $peticion)['access_token'] === $accessNuevo, 'Un registro lleno no pierde la respuesta OAuth ni interrumpe el guardado posterior.');
        TestUtils::comprobar(!str_contains(file_get_contents($dir . '/error.log'), $accessNuevo), 'El aviso de fallo de diagnóstico tampoco muestra credenciales.');
        try { new MercadoPagoDiagnostico(__DIR__ . '/../../public_php', $clave, '123'); throw new LogicException('Se permitió el directorio público.'); }
        catch (RuntimeException $e) { TestUtils::comprobar(true, 'Rechaza guardar el diagnóstico en el directorio público.'); }
    } finally {
        ini_set('error_log', (string) $logAnterior);
        foreach (glob($dir . '/*') ?: [] as $archivo) unlink($archivo);
        if (is_dir($dir)) rmdir($dir);
    }
}
