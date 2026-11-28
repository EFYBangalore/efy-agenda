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
	$msg = isset( $_GET['efya_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['efya_msg'] ) ) : '';
	// phpcs:enable
	$events = get_terms( array( 'taxonomy' => 'efya_event', 'hide_empty' => false ) );
	?>
	<div class="wrap">
		<h1>EFY Agenda: settings &amp; import</h1>
		<?php if ( $msg ) : ?><div class="notice notice-success"><p><?php echo esc_html( $msg ); ?></p></div><?php endif; ?>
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
		<p>Creates or updates the event, halls, tracks, speakers and sessions. Existing items are matched by speaker name and session slug, so importing twice does not duplicate.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<?php wp_nonce_field( 'efya_import' ); ?>
			<input type="hidden" name="action" value="efya_import">
			<table class="form-table">
				<tr><th>JSON file</th><td><input type="file" name="file" accept=".json,application/json" required> <span class="description">An event file, for example one exported from another site with Export below.</span></td></tr>
				<tr><th>Event slug</th><td><input type="text" name="slug" value="" placeholder="gujarat-2026" required> <span class="description">Used in the shortcode.</span></td></tr>
				<tr><th>Photos</th><td><label><input type="checkbox" name="sideload" value="1"> Copy speaker photos into the Media Library (slower; otherwise photo URLs are linked)</label></td></tr>
				<tr><th>Status</th><td><label><input type="checkbox" name="draft_tba" value="1"> Import sessions titled "To Be Announced" as Draft (leave unticked to show them)</label></td></tr>
			</table>
			<?php submit_button( 'Import', 'primary' ); ?>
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
	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=efy-agenda-' . $slug . '.json' );
	echo wp_json_encode( $d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	exit;
}

add_action( 'admin_post_efya_import', 'efya_handle_import' );
function efya_handle_import() {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'efya_import' ) ) {
		wp_die( 'Not allowed' );
	}
	if ( empty( $_FILES['file']['tmp_name'] ) ) {
		wp_die( 'No file uploaded.' );
	}
	$raw = file_get_contents( $_FILES['file']['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions,WordPress.Security.ValidatedSanitizedInput
	$d = json_decode( (string) $raw, true );
	if ( ! is_array( $d ) || empty( $d['sessions'] ) ) {
		wp_die( 'That file is not a valid EFY Agenda JSON.' );
	}
	$slug = sanitize_title( wp_unslash( $_POST['slug'] ?? '' ) );
	$res  = efya_import( $d, $slug ? $slug : 'event', ! empty( $_POST['sideload'] ), ! empty( $_POST['draft_tba'] ) );
	wp_safe_redirect( admin_url( 'admin.php?page=efya-settings&efya_msg=' . rawurlencode( $res ) ) );
	exit;
}

function efya_term( $tax, $slug, $name ) {
	$t = get_term_by( 'slug', $slug, $tax );
	if ( $t ) {
		return (int) $t->term_id;
	}
	$r = wp_insert_term( $name, $tax, array( 'slug' => $slug ) );
	return is_wp_error( $r ) ? 0 : (int) $r['term_id'];
}

function efya_import( $d, $slug, $sideload, $draft_tba ) {
	$e   = $d['event'] ?? array();
	$eid = efya_term( 'efya_event', $slug, $e['name'] ?? $slug );
	$map = array(
		'heading'        => $e['heading'] ?? 'Conference schedule',
		'tagline'        => $e['tagline'] ?? '',
		'venue'          => $e['venue'] ?? '',
		'utc_offset'     => $e['utcOffset'] ?? '+05:30',
		'timezone'       => $e['tz'] ?? 'Asia/Kolkata',
		'register_url'   => $e['registerUrl'] ?? '',
		'register_label' => $e['registerLabel'] ?? 'Get Your Pass',
		'logo'           => $e['logo'] ?? '',
		'agenda_url'     => $e['url'] ?? '',
	);
	foreach ( $map as $k => $v ) {
		update_term_meta( $eid, 'efya_' . $k, sanitize_text_field( $v ) );
	}
	$halls = array();
	foreach ( $d['halls'] ?? array() as $h ) {
		$halls[ $h['id'] ] = efya_term( 'efya_hall', sanitize_title( $h['id'] ), $h['name'] );
		update_term_meta( $halls[ $h['id'] ], 'efya_color', sanitize_hex_color( $h['color'] ?? '' ) );
		update_term_meta( $halls[ $h['id'] ], 'efya_show_name', empty( $h['showName'] ) ? '' : '1' );
	}
	$tracks = array();
	foreach ( $d['tracks'] ?? array() as $t ) {
		$tracks[ $t['id'] ] = efya_term( 'efya_track', sanitize_title( $t['id'] ), $t['name'] );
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
		$existing = get_posts( array( 'post_type' => 'efya_speaker', 'title' => $p['name'], 'post_status' => 'any', 'numberposts' => 1 ) );
		$pid      = $existing ? $existing[0]->ID : wp_insert_post( array( 'post_type' => 'efya_speaker', 'post_status' => 'publish', 'post_title' => sanitize_text_field( $p['name'] ) ) );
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
	foreach ( $d['sessions'] as $s ) {
		$name  = sanitize_title( $s['id'] );
		$found = get_posts(
			array(
				'post_type'   => 'efya_session',
				'name'        => $name,
				'post_status' => 'any',
				'numberposts' => 1,
				'tax_query'   => array( array( 'taxonomy' => 'efya_event', 'field' => 'term_id', 'terms' => $eid ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		$status = ( $draft_tba && false !== stripos( $s['title'], 'to be announced' ) ) ? 'draft' : 'publish';
		$arr    = array( 'post_type' => 'efya_session', 'post_title' => sanitize_text_field( $s['title'] ), 'post_name' => $name, 'post_status' => $status );
		if ( $found ) {
			$arr['ID'] = $found[0]->ID;
		}
		$pid = wp_insert_post( $arr );
		if ( ! $pid || is_wp_error( $pid ) ) {
			continue;
		}
		$seen[] = (int) $pid;
		$nsess++;
		$ids = array();
		foreach ( $s['speakers'] ?? array() as $k ) {
			if ( isset( $spk[ $k ] ) ) {
				$ids[] = $spk[ $k ];
			}
		}
		efya_save_session_meta(
			$pid,
			array(
				'date'      => $s['date'],
				'start'     => $s['start'],
				'end'       => $s['end'],
				'type'      => $s['type'],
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
	$old = get_posts(
		array(
			'post_type'   => 'efya_session',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
			'exclude'     => $seen, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude
			'tax_query'   => array( array( 'taxonomy' => 'efya_event', 'field' => 'term_id', 'terms' => $eid ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	foreach ( $old as $oid ) {
		wp_update_post( array( 'ID' => $oid, 'post_status' => 'draft' ) );
	}
	efya_bust_cache();
	return sprintf( 'Imported %d sessions and %d speakers (%d new). %d old sessions not in the file were moved to Draft. Use the shortcode [efy_agenda event="%s"].', $nsess, count( $spk ), $ns, count( $old ), $slug );
}

/** "Shortcodes for this site" panel at the top of Settings & Import. */
function efya_shortcode_help( $events ) {
	$slugs = ( ! is_wp_error( $events ) && $events ) ? wp_list_pluck( $events, 'name', 'slug' ) : array();
	$rows  = array(
		array( 'Schedule', 'Put on the schedule page (for example /schedule/). Use an Elementor Shortcode widget.', '[efy_agenda event="%s" hero="no"]' ),
		array( 'Advisory Council', 'Homepage, above the speakers. Shows speakers ticked "Member of the Advisory Council".', '[efy_advisors event="%s" title="Advisory Council"]' ),
		array( 'Speakers', 'Homepage. Every speaker in a published session; tapping one opens their session on the schedule page.', '[efy_speakers event="%s" title="FEATURED SPEAKERS"]' ),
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
			<p><b>No event yet.</b> Create one under <a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=efya_event&post_type=efya_session' ) ); ?>">EFY Agenda &rsaquo; Events</a> or import a JSON file below. The shortcodes will then appear here, ready to copy.</p>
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
				<li>Install the plugin zip from GitHub (EFYBangalore/efy-agenda) once. After that it updates itself: on the Plugins page click "Enable auto-updates" next to EFY Agenda.</li>
				<li>Import the event's JSON file below, or create the event under EFY Agenda &rsaquo; Events and add Halls, Tracks, Speakers and Sessions by hand.</li>
				<li>Open the event under EFY Agenda &rsaquo; Events and set <b>Agenda page URL</b> to the schedule page's address. Speaker cards and share links use it.</li>
				<li>Paste the shortcodes above into the pages, then purge the page cache.</li>
			</ol>
			<p>Options: <code>hero="yes"</code> adds a black header with the logo to the schedule; <code>columns="5"</code> and <code>shape="square"</code> change the speaker blocks; <code>linkedin="no"</code> hides LinkedIn buttons; <code>include="all"</code> adds speakers ticked for the event who have no session; <code>order="name"</code> or <code>order="manual"</code> (each speaker's Order box) changes the order. Full details are under EFY Agenda &rsaquo; How to use.</p>
		</details>
	</div>
	<?php
}
