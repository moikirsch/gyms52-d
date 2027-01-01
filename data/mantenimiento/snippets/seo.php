/**
 * Gyms +52: títulos, descripciones, imagen al compartir e índice de Google.
 * 1. Descripción para Google en guías, fichas, categorías y páginas (antes solo la tenía la portada).
 * 2. Títulos de listados en español ("Ballet Archives" pasa a "Ballet en México").
 * 3. Imagen de marca al compartir las páginas que no tienen foto.
 * 4. Páginas de uso interno fuera de Google y del mapa del sitio.
 * 5. Guías duplicadas (terminan en -2): redirigen a la guía original.
 */
if ( ! function_exists( 'g52_seo_recorta' ) ) {
	function g52_seo_recorta( $texto, $max = 155 ) {
		$texto = html_entity_decode( wp_strip_all_tags( strip_shortcodes( (string) $texto ), true ), ENT_QUOTES, 'UTF-8' );
		$texto = trim( preg_replace( '/\s+/u', ' ', $texto ) );
		if ( mb_strlen( $texto ) <= $max ) {
			return $texto;
		}
		$corte  = mb_substr( $texto, 0, $max );
		$punto  = mb_strrpos( $corte, '. ' );
		if ( false !== $punto && $punto > 70 ) {
			return mb_substr( $corte, 0, $punto + 1 );
		}
		return rtrim( mb_substr( $corte, 0, (int) mb_strrpos( $corte, ' ' ) ), ' ,;:' ) . '…';
	}

	function g52_seo_internas() {
		return array( 'search', 'location', 'add-listing', 'login', 'register', 'forgot', 'reset', 'change', 'account', 'profile', 'gd-archive', 'gd-archive-item', 'gd-details' );
	}

	function g52_seo_termino() {
		$t = is_tax( 'gd_placecategory' ) ? get_queried_object() : null;
		return $t instanceof WP_Term ? $t : null;
	}

	function g52_seo_titulo() {
		if ( is_search() || ( function_exists( 'geodir_is_page' ) && geodir_is_page( 'search' ) ) ) {
			return '';
		}
		$t = g52_seo_termino();
		if ( $t ) {
			return $t->name . ' en México';
		}
		return is_post_type_archive( 'gd_place' ) ? 'Gimnasios, estudios y boxes en México' : '';
	}

	function g52_seo_descripcion() {
		if ( is_search() ) {
			return '';
		}
		$t = g52_seo_termino();
		if ( $t ) {
			$que = $t->count > 1 ? number_format( $t->count ) . ' lugares' : 'Lugares';
			// CrossFit y HYROX conservan sus mayúsculas.
			$nombre = preg_match( '/\p{L}\p{Lu}/u', $t->name ) ? $t->name : mb_strtolower( $t->name );
			return $que . ' de ' . $nombre . ' en México, con dirección, mapa, horario y teléfono.';
		}
		if ( is_post_type_archive( 'gd_place' ) ) {
			return 'Gimnasios, estudios, boxes y tiendas de todo México, con dirección, mapa, horario, teléfono y los pases que aceptan.';
		}
		if ( ! is_singular() ) {
			return '';
		}
		$p = get_queried_object();
		if ( ! $p instanceof WP_Post ) {
			return '';
		}
		$propias = array(
			'guias'             => 'Listas de gimnasios, estudios y boxes por ciudad y disciplina, armadas con la información de cada ficha.',
			'reportar-un-error' => '¿Un gimnasio cerró, cambió de teléfono o falta en el directorio? Repórtalo aquí y lo corregimos.',
		);
		if ( 'page' === $p->post_type && isset( $propias[ $p->post_name ] ) ) {
			return $propias[ $p->post_name ];
		}
		return g52_seo_recorta( '' !== trim( $p->post_excerpt ) ? $p->post_excerpt : preg_replace( '#<(style|script)\b.*?</\1>#is', ' ', $p->post_content ) );
	}
}

add_filter( 'wpseo_metadesc', function ( $d ) {
	return '' !== trim( (string) $d ) ? $d : g52_seo_descripcion();
}, PHP_INT_MAX );
add_filter( 'wpseo_opengraph_desc', function ( $d ) {
	return '' !== trim( (string) $d ) ? $d : g52_seo_descripcion();
}, PHP_INT_MAX );

foreach ( array( 'wpseo_title', 'pre_get_document_title' ) as $g52_filtro ) {
	add_filter( $g52_filtro, function ( $t ) {
		$propio = g52_seo_titulo();
		if ( '' === $propio ) {
			return $t;
		}
		$pagina = max( 1, (int) get_query_var( 'paged' ) );
		return $propio . ( $pagina > 1 ? ' (página ' . $pagina . ')' : '' ) . ' - Gyms +52';
	}, PHP_INT_MAX );
}
add_filter( 'wpseo_opengraph_title', function ( $t ) {
	$propio = g52_seo_titulo();
	return '' === $propio ? $t : $propio . ' - Gyms +52';
}, PHP_INT_MAX );

add_action( 'wpseo_add_opengraph_additional_images', function ( $imagenes ) {
	if ( is_object( $imagenes ) && method_exists( $imagenes, 'has_images' ) && ! $imagenes->has_images() ) {
		$imagenes->add_image( array(
			'url'    => home_url( '/wp-content/uploads/2026/12/gyms52-compartir.png' ),
			'width'  => 1200,
			'height' => 630,
			'type'   => 'image/png',
		) );
	}
} );

add_filter( 'wp_robots', function ( $robots ) {
	if ( is_page( g52_seo_internas() ) ) {
		unset( $robots['index'] );
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}
	return $robots;
}, 30 );
add_filter( 'wpseo_robots', function ( $robots ) {
	return is_page( g52_seo_internas() ) ? 'noindex, follow' : $robots;
}, 30 );
add_filter( 'wpseo_sitemap_entry', function ( $url, $tipo, $post ) {
	if ( 'post' !== $tipo || ! is_object( $post ) || empty( $post->post_type ) || 'page' !== $post->post_type ) {
		return $url;
	}
	$ruta = trim( (string) wp_parse_url( isset( $url['loc'] ) ? $url['loc'] : '', PHP_URL_PATH ), '/' );
	if ( in_array( $ruta, g52_seo_internas(), true ) || preg_match( '#^guias/.+-2$#', $ruta ) ) {
		return false;
	}
	return $url;
}, 10, 3 );

add_action( 'template_redirect', function () {
	$ruta = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH ), '/' );
	if ( ! preg_match( '#^(guias/[a-z0-9-]+)-2$#', $ruta, $m ) ) {
		return;
	}
	$original = get_page_by_path( $m[1] );
	if ( $original && 'publish' === $original->post_status ) {
		wp_safe_redirect( get_permalink( $original ), 301 );
		exit;
	}
}, 0 );
