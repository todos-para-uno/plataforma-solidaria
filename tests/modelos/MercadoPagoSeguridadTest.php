<?php
require_once __DIR__ . '/../../app/servicios/MercadoPagoSeguridad.php';
require_once __DIR__ . '/../../app/servicios/MercadoPagoServicio.php';
require_once __DIR__ . '/../../utilidades/TestUtils.php';
function mercadoPagoSeguridadTest(): void
{
    // La respuesta incompleta debe seguir rechazándose y el diagnóstico solo
    // puede mostrar nombres conocidos, nunca tokens ni campos arbitrarios.
    $servicio = (new ReflectionClass(MercadoPagoServicio::class))->newInstanceWithoutConstructor();
    $guardar = new ReflectionMethod(MercadoPagoServicio::class, 'guardarAutorizacion');
    $campos = ['access_token', 'refresh_token', 'user_id', 'expires_in'];
    for ($mascara = 1; $mascara < (1 << count($campos)); $mascara++) {
        $datos = array_fill_keys($campos, 'secreto-ficticio-no-publicar');
        $datos['campo-arbitrario-del-proveedor'] = 'otro-secreto-no-publicar';
        $faltantes = [];
        foreach ($campos as $bit => $campo) {
            if ($mascara & (1 << $bit)) { unset($datos[$campo]); $faltantes[] = $campo; }
        }
        try {
            $guardar->invoke($servicio, 1, $datos, null);
            throw new LogicException('Debía rechazar la autorización incompleta.');
        } catch (RuntimeException $e) {
            TestUtils::comprobar($e->getMessage() === 'La autorización de Mercado Pago llegó incompleta. Campos ausentes: ' . implode(', ', $faltantes) . '.', 'Identifica campos OAuth ausentes sin exponer secretos ni claves arbitrarias.');
        }
    }
    // Una cuenta distinta sigue bloqueada. El error solo puede identificar el
    // alias público de prueba conocido; otros nombres o credenciales se omiten.
    foreach (['TESTUSER987654321', 'nombre-no-publicar', "TESTUSER1\nsecreto-no-publicar"] as $alias) {
        $repoSinConexion = (new ReflectionClass(MercadoPagoRepository::class))->newInstanceWithoutConstructor();
        $cliente = new MercadoPagoCliente(static function () use ($alias): array {
            return ['id' => '987654321', 'site_id' => 'MLA', 'tags' => ['test_user'], 'nickname' => $alias];
        });
        $servicioDiagnostico = new MercadoPagoServicio($repoSinConexion, $cliente,
            ['clave_cifrado' => base64_encode(random_bytes(32)), 'produccion' => false]);
        $respuesta = ['access_token' => 'token-no-publicar', 'refresh_token' => 'refresh-no-publicar',
            'user_id' => '987654321', 'expires_in' => 3600, 'token_type' => 'bearer', 'scope' => 'read write offline_access'];
        try {
            $guardar->invoke($servicioDiagnostico, 1, $respuesta, ['mp_usuario' => '123456789', 'produccion' => false]);
            throw new LogicException('Debía impedir reemplazar la cuenta.');
        } catch (InvalidArgumentException $e) {
            $mensaje = $e->getMessage();
            TestUtils::comprobar(str_contains($mensaje, 'Diferencia detectada: cuenta.')
                && str_contains($mensaje, 'Cuenta de prueba recibida en este intento: TESTUSER987654321.') === ($alias === 'TESTUSER987654321')
                && !str_contains($mensaje, 'no-publicar') && !str_contains($mensaje, '123456789'),
                'Diagnostica el alias de prueba recibido sin exponer credenciales ni permitir reemplazar la cuenta.');
        }
    }
    foreach (['token-ficticio-secreto', ['error' => 'invalid_grant'], null] as $codigo) {
        $error = new MercadoPagoErrorApi(400, $codigo);
        TestUtils::comprobar($error->errorOAuth === 'desconocido' && !str_contains($error->getMessage(), 'token-ficticio-secreto'), 'Los errores desconocidos no conservan datos del proveedor.');
    }
    TestUtils::comprobar((new MercadoPagoErrorApi(400, 'invalid_grant'))->requiereReautorizar(true)
        && !(new MercadoPagoErrorApi(500, 'invalid_grant'))->requiereReautorizar(true)
        && !(new MercadoPagoErrorApi(401, 'invalid_client'))->requiereReautorizar(true), 'Distingue un grant inválido de fallos del servidor o de las credenciales de la aplicación.');
    TestUtils::comprobar(!(new MercadoPagoErrorApi(401, 'invalid_credentials'))->requiereReautorizar(false)
        && str_contains((new MercadoPagoErrorApi(401, 'invalid_credentials'))->getMessage(), 'tipo de credencial'), 'El rechazo del tipo de credencial de Orders se distingue de un token revocado.');
    $cifrado = new MercadoPagoSeguridad(base64_encode(random_bytes(32)));
    $valor = 'token-ficticio-no-utilizable';
    $a = $cifrado->cifrar($valor);
    $b = $cifrado->cifrar($valor);
    TestUtils::comprobar($a !== $b && !str_contains($a, $valor) && $cifrado->descifrar($a) === $valor, 'Cifra tokens con nonces distintos y recupera su valor.');
    $alterado = base64_decode($a);
    $alterado[30] = chr(ord($alterado[30]) ^ 1);
    try { $cifrado->descifrar(base64_encode($alterado)); throw new LogicException('Debía rechazar manipulación.'); }
    catch (RuntimeException $e) { TestUtils::comprobar(true, 'Rechaza tokens cifrados manipulados.'); }
    try { (new MercadoPagoSeguridad(base64_encode(random_bytes(32))))->descifrar($a); throw new LogicException('Debía rechazar otra clave.'); }
    catch (RuntimeException $e) { TestUtils::comprobar(true, 'Rechaza una clave de cifrado diferente.'); }
    foreach (['1' => 100, '1.2' => 120, '1000.01' => 100001, '0.01' => 1] as $entrada => $esperado) {
        TestUtils::comprobar(MercadoPagoSeguridad::centavos((string) $entrada) === $esperado, 'Valida el importe sin redondeos binarios.');
    }
    foreach (['-1', '1e3', 'NaN', '1,20', '1.001', [], 1.2, '10000000000', ' 1'] as $entrada) {
        try { MercadoPagoSeguridad::centavos($entrada); throw new LogicException('Debía rechazar el importe.'); }
        catch (InvalidArgumentException $e) { TestUtils::comprobar(true, 'Rechaza importes ambiguos o fuera del esquema.'); }
    }
    $id = 'ORDTSTPRUEBA1'; $request = 'request-123'; $ts = '1742505638683'; $secret = 'secreto-ficticio';
    $firma = 'ts=' . $ts . ',v1=' . hash_hmac('sha256', 'id:' . strtolower($id) . ';request-id:' . $request . ';ts:' . $ts . ';', $secret);
    TestUtils::comprobar(MercadoPagoSeguridad::firmaValida($id, $firma, $request, $secret), 'Valida HMAC usando el ID normalizado y request-id.');
    TestUtils::comprobar(!MercadoPagoSeguridad::firmaValida($id . '2', $firma, $request, $secret)
        && !MercadoPagoSeguridad::firmaValida($id, $firma, 'otro', $secret)
        && !MercadoPagoSeguridad::firmaValida($id, $firma, $request, '')
        && !MercadoPagoSeguridad::firmaValida($id, $firma . ',ts=1', $request, $secret), 'Rechaza firmas alteradas, campos duplicados o secretos ausentes.');
    foreach (['https://www.mercadopago.com.ar.ejemplo.test/checkout/', 'http://www.mercadopago.com.ar/checkout/', "https://www.mercadopago.com.ar/checkout/\r\nX:mal", 'https://otro.test/checkout/'] as $url) {
        TestUtils::comprobar(!MercadoPagoServicio::checkoutValido($url), 'No redirige a un checkout ajeno o inseguro.');
    }
}
