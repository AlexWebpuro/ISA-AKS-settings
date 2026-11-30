<?php
/**
 * Plugin Name: ISA - Filtro de Enrutamiento Administrativo
 * Description: Corrige la discrepancia de URLs entre el sitio público y el dominio técnico del administrador (uploads, contenido, sitemaps XML, robots.txt y URLs canónicas). Los dominios se configuran con las constantes ISA_PUBLIC_HOST e ISA_ADMIN_HOST.
 * Version:     1.1.0
 * Author:      Alex Monroy, Luisa Fernanda Castaño Roman
 * Author URI:  https://alexmonroy.com
 * License:     GPL-2.0-or-later
 *
 * Configuración (en wp-config.php o como variables de entorno del pod en AKS):
 *
 *   define( 'ISA_PUBLIC_HOST', 'hi-hubisa.com' );      // Dominio que ven los visitantes y Search Console
 *   define( 'ISA_ADMIN_HOST',  'hi-w.hi-hubisa.com' ); // Dominio técnico del administrador
 *
 * Si alguna de las dos no está definida, el plugin no hace nada.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lee un valor de configuración: primero la constante PHP, luego la variable de entorno.
 */
function isa_routing_config( $name ) {
	if ( defined( $name ) && constant( $name ) ) {
		return (string) constant( $name );
	}
	$env = getenv( $name );
	return $env ? (string) $env : '';
}

if ( ! defined( 'ISA_PUBLIC_HOST' ) ) {
	define( 'ISA_PUBLIC_HOST', isa_routing_config( 'ISA_PUBLIC_HOST' ) );
}
if ( ! defined( 'ISA_ADMIN_HOST' ) ) {
	define( 'ISA_ADMIN_HOST', isa_routing_config( 'ISA_ADMIN_HOST' ) );
}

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

// Sin configuración no hay nada que hacer: avisamos en el admin y salimos.
if ( '' === ISA_PUBLIC_HOST || '' === ISA_ADMIN_HOST || ISA_PUBLIC_HOST === ISA_ADMIN_HOST ) {
	add_action(
		'admin_notices',
		function () {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			echo '<div class="notice notice-warning"><p><strong>ISA Enrutamiento:</strong> define <code>ISA_PUBLIC_HOST</code> e <code>ISA_ADMIN_HOST</code> en wp-config.php o como variables de entorno para activar la corrección de URLs.</p></div>';
		}
	);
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

add_action( 'init', 'isa_start_sitemap_buffer', 0 );
function isa_start_sitemap_buffer() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	if ( isa_is_sitemap_request() ) {
		ob_start( 'isa_to_public_host' );
	}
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
