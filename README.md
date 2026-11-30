# ISA-AKS-settings

The common settings for all sites in AKS.

## Contenido

| Archivo | Qué hace |
|---|---|
| `wp-content/plugins/isa-url-routing/` | Filtro de enrutamiento: corrige las URLs del dominio técnico del administrador (`hi-w…`) para que el sitio público, los sitemaps XML, `robots.txt` y las URLs canónicas usen siempre el dominio público. |

## Instalación desde el panel de WordPress

1. Descarga [`dist/isa-url-routing.zip`](dist/isa-url-routing.zip) (botón *Download raw file* en GitHub).
2. En WordPress: **Plugins → Añadir nuevo → Subir plugin**, selecciona el `.zip` y pulsa **Instalar ahora**.
3. Activa el plugin.

Para actualizarlo, sube el `.zip` nuevo de la misma forma y elige **Reemplazar la instalada con la subida**.

Si cambias el código, regenera el `.zip`:

```bash
cd wp-content/plugins && zip -r ../../dist/isa-url-routing.zip isa-url-routing
```

## Configuración por sitio

No hay que configurar nada. El plugin lee el dominio del sitio desde WordPress (opción `home`) y arma los dos dominios:

| Función | Resultado |
|---|---|
| `isa_get_public_host()` | `nombre-del-sitio.com` |
| `isa_get_admin_host()` | `hi-w.nombre-del-sitio.com` |

Da igual si el sitio está configurado con el dominio público o con el del admin: `hi-hubisa.com` y `hi-w.hi-hubisa.com` producen el mismo resultado (público `hi-hubisa.com`, admin `hi-w.hi-hubisa.com`). El prefijo `hi-w.` está en la constante `ISA_ADMIN_PREFIX` dentro del plugin.

### Sitios que no siguen el patrón (staging)

Staging usa `hi-w.aplicaciones-test.isa.co` para el admin y `hi.aplicaciones-test.isa.co` para el público. Ahí se indica solo el dominio público, en `wp-config.php` (antes de `/* That's all, stop editing! */`) o como variable de entorno del pod:

```php
define( 'ISA_PUBLIC_HOST', 'hi.aplicaciones-test.isa.co' );
```

El dominio del admin sigue saliendo de la URL del sitio (`hi-w.aplicaciones-test.isa.co`).

## Qué corrige

1. **Uploads**: los archivos subidos desde el admin se guardan con la URL pública.
2. **Contenido y adjuntos**: cualquier URL técnica que quede en el contenido se muestra con el dominio público.
3. **Sitemaps XML** (`sitemap_index.xml`, sub-sitemaps y la hoja XSL): `https://hi-hubisa.com/sitemap_index.xml` lista solo URLs de `hi-hubisa.com`. Funciona con Yoast SEO, Rank Math y el sitemap nativo de WordPress.
4. **robots.txt**: la línea `Sitemap:` apunta al dominio público.
5. **Canónicas y Open Graph**: coinciden con el dominio del sitemap, para que Search Console no las trate como otra propiedad.

### Después de desplegar

- Purgar la caché de página/CDN para los sitemaps (si el sitemap se sirve desde caché antes de llegar a WordPress, seguirá mostrando la versión anterior hasta que se purgue).
- En Search Console, propiedad `hi-hubisa.com`: volver a enviar `https://hi-hubisa.com/sitemap_index.xml`.

## Créditos

Desarrollado por [Alex Monroy](https://alexmonroy.com) en colaboración con Luisa Fernanda Castaño Roman.
