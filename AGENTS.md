# Continuidad de trabajo

## Mercado Pago: leer antes de diagnosticar

Antes de proponer pruebas o pedir datos al usuario sobre Mercado Pago/OAuth,
leer `DIAGNOSTICO_OAUTH.md`, empezando por el resumen del 12 de noviembre de
2026. Consultar también `.mp-integrate-progress.md` para distinguir el checkout
local de la prueba independiente del hosting.

El usuario pidió expresamente conservar las pruebas para que otras sesiones no
le pidan repetirlas. No volver a solicitar las pruebas marcadas como realizadas
sin evidencia nueva que justifique repetirlas; explicar qué cambió y qué dato
nuevo se espera obtener. Las propuestas no realizadas no deben presentarse como
pruebas completadas ni como soluciones confirmadas.

No pedir otra cuenta real: el usuario no dispone de una. Su cuenta habitual creó
la aplicación actual. No pedirle crear cuentas como requisito para continuar.
No volver a pedir el Client ID, el redirect_uri ni los campos del error ya
registrados para este intento. No confundir los parámetros que el usuario
ocultó al compartir un enlace con parámetros ausentes en la solicitud real.

El rechazo OAuth anterior al callback corresponde a pruebas históricas. Leer
las entradas posteriores del diagnóstico: el 15/11 se logró vincular y crear
orders con OAuth, pero falló su pago; la demo con credencial directa sí permitió
pagar. El 24/11 soporte pidió una reproducción nueva con captura del canje. No
confundir fases ni presentar diferencias de aplicación como una causa resuelta.
La coincidencia de redirect_uri/callback_urls ya fue verificada; no repetir ese
control ni atribuir causas al hosting, cuentas o Orders sin evidencia nueva.

Actualizar el diagnóstico con cada prueba nueva, diferenciando observación
directa, resultado informado por el usuario e hipótesis. No registrar secretos,
cookies, códigos OAuth ni valores de state/verifier/challenge.
