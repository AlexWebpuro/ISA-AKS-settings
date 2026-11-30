# ISA-AKS-settings

The common settings for all sites in AKS.

## Contenido

| Archivo | Qué hace |
|---|---|
| `wp-content/mu-plugins/isa-url-routing.php` | Filtro de enrutamiento: corrige las URLs del dominio técnico del administrador (`hi-w…`) para que el sitio público, los sitemaps XML, `robots.txt` y las URLs canónicas usen siempre el dominio público. |

Es un **mu-plugin** (must-use): WordPress lo carga siempre y no se puede desactivar desde el admin. Basta con copiar el archivo a `wp-content/mu-plugins/` de cada sitio.

## Configuración por sitio

El plugin no tiene dominios escritos en el código. Cada sitio define dos valores, ya sea como constantes en `wp-config.php` o como variables de entorno del pod en AKS (la constante tiene prioridad):

| Nombre | Descripción |
|---|---|
| `ISA_PUBLIC_HOST` | Dominio que ven los visitantes y que está registrado en Search Console. |
| `ISA_ADMIN_HOST` | Dominio técnico desde el que se administra WordPress. |

Si falta alguno de los dos, el plugin no modifica nada y muestra un aviso en el escritorio.

### Ejemplos

**Producción – hi-hubisa.com**

```php
define( 'ISA_PUBLIC_HOST', 'hi-hubisa.com' );
define( 'ISA_ADMIN_HOST',  'hi-w.hi-hubisa.com' );
```

**Pruebas – aplicaciones-test.isa.co**

```php
define( 'ISA_PUBLIC_HOST', 'hi.aplicaciones-test.isa.co' );
define( 'ISA_ADMIN_HOST',  'hi-w.aplicaciones-test.isa.co' );
```

**Como variables de entorno (Deployment de Kubernetes)**

```yaml
env:
  - name: ISA_PUBLIC_HOST
    value: "hi-hubisa.com"
  - name: ISA_ADMIN_HOST
    value: "hi-w.hi-hubisa.com"
```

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
