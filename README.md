# todospara.uno

Una plataforma solidaria para conectar a quienes necesitan ayuda con quienes quieren colaborar, mediante donaciones de dinero o insumos.

Proyecto académico del **Grupo 4**, de la **Tecnicatura Universitaria en Programación de la UTN**.

Si recién te sumás al equipo, empezá por abrir la aplicación en tu máquina y ejecutar las pruebas. Después, usá el mapa de carpetas para ubicar dónde va tu cambio.

## Contenido

- [Estado del proyecto](#estado-del-proyecto)
- [Preparar el entorno](#preparar-el-entorno)
- [Abrir la aplicación](#abrir-la-aplicación)
- [Ejecutar las pruebas](#ejecutar-las-pruebas)
- [Entender el recorrido del código](#entender-el-recorrido-del-código)
- [Trabajar en las vistas](#trabajar-en-las-vistas)
- [Preparar MariaDB](#preparar-mariadb)
- [Trabajar en equipo](#trabajar-en-equipo)
- [Resolver problemas frecuentes](#resolver-problemas-frecuentes)

## Integración de Mercado Pago

La demo muestra un aviso global y bloquea nuevos pagos y vinculaciones, incluso por URL directa. Para realizar pruebas coordinadas con TESTUSER, crear el archivo privado `config/demo.local.php` con `<?php return ['en_preparacion' => false];`. Esto retira el aviso y el bloqueo de preparación; no reemplaza la configuración ni habilita producción en Mercado Pago. Eliminar el archivo o usar `true` vuelve a pausar la demo. No usar cuentas ni pagos reales durante estas pruebas.

La vinculación OAuth, los pagos con Checkout Pro mediante Orders y el historial están preparados para configurar y probar. Requieren las migraciones base de Mercado Pago y `database/migrations/20261114_mercadopago_simplificar_orders.sql`, configuración privada y una URL HTTPS para OAuth y webhooks. La prueba externa de pago sigue pendiente. Seguí [la guía de Mercado Pago](MERCADOPAGO.md). No hay credenciales incluidas ni se habilitan cobros al descargar el proyecto.

## Estado del proyecto

Estamos en desarrollo. El objetivo es tener registro e inicio de sesión, perfiles, campañas, donaciones, mensajes y administración.

| Parte | Qué tenemos hoy |
| --- | --- |
| Modelos | Clases y validaciones de datos, con pruebas de distinto alcance. |
| Base de datos | Script con las tablas y los niveles iniciales de confianza de usuarios. |
| Repositorios | Consulta y guardado de usuarios y niveles de confianza conectados al registro. Las demás funcionalidades siguen en integración. |
| Pantallas | Inicio con campañas ficticias, formulario de registro y componentes compartidos. |
| Registro | Valida los datos en el servidor, comprueba correos duplicados y guarda el usuario con contraseña hasheada y nivel de confianza inicial. El formulario tiene protección CSRF. |
| Ingreso y salida | Comprueba correo y contraseña, mantiene la sesión al navegar y permite cerrarla desde el menú. Ambos envíos tienen protección CSRF. |
| Contacto | Valida consultas con CSRF, las guarda en `contactos` y, si está configurado, envía el aviso por SMTP autenticado. Funciona con o sin una cuenta y conserva la consulta si falla el correo. |
| Integración | Registro, ingreso, cierre de sesión y contacto están conectados. Las demás funcionalidades todavía no tienen un recorrido completo desde la web. |

**El registro ya crea una cuenta en la base de datos.** El usuario nuevo queda sin verificar y sin permisos de administrador. Registrarse no inicia sesión automáticamente: después podés entrar desde **Ingresar**. Los enlaces que apuntan a `#` representan funcionalidades pendientes.

## Avisos y aceptación de reglas

Los formularios muestran avisos de privacidad antes de ingresar documento o teléfono y antes de vincular Mercado Pago. Crear campaña solicita una confirmación final y funciona también sin JavaScript. Para una base existente, importar `database/migrations/20261114_privacidad_aceptaciones.sql`: agrega el registro de aceptaciones sin modificar tablas anteriores. Las bases nuevas ya lo incluyen en `schema.sql`. La información de privacidad y las reglas de publicación son accesibles desde el pie; el texto definitivo requiere completar los datos del responsable.

## Preparar el entorno

Necesitás:

- **PHP 8.4 con las últimas actualizaciones de seguridad**, con `mbstring` para trabajar con textos con tildes. Si se utiliza una rama posterior, debe tener soporte y todos sus parches de seguridad aplicados.
- **Git o GitHub Desktop** para descargar el código y compartir cambios.
- **MariaDB y la extensión PHP `pdo_mysql`** para abrir y procesar el registro y para ejecutar las pruebas de repositorios y controladores. El inicio con datos ficticios y las pruebas de modelos se pueden probar sin MariaDB.

Podés usar el servidor que trae PHP para ver la aplicación. Si ya tenés LAMP o XAMPP, también sirve. No hay dependencias de Composer ni de npm que instalar en esta versión. La integración opcional de Mercado Pago requiere además las extensiones PHP `curl` y `sodium`.

**La versión de mantenimiento también importa:** no alcanza con instalar cualquier PHP 8.4. Las correcciones de seguridad del 21 de octubre de 2026 se publicaron en PHP **8.4.27**, y también en **8.5.12**, **8.3.36** y **8.2.35**. Para una instalación nueva de este proyecto se recomienda la rama 8.4 actualizada; esas versiones identifican las correcciones de ese aviso, no reemplazan la necesidad de instalar actualizaciones posteriores. Ver el [aviso oficial de PHP](https://www.php.net/archive/2026.php#2026-10-21-5) y el [anuncio de PHP 8.4.27](https://www.php.net/releases/8_4_27.php).

En Debian, las correcciones también pueden incorporarse a los paquetes sin cambiar el número de versión original de PHP. Comprobá la revisión completa del paquete y los avisos de seguridad de la distribución; un número menor por sí solo no demuestra que falte el parche. Ver las [preguntas frecuentes de seguridad de Debian](https://www.debian.org/security/faq). Revisá tanto el PHP de consola (`php -v`) como el que ejecuta Apache o PHP-FPM, porque pueden utilizar instalaciones distintas.

### Descargar desde la terminal

```bash
git clone https://github.com/todos-para-uno/plataforma-solidaria.git
cd plataforma-solidaria
```

### Descargar con GitHub Desktop

1. Iniciá sesión en GitHub Desktop.
2. Entrá en **File > Clone repository > URL**.
3. Pegá `https://github.com/todos-para-uno/plataforma-solidaria.git`.
4. Elegí una carpeta en tu máquina y hacé clic en **Clone**.
5. Abrí esa carpeta en tu editor y abrí una terminal ahí.

En los pasos que siguen, **raíz del proyecto** significa la carpeta `plataforma-solidaria`, donde está este README. Los comandos se ejecutan desde esa carpeta.

### Base de demostración para la entrega

En una instalación nueva, importá una sola vez [`database/schema.sql`](database/schema.sql) desde phpMyAdmin. Crea las tablas y agrega usuarios, administradores, categorías de campañas e insumos, siete campañas activas con objetivos y fotos, y donaciones de ejemplo. Los niveles Blanco, Celeste, Azul y Violeta tienen datos coherentes con las reglas de confianza. La base se llama `todosparauno`.

**Con XAMPP en Windows:** colocá el proyecto en `C:\xampp\htdocs\plataforma-solidaria`, iniciá **Apache** y **MySQL** desde el panel de XAMPP, abrí `http://localhost/phpmyadmin/` y usá **Importar** para seleccionar `database/schema.sql`. Después abrí `http://localhost/plataforma-solidaria/public_php/`. Si tu carpeta de XAMPP o del proyecto tiene otro nombre, ajustá la ruta y la URL. La configuración predeterminada de la aplicación usa MariaDB en `localhost`, usuario `root` y contraseña vacía; si cambiaste esos datos en XAMPP, configurá `config/conexion.local.php` como se explica en [Preparar MariaDB](#preparar-mariadb).

Todas las cuentas de demostración usan la contraseña **`Demo2026!`**:

| Correo | Rol y nivel inicial |
| --- | --- |
| `admin.blanco@todosparauno.test` | Administrador, Blanco |
| `admin.celeste@todosparauno.test` | Administrador, Celeste; pasaporte cargado |
| `ana@todosparauno.test` | Usuario, Blanco; creadora de las campañas |
| `bruno@todosparauno.test` | Usuario, Azul; DNI y una donación |
| `carla@todosparauno.test` | Usuario, Violeta; pasaporte y tres donaciones |
| `pepe@todosparauno.test` | Usuario, Celeste; DNI 40987654 |
| `lola@todosparauno.test` | Usuario, Violeta; pasaporte ficticio y tres donaciones |

Las direcciones `.test` y los documentos son ficticios. Las fotos ya están versionadas en `public_php/assets/imagenes/imagenes-camp/`; el SQL las referencia directamente. No hay que descomprimir otro archivo ni configurar permisos de subida para ver estas fotos. Para publicar fotos nuevas, PHP sí necesita escribir en `public_php/subidas/campanas/`; en Windows se revisan los permisos de esa carpeta si aparece un error de escritura. Los comandos `chgrp` y `chmod` de esta guía corresponden únicamente a XAMPP en Linux.

El script está pensado para una base vacía. Si ya tenés datos, no vuelvas a importar el esquema completo: conservá tu base y aplicá las migraciones correspondientes.

Si ya habías importado las tres campañas originales, podés agregar solo las cuatro nuevas importando [`database/migrations/20261101_demo_campanas_extra.sql`](database/migrations/20261101_demo_campanas_extra.sql) desde phpMyAdmin. La migración se puede repetir sin duplicar esas campañas. Las nuevas campañas son **Alimento para el refugio**, **Insumos para la salita**, **Equipamiento para el club** y **Fondo para emergencias**.

El CBU/CVU es opcional en las campañas de dinero: Mercado Pago no lo necesita para cobrar mediante la cuenta vinculada. Si se proporciona, se valida que tenga 22 dígitos y se conservan los ceros iniciales. Dejarlo vacío guarda `NULL`; este cambio no requiere modificar las tablas.

## Abrir la aplicación

1. Comprobá que PHP esté disponible:

   ```bash
   php -v
   ```

2. Prepará la base y la conexión siguiendo [Preparar MariaDB](#preparar-mariadb). Si ya tenés una base local, comprobá que su estructura coincida con el esquema actual.
3. Iniciá el servidor local:

   ```bash
   php -S localhost:8000 -t public_php
   ```

4. Abrí <http://localhost:8000/> y elegí **Crear cuenta**.
5. Completá el formulario con datos ficticios y enviá. Si los datos son válidos y el correo no está registrado, deberías ver **Cuenta creada correctamente**. Podés comprobar la nueva fila en la tabla `usuarios`.

La terminal queda ocupada mientras el servidor está funcionando. Para detenerlo, presioná `Ctrl+C`. Si querés ejecutar otros comandos mientras tanto, abrí otra terminal en la raíz del proyecto.

En Windows, si usás XAMPP y `php` no se reconoce en PowerShell, indicá la ruta al ejecutable:

```powershell
& "C:\xampp\php\php.exe" -S localhost:8000 -t public_php
```

Si instalaste XAMPP en otra carpeta, ajustá esa ruta. GitHub Desktop gestiona los cambios del código; PHP ejecuta la aplicación.

### Rutas disponibles

Una ruta indica qué pantalla o acción estamos pidiendo. **GET** se usa acá para abrir una página y **POST** para enviar el formulario.

| Método | URL | Resultado |
| --- | --- | --- |
| GET | `/` o `/index.php` | Página de inicio con datos ficticios. |
| GET | `/index.php?ruta=registro` | Formulario de registro con token CSRF; requiere conexión a la base. |
| POST | `/index.php?ruta=registro` | Validación y guardado del usuario; confirmación si se crea la cuenta o mensajes si hay errores de validación. |
| GET | `/index.php?ruta=ingresar` | Formulario de ingreso con token CSRF; si ya hay un usuario autenticado, redirige al inicio. |
| POST | `/index.php?ruta=ingresar` | Comprueba las credenciales e inicia la sesión; redirige al inicio si son correctas. |
| POST | `/index.php?ruta=salir` | Valida el token CSRF, elimina la sesión y su cookie, y redirige al inicio. No acepta GET. |
| POST | `/index.php?ruta=banear` | Un administrador crea un baneo para un usuario común; requiere sesión y token CSRF. Devuelve JSON. |
| POST | `/index.php?ruta=finalizar_baneo` | Un administrador finaliza un baneo vigente sin borrar su historial; requiere sesión y token CSRF. Devuelve JSON. |
| GET | `/index.php?ruta=contacto` | Formulario de consultas con CSRF; completa nombre y correo si hay sesión. Requiere conexión a la base. |
| POST | `/index.php?ruta=contacto` | Valida y guarda la consulta, intenta enviar el correo y redirige al formulario con una confirmación. |
| GET | `/index.php?ruta=resultados_buscar&buscar=texto&id_categoria_campana=1` | Busca campañas activas por texto y categoría; ambos filtros son opcionales. |
| GET | `/index.php?ruta=campana&id=123` | Detalle público de la campaña activa identificada por su ID. Devuelve 400 si el ID es inválido y 404 si no existe o no está activa. |
| GET | `/index.php?ruta=mis_donaciones` | Historial real del usuario autenticado, con insumos y enlaces a campañas activas. Incluye estados de pago cuando Mercado Pago está habilitado y sus migraciones están aplicadas. |

[`public_php/index.php`](public_php/index.php) recibe las peticiones y elige qué ejecutar según `ruta`. Una ruta desconocida devuelve **404** y un método no admitido, **405**. Las rutas usan parámetros en la URL y no necesitan reglas de reescritura de Apache.

[`app/vistas/parciales/rutas.php`](app/vistas/parciales/rutas.php) construye los enlaces que usan las vistas; el punto de entrada público resuelve esas peticiones. Registro e ingreso tienen bloques propios que llaman a sus controladores, por eso no aparecen en el arreglo `$vistas`. Para probarlos, entrá por `/index.php?ruta=registro` o `/index.php?ruta=ingresar`: abrir las vistas directamente saltea la preparación del formulario y del token CSRF.

Con Apache o XAMPP, configurá `public_php/` como directorio público. Si clonaste el proyecto dentro de `htdocs`, también podés entrar a `/plataforma-solidaria/public_php/index.php` desde tu servidor local.

## Ejecutar las pruebas

Desde la raíz del proyecto:

```bash
php tests/run_tests.php
```

En PowerShell con XAMPP, si PHP no está en el `PATH`:

```powershell
& "C:\xampp\php\php.exe" tests/run_tests.php
```

El ejecutor llama a las pruebas de **modelos, repositorios y controladores**. Necesita MariaDB y una base preparada con el esquema actual. Las pruebas de repositorios y registro escriben datos dentro de transacciones que se revierten al terminar; usá una base local de prueba. Algunos mensajes incluyen etiquetas `<br>` porque también se pensaron para verse en el navegador; revisá la salida además del código de salida.

Para ejecutar solo los modelos, sin conectarte a MariaDB:

```bash
php tests/run_tests.php modelos
```

También podés elegir una prueba por suite y nombre. Por ejemplo:

```bash
php tests/run_tests.php modelos Usuarios
php tests/run_tests.php modelos Camp
php tests/run_tests.php controladores RegistroController
php tests/run_tests.php controladores IngresoController
```

La prueba de registro requiere la base y comprueba el guardado, la contraseña hasheada, los permisos iniciales, el rechazo de correos duplicados, las validaciones y la protección CSRF.

La prueba de ingreso también requiere la base. Comprueba las credenciales, los errores del formulario, la renovación del identificador de sesión y del token CSRF, y el cierre de sesión. Los usuarios de prueba se crean dentro de una transacción que se revierte al terminar.

La prueba de Mis campañas comprueba el acceso con el usuario recuperado por el inicio de sesión, que solo se listen sus campañas y que el menú incluya un token CSRF para salir.

La prueba `php tests/run_tests.php controladores ContactoController` comprueba CSRF, validaciones, guardado e hidratación, la asociación con usuarios y la conservación de consultas cuando falla el correo. Sustituye la función de envío para no enviar correos reales y revierte los datos al terminar. Requiere tener creada la tabla `contactos`.

## Entender el recorrido del código

Usamos **MVC (Modelo-Vista-Controlador)** y repositorios para repartir responsabilidades. Así podemos trabajar en distintas partes y acordar qué datos se pasan entre ellas.

| Ubicación | Responsabilidad | Ejemplo |
| --- | --- | --- |
| `public_php/index.php` | Recibir la petición y elegir la ruta. | Derivar el envío de registro al controlador. |
| `app/controladores/` | Coordinar lo que necesita una petición. | Recibir un formulario y decidir qué vista mostrar. |
| `app/modelos/` | Representar los datos y sus reglas. | La clase `Usuario`, en `Usuarios.php`, valida el correo y genera el hash de la contraseña. |
| `app/repositorios/` | Ejecutar las consultas SQL mediante PDO, la interfaz de PHP para acceder a la base. | Buscar usuarios por correo. |
| `app/vistas/` | Presentar la información en HTML. | Mostrar el formulario y sus mensajes. |
| `app/vistas/parciales/` | Compartir partes de las pantallas. | Cabecera, menú, pie y funciones de presentación. |
| `public_php/assets/` | Guardar CSS, JavaScript e imágenes. | Estilos de botones y menú adaptable. |
| `config/conexion.php` | Crear y reutilizar la conexión con MariaDB. | Función `conectarBd()`. |
| `database/schema.sql` | Definir las tablas y los datos iniciales. | Tablas `usuarios` y `camp`. |
| `tests/` | Comprobar o explorar el comportamiento del código. | Rechazar un nombre vacío sin perder el anterior. |

Por ejemplo, al enviar el registro, el recorrido actual es:

```text
Formulario → public_php/index.php → RegistroController
  → validación de datos y token CSRF
  → consulta de correo y nivel de confianza inicial
  → Usuario::crear() → UsuariosRepository → MariaDB
  → vista de confirmación
```

El controlador comprueba los datos y crea la entidad con `Usuario::crear()`. **Crear un objeto `Usuario` no lo guarda en la base**: el guardado lo realiza `UsuariosRepository::insertarUsuario()`, que prepara los campos y llama a `CrudRepository::save()`. No se pasa `$_POST` completo al repositorio. Si hay errores de validación, se vuelve a mostrar el formulario con el nombre y correo ingresados, sin volver a mostrar las contraseñas.

### Del buscador al detalle de una campaña

`BuscadorController` usa `CampRepository::findByEstado(EstadoCamp::Activa, $texto, $categoria)`.
El resultado es una lista de objetos `Camp`: las vistas acceden a los datos con métodos como
`getNombre()` y `getId()`. Los filtros se aplican juntos en SQL antes de hidratar las entidades.
`buscarActivas()` delega en ese mismo método y también devuelve objetos.

Cada tarjeta es un enlace GET al punto de entrada público, con `ruta=campana&id=123`.
Solo se envía el identificador; `CampanaController` lo valida y vuelve a consultar la base.
La URL no contiene rutas a archivos de `app/`, y cambiar el ID no permite consultar campañas
suspendidas o finalizadas. El detalle muestra la campaña, su creador, categoría y objetivos reales.
La acción de donar dinero abre el formulario de aporte y el flujo de Checkout Pro Orders. Requiere configurar Mercado Pago siguiendo [su guía](MERCADOPAGO.md).

Pruebas específicas (requieren la base local de pruebas):

```bash
php tests/run_tests.php repositorios BuscadorRepository
php tests/run_tests.php controladores BuscadorController
php tests/run_tests.php controladores CampanaController
```

## Trabajar en las vistas

Antes de conectar una pantalla, acordá con quien trabaja en el controlador los nombres de los campos (`name`), la ruta de envío y los datos que recibirá la vista. En registro ya usamos `nombre`, `mail`, `pass`, `confirmar_pass` y el campo oculto `csrf_token`.

### Reutilizar la cabecera y el pie

Definí las variables de la pantalla antes de incluir la cabecera. Este ejemplo supone un archivo dentro de `app/vistas/`, cargado desde el punto de entrada público:

```php
<?php
$tituloPagina = 'Mi pantalla';
$paginaActual = null; // Usá una clave de rutas.php si corresponde marcar un enlace.
$estilosPagina = [];  // Por ejemplo, ['registro.css'] para cargar esa hoja adicional.
require __DIR__ . '/parciales/cabecera.php';
?>
<section class="seccion">
    <div class="contenedor">
        <h1>Mi pantalla</h1>
    </div>
</section>
<?php require __DIR__ . '/parciales/pie.php'; ?>
```

La cabecera abre la estructura HTML y `<main>`; el pie los cierra. Las variables disponibles están documentadas en [`cabecera.php`](app/vistas/parciales/cabecera.php).

- Para mostrar texto recibido de una persona o de la base dentro del HTML, usá `escapar($texto)`. Por ejemplo: `<?= escapar($nombre) ?>`.
- Para cambiar los destinos de los enlaces compartidos, editá [`rutas.php`](app/vistas/parciales/rutas.php). También tenés que implementar la ruta en `public_php/index.php` para que se pueda abrir.
- Las consultas SQL van en los repositorios. El procesamiento de formularios va en los controladores. Las validaciones del navegador ayudan a completar el formulario, pero el servidor tiene que comprobar los datos de nuevo.

### Reutilizar estilos

[`base.css`](public_php/assets/css/base.css) contiene colores, tamaños y componentes compartidos. Las hojas de cada pantalla, como `registro.css`, agregan su distribución específica y se cargan después.

Para ver ejemplos de botones, formularios, tarjetas y menús, iniciá otro servidor local desde la raíz:

```bash
php -S localhost:8001 -t .
```

Abrí <http://localhost:8001/app/vistas/guia-estilos.php>. Agregá `?sesion=1` para ver el menú de un usuario o `?sesion=admin` para ver el de un administrador. Son **datos simulados**: estos parámetros no inician sesión ni otorgan permisos. También podés abrir `/app/vistas/inicio-demo.php` para ver la maqueta inicial.

Este segundo servidor permite abrir las vistas directamente y es solo para la vista previa local. Para probar el recorrido de la aplicación, usá el servidor de `public_php/` en el puerto 8000.

Si necesitás un componente compartido nuevo, agregalo a `base.css` y mostrá un ejemplo en la guía de estilos. Así el resto del equipo puede encontrarlo y reutilizarlo.

## Preparar MariaDB

Este paso hace falta para usar el registro y para trabajar con repositorios o ejecutar pruebas que acceden a la base.

1. Iniciá MariaDB. En XAMPP, el servicio aparece como **MySQL**.
2. En una instancia local de prueba, importá [`database/schema.sql`](database/schema.sql) con phpMyAdmin o el cliente de MariaDB. El script crea la base `todosparauno`, las tablas y los niveles de confianza iniciales. **Usalo en una base nueva**: las tablas no tienen `IF NOT EXISTS`, así que volver a importarlo genera errores.
3. Revisá [`config/conexion.php`](config/conexion.php). Por defecto intenta conectarse a `localhost`, base `todosparauno`, usuario `root` y contraseña vacía. Para usar tus propias credenciales, creá `config/conexion.local.php`, que está excluido de Git, con un arreglo como este:

   ```php
   <?php
   return [
       'dsn' => 'mysql:host=localhost;dbname=todosparauno;charset=utf8mb4',
       'usuario' => 'tu_usuario',
       'password' => 'tu_contraseña',
   ];
   ```

4. Comprobá que PHP tenga habilitada la extensión `pdo_mysql`. Si importás con phpMyAdmin, también necesitás Apache iniciado.

Si ya tenías una base creada, traer los cambios de Git **no actualiza sus tablas**. Compará la estructura con `database/schema.sql`: el registro espera `usuarios.id_validacion`, relacionada con `validaciones.id`, y una fila en `validaciones` con `nivel = 1`. Una base antigua con la columna `usuarios.validacion` necesita actualizarse antes de probar el guardado. No hace falta borrar tus datos ni volver a importar todo el esquema para corregir esa diferencia.

### Comprobar el registro

Con la base preparada, abrí el formulario desde `/index.php?ruta=registro` y verificá con datos ficticios que:

1. Un formulario válido muestra **Cuenta creada correctamente** y crea una sola fila en `usuarios`, con `admin = 0`, `verificado = 0` y el `id_validacion` correspondiente al nivel `1`.
2. La contraseña se guarda como **hash**, el resultado de `password_hash()`, y se comprueba con `password_verify()`.
3. Un correo repetido, un dato inválido o contraseñas que no coinciden no crean la cuenta y muestran un mensaje útil.
4. Si hay un error, el formulario conserva nombre y correo, sin volver a mostrar las contraseñas.
5. Un envío sin token CSRF válido devuelve **403** y no registra al usuario. Para enviar normalmente, abrí primero el formulario desde la aplicación.

La sesión que se abre para proteger el formulario no representa por sí sola un usuario autenticado. La identidad se guarda únicamente después de un ingreso correcto. La verificación de la cuenta sigue pendiente y no impide ingresar.

### Preparar y comprobar contacto

Para una base nueva, importá [`database/schema.sql`](database/schema.sql) desde phpMyAdmin: ese archivo ya crea `contactos` junto con las demás tablas. Si tenías datos en una base anterior, exportalos antes de reemplazarla. La conexión de la aplicación puede tener permisos limitados a consultar y modificar registros.

Abrí **Contacto**, completá una consulta con datos ficticios y enviá. El servidor valida los campos y el token CSRF, guarda una fila en `contactos` y redirige al formulario con **Recibimos tu consulta**. Recargar esa página de confirmación no repite el envío. Un formulario inválido conserva los campos y no crea registros. Si hay una sesión iniciada, la consulta se asocia al usuario recuperado de esa sesión; las visitas sin cuenta también pueden escribir. Si se elimina una cuenta, sus consultas se conservan con `id_usuario = NULL`.

El aviso usa **SMTP autenticado con TLS**, mediante PHPMailer 7.1.1 incluido en `lib/PHPMailer/`. No requiere Composer ni configurar `sendmail`. La dirección de quien consulta se usa como `Reply-To`; el remitente y el destinatario salen de configuración privada. Por defecto, ambos son `grupo@todospara.uno` y el envío está **deshabilitado** hasta completar las credenciales.

**Para probar el proyecto en otra computadora no hace falta configurar correo ni compartir contraseñas.** Prepará la base, usá el formulario Contacto e ingresá con una cuenta administradora: la consulta aparece en **Administración → Mensajes**, guardada en la base de esa instalación. Este guardado ocurre siempre, esté habilitado SMTP o no; el correo es un aviso adicional. Las consultas realizadas en otra computadora no se sincronizan automáticamente con la base del equipo.

Para habilitarlo:

1. Copiá [`config/correo.ejemplo.php`](config/correo.ejemplo.php) a `config/correo.local.php` si este último no existe. Está excluido de Git y fuera de la carpeta pública; no se deben compartir ni versionar contraseñas.
2. Completá el host SMTP, usuario y contraseña de la casilla. Para la casilla actual de DonWeb, el servidor es `c2770751.ferozo.com`, puerto `465`, seguridad `smtps` y usuario `grupo@todospara.uno`. Conservá `remitente` con esa cuenta. No es la contraseña del panel de DonWeb, sino la de la casilla.
3. Cambiá `habilitado` a `true`. PHP necesita OpenSSL y acceso saliente al servidor SMTP. El certificado se verifica; no se admiten certificados autofirmados ni conexiones sin cifrado.
4. Ejecutá `php utilidades/probar_correo.php --comprobar`. Valida la configuración sin abrir conexiones ni enviar mensajes.
5. Cuando quieras realizar una entrega real, ejecutá `php utilidades/probar_correo.php --enviar`. Envía un único mensaje de prueba al destino configurado; revisá también Spam. No muestra contraseñas ni crea consultas en la base.
6. Probá **Contacto** desde la aplicación. La consulta se guarda primero y el aviso se envía al destinatario configurado. Responder el correo debe dirigir la respuesta al visitante.

También se admiten las variables de entorno `CORREO_HABILITADO`, `CORREO_SMTP_HOST`, `CORREO_SMTP_PUERTO`, `CORREO_SMTP_SEGURIDAD`, `CORREO_SMTP_USUARIO`, `CORREO_SMTP_PASSWORD`, `CORREO_REMITENTE` y `CORREO_DESTINO`. El archivo local tiene prioridad.

Guardar la consulta funciona aunque el correo esté deshabilitado, falle la autenticación o el servidor rechace el envío. La columna `correo_enviado` indica que el servidor SMTP aceptó el mensaje, **no confirma su llegada a la bandeja de entrada**. No hay reintentos automáticos: las consultas siguen disponibles en Administración. Las pruebas automatizadas sustituyen la entrega para no enviar mensajes a casillas reales:

```bash
php tests/run_tests.php servicios CorreoServicio
php tests/run_tests.php controladores ContactoController
```

Referencias: [configuración SMTP de DonWeb](https://soporte.donweb.com/es/articles/15819754-correo-profesional-buenas-practicas-configuracion-segura-de-envios-desde-formularios-y-smtp) y [PHPMailer](https://github.com/PHPMailer/PHPMailer).

### Comprobar el ingreso y la salida

La sesión vence tras **10 minutos sin solicitudes a la aplicación**. Al volver a navegar o enviar un formulario, se pide ingresar nuevamente y la acción vencida no se procesa. El plazo se controla en el servidor; las solicitudes AJAX también cuentan como actividad. Las cabeceras de seguridad y las pruebas se describen en [Cabeceras y sesión inactiva](docs/seguridad/cabeceras-y-sesion.md).

1. Creá una cuenta de prueba y abrí **Ingresar** desde el menú.
2. Enviá su correo y contraseña. Deberías volver al inicio y ver el nombre del usuario en el menú.
3. Navegá al buscador o a contacto. El menú debe conservar al usuario; sus datos se consultan en la base usando el ID guardado en la sesión.
4. Elegí **Salir** desde el menú del usuario. Deberías volver al inicio y ver las opciones **Ingresar** y **Crear cuenta**.
5. Probá un correo inexistente o una contraseña incorrecta. Ambos casos muestran **El correo o la contraseña son incorrectos**, conservan el correo ingresado y no inician sesión.

El cierre se envía mediante un formulario POST con token CSRF. No se puede cerrar la sesión abriendo un enlace GET a `?ruta=salir`. El guardado de documentos y las acciones de creación o edición de campañas siguen pendientes. Las donaciones monetarias cuentan con su recorrido de Orders, pendiente de la configuración y verificación externa de Mercado Pago.

Un baneo vigente impide iniciar sesión y muestra **Tu cuenta se encuentra baneada** con respuesta **403**. Si el usuario ya tenía una sesión abierta, la siguiente petición a la aplicación revoca su identidad, renueva la sesión y el token CSRF, y detiene la acción solicitada con el mismo mensaje. Los baneos vencidos, levantados manualmente o que todavía no comenzaron no bloquean el acceso; un baneo sin fecha de fin se considera permanente. Por ahora, la administración de baneos desde una pantalla sigue pendiente.

`BaneoController` reutiliza `Csrf::validar()`, los repositorios y las validaciones de `Baneo`. Para crear un baneo, el POST a `?ruta=banear` recibe `id_usuario`, `motivo`, `csrf_token` y, opcionalmente, `fecha_fin`. Si la fecha está vacía o no se envía, el baneo es permanente. Una fecha de fin debe ser futura y usar `AAAA-MM-DD HH:MM:SS` o el formato de un campo HTML `datetime-local` (`AAAA-MM-DDTHH:MM`), según la hora de la base. El inicio se asigna al momento de la operación. Para finalizarlo, el POST a `?ruta=finalizar_baneo` recibe `id_baneo`, `csrf_token` y `motivo_unban` (obligatorio, de 1 a 500 caracteres). El levantamiento guarda `fecha_unban = CURRENT_TIMESTAMP` (fecha y hora del desbaneo según la base) y la explicación normalizada sin cambiar `fecha_fin`, que conserva el vencimiento original. Un baneo levantado deja de bloquear el acceso, pero permanece en el historial; otro baneo vigente del mismo usuario sigue bloqueándolo. No se puede levantar de nuevo, ni levantar uno vencido o que aún no comenzó.

La identidad del administrador se obtiene del ID guardado en la sesión y sus permisos se consultan en la base en cada petición. No se permite banearse a uno mismo ni banear a otros administradores. Tampoco se crea otro baneo si el usuario ya tiene uno vigente. Las respuestas JSON incluyen `mensaje` y, cuando la operación tiene éxito, `id_baneo`. Crear devuelve **201**; finalizar, **200**. Los errores de sesión, permisos o CSRF no modifican los registros. La prueba `php tests/run_tests.php controladores BaneoController` verifica estas reglas dentro de una transacción que se revierte al terminar.

### Actualizar una base existente

Para actualizar tu base existente, importá `database/migrations/20261028_imagen_y_desbaneo.sql` desde el cliente de MariaDB o phpMyAdmin, seleccionando tu base existente. Este único archivo agrega `camp.imagen`, `baneados.fecha_unban` (`DATETIME NULL`) y `baneados.motivo_unban`, conservando los datos existentes. Comprueba cada columna y agrega solo las que faltan: podés volver a ejecutarlo si ya tenías `imagen` o habías aplicado una parte.

Si creás una base nueva, importá solamente `database/schema.sql`, que ya incluye estos campos. No ejecutes la migración después de importar el schema actualizado ni vuelvas a importar el schema sobre tu base existente.

El código de baneos requiere estos campos antes de usarse. Los registros anteriores quedan con `fecha_unban = NULL` y motivo nulo; las fechas originales se conservan. El historial anterior no permite distinguir qué baneos se levantaron manualmente, porque esa operación se registraba cambiando `fecha_fin`.

## Buscar campañas

Desde **Explorar campañas**, buscá una palabra del nombre o de la descripción y, si querés, elegí una categoría. Ambos filtros se combinan y solo se muestran campañas activas. Dejá los campos vacíos para explorarlas todas. Los resultados conservan los filtros y la URL se puede compartir o recargar.

Las categorías y campañas se leen de MariaDB mediante `BuscadorController`, `CatCampRepository` y `CampRepository`. La búsqueda no agrega campañas de ejemplo: si la base está vacía, muestra el estado sin resultados. Las tarjetas muestran el tipo de ayuda, la categoría y la descripción; el detalle y la donación se implementan en sus respectivos recorridos.

Para comprobar el buscador con MariaDB preparada:

```bash
php tests/run_tests.php repositorios BuscadorRepository
php tests/run_tests.php controladores BuscadorController
```

Las pruebas crean sus categorías, usuario y campañas dentro de una transacción y deshacen esos registros al terminar. Comprueban filtros combinados, búsqueda en descripción, estados públicos, caracteres especiales, validación y escape del HTML.

## Trabajar en equipo

Una **rama** es una línea de trabajo para desarrollar un cambio. Un **commit** guarda un conjunto de cambios en tu repositorio local. Un **pull request (PR)** propone integrar los commits de tu rama y permite que otra persona los revise antes de sumarlos a `main`.

### Preparar y compartir un cambio

1. Revisá con `git status` si tenés cambios pendientes. Guardalos en la rama que corresponda antes de cambiar de tarea.
2. Con el directorio de trabajo limpio, actualizá `main` y creá una rama con un nombre que describa la tarea:

   ```bash
   git switch main
   git pull --ff-only origin main
   git switch -c docs/guia-registro
   ```

   `--ff-only` permite actualizar sin crear un commit de mezcla. Si Git indica que las ramas divergieron, revisá qué commits tiene cada una con el equipo antes de continuar.

3. Hacé un cambio centrado en esa tarea. Si afecta campos de formularios, tablas o métodos que otra persona está usando, acordá el cambio antes de conectarlo.
4. Probá el recorrido que modificaste y ejecutá las pruebas de modelos. Si cambiaste una regla, agregá una prueba que compruebe el resultado y falle cuando no se cumpla.
5. Revisá `git diff`, agregá los archivos de la tarea y creá un commit. Por ejemplo, para un cambio solo en este README:

   ```bash
   git add README.md
   git commit -m "Aclara cómo probar el registro"
   git push -u origin docs/guia-registro
   ```

6. Abrí un PR en GitHub con destino a `main`. Explicá **qué problema resolviste, cómo probarlo y qué queda pendiente**. Si cambiaste una pantalla, sumá una captura. Otra persona revisa la propuesta antes de integrarla.

Con **GitHub Desktop**, el mismo recorrido se hace con **Current branch > main**, **Fetch origin / Pull origin**, **New branch**, selección de archivos, **Commit**, **Publish branch / Push origin** y **Create Pull Request**.

Si aparece un conflicto, significa que Git necesita ayuda para combinar cambios sobre una misma parte del archivo. Revisá ambas versiones con quien trabajó ahí, conservá el comportamiento acordado y volvé a probar antes de compartir la resolución.

### Escribir comentarios útiles

Explicá para qué sirve una parte, qué datos espera o por qué necesita una decisión particular. Por ejemplo, un CBU se representa como texto para conservar sus ceros iniciales. Los tipos y nombres claros ayudan; el comentario agrega el contexto que el código por sí solo no cuenta.

Si documentás una integración pendiente, indicá qué falta y dónde se hará. Al implementarla, actualizá también el comentario y esta guía.

## Resolver problemas frecuentes

| Problema | Qué revisar |
| --- | --- |
| La terminal no reconoce `php`. | Comprobá que esté instalado y en el `PATH`, la lista de carpetas donde la terminal busca ejecutables. Con XAMPP podés usar la ruta completa que mostramos arriba. |
| Aparece `Call to undefined function mb_strlen()`. | Habilitá `mbstring` en el PHP que estás ejecutando. `php --ini` muestra su configuración y `php -m` lista las extensiones activas. Reiniciá el servidor después del cambio. |
| Aparece `could not find driver` al usar la base. | Revisá con `php -m` que `pdo_mysql` esté habilitada. |
| Aparece `Access denied` o `Connection refused`. | Revisá las credenciales de `config/conexion.local.php` y que MariaDB esté iniciado. Si no existe ese archivo, se usan los valores por defecto de `config/conexion.php`. |
| El registro falla porque no existe `id_validacion`. | Compará la tabla `usuarios` con `database/schema.sql`. Una base local antigua puede tener todavía la columna `validacion`; actualizar el código no actualiza la base. |
| El registro devuelve **403** o falta `$csrfToken`. | Abrí `/index.php?ruta=registro` desde el servidor de `public_php/`, permití las cookies de sesión y enviá desde ese formulario. No abras la vista directamente. |
| Ingresar o salir devuelve **403**. | Recargá el formulario o la página y volvé a enviar. El token anterior deja de ser válido al iniciar o cerrar sesión. Permití las cookies de sesión del sitio. |
| El formulario de ingreso devuelve **405** al enviarlo. | Comprobá que la copia servida por Apache esté actualizada y que `public_php/index.php` acepte POST para `ingresar`. |
| El servidor no puede usar el puerto 8000. | Detené el servidor que ya lo ocupa o elegí otro puerto, por ejemplo `php -S localhost:8002 -t public_php`. Abrí ese mismo puerto en el navegador. |
| La página abre sin estilos. | Entrá por la URL del servidor PHP y revisá que hayas usado `-t public_php` desde la raíz. Abrir el archivo con doble clic no ejecuta PHP. |
| Al publicar una campaña aparece `Permission denied` o `Permiso denegado` en `subidas/campanas`. | El usuario que ejecuta PHP necesita escribir en esa carpeta. Seguí [Permisos de imágenes en XAMPP para Linux](#permisos-de-imágenes-en-xampp-para-linux). Git no conserva propietarios ni permisos de escritura de las carpetas. |
| Un enlace no cambia de pantalla. | Revisá si su destino en `rutas.php` sigue siendo `#`: esa funcionalidad todavía está pendiente. |

La organización de esta guía toma como referencia la [documentación de Luanti para preparar el entorno](https://docs.luanti.org/for-creators/development-setup/) y sus [guías de Git](https://docs.luanti.org/for-engine-devs/git-guidelines/): instrucciones por tarea, ejemplos concretos y cambios que se puedan revisar por separado.


## Donaciones de insumos: punto de entrega y recepción

Para una base existente, importá [`database/migrations/20261104_donaciones_sin_cuenta.sql`](database/migrations/20261104_donaciones_sin_cuenta.sql). Permite `NULL` en `donacion.id_usuario`, conservando los datos y la clave foránea; se puede repetir. Las instalaciones nuevas ya incluyen este cambio en `database/schema.sql`.

- En **Mis campañas**, el creador de una campaña activa de insumos puede abrir **Definir punto de entrega**, elegir provincia/localidad y marcar un único lugar en el mapa. La dirección o referencia admite horarios de recepción. La ubicación se guarda en `ubicaciones` y queda asociada mediante `camp.id_ubicacion`; editarla reutiliza ese registro.
- En el detalle público se muestran el mapa y la referencia. Todos los insumos pedidos se entregan en ese mismo lugar.
- Desde **Mis campañas → Ver insumos recibidos y registrar entrega**, el creador ingresa el correo del donante, el objetivo y la cantidad efectivamente recibida. Se reutiliza `UsuariosRepository::findByMail()`: si el correo coincide con una cuenta, la entrega se asocia a ese usuario; si no, se guarda con `id_usuario = NULL` y se muestra como **Donante sin cuenta**. No se crea una cuenta ni se conserva el correo para asociarlo a futuros registros. La confirmación agrega un registro a `donacion` y suma la cantidad a `objetivos.parcial` dentro de una transacción.
- El formulario tiene CSRF y una clave de sesión de un solo uso para evitar que reenviarlo duplique la recepción. Una nueva recepción intencional debe abrirse como formulario nuevo.
- El historial de recepciones solo es visible para el creador. El progreso actualizado es público. Las cantidades usan la unidad del objetivo y admiten hasta dos decimales; se conservan también entregas que superen la meta.
- No se registran promesas de donación ni una doble confirmación: el creador es quien confirma la entrega. La estructura actual exige un donante con cuenta; no se crean usuarios ficticios para entregas anónimas. No se cambia automáticamente el estado de la campaña ni el nivel de confianza.
- La creación completa de campañas continúa como tarea separada; este recorrido funciona con las campañas ya guardadas.

Pruebas con la base local, con datos de prueba revertidos al terminar:

```bash
php tests/run_tests.php controladores PuntoEntregaController
php tests/run_tests.php controladores RecepcionInsumosController
```


### Historial del donante

**Mis donaciones** consulta `donacion` para el usuario autenticado y muestra las campañas, insumos, cantidades y fechas reales. Una recepción registrada por el creador aparece en la cuenta del donante si su correo coincidía con una cuenta al registrarla. Las entregas sin cuenta suman al progreso de la campaña y figuran en el historial del creador, pero no aportan a su nivel de confianza ni se atribuyen a otro usuario. Para el nivel del creador solo cuentan las donaciones recibidas de otros usuarios registrados. Cada entrega tiene su propia tarjeta. Las campañas activas tienen un botón para abrir su detalle; las suspendidas o finalizadas conservan el registro sin enlazar a un detalle público inaccesible.

```bash
php tests/run_tests.php controladores MisDonacionesController
```


## Niveles de confianza y documento

Se reutiliza `validaciones` para los nombres y las descripciones, y `usuarios.id_validacion` para el nivel actual. No requiere cambios de estructura ni modificar esos textos.

- Sin DNI o Pasaporte cargado, el usuario permanece **Blanco**, aunque tenga donaciones.
- Con documento y sin donaciones computables: **Celeste**. Cuentan las realizadas con la cuenta y las recibidas de otros usuarios registrados; las entregas recibidas sin cuenta no aportan al nivel. La descripción del perfil es «Usuario con documento y sin donaciones de usuarios registrados». Para actualizarla en una base existente, importá [`database/migrations/20261104_descripcion_celeste.sql`](database/migrations/20261104_descripcion_celeste.sql).
- Con documento y 1 o 2 donaciones: **Azul**.
- Con documento y 3 o más donaciones: **Violeta**.

Se cuenta cada registro de `donacion` una vez para cada participante: como realizado para el donante y como recibido para el creador de la campaña. Para el nivel se suman ambos tipos de actividad; no se cuentan promesas ni cantidades de unidades como donaciones distintas. No es necesario que la campaña alcance su meta. Las donaciones anteriores se reconocen al cargar el documento.

El nivel se recalcula al navegar con sesión iniciada y al guardar el documento. El perfil y el panel **Mi cuenta → Perfil** muestran el nombre y la descripción de la base. La carga del documento requiere sesión y CSRF, solo afecta al usuario autenticado y no modifica el indicador `verificado`. En el listado administrativo, **Documento cargado** muestra un tilde verde cuando el usuario ingresó DNI o pasaporte; no expone el número del documento.

```bash
php tests/run_tests.php controladores PerfilController
```


## Crear campañas con varios objetivos

La ruta `crear_campana` admite GET y POST y requiere sesión. Se usan categorías reales de la base, CSRF y una clave de sesión de un solo uso para evitar publicaciones duplicadas.

En una campaña de insumos se pueden agregar o quitar hasta 20 filas: categoría del insumo, nombre con su unidad y cantidad positiva con hasta dos decimales. Los nombres se reutilizan o agregan al catálogo de subcategorías existente. Cada fila genera un objetivo independiente, con progreso inicial cero. Todos comparten un único punto de entrega, seleccionado buscando un lugar o dirección, o haciendo clic en el mapa. Las coordenadas se guardan en campos ocultos; provincia y localidad se completan cuando coinciden con el catálogo y pueden revisarse. No se cambia la estructura de la base.

Las campañas de dinero guardan su monto objetivo y CBU/CVU. Guardar la campaña, su ubicación y los objetivos es una operación atómica. Ante un error se conservan los campos y las filas para corregirlos. Se retiró el campo de fecha límite, que no tiene una columna donde persistirse en el esquema actual.

```bash
php tests/run_tests.php controladores CrearCampanaController
```


### Buscar el punto de entrega

Crear campaña y editar su punto de entrega comparten un buscador de lugares/direcciones con Photon, basado en OpenStreetMap. La búsqueda se realiza al pulsar **Buscar en el mapa** o Enter; no hace consultas mientras se escribe. Se muestran hasta cinco resultados en Argentina. Elegir uno centra el mapa, guarda las coordenadas ocultas y completa la referencia; se pueden agregar horarios después. También se puede ajustar el marcador arrastrándolo o haciendo clic en el mapa. Revisar provincia y localidad si el proveedor no las reconoce en el catálogo.

Se utiliza caché durante la visita, una sola búsqueda simultánea y un tiempo de espera de diez segundos. El servicio público admite uso moderado para proyectos, sin garantía de disponibilidad: [documentación de Photon](https://github.com/komoot/photon#demo-server). Si falla la búsqueda, se conserva el punto anterior y se puede elegir otro haciendo clic en el mapa. No se requieren claves ni cambios de estructura en la base.


## Imágenes de campañas (integración del PR #49)

Se integraron el modelo `CampanaImagen`, el repositorio, la validación/almacenamiento, la selección múltiple con vista previa y la migración aportados en [el PR #49](https://github.com/todos-para-uno/plataforma-solidaria/pull/49). Se conserva el formulario actual: múltiples insumos con cantidades, búsqueda del punto de entrega, documento y niveles de confianza, y la paleta visual.

### Base existente

Importar **solo** `database/migrations/20261101_campana_imagenes.sql` en la base seleccionada desde phpMyAdmin o un usuario administrador. La cuenta de la aplicación necesita permisos de lectura/escritura en la nueva tabla. La migración agrega `campana_imagenes`, se puede repetir y conserva los datos y la columna `camp.imagen`. Para una base nueva, el esquema completo ya incluye la tabla; no reimportar el esquema sobre una base con datos.

Las campañas sin fotos continúan funcionando mientras se importa la migración. Publicar con fotos requiere que la tabla ya exista.

### Subidas y presentación

- Hasta 4 fotos opcionales PNG, JPG o WEBP, con el límite efectivo que permita PHP (máximo de aplicación: 5 MB por foto). Permite arrastrar, quitar y elegir portada.
- Se validan los archivos en el servidor y se guardan con nombres aleatorios en `public_php/subidas/campanas/`. PHP necesita permiso para escribir allí. Las fotos no se versionan.
- La recodificación con GD es obligatoria: si falta el soporte del formato, EXIF para JPEG o falla la conversión, se rechaza la subida y se limpian los archivos parciales. Nunca se conserva el original como alternativa. Se limita también la resolución y el presupuesto de memoria antes de decodificar. Campañas y perfiles comparten `ImagenesSubidas`.
- Se corrigieron los nombres del PR: `campanas` es una carpeta real, y los archivos de configuración son `.gitignore` y `.htaccess`, con punto inicial. Apache usa este último para desactivar el listado y bloquear archivos ejecutables. En otros servidores debe configurarse la protección equivalente; el servidor de desarrollo de PHP no procesa `.htaccess`.
- La campaña, sus objetivos y sus filas de imágenes se guardan en una transacción. Si falla, se revierten las filas y se limpian los archivos creados. Si hay errores del formulario, se conservan los campos de texto y se solicita volver a elegir las fotos.
- La portada se muestra en inicio, resultados de búsqueda y Mis donaciones. El detalle muestra la portada y las fotos adicionales. No se reemplazan las imágenes ilustrativas previas.

```bash
php tests/run_tests.php servicios ImagenesCampana
php tests/run_tests.php controladores CrearCampanaImagenes
php tests/run_tests.php controladores
node tests/js/PuntoEntregaTest.js
```

La prueba de integración de imágenes informa `PENDIENTE` si aún no existe la tabla. Las pruebas de archivos usan fotos temporales y las de base revierten los registros de prueba.

### Permisos de imágenes en XAMPP para Linux

Si el proyecto está en `/opt/lampp/htdocs/plataforma-solidaria`, Apache puede ejecutar PHP con un usuario distinto del que clonó el repositorio. Aunque `public_php/subidas/campanas/` exista, ese usuario necesita permisos para crear archivos allí.

Consultá las directivas `User` y `Group` en `/opt/lampp/etc/httpd.conf` y comprobá el usuario de los procesos de Apache con `ps -eo user,comm`. Si Apache usa el usuario y grupo `daemon`, ejecutá desde la raíz del proyecto:

```bash
mkdir -p public_php/subidas/campanas
sudo chgrp daemon public_php/subidas/campanas
sudo chmod 2775 public_php/subidas/campanas
sudo -u daemon test -w public_php/subidas/campanas && echo "Apache puede escribir las imágenes"
```

Si las directivas indican otros nombres, reemplazá el grupo en `chgrp` y el usuario en `sudo -u`. El modo `2775` permite escribir al dueño y al grupo, mantiene la lectura pública de las fotos y hace que los nuevos archivos hereden el grupo de la carpeta. Los directorios superiores también deben permitirle a Apache recorrer la ruta.

Volvé a elegir las fotos y publicá de nuevo. Este ajuste es local a cada máquina: actualizar la rama no cambia los permisos. Limitá el cambio a la carpeta de imágenes; no hace falta usar `chmod 777` ni cambiar permisos de todo el proyecto. Durante el desarrollo, el formulario muestra el detalle técnico del error, incluida la ruta afectada, y el controlador también lo registra en PHP/Apache. Se mantienen los warnings de escritura de PHP sin suprimir; su visualización depende de `display_errors` y `error_reporting` del servidor.

## Guardado del perfil y foto de usuario

**Mi cuenta → Actualizar perfil** y la página **Mi perfil** permiten guardar nombre, apellido opcional y foto opcional, reemplazarla o quitarla. La página funciona sin JavaScript; la previsualización del navegador es opcional. El guardado requiere sesión, POST y CSRF, y solo modifica la cuenta autenticada: ignora identificadores, permisos, correo y rutas enviados por el navegador.

Para una base existente, importar [`database/migrations/20261104_imagen_perfil.sql`](database/migrations/20261104_imagen_perfil.sql) con un administrador. Agrega `usuarios.apellido` y `usuarios.avatar`, conserva los datos y se puede repetir. Las bases nuevas ya incluyen estas columnas en `database/schema.sql`.

- Se admite una foto JPG/JPEG o WebP, hasta 5 MB (o el límite menor de PHP) y 12 megapíxeles. También se comprueba que alcance la memoria disponible antes de decodificarla; algunas resoluciones pueden superar ese presupuesto.
- Se comprueban la subida HTTP real, los errores de transferencia, el tamaño real, la extensión y el contenido con Fileinfo y `getimagesize`. No se confía en el MIME del navegador. PNG, GIF, SVG y otros formatos se rechazan para el perfil.
- GD debe decodificar y recodificar la foto. Se corrige la orientación EXIF, se recorta desde el centro sin deformarla y se genera únicamente un WebP de **250 × 250 píxeles**, sin copiar metadatos EXIF/GPS ni datos anexos. Si falla, no se guarda el original y el perfil anterior se conserva.
- Los avatares quedan en `data/usuarios/`, fuera de `public_php`, con nombres aleatorios y permisos privados. La base guarda solo una ruta interna relativa. PHP necesita leer y escribir esa carpeta; no usar permisos `777`. Si PHP corre con otro usuario, asignarle la carpeta como propietario y usar permisos `700` para la carpeta y `600` para las imágenes.
- Publicar únicamente `public_php` como raíz del servidor. Si Apache publica todo el repositorio, `data/usuarios/.htaccess` bloquea el acceso directo; otros servidores requieren una regla equivalente para impedir publicar `data/`. El servidor de desarrollo de PHP no interpreta `.htaccess`.
- La foto se entrega mediante `?ruta=imagen_perfil`: requiere sesión, sirve exclusivamente el avatar propio, no acepta rutas ni IDs externos y usa `Content-Type: image/webp`, `nosniff` y caché privada deshabilitada. Sin foto se muestran las iniciales.
- Al reemplazar o quitar una foto, el archivo anterior se elimina después de guardar el cambio. Si falla el guardado en la base, se limpia la imagen nueva.

### Bibliotecas necesarias

**GD de PHP con soporte JPEG y WebP**, más las extensiones **EXIF**, **Fileinfo** y **Mbstring** (esta última ya se utiliza en la aplicación). No se necesita Composer ni ImageMagick. La instalación de GD y sus formatos está documentada en el [manual de PHP](https://www.php.net/manual/en/image.installation.php).

En Debian/Ubuntu, el paquete habitual es `php-gd` (o el paquete de GD que corresponda a la versión de PHP utilizada). En XAMPP para Windows, habilitar `extension=gd`, `extension=exif` y `extension=fileinfo` en el `php.ini` que usa Apache. Reiniciar Apache o PHP-FPM después de habilitar extensiones. Comprobar que se habiliten en el PHP del servidor web; la consola puede utilizar otra configuración.

Comprobación desde la consola:

```bash
php -r 'var_export(["GD" => extension_loaded("gd"), "JPEG" => function_exists("imagecreatefromjpeg"), "WebP" => function_exists("imagewebp"), "EXIF" => extension_loaded("exif"), "Fileinfo" => extension_loaded("fileinfo")]);'
php tests/run_tests.php servicios ImagenPerfil
php tests/run_tests.php controladores PerfilImagenController
```
