<?php
/**
 * Settings page, JSON import and export.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'efya_settings',
			'efya_settings',
			array(
				'sanitize_callback' => function ( $in ) {
					efya_bust_cache();
					return array(
						'accent'        => sanitize_hex_color( $in['accent'] ?? '' ) ? sanitize_hex_color( $in['accent'] ) : '#d7141b',
						'link'          => sanitize_hex_color( $in['link'] ?? '' ) ? sanitize_hex_color( $in['link'] ) : '#00728a',
						'sticky_offset' => absint( $in['sticky_offset'] ?? 0 ),
						'fonts'         => empty( $in['fonts'] ) ? 0 : 1,
					);
				},
			)
		);
	}
);

function efya_page_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s = efya_settings();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$msg     = isset( $_GET['efya_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['efya_msg'] ) ) : '';
	$err     = isset( $_GET['efya_err'] ) ? sanitize_text_field( wp_unslash( $_GET['efya_err'] ) ) : '';
	$preview = isset( $_GET['efya_preview'] ) ? sanitize_key( wp_unslash( $_GET['efya_preview'] ) ) : '';
	// phpcs:enable
	$events = get_terms( array( 'taxonomy' => 'efya_event', 'hide_empty' => false ) );
	?>
	<div class="wrap">
		<h1>EFY Event Management: settings &amp; import</h1>
		<?php if ( $msg ) : ?><div class="notice notice-success"><p><?php echo esc_html( $msg ); ?></p></div><?php endif; ?>
		<?php if ( $err ) : ?><div class="notice notice-error"><p><?php echo esc_html( $err ); ?></p></div><?php endif; ?>
		<?php
		if ( $preview ) {
			efya_import_preview_panel( $preview );
		}
		?>
		<?php efya_shortcode_help( $events ); ?>

		<h2>Look and behaviour</h2>
		<form method="post" action="options.php">
			<?php settings_fields( 'efya_settings' ); ?>
			<table class="form-table">
				<tr><th>Action colour</th><td><input type="color" name="efya_settings[accent]" value="<?php echo esc_attr( $s['accent'] ); ?>"> <span class="description">Buttons, dates, "Live now". Site red is #d7141b.</span></td></tr>
				<tr><th>Link colour</th><td><input type="color" name="efya_settings[link]" value="<?php echo esc_attr( $s['link'] ); ?>"> <span class="description">Links and the live banner. Site teal is #00728a.</span></td></tr>
				<tr><th>Sticky offset (px)</th><td><input type="number" min="0" name="efya_settings[sticky_offset]" value="<?php echo (int) $s['sticky_offset']; ?>"> <span class="description">Height of your theme's sticky header, so the day tabs stick below it.</span></td></tr>
				<tr><th>Load fonts</th><td><label><input type="checkbox" name="efya_settings[fonts]" value="1" <?php checked( $s['fonts'] ); ?>> Load Space Grotesk and Inter from Google Fonts (untick to use the theme font)</label></td></tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<hr>
		<h2>Import</h2>
		<p>Creates or updates the event, halls, tracks, speakers, sessions, sponsor sections and sponsors. Existing items are matched by speaker name and session slug, so importing twice does not duplicate. A file with speakers but no sessions (for example only the Advisory Council) adds or updates those speakers and leaves the sessions alone. So does a file with only sponsors. Sponsors are matched by name within the event.</p>
		<p>Nothing changes when you upload. You first see a preview that checks the file and lists what will be created, updated or moved to Draft, then you confirm.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<?php wp_nonce_field( 'efya_import_preview' ); ?>
			<input type="hidden" name="action" value="efya_import_preview">
			<table class="form-table">
				<tr><th>JSON file</th><td><input type="file" name="file" accept=".json,application/json" required> <span class="description">An event file, for example one exported from another site with Export below.</span></td></tr>
				<tr><th>Event slug</th><td><input type="text" name="slug" value="" placeholder="gujarat-2026" required> <span class="description">Used in the shortcode.</span></td></tr>
				<tr><th>Photos</th><td><label><input type="checkbox" name="sideload" value="1"> Copy speaker photos and sponsor logos into the Media Library (slower; otherwise photo URLs are linked)</label></td></tr>
				<tr><th>Status</th><td><label><input type="checkbox" name="draft_tba" value="1"> Import sessions titled "To Be Announced" as Draft (leave unticked to show them)</label></td></tr>
			</table>
			<?php submit_button( 'Preview import', 'primary' ); ?>
		</form>

		<hr>
		<h2>Export</h2>
		<p>Download an event as JSON, to back it up or to start the next expo from a copy.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'efya_export' ); ?>
			<input type="hidden" name="action" value="efya_export">
			<select name="slug">
				<?php if ( ! is_wp_error( $events ) ) : foreach ( $events as $t ) : ?>
					<option value="<?php echo esc_attr( $t->slug ); ?>"><?php echo esc_html( $t->name . ' (' . $t->slug . ')' ); ?></option>
				<?php endforeach; endif; ?>
			</select>
			<?php submit_button( 'Download JSON', 'secondary', 'submit', false ); ?>
		</form>
	</div>
	<?php
}

add_action( 'admin_post_efya_export', 'efya_handle_export' );
function efya_handle_export() {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'efya_export' ) ) {
		wp_die( 'Not allowed' );
	}
	$slug = sanitize_title( wp_unslash( $_POST['slug'] ?? '' ) );
	efya_bust_cache();
	$d = efya_get_data( $slug );
	if ( ! $d ) {
		wp_die( 'Event not found' );
	}
	list( $secs, $sponsors ) = efya_export_sponsors( $slug );
	if ( $sponsors ) {
		$d['sponsorSections'] = $secs;
		$d['sponsors']        = $sponsors;
	}
	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=efy-agenda-' . $slug . '.json' );
	echo wp_json_encode( $d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	exit;
}

/*
 * Import runs in two steps. Uploading only reads and checks the file and shows a preview
 * (problems, plus what will be created, updated or moved to Draft). The file waits in a
 * transient for an hour; "Import now" on the preview runs the real import.
 */
add_action( 'admin_post_efya_import_preview', 'efya_handle_import_preview' );
function efya_handle_import_preview() {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'efya_import_preview' ) ) {
		wp_die( 'Not allowed' );
	}
	$slug = sanitize_title( wp_unslash( $_POST['slug'] ?? '' ) );
	$job  = array(
		'user'      => get_current_user_id(),
		'file'      => sanitize_file_name( wp_unslash( $_FILES['file']['name'] ?? '' ) ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		'slug'      => $slug ? $slug : 'event',
		'sideload'  => ! empty( $_POST['sideload'] ),
		'draft_tba' => ! empty( $_POST['draft_tba'] ),
		'data'      => null,
		'error'     => '',
	);
	$up   = isset( $_FILES['file']['error'] ) ? (int) $_FILES['file']['error'] : UPLOAD_ERR_NO_FILE;
	if ( in_array( $up, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) {
		$job['error'] = 'The file is larger than this site allows for uploads (' . size_format( wp_max_upload_size() ) . ').';
	} elseif ( UPLOAD_ERR_OK !== $up || empty( $_FILES['file']['tmp_name'] ) ) {
		$job['error'] = 'No file was uploaded. Choose a JSON file and try again.';
	} else {
		$raw = (string) file_get_contents( $_FILES['file']['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions,WordPress.Security.ValidatedSanitizedInput
		$raw = preg_replace( '/^\xEF\xBB\xBF/', '', $raw ); // Byte order mark some editors add.
		$d   = json_decode( $raw, true );
		if ( null === $d && JSON_ERROR_NONE !== json_last_error() ) {
			$job['error'] = 'This file is not valid JSON (' . json_last_error_msg() . '). Look for a missing comma, quote or bracket, or export the file again.';
		} elseif ( ! is_array( $d ) ) {
			$job['error'] = 'This file is JSON but not an EFY Agenda event file.';
		} else {
			$job['data'] = $d;
		}
	}
	$token = strtolower( wp_generate_password( 20, false ) );
	set_transient( 'efya_imp_' . $token, $job, HOUR_IN_SECONDS );
	wp_safe_redirect( admin_url( 'admin.php?page=efya-settings&efya_preview=' . $token ) );
	exit;
}

add_action( 'admin_post_efya_import', 'efya_handle_import' );
function efya_handle_import() {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'efya_import' ) ) {
		wp_die( 'Not allowed' );
	}
	$token = sanitize_key( wp_unslash( $_POST['token'] ?? '' ) );
	$job   = $token ? get_transient( 'efya_imp_' . $token ) : false;
	$back  = admin_url( 'admin.php?page=efya-settings' );
	if ( ! $job || (int) $job['user'] !== get_current_user_id() ) {
		wp_safe_redirect( $back . '&efya_err=' . rawurlencode( 'This preview has expired or was already imported. Upload the file again.' ) );
		exit;
	}
	$chk = $job['data'] ? efya_import_check( $job['data'] ) : array( 'errors' => array( 'x' ) );
	if ( $chk['errors'] ) {
		wp_safe_redirect( $back . '&efya_preview=' . $token );
		exit;
	}
	delete_transient( 'efya_imp_' . $token );
	$res = efya_import( $job['data'], $job['slug'], $job['sideload'], $job['draft_tba'] );
	wp_safe_redirect( $back . '&efya_msg=' . rawurlencode( $res ) );
	exit;
}

/** The existing speaker an import would update, matched by name (as efya_import() does). */
function efya_find_speaker( $name ) {
	$p = get_posts( array( 'post_type' => 'efya_speaker', 'title' => $name, 'post_status' => 'any', 'numberposts' => 1 ) );
	return $p ? $p[0] : null;
}

/** The existing session an import would update, matched by slug (as efya_import() does). */
function efya_find_session( $name, $eid ) {
	$p = get_posts(
		array(
			'post_type'   => 'efya_session',
			'name'        => $name,
			'post_status' => 'any',
			'numberposts' => 1,
			'tax_query'   => array( array( 'taxonomy' => 'efya_event', 'field' => 'term_id', 'terms' => $eid ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return $p ? $p[0] : null;
}

/**
 * Checks an import file without changing anything.
 * Errors block the import (the data would be wrong or lost). Warnings are shown but the import can go ahead.
 */
function efya_import_check( $d ) {
	$err   = array();
	$warn  = array();
	$types = efya_session_types();
	$q     = function ( $v ) {
		return '"' . ( is_scalar( $v ) ? (string) $v : wp_json_encode( $v ) ) . '"';
	};

	foreach ( array( 'event', 'halls', 'tracks', 'speakers' ) as $k ) {
		if ( isset( $d[ $k ] ) && ! is_array( $d[ $k ] ) ) {
			$err[] = sprintf( '"%s" is a single value. It should be a list (or, for "event", a group of fields).', $k );
			$d[ $k ] = array();
		}
	}
	if ( isset( $d['sessions'] ) && ! is_array( $d['sessions'] ) ) {
		$err[] = '"sessions" is a single value. It should be a list.';
		$d['sessions'] = array();
	} elseif ( empty( $d['sessions'] ) ) {
		// A speakers-only file (for example the Advisory Council before the agenda is ready) is fine: sessions are left alone.
		if ( empty( $d['speakers'] ) && empty( $d['sponsors'] ) && empty( $d['sponsorSections'] ) ) {
			$err[] = 'The file has no "sessions", "speakers" or "sponsors", so it does not look like an EFY Agenda event file.';
		} else {
			$warn[] = 'The file has no sessions. Only the speakers, sponsors and event fields in the file will be added or updated. Sessions already on the site are left as they are.';
		}
		$d['sessions'] = array();
	}
	$e = $d['event'] ?? array();
	if ( empty( $e['name'] ) ) {
		$warn[] = 'The event has no name. If the event is new, its slug will be used as its name.';
	}
	if ( ! empty( $e['utcOffset'] ) && ! preg_match( '/^[+-]\d{2}:\d{2}$/', (string) $e['utcOffset'] ) ) {
		$warn[] = 'The event utcOffset ' . $q( $e['utcOffset'] ) . ' should look like +05:30. "Live now" may show the wrong sessions.';
	}

	$ids = array();
	foreach ( array( 'halls' => 'Hall', 'tracks' => 'Track' ) as $list => $label ) {
		$ids[ $list ] = array();
		foreach ( array_values( (array) ( $d[ $list ] ?? array() ) ) as $i => $h ) {
			$where = $label . ' ' . ( $i + 1 );
			if ( ! is_array( $h ) || empty( $h['id'] ) || ! is_scalar( $h['id'] ) ) {
				$err[] = $where . ' has no id.';
				continue;
			}
			$where .= ' (' . $h['id'] . ')';
			if ( isset( $ids[ $list ][ $h['id'] ] ) ) {
				$warn[] = $where . ' appears twice. The second one wins.';
			}
			$ids[ $list ][ $h['id'] ] = true;
			if ( empty( $h['name'] ) ) {
				$warn[] = $where . ' has no name. It will be named "' . $h['id'] . '".';
			}
			if ( ! empty( $h['color'] ) && ! sanitize_hex_color( (string) $h['color'] ) ) {
				$warn[] = $where . ' colour ' . $q( $h['color'] ) . ' is not a colour code like #ed1c24, so it will have no colour.';
			}
		}
	}

	$speakers = (array) ( $d['speakers'] ?? array() );
	$names    = array();
	foreach ( $speakers as $key => $p ) {
		$name = is_array( $p ) ? trim( (string) ( $p['name'] ?? '' ) ) : '';
		if ( '' === $name ) {
			$err[] = 'Speaker "' . $key . '" has no name.';
			continue;
		}
		$lc = strtolower( $name );
		if ( isset( $names[ $lc ] ) ) {
			$warn[] = 'Speakers "' . $names[ $lc ] . '" and "' . $key . '" are both named ' . $name . '. They will be merged into one speaker.';
		} else {
			$names[ $lc ] = $key;
		}
	}

	$seen = array();
	foreach ( array_values( $d['sessions'] ) as $i => $s ) {
		$where = 'Session ' . ( $i + 1 );
		if ( ! is_array( $s ) ) {
			$err[] = $where . ' is not a group of fields.';
			continue;
		}
		if ( empty( $s['id'] ) || ! is_scalar( $s['id'] ) ) {
			$err[] = $where . ( empty( $s['title'] ) ? '' : ' ("' . $s['title'] . '")' ) . ' has no id.';
		} else {
			$where .= ' (' . $s['id'] . ')';
			$slug   = sanitize_title( $s['id'] );
			if ( isset( $seen[ $slug ] ) ) {
				$err[] = $where . ' has the same id as session ' . $seen[ $slug ] . '. Each session needs its own id.';
			} else {
				$seen[ $slug ] = $i + 1;
			}
		}
		$title = $s['title'] ?? '';
		if ( ! is_scalar( $title ) || '' === trim( (string) $title ) ) {
			$err[] = $where . ' has no title.';
		}
		$date = $s['date'] ?? '';
		if ( '' === $date ) {
			$err[] = $where . ' has no date.';
		} elseif ( ! is_string( $date ) || ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
			$err[] = $where . ' date ' . $q( $date ) . ' is not a real date written as YYYY-MM-DD, for example 2026-12-03.';
		}
		$times = array();
		foreach ( array( 'start', 'end' ) as $k ) {
			$t = $s[ $k ] ?? '';
			if ( '' === $t ) {
				$err[] = $where . ' has no ' . $k . ' time.';
			} elseif ( ! is_string( $t ) || '' === efya_clean_time( $t ) ) {
				$err[] = $where . ' ' . $k . ' time ' . $q( $t ) . ' should be 24-hour HH:MM, for example 14:30.';
			} else {
				$times[ $k ] = $t;
			}
		}
		if ( 2 === count( $times ) && $times['end'] <= $times['start'] ) {
			$err[] = $where . ' ends (' . $times['end'] . ') before or when it starts (' . $times['start'] . ').';
		}
		$type = $s['type'] ?? '';
		if ( '' === $type ) {
			$warn[] = $where . ' has no type. It will be shown as a talk.';
		} elseif ( ! is_string( $type ) || ! isset( $types[ $type ] ) ) {
			$warn[] = $where . ' type ' . $q( $type ) . ' is not one of ' . implode( ', ', array_keys( $types ) ) . '. It will be shown as a talk.';
		}
		$hall = $s['hall'] ?? '';
		if ( '' !== $hall && ( ! is_scalar( $hall ) || ! isset( $ids['halls'][ $hall ] ) ) ) {
			$warn[] = $where . ' hall ' . $q( $hall ) . ' is not in the halls list, so the session will have no hall.';
		} elseif ( '' === $hall && 'break' !== $type ) {
			$warn[] = $where . ' has no hall. Only breaks are meant to have no hall (they show in every hall).';
		}
		$track = $s['track'] ?? '';
		if ( '' !== $track && ( ! is_scalar( $track ) || ! isset( $ids['tracks'][ $track ] ) ) ) {
			$warn[] = $where . ' track ' . $q( $track ) . ' is not in the tracks list, so the session will have no track.';
		}
		$list = $s['speakers'] ?? array();
		if ( ! is_array( $list ) ) {
			$err[] = $where . ' "speakers" should be a list, like ["asha-rao", "vikram-shah"].';
			$list = array();
		}
		foreach ( $list as $k ) {
			if ( ! is_scalar( $k ) || ! isset( $speakers[ $k ] ) ) {
				$warn[] = $where . ' speaker ' . $q( $k ) . ' is not in the speakers list and will be left out.';
			}
		}
		$mod = $s['moderator'] ?? '';
		if ( '' !== $mod && ( ! is_scalar( $mod ) || ! isset( $speakers[ $mod ] ) ) ) {
			$warn[] = $where . ' moderator ' . $q( $mod ) . ' is not in the speakers list and will be left out.';
		}
	}
	list( $serr, $swarn ) = efya_sponsor_import_check( $d );
	return array( 'errors' => array_merge( $err, $serr ), 'warnings' => array_merge( $warn, $swarn ) );
}

/** What efya_import() would do with this (already checked) file. Read-only. */
function efya_import_plan( $d, $slug, $draft_tba ) {
	$term = get_term_by( 'slug', $slug, 'efya_event' );
	$eid  = $term ? (int) $term->term_id : 0;
	$plan = array(
		'event'    => array( 'new' => ! $term, 'name' => $term ? $term->name : ( $d['event']['name'] ?? $slug ) ),
		'halls'    => array( 'new' => array(), 'update' => array() ),
		'tracks'   => array( 'new' => array(), 'update' => array() ),
		'speakers' => array( 'new' => array(), 'update' => array() ),
		'sessions' => array( 'new' => array(), 'update' => array() ),
		'sections' => array( 'new' => array(), 'update' => array() ),
		'sponsors' => array( 'new' => array(), 'update' => array() ),
		'tba'      => 0,
		'moved'    => array(),
		'to_draft' => array(),
	);
	foreach ( array( 'halls' => 'efya_hall', 'tracks' => 'efya_track' ) as $list => $tax ) {
		foreach ( (array) ( $d[ $list ] ?? array() ) as $h ) {
			$name = empty( $h['name'] ) ? $h['id'] : $h['name'];
			$plan[ $list ][ get_term_by( 'slug', sanitize_title( $h['id'] ), $tax ) ? 'update' : 'new' ][] = $name;
		}
	}
	foreach ( (array) ( $d['speakers'] ?? array() ) as $p ) {
		$plan['speakers'][ efya_find_speaker( $p['name'] ) ? 'update' : 'new' ][] = $p['name'];
	}
	foreach ( (array) ( $d['sponsorSections'] ?? array() ) as $sec ) {
		$plan['sections'][ get_term_by( 'slug', sanitize_title( $sec['id'] ), 'efya_sponsor_section' ) ? 'update' : 'new' ][] = empty( $sec['name'] ) ? $sec['id'] : $sec['name'];
	}
	foreach ( (array) ( $d['sponsors'] ?? array() ) as $p ) {
		$st = efya_sponsor_import_status( $p );
		$plan['sponsors'][ efya_find_sponsor( $p['name'], $eid ) ? 'update' : 'new' ][] = $p['name'] . ( empty( $p['section'] ) ? '' : ' (' . implode( ', ', (array) $p['section'] ) . ')' ) . ( 'draft' === $st ? ', as Draft' : ( 'publish' === $st ? ', published' : '' ) );
	}
	$seen = array();
	if ( empty( $d['sessions'] ) ) {
		return $plan; // Speakers-only file: no session is added, changed or moved to Draft.
	}
	foreach ( $d['sessions'] as $s ) {
		$label = $s['title'] . ' (' . $s['date'] . ' ' . $s['start'] . ')';
		$found = efya_find_session( sanitize_title( $s['id'] ), $eid );
		if ( $found ) {
			$seen[]                       = (int) $found->ID;
			$plan['sessions']['update'][] = $label;
			$in                           = wp_get_object_terms( $found->ID, 'efya_event', array( 'fields' => 'slugs' ) );
			if ( ! is_wp_error( $in ) && $in && ! in_array( $slug, $in, true ) ) {
				$plan['moved'][] = $label . ', now in ' . implode( ', ', $in );
			}
		} else {
			$plan['sessions']['new'][] = $label;
		}
		if ( $draft_tba && false !== stripos( $s['title'], 'to be announced' ) ) {
			$plan['tba']++;
		}
	}
	foreach ( efya_import_leftovers( $eid, $seen ) as $oid ) {
		$plan['to_draft'][] = get_the_title( $oid ) . ' (' . get_post_meta( $oid, '_efya_date', true ) . ' ' . get_post_meta( $oid, '_efya_start', true ) . ')';
	}
	return $plan;
}

/** A list of messages, the first 40 shown and the rest folded away. */
function efya_preview_list( $items ) {
	echo '<ul class="efya-pv-list">';
	foreach ( array_slice( $items, 0, 40 ) as $m ) {
		echo '<li>' . esc_html( $m ) . '</li>';
	}
	echo '</ul>';
	if ( count( $items ) > 40 ) {
		echo '<details><summary>' . esc_html( sprintf( 'Show %d more', count( $items ) - 40 ) ) . '</summary><ul class="efya-pv-list">';
		foreach ( array_slice( $items, 40 ) as $m ) {
			echo '<li>' . esc_html( $m ) . '</li>';
		}
		echo '</ul></details>';
	}
}

/** The preview shown at the top of Settings & Import after a file is uploaded. */
function efya_import_preview_panel( $token ) {
	$job = get_transient( 'efya_imp_' . $token );
	if ( ! $job || (int) $job['user'] !== get_current_user_id() ) {
		echo '<div class="notice notice-warning"><p>This preview has expired or was already imported. Upload the file again.</p></div>';
		return;
	}
	?>
	<style>
		.efya-pv{background:#fff;border:1px solid #c3c4c7;padding:16px 20px;margin:16px 0 24px;max-width:1000px}
		.efya-pv h2{margin-top:0}
		.efya-pv .notice{margin:12px 0}
		.efya-pv-list{list-style:disc;margin:6px 0 6px 20px;max-height:none}
		.efya-pv table{border-collapse:collapse;width:100%;margin:8px 0 12px}
		.efya-pv td{padding:8px 10px;border-top:1px solid #f0f0f1;vertical-align:top}
		.efya-pv td:first-child{font-weight:600;white-space:nowrap;width:150px}
		.efya-pv details summary{cursor:pointer;color:#2271b1}
	</style>
	<div class="efya-pv" id="efya-preview">
		<h2>Import preview<?php echo $job['file'] ? ': ' . esc_html( $job['file'] ) : ''; ?></h2>
		<?php
		if ( $job['error'] ) {
			echo '<div class="notice notice-error inline"><p><b>Nothing was imported.</b> ' . esc_html( $job['error'] ) . '</p></div></div>';
			return;
		}
		$chk = efya_import_check( $job['data'] );
		if ( $chk['errors'] ) {
			echo '<div class="notice notice-error inline"><p><b>Nothing was imported. Fix ' . ( 1 === count( $chk['errors'] ) ? 'this problem' : 'these ' . count( $chk['errors'] ) . ' problems' ) . ' in the file, then upload it again.</b></p>';
			efya_preview_list( $chk['errors'] );
			echo '</div>';
		}
		if ( $chk['warnings'] ) {
			echo '<div class="notice notice-warning inline"><p><b>Check ' . ( 1 === count( $chk['warnings'] ) ? 'this' : 'these ' . count( $chk['warnings'] ) . ' points' ) . '.</b> The import can still go ahead.</p>';
			efya_preview_list( $chk['warnings'] );
			echo '</div>';
		}
		if ( $chk['errors'] ) {
			echo '</div>';
			return;
		}
		$plan = efya_import_plan( $job['data'], $job['slug'], $job['draft_tba'] );
		$row  = function ( $label, $summary, $items = array(), $open = false ) {
			echo '<tr><td>' . esc_html( $label ) . '</td><td>' . esc_html( $summary );
			if ( $items ) {
				echo '<details' . ( $open ? ' open' : '' ) . '><summary>Show list</summary>';
				efya_preview_list( $items );
				echo '</details>';
			}
			echo '</td></tr>';
		};
		$both = function ( $p ) {
			$out = array();
			foreach ( $p['new'] as $n ) {
				$out[] = 'New: ' . $n;
			}
			foreach ( $p['update'] as $n ) {
				$out[] = 'Update: ' . $n;
			}
			return $out;
		};
		$nu   = function ( $p ) {
			return sprintf( '%d new, %d updated', count( $p['new'] ), count( $p['update'] ) );
		};
		if ( $plan['moved'] ) {
			echo '<div class="notice notice-error inline"><p><b>' . esc_html( sprintf( 1 === count( $plan['moved'] ) ? '%d session in this file has the same id as a session in another event on this site.' : '%d sessions in this file have the same id as sessions in another event on this site.', count( $plan['moved'] ) ) ) . '</b> Importing will move them out of that event and into ' . esc_html( $job['slug'] ) . '. To keep both events, give the sessions in this file new ids.</p>';
			efya_preview_list( $plan['moved'] );
			echo '</div>';
		}
		?>
		<p>Nothing has changed yet. This is what <b>Import now</b> will do:</p>
		<table>
			<?php
			$row( 'Event', ( $plan['event']['new'] ? 'Create ' : 'Update ' ) . $plan['event']['name'] . ' (' . $job['slug'] . ')' );
			$row( 'Halls', $nu( $plan['halls'] ), $both( $plan['halls'] ) );
			$row( 'Tracks', $nu( $plan['tracks'] ), $both( $plan['tracks'] ) );
			$row( 'Speakers', $nu( $plan['speakers'] ), $both( $plan['speakers'] ) );
			$row( 'Sessions', $nu( $plan['sessions'] ) . ( $plan['tba'] ? sprintf( '. %d titled "To Be Announced" will be saved as Draft.', $plan['tba'] ) : '' ), $both( $plan['sessions'] ) );
			if ( ! empty( $job['data']['sponsorSections'] ) || ! empty( $job['data']['sponsors'] ) ) {
				$row( 'Sponsor sections', $nu( $plan['sections'] ), $both( $plan['sections'] ) );
				$ndraft = count( array_filter( (array) ( $job['data']['sponsors'] ?? array() ), function ( $p ) { return 'draft' === efya_sponsor_import_status( $p ); } ) );
				$row( 'Sponsors', $nu( $plan['sponsors'] ) . ( $ndraft ? sprintf( '. %d will be saved as Draft (hidden until you publish them)', $ndraft ) : '' ) . '. Sponsors on the site that are not in the file are left as they are.', $both( $plan['sponsors'] ) );
			}
			$row( 'Moved to Draft', empty( $job['data']['sessions'] ) ? 'None. The file has no sessions, so sessions on the site are left as they are.' : ( $plan['to_draft'] ? sprintf( 1 === count( $plan['to_draft'] ) ? '%d session on the site is not in this file and will be hidden (moved to Draft, not deleted).' : '%d sessions on the site are not in this file and will be hidden (moved to Draft, not deleted).', count( $plan['to_draft'] ) ) : 'None. Every published session of this event is in the file.' ), $plan['to_draft'], true );
			$row( 'Photos', $job['sideload'] ? 'Copied into the Media Library' : 'Linked from their URLs' );
			?>
		</table>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'efya_import' ); ?>
			<input type="hidden" name="action" value="efya_import">
			<input type="hidden" name="token" value="<?php echo esc_attr( $token ); ?>">
			<?php submit_button( 'Import now', 'primary', 'submit', false ); ?>
			<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=efya-settings' ) ); ?>">Cancel</a>
		</form>
	</div>
	<?php
}

function efya_term( $tax, $slug, $name ) {
	$t = get_term_by( 'slug', $slug, $tax );
	if ( $t ) {
		return (int) $t->term_id;
	}
	$r = wp_insert_term( $name, $tax, array( 'slug' => $slug ) );
	return is_wp_error( $r ) ? 0 : (int) $r['term_id'];
}

/** Drops fields of the wrong kind (a list where the format has one value), so a single bad field cannot stop an import halfway. */
function efya_import_clean( $d ) {
	$fix = function ( $item ) {
		if ( ! is_array( $item ) ) {
			return $item;
		}
		foreach ( $item as $k => $v ) {
			if ( ! is_array( $v ) ) {
				continue;
			}
			if ( 'speakers' === $k || 'section' === $k ) {
				$item[ $k ] = array_filter( $v, 'is_scalar' );
			} else {
				unset( $item[ $k ] );
			}
		}
		return $item;
	};
	if ( isset( $d['event'] ) ) {
		$d['event'] = $fix( $d['event'] );
	}
	foreach ( array( 'halls', 'tracks', 'speakers', 'sessions', 'sponsorSections', 'sponsors' ) as $k ) {
		if ( isset( $d[ $k ] ) && is_array( $d[ $k ] ) ) {
			$d[ $k ] = array_map( $fix, $d[ $k ] );
		}
	}
	return $d;
}

function efya_import( $d, $slug, $sideload, $draft_tba ) {
	$d     = efya_import_clean( $d );
	$e     = $d['event'] ?? array();
	$only  = empty( $d['sessions'] ); // Speakers-only file.
	$isnew = ! get_term_by( 'slug', $slug, 'efya_event' );
	$eid   = efya_term( 'efya_event', $slug, $e['name'] ?? $slug );
	$map   = array(
		'heading'        => array( 'heading', 'Conference schedule' ),
		'tagline'        => array( 'tagline', '' ),
		'venue'          => array( 'venue', '' ),
		'utc_offset'     => array( 'utcOffset', '+05:30' ),
		'timezone'       => array( 'tz', 'Asia/Kolkata' ),
		'register_url'   => array( 'registerUrl', '' ),
		'register_label' => array( 'registerLabel', 'Get Your Pass' ),
		'logo'           => array( 'logo', '' ),
		'agenda_url'     => array( 'url', '' ),
	);
	foreach ( $map as $k => $v ) {
		// A speakers-only file never blanks the settings of an existing event: only fields it contains are written.
		if ( $only && ! $isnew && ! isset( $e[ $v[0] ] ) ) {
			continue;
		}
		$x = $e[ $v[0] ] ?? $v[1];
		// Web addresses get the same check as on the Events screen.
		update_term_meta( $eid, 'efya_' . $k, in_array( $k, array( 'register_url', 'agenda_url', 'logo' ), true ) ? esc_url_raw( $x ) : sanitize_text_field( $x ) );
	}
	$halls = array();
	foreach ( $d['halls'] ?? array() as $h ) {
		if ( ! is_array( $h ) || empty( $h['id'] ) ) {
			continue;
		}
		$halls[ $h['id'] ] = efya_term( 'efya_hall', sanitize_title( $h['id'] ), empty( $h['name'] ) ? $h['id'] : $h['name'] );
		update_term_meta( $halls[ $h['id'] ], 'efya_color', sanitize_hex_color( $h['color'] ?? '' ) );
		update_term_meta( $halls[ $h['id'] ], 'efya_show_name', empty( $h['showName'] ) ? '' : '1' );
	}
	$tracks = array();
	foreach ( $d['tracks'] ?? array() as $t ) {
		if ( ! is_array( $t ) || empty( $t['id'] ) ) {
			continue;
		}
		$tracks[ $t['id'] ] = efya_term( 'efya_track', sanitize_title( $t['id'] ), empty( $t['name'] ) ? $t['id'] : $t['name'] );
		if ( ! empty( $t['color'] ) ) {
			update_term_meta( $tracks[ $t['id'] ], 'efya_color', sanitize_hex_color( $t['color'] ) );
		}
	}
	if ( $sideload ) {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}
	$spk = array();
	$ns  = 0;
	foreach ( $d['speakers'] ?? array() as $key => $p ) {
		if ( ! is_array( $p ) || '' === trim( (string) ( $p['name'] ?? '' ) ) ) {
			continue;
		}
		$existing = efya_find_speaker( $p['name'] );
		$pid      = $existing ? $existing->ID : wp_insert_post( array( 'post_type' => 'efya_speaker', 'post_status' => 'publish', 'post_title' => sanitize_text_field( $p['name'] ) ) );
		if ( ! $pid || is_wp_error( $pid ) ) {
			continue;
		}
		$ns += $existing ? 0 : 1;
		efya_save_speaker_meta(
			$pid,
			array(
				'designation' => $p['designation'] ?? '',
				'company'     => $p['company'] ?? '',
				'linkedin'    => $p['linkedin'] ?? '',
				'photo_url'   => $p['photo'] ?? '',
				'bio'         => $p['bio'] ?? '',
				'advisory'    => empty( $p['advisory'] ) ? '' : '1',
			)
		);
		if ( isset( $p['order'] ) ) {
			wp_update_post( array( 'ID' => $pid, 'menu_order' => (int) $p['order'] ) );
		}
		wp_set_object_terms( $pid, $eid, 'efya_event', true );
		if ( $sideload && ! empty( $p['photo'] ) && ! has_post_thumbnail( $pid ) ) {
			$att = media_sideload_image( $p['photo'], $pid, $p['name'], 'id' );
			if ( ! is_wp_error( $att ) ) {
				set_post_thumbnail( $pid, $att );
			}
		}
		$spk[ $key ] = $pid;
	}
	$nsess = 0;
	$seen  = array();
	foreach ( (array) ( $d['sessions'] ?? array() ) as $s ) {
		if ( ! is_array( $s ) || empty( $s['id'] ) ) {
			continue;
		}
		$name   = sanitize_title( $s['id'] );
		$found  = efya_find_session( $name, $eid );
		$title  = (string) ( $s['title'] ?? '' );
		$status = ( $draft_tba && false !== stripos( $title, 'to be announced' ) ) ? 'draft' : 'publish';
		$arr    = array( 'post_type' => 'efya_session', 'post_title' => sanitize_text_field( $title ), 'post_name' => $name, 'post_status' => $status );
		if ( $found ) {
			$arr['ID'] = $found->ID;
		}
		$pid = wp_insert_post( $arr );
		if ( ! $pid || is_wp_error( $pid ) ) {
			continue;
		}
		$seen[] = (int) $pid;
		$nsess++;
		$ids = array();
		foreach ( (array) ( $s['speakers'] ?? array() ) as $k ) {
			if ( isset( $spk[ $k ] ) ) {
				$ids[] = $spk[ $k ];
			}
		}
		efya_save_session_meta(
			$pid,
			array(
				'date'      => $s['date'] ?? '',
				'start'     => $s['start'] ?? '',
				'end'       => $s['end'] ?? '',
				'type'      => $s['type'] ?? '',
				'speakers'  => implode( ',', $ids ),
				'moderator' => ( ! empty( $s['moderator'] ) && isset( $spk[ $s['moderator'] ] ) ) ? $spk[ $s['moderator'] ] : 0,
				'abstract'  => $s['abstract'] ?? '',
				'takeaways' => $s['takeaways'] ?? '',
				'note'      => $s['note'] ?? '',
				'price'     => $s['price'] ?? '',
				'link'      => $s['link'] ?? '',
				'link_label' => $s['linkLabel'] ?? '',
			)
		);
		wp_set_object_terms( $pid, $eid, 'efya_event' );
		wp_set_object_terms( $pid, ( ! empty( $s['hall'] ) && isset( $halls[ $s['hall'] ] ) ) ? array( $halls[ $s['hall'] ] ) : array(), 'efya_hall' );
		wp_set_object_terms( $pid, ( ! empty( $s['track'] ) && isset( $tracks[ $s['track'] ] ) ) ? array( $tracks[ $s['track'] ] ) : array(), 'efya_track' );
	}
	// Sessions of this event that are no longer in the file (cancelled or replaced) are moved to Draft, never deleted.
	$old = $only ? array() : efya_import_leftovers( $eid, $seen );
	foreach ( $old as $oid ) {
		wp_update_post( array( 'ID' => $oid, 'post_status' => 'draft' ) );
	}
	list( $nsp, $nspnew ) = efya_import_sponsors( $d, $eid, $sideload );
	efya_bust_cache();
	return sprintf( 'Imported %d sessions and %d speakers (%d new). %d old sessions not in the file were moved to Draft.', $nsess, count( $spk ), $ns, count( $old ) )
		. ( $nsp ? sprintf( ' Imported %d sponsors (%d new): use [efy_sponsors event="%s"].', $nsp, $nspnew, $slug ) : '' )
		. sprintf( ' Use the shortcode [efy_agenda event="%s"].', $slug );
}

/** Published sessions of the event that are not in $seen (these get moved to Draft). */
function efya_import_leftovers( $eid, $seen ) {
	if ( ! $eid ) {
		return array();
	}
	return get_posts(
		array(
			'post_type'   => 'efya_session',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
			'exclude'     => $seen, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude
			'tax_query'   => array( array( 'taxonomy' => 'efya_event', 'field' => 'term_id', 'terms' => $eid ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
}

/** "Shortcodes for this site" panel at the top of Settings & Import. */
function efya_shortcode_help( $events ) {
	$slugs = ( ! is_wp_error( $events ) && $events ) ? wp_list_pluck( $events, 'name', 'slug' ) : array();
	$rows  = array(
		array( 'Schedule', 'Put on the schedule page (for example /schedule/). Use an Elementor Shortcode widget.', '[efy_agenda event="%s" hero="no"]' ),
		array( 'Advisory Council', 'Homepage, above the speakers. Shows speakers ticked "Member of the Advisory Council".', '[efy_advisors event="%s" title="Advisory Council"]' ),
		array( 'Speakers', 'Homepage. Every speaker in a published session; tapping one opens their profile and sessions on the schedule page.', '[efy_speakers event="%s" title="FEATURED SPEAKERS"]' ),
		array( 'Sponsors', 'Homepage, Sponsors & Exhibitors block. Logos by section (Platinum Sponsor, Exhibitors, Media Partners ...), set up under Sponsor sections and Sponsors & Exhibitors.', '[efy_sponsors event="%s"]' ),
	);
	?>
	<style>
		.efya-help-box{background:#fff;border:1px solid #c3c4c7;border-left:4px solid #d7141b;padding:16px 20px;margin:16px 0 24px;max-width:1000px}
		.efya-help-box h2{margin-top:0}
		.efya-help-box table{border-collapse:collapse;width:100%;margin:8px 0 12px}
		.efya-help-box td{padding:8px 10px;border-top:1px solid #f0f0f1;vertical-align:top}
		.efya-help-box td:first-child{font-weight:600;white-space:nowrap;width:130px}
		.efya-help-box code{display:inline-block;padding:4px 6px;font-size:13px;user-select:all}
		.efya-help-box ol{margin-left:18px}
	</style>
	<div class="efya-help-box">
		<h2>Shortcodes for this site</h2>
		<?php if ( ! $slugs ) : ?>
			<p><b>No event yet.</b> Create one under <a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=efya_event&post_type=efya_session' ) ); ?>">EFY Event Management &rsaquo; Events</a> or import a JSON file below. The shortcodes will then appear here, ready to copy.</p>
		<?php endif; ?>
		<?php foreach ( $slugs as $slug => $name ) : ?>
			<p><?php echo count( $slugs ) > 1 ? '<b>' . esc_html( $name ) . '</b> ' : ''; ?>Click a shortcode to select it, then copy and paste it into the page.</p>
			<table>
				<?php foreach ( $rows as $r ) : ?>
					<tr><td><?php echo esc_html( $r[0] ); ?></td><td><code><?php echo esc_html( sprintf( $r[2], $slug ) ); ?></code><br><span class="description"><?php echo esc_html( $r[1] ); ?></span></td></tr>
				<?php endforeach; ?>
			</table>
		<?php endforeach; ?>
		<details>
			<summary><b>Setting up a new site</b></summary>
			<ol>
				<li>Install the plugin zip from GitHub (EFYBangalore/efy-agenda) once. After that it updates itself: on the Plugins page click "Enable auto-updates" next to EFY Event Management.</li>
				<li>Import the event's JSON file below, or create the event under EFY Event Management &rsaquo; Events and add Halls, Tracks, Speakers and Sessions by hand.</li>
				<li>Open the event under EFY Event Management &rsaquo; Events and set <b>Agenda page URL</b> to the schedule page's address. Speaker cards and share links use it.</li>
				<li>Paste the shortcodes above into the pages, then purge the page cache.</li>
			</ol>
			<p>Options: <code>hero="yes"</code> adds a black header with the logo to the schedule; <code>columns="5"</code> and <code>shape="square"</code> change the speaker blocks; <code>layout="frame"</code> shows speakers and advisors in the framed homepage style; <code>linkedin="no"</code> hides LinkedIn buttons; <code>include="all"</code> adds speakers ticked for the event who have no session; <code>order="name"</code> or <code>order="manual"</code> (each speaker's Order box) changes the order. Full details are under EFY Event Management &rsaquo; How to use.</p>
		</details>
	</div>
	<?php
}
