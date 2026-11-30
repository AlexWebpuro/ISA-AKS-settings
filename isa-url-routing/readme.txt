=== ISA - Filtro de Enrutamiento Administrativo ===
Contributors: alexwebpuro
Tags: sitemap, url, domain, search console, seo
Requires at least: 5.5
Tested up to: 6.8
Requires PHP: 7.0
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Corrige las URLs entre el dominio público (nombre-del-sitio.com) y el dominio técnico del administrador (hi-w.nombre-del-sitio.com).

== Description ==

Los sitios de ISA en AKS se administran desde `hi-w.nombre-del-sitio.com` y se publican en `nombre-del-sitio.com`. Este plugin hace que todo lo que ve el visitante, y lo que lee Search Console, use el dominio público:

* Uploads: los archivos subidos desde el admin se guardan con la URL pública.
* Contenido y adjuntos con el dominio público.
* Sitemaps XML (Yoast SEO, Rank Math y el sitemap nativo de WordPress), incluida la hoja XSL.
* Línea `Sitemap:` de robots.txt.
* URLs canónicas y og:url.

Los dominios se calculan solos a partir de la URL del sitio (Ajustes → Generales). No hay que configurar nada.

Desarrollado por Alex Monroy (https://alexmonroy.com) en colaboración con Luisa Fernanda Castaño Roman.

== Installation ==

1. En el panel de WordPress: Plugins → Añadir nuevo → Subir plugin.
2. Selecciona `isa-url-routing.zip` y pulsa "Instalar ahora".
3. Activa el plugin.
4. Purga la caché de página/CDN y vuelve a enviar el sitemap en Search Console.

Sitios que no siguen el patrón `hi-w.dominio` (p. ej. staging, cuyo público es `hi.aplicaciones-test.isa.co`): agrega en wp-config.php

`define( 'ISA_PUBLIC_HOST', 'hi.aplicaciones-test.isa.co' );`

o define la variable de entorno `ISA_PUBLIC_HOST` en el pod.

== Changelog ==

= 1.3.0 =
* Formato de plugin instalable desde el panel de WordPress (.zip).

= 1.2.0 =
* Dominios calculados a partir de la URL del sitio; ISA_PUBLIC_HOST opcional para staging.
* La captura del sitemap arranca al cargar el plugin (propuesta de Luisa Fernanda Castaño Roman).

= 1.1.0 =
* Sitemaps XML, robots.txt y canónicas con el dominio público.

= 1.0.0 =
* Versión inicial: uploads y contenido con el dominio público.
