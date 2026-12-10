# Click 2 Action: sitio web corporativo

![CI](https://github.com/Jorgemt-z/click2action-web/actions/workflows/ci.yml/badge.svg)
![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-MariaDB-4479A1?logo=mysql&logoColor=white)
![En producción](https://img.shields.io/badge/estado-en%20producci%C3%B3n-22c55e)

Sitio web multipágina con panel de administración para **Click 2 Action**, agencia de marketing digital y diseño web de Medellín (Colombia). Reemplazó la web anterior en WordPress y está en producción.

🔗 **En vivo:** [click2action.com.co](https://click2action.com.co)

Hecho con **PHP 8, MySQL, HTML, CSS y JavaScript**, sin frameworks ni CMS.

![Inicio de click2action.com.co](docs/capturas/inicio.jpg)

| Servicios | Contacto | Celular |
|---|---|---|
| ![Servicios](docs/capturas/servicios.jpg) | ![Contacto](docs/capturas/contacto.jpg) | ![Versión móvil](docs/capturas/movil.jpg) |

---

## Qué incluye

**Sitio público**
- Seis secciones: Inicio, Nosotros, Servicios, Clientes, Blog y Contacto, más la política de tratamiento de datos (Ley 1581).
- Un simulador de chat de WhatsApp en el inicio: el visitante elige un tema y se abre WhatsApp con el mensaje ya escrito.
- Un carrusel de logos de clientes y contadores dinámicos (años de experiencia, marcas activas, especialistas).
- Un blog con categorías, búsqueda, paginación y URLs limpias (`/blog/mi-articulo`).
- Un formulario de contacto que guarda cada mensaje en la base de datos, lo envía por correo y, si está configurado, lo manda a un webhook de automatización (ver más abajo).
- Diseño responsive, carga diferida de imágenes y animaciones que respetan `prefers-reduced-motion`.

**Panel de administración (`/admin`)**
- Acceso con contraseña protegida con `password_hash`, protección CSRF y bloqueo temporal tras varios intentos fallidos.
- Entradas del blog: un editor con imagen de portada, título y descripción SEO, URL editable y vista previa de cómo se verá en Google.
- Clientes: crear, editar, ocultar, ordenar y eliminar marcas con su logo, y cambiar las cifras que se muestran en el sitio.
- Equipo: fotos e integrantes que aparecen en *Nosotros*.
- Bandeja con los mensajes que llegan por el formulario.
- Las subidas de archivos se validan por tipo MIME real (`finfo`) y por tamaño, y las carpetas de subida no ejecutan PHP.

**SEO y analítica**
- Cada página tiene su título, descripción, canonical, Open Graph y Twitter Card.
- Datos estructurados JSON-LD: Organization, ProfessionalService, WebSite, BreadcrumbList, Service, Blog y BlogPosting.
- Sitemap dinámico (`/sitemap.xml`), `robots.txt` y redirecciones 301 desde las URLs de la web anterior.
- Google Analytics 4 con eventos personalizados (`contact_whatsapp`, `generate_lead`) y Hotjar opcional.

**Integración con automatizaciones**
- Cada lead del formulario se puede enviar como JSON a un webhook de **n8n, Make, Zapier o un CRM** para avisar al asesor por WhatsApp, crear el contacto o asignarlo, sin tocar el código.
- El envío va firmado con **HMAC-SHA256** para que el receptor compruebe que viene del sitio, y tiene un tiempo de espera corto para que el visitante nunca espere si el servicio externo está caído.

## Integración de leads por webhook

Se activa en `config/config.php`:

```php
define('LEAD_WEBHOOK_URL', 'https://mi-n8n.com/webhook/leads-web');
define('LEAD_WEBHOOK_SECRET', 'una-clave-larga-y-secreta');
```

Cada vez que alguien llena el formulario, el sitio envía un `POST` con este cuerpo:

```json
{
  "event": "lead.created",
  "source": "formulario-web",
  "site": "https://click2action.com.co",
  "created_at": "2026-12-10T13:32:37-05:00",
  "lead": {
    "name": "María Pérez",
    "company": "Café Andino",
    "email": "maria@cafeandino.co",
    "phone": "3001234567",
    "reason": "Página web",
    "message": "Quiero una página para mi tienda"
  }
}
```

Y la cabecera `X-C2A-Signature: sha256=<firma>`. Para validarla en el receptor:

```php
$firma = 'sha256=' . hash_hmac('sha256', file_get_contents('php://input'), $secreto);
$valida = hash_equals($firma, $_SERVER['HTTP_X_C2A_SIGNATURE'] ?? '');
```

El mensaje se da por recibido si llegó por al menos uno de los tres canales (base de datos, correo o webhook), así que una falla en uno no hace perder el lead. El código está en [`includes/webhook.php`](includes/webhook.php).

## Decisiones técnicas

- **Sin framework ni CMS:** el sitio tiene pocas páginas y un panel pequeño. PHP puro lo mantiene liviano y rápido, y se puede publicar en un hosting compartido sin instalar nada.
- **La base de datos es opcional para el sitio público:** la conexión PDO se abre solo cuando se necesita y, si MySQL falla, las páginas siguen funcionando (el blog muestra un estado vacío).
- **Seguridad del panel:** consultas preparadas con PDO, tokens CSRF, sesiones con `httponly` y `SameSite`, bloqueo tras varios intentos fallidos y carpetas de subida que no ejecutan PHP.
- **SEO desde el código:** cada página arma sus metadatos y sus datos estructurados en `includes/head.php`, y las URLs viejas de WordPress redirigen con 301 para no perder posicionamiento.

## Tecnologías

| Capa | Herramientas |
|---|---|
| Backend | PHP 8 (PDO, sesiones, `mail()`), sin frameworks |
| Base de datos | MySQL / MariaDB (`utf8mb4`) |
| Frontend | HTML semántico, CSS propio (variables, grid, `clamp()`), JavaScript vanilla |
| Servidor | Apache con `mod_rewrite` (`.htaccess`) en Hostinger |
| Integraciones | Webhook JSON firmado con HMAC-SHA256 (n8n, Make, Zapier, CRM) |
| Calidad | GitHub Actions: revisión de sintaxis con PHP 8.1 y 8.3 |

## Estructura

```
/
├── index.php, nosotros.php, servicios.php, clientes.php,
│   blog.php, articulo.php, contacto.php     Páginas públicas
├── enviar.php                Procesa el formulario de contacto
├── sitemap.php               Genera /sitemap.xml
├── .htaccess                 URLs limpias, caché, cabeceras de seguridad y redirecciones 301
├── router.php                Router para el servidor embebido de PHP (solo desarrollo)
├── config/
│   └── config.example.php    Plantilla de configuración (cópiala como config.php)
├── includes/                 Arranque, funciones, SEO (head.php), cabecera, pie, contenido (data.php)
│                             y envío de leads al webhook (webhook.php)
├── admin/                    Panel: login, blog, clientes, equipo, mensajes y perfil
├── assets/                   CSS, JS e imágenes (logos de clientes)
├── uploads/                  Archivos subidos desde el panel (no se versionan)
├── database/schema.sql       Estructura de la base de datos
└── docs/capturas/            Capturas para este README
```

## Cómo correrlo en local

Requisitos: PHP 8.0 o superior y MySQL/MariaDB (por ejemplo, con XAMPP).

1. Clona el repositorio.
2. Crea una base de datos e importa `database/schema.sql`.
3. Copia la plantilla de configuración y llena los datos de tu base:
   ```bash
   cp config/config.example.php config/config.php
   ```
   Para ver los errores mientras desarrollas, pon `APP_ENV` en `'development'`.
4. Inicia el servidor:
   ```bash
   php -S localhost:8000 router.php
   ```
5. Abre http://localhost:8000/admin/setup.php, crea el usuario administrador y luego borra `admin/setup.php`.

## Publicar en un hosting

1. Sube los archivos a `public_html/`, excepto `router.php`.
2. Crea la base de datos e importa `database/schema.sql`.
3. Crea `config/config.php` con los datos del hosting.
4. Crea el administrador con `/admin/setup.php` y luego borra ese archivo.
5. Cuando el SSL esté activo, descomenta las líneas de HTTPS en `.htaccess`.
6. Da permisos de escritura (755) a las carpetas de `uploads/`.

---

Desarrollado por **Jorge Andrés Martínez** para Click 2 Action (noviembre de 2026).

[GitHub](https://github.com/Jorgemt-z) · [LinkedIn](https://www.linkedin.com/in/jorge-andr%C3%A9s-mart%C3%ADnez-a16483294/) · [Portafolio](https://jorgemt-z.github.io)
