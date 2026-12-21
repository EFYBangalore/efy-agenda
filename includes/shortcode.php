<?php
/**
 * [efy_agenda event="gujarat-2026" hero="yes" heading="..."]
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function efya_settings() {
	return wp_parse_args(
		get_option( 'efya_settings', array() ),
		array(
			'accent'        => '#d7141b',
			'link'          => '#00728a',
			'sticky_offset' => 0,
			'fonts'         => 1,
		)
	);
}

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_register_style( 'efya', EFYA_URL . 'assets/agenda.css', array(), EFYA_VER );
		wp_register_script( 'efya', EFYA_URL . 'assets/agenda.js', array(), EFYA_VER, true );
		wp_register_style( 'efya-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;700&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	}
);

$GLOBALS['efya_ld'] = array();

add_shortcode( 'efy_agenda', 'efya_shortcode' );
function efya_shortcode( $atts ) {
	$a = shortcode_atts( array( 'event' => '', 'hero' => 'yes', 'heading' => '' ), $atts, 'efy_agenda' );
	if ( ! $a['event'] ) {
		$first = get_terms( array( 'taxonomy' => 'efya_event', 'number' => 1, 'hide_empty' => false ) );
		$a['event'] = ( ! is_wp_error( $first ) && $first ) ? $first[0]->slug : '';
	}
	$d = efya_get_data( sanitize_title( $a['event'] ) );
	if ( ! $d ) {
		return current_user_can( 'edit_posts' ) ? '<p><b>EFY Agenda:</b> event "' . esc_html( $a['event'] ) . '" not found. Check the slug under EFY Event Management &rsaquo; Events.</p>' : '';
	}
	if ( ! $d['sessions'] ) {
		return current_user_can( 'edit_posts' ) ? '<p><b>EFY Agenda:</b> no published sessions for this event yet.</p>' : '';
	}
	$set = efya_settings();
	wp_enqueue_style( 'efya' );
	wp_enqueue_script( 'efya' );
	if ( ! empty( $set['fonts'] ) ) {
		wp_enqueue_style( 'efya-fonts' );
	}

	$base = $d['event']['url'] ? $d['event']['url'] : get_permalink();
	$hero = ! in_array( strtolower( $a['hero'] ), array( 'no', '0', 'false', 'off' ), true );
	$opts = array(
		'shareBase'    => $base,
		'heading'      => $a['heading'] ? $a['heading'] : $d['event']['heading'],
		'hero'         => $hero,
		'stickyOffset' => (int) $set['sticky_offset'],
	);
	if ( isset( $_GET['efya_now'] ) && current_user_can( 'edit_posts' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$now = sanitize_text_field( wp_unslash( $_GET['efya_now'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/', $now ) ) {
			$opts['simNow'] = strlen( $now ) === 16 ? $now . ':00' : $now;
		}
	}
	$payload = $d;
	$payload['options'] = $opts;

	if ( empty( $GLOBALS['efya_ld'][ $d['event']['slug'] ] ) ) {
		$GLOBALS['efya_ld'][ $d['event']['slug'] ] = efya_jsonld( $d, $base );
	}

	$style = sprintf( '--red:%s;--teal:%s', esc_attr( $set['accent'] ), esc_attr( $set['link'] ) );
	$json  = wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP );

	return '<div class="efya" style="' . $style . '"><script type="application/json" class="efya-data">' . $json . '</script>' . efya_seo_html( $d ) . '</div>';
}

/** Plain HTML version for search engines and no-JS visitors. Replaced by the app on load. */
function efya_seo_html( $d ) {
	$hall = array();
	foreach ( $d['halls'] as $h ) {
		$hall[ $h['id'] ] = $h['name'];
	}
	$out  = '<div class="efya-seo">';
	$last = '';
	foreach ( $d['sessions'] as $s ) {
		if ( $s['date'] !== $last ) {
			$out .= ( $last ? '</ul>' : '' ) . '<h2>' . esc_html( date_i18n( 'l, j F Y', strtotime( $s['date'] . ' 12:00' ) ) ) . '</h2><ul>';
			$last = $s['date'];
		}
		$names = array();
		foreach ( array_merge( $s['moderator'] ? array( $s['moderator'] ) : array(), $s['speakers'] ) as $i ) {
			if ( ! empty( $d['speakers'][ $i ] ) ) {
				$p       = $d['speakers'][ $i ];
				$names[] = $p['name'] . ( $p['company'] ? ' (' . $p['company'] . ')' : '' );
			}
		}
		$out .= '<li id="s-' . esc_attr( $s['id'] ) . '"><b>' . esc_html( $s['start'] . ' to ' . $s['end'] ) . '</b> ' . esc_html( $s['title'] )
			. ( isset( $hall[ $s['hall'] ] ) ? ', ' . esc_html( $hall[ $s['hall'] ] ) : '' )
			. ( $names ? '. ' . esc_html( implode( ', ', $names ) ) : '' ) . '</li>';
	}
	return $out . '</ul></div>';
}

add_action(
	'wp_footer',
	function () {
		foreach ( $GLOBALS['efya_ld'] as $ld ) {
			if ( $ld ) {
				echo '<script type="application/ld+json">' . wp_json_encode( $ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . '</script>' . "\n";
			}
		}
	}
);

// Elementor editor preview renders widgets over AJAX, so the shortcode's own enqueue comes too late. Load the assets up front there.
add_action(
	'elementor/preview/enqueue_scripts',
	function () {
		wp_enqueue_script( 'efya' );
	}
);
add_action(
	'elementor/preview/enqueue_styles',
	function () {
		wp_enqueue_style( 'efya' );
		if ( ! empty( efya_settings()['fonts'] ) ) {
			wp_enqueue_style( 'efya-fonts' );
		}
	}
);
