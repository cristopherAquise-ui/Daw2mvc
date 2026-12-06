# Star Bites — Gastro Galáctico

Proyecto web de restaurante para el módulo **Desarrollo de Aplicaciones Web (DAW)**.
Implementa una tienda de comida con carta, ofertas, carrito, checkout, historial de
pedidos y un panel de administración con API asíncrona.

- [Web publicada en Alwaysdata](https://starbites.alwaysdata.net/)
- [Memoria del proyecto](Memoria.docx)

## Tecnologías

- PHP 8.0 (MVC y programación orientada a objetos)
- MySQL / MariaDB
- HTML5, CSS3 y Bootstrap 5
- JavaScript (DOM, clases, `fetch`, `localStorage` y `sessionStorage`)
- Docker Compose para MySQL en local

## Puesta en marcha

1. Prepara una base de datos vacía y un usuario MySQL propio de StarBites.
   Con Docker en local, define `MYSQL_ROOT_PASSWORD`, `MYSQL_USER` y
   `MYSQL_PASSWORD` en un archivo privado fuera del directorio web. Arranca
   con `docker compose --env-file RUTA_AL_ARCHIVO_PRIVADO up -d`. Docker aplica
   esas variables al inicializar un volumen nuevo. Conserva los volúmenes
   existentes y usa las credenciales de su base actual.

2. Importa `sql/daw2mvc_definitivo.sql` en la base vacía seleccionada.
   En XAMPP con MySQL en Docker, desde una consola MySQL o phpMyAdmin selecciona
   `daw2mvc` antes de importar. El script reinstala las tablas y carga el catálogo
   y las ofertas. Para una demostración local puedes importar además
   `sql/datos_demo.sql` inmediatamente después. Sus cuentas vienen desactivadas.

3. Crea `config/database.local.php` para el entorno local. Está excluido de Git.

   ```php
   <?php
   return [
       'host' => '127.0.0.1',
       'usuario' => 'USUARIO_MYSQL',
       'clave' => 'CLAVE_MYSQL',
       'base' => 'daw2mvc',
       'puerto' => 3307,
   ];
   ```

   Ajusta los valores a tu instalación. En XAMPP, Apache sirve
   `http://localhost/Daw2mvc/`. También puedes ejecutar `php -S 127.0.0.1:8080`
   desde la raíz y abrir <http://127.0.0.1:8080/>.

## Preparar el despliegue

- Guarda la configuración PHP con las credenciales de producción fuera del
  directorio web. Configura `STARBITES_DB_CONFIG` en el servidor PHP con la ruta
  absoluta de ese archivo. Usa el nombre de la base y el servidor asignados por
  el alojamiento. La cuenta de la aplicación necesita consultar, insertar,
  actualizar y borrar filas en la base de StarBites.
- Importa el SQL principal en la base vacía del alojamiento. Para crear el
  primer administrador, registra una cuenta propia desde la web y cambia
  su campo `rol` a `admin` desde la herramienta de MySQL del alojamiento.
  Después accede desde la ruta de administración.
- Genera contraseñas nuevas para MySQL y el administrador web. Trata las
  contraseñas de demostración y las publicadas en el historial de Git como
  conocidas. Si algún entorno ya las usa, sustitúyelas antes de abrirlo al público.
- Sube `index.php`, `.htaccess`, las carpetas `controllers/`, `dao/`,
  `helpers/`, `modelos/`, `views/`, `public/` y los dos archivos PHP
  versionados de `config/`. Importa los SQL desde la herramienta de MySQL y
  conserva los volcados, `.git`, `AGENTS.md`, `Memoria.docx` y la configuración
  privada fuera del directorio web.
- Publica por HTTPS. En Apache, `.htaccess` requiere `mod_rewrite` y permiso
  `AllowOverride FileInfo`. Antes de abrir el dominio al público, comprueba
  que la portada y sus recursos cargan, y que
  `/.git/HEAD`, `/AGENTS.md`, `/sql/daw2mvc_definitivo.sql` y
  `/config/database.local.php` devuelven 403 o 404. Si el servidor no usa
  `.htaccess`, aplica los mismos bloqueos en su configuración.

## Rutas principales

| URL | Descripción |
| --- | --- |
| `?controller=inicio` | Portada |
| `?controller=carta` | Carta con categorías dinámicas |
| `?controller=producto&action=detalle&id=1` | Detalle, ingredientes y extras |
| `?controller=carrito` | Carrito y cupones de descuento |
| `?controller=carrito&action=pago` | Checkout |
| `?controller=usuario&action=login` | Inicio de sesión |
| `?controller=usuario&action=registro` | Registro |
| `?controller=usuario&action=panel` | Cuenta del cliente |
| `?controller=pedido&action=historial` | Historial de pedidos |
| `?controller=admin` | Panel de administración (solo admin) |
| `?controller=api&action=...` | API JSON del panel |

## Estructura

```text
config/       Parámetros de la URL y conexión a la base de datos
controllers/  Controladores MVC (InicioController, CartaController, ApiController...)
dao/          Objetos de acceso a datos (*DAO.php)
modelos/      Entidades (Producto, Oferta y subclases, Pedido, Usuario...)
helpers/      Funciones de formato y utilidades de base de datos
views/        Vistas PHP
public/css/   estilos.css (diseño original), nuevas-vistas.css, admin.css, responsive.css
public/js/    api.js (API y Storage), admin.js (panel), vistas-admin.js (pestañas)
sql/          Esquema y datos de ejemplo
```

## Características

- Carta con categorías, productos, ingredientes base y extras.
- Cupones porcentuales y 2×1 por pares del mismo producto.
- Carrito persistente por sesión, con ingredientes incluidos/quitados/añadidos.
- Compra simulada con guardado transaccional y cálculo de la base imponible, el IVA y el total.
- Historial y detalle de pedidos por usuario.
- Registro, login, cierre de sesión y edición de datos.
- Panel de administración con pestañas, filtros, ordenación y gestión de catálogo, pedidos y usuarios mediante API JSON.
- Diseño responsive con comprobación en móvil a 430 × 932 px.
