<?php
/** Registro privado por lista permitida. No conserva cuerpos ni cabeceras completos. */
final class MercadoPagoDiagnostico
{
    public const LIMITE_BYTES = 5 * 1024 * 1024;
    private string $archivo;

    public function __construct(string $directorio, private string $clave, private string $aplicacion, private string $secretoCliente = '')
    {
        if ($clave === '' || !str_starts_with($directorio, '/') || is_link($directorio)) {
            throw new RuntimeException('El directorio de diagnóstico no es válido.');
        }
        if (!is_dir($directorio) && !@mkdir($directorio, 0700, true) && !is_dir($directorio)) {
            throw new RuntimeException('No se pudo preparar el diagnóstico privado.');
        }
        $real = realpath($directorio);
        $publico = realpath(__DIR__ . '/../../public_php');
        if (!$real || ($publico && ($real === $publico || str_starts_with($real, $publico . '/'))) || !@chmod($real, 0700)) {
            throw new RuntimeException('El diagnóstico debe quedar fuera del directorio público.');
        }
        $this->archivo = $real . '/eventos.jsonl';
        if (is_link($this->archivo) || (file_exists($this->archivo) && !is_file($this->archivo))) {
            throw new RuntimeException('El archivo de diagnóstico no es válido.');
        }
        $f = @fopen($this->archivo, 'ab');
        if (!$f || !@chmod($this->archivo, 0600)) {
            if ($f) fclose($f);
            throw new RuntimeException('No se pudo abrir el diagnóstico privado.');
        }
        fclose($f);
    }

    public function registrar(string $metodo, string $ruta, ?array $peticion, ?string $token, ?string $idempotencia,
        int $http, ?string $requestId, ?array $respuesta, string $resultado): bool
    {
        // Primero construir el evento sin secretos. Nunca se escribe una respuesta
        // original para intentar censurarla después.
        $secretos = array_filter([$this->clave, $this->secretoCliente, $token]);
        $buscar = function (array $datos, int $nivel = 0) use (&$buscar, &$secretos): void {
            if ($nivel > 8) return;
            foreach ($datos as $campo => $valor) {
                if (is_array($valor)) { $buscar($valor, $nivel + 1); continue; }
                if (is_string($valor) && $valor !== '' && in_array(strtolower((string) $campo), [
                    'access_token', 'refresh_token', 'client_secret', 'code', 'code_verifier', 'code_challenge',
                    'state', 'authorization', 'cookie', 'set-cookie', 'email', 'card_number', 'security_code',
                ], true)) $secretos[] = $valor;
            }
        };
        $buscar($peticion ?? []); $buscar($respuesta ?? []);
        usort($secretos, static fn ($a, $b) => strlen($b) <=> strlen($a));
        $limpiar = static function (mixed $valor, int $maximo = 2000) use ($secretos): ?string {
            if (!is_string($valor)) return null;
            foreach ($secretos as $secreto) {
                $valor = str_replace(array_unique([$secreto, rawurlencode($secreto), urlencode($secreto)]), '[REDACTADO]', $valor);
            }
            $valor = preg_replace([
                '~https?://[^\s<>"\']+~i',
                '/\b(?:APP_USR-|TEST-|TG-)[A-Za-z0-9_.~-]+/i',
                '/\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b/i',
                '/\b\d(?:[ -]?\d){11,18}\b/',
                '/\b[A-Za-z0-9_-]{32,}\b/',
                '/\b(access_token|refresh_token|client_secret|code_verifier|code_challenge|state|code|cookie|authorization)\s*[:=]\s*[^\s,;]+/i',
            ], '[REDACTADO]', $valor);
            return is_string($valor) ? mb_substr($valor, 0, $maximo) : null;
        };
        $numero = static fn ($v) => (is_int($v) || is_string($v)) && preg_match('/^[0-9]{1,32}$/D', (string) $v) && !in_array((string) $v, $secretos, true) ? (string) $v : null;
        $codigo = static function ($v) use ($limpiar): ?string {
            $v = $limpiar($v);
            return is_string($v) && preg_match('/^[a-z][a-z0-9_.:-]{0,79}$/D', $v) ? $v : null;
        };
        $ref = fn ($v) => is_string($v) && $v !== '' ? hash_hmac('sha256', $v, $this->clave) : null;
        $grant = in_array($peticion['grant_type'] ?? null, ['authorization_code', 'refresh_token', 'client_credentials'], true) ? $peticion['grant_type'] : null;
        $oauth = $ruta === '/oauth/token';
        $orderId = $respuesta['id'] ?? (str_starts_with($ruta, '/v1/orders/') ? substr($ruta, 11) : null);
        $evento = [
            'formato' => 1, 'fecha' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.uP'),
            'zona_horaria' => 'UTC', 'evento_id' => bin2hex(random_bytes(16)),
            'operacion' => $oauth ? 'oauth_' . ($grant ?? 'otro') : ($ruta === '/users/me' ? 'identidad' : ($metodo === 'POST' ? 'crear_order' : 'consultar_order')),
            'http' => $http > 0 ? $http : null, 'resultado' => $resultado,
            'x_request_id' => is_string($requestId) && preg_match('/^[A-Za-z0-9-]{8,128}$/D', $requestId) && !in_array($requestId, $secretos, true) ? $requestId : null,
            'client_id' => $numero($oauth ? ($peticion['client_id'] ?? null) : $this->aplicacion),
            'test_token_enviado' => $oauth && is_bool($peticion['test_token'] ?? null) ? $peticion['test_token'] : null,
            'user_id' => $numero($oauth ? ($respuesta['user_id'] ?? null) : ($ruta === '/users/me' ? ($respuesta['id'] ?? null) : null)),
            'scope' => $oauth && is_string($respuesta['scope'] ?? null) && preg_match('~^[a-zA-Z0-9:/_.\- ]{1,8192}$~D', $respuesta['scope']) ? $limpiar($respuesta['scope'], 8192) : null,
            'token_type' => $oauth && is_string($respuesta['token_type'] ?? null) && preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,23}$/D', $respuesta['token_type']) && $limpiar($respuesta['token_type']) === $respuesta['token_type'] ? $respuesta['token_type'] : null,
            'credencial_ref' => $ref($oauth ? ($respuesta['access_token'] ?? null) : $token),
            'renovacion_ref' => $oauth ? $ref($respuesta['refresh_token'] ?? null) : null,
            'renovacion_anterior_ref' => $oauth && $grant === 'refresh_token' ? $ref($peticion['refresh_token'] ?? null) : null,
            'order_id' => is_string($orderId) && preg_match('/^ORD[A-Z0-9]{1,60}$/D', $orderId) ? $orderId : null,
            'aplicacion_efectiva' => $numero($respuesta['integration_data']['application_id'] ?? null),
            'estado' => $codigo($respuesta['status'] ?? null), 'detalle_estado' => $codigo($respuesta['status_detail'] ?? null),
            'error_codigo' => $codigo($respuesta['error'] ?? $respuesta['errors'][0]['code'] ?? null),
            'error_mensaje' => $http >= 400 ? $limpiar($respuesta['message'] ?? $respuesta['error_description'] ?? null) : null,
        ];
        $evento['errores'] = [];
        if ($http >= 400) foreach (['errors', 'cause'] as $campo) {
            foreach (array_slice(is_array($respuesta[$campo] ?? null) ? $respuesta[$campo] : [], 0, 10) as $error) {
                if (is_array($error)) $evento['errores'][] = [
                    'codigo' => $codigo($error['code'] ?? null),
                    'mensaje' => $limpiar($error['message'] ?? $error['description'] ?? null),
                ];
            }
        }
        // Las referencias son HMAC completos, no prefijos ni fragmentos de tokens.
        $json = json_encode($evento, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
        $f = is_link($this->archivo) ? false : @fopen($this->archivo, 'ab');
        if (!$f) return false;
        try {
            if (!flock($f, LOCK_EX)) return false;
            if ((fstat($f)['size'] ?? self::LIMITE_BYTES) + strlen($json) > self::LIMITE_BYTES) return false;
            return fwrite($f, $json) === strlen($json) && fflush($f);
        } finally { flock($f, LOCK_UN); fclose($f); }
    }
}
