<?php
/**
 * Builds the agenda data array for an event (cached).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function efya_speaker_photo( $id ) {
	$thumb = get_the_post_thumbnail_url( $id, 'medium' );
	return $thumb ? $thumb : (string) get_post_meta( $id, '_efya_photo_url', true );
}

/**
 * @param string $slug Event term slug.
 * @return array|null
 */
function efya_get_data( $slug ) {
	$term = get_term_by( 'slug', $slug, 'efya_event' );
	if ( ! $term ) {
		return null;
	}
	$ckey   = 'efya_' . md5( $slug . '|' . get_option( 'efya_cache_ver', '1' ) );
	$cached = get_transient( $ckey );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$ev = array( 'slug' => $slug, 'name' => $term->name );
	foreach ( efya_event_fields() as $k => $f ) {
		$v = get_term_meta( $term->term_id, 'efya_' . $k, true );
		$ev[ $k ] = ( '' === $v || false === $v ) ? $f[1] : $v;
	}

	$posts = get_posts(
		array(
			'post_type'   => 'efya_session',
			'post_status' => 'publish',
			'numberposts' => -1,
			'tax_query'   => array( array( 'taxonomy' => 'efya_event', 'field' => 'term_id', 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_key'    => '_efya_sort', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'     => 'meta_value',
			'order'       => 'ASC',
		)
	);

	$sessions = array();
	$halls    = array();
	$tracks   = array();
	$spk_ids  = array();
	foreach ( $posts as $p ) {
		$m     = function ( $k ) use ( $p ) { return (string) get_post_meta( $p->ID, '_efya_' . $k, true ); };
		$date  = $m( 'date' );
		$start = $m( 'start' );
		$end   = $m( 'end' );
		if ( ! $date || ! $start || ! $end ) {
			continue; // Incomplete sessions are skipped rather than breaking the page.
		}
		$h = wp_get_post_terms( $p->ID, 'efya_hall' );
		$t = wp_get_post_terms( $p->ID, 'efya_track' );
		$hall = '';
		if ( ! is_wp_error( $h ) && $h ) {
			$hall = $h[0]->slug;
			$col  = get_term_meta( $h[0]->term_id, 'efya_color', true );
			$halls[ $hall ] = array( 'id' => $hall, 'name' => $h[0]->name, 'color' => $col ? $col : '#000000', 'showName' => '1' === get_term_meta( $h[0]->term_id, 'efya_show_name', true ), 'order' => (int) $h[0]->term_id );
		}
		$track = '';
		if ( ! is_wp_error( $t ) && $t ) {
			$track            = $t[0]->slug;
			$tcol             = get_term_meta( $t[0]->term_id, 'efya_color', true );
			$tracks[ $track ] = array( 'id' => $track, 'name' => $t[0]->name, 'color' => $tcol ? $tcol : '#000000', 'order' => (int) $t[0]->term_id );
		}
		$sp  = array_values( array_filter( array_map( 'intval', explode( ',', $m( 'speakers' ) ) ) ) );
		$mod = (int) $m( 'moderator' );
		$spk_ids = array_merge( $spk_ids, $sp, $mod ? array( $mod ) : array() );
		$sessions[] = array(
			'id'        => $p->post_name ? $p->post_name : 'session-' . $p->ID,
			'date'      => $date,
			'start'     => $start,
			'end'       => $end,
			'hall'      => $hall,
			'track'     => $track,
			'type'      => $m( 'type' ) ? $m( 'type' ) : 'talk',
			'title'     => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ),
			'speakers'  => array_map( function ( $i ) { return 'sp' . $i; }, array_values( array_diff( $sp, array( $mod ) ) ) ),
			'moderator' => $mod ? 'sp' . $mod : '',
			'abstract'  => $m( 'abstract' ),
			'takeaways' => $m( 'takeaways' ),
			'note'      => $m( 'note' ),
			'price'     => $m( 'price' ),
			'link'      => $m( 'link' ),
			'linkLabel' => $m( 'link_label' ),
		);
	}

	$adv_ids = get_posts(
		array(
			'post_type'   => 'efya_speaker',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_key'    => '_efya_advisory', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
			'tax_query'   => array( array( 'taxonomy' => 'efya_event', 'field' => 'term_id', 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	$speakers = array();
	foreach ( array_unique( array_merge( $spk_ids, $adv_ids ) ) as $sid ) {
		$sp = get_post( $sid );
		if ( ! $sp || 'efya_speaker' !== $sp->post_type || 'trash' === $sp->post_status ) {
			continue;
		}
		$speakers[ 'sp' . $sid ] = array(
			'id'          => 'sp' . $sid,
			'name'        => html_entity_decode( $sp->post_title, ENT_QUOTES, 'UTF-8' ),
			'designation' => (string) get_post_meta( $sid, '_efya_designation', true ),
			'company'     => (string) get_post_meta( $sid, '_efya_company', true ),
			'photo'       => efya_speaker_photo( $sid ),
			'linkedin'    => (string) get_post_meta( $sid, '_efya_linkedin', true ),
			'bio'         => (string) get_post_meta( $sid, '_efya_bio', true ),
			'advisory'    => '1' === get_post_meta( $sid, '_efya_advisory', true ),
			'order'       => (int) $sp->menu_order,
		);
	}
	uasort( $halls, function ( $a, $b ) { return $a['order'] <=> $b['order']; } );
	uasort( $tracks, function ( $a, $b ) { return $a['order'] <=> $b['order']; } );

	$data = array(
		'event'    => array(
			'slug'          => $slug,
			'name'          => $ev['name'],
			'tagline'       => $ev['tagline'],
			'venue'         => $ev['venue'],
			'tz'            => $ev['timezone'],
			'utcOffset'     => $ev['utc_offset'],
			'registerUrl'   => $ev['register_url'],
			'registerLabel' => $ev['register_label'],
			'url'           => $ev['agenda_url'],
			'heading'       => $ev['heading'],
			'logo'          => $ev['logo'],
		),
		'halls'    => array_values( array_map( function ( $h ) { unset( $h['order'] ); return $h; }, $halls ) ),
		'tracks'   => array_values( array_map( function ( $t ) { unset( $t['order'] ); return $t; }, $tracks ) ),
		'speakers' => $speakers,
		'sessions' => $sessions,
	);
	set_transient( $ckey, $data, DAY_IN_SECONDS );
	return $data;
}

/** schema.org Event with one subEvent per session. */
function efya_jsonld( $d, $base ) {
	$e      = $d['event'];
	$hname  = array();
	foreach ( $d['halls'] as $h ) {
		$hname[ $h['id'] ] = $h['name'];
	}
	$subs  = array();
	$dates = array();
	foreach ( $d['sessions'] as $s ) {
		$dates[] = $s['date'];
		if ( 'break' === $s['type'] ) {
			continue;
		}
		$ids = array_merge( $s['moderator'] ? array( $s['moderator'] ) : array(), $s['speakers'] );
		$per = array();
		foreach ( $ids as $i ) {
			if ( empty( $d['speakers'][ $i ] ) ) {
				continue;
			}
			$p   = $d['speakers'][ $i ];
			$row = array( '@type' => 'Person', 'name' => $p['name'] );
			if ( $p['designation'] ) {
				$row['jobTitle'] = $p['designation'];
			}
			if ( $p['company'] ) {
				$row['worksFor'] = array( '@type' => 'Organization', 'name' => $p['company'] );
			}
			if ( $p['photo'] ) {
				$row['image'] = $p['photo'];
			}
			$per[] = $row;
		}
		$ev = array(
			'@type'               => 'Event',
			'name'                => $s['title'],
			'startDate'           => $s['date'] . 'T' . $s['start'] . ':00' . $e['utcOffset'],
			'endDate'             => $s['date'] . 'T' . $s['end'] . ':00' . $e['utcOffset'],
			'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
			'eventStatus'         => 'https://schema.org/EventScheduled',
			'location'            => array( '@type' => 'Place', 'name' => trim( ( $hname[ $s['hall'] ] ?? '' ) . ', ' . $e['venue'], ', ' ), 'address' => $e['venue'] ),
			'url'                 => $base . '#s-' . $s['id'],
		);
		if ( $s['abstract'] ) {
			$ev['description'] = wp_trim_words( $s['abstract'], 50 );
		}
		if ( $per ) {
			$ev['performer'] = $per;
		}
		$subs[] = $ev;
	}
	if ( ! $dates ) {
		return null;
	}
	sort( $dates );
	$out = array(
		'@context'            => 'https://schema.org',
		'@type'               => 'Event',
		'name'                => $e['name'],
		'startDate'           => $dates[0],
		'endDate'             => end( $dates ),
		'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
		'eventStatus'         => 'https://schema.org/EventScheduled',
		'location'            => array( '@type' => 'Place', 'name' => $e['venue'], 'address' => $e['venue'] ),
		'organizer'           => array( '@type' => 'Organization', 'name' => 'EFY Group', 'url' => 'https://www.efyexpo.com' ),
		'url'                 => $base,
		'subEvent'            => $subs,
	);
	if ( $e['tagline'] ) {
		$out['description'] = $e['tagline'];
	}
	if ( $e['registerUrl'] ) {
		$out['offers'] = array( '@type' => 'Offer', 'url' => $e['registerUrl'], 'availability' => 'https://schema.org/InStock' );
	}
	return $out;
}
