<?php
require_once __DIR__ . '/../app/seguridad/CabecerasSeguridad.php';
CabecerasSeguridad::enviar();

// Las peticiones de la aplicación entran por este archivo.
// El parámetro ?ruta=... elige la pantalla o acción, sin configurar reglas de Apache.
$ruta = $_GET['ruta'] ?? 'inicio';
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$esLectura = in_array($metodo, ['GET', 'HEAD'], true);
$vistas = [
    'inicio' => 'index.php',
    'privacidad' => 'privacidad.php',
    'terminos' => 'terminos.php',
    'preguntas_frecuentes' => 'preguntas_frecuentes.php',

    
];

// Estas rutas pasan por un controlador en lugar de abrir la vista directamente.
$rutasMercadoPago = ['mercadopago', 'mp_conectar', 'mp_retorno', 'mp_webhook', 'donar', 'pago_resultado', 'mp_verificar'];
$rutasConControlador = [
    ...$rutasMercadoPago,
    'crear_campana',
    'perfil',
    'baja_cuenta',
    'reactivar',
    'actualizar_documento',
    'actualizar_perfil',
    'imagen_perfil',
    'mis_donaciones',
    'recepcion_insumos',
    'punto_entrega',
    'campana',
    'buscador',
    'resultados_buscar',
    'registro',
    'ingresar',
    'salir',
    'mis_campanas',
    'administracion',
    'contacto',
    'banear',
    'finalizar_baneo',
    'admin_mensajes',
    'admin_usuarios',
    'admin_actividad',
    'admin_password',
    'admin_desbloquear',
];

if (!is_string($ruta) || (!in_array($ruta, $rutasConControlador, true) && !isset($vistas[$ruta]))) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Página no encontrada.';
    return;
}

$soloPost = in_array($ruta, ['salir', 'banear', 'finalizar_baneo', 'admin_password', 'admin_desbloquear', 'actualizar_documento', 'actualizar_perfil', 'baja_cuenta', 'mp_conectar', 'mp_webhook', 'mp_verificar'], true);
$aceptaPost = $soloPost || in_array($ruta, ['registro', 'ingresar', 'resultados_buscar', 'contacto', 'crear_campana', 'punto_entrega', 'recepcion_insumos', 'reactivar', 'donar'], true);
if (($soloPost && $metodo !== 'POST') || (!$esLectura && !($aceptaPost && $metodo === 'POST'))) {
    http_response_code(405);
    header('Allow: ' . ($soloPost ? 'POST' : ($aceptaPost ? 'GET, HEAD, POST' : 'GET, HEAD')));
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Método no permitido.';
    return;
}

header('Content-Type: text/html; charset=UTF-8');
$rutaBase = '.';
$rutaAssets = './assets';

// Bloquear también las solicitudes directas, antes de abrir sesión o consultar la BD.
require_once __DIR__ . '/../config/demo.php';
if (demoEnPreparacion() && in_array($ruta, ['mp_conectar', 'mp_retorno', 'donar'], true)) {
    http_response_code(403);
    header('Cache-Control: no-store');
    require __DIR__ . '/../app/vistas/demo_pausada.php';
    return;
}

// Las notificaciones externas no dependen de cookies, sesión ni CSRF de un usuario.
if ($ruta === 'mp_webhook') {
    require_once __DIR__ . '/../config/conexion.php';
    require_once __DIR__ . '/../config/mercadopago.php';
    require_once __DIR__ . '/../app/controladores/MercadoPagoController.php';
    try {
        $configMp = configuracionMercadoPago();
        $pdo = conectarBd();
        $repoMp = new MercadoPagoRepository($pdo);
        $servicioMp = new MercadoPagoServicio($repoMp, new MercadoPagoCliente(), $configMp);
        (new MercadoPagoController($repoMp, $servicioMp, $configMp, new BaneoRepository($pdo)))->webhook();
    } catch (Throwable $e) {
        http_response_code(503);
        header('Content-Type: application/json; charset=UTF-8');
        echo '{"recibido":false}';
    }
    return;
}

require_once __DIR__ . '/../app/seguridad/Csrf.php';
require_once __DIR__ . '/../app/seguridad/SesionInactiva.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start([
        'use_strict_mode' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
}
// Antes de consultar identidad o ejecutar controladores: un POST vencido nunca se procesa.
if (SesionInactiva::comprobar()) {
    header('Cache-Control: no-store');
    $rutasJson = ['admin_mensajes', 'admin_usuarios', 'admin_actividad', 'admin_password', 'admin_desbloquear', 'banear', 'finalizar_baneo'];
    $solicitaJson = str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
    if ($solicitaJson || in_array($ruta, $rutasJson, true)) {
        http_response_code(401);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['error' => 'Tu sesión venció después de 10 minutos de inactividad. Volvé a ingresar.'], JSON_UNESCAPED_UNICODE);
    } else {
        header('Location: ' . $rutaBase . '/index.php?ruta=ingresar', true, 303);
    }
    return;
}
$csrfToken = Csrf::generar();
$usuarioActual = null;
// Renovar el estado en cada petición; nunca reutilizarlo para otra cuenta.
unset($_SESSION['mercadopago_estado']);

if (isset($_SESSION['usuario_id']) || in_array($ruta, ['ingresar', 'salir', 'reactivar'], true)) {
    require_once __DIR__ . '/../config/conexion.php';
    require_once __DIR__ . '/../app/repositorios/UsuariosRepository.php';
    require_once __DIR__ . '/../app/repositorios/BaneoRepository.php';
    $usuarios = new UsuariosRepository(conectarBd());
    $baneos = new BaneoRepository(conectarBd());

    if (isset($_SESSION['usuario_id'])) {
        $usuario = is_int($_SESSION['usuario_id'])
            ? $usuarios->findById($_SESSION['usuario_id'])
            : null;
        if ($usuario === null) {
            unset($_SESSION['usuario_id']);
        } elseif ($usuarios->estadoCuenta($usuario->getId()) !== 'activa') {
            $_SESSION = [];
            session_regenerate_id(true);
            Csrf::generar();
            header('Location: ' . $rutaBase . '/index.php?ruta=ingresar', true, 303);
            return;
        } elseif ($baneos->estaBaneado($usuario->getId())) {
            // Revocar la identidad antes de ejecutar cualquier acción de la petición.
            $_SESSION = [];
            session_regenerate_id(true);
            Csrf::generar();
            http_response_code(403);
            echo 'Tu cuenta se encuentra baneada.';
            return;
        } else {
            require_once __DIR__ . '/../app/repositorios/ConfianzaRepository.php';
            $_SESSION['nivel_confianza'] = (new ConfianzaRepository(conectarBd()))->actualizar($usuario->getId());
            $usuario = $usuarios->findById($usuario->getId());
            require_once __DIR__ . '/../config/mercadopago.php';
            $configCuentaMp = configuracionMercadoPago();
            if ($configCuentaMp['habilitado']) {
                require_once __DIR__ . '/../app/repositorios/MercadoPagoRepository.php';
                $_SESSION['mercadopago_estado'] = (new MercadoPagoRepository(conectarBd()))
                    ->estadoVinculacion($usuario->getId(), $configCuentaMp['produccion']);
            }
            $usuarioActual = [
                'nombre' => $usuario->getNombre(),
                'apellido' => $usuario->getApellido(),
                'avatar' => $usuario->getAvatar(),
                'mail' => $usuario->getEmail(),
                'admin' => $usuario->getAdmin(),
            ];
        }
    }

    if (in_array($ruta, ['ingresar', 'salir'], true)) {
        require_once __DIR__ . '/../app/controladores/IngresoController.php';
        $controlador = new IngresoController($usuarios, $baneos, new EstadoAutenticacionRepository(conectarBd()));
        if ($ruta === 'salir') {
            $controlador->cerrarSesion($rutaBase);
        } elseif ($usuarioActual !== null) {
            header('Location: ' . $rutaBase . '/index.php', true, 303);
        } elseif ($metodo === 'POST') {
            $controlador->procesarIngreso($rutaBase, $rutaAssets);
        } else {
            $controlador->mostrarFormulario($rutaBase, $rutaAssets);
        }
        return;
    }
}

if (in_array($ruta, $rutasMercadoPago, true)) {
    if ($metodo === 'HEAD' && $ruta === 'mp_retorno') {
        http_response_code(405);
        header('Allow: GET');
        return;
    }
    require_once __DIR__ . '/../config/conexion.php';
    require_once __DIR__ . '/../config/mercadopago.php';
    require_once __DIR__ . '/../app/controladores/MercadoPagoController.php';
    $configMp = configuracionMercadoPago();
    $pdo = conectarBd();
    $repoMp = new MercadoPagoRepository($pdo);
    $servicioMp = new MercadoPagoServicio($repoMp, new MercadoPagoCliente(), $configMp);
    (new MercadoPagoController($repoMp, $servicioMp, $configMp, new BaneoRepository($pdo)))
        ->atender($ruta, $usuario ?? null, $rutaBase, $rutaAssets);
    return;
}

if ($ruta === 'reactivar') {
    require_once __DIR__ . '/../config/conexion.php';
    require_once __DIR__ . '/../app/controladores/ReactivarCuentaController.php';
    (new ReactivarCuentaController(conectarBd()))->atender($rutaBase, $rutaAssets);
    return;
}

if ($ruta === 'baja_cuenta') {
    require_once __DIR__ . '/../config/conexion.php';
    require_once __DIR__ . '/../app/controladores/BajaCuentaController.php';
    (new BajaCuentaController(conectarBd()))->procesar($usuario ?? null, $rutaBase);
    return;
}

if ($ruta === 'admin_mensajes') {
    require_once __DIR__ . '/../config/conexion.php';
    require_once __DIR__ . '/../app/controladores/AdministracionMensajesController.php';
    $pdo = conectarBd();
    (new AdministracionMensajesController(
        new AdministracionMensajesRepository($pdo), new UsuariosRepository($pdo)
    ))->atender();
    return;
}

if (in_array($ruta, ['admin_usuarios', 'admin_actividad', 'admin_password', 'admin_desbloquear'], true)) {
    require_once __DIR__ . '/../config/conexion.php';
    require_once __DIR__ . '/../app/controladores/AdministracionUsuariosController.php';
    $pdo = conectarBd();
    $controlador = new AdministracionUsuariosController($pdo, new UsuariosRepository($pdo),
        new EstadoAutenticacionRepository($pdo));
    if ($ruta === 'admin_usuarios') $controlador->buscar();
    elseif ($ruta === 'admin_actividad') $controlador->actividad();
    else $controlador->password($ruta === 'admin_desbloquear');
    return;
}

if (in_array($ruta, ['banear', 'finalizar_baneo'], true)) {
    require_once __DIR__ . '/../config/conexion.php';
    require_once __DIR__ . '/../app/controladores/BaneoController.php';
    $pdo = conectarBd();
    $controlador = new BaneoController(new UsuariosRepository($pdo), new BaneoRepository($pdo));
    if ($ruta === 'banear') {
        $controlador->procesarBaneo();
    } else {
        $controlador->finalizarBaneo();
    }
    return;
}

if ($ruta === 'contacto') {
    require_once __DIR__ . '/../config/conexion.php';
    require_once __DIR__ . '/../app/controladores/ContactoController.php';
    $controlador = new ContactoController(new ContactoRepository(conectarBd()));
    if ($metodo === 'POST') {
        $controlador->procesarContacto($rutaBase, $rutaAssets, $usuario ?? null);
    } else {
        $controlador->mostrarFormulario($rutaBase, $rutaAssets, $usuario ?? null);
    }
    return;
}

if ($ruta === 'crear_campana') {
    require_once __DIR__ . '/../config/conexion.php';
    require_once __DIR__ . '/../app/controladores/CrearCampanaController.php';
    (new CrearCampanaController(conectarBd()))->mostrar($usuario ?? null, $rutaBase, $rutaAssets);
    return;
}

if ($ruta === 'mis_donaciones') {
    require_once __DIR__ . '/../config/conexion.php';
    require_once __DIR__ . '/../app/controladores/MisDonacionesController.php';
    require_once __DIR__ . '/../config/mercadopago.php';
    $pdo = conectarBd();
    $historialMp = configuracionMercadoPago()['habilitado'] ? new MercadoPagoRepository($pdo) : null;
    (new MisDonacionesController(new DonacionRepository($pdo), $historialMp))->mostrar($usuario ?? null, $rutaBase, $rutaAssets);
    return;
}

if ($ruta === 'recepcion_insumos') {
    require_once __DIR__ . '/../config/conexion.php';
    require_once __DIR__ . '/../app/controladores/RecepcionInsumosController.php';
    (new RecepcionInsumosController(conectarBd()))->atender($usuario ?? null, $rutaBase, $rutaAssets);
    return;
}

if ($ruta === 'punto_entrega') {
    require_once __DIR__ . '/../config/conexion.php';
    require_once __DIR__ . '/../app/controladores/PuntoEntregaController.php';
    (new PuntoEntregaController(conectarBd()))->atender($usuario ?? null, $rutaBase, $rutaAssets);
    return;
}

if ($ruta === 'campana') {
    require_once __DIR__ . '/../config/conexion.php';
    require_once __DIR__ . '/../app/controladores/CampanaController.php';
    require_once __DIR__ . '/../app/repositorios/PuntoEntregaRepository.php';
    $pdo = conectarBd();
    $controlador = new CampanaController(
        new CampRepository($pdo), new CatCampRepository($pdo),
        new UsuariosRepository($pdo), new ValidacionesRepository($pdo),
        new ObjetivosRepository($pdo), new PuntoEntregaRepository($pdo), new CampanaImagenesRepository($pdo)
    );
    $controlador->mostrar($rutaBase, $rutaAssets, $_GET['id'] ?? null, $usuarioActual);
    return;
}

if (in_array($ruta, ['buscador', 'resultados_buscar'], true)) {
    require_once __DIR__ . '/../config/conexion.php';
    require_once __DIR__ . '/../app/controladores/BuscadorController.php';
    $pdo = conectarBd();
    $controlador = new BuscadorController(new CampRepository($pdo), new CatCampRepository($pdo), new CampanaImagenesRepository($pdo));
    // Las búsquedas nuevas usan GET. Se conserva la lectura de formularios POST anteriores.
    $controlador->mostrar($rutaBase, $rutaAssets, $metodo === 'POST' ? $_POST : $_GET,
        $ruta === 'resultados_buscar', $usuarioActual);
    return;
}

if (in_array($ruta, ['perfil', 'actualizar_documento', 'actualizar_perfil', 'imagen_perfil'], true)) {
    require_once __DIR__ . '/../config/conexion.php';
    require_once __DIR__ . '/../app/controladores/PerfilController.php';
    $controlador = new PerfilController(conectarBd());
    if ($ruta === 'actualizar_perfil') $controlador->actualizar($usuario ?? null, $rutaBase, $rutaAssets);
    elseif ($ruta === 'imagen_perfil') $controlador->imagen($usuario ?? null);
    else $controlador->mostrar($usuario ?? null, $rutaBase, $rutaAssets);
    return;
}

if (isset($vistas[$ruta])) {
    require __DIR__ . '/../app/vistas/' . $vistas[$ruta];
    return;
}

if ($ruta === 'mis_campanas') {
    require_once __DIR__ . '/../app/controladores/MisCampanasController.php';
    $controlador = new MisCampanasController();
    $controlador->mostrar($rutaBase, $rutaAssets, $usuario ?? null);
    return;
}

if ($ruta === 'registro') {
    require_once __DIR__ . '/../config/conexion.php';
    require_once __DIR__ . '/../app/repositorios/UsuariosRepository.php';
    require_once __DIR__ . '/../app/repositorios/ValidacionesRepository.php';
    require_once __DIR__ . '/../app/controladores/RegistroController.php';

    $pdo = conectarBd();

    $controlador = new RegistroController(
        new UsuariosRepository($pdo),
        new ValidacionesRepository($pdo)
    );

    if ($metodo === 'POST') {
        $controlador->procesarRegistro($rutaBase, $rutaAssets);
    } else {
        $controlador->mostrarFormulario($rutaBase, $rutaAssets);
    }

    return;
}

if ($ruta === 'administracion') {
    require_once __DIR__ . '/../config/conexion.php';
    require_once __DIR__ . '/../app/repositorios/UsuariosRepository.php';
    require_once __DIR__ . '/../app/repositorios/CampRepository.php';
    require_once __DIR__ . '/../app/controladores/AdministracionController.php';

    $pdo = conectarBd();

    $controlador = new AdministracionController(
        new UsuariosRepository($pdo),
        new CampRepository($pdo)
    );

    $controlador->mostrar(
        $rutaBase,
        $rutaAssets,
        $usuario ?? null
    );

    return;
}
