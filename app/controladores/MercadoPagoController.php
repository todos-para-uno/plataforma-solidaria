<?php
require_once __DIR__ . '/../servicios/MercadoPagoServicio.php';
require_once __DIR__ . '/../servicios/ReglasPrivacidad.php';
require_once __DIR__ . '/../modelos/Usuarios.php';
require_once __DIR__ . '/../seguridad/Csrf.php';
final class MercadoPagoController
{
    public function __construct(private MercadoPagoRepository $repositorio, private MercadoPagoServicio $servicio, private array $config, private BaneoRepository $baneos) {}

    public function atender(string $ruta, ?Usuario $usuario, string $rutaBase = '.', string $rutaAssets = './assets'): void
    {
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        if ($usuario === null && !in_array($ruta, ['donar', 'pago_resultado', 'mp_verificar'], true)) {
            header('Location: ' . $rutaBase . '/index.php?ruta=ingresar', true, 303);
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !Csrf::validar($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo 'La solicitud no es válida. Recargá la página e intentá nuevamente.';
            return;
        }
        $usuarioActual = $usuario === null ? null : ['nombre' => $usuario->getNombre(), 'mail' => $usuario->getEmail(), 'admin' => $usuario->getAdmin()];
        $config = $this->config;
        $csrfToken = Csrf::generar();
        $mensaje = $_SESSION['mp_mensaje'] ?? null;
        unset($_SESSION['mp_mensaje']);
        try {
            if ($ruta === 'mp_conectar') {
                if (($this->config['diagnostico_oauth'] ?? false) && ($_POST['continuar_oauth'] ?? null) === '1') {
                    $pendiente = $_SESSION['mp_oauth'] ?? null;
                    if (!is_array($pendiente) || ($pendiente['usuario'] ?? null) !== $usuario->getId()
                        || time() - ($pendiente['creado'] ?? 0) > 600 || !is_string($pendiente['url_diagnostico'] ?? null)) {
                        throw new InvalidArgumentException('El diagnóstico venció. Iniciá nuevamente la conexión.');
                    }
                    $url = $pendiente['url_diagnostico'];
                    unset($_SESSION['mp_oauth']['url_diagnostico']);
                    header('Location: ' . $url, true, 303);
                    return;
                }
                ReglasPrivacidad::exigir($_POST, 'acepta_mercadopago');
                $url = $this->repositorio->confirmarVinculacion($usuario->getId(), fn () => $this->servicio->iniciarOAuth($usuario->getId(), is_string($_POST['volver'] ?? null) ? $_POST['volver'] : 'mercadopago'));
                if ($this->config['diagnostico_oauth'] ?? false) {
                    // Analizar el enlace real generado; nunca volcar la URL ni la sesión completas.
                    $_SESSION['mp_oauth']['url_diagnostico'] = $url;
                    $partes = parse_url($url);
                    parse_str($partes['query'] ?? '', $parametros);
                    $pendiente = $_SESSION['mp_oauth'];
                    $challenge = rtrim(strtr(base64_encode(hash('sha256', $pendiente['verifier'], true)), '+/', '-_'), '=');
                    $diagnostico = [
                        'Fecha UTC' => gmdate('Y-m-d H:i:s', $pendiente['creado']),
                        'Endpoint' => ($partes['scheme'] ?? '') . '://' . ($partes['host'] ?? '') . ($partes['path'] ?? ''),
                        'client_id' => $parametros['client_id'] ?? '(ausente)',
                        'redirect_uri (decodificado)' => $parametros['redirect_uri'] ?? '(ausente)',
                        'response_type' => $parametros['response_type'] ?? '(ausente)',
                        'platform_id' => $parametros['platform_id'] ?? '(ausente)',
                        'code_challenge_method' => $parametros['code_challenge_method'] ?? '(ausente)',
                        'Entorno local' => $this->config['produccion'] ? 'Producción' : 'Prueba',
                        'Client ID numérico y sin espacios' => ctype_digit($parametros['client_id'] ?? '') ? 'Correcto' : 'Falla',
                        'Callback coincide con el configurado localmente' => ($parametros['redirect_uri'] ?? null) === $this->servicio->url('mp_retorno') ? 'Correcto' : 'Falla',
                        'State coincide con la sesión' => hash_equals($pendiente['state'], $parametros['state'] ?? '') ? 'Correcto' : 'Falla',
                        'Verifier: formato y longitud PKCE' => preg_match('/^[A-Za-z0-9._~-]{43,128}$/D', $pendiente['verifier']) ? 'Correcto' : 'Falla',
                        'Challenge S256 coincide con el verifier' => ($parametros['code_challenge_method'] ?? null) === 'S256'
                            && hash_equals($challenge, $parametros['code_challenge'] ?? '') ? 'Correcto' : 'Falla',
                    ];
                    require __DIR__ . '/../vistas/mercadopago_diagnostico.php';
                    return;
                }
                header('Location: ' . $url, true, 303);
                return;
            }
            if ($ruta === 'mp_retorno') {
                $volver = $this->servicio->terminarOAuth($usuario->getId(), $_GET);
                $_SESSION['mp_mensaje'] = 'Tu cuenta de Mercado Pago quedó conectada.';
                header('Location: ' . $rutaBase . '/index.php?ruta=' . $volver, true, 303);
                return;
            }
            if ($ruta === 'mis_donaciones') {
                $donaciones = $this->repositorio->historial($usuario->getId());
                require __DIR__ . '/../vistas/mis_donaciones.php';
                return;
            }
            if (in_array($ruta, ['pago_resultado', 'mp_verificar'], true)) {
                $ref = $ruta === 'mp_verificar' ? ($_POST['referencia'] ?? null) : ($_GET['referencia'] ?? null);
                $pago = is_string($ref) ? $this->repositorio->pago($ref) : null;
                if ($pago === null || !$this->puedeVerPago($pago, $usuario)) {
                    http_response_code(404); echo 'Aporte no encontrado.'; return;
                }
                if ($ruta === 'mp_verificar') {
                    $this->servicio->sincronizar($ref);
                    header('Location: ' . $rutaBase . '/index.php?ruta=pago_resultado&referencia=' . rawurlencode($ref), true, 303);
                    return;
                }
                $errorConsulta = null;
                try {
                    $this->servicio->sincronizar($ref);
                    $pago = $this->repositorio->pago($ref);
                } catch (Throwable $e) {
                    $errorConsulta = 'Todavía no pudimos actualizar el estado. Usá Consultar estado para reintentar.';
                }
                $telefonoCreador = $this->repositorio->telefonoCreador($pago);
                require __DIR__ . '/../vistas/pago_resultado.php';
                return;
            }
            if ($ruta === 'donar') {
                $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $campana = $id === false ? null : $this->repositorio->campana($id);
                if ($campana === null || !$campana['monetaria'] || $campana['estado'] !== 'activa' || $this->baneos->estaBaneado((int) $campana['owner_id'])) {
                    http_response_code(404); echo 'Campaña no disponible para recibir aportes.'; return;
                }
                $this->servicio->verificarConfiguracion();
                $monto = '';
                $mailDonante = $usuario?->getEmail() ?? '';
                if ($usuario === null && !is_string($_SESSION['mp_invitado'] ?? null)) {
                    $_SESSION['mp_invitado'] = bin2hex(random_bytes(32));
                }
                $invitadoHash = $usuario === null ? hash('sha256', $_SESSION['mp_invitado']) : null;
                $error = null;
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    $referencia = $_POST['referencia'] ?? null;
                    $intento = is_string($referencia) ? ($_SESSION['mp_intentos'][$referencia] ?? null) : null;
                    if (!is_array($intento) || $intento['campana'] !== $id || $intento['usuario'] !== $usuario?->getId() || ($intento['invitado'] ?? null) !== $invitadoHash || time() - $intento['creado'] > 7200) {
                        http_response_code(403); echo 'El formulario venció. Abrí nuevamente la campaña.'; return;
                    }
                    $monto = is_string($_POST['monto'] ?? null) ? trim($_POST['monto']) : '';
                    $mailDonante = $usuario?->getEmail() ?? (is_string($_POST['mail'] ?? null) ? trim($_POST['mail']) : '');
                    try {
                        $url = $this->servicio->crearPago($usuario?->getId(), $mailDonante, $id, $monto, $referencia, $invitadoHash);
                        header('Location: ' . $url, true, 303);
                        return;
                    } catch (PDOException $e) {
                        throw $e;
                    } catch (InvalidArgumentException | RuntimeException $e) {
                        // Los errores propios nunca incluyen respuestas ni credenciales del proveedor.
                        $error = $e->getMessage();
                        http_response_code($e instanceof InvalidArgumentException ? 422 : 503);
                    }
                } else {
                    $referencia = MercadoPagoSeguridad::uuid();
                    $_SESSION['mp_intentos'] = array_slice($_SESSION['mp_intentos'] ?? [], -19, null, true);
                    $_SESSION['mp_intentos'][$referencia] = ['campana' => $id, 'usuario' => $usuario?->getId(), 'invitado' => $invitadoHash, 'creado' => time()];
                }
                require __DIR__ . '/../vistas/donar.php';
                return;
            }
            // Pantalla de vinculación: no consultar tablas nuevas mientras falta configurar el entorno.
            $configurada = false;
            $cuenta = null;
            $error = null;
            try {
                $this->servicio->verificarConfiguracion();
                $cuenta = $this->repositorio->cuenta($usuario->getId());
                $configurada = true;
            } catch (RuntimeException $e) {
                $error = 'La conexión con Mercado Pago todavía está en preparación. Podés seguir usando tu cuenta.';
            }
            require __DIR__ . '/../vistas/mercadopago.php';
        } catch (PDOException $e) {
            http_response_code(503);
            $error = 'No pudimos guardar o consultar la operación. Revisá la configuración y la migración de Mercado Pago.';
            require __DIR__ . '/../vistas/mercadopago_error.php';
        } catch (InvalidArgumentException | RuntimeException $e) {
            http_response_code($e instanceof InvalidArgumentException ? 422 : 503);
            $error = $e->getMessage();
            require __DIR__ . '/../vistas/mercadopago_error.php';
        }
    }

    private function puedeVerPago(array $pago, ?Usuario $usuario): bool
    {
        if ($pago['id_usuario'] !== null) {
            return $usuario !== null && (int) $pago['id_usuario'] === $usuario->getId();
        }
        $clave = $_SESSION['mp_invitado'] ?? null;
        return is_string($clave) && is_string($pago['invitado_hash'] ?? null)
            && hash_equals($pago['invitado_hash'], hash('sha256', $clave));
    }

    public function webhook(?string $cuerpo = null): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        try {
            $this->servicio->verificarConfiguracion();
            // PHP normaliza data.id a data_id en la query. Ese es el ID cubierto por la firma.
            $id = $_GET['data_id'] ?? null;
            if (!is_string($id) || !preg_match('/^ORD[A-Z0-9]{1,60}$/D', $id)
                || !MercadoPagoSeguridad::firmaValida($id, $_SERVER['HTTP_X_SIGNATURE'] ?? null,
                    $_SERVER['HTTP_X_REQUEST_ID'] ?? null, $this->config['webhook_secret'])) {
                http_response_code(401); echo '{"recibido":false}'; return;
            }
            $cuerpo ??= file_get_contents('php://input', false, null, 0, 65537);
            if (!is_string($cuerpo) || strlen($cuerpo) > 65536) {
                http_response_code(400); echo '{"recibido":false}'; return;
            }
            $evento = json_decode($cuerpo, true);
            if (!is_array($evento) || ($evento['type'] ?? null) !== 'order'
                || !is_array($evento['data'] ?? null) || !is_scalar($evento['data']['id'] ?? null)
                || (string) $evento['data']['id'] !== $id || !is_scalar($evento['user_id'] ?? null)
                || !preg_match('/^[0-9]{1,32}$/D', (string) $evento['user_id'])) {
                http_response_code(400); echo '{"recibido":false}'; return;
            }
            $pagoNotificado = $this->repositorio->pagoPorOrder($id);
            $aplicacionEsperada = $pagoNotificado['mp_aplicacion'] ?? $this->config['client_id'];
            if ((isset($evento['application_id']) && (string) $evento['application_id'] !== $aplicacionEsperada)
                || (isset($evento['live_mode']) && $evento['live_mode'] !== $this->config['produccion'])) {
                http_response_code(400); echo '{"recibido":false}'; return;
            }
            // Guardar antes de responder; no hacer llamadas a Mercado Pago en esta petición.
            // user_id solo enruta la consulta: el worker comprueba el receptor y referencia reales.
            $this->repositorio->encolarNotificacion($id, (string) $evento['user_id']);
            http_response_code(200);
            echo '{"recibido":true}';
        } catch (Throwable $e) {
            http_response_code(503); echo '{"recibido":false}';
        }
    }
}
