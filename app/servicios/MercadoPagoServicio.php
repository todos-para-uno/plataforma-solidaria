<?php
require_once __DIR__ . '/MercadoPagoCliente.php';
require_once __DIR__ . '/MercadoPagoSeguridad.php';
require_once __DIR__ . '/../repositorios/MercadoPagoRepository.php';
require_once __DIR__ . '/../repositorios/BaneoRepository.php';
final class MercadoPagoServicio
{
    private MercadoPagoSeguridad $seguridad;
    private bool $pruebaVerificada = false;
    public function __construct(private MercadoPagoRepository $repositorio, private MercadoPagoCliente $cliente, private array $config)
    {
        $this->seguridad = new MercadoPagoSeguridad($config['clave_cifrado']);
        if (($config['diagnostico_http'] ?? false) === true) {
            if (($config['produccion'] ?? true) !== false) throw new RuntimeException('El diagnóstico de soporte solo se habilita en pruebas.');
            $this->cliente->activarDiagnostico(new MercadoPagoDiagnostico(__DIR__ . '/../../.diagnosticos/mercadopago',
                $config['clave_cifrado'], (string) ($config['client_id'] ?? ''), (string) ($config['client_secret'] ?? '')));
        }
    }

    public function verificarConfiguracion(): void
    {
        if (!$this->config['habilitado']) throw new RuntimeException('Mercado Pago todavía no está habilitado en este entorno.');
        foreach (['client_id', 'client_secret', 'url_publica', 'clave_cifrado', 'webhook_secret'] as $campo) {
            if (!is_string($this->config[$campo]) || trim($this->config[$campo]) === '') {
                throw new RuntimeException('Falta completar la configuración de Mercado Pago en el servidor.');
            }
        }
        $url = parse_url($this->config['url_publica']);
        if (!filter_var($this->config['url_publica'], FILTER_VALIDATE_URL) || ($url['scheme'] ?? '') !== 'https'
            || isset($url['query']) || isset($url['fragment']) || isset($url['user'])
            || in_array(strtolower($url['host'] ?? ''), ['localhost', '127.0.0.1', '0.0.0.0', '[::1]'], true)) {
            throw new RuntimeException('La URL pública de Mercado Pago debe usar HTTPS y no contener parámetros.');
        }
        $this->seguridad->cifrar('comprobar');
        $modo = $this->config['modo_cobro'] ?? 'oauth';
        if (!in_array($modo, ['oauth', 'prueba_oficial'], true)) throw new RuntimeException('El modo de cobro no es válido.');
        if ($modo === 'prueba_oficial') $this->credencialPrueba();
    }

    /** Credencial fija únicamente para la demo; nunca habilita cobros reales. */
    private function credencialPrueba(): string
    {
        if ($this->config['produccion']) throw new RuntimeException('La credencial de demostración solo puede usarse en pruebas.');
        foreach (['prueba_receptor', 'prueba_application_id'] as $campo) {
            if (!is_string($this->config[$campo] ?? null) || !preg_match('/^[0-9]{1,32}$/D', $this->config[$campo])) {
                throw new RuntimeException('Falta configurar la cuenta de demostración.');
            }
        }
        if (!is_string($this->config['prueba_access_cifrado'] ?? null) || $this->config['prueba_access_cifrado'] === '') {
            throw new RuntimeException('Falta configurar la credencial de demostración.');
        }
        $token = $this->seguridad->descifrar($this->config['prueba_access_cifrado']);
        if ($token === '' || preg_match('/[\r\n]/', $token)) throw new RuntimeException('La credencial de demostración no es válida.');
        return $token;
    }

    private function verificarVendedorPrueba(): void
    {
        if ($this->pruebaVerificada) return;
        $identidad = $this->cliente->solicitar('GET', '/users/me', null, $this->credencialPrueba());
        if ((string) ($identidad['id'] ?? '') !== $this->config['prueba_receptor'] || ($identidad['site_id'] ?? '') !== 'MLA'
            || !is_array($identidad['tags'] ?? null) || !in_array('test_user', $identidad['tags'], true)) {
            throw new RuntimeException('La cuenta de demostración debe ser la cuenta vendedora de prueba de Argentina configurada.');
        }
        $this->pruebaVerificada = true;
    }

    private function tokenDelPago(array $pago): string
    {
        $origen = $pago['origen_credencial'] ?? 'oauth';
        if ($origen === 'prueba_oficial') {
            $token = $this->credencialPrueba();
            if ((bool) $pago['produccion'] || $pago['mp_receptor'] !== $this->config['prueba_receptor']
                || $pago['mp_aplicacion'] !== $this->config['prueba_application_id']) {
                throw new RuntimeException('La credencial de demostración no corresponde a este aporte.');
            }
            return $token;
        }
        if ($origen !== 'oauth') throw new RuntimeException('El aporte no tiene un origen de credencial válido.');
        return $this->token((int) $pago['id_creador'], $pago['mp_receptor']);
    }

    private function conCredencialDelPago(array $pago, string $token, Closure $operacion): mixed
    {
        if (($pago['origen_credencial'] ?? 'oauth') === 'oauth') {
            return $this->conAutorizacion((int) $pago['id_creador'], $token, $operacion);
        }
        try { return $operacion(); }
        catch (MercadoPagoErrorApi $e) {
            // Un fallo de la credencial fija no revoca ni renueva el OAuth del creador.
            if ($e->estadoHttp === 401) throw new RuntimeException('La credencial de la demo necesita revisarse.');
            throw $e;
        }
    }

    public function url(string $ruta, array $parametros = []): string
    {
        if ($ruta === 'mp_retorno') {
            return rtrim($this->config['url_publica'], '/') . '/mercadopago-retorno.php';
        }
        return rtrim($this->config['url_publica'], '/') . '/index.php?' . http_build_query(['ruta' => $ruta] + $parametros);
    }

    public function iniciarOAuth(int $usuario, string $volver): string
    {
        $this->verificarConfiguracion();
        $state = bin2hex(random_bytes(32));
        $verifier = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
        $this->repositorio->guardarEstado($state, $usuario, $this->seguridad->cifrar($verifier),
            $volver === 'crear_campana' ? 'crear_campana' : 'mercadopago');
        $_SESSION['mp_oauth'] = ['state' => $state, 'verifier' => $verifier, 'usuario' => $usuario, 'creado' => time(),
            'volver' => $volver === 'crear_campana' ? 'crear_campana' : 'mercadopago'];
        return 'https://auth.mercadopago.com/authorization?' . http_build_query([
            'client_id' => $this->config['client_id'], 'response_type' => 'code', 'platform_id' => 'mp',
            'redirect_uri' => $this->url('mp_retorno'), 'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ]);
    }

    public function terminarOAuth(int $usuario, array $query): string
    {
        $this->verificarConfiguracion();
        $pendiente = $_SESSION['mp_oauth'] ?? null;
        if (!is_array($pendiente) || !is_string($query['state'] ?? null)
            || !hash_equals($pendiente['state'], $query['state']) || $pendiente['usuario'] !== $usuario
            || time() - $pendiente['creado'] > 600) {
            throw new InvalidArgumentException('La vinculación venció o no corresponde a esta sesión. Iniciala nuevamente.');
        }
        $estado = $this->repositorio->consumirEstado($query['state'], $usuario);
        unset($_SESSION['mp_oauth']); // Consumir antes de intercambiar: un solo uso.
        if (isset($query['error'])) throw new InvalidArgumentException('La conexión con Mercado Pago no fue autorizada. Podés intentarlo nuevamente.');
        if (!is_string($query['code'] ?? null) || $query['code'] === '' || strlen($query['code']) > 2048) {
            throw new InvalidArgumentException('No se recibió un código de autorización válido.');
        }
        $datos = $this->cliente->solicitar('POST', '/oauth/token', [
            'client_id' => $this->config['client_id'], 'client_secret' => $this->config['client_secret'],
            'grant_type' => 'authorization_code', 'code' => $query['code'],
            'redirect_uri' => $this->url('mp_retorno'), 'code_verifier' => $this->seguridad->descifrar($estado['verifier_cifrado']),
            // Orders usa credenciales normales de usuarios de prueba. El entorno
            // se verifica por /users/me; test_token=true genera otro tipo de token.
            'test_token' => false,
        ]);
        $this->repositorio->transaccion(function () use ($usuario, $datos): void {
            $cuenta = $this->repositorio->cuenta($usuario, true);
            $this->guardarAutorizacion($usuario, $datos, $cuenta);
        });
        return $pendiente['volver'];
    }

    private function guardarAutorizacion(int $usuario, array $datos, ?array $anterior, bool $renovacion = false): void
    {
        $faltantes = [];
        foreach (['access_token', 'refresh_token', 'user_id', 'expires_in'] as $campo) {
            if (!array_key_exists($campo, $datos)) $faltantes[] = $campo;
        }
        if ($faltantes !== []) {
            // Solo nombres de una lista fija: nunca incluir valores ni claves del proveedor.
            throw new RuntimeException('La autorización de Mercado Pago llegó incompleta. Campos ausentes: ' . implode(', ', $faltantes) . '.');
        }
        $scopes = is_string($datos['scope'] ?? null) ? preg_split('/\s+/', trim($datos['scope'])) : [];
        // Split 1:1 documenta "offline_access payments write"; otras respuestas usan read.
        $lecturaPermitida = in_array('read', $scopes, true) || in_array('payments', $scopes, true);
        if (!is_string($datos['token_type'] ?? null) || strtolower($datos['token_type']) !== 'bearer'
            || !$lecturaPermitida || array_diff(['write', 'offline_access'], $scopes) !== []) {
            throw new InvalidArgumentException('La autorización necesita un token Bearer con permisos de lectura, escritura y renovación. Volvé a conectar Mercado Pago.');
        }
        if (!is_string($datos['access_token']) || $datos['access_token'] === '' || preg_match('/[\r\n]/', $datos['access_token'])
            || !is_string($datos['refresh_token']) || $datos['refresh_token'] === ''
            || !ctype_digit((string) $datos['user_id']) || strlen((string) $datos['user_id']) > 32
            || (array_key_exists('live_mode', $datos) && !is_bool($datos['live_mode']))
            || !is_int($datos['expires_in']) || $datos['expires_in'] < 1) {
            throw new RuntimeException('La cuenta o el entorno autorizado no coincide con la configuración.');
        }
        // live_mode puede omitirse: no inferir el entorno desde su ausencia ni
        // desde el prefijo del token. Al vincular se comprueba la identidad remota;
        // al renovar se conserva el entorno de la identidad previamente verificada.
        if ($renovacion) {
            // La identidad ya se comprobó al vincular. No agregar llamadas de red entre
            // la rotación remota y el guardado de ambos tokens.
            $produccion = (bool) $anterior['produccion'];
        } else {
            $identidad = $this->cliente->solicitar('GET', '/users/me', null, $datos['access_token']);
            $esPrueba = is_array($identidad['tags'] ?? null) && in_array('test_user', $identidad['tags'], true);
            $produccion = !$esPrueba;
            if ((string) ($identidad['id'] ?? '') !== (string) $datos['user_id'] || ($identidad['site_id'] ?? null) !== 'MLA'
                || $produccion !== $this->config['produccion']) {
                throw new RuntimeException('La cuenta debe ser de Argentina y corresponder al entorno configurado.');
            }
        }
        if ($anterior !== null && ($anterior['mp_usuario'] !== (string) $datos['user_id'] || (bool) $anterior['produccion'] !== $produccion)) {
            $mensaje = 'Este usuario ya tiene vinculada otra cuenta o entorno. No se reemplazó su autorización.';
            // Mostrar solo un alias de prueba con formato conocido, ya validado
            // por /users/me. Nunca incluir IDs, tokens ni la respuesta completa.
            if (!$renovacion && !$produccion && is_string($identidad['nickname'] ?? null)
                && preg_match('/^TESTUSER[0-9]{1,40}$/D', $identidad['nickname'])) {
                $mensaje .= ' Cuenta de prueba recibida en este intento: ' . $identidad['nickname'] . '.';
            }
            $mensaje .= $anterior['mp_usuario'] !== (string) $datos['user_id']
                ? ' Diferencia detectada: cuenta.' : ' Diferencia detectada: entorno.';
            throw new InvalidArgumentException($mensaje);
        }
        $this->repositorio->guardarCuenta($usuario, [
            'mp_usuario' => (string) $datos['user_id'], 'produccion' => $produccion,
            'access_cifrado' => $this->seguridad->cifrar($datos['access_token']),
            'refresh_cifrado' => $this->seguridad->cifrar($datos['refresh_token']),
            'vence_en' => time() + min($datos['expires_in'], 31536000),
            'scope' => implode(' ', $scopes),
        ]);
    }

    public function token(int $usuario, ?string $receptor = null): string
    {
        // Bloquear la fila evita dos renovaciones concurrentes con el mismo refresh token.
        $token = $this->repositorio->transaccion(function () use ($usuario, $receptor): ?string {
            $cuenta = $this->repositorio->cuenta($usuario, true);
            if ($cuenta === null || (bool) $cuenta['produccion'] !== $this->config['produccion']
                || ($receptor !== null && $cuenta['mp_usuario'] !== $receptor)) {
                throw new RuntimeException('El creador necesita conectar su cuenta de Mercado Pago.');
            }
            if ((bool) $cuenta['requiere_reautorizar']) return null;
            if ((int) $cuenta['vence_en'] <= time() + 300) {
                try {
                    $datos = $this->cliente->solicitar('POST', '/oauth/token', [
                        'client_id' => $this->config['client_id'], 'client_secret' => $this->config['client_secret'],
                        'grant_type' => 'refresh_token', 'refresh_token' => $this->seguridad->descifrar($cuenta['refresh_cifrado']),
                        'test_token' => false,
                    ]);
                    $this->guardarAutorizacion($usuario, $datos, $cuenta, true);
                } catch (MercadoPagoErrorApi $e) {
                    if (!$e->requiereReautorizar(true)) throw $e;
                    $this->repositorio->marcarReautorizacion($usuario);
                    return null;
                } catch (InvalidArgumentException $e) {
                    $this->repositorio->marcarReautorizacion($usuario);
                    return null;
                }
                return $datos['access_token'];
            }
            return $this->seguridad->descifrar($cuenta['access_cifrado']);
        });
        // Lanzar después del commit: el estado de reconexión no debe revertirse.
        if ($token === null) throw new RuntimeException('El creador necesita volver a conectar su cuenta de Mercado Pago para recibir o verificar aportes.');
        return $token;
    }

    private function conAutorizacion(int $usuario, string $token, Closure $operacion): mixed
    {
        try {
            return $operacion();
        } catch (MercadoPagoErrorApi $e) {
            if (!$e->requiereReautorizar(false)) throw $e;
            // La transacción del pago ya terminó. No invalidar una autorización
            // nueva si otra solicitud la renovó mientras esta usaba el token anterior.
            $this->repositorio->transaccion(function () use ($usuario, $token): void {
                $cuenta = $this->repositorio->cuenta($usuario, true);
                if ($cuenta !== null && hash_equals($this->seguridad->descifrar($cuenta['access_cifrado']), $token)) {
                    $this->repositorio->marcarReautorizacion($usuario);
                }
            });
            throw new RuntimeException('Mercado Pago rechazó la autorización. El creador debe revisar la conexión de su cuenta.');
        }
    }

    public function crearPago(?int $usuario, string $mail, int $campanaId, string $monto, string $referencia, ?string $invitadoHash = null): string
    {
        $this->verificarConfiguracion();
        if (!filter_var($mail, FILTER_VALIDATE_EMAIL) || strlen($mail) > 254 || preg_match('/[\r\n]/', $mail)) {
            throw new InvalidArgumentException('Ingresá un correo electrónico válido para continuar con el pago.');
        }
        if ($usuario === null && (!is_string($invitadoHash) || !preg_match('/^[a-f0-9]{64}$/D', $invitadoHash))) {
            throw new InvalidArgumentException('No se pudo identificar la sesión del aporte. Recargá el formulario.');
        }
        $centavos = MercadoPagoSeguridad::centavos($monto);
        if ($centavos <= 0) throw new InvalidArgumentException('El monto debe ser mayor a cero.');
        $monto = MercadoPagoSeguridad::pesos($centavos);
        if (!preg_match('/^[a-f0-9-]{36}$/D', $referencia)) throw new InvalidArgumentException('Intento de pago inválido.');
        $campana = $this->repositorio->campana($campanaId);
        if ($campana === null || !$campana['monetaria'] || $campana['estado'] !== 'activa') {
            throw new InvalidArgumentException('Esta campaña no puede recibir aportes de dinero.');
        }
        $cuenta = $this->repositorio->cuenta((int) $campana['owner_id']);
        if ($cuenta === null || (bool) $cuenta['produccion'] !== $this->config['produccion']) {
            throw new RuntimeException('El creador todavía no conectó su cuenta para recibir donaciones.');
        }
        $origen = $this->config['modo_cobro'] ?? 'oauth';
        $aplicacion = $this->config['client_id'];
        if ($origen === 'prueba_oficial') {
            if ($cuenta['mp_usuario'] !== $this->config['prueba_receptor']) {
                throw new RuntimeException('Esta campaña no usa la cuenta vendedora habilitada para la demo de pagos.');
            }
            $this->verificarVendedorPrueba();
            $aplicacion = $this->config['prueba_application_id'];
        }
        $pago = $this->repositorio->crearIntento($referencia, $usuario, $campana, $cuenta, $monto, $mail, $invitadoHash, $origen, $aplicacion);
        // El intento se persiste ANTES de llamar a la API. Un error/timeout conserva la clave de reintento.
        // Confirmar la renovación en su propia transacción antes de intentar el cobro.
        $token = $this->tokenDelPago($pago);
        return $this->conCredencialDelPago($pago, $token, fn () => $this->repositorio->transaccion(function () use ($referencia, $mail, $campana, $token): string {
            $pago = $this->repositorio->pago($referencia, true);
            if ($pago['order_id'] !== null) return $pago['checkout_url'];
            $retorno = $this->url('pago_resultado', ['referencia' => $referencia]);
            $payload = [
                'type' => 'online', 'processing_mode' => 'manual', 'total_amount' => $pago['monto'],
                'capture_mode' => 'automatic_async', 'external_reference' => $referencia,
                'items' => [['title' => 'Aporte a ' . $campana['nombre'], 'unit_price' => $pago['monto'], 'quantity' => 1]],
                'config' => ['online' => ['success_url' => $retorno, 'failure_url' => $retorno, 'pending_url' => $retorno, 'auto_return' => 'all']],
            ];
            // En la demo, como en el control B, el checkout pide los datos del pagador.
            if ($pago['origen_credencial'] === 'oauth') $payload['payer'] = ['email' => $pago['correo_donante']];
            $order = $this->cliente->solicitar('POST', '/v1/orders', $payload, $token, $referencia);
            $id = $order['id'] ?? null;
            $url = $order['checkout_url'] ?? null;
            if (!is_string($id) || !preg_match('/^ORD[A-Z0-9]{1,60}$/D', $id) || !self::checkoutValido($url)) {
                throw new RuntimeException('No se recibió un enlace de pago válido. Reintentá este mismo aporte.');
            }
            $this->verificarOrder($pago, $order, $id);
            $this->repositorio->guardarOrder($referencia, $id, $url);
            return $url;
        }));
    }

    private function verificarOrder(array $pago, array $order, string $id): void
    {
        if (($order['id'] ?? null) !== $id || ($order['external_reference'] ?? null) !== $pago['referencia']
            || (string) ($order['user_id'] ?? '') !== $pago['mp_receptor'] || ($order['currency'] ?? null) !== 'ARS'
            || ($order['type'] ?? null) !== 'online' || ($order['processing_mode'] ?? null) !== 'manual' || self::centavosApi($order['total_amount'] ?? null) !== MercadoPagoSeguridad::centavos($pago['monto'])
            || (isset($order['integration_data']['application_id']) && (string) $order['integration_data']['application_id'] !== ($pago['mp_aplicacion'] ?? $this->config['client_id']))
            || (bool) $pago['produccion'] !== $this->config['produccion']) {
            throw new RuntimeException('La operación no coincide con el aporte registrado. No se acreditó.');
        }
    }

    public function sincronizar(string $referencia): void
    {
        $this->verificarConfiguracion();
        $actual = $this->repositorio->pago($referencia);
        if ($actual === null || $actual['order_id'] === null) return;
        $token = $this->tokenDelPago($actual);
        $this->conCredencialDelPago($actual, $token, fn () => $this->repositorio->transaccion(function () use ($referencia, $token): void {
            $pago = $this->repositorio->pago($referencia, true);
            if ($pago === null || $pago['order_id'] === null) return;
            // Consultar DESPUÉS de bloquear evita aplicar dos snapshots en orden inverso.
            $order = $this->cliente->solicitar('GET', '/v1/orders/' . $pago['order_id'], null,
                $token);
            $this->verificarOrder($pago, $order, $pago['order_id']);
            $fecha = $order['last_updated_date'] ?? null;
            if (is_string($fecha)) {
                $segundos = strtotime($fecha);
                if ($segundos === false) throw new RuntimeException('La fecha de la order no es válida.');
                $version = $segundos * 1000 + (int) (new DateTimeImmutable($fecha))->format('v');
            } elseif (isset($order['version']) && is_int($order['version']) && $order['version'] > 0) {
                $version = $order['version'];
            } else {
                throw new RuntimeException('La order no incluye una versión verificable.');
            }
            if ($version > 0 && $version < (int) $pago['version_mp']) return;
            $estado = $order['status'] ?? '';
            $detalle = $order['status_detail'] ?? '';
            if (!in_array($estado, ['created', 'processing', 'processed', 'action_required', 'failed', 'canceled', 'refunded', 'charged_back', 'expired'], true) || !is_string($detalle) || strlen($estado) > 40 || strlen($detalle) > 80) {
                throw new RuntimeException('Estado de pago inválido.');
            }
            $anterior = MercadoPagoSeguridad::centavos($pago['acreditado']);
            $acreditado = $anterior;
            if ($estado === 'processed' && in_array($detalle, ['accredited', 'partially_refunded'], true)) {
                $total = self::centavosApi($order['total_paid_amount'] ?? null);
                if ($total !== MercadoPagoSeguridad::centavos($pago['monto'])) throw new RuntimeException('El importe pagado no coincide.');
                $reembolsado = 0;
                if ($detalle === 'partially_refunded') {
                    $devoluciones = $order['transactions']['refunds'] ?? [];
                    if (!is_array($devoluciones) || $devoluciones === []) throw new RuntimeException('No se pudo verificar el reembolso parcial.');
                    $ids = [];
                    foreach ($devoluciones as $devolucion) {
                        if (!is_array($devolucion) || !is_string($devolucion['id'] ?? null)
                            || !preg_match('/^REF[A-Z0-9]{1,60}$/D', $devolucion['id'])
                            || isset($ids[$devolucion['id']])) throw new RuntimeException('Identificador de reembolso inválido o duplicado.');
                        $ids[$devolucion['id']] = true;
                        if (($devolucion['status'] ?? null) !== 'processed') continue;
                        $importe = self::centavosApi($devolucion['amount'] ?? null);
                        if ($importe <= 0 || $importe > $total - $reembolsado) throw new RuntimeException('Importe de reembolso inválido.');
                        $reembolsado += $importe;
                    }
                    if ($reembolsado <= 0 || $reembolsado >= $total) throw new RuntimeException('Reembolso parcial inválido.');
                }
                $acreditado = $total - $reembolsado;
                // Un snapshot antiguo no puede restaurar importes reembolsados.
                if (in_array($pago['estado'], ['refunded', 'charged_back'], true)
                    || ($pago['detalle'] === 'partially_refunded' && $acreditado > $anterior)) return;
            } elseif (in_array($estado, ['refunded', 'charged_back'], true)) {
                $acreditado = 0;
            } elseif ($anterior > 0 || in_array($pago['estado'], ['refunded', 'charged_back'], true)) {
                return; // No degradar un pago acreditado a un estado previo.
            }
            $this->repositorio->acreditarOrder($pago, $acreditado, $estado, $detalle, max($version, (int) $pago['version_mp']));
        }));
    }

    public static function checkoutValido(mixed $url): bool
    {
        if (!is_string($url) || preg_match('/[\r\n]/', $url)) return false;
        $partes = parse_url($url);
        return ($partes['scheme'] ?? '') === 'https' && ($partes['host'] ?? '') === 'www.mercadopago.com.ar'
            && !isset($partes['user']) && !isset($partes['port']) && str_starts_with($partes['path'] ?? '', '/checkout/');
    }

    /** La API puede devolver dinero como número JSON; normalizar sin redondear entradas de usuario. */
    private static function centavosApi(mixed $valor): int
    {
        if (is_int($valor) || is_float($valor)) $valor = (string) $valor;
        return MercadoPagoSeguridad::centavos($valor);
    }

    /** El aviso solo identifica la order; la acreditación consulta sus datos reales. */
    public function procesarNotificacion(array $evento): void
    {
        $pago = $this->repositorio->pagoPorOrder($evento['order_id']);
        if ($pago === null || $pago['mp_receptor'] !== $evento['mp_usuario']) {
            throw new RuntimeException('No se encontró la order del receptor.');
        }
        $this->sincronizar($pago['referencia']);
    }
}
