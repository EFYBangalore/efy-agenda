<?php
/**
 * [efy_speakers event="gujarat-2026" include="sessions|all" order="agenda|name|manual" title="..." columns="6" shape="circle|square" layout="card|frame" font="homepage|theme" link="yes|no" hint="..."]
 *
 * A speaker grid built from the same Speakers and Sessions as the schedule, so it changes whenever the agenda does.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_register_style( 'efya-speakers', EFYA_URL . 'assets/speakers.css', array(), EFYA_VER );
		// Fonts of the 2027 homepages, used by layout="frame" unless font="theme".
		wp_register_style( 'efya-frame-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	}
);
add_action( 'elementor/preview/enqueue_styles', function () { wp_enqueue_style( 'efya-speakers' ); } );

add_shortcode( 'efy_speakers', 'efya_speakers_shortcode' );
function efya_speakers_shortcode( $atts ) {
	$a = shortcode_atts(
		array(
			'event'   => '',
			'include' => 'sessions',
			'order'   => 'agenda',
			'title'   => '',
			'columns' => '6',
			'shape'   => 'circle',
			'layout'  => 'card',
			'font'    => 'homepage',
			'link'    => 'yes',
			'linkedin' => 'yes',
			'hint'    => 'default',
		),
		$atts,
		'efy_speakers'
	);
	if ( ! $a['event'] ) {
		$first      = get_terms( array( 'taxonomy' => 'efya_event', 'number' => 1, 'hide_empty' => false ) );
		$a['event'] = ( ! is_wp_error( $first ) && $first ) ? $first[0]->slug : '';
	}
	$slug = sanitize_title( $a['event'] );
	$d    = efya_get_data( $slug );
	if ( ! $d ) {
		return current_user_can( 'edit_posts' ) ? '<p><b>EFY Speakers:</b> event "' . esc_html( $a['event'] ) . '" not found.</p>' : '';
	}

	// Speakers in published sessions, with the first session each appears in (agenda order).
	$people = array();
	$rank   = 0;
	foreach ( $d['sessions'] as $s ) {
		if ( 'break' === $s['type'] ) {
			continue;
		}
		foreach ( array_merge( $s['moderator'] ? array( $s['moderator'] ) : array(), $s['speakers'] ) as $key ) {
			if ( isset( $people[ $key ] ) || empty( $d['speakers'][ $key ] ) ) {
				continue;
			}
			$people[ $key ]            = $d['speakers'][ $key ];
			$people[ $key ]['session'] = $s['id'];
			$people[ $key ]['rank']    = $rank++;
		}
	}

	// include="all": also speakers tagged with this event who have no session (delegates, advisors).
	if ( 'all' === $a['include'] ) {
		$term  = get_term_by( 'slug', $slug, 'efya_event' );
		$extra = get_posts(
			array(
				'post_type'   => 'efya_speaker',
				'post_status' => 'publish',
				'numberposts' => -1,
				'tax_query'   => array( array( 'taxonomy' => 'efya_event', 'field' => 'term_id', 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		// Speakers whose sessions were unpublished (cancelled, moved to Draft) stay out.
		$in_any = array();
		$all    = get_posts(
			array(
				'post_type'   => 'efya_session',
				'post_status' => array( 'draft', 'pending', 'private', 'future' ),
				'numberposts' => -1,
				'fields'      => 'ids',
				'tax_query'   => array( array( 'taxonomy' => 'efya_event', 'field' => 'term_id', 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		foreach ( $all as $sid ) {
			foreach ( array_merge( explode( ',', (string) get_post_meta( $sid, '_efya_speakers', true ) ), array( get_post_meta( $sid, '_efya_moderator', true ) ) ) as $x ) {
				if ( (int) $x ) {
					$in_any[ (int) $x ] = true;
				}
			}
		}
		foreach ( $extra as $p ) {
			$key = 'sp' . $p->ID;
			if ( isset( $people[ $key ] ) || isset( $in_any[ $p->ID ] ) || '1' === get_post_meta( $p->ID, '_efya_advisory', true ) ) {
				continue;
			}
			$people[ $key ] = array(
				'id'          => $key,
				'name'        => html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ),
				'designation' => (string) get_post_meta( $p->ID, '_efya_designation', true ),
				'company'     => (string) get_post_meta( $p->ID, '_efya_company', true ),
				'photo'       => efya_speaker_photo( $p->ID ),
				'linkedin'    => (string) get_post_meta( $p->ID, '_efya_linkedin', true ),
				'session'     => '',
				'rank'        => 100000 + $rank++,
			);
		}
	}

	if ( ! $people ) {
		return current_user_can( 'edit_posts' ) ? '<p><b>EFY Speakers:</b> no speakers for this event yet.</p>' : '';
	}

	$people = array_values( $people );
	if ( 'name' === $a['order'] ) {
		usort( $people, function ( $x, $y ) { return strcasecmp( efya_sort_name( $x['name'] ), efya_sort_name( $y['name'] ) ); } );
	} elseif ( 'manual' === $a['order'] ) {
		foreach ( $people as &$p ) {
			$p['menu'] = (int) get_post_field( 'menu_order', (int) substr( $p['id'], 2 ) );
		}
		unset( $p );
		usort( $people, function ( $x, $y ) { return ( $x['menu'] <=> $y['menu'] ) ?: ( $x['rank'] <=> $y['rank'] ); } );
	} else {
		usort( $people, function ( $x, $y ) { return $x['rank'] <=> $y['rank']; } );
	}

	return efya_people_grid( $people, $a, $d['event']['url'], array( 'speaker', __( 'a speaker to see their profile and where to meet them.', 'efy-agenda' ) ) );
}

/**
 * Shared markup for the speaker and advisory grids.
 *
 * $hint: array( kind, default text after the verb ). hint="" hides the line; any other hint="..." replaces it.
 */
function efya_people_grid( $people, $a, $base, $hint = array( '', '' ) ) {
	wp_enqueue_style( 'efya-speakers' );
	$off  = array( 'no', '0', 'false', 'off' );
	$cols = max( 2, min( 8, (int) $a['columns'] ) );
	$link = ! in_array( strtolower( $a['link'] ), $off, true ) && $base;
	$li   = ! in_array( strtolower( $a['linkedin'] ), $off, true );
	// layout="frame": square photo in a black frame with an offset red or blue outline, name and role left-aligned below,
	// and a left-aligned heading with the castle icon (as on the 2027 homepages).
	$frame = isset( $a['layout'] ) && 'frame' === strtolower( trim( $a['layout'] ) );
	$gfont = $frame && 'theme' !== strtolower( trim( $a['font'] ?? '' ) );
	if ( $gfont ) {
		wp_enqueue_style( 'efya-frame-fonts' );
	}
	$out = '<div class="efys ' . ( $frame ? 'efys-frame' . ( $gfont ? ' efys-gfont' : '' ) : 'efys-' . ( 'square' === $a['shape'] ? 'square' : 'circle' ) ) . '" style="--efys-cols:' . $cols . '">';
	// One line under the heading so readers know the cards open a profile. Only when at least one card is a link.
	$hint_text = isset( $a['hint'] ) ? trim( (string) $a['hint'] ) : '';
	$clickable = $link && array_filter( $people, function ( $p ) { return ! empty( $p['session'] ) || ! empty( $p['profile'] ); } );
	$hint_html = '';
	if ( $clickable && '' !== $hint_text && ! in_array( strtolower( $hint_text ), $off, true ) ) {
		$hint_html = '<p class="efys-hint efys-hint-' . esc_attr( $hint[0] ) . '">';
		if ( 'default' === strtolower( $hint_text ) ) {
			// "Tap" on touch screens, "Click" with a mouse.
			$hint_html .= '<span class="efys-tap">' . esc_html__( 'Tap', 'efy-agenda' ) . '</span><span class="efys-click">' . esc_html__( 'Click', 'efy-agenda' ) . '</span> ' . esc_html( $hint[1] );
		} else {
			$hint_html .= esc_html( $hint_text );
		}
		$hint_html .= '</p>';
	}
	if ( $frame && $a['title'] ) {
		// Castle icon: black top, blue body for advisors, red for speakers, white door.
		$out .= '<div class="efys-head efys-head-' . esc_attr( $hint[0] ? $hint[0] : 'speaker' ) . '"><svg class="efys-icon" aria-hidden="true" width="30" height="38" viewBox="0 0 30 38"><path d="M1 12 V3 H6 V7 H10 V3 H14 V7 H16 V3 H20 V7 H24 V3 H29 V12 Z" fill="#000"/><rect x="1" y="12" width="28" height="25" fill="currentColor"/><path d="M10 37 V25 Q15 17 20 25 V37 Z" fill="#fff"/></svg><div><h2 class="efys-title">' . esc_html( $a['title'] ) . '</h2>' . $hint_html . '</div></div>';
	} else {
		if ( $a['title'] ) {
			$out .= '<h2 class="efys-title">' . esc_html( $a['title'] ) . '</h2>';
		}
		$out .= $hint_html;
	}
	$out .= '<div class="efys-grid">';
	foreach ( $people as $p ) {
		$role  = trim( $p['designation'] . ( $p['designation'] && $p['company'] ? ', ' : '' ) . $p['company'] );
		$photo = $p['photo']
			? '<img class="efys-photo" src="' . esc_url( $p['photo'] ) . '" alt="' . esc_attr( $p['name'] ) . '" loading="lazy" width="135" height="135">'
			: '<span class="efys-photo efys-initials" aria-hidden="true">' . esc_html( efya_initials( $p['name'] ) ) . '</span>';
		$text  = '<span class="efys-name">' . esc_html( $p['name'] ) . '</span>' . ( $role ? '<span class="efys-role">' . esc_html( $role ) . '</span>' : '' );
		$href  = $link && ( ! empty( $p['session'] ) || ! empty( $p['profile'] ) ) ? $base . '#p-' . $p['id'] : '';
		$label = $p['name'] . ( empty( $p['session'] ) ? ': view profile' : ': view profile and sessions' );
		$icon  = ( $li && $p['linkedin'] ) ? '<a class="efys-li" href="' . esc_url( $p['linkedin'] ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $p['name'] . ' on LinkedIn' ) . '"><svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M4.98 3.5a2.5 2.5 0 11-.02 5 2.5 2.5 0 01.02-5zM3 9h4v12H3zM9 9h3.8v1.7h.1c.5-1 1.8-2 3.8-2 4 0 4.8 2.6 4.8 6V21h-4v-5.6c0-1.3 0-3-1.9-3s-2.1 1.4-2.1 2.9V21H9z"/></svg></a>' : '';
		if ( $frame ) {
			// The LinkedIn icon sits inside the frame so it can hang under the outline's bottom-right corner.
			// The name link is stretched over the whole card (CSS), so the photo is clickable too.
			$name = $href
				? '<a class="efys-link" href="' . esc_url( $href ) . '" aria-label="' . esc_attr( $label ) . '">' . $text . '</a>'
				: '<div class="efys-link">' . $text . '</div>';
			$out .= '<div class="efys-card' . ( $href ? ' efys-has-link' : '' ) . ( $icon ? ' efys-has-li' : '' ) . '"><div class="efys-ph">' . $photo . $icon . '</div>' . $name . '</div>';
			continue;
		}
		$inner = $photo . $text;
		if ( $href ) {
			$inner = '<a class="efys-link" href="' . esc_url( $href ) . '" aria-label="' . esc_attr( $label ) . '">' . $inner . '</a>';
		} else {
			$inner = '<div class="efys-link">' . $inner . '</div>';
		}
		$out .= '<div class="efys-card">' . $inner . $icon . '</div>';
	}
	return $out . '</div></div>';
}

/**
 * [efy_advisors event="gujarat-2026" title="Advisory Council" linkedin="yes" columns="6" shape="circle" layout="card|frame" font="homepage|theme" hint="..."]
 * Speakers ticked "Advisory Council" and ticked for the event, in Order-box order.
 */
add_shortcode( 'efy_advisors', 'efya_advisors_shortcode' );
function efya_advisors_shortcode( $atts ) {
	$a = shortcode_atts(
		array(
			'event'    => '',
			'title'    => '',
			'columns'  => '6',
			'shape'    => 'circle',
			'layout'   => 'card',
			'font'     => 'homepage',
			'link'     => 'yes',
			'linkedin' => 'yes',
			'hint'     => 'default',
		),
		$atts,
		'efy_advisors'
	);
	if ( ! $a['event'] ) {
		$first      = get_terms( array( 'taxonomy' => 'efya_event', 'number' => 1, 'hide_empty' => false ) );
		$a['event'] = ( ! is_wp_error( $first ) && $first ) ? $first[0]->slug : '';
	}
	$d = efya_get_data( sanitize_title( $a['event'] ) );
	if ( ! $d ) {
		return current_user_can( 'edit_posts' ) ? '<p><b>EFY Advisors:</b> event "' . esc_html( $a['event'] ) . '" not found.</p>' : '';
	}
	// First session each advisor speaks in, so their card can open it.
	$first = array();
	foreach ( $d['sessions'] as $s ) {
		foreach ( array_merge( $s['moderator'] ? array( $s['moderator'] ) : array(), $s['speakers'] ) as $k ) {
			if ( ! isset( $first[ $k ] ) ) {
				$first[ $k ] = $s['id'];
			}
		}
	}
	$people = array();
	foreach ( $d['speakers'] as $k => $p ) {
		if ( ! empty( $p['advisory'] ) ) {
			$p['session'] = $first[ $k ] ?? '';
			$people[]     = $p;
		}
	}
	if ( ! $people ) {
		return current_user_can( 'edit_posts' ) ? '<p><b>EFY Advisors:</b> no speakers are ticked as Advisory Council for this event yet.</p>' : '';
	}
	usort( $people, function ( $x, $y ) { return ( $x['order'] <=> $y['order'] ) ?: strcasecmp( efya_sort_name( $x['name'] ), efya_sort_name( $y['name'] ) ); } );
	// Advisors are always in the schedule's data, so their card opens their profile even without a session.
	foreach ( $people as &$p ) {
		$p['profile'] = true;
	}
	unset( $p );
	return efya_people_grid( $people, $a, $d['event']['url'], array( 'advisor', __( 'a name to see their profile.', 'efy-agenda' ) ) );
}

function efya_initials( $name ) {
	$n     = preg_replace( '/^(Shri|Smt|Mr|Ms|Mrs|Dr|Prof|Professor)\.?\s+/i', '', $name );
	$parts = array_values( array_filter( preg_split( '/[\s.]+/', $n ) ) );
	$i     = '';
	foreach ( array_slice( $parts, 0, 2 ) as $w ) {
		$i .= mb_substr( $w, 0, 1 );
	}
	return mb_strtoupper( $i );
}

function efya_sort_name( $name ) {
	return preg_replace( '/^(Shri|Smt|Mr|Ms|Mrs|Dr|Prof|Professor)\.?\s+/i', '', $name );
}
