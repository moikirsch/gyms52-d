
/**
 * Gyms +52: textos que seguían en inglés (acceso, registro, horario de hoy y botones para compartir).
 * También corre en admin-ajax, de donde llega el horario de hoy de las tarjetas.
 */
if ( ! function_exists( 'g52_textos_es' ) ) {
	function g52_textos_es( $traduccion, $texto ) {
		static $mapa = array(
			'Closed'              => 'Cerrado',
			'Login'               => 'Entrar',
			'Username or Email'   => 'Usuario o correo',
			'Username'            => 'Usuario',
			'Email'               => 'Correo',
			'Password'            => 'Contraseña',
			'Confirm Password'    => 'Confirma tu contraseña',
			'First Name'          => 'Nombre',
			'Last Name'           => 'Apellido',
			'Remember Me'         => 'Recordarme',
			'Create account'      => 'Crear cuenta',
			'Create Account'      => 'Crear cuenta',
			'Register'            => 'Crear cuenta',
			'Forgot password?'    => '¿Olvidaste tu contraseña?',
			'Forgot Password?'    => '¿Olvidaste tu contraseña?',
			'Reset Password'      => 'Restablecer contraseña',
			'Change Password'     => 'Cambiar contraseña',
			'Submit'              => 'Enviar',
			'Share:'              => 'Compartir:',
			'Share to Facebook'   => 'Compartir en Facebook',
			'Share to Twitter'    => 'Compartir en X',
			'Share to X'          => 'Compartir en X',
			'Share to LinkedIn'   => 'Compartir en LinkedIn',
			'Share via Email'     => 'Compartir por correo',
			'Featured image'      => 'Foto del lugar',
			'No listings found which match your selection.' => 'No encontramos lugares con esa búsqueda.',
		);
		return isset( $mapa[ $texto ] ) ? $mapa[ $texto ] : $traduccion;
	}
	foreach ( array( 'userswp', 'geodirectory', 'blockstrap-page-builder-blocks', 'ayecode-connect' ) as $g52_dominio ) {
		add_filter( 'gettext_' . $g52_dominio, 'g52_textos_es', 20, 2 );
	}
}

// Los nombres de los campos de UsersWP están guardados en la base, no en las traducciones.
add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() ) {
		return;
	}
	$acceso = is_page( array( 'login', 'register', 'forgot', 'reset', 'change' ) );
	ob_start( function ( $html ) use ( $acceso ) {
		$html = str_replace(
			array( '</i>Share:</span>', 'alt="Featured image"' ),
			array( '</i>Compartir:</span>', 'alt="Foto del lugar"' ),
			$html
		);
		// Botones para compartir.
		$html = str_replace(
			array( '</i> Twitter</a>', '</i> Linkedin</a>', '</i> Copy Link</a>', 'URL Copied to Clipboard', 'subject=Check+this+out%21+-+', 'body=I+thought+you+might+be+interested+in+this%3A+' ),
			array( '</i> X</a>', '</i> LinkedIn</a>', '</i> Copiar liga</a>', 'Liga copiada', 'subject=Mira+este+lugar%3A+', 'body=Pens%C3%A9+que+te+puede+interesar%3A+' ),
			$html
		);
		// Búsquedas sin resultados y totales con coma.
		$html = preg_replace(
			'#No se encontraron listados que coincidan con tu selección\.\s*¿Falta algo\?\s*¿Por qué no <a ([^>]*)>agregar un listado\?</a>#u',
			'No encontramos lugares con esa búsqueda. Prueba con otra ciudad o disciplina, o <a $1>agrega el lugar que falta</a>.',
			$html
		) ?? $html;
		$html = preg_replace_callback(
			'#(\d+) a (\d+) de (\d{4,})(?=\s*<)#',
			function ( $m ) {
				return number_format( (int) $m[1] ) . ' a ' . number_format( (int) $m[2] ) . ' de ' . number_format( (int) $m[3] );
			},
			$html
		) ?? $html;
		if ( ! $acceso ) {
			return $html;
		}
		$campos = array(
			'Username or Email' => 'Usuario o correo',
			'First Name'        => 'Nombre',
			'Last Name'         => 'Apellido',
			'Confirm Password'  => 'Confirma tu contraseña',
			'Username'          => 'Usuario',
			'Email'             => 'Correo',
			'Password'          => 'Contraseña',
		);
		foreach ( $campos as $en => $es ) {
			$html = str_replace(
				array( 'placeholder="' . $en . ' *"', 'placeholder="' . $en . '"', 'title="' . $en . '"', '>' . $en . ' <span', '>' . $en . '<' ),
				array( 'placeholder="' . $es . ' *"', 'placeholder="' . $es . '"', 'title="' . $es . '"', '>' . $es . ' <span', '>' . $es . '<' ),
				$html
			);
		}
		return $html;
	} );
}, 2 );

// La dirección de la ficha lleva ciudad y estado, no solo calle y código postal.
add_filter( 'geodir_show_city_in_address', '__return_true' );
add_filter( 'geodir_show_region_in_address', '__return_true' );

// El horario de hoy llega por el AJAX rápido de GeoDirectory, que no carga este código: se traduce en el navegador.
// De paso, las ligas de ícono de las categorías reciben un nombre para lectores de pantalla.
add_action( 'wp_footer', function () {
	?>
<script id="g52-textos">(function(){function h(){document.querySelectorAll(".gd-bh-slot-r").forEach(function(e){if(e.textContent.trim()==="Closed"){e.textContent="Cerrado"}})}document.querySelectorAll("a.gd-cptcat-cat-left:not([aria-label])").forEach(function(a){var c=a.closest(".card-body"),t=c&&c.querySelector(".gd-cptcat-cat-right a");if(t&&t.textContent.trim()){a.setAttribute("aria-label",t.textContent.trim())}});h();if(window.jQuery){jQuery(document).on("ajaxComplete",h)}})();</script>
	<?php
}, 99 );
