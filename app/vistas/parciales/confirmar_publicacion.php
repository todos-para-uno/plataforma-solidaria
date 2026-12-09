<?php require_once __DIR__ . '/../../servicios/ReglasPrivacidad.php'; ?>
<div data-aceptacion-alternativa>
    <p>Antes de publicar, revisá las <a href="<?= escapar($rutas['terminos']) ?>" target="_blank" rel="noopener">reglas de publicación</a> y cómo <a href="<?= escapar($rutas['privacidad']) ?>" target="_blank" rel="noopener">cuidamos tus datos</a>.</p>
    <label class="aceptacion-datos"><input type="checkbox" name="acepta_publicacion" value="<?= escapar(ReglasPrivacidad::VERSION) ?>" required> <span>Leí y acepto las reglas de publicación y el uso de los datos explicado en este formulario.</span></label>
</div>
<button class="boton boton-ancho" type="submit" data-publicar-campana>Acepto y crear campaña</button>
<dialog class="confirmar-campana" data-dialogo-publicacion aria-labelledby="confirmar-publicacion-titulo" aria-describedby="confirmar-publicacion-descripcion">
    <div class="confirmar-campana__interior">
        <p class="confirmar-campana__paso">Un último paso, con confianza</p>
        <h2 id="confirmar-publicacion-titulo" tabindex="-1" autofocus>Antes de compartir tu campaña</h2>
        <p id="confirmar-publicacion-descripcion">Revisá cómo se publicará y cómo cuidamos tus datos. Todavía no guardamos la campaña.</p>
        <div class="confirmar-campana__resumen"><p><strong data-resumen-nombre></strong></p><p data-resumen-tipo></p></div>
        <ul class="confirmar-campana__reglas">
            <li>El nombre, la descripción, las fotos y tu nivel de confianza serán visibles para otras personas.</li>
            <li>Tu DNI o pasaporte no se mostrará en la campaña. El nivel refleja los datos y la actividad de tu cuenta; no es una verificación oficial de identidad.</li>
            <li data-regla-telefono>Si cargaste un teléfono, solo podrán verlo vos y quienes tengan un aporte de dinero confirmado en esta campaña.</li>
            <li data-regla-insumos>En campañas de insumos se publica el punto de entrega. Elegí un lugar que puedas compartir y evitá incluir documentos o datos privados en textos y fotos.</li>
            <li data-regla-pagos>Los pagos se completan en Mercado Pago. Una campaña recién creada no implica que haya dinero acreditado.</li>
        </ul>
        <p>Podés consultar las <a href="<?= escapar($rutas['terminos']) ?>" target="_blank" rel="noopener">reglas de publicación</a> y la <a href="<?= escapar($rutas['privacidad']) ?>" target="_blank" rel="noopener">información de privacidad</a> antes de decidir.</p>
        <div class="confirmar-campana__acciones">
            <button class="boton boton-secundario" type="button" data-volver-editar>Volver a editar</button>
            <button class="boton confirmar-campana__aceptar" type="button" data-aceptar-publicacion>Acepto y crear campaña</button>
        </div>
    </div>
</dialog>
