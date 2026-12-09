'use strict';
// Sin JavaScript se conserva la casilla de aceptación y el envío normal.
document.querySelectorAll('[data-confirmar-publicacion]').forEach(formulario => {
    const dialogo = formulario.querySelector('[data-dialogo-publicacion]');
    const aceptacion = formulario.querySelector('[name="acepta_publicacion"]');
    const alternativa = formulario.querySelector('[data-aceptacion-alternativa]');
    const publicar = formulario.querySelector('[data-publicar-campana]');
    if (!dialogo || !aceptacion || !publicar || typeof dialogo.showModal !== 'function' || typeof formulario.requestSubmit !== 'function') return;
    aceptacion.required = false;
    alternativa.hidden = true;
    publicar.textContent = 'Crear campaña';
    formulario.addEventListener('input', () => { aceptacion.checked = false; });
    formulario.addEventListener('change', () => { aceptacion.checked = false; });
    formulario.addEventListener('submit', evento => {
        if (evento.defaultPrevented || aceptacion.checked) return;
        evento.preventDefault();
        dialogo.querySelector('[data-resumen-nombre]').textContent = formulario.elements.nombre.value;
        const dinero = formulario.elements.tipo_ayuda.value === 'dinero';
        dialogo.querySelector('[data-resumen-tipo]').textContent = dinero ? 'Campaña de dinero · cobro por Mercado Pago' : 'Campaña de insumos · entrega en el punto indicado';
        dialogo.querySelector('[data-regla-telefono]').hidden = !dinero;
        dialogo.querySelector('[data-regla-pagos]').hidden = !dinero;
        dialogo.querySelector('[data-regla-insumos]').hidden = dinero;
        dialogo.showModal();
    });
    dialogo.querySelector('[data-volver-editar]').addEventListener('click', () => dialogo.close());
    dialogo.querySelector('[data-aceptar-publicacion]').addEventListener('click', () => {
        aceptacion.checked = true;
        dialogo.close();
        formulario.requestSubmit(publicar);
    });
});
