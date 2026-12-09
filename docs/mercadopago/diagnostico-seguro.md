# Diagnóstico privado de Mercado Pago

La captura HTTP está desactivada por defecto y solo puede activarse en pruebas.
No es necesario repetir autorizaciones ni pagos para instalar el código. Consultar
el registro interno de continuidad antes de proponer una nueva reproducción.

## Activación coordinada

1. Conservar la configuración privada y respaldar el código antes de actualizar.
2. Crear `config/mercadopago.diagnostico.local.php` a partir del ejemplo únicamente
   cuando se haya acordado una prueba. `habilitado=true` activa la captura;
   `usar_oauth=true` selecciona temporalmente OAuth para nuevos aportes.
3. Ejecutar `php utilidades/exportar_diagnostico_mp.php --preparar` con el usuario
   autorizado para escribir los registros. No hace llamadas a Mercado Pago.
4. Realizar solo las operaciones coordinadas y exportar los eventos necesarios
   con `php utilidades/exportar_diagnostico_mp.php --desde=2026-01-01T00:00:00Z`,
   reemplazando esa fecha ficticia por el comienzo de la prueba.
5. Retirar el archivo de activación al terminar. Esto recupera el modo configurado
   anteriormente sin modificar las credenciales de la demo.

## Contenido y protección

Los eventos se construyen mediante una lista de campos permitidos y separan
el canje inicial de las renovaciones. No guardan tokens, claves, códigos OAuth,
cookies ni cuerpos completos. Las referencias de credenciales son HMAC.

El registro queda fuera de la raíz pública, en `.diagnosticos/mercadopago/`, con
permisos privados y un límite de tamaño. El exportador es exclusivo de consola.
La activación no puede habilitar producción ni reemplazar secretos.

Las exportaciones pueden contener identificadores de cuenta y orden, permisos,
fechas e identificadores de solicitudes. **No son material público:** no agregarlas
a Git ni adjuntar capturas completas sin revisar sus datos. Conservar las
evidencias necesarias de forma privada, siguiendo las indicaciones de soporte.

El instalador `utilidades/instalar_diagnostico_mp.py` requiere un paquete con
manifiesto de hashes y una lista cerrada de archivos. Verifica las versiones
antes de escribir, guarda un respaldo en el directorio personal del usuario que
lo ejecuta y recupera los archivos anteriores si falla. No ejecutarlo directamente
desde el repositorio sin preparar ese paquete. No activa la captura ni migra la BD.
