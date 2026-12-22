# Landing page administrable (PHP + SQLite)

## Arrancar en local

```bash
php -S localhost:8000 router.php
```

- Web: http://localhost:8000
- Panel: http://localhost:8000/admin — la primera vez te pide crear el usuario administrador.

La base de datos (`data/landing.sqlite`) se crea sola en la primera visita con el contenido original de la landing. Para volver a empezar de cero, borra ese archivo.

## Estructura

```
index.php            Landing pública: lee el contenido de SQLite
contact.php          Recibe el formulario y lo guarda en la tabla messages
script.js            Comportamiento (menú, filtros, animaciones, envío del formulario)
styles.css           Estilos de la landing
includes/
  db.php             Conexión, tablas y contenido inicial
  helpers.php        Escapado, sesión, CSRF, subida de imágenes, iconos
  content.php        QUÉ se puede editar (secciones y listas) ← el "contrato" del panel
admin/
  login.php          Login / creación del primer administrador
  index.php          Panel: textos, listas, mensajes, cuenta
  admin.css
data/                Base de datos (no accesible desde la web)
uploads/             Imágenes subidas desde el panel
```

## Qué se puede editar

| Tipo | Elementos |
| --- | --- |
| Textos e imágenes | General y menú, Portada (+ imagen opcional), Sobre mí (+ foto), títulos y visibilidad de secciones, Contacto y pie |
| Listas (añadir, editar, borrar, reordenar) | Cifras de portada (máx. 4), Habilidades, Proyectos (con imagen o icono), Trayectoria |
| Bandeja | Mensajes del formulario de contacto |

Para añadir un campo nuevo: añádelo en `includes/content.php`, dale un valor inicial en `includes/db.php` y úsalo en `index.php`.

## Seguridad incluida

- Contraseñas con `password_hash` / `password_verify`.
- Token CSRF en todos los formularios del panel.
- Todo el texto se escapa con `htmlspecialchars` al imprimirlo (`e()`).
- Consultas preparadas con PDO.
- Imágenes validadas por su contenido real (no por la extensión), máx. 3 MB, con nombre aleatorio.
- `data/` e `includes/` bloqueadas (con `.htaccess` en Apache y con `router.php` en el servidor de PHP). En Nginx hay que añadir la regla equivalente.
