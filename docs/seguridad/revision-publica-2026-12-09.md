# Revisión de seguridad — resumen público del 09/12/2026

Se revisaron secretos en las tres ramas recuperadas de GitHub, las referencias
de 62 pull requests y el historial local: 239 commits y 957 contenidos únicos.
El análisis incluyó archivos completos, comprimidos, mensajes de commit y los
archivos actuales no ignorados. Se utilizaron Gitleaks con redacción de valores,
reglas complementarias y revisión manual de las alertas.

No se identificaron claves privadas, API keys o tokens reales en ese alcance.
Las alertas clasificadas corresponden a ejemplos, datos ficticios y marcadores
de credenciales omitidas. También se comprobó que cinco secretos locales
disponibles no aparecieran en los contenidos históricos, sin imprimirlos.

Este resultado no certifica ausencia absoluta de secretos. No cubre forks,
copias ajenas, comentarios y adjuntos de GitHub ni referencias eliminadas que el
servidor ya no anuncia. Borrar un archivo no revoca una credencial expuesta:
ante una exposición real, revocar o rotar primero y evaluar la limpieza del historial.

## Continuación de la checklist

Se retomaron los 50 controles de la [checklist histórica](checklist-2026-11-05.md)
con observaciones de solo lectura del entorno desplegado. La evidencia detallada,
los datos de infraestructura y los pendientes operativos se conservan localmente
y no se publican en el repositorio.

Las cabeceras de aplicación y el vencimiento de sesiones tienen implementación
y pruebas; ver [cabeceras y sesión](cabeceras-y-sesion.md). La suite local de
inactividad aprobó diez comprobaciones. Las verificaciones del servidor no
equivalen a un pentest completo ni a certificar una instalación de producción.

Antes de abrir una instalación al público, comprobar configuración HTTPS,
cabeceras del servidor, permisos, firewall y SSH, cuentas de demostración,
tratamiento de errores, copias de seguridad y restauración, correo y límites de
frecuencia. No retirar controles de acceso de una demo sin completar esa revisión.

## Prevención de publicaciones accidentales

- Mantener credenciales y llaves fuera de Git; `.gitignore` cubre archivos locales,
  entornos, llaves y evidencias privadas conocidas.
- Usar identificadores ficticios en fixtures, ejemplos y capturas públicas.
- Revisar `git diff --cached` y ejecutar un detector de secretos antes de commitear.
- Complementar con protección de publicación en GitHub. Un control de CI posterior
  al push detecta problemas, pero no impide que ese push ya haya llegado al servidor.
- No usar `git add -f` para sortear exclusiones sin revisar el contenido.

No se realizaron autorizaciones OAuth, pagos ni envíos de correo durante la
auditoría. El informe público omite identificadores de soporte y rutas privadas.

## Validación previa al commit

Se revisó el contenido exacto del índice de Git: sin hallazgos en los cambios
preparados con Gitleaks y sin coincidencias con los cinco secretos locales
comparados. La revisión completa del índice solo señaló una contraseña ficticia
en una prueba administrativa preexistente, clasificada manualmente como fixture.

La sintaxis PHP pasó. Las suites de diagnóstico y seguridad de Mercado Pago
aprobaron sus comprobaciones, y las utilidades de soporte aprobaron ocho pruebas
Python. Cuatro suites de controladores aprobaron 201 comprobaciones usando una
copia del código preparado y una MariaDB temporal sin red, sin utilizar la base
local ni el VPS. La migración del contexto de credencial se ejecutó dos veces
en esa base para comprobar su repetibilidad.
