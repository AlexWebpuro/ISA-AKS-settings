<?php
/**
 * Plugin Name: ISA - Filtro de Enrutamiento Administrativo
 * Description: Corrige la discrepancia de URLs entre el sitio público (nombre-del-sitio.com) y el dominio técnico del administrador (hi-w.nombre-del-sitio.com): uploads, contenido, sitemaps XML, robots.txt y URLs canónicas. Los dominios se calculan solos a partir del dominio del sitio.
 * Version:           1.3.0
 * Requires at least: 5.5
 * Requires PHP:      7.0
 * Author:            Alex Monroy, Luisa Fernanda Castaño Roman
 * Author URI:        https://alexmonroy.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       isa-url-routing
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Evita un error fatal si queda otra copia cargada (p. ej. la versión anterior en mu-plugins).
if ( function_exists( 'isa_get_site_host' ) ) {
	return;
}

/** Prefijo del subdominio técnico del administrador. */
const ISA_ADMIN_PREFIX = 'hi-w.';

/**
 * Dominio del sitio sin el prefijo técnico.
 *
 * Toma el dominio configurado en WordPress (opción "home") y le quita "hi-w." si lo tiene,
 * así funciona igual si el sitio está configurado con el dominio público o con el del admin:
 *   hi-hubisa.com      -> hi-hubisa.com
 *   hi-w.hi-hubisa.com -> hi-hubisa.com
 */
function isa_get_site_host() {
	$host = strtolower( (string) wp_parse_url( get_option( 'home' ), PHP_URL_HOST ) );
	if ( 0 === strpos( $host, ISA_ADMIN_PREFIX ) ) {
		$host = substr( $host, strlen( ISA_ADMIN_PREFIX ) );
	}
	return $host;
}

/**
 * Dominio público: nombre-del-sitio.com
 *
 * Excepción para sitios que no siguen el patrón (p. ej. staging, cuyo público es
 * hi.aplicaciones-test.isa.co): definir ISA_PUBLIC_HOST en wp-config.php o como
 * variable de entorno del pod. En los demás sitios no hay que definir nada.
 */
function isa_get_public_host() {
	if ( defined( 'ISA_PUBLIC_HOST' ) && ISA_PUBLIC_HOST ) {
		return strtolower( (string) ISA_PUBLIC_HOST );
	}
	$env = getenv( 'ISA_PUBLIC_HOST' );
	if ( $env ) {
		return strtolower( (string) $env );
	}
	return isa_get_site_host();
}

/** Dominio del administrador: hi-w.nombre-del-sitio.com */
function isa_get_admin_host() {
	$site = isa_get_site_host();
	return '' === $site ? '' : ISA_ADMIN_PREFIX . $site;
}

if ( ! defined( 'ISA_PUBLIC_HOST' ) ) {
	define( 'ISA_PUBLIC_HOST', isa_get_public_host() );
}
define( 'ISA_ADMIN_HOST', isa_get_admin_host() );

/**
 * Reemplaza el dominio técnico por el público en un string.
 * No toca valores que no sean strings.
 */
function isa_to_public_host( $value ) {
	if ( ! is_string( $value ) || '' === $value ) {
		return $value;
	}
	return str_replace( ISA_ADMIN_HOST, ISA_PUBLIC_HOST, $value );
}

// Si no se pudo leer el dominio del sitio, no hacemos nada.
if ( '' === ISA_PUBLIC_HOST || ISA_PUBLIC_HOST === ISA_ADMIN_HOST ) {
	return;
}

/*
 * 1. Uploads: cualquier archivo subido desde el admin se guarda con la URL pública.
 */
add_filter( 'upload_dir', 'isa_force_public_upload_url' );
function isa_force_public_upload_url( $uploads ) {
	$uploads['url']     = isa_to_public_host( $uploads['url'] );
	$uploads['baseurl'] = isa_to_public_host( $uploads['baseurl'] );
	return $uploads;
}

/*
 * 2. Salida al visitante: traducir cualquier URL técnica remanente al dominio público.
 */
add_filter( 'the_content', 'isa_translate_urls_to_public' );
add_filter( 'wp_get_attachment_url', 'isa_translate_urls_to_public' );
function isa_translate_urls_to_public( $content ) {
	if ( is_admin() ) {
		return $content;
	}
	return isa_to_public_host( $content );
}

/*
 * 3. Sitemaps XML: el sitemap servido en el dominio público debe listar solo URLs públicas,
 *    porque para Search Console son propiedades distintas.
 *
 *    Se captura la respuesta completa (incluida la hoja XSL) para que funcione igual con
 *    Yoast SEO, Rank Math (sitemap_index.xml) y el sitemap nativo de WordPress (wp-sitemap.xml).
 */
function isa_is_sitemap_request() {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );

	// sitemap_index.xml, post-sitemap.xml, page-sitemap2.xml, wp-sitemap*.xml, main-sitemap.xsl, etc.
	if ( preg_match( '#sitemap[^/]*\.(xml|xsl)$#i', $path ) ) {
		return true;
	}

	// Sitemaps sin permalinks bonitos: ?sitemap=..., ?sitemap-stylesheet=..., ?yoast-sitemap-xsl=...
	foreach ( array( 'sitemap', 'sitemap-stylesheet', 'sitemap-subtype', 'yoast-sitemap-xsl', 'xsl' ) as $key ) {
		if ( isset( $_GET[ $key ] ) ) {
			return true;
		}
	}
	return false;
}

// Idea de Luisa: iniciar la captura apenas carga el plugin (sin esperar a "init"), para que
// el sitemap salga con el dominio público aunque se pida por el dominio del admin.
if ( ! is_admin() && ! wp_doing_ajax() && isa_is_sitemap_request() ) {
	ob_start( 'isa_to_public_host' );
}

// Filtros específicos de los plugins SEO, por si el sitemap se genera fuera del buffer (p. ej. caché).
add_filter( 'wpseo_sitemap_url', 'isa_to_public_host' );       // Yoast: cada <url> ya renderizada
add_filter( 'wpseo_sitemap_index_links', 'isa_sitemap_index_links' );
function isa_sitemap_index_links( $links ) {
	if ( is_array( $links ) ) {
		foreach ( $links as $i => $link ) {
			if ( isset( $link['loc'] ) ) {
				$links[ $i ]['loc'] = isa_to_public_host( $link['loc'] );
			}
		}
	}
	return $links;
}
add_filter( 'rank_math/sitemap/entry', 'isa_sitemap_entry' );  // Rank Math
add_filter( 'wp_sitemaps_index_entry', 'isa_sitemap_entry' );  // Sitemap nativo de WP (índice)
add_filter( 'wp_sitemaps_posts_entry', 'isa_sitemap_entry' );
add_filter( 'wp_sitemaps_taxonomies_entry', 'isa_sitemap_entry' );
add_filter( 'wp_sitemaps_users_entry', 'isa_sitemap_entry' );
function isa_sitemap_entry( $entry ) {
	if ( is_array( $entry ) && isset( $entry['loc'] ) ) {
		$entry['loc'] = isa_to_public_host( $entry['loc'] );
	}
	return $entry;
}

/*
 * 4. robots.txt: la línea "Sitemap:" debe apuntar al dominio público.
 */
add_filter( 'robots_txt', 'isa_to_public_host', 999 );

/*
 * 5. URLs canónicas y Open Graph: deben coincidir con el dominio del sitemap.
 */
add_filter( 'get_canonical_url', 'isa_to_public_host' );
add_filter( 'wpseo_canonical', 'isa_to_public_host' );
add_filter( 'wpseo_opengraph_url', 'isa_to_public_host' );
add_filter( 'rank_math/frontend/canonical', 'isa_to_public_host' );
