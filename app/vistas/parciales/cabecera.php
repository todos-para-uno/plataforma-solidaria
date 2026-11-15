<?php
/*
 * Estructura inicial de las pantallas: título, estilos y menú compartido.
 * Abre <html>, <head>, <body> y <main>. Completá la pantalla incluyendo pie.php al final.
 *
 * La vista puede definir estas variables antes de incluir la cabecera:
 *   $tituloPagina   ?string  Título de la pestaña. Con null, se muestra solo la marca.
 *   $paginaActual   ?string  Clave de rutas.php para marcar el enlace activo. Ej.: 'explorar'.
 *   $usuarioActual  ?array   null para el menú de visitante. Para el menú de usuario:
 *                            ['nombre' => string, 'admin' => bool, 'mensajesSinLeer' => int]
 *   $rutaBase       string   URL donde está index.php, sin barra final. rutas.php la usa.
 *   $rutaAssets     string   URL de la carpeta assets, sin barra final.
 *   $estilosPagina  string[] Hojas adicionales dentro de assets/css. Ej.: ['registro.css'].
 *
 * Todas son opcionales. El punto de entrada público define $rutaBase y $rutaAssets;
 * los valores por defecto permiten abrir las vistas directamente en la vista previa local.
 * $usuarioActual solo decide qué mostrar: la autorización debe comprobarse en el servidor.
 *
 * Ejemplo desde un archivo en app/vistas/:
 *   <?php $tituloPagina = 'Explorar campañas'; $paginaActual = 'explorar';
 *         require __DIR__ . '/parciales/cabecera.php'; ?>
 *   ... contenido de la pantalla ...
 *   <?php require __DIR__ . '/parciales/pie.php'; ?>
 */
require_once __DIR__ . '/ayudantes.php';
require_once __DIR__ . '/../../../config/demo.php';
$demoEnPreparacion = demoEnPreparacion();

$rutas = require __DIR__ . '/rutas.php';
$tituloPagina = $tituloPagina ?? null;
$paginaActual = $paginaActual ?? null;
$usuarioActual = $usuarioActual ?? null;
$rutaAssets = $rutaAssets ?? '../../public_php/assets';
$estilosPagina = $estilosPagina ?? [];
$cuentaParaModal = $usuario ?? $usuarioActual;

// "Crear campaña" se muestra siempre. Sin sesión, primero hay que crear la cuenta.
// pie.php usa la misma variable para que los dos enlaces lleven al mismo lugar.
if ($usuarioActual === null) {
    $rutaCrearCampana = $rutas['registro_para_crear'];
} else {
    $rutaCrearCampana = $rutas['crear_campana'];
}

?>
<!DOCTYPE html>
<html lang="es-AR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $tituloPagina ? escapar($tituloPagina) . ' | ' : '' ?>todospara.uno</title>
    <link rel="icon" type="image/x-icon" sizes="48x48" href="<?= escapar($rutaAssets) ?>/imagenes/favicons/favicon-todosparauno-48x48.ico">
    <?php foreach ([16, 32, 48, 192, 512] as $tamanoIcono): ?>
        <link rel="icon" type="image/png" sizes="<?= $tamanoIcono ?>x<?= $tamanoIcono ?>" href="<?= escapar($rutaAssets) ?>/imagenes/favicons/favicon-todosparauno-<?= $tamanoIcono ?>x<?= $tamanoIcono ?>.png">
    <?php endforeach; ?>
    <link rel="stylesheet" href="<?= escapar($rutaAssets) ?>/css/base.css">
    <link rel="stylesheet" href="<?= escapar($rutaAssets) ?>/css/privacidad.css">
    <script src="<?= escapar($rutaAssets) ?>/js/privacidad.js" defer></script>
    <?php foreach ($estilosPagina as $hoja): ?>
        <link rel="stylesheet" href="<?= escapar($rutaAssets) ?>/css/<?= escapar($hoja) ?>">
    <?php endforeach; ?>
    <script src="<?= escapar($rutaAssets) ?>/js/base.js" defer></script>
    <?php if ($usuarioActual !== null): ?>
        <link rel="stylesheet" href="<?= escapar($rutaAssets) ?>/css/modal-cuenta.css">
        <script src="<?= escapar($rutaAssets) ?>/js/modal-cuenta.js" defer></script>
    <?php endif; ?>
</head>
<body>
<a class="saltar-contenido" href="#contenido">Ir al contenido</a>
<?php if ($demoEnPreparacion): ?>
<aside class="aviso-demo" aria-label="Estado del sitio">
    <div class="contenedor"><strong>Demo en preparación</strong> · Usá únicamente datos ficticios. No realices pagos ni vincules cuentas reales de Mercado Pago.</div>
</aside>
<?php endif; ?>

<header class="cabecera">
    <div class="contenedor cabecera-interior">
        <a class="cabecera-logo" href="<?= escapar($rutas['inicio']) ?>">
            <img src="<?= escapar($rutaAssets) ?>/imagenes/logo-todosparauno.png"
                 alt="todospara.uno, ir al inicio" width="640" height="109">
        </a>

        <button class="menu-boton" type="button" aria-expanded="false" aria-controls="menu" hidden>Menú</button>

        <nav class="menu" id="menu" aria-label="Principal">
            <ul class="menu-principal">
                <li><a href="<?= escapar($rutas['explorar']) ?>"<?= marcarActual('explorar', $paginaActual) ?>>Explorar campañas</a></li>
                <li><a href="<?= escapar($rutas['como_funciona']) ?>"<?= marcarActual('como_funciona', $paginaActual) ?>>Cómo funciona</a></li>
                <li><a href="<?= escapar($rutas['contacto']) ?>"<?= marcarActual('contacto', $paginaActual) ?>>Contacto</a></li>
            </ul>

            <ul class="menu-cuenta">
                <?php if ($usuarioActual === null): ?>
                    <li><a href="<?= escapar($rutas['ingresar']) ?>"<?= marcarActual('ingresar', $paginaActual) ?>>Ingresar</a></li>
                    <li><a href="<?= escapar($rutas['registro']) ?>"<?= marcarActual('registro', $paginaActual) ?>>Crear cuenta</a></li>
                    <li><a class="boton boton-chico" href="<?= escapar($rutaCrearCampana) ?>">Crear campaña</a></li>
                <?php else: ?>
                    <li>
                        <!-- El navegador permite abrir este menú con <details>, incluso sin JavaScript. -->
                        <details class="menu-usuario">
                            <summary><?= escapar($usuarioActual['nombre']) ?></summary>
                            <ul>
                                <li><a href="<?= escapar($rutas['perfil']) ?>" data-abrir-cuenta aria-haspopup="dialog" aria-controls="modal-cuenta"<?= marcarActual('perfil', $paginaActual) ?>>Mi cuenta</a></li>
                                <li><a href="<?= escapar($rutas['mis_campanas']) ?>"<?= marcarActual('mis_campanas', $paginaActual) ?>>Mis campañas</a></li>
                                <li><a href="<?= escapar($rutas['mis_donaciones']) ?>"<?= marcarActual('mis_donaciones', $paginaActual) ?>>Mis donaciones</a></li>
                                <li><a href="<?= escapar($rutas['mercadopago']) ?>"<?= marcarActual('mercadopago', $paginaActual) ?>>Mercado Pago</a></li>
                                <?php if (!empty($usuarioActual['admin'])): ?>
                                    <li><a href="<?= escapar($rutas['administracion']) ?>"<?= marcarActual('administracion', $paginaActual) ?>>Administración</a></li>
                                <?php endif; ?>
                                <li>
                                    <form action="<?= escapar($rutas['salir']) ?>" method="post">
                                        <input type="hidden" name="csrf_token" value="<?= escapar($csrfToken ?? '') ?>">
                                        <button class="menu-salir" type="submit">Salir</button>
                                    </form>
                                </li>
                            </ul>
                        </details>
                    </li>
                    <li><a class="boton boton-chico" href="<?= escapar($rutaCrearCampana) ?>"<?= marcarActual('crear_campana', $paginaActual) ?>>Crear campaña</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<main id="contenido" tabindex="-1">
<?php if ($usuarioActual !== null && ($_SESSION['mostrar_bienvenida'] ?? false) === true): ?>
    <?php unset($_SESSION['mostrar_bienvenida']); ?>
    <?php require __DIR__ . '/bienvenida.php'; ?>
<?php endif; ?>
