<?php
$tituloPagina = 'Conectar Mercado Pago';
$paginaActual = 'mercadopago';
require __DIR__ . '/parciales/cabecera.php';
?>
<section class="seccion" data-mp-marketplace-page="checkout-pro"><div class="contenedor">
    <div class="seccion-encabezado"><h1>Recibí aportes en tu cuenta</h1><p class="bajada">Conectá Mercado Pago una vez para recibir las donaciones de tus campañas de dinero.</p></div>
    <?php if ($mensaje): ?><div class="alerta alerta-exito" role="status"><?= escapar($mensaje) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alerta alerta-aviso" role="status"><?= escapar($error) ?></div><?php endif; ?>
    <div class="aviso-datos"><p><strong>Vos elegís autorizar la conexión.</strong> Vinculás una única cuenta para recibir aportes. Los pagos se completan en Mercado Pago y nosotros consultamos sus estados para actualizar las campañas.</p><details><summary>Qué guardamos y cómo funciona</summary><p>Guardamos el identificador de tu cuenta, los permisos y los tokens cifrados necesarios para crear y consultar las operaciones. No recibimos tu contraseña de Mercado Pago ni datos de tarjetas. En Mercado Pago podrás revisar los permisos antes de autorizar y revocar la conexión desde tu cuenta.</p><p><a href="<?= escapar($rutas['privacidad']) ?>" target="_blank" rel="noopener">Leer sobre privacidad</a>.</p></details></div>
    <div class="tarjeta">
        <?php if ($cuenta && $cuenta['requiere_reautorizar']): ?>
            <h2>Volvé a conectar Mercado Pago</h2>
            <p>La autorización ya no permite operar. Conectá nuevamente la misma cuenta para recibir y verificar aportes. Tus operaciones anteriores se conservan.</p>
        <?php elseif ($cuenta): ?>
            <h2>Mercado Pago conectado</h2>
            <p>Las donaciones se cobrarán en la cuenta que autorizaste. No compartís tu contraseña con todospara.uno.</p>
            <p class="texto-secundario">Podés renovar la autorización de esa misma cuenta cuando lo necesites.</p>
        <?php else: ?>
            <h2>Conectá tu cuenta</h2>
            <p>Vas a continuar en Mercado Pago para autorizar la conexión y después volverás a este sitio.</p>
        <?php endif; ?>
        <?php if ($demoEnPreparacion): ?>
            <p>La vinculación de cuentas está pausada mientras preparamos la demo.</p>
            <button class="boton" type="button" disabled>Conexión pausada en esta demo</button>
        <?php elseif ($configurada): ?>
            <?php if (!$config['produccion']): ?><p class="alerta alerta-aviso">Entorno de pruebas: conectá una cuenta de prueba.</p><?php endif; ?>
            <form action="<?= escapar($rutas['mp_conectar']) ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?= escapar($csrfToken) ?>">
                <?php require_once __DIR__ . '/../servicios/ReglasPrivacidad.php'; ?>
                <label class="aceptacion-datos"><input type="checkbox" name="acepta_mercadopago" value="<?= escapar(ReglasPrivacidad::VERSION) ?>" required> <span>Leí cómo funciona la vinculación y quiero continuar a Mercado Pago para revisar y autorizar los permisos.</span></label>
                <button class="boton" type="submit" data-mp-marketplace-connect="oauth"><?= $cuenta && $cuenta['requiere_reautorizar'] ? 'Volver a conectar' : ($cuenta ? 'Renovar conexión' : 'Conectar Mercado Pago') ?></button>
            </form>
        <?php endif; ?>
    </div>
    <p style="margin-top:var(--e-8)"><a href="<?= escapar($rutas['crear_campana']) ?>">Volver a crear una campaña</a></p>
</div></section>
<?php require __DIR__ . '/parciales/pie.php'; ?>
