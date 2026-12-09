# Respaldo para presentar sin internet

La alternativa local usa Apache, PHP y MariaDB. No requiere Python, conexión al
VPS ni servicios externos para recorrer campañas y registrar entregas de insumos.

## Preparar la copia

Desde la raíz del proyecto:

```sh
php utilidades/preparar_presentacion.php
```

El resultado queda en `output/presentacion-offline/todosparauno-presentacion/`,
fuera de Git. Si ya existe, el preparador se detiene sin sobrescribirla. Se puede
indicar otra carpeta como primer argumento para generar una nueva versión.

La copia contiene archivos públicos del proyecto, las siete campañas y cuentas
ficticias del esquema y sus fotos. No copia configuraciones privadas, tokens,
subidas personales, respaldos, diagnósticos ni datos del VPS. Incluye los estilos
locales actuales de los archivos versionados, aunque todavía no se hayan commiteado.

## Debian con Apache y MariaDB

En la carpeta generada:

```sh
sudo bash INSTALAR_EN_APACHE_DEBIAN.sh
```

Este instalador no descarga ni instala programas. Comprueba los requisitos,
crea una base y un usuario exclusivos y publica solo `public_php/` mediante un
alias de Apache restringido a clientes locales. No reemplaza la instalación de
desarrollo. Se detiene si ya existen la carpeta, la base o el usuario reservados
para la presentación, en lugar de borrarlos o reiniciar los ensayos.

Después se abre **http://localhost/todosparauno-presentacion/**.
Si los servicios no arrancaron al encender la notebook:

```sh
sudo systemctl start apache2 mariadb
```

No hay que dejar un script ejecutándose ni iniciar un servidor Python.

## Windows

El archivo `LEEME.txt` de la copia explica cómo usarla con Apache y MySQL/MariaDB
de XAMPP, importar la base nueva y ajustar la conexión de demostración si hace
falta. Requiere una computadora preparada y un ensayo previo: copiar la carpeta
sola a un pendrive no convierte una aplicación PHP en un ejecutable autónomo.

## Recorrido sugerido

1. Iniciar sesión como `ana@todosparauno.test`.
2. Buscar **Abrigo** y abrir **Abrigo para el invierno**.
3. Mostrar objetivos, fotos y referencias de entrega.
4. Registrar dos camperas recibidas de `bruno@todosparauno.test`.
5. Volver al detalle para mostrar el progreso.
6. En otro navegador, iniciar sesión como Bruno y abrir **Mis donaciones**.

Las cuentas ficticias usan `Demo2026!`. Cada ensayo registra entregas de verdad
en la base local de presentación; no se sincronizan con el sitio publicado.

## Límites de la copia

Los pagos de Mercado Pago, los mapas interactivos, la búsqueda de direcciones
y las redes sociales necesitan internet. La copia omite las descargas de mapas
y bibliotecas externas, mantiene las referencias de entrega y deshabilita los
pagos y el SMTP. Contacto puede guardar consultas localmente. Para la exposición,
usar una campaña ya preparada en lugar de configurar un punto nuevo en el mapa.

Probar el recorrido con el wifi apagado antes de salir. Llevar además video y
PDF en el pendrive y probar el proyector, el cable/adaptador y la duplicación de
pantallas en la notebook que se vaya a usar.
