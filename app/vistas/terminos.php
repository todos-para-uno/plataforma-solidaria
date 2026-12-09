<?php
require_once __DIR__ . '/../servicios/ReglasPrivacidad.php';
$tituloPagina = 'Reglas de publicación';
require __DIR__ . '/parciales/cabecera.php';
?>
<section class="seccion"><div class="contenedor privacidad-lectura">
    <p class="confirmar-campana__paso">Una comunidad que se cuida</p>
    <h1>Reglas para compartir una campaña</h1>
    <p>Estas reglas explican qué aceptás al publicar una campaña en todospara.uno.</p>
    <p class="campo-ayuda">Versión <?= escapar(ReglasPrivacidad::VERSION) ?>.</p>
    <h2>Contá con claridad qué necesitás</h2>
    <p>Publicá información veraz sobre la finalidad, el objetivo y el tipo de ayuda. Usá imágenes que tengas derecho a compartir y evitá exponer documentos o datos privados de otras personas.</p>
    <h2>Qué verá la comunidad</h2>
    <p>El contenido de la campaña, tu nombre, tu nivel de confianza y el progreso son públicos. Tu documento no se muestra. El nivel de confianza se basa en los datos y la actividad registrados, y no certifica oficialmente la identidad ni garantiza el resultado de una campaña.</p>
    <h2>Campañas de dinero</h2>
    <p>Los aportes se pagan en Mercado Pago y se suman al progreso cuando el servidor confirma la acreditación. Un pago pendiente o rechazado no se cuenta como recibido. Las comisiones propias de Mercado Pago se rigen por sus condiciones; todospara.uno no agrega una comisión de plataforma.</p>
    <p>Si cargaste un teléfono, quienes tengan un aporte monetario confirmado en esa campaña pueden verlo para contactar con vos. El CBU/CVU es opcional y no reemplaza la confirmación de un pago.</p>
    <h2>Campañas de insumos</h2>
    <p>El punto de entrega será público. Elegí un lugar adecuado para compartir y mantené clara la información de horarios y referencias. El creador registra los insumos efectivamente recibidos.</p>
    <h2>Antes de publicar</h2>
    <p>Podés volver a editar sin perder lo completado. Al elegir «Acepto y crear campaña», confirmás estas reglas y el uso de datos explicado en el formulario. Guardamos la fecha y la versión aceptada.</p>
    <div class="aviso-datos"><p>Consultá también <a href="<?= escapar($rutas['privacidad']) ?>">cómo usamos tus datos</a>. Si necesitás ayuda, escribinos desde <a href="<?= escapar($rutas['contacto']) ?>">Contacto</a>.</p></div>
</div></section>
<?php require __DIR__ . '/parciales/pie.php'; ?>
