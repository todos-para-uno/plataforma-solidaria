# Mercado Pago — Checkout Pro con Orders · Argentina · PHP REST

Cada creador vincula su cuenta mediante OAuth. Los nuevos aportes usan **Orders API** (`POST /v1/orders`) con el token del creador, importes en ARS, `processing_mode: manual` y redirección a `checkout_url`. La plataforma no cobra comisión; las comisiones de Mercado Pago siguen aplicándose.

La documentación oficial consultada el 14/11/2026 describe Checkout Pro con Orders. Las guías antiguas del plugin que lo limitan a Preferences no reflejan ese contrato actual. No confundir este recorrido con Checkout API y su formulario de tarjetas dentro del sitio.

## 1. Instalación y migración

Se conserva PHP y el cliente REST con cURL. No hacen falta dependencias nuevas de Composer, npm ni un formulario de tarjetas. Usar PHP actualizado y las extensiones `curl`, `sodium` y `pdo_mysql`, además de los requisitos generales del README.

Respaldar la base e importar **solo lo pendiente**, seleccionando la base correcta en phpMyAdmin:

1. `database/migrations/20261031_mercadopago.sql`: cuentas y aportes.
2. `database/migrations/20261103_mercadopago_autorizacion.sql`: permisos OAuth y estado de reautorización. Ejecutar una sola vez; omitir si ya existen `scope` y `requiere_reautorizar`.
3. `database/migrations/20261114_mercadopago_simplificar_orders.sql`: crea los estados OAuth y la cola única de Orders; retira únicamente estructuras antiguas de Mercado Pago que no contengan datos.
4. `database/migrations/20261115_mercadopago_contexto_credencial.sql`: agrega `origen_credencial` y `mp_aplicacion` únicamente a `mercadopago_pagos`. Conserva los registros existentes como OAuth. Requiere ALTER; es repetible.

Si ya se importó `20261114_mercadopago_orders.sql` o la migración histórica de Preferences, aplicar **el paso 3 y después el 4 si falta**, con el sitio y el worker detenidos durante la actualización. La migración de simplificación conserva los intentos de aporte y traslada los avisos Orders a la cola única, incluidos los procesados y sus datos de reintento. Si encuentra transacciones, preferencias o avisos Payments antiguos, se detiene antes de modificar las tablas: esos datos requieren una conversión específica y no se descartan. También se detiene si dos colas atribuyen la misma order a receptores distintos. Requiere permisos para crear y ejecutar un procedimiento temporal en la base.

**Tablas activas: exactamente cuatro.**

| Tabla | Responsabilidad |
| --- | --- |
| `mercadopago_cuentas` | Una cuenta autorizada por creador, tokens cifrados y renovación. |
| `mercadopago_oauth_estados` | Intentos temporales de vinculación, de un solo uso. |
| `mercadopago_pagos` | Intentos de aporte, order, estado, monto y acreditación. |
| `mercadopago_notificaciones` | Un aviso por order, pendiente/procesado y reintentos. |

Las tablas originales de `main` conservan su estructura. Al confirmar aportes, el código utiliza `donacion` y actualiza el progreso de `camp` como parte del comportamiento normal; no requiere agregarles ni quitarles columnas.

`database/schema.sql` incluye las cuatro tablas para una base nueva. **No importarlo sobre una base con datos.** No volver a ejecutar las migraciones históricas de Preferences o la primera preparación de Orders después de simplificar, porque recrearían las estructuras retiradas. Las bases local y del VPS se actualizan por separado; Git no aplica SQL.

## 2. Credenciales y direcciones

Completar `config/mercadopago.local.php` a partir de `config/mercadopago.ejemplo.php`. Ese archivo es privado y está excluido de Git. Conservar la clave de cifrado si ya existen tokens guardados.

- `habilitado`: activar solo cuando el entorno esté preparado.
- `client_id`, `client_secret`: credenciales de la aplicación existente.
- `clave_cifrado`: clave privada para cifrar tokens persistentes.
- `produccion`: mantener `false` durante las pruebas.
- OAuth para Orders solicita `test_token=false` incluso con `produccion=false`:
  Orders usa credenciales normales de un usuario de prueba, y rechaza el tipo
  sandbox generado con `test_token=true` como `invalid_credentials`. El entorno
  de la plataforma sigue validándose mediante la identidad `test_user`; no se
  habilitan cuentas reales por cambiar este parámetro. Si una cuenta se vinculó
  con la solicitud anterior, renovar su conexión para obtener la credencial nueva.
- `webhook_secret`: firma secreta de Webhooks de esa aplicación.
- `url_publica`: origen HTTPS que sirve la plataforma, incluyendo su subcarpeta si corresponde.

Se admiten las variables `MP_CLIENT_ID`, `MP_CLIENT_SECRET`, `MP_URL_PUBLICA`, `MP_CLAVE_CIFRADO`, `MP_WEBHOOK_SECRET`, `MP_HABILITADO` y `MP_PRODUCCION`. El archivo local tiene prioridad. El modo habitual `oauth` cobra mediante la autorización de cada creador.

### Demo con la credencial oficial de prueba (control B)

El modo opcional `prueba_oficial` reproduce el origen de credencial del control B aprobado. Solo admite `produccion=false` y el mismo vendedor de prueba MLA configurado, que debe coincidir con la cuenta vinculada del creador de la campaña. Otros vendedores quedan bloqueados. No resuelve la causa pendiente del fallo OAuth ni habilita cobros reales.

El archivo privado `config/mercadopago.prueba.local.php`, excluido de Git, admite únicamente `modo_cobro`, `prueba_access_cifrado`, `prueba_receptor` y `prueba_application_id`. El token se cifra con la clave existente; no se guarda en texto plano. Ese archivo no puede reemplazar la clave ni activar producción. En un servidor con Apache y usuario `www-data`, puede pertenecer a `root:www-data` con permisos 640; adaptar los permisos al servidor. Los avisos visuales de prueba se retiraron para la presentación académica. El operador debe conservar el uso de cuentas y medios de pago de prueba.

Cada intento conserva el origen y la aplicación esperada. Su creación, consulta, retorno y procesamiento de avisos usan ese contexto persistido; cambiar el modo de nuevos aportes no cambia la credencial de los anteriores. Conservar la configuración cifrada mientras existan órdenes de demostración que deban consultarse. El control B independiente no se incorpora retroactivamente a ninguna campaña.

Antes de desplegar este modo, respaldar archivos y base y aplicar la migración del contexto por intento mediante una cuenta administrativa. La aplicación no necesita permisos ALTER durante su funcionamiento. Conservar la configuración privada y verificar su lectura por el proceso web. El historial interno de instalaciones y controles de soporte se mantiene fuera de esta guía pública.

| Dirección | Uso |
| --- | --- |
| `https://TU-DOMINIO/mercadopago-retorno.php` | Retorno OAuth de esta implementación; debe coincidir exactamente con Developers y recibir el código en esta misma aplicación. |
| `https://TU-DOMINIO/index.php?ruta=mp_webhook` | Receptor de notificaciones. Seleccionar **Order (Mercado Pago)**; el cuerpo usa `type: order`. |
| `index.php?ruta=pago_resultado&referencia=...` | Resultado del aporte, accesible solo al donante o a la sesión invitada original. |

La prueba independiente en `/prueba-mp/retorno.php` recibió correctamente consentimiento y código el 13/11, según informó la usuaria. Esa prueba no intercambia tokens y no es este callback de la plataforma. Antes de una prueba externa, resolver la publicación y el retorno exacto; no cambiar el registro de Developers ni sustituir la prueba independiente automáticamente. Los túneles históricos no se consideran activos.

## 3. Código del servidor

- `MercadoPagoCliente`: permite exclusivamente OAuth, identidad de cuenta y Orders. Nunca registra tokens ni respuestas privadas.
- `MercadoPagoServicio`: identifica al creador desde la campaña persistida, valida monto y correo, y crea la order con su token OAuth. Envía una referencia e idempotencia persistentes, importes decimales y retornos en `config.online`.
- `MercadoPagoRepository`: bloquea el intento y acredita la diferencia respecto del monto ya confirmado. Conserva una donación por order y utiliza una única cola de avisos.
- `MercadoPagoController`: exige sesión para vincular, CSRF para acciones del navegador y autorización para consultar resultados. Los webhooks usan HMAC y no dependen de cookies.

La respuesta OAuth puede llegar sin `live_mode`, como se observó en la prueba del VPS del 15/11. Si está presente se exige un booleano; su ausencia no determina el entorno. Al vincular, `/users/me` debe confirmar el mismo usuario, país Argentina y la condición de cuenta de prueba correspondiente a la configuración. Al renovar se conserva el entorno previamente verificado, sin una llamada adicional de identidad entre la rotación y el guardado de tokens.

Un reenvío reutiliza la order guardada. Si la llamada falla, el intento conserva la misma clave `X-Idempotency-Key`. La creación del checkout no se contabiliza como una donación confirmada.

El retorno y el worker consultan `GET /v1/orders/{id}`. Comprueban referencia, vendedor, moneda, modo, importe y aplicación cuando la API incluye esa identificación. La versión se obtiene de `last_updated_date`, o del campo `version` si está disponible. Solo estados acreditados incrementan el progreso; reembolsos confirmados lo corrigen y un estado viejo no restaura dinero reembolsado. Se ignora el estado recibido en la URL del navegador.

## 4. Cliente y recorrido

1. El creador inicia sesión desde el sitio HTTPS y abre **Mi cuenta → Conectar Mercado Pago**.
2. Autoriza su cuenta vendedora de prueba; el callback debe canjear el código y guardar los tokens cifrados.
3. El donante elige una campaña monetaria activa, indica el monto y, si es invitado, su correo.
4. **Donar con Mercado Pago** envía el formulario existente y abre el checkout de Mercado Pago. La interfaz indica preparación y bloquea envíos repetidos durante la redirección.
5. El resultado muestra confirmación, espera o error según la consulta del servidor. **Consultar estado** permite volver a consultar.

Los datos de tarjeta se ingresan en Mercado Pago. El navegador de la plataforma no recibe tokens OAuth, códigos de autorización ni respuestas completas de la API. Los invitados consultan su aporte desde su sesión original.

## 5. Webhook y worker

El receptor valida HMAC-SHA256 sobre `data.id` de la query, request-id y timestamp, comprueba coincidencia con el ID del cuerpo y acepta `order` con ID `ORD...`. Otros tipos de evento se rechazan. Si el cuerpo incluye aplicación o entorno, deben coincidir con la configuración.

Después de validar, guarda el evento y responde 200 sin llamadas remotas. Si no puede guardarlo responde 503. Todos los avisos de Orders usan `mercadopago_notificaciones`, identificados por `order_id`. El worker comprueba el receptor contra el intento guardado y consulta la API antes de acreditar. Un fallo conserva el evento y programa un reintento.

```bash
php utilidades/procesar_mercadopago.php
```

En desarrollo:

```bash
php utilidades/procesar_mercadopago.php --watch
```

En el servidor se puede ejecutar por cron cada minuto. No publicar `utilidades/` ni la raíz del repositorio: el directorio público es `public_php/`.

## 6. Pruebas

Las pruebas automáticas reemplazan el transporte de Mercado Pago por respuestas ficticias; no realizan pagos. Usar una base de pruebas preparada y un usuario con los permisos necesarios para crear tablas temporales cuando corresponda.

```bash
php tests/run_tests.php controladores MercadoPagoController
php tests/run_tests.php
```

La suite MercadoPagoController verifica Orders, OAuth y el historial combinado de dinero e insumos. Incluyen consentimiento simulado, PKCE, renovación, privacidad, CSRF, donantes invitados, idempotencia, receptor/moneda/importe, acreditación única, reembolsos, orden temporal y procesamiento de notificaciones.

Las aceptaciones de vinculación se registran en `privacidad_aceptaciones`; aplicar también `database/migrations/20261114_privacidad_aceptaciones.sql` en instalaciones existentes. Esa tabla no cambia la estructura de main ni las cuatro tablas de Mercado Pago.

La prueba externa requiere una plataforma publicada por HTTPS, migraciones aplicadas, callback correcto y consentimiento real del vendedor **de prueba**. Reutilizar las cuentas existentes; no crear cuentas nuevas ni usar dinero real. Los datos privados del comprador previamente preparado no se publican en esta guía. La aceptación de la API, el pago de prueba y la entrega remota de webhooks deben comprobarse por separado: las pruebas simuladas no los certifican.

## 7. Documentación

- [Crear la order de Checkout Pro](https://www.mercadopago.com.ar/developers/es/docs/checkout-pro-orders/create-order).
- [URLs de retorno](https://www.mercadopago.com.ar/developers/es/docs/checkout-pro-orders/web-integration/configure-back-urls).
- [Obtener la order](https://www.mercadopago.com.ar/developers/es/reference/online-payments/checkout-pro/get-order/get).
- [Notificaciones y firma del tópico order](https://www.mercadopago.com.ar/developers/es/docs/checkout-pro-orders/notifications).
- [Estados de la order](https://www.mercadopago.com.ar/developers/es/docs/checkout-pro-orders/payment-management/status/order-status).
- [OAuth y PKCE](https://www.mercadopago.com.ar/developers/es/docs/security/oauth/creation).

## 8. Límites antes de producción

- Faltan la prueba externa de pago y la confirmación de entrega del webhook para esta implementación.
- Configurar worker, copias de seguridad, monitoreo y reconciliación periódica antes de habilitar producción.
- El historial conserva el monto original del aporte y su estado; el progreso usa el monto neto confirmado después de reembolsos.
- Los validadores antiguos del plugin que presuponen Preferences no certifican Checkout Pro con Orders. La verificación de esta implementación sigue la documentación oficial actual y sus pruebas de contrato.

## 9. Registro temporal para soporte

Ver [diagnóstico seguro](docs/mercadopago/diagnostico-seguro.md). El registro HTTP viene apagado, solo admite pruebas y queda fuera de `public_php/`. Separa canjes de renovaciones y correlaciona órdenes mediante referencias HMAC, sin almacenar credenciales. La activación temporal puede usar OAuth sin editar la credencial cifrada de la demo; al retirar el archivo privado se recupera el modo anterior. No hay migraciones de BD. Las exportaciones contienen metadatos operativos y deben mantenerse privadas.
