<?php
$tituloPagina = 'Demo en preparación';
require __DIR__ . '/parciales/cabecera.php';
?>
<section class="seccion"><div class="contenedor">
    <h1>Demo en preparación</h1>
    <p>Los pagos y la vinculación de cuentas están pausados. Podés recorrer el sitio y probarlo con datos ficticios.</p>
    <a class="boton" href="<?= escapar($rutas['inicio']) ?>">Volver al inicio</a>
</div></section>
<?php require __DIR__ . '/parciales/pie.php'; ?>
