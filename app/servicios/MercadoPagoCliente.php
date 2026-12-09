<?php
require_once __DIR__ . '/MercadoPagoErrorApi.php';
require_once __DIR__ . '/MercadoPagoDiagnostico.php';
require_once __DIR__ . '/MercadoPagoRespuestaHttp.php';
/** API REST de Checkout Pro con Orders y OAuth. Las pruebas sustituyen el transporte. */
class MercadoPagoCliente
{
    public function __construct(private ?Closure $transporte = null, private ?MercadoPagoDiagnostico $diagnostico = null) {}

    public function activarDiagnostico(MercadoPagoDiagnostico $diagnostico): void { $this->diagnostico = $diagnostico; }

    public function solicitar(string $metodo, string $ruta, ?array $datos = null, ?string $token = null, ?string $idempotencia = null): array
    {
        if (!preg_match('~^/(oauth/token|users/me|v1/orders(?:/ORD[A-Z0-9]{1,60})?)$~D', $ruta)) {
            throw new InvalidArgumentException('Recurso de Mercado Pago no permitido.');
        }
        if ($this->transporte !== null) {
            $recibida = ($this->transporte)($metodo, $ruta, $datos, $token, $idempotencia);
            // Compatibilidad con las pruebas anteriores: una respuesta de datos
            // sola no demuestra ningún estado HTTP y nunca se registra como 200.
            if (is_array($recibida)) return $recibida;
            if (!$recibida instanceof MercadoPagoRespuestaHttp) throw new RuntimeException('Transporte de Mercado Pago no válido.');
        } else {
            $oauth = $ruta === '/oauth/token';
            $cabeceras = ['Accept: application/json', 'Content-Type: ' . ($oauth ? 'application/x-www-form-urlencoded' : 'application/json')];
            if ($token !== null) $cabeceras[] = 'Authorization: Bearer ' . $token;
            if ($idempotencia !== null) $cabeceras[] = 'X-Idempotency-Key: ' . $idempotencia;
            $ch = curl_init('https://api.mercadopago.com' . $ruta);
            $requestId = null;
            curl_setopt_array($ch, [
                CURLOPT_CUSTOMREQUEST => $metodo, CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $cabeceras, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 8,
                CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_HEADERFUNCTION => static function ($ch, string $linea) use (&$requestId): int {
                    if (str_starts_with($linea, 'HTTP/')) $requestId = null;
                    if (stripos($linea, 'x-request-id:') === 0) $requestId = trim(substr($linea, 13));
                    return strlen($linea);
                },
            ]);
            if ($datos !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $oauth
                ? http_build_query(array_map(static fn ($valor) => is_bool($valor) ? ($valor ? 'true' : 'false') : $valor, $datos), '', '&', PHP_QUERY_RFC3986)
                : json_encode($datos, JSON_THROW_ON_ERROR));
            $cuerpo = curl_exec($ch);
            $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $recibida = new MercadoPagoRespuestaHttp($codigo, $cuerpo, $requestId);
        }
        $codigo = $recibida->estado;
        $cuerpo = $recibida->cuerpo;
        $json = $cuerpo === false ? null : json_decode($cuerpo, true, 64);
        $resultado = $cuerpo === false ? 'transporte_fallido' : (!is_array($json) ? 'json_invalido' : ($codigo >= 200 && $codigo < 300 ? 'respuesta' : 'error_http'));
        if ($this->diagnostico !== null) {
            try {
                if (!$this->diagnostico->registrar($metodo, $ruta, $datos, $token, $idempotencia, $codigo, $recibida->requestId, is_array($json) ? $json : null, $resultado)) {
                    error_log('Mercado Pago: no se pudo escribir el diagnóstico privado.');
                }
            } catch (Throwable $e) {
                // Un problema de disco posterior al canje no debe perder los
                // tokens recién emitidos ni impedir que se guarden cifrados.
                error_log('Mercado Pago: diagnóstico privado no disponible.');
            }
        }
        // No incluir respuestas, URLs con code ni tokens en mensajes de error o registros.
        if ($cuerpo === false) {
            throw new RuntimeException('Mercado Pago no pudo completar la operación. Intentá nuevamente.');
        }
        if ($codigo < 200 || $codigo >= 300) {
            $error = json_decode($cuerpo, true);
            throw new MercadoPagoErrorApi($codigo, is_array($error)
                ? ($error['error'] ?? $error['errors'][0]['code'] ?? null) : null);
        }
        try {
            $respuesta = json_decode($cuerpo, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('Mercado Pago devolvió una respuesta no válida.');
        }
        if (!is_array($respuesta)) throw new RuntimeException('Respuesta de Mercado Pago no válida.');
        return $respuesta;
    }
}
