<?php
// Destinos de los enlaces compartidos. cabecera.php guarda este arreglo en $rutas.
// Para cambiar un destino, modificá su valor acá: las vistas que lo usan toman el cambio.
// '#' indica una funcionalidad pendiente. Al agregar su URL, implementá también
// la ruta en public_php/index.php; este arreglo por sí solo no crea la pantalla.

$rutaEntrada = ($rutaBase ?? '../../public_php') . '/index.php';

return [
    'inicio'          => $rutaEntrada,
    'explorar'        => $rutaEntrada . '?ruta=buscador',
    'resultados_buscar' => $rutaEntrada . '?ruta=resultados_buscar',
    'como_funciona'   => $rutaEntrada . '?ruta=preguntas_frecuentes',
    'privacidad' => $rutaEntrada . '?ruta=privacidad',
    'terminos' => $rutaEntrada . '?ruta=terminos',
    'contacto'        => $rutaEntrada . '?ruta=contacto',
    'ingresar'        => $rutaEntrada . '?ruta=ingresar',
    'registro'        => $rutaEntrada . '?ruta=registro',
    // Sin sesión, "Crear campaña" lleva a Crear cuenta con un aviso que explica por qué.
    'registro_para_crear' => $rutaEntrada . '?ruta=registro&motivo=crear_campana',
    'campana'         => $rutaEntrada . '?ruta=campana',
    'crear_campana'   => $rutaEntrada . '?ruta=crear_campana',
    'mis_campanas'    => $rutaEntrada . '?ruta=mis_campanas',
    'mis_donaciones'  => $rutaEntrada . '?ruta=mis_donaciones',
    'mercadopago' => $rutaEntrada . '?ruta=mercadopago',
    'mp_conectar' => $rutaEntrada . '?ruta=mp_conectar',
    'donar' => $rutaEntrada . '?ruta=donar',
    'mp_verificar' => $rutaEntrada . '?ruta=mp_verificar',
    'mensajes'        => '#',
    'administracion'  => $rutaEntrada . '?ruta=administracion',
    'perfil'          => $rutaEntrada . '?ruta=perfil',
    'actualizar_perfil' => $rutaEntrada . '?ruta=actualizar_perfil',
    'imagen_perfil' => $rutaEntrada . '?ruta=imagen_perfil',
    'salir'           => $rutaEntrada . '?ruta=salir',
    'preguntas'       => $rutaEntrada . '?ruta=preguntas_frecuentes',
];
