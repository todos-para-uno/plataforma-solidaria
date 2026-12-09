# Reglas de datos personales acordadas

Acuerdo de producto informado por la usuaria el 14/11/2026. Distinguir reglas acordadas de funcionalidades ya implementadas.

- DNI/pasaporte: visible en la aplicación únicamente al titular. Cargarlo permite pasar de blanco a celeste; los demás ven el nivel, sin el documento. Un número ingresado no equivale a una verificación oficial de identidad. El cifrado del documento sigue pendiente: hoy se guarda en texto.
- Teléfono del creador: visible para el propio creador y para quien tenga un aporte monetario confirmado en esa misma campaña. Pendientes y rechazados no dan acceso. Para donantes invitados, comprobar la sesión original. Implementado en el resultado del aporte: permisos comprobados en el servidor; el teléfono no se envía a HTML de personas no autorizadas ni a la API administrativa. Un reembolso total deja de habilitar ese contacto.
- CBU/CVU: se incorporó como respaldo si la integración de Mercado Pago no funcionaba. Ahora es opcional, conservando la columna y los valores existentes. El código valida 22 dígitos cuando se proporciona y guarda NULL si se omite. Este campo no implica un circuito implementado de acreditación de transferencias externas.
- Mercado Pago: una cuenta vinculada por creador, pago en el checkout de Mercado Pago y registro local de identificadores, importes y estados. Tokens de acceso/renovación cifrados. No guardar tarjetas ni contraseñas de Mercado Pago.
- Antes de proporcionar documento o teléfono y antes de vincular Mercado Pago: mostrar finalidad, destinatarios y visibilidad, junto a enlaces a política de privacidad y términos. Implementados avisos visibles, detalles desplegables, reglas de publicación e información de privacidad. Falta completar los datos del responsable/contacto para cerrar una política definitiva. No prometer cifrado que no existe ni describir esta lista como cumplimiento legal certificado.
- Mantener la estructura de las tablas originales de main. Cambios adicionales de protección de datos que requieran otro esquema se definirán aparte.

## Aceptación y presentación

- Paleta compartida: terracota para avisos, sol dorado como acento y verde esperanza para confirmar. Se reutilizan variables, tipografías y bordes existentes.
- Crear campaña: el diálogo abre antes de enviar; cancelar conserva el formulario. Solo «Acepto y crear campaña» permite el POST. Sin JavaScript se conserva una casilla visible y validación en el servidor.
- Documento, nuevo teléfono y comienzo de OAuth: aceptación explícita antes del guardado o la redirección.
- Tabla nueva `privacidad_aceptaciones`: usuario, acción, versión, recurso cuando corresponde y fecha. No registra IP ni el contenido del documento o teléfono. No modifica tablas de main.
- Migración adicional para instalaciones existentes: `20261114_privacidad_aceptaciones.sql`.
- La política de privacidad está en preparación: completar responsable y contacto antes de publicarla como texto definitivo. No afirmar que todos los datos personales están cifrados.
