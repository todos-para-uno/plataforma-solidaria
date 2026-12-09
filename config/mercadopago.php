<?php
/** Configuración privada opcional, fuera del directorio público y excluida de Git. */
function configuracionMercadoPago(): array
{
    $local = is_file(__DIR__ . '/mercadopago.local.php') ? require __DIR__ . '/mercadopago.local.php' : [];
    // La demo guarda solo el token cifrado; no puede cambiar el entorno ni la clave.
    $prueba = is_file(__DIR__ . '/mercadopago.prueba.local.php') ? require __DIR__ . '/mercadopago.prueba.local.php' : [];
    $prueba = array_intersect_key($prueba, array_flip(['modo_cobro', 'prueba_access_cifrado', 'prueba_receptor', 'prueba_application_id']));
    $config = array_replace([
        'habilitado' => filter_var(getenv('MP_HABILITADO') ?: 'false', FILTER_VALIDATE_BOOLEAN),
        'client_id' => getenv('MP_CLIENT_ID') ?: '',
        'client_secret' => getenv('MP_CLIENT_SECRET') ?: '',
        'url_publica' => rtrim(getenv('MP_URL_PUBLICA') ?: '', '/'),
        'clave_cifrado' => getenv('MP_CLAVE_CIFRADO') ?: '',
        'webhook_secret' => getenv('MP_WEBHOOK_SECRET') ?: '',
        'produccion' => filter_var(getenv('MP_PRODUCCION') ?: 'false', FILTER_VALIDATE_BOOLEAN),
        'diagnostico_oauth' => false,
        'diagnostico_http' => false,
        'modo_cobro' => 'oauth',
        'prueba_access_cifrado' => '',
        'prueba_receptor' => '',
        'prueba_application_id' => '',
    ], $local, $prueba);
    // Archivo separado para la prueba coordinada, sin editar secretos ni el
    // token cifrado de la demo. Nunca puede habilitar producción.
    $diagnostico = is_file(__DIR__ . '/mercadopago.diagnostico.local.php') ? require __DIR__ . '/mercadopago.diagnostico.local.php' : [];
    if (($diagnostico['habilitado'] ?? false) === true) {
        if ($config['produccion'] !== false) throw new RuntimeException('El diagnóstico de soporte solo se habilita en pruebas.');
        $config['diagnostico_http'] = true;
        if (($diagnostico['usar_oauth'] ?? false) === true) $config['modo_cobro'] = 'oauth';
    }
    return $config;
}
