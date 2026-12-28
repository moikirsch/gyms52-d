
/**
 * Gyms +52: velocidad para visitantes. No toca el administrador ni a usuarios con sesión.
 * 1. Anuncios y etiqueta de Google: esperan a la primera interacción o 8 s.
 * 2. Font Awesome sin bloquear el primer pintado.
 * 3. Scripts que no se usan arriba pasan al pie; Contact Form 7 solo donde hay formulario.
 * 4. Precarga de la fuente del título y de la imagen de la portada.
 */
if ( ! function_exists( 'g52_vel_activo' ) ) {
	function g52_vel_activo() {
		return ! is_admin() && ! is_user_logged_in() && ! is_feed() && ! wp_doing_ajax() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST );
	}

	function g52_vel_html( $html ) {
		if ( false === stripos( $html, '</head>' ) ) {
			return $html;
		}
		// Anuncios y analítica: el navegador los guarda y los pide después.
		$listo = preg_replace(
			'#<script\b([^>]*?)\ssrc=(["\'])(https://(?:pagead2\.googlesyndication\.com/pagead/js/adsbygoogle\.js|www\.googletagmanager\.com/gtag/js)[^"\']*)\2#i',
			'<script$1 type="text/plain" data-g52-src=$2$3$2',
			$html,
			-1,
			$n
		);
		if ( null === $listo ) {
			return $html;
		}
		if ( $n ) {
			$js    = '<script id="g52-diferidos">(function(){var h=0,e=["pointerdown","touchstart","keydown","scroll","mousemove"];function c(){if(h){return}h=1;e.forEach(function(x){removeEventListener(x,c)});document.querySelectorAll("script[data-g52-src]").forEach(function(o){var s=document.createElement("script");[].forEach.call(o.attributes,function(a){if(a.name!=="type"&&a.name!=="data-g52-src"){s.setAttribute(a.name,a.value)}});s.async=true;s.src=o.getAttribute("data-g52-src");o.replaceWith(s)})}e.forEach(function(x){addEventListener(x,c,{passive:true})});addEventListener("load",function(){setTimeout(c,8000)})})();</script>';
			$listo = str_replace( '</body>', $js . '</body>', $listo );
		}
		return $listo;
	}
}

add_action( 'template_redirect', function () {
	if ( g52_vel_activo() ) {
		ob_start( 'g52_vel_html' );
	}
}, 1 );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! g52_vel_activo() ) {
		return;
	}
	foreach ( array( 'select2', 'userswp', 'say-what-js', 'wp-hooks' ) as $h ) {
		wp_script_add_data( $h, 'group', 1 );
	}
	if ( ! is_page( 'reportar-un-error' ) ) {
		foreach ( array( 'contact-form-7', 'swv', 'googlesitekit-events-provider-contact-form-7' ) as $h ) {
			wp_dequeue_script( $h );
		}
		wp_dequeue_style( 'contact-form-7' );
	}
}, 9999 );

add_filter( 'style_loader_tag', function ( $tag, $handle ) {
	if ( 'font-awesome' !== $handle || ! g52_vel_activo() || false !== strpos( $tag, 'onload=' ) ) {
		return $tag;
	}
	$async = preg_replace( '#\smedia=(["\'])[^"\']*\1#', '', $tag );
	$async = str_replace( '<link ', '<link media="print" onload="this.media=\'all\'" ', $async );
	return $async . '<noscript>' . $tag . '</noscript>';
}, 20, 2 );

add_action( 'wp_head', function () {
	if ( ! g52_vel_activo() ) {
		return;
	}
	echo '<link rel="preconnect" href="https://use.fontawesome.com" crossorigin>' . "\n";
	if ( is_front_page() ) {
		echo '<link rel="preload" as="image" href="https://gyms52.com/wp-content/uploads/2026/10/gyms52-portada.jpg" fetchpriority="high">' . "\n";
		echo '<link rel="preload" as="font" type="font/woff2" href="https://fonts.gstatic.com/s/archivo/v25/k3kSo8UDI-1M0wlSfdzYLGHEA6CF8Q.woff2" crossorigin>' . "\n";
	} else {
		echo '<link rel="preload" as="font" type="font/woff2" href="https://fonts.gstatic.com/s/archivo/v25/k3kQo8UDI-1M0wlSfdnoLmvDIaI.woff2" crossorigin>' . "\n";
	}
	// Reserva el ancho de los íconos mientras llega Font Awesome.
	echo '<style id="g52-iconos">.fas,.far,.fab,.fa-solid,.fa-regular,.fa-brands{display:inline-block;line-height:1}.fa-fw{width:1.25em;text-align:center}</style>' . "\n";
}, 1 );

add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
} );
