<?php
require_once __DIR__ . '/../servicios/ReglasPrivacidad.php';
$tituloPagina = 'Tus datos y tu privacidad';
require __DIR__ . '/parciales/cabecera.php';
?>
<section class="seccion"><div class="contenedor privacidad-lectura">
    <p class="confirmar-campana__paso">Compartir con confianza</p>
    <h1>Tus datos y tu privacidad</h1>
    <p>En todospara.uno te explicamos qué datos usás al participar y quién puede verlos. Esta información acompaña los avisos de cada formulario.</p>
    <p class="campo-ayuda">Versión <?= escapar(ReglasPrivacidad::VERSION) ?>.</p>
    <div class="aviso-datos"><p><strong>Vos elegís qué compartir.</strong> El teléfono, el documento y el CBU/CVU no son necesarios para explorar campañas. El CBU/CVU tampoco es necesario para recibir aportes mediante Mercado Pago.</p></div>
    <h2>Tu documento y tu nivel de confianza</h2>
    <p>El DNI o pasaporte se muestra únicamente en el perfil de su titular. Lo usamos para asignar el nivel de confianza. En las campañas se muestra el nivel, sin publicar el número. Cargar un documento no equivale a una verificación oficial de identidad.</p>
    <h2>Tu teléfono</h2>
    <p>Es opcional. Si lo cargás, autorizás que lo vean quienes tengan un aporte monetario confirmado en una campaña tuya. Lo encuentran en el resultado de su aporte, después de comprobar su acceso. No se comparte con visitantes, donantes de insumos ni aportes pendientes o rechazados. Si el aporte se reembolsa completamente, ese resultado deja de mostrar el contacto. Podés cambiar o quitar el teléfono desde tu perfil.</p>
    <h2>Datos bancarios y pagos</h2>
    <p>El CBU/CVU es opcional y no se publica en el detalle de la campaña. No lo usamos para cobrar por Mercado Pago ni acreditamos transferencias externas a partir de ese número.</p>
    <p>Al vincular Mercado Pago guardamos el identificador de tu cuenta y sus tokens cifrados para gestionar los aportes. Guardamos también montos, identificadores y estados de los pagos. Los datos de tarjeta y la contraseña de Mercado Pago se ingresan en Mercado Pago; no los guardamos en esta plataforma. Podés revisar y revocar los permisos desde tu cuenta de Mercado Pago.</p>
    <h2>Lo que se publica en una campaña</h2>
    <p>Su nombre, descripción, fotos, nombre del creador, nivel de confianza y progreso son visibles para otras personas. En campañas de insumos también se publica el punto de entrega. Evitá incluir documentos, teléfonos u otros datos privados en textos y fotos.</p>
    <h2>Cómo protegemos y conservamos la información</h2>
    <p>Las contraseñas se guardan como hashes y los tokens de Mercado Pago se cifran. El documento, el teléfono y el CBU/CVU todavía se guardan en texto en la base: restringir su visibilidad en la aplicación no los cifra ni impide el acceso técnico de quienes administran la base.</p>
    <p>Registramos tu cuenta, la fecha, la acción y la versión del aviso que aceptás. Ese registro no incluye tu documento ni tu teléfono. El historial de aportes se conserva para mantener la trazabilidad de las campañas.</p>
    <h2>Consultar, corregir o quitar datos</h2>
    <p>Podés actualizar el perfil o solicitar la baja desde Mi cuenta. Para consultas sobre tus datos y pedidos de acceso, rectificación o supresión, contactá al equipo del proyecto mediante el <a href="<?= escapar($rutas['contacto']) ?>">formulario de contacto</a>.</p>
    <p><a class="boton boton-secundario" href="<?= escapar($rutas['terminos']) ?>">Leer las reglas de publicación</a></p>
</div></section>
<?php require __DIR__ . '/parciales/pie.php'; ?>
