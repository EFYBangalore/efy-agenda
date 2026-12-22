<?php
/**
 * Admin UI: menu, meta boxes, term fields, list columns.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Menu ---------- */
add_action( 'admin_menu', 'efya_admin_menu' );
function efya_admin_menu() {
	add_menu_page( 'EFY Event Management', 'EFY Event Management', 'edit_posts', 'efya', 'efya_page_help', 'dashicons-calendar-alt', 26 );
	add_submenu_page( 'efya', 'Events', 'Events', 'manage_categories', 'edit-tags.php?taxonomy=efya_event&post_type=efya_session' );
	add_submenu_page( 'efya', 'Halls', 'Halls', 'manage_categories', 'edit-tags.php?taxonomy=efya_hall&post_type=efya_session' );
	add_submenu_page( 'efya', 'Tracks', 'Tracks', 'manage_categories', 'edit-tags.php?taxonomy=efya_track&post_type=efya_session' );
	add_submenu_page( 'efya', 'Sponsor sections', 'Sponsor sections', 'manage_categories', 'edit-tags.php?taxonomy=efya_sponsor_section&post_type=efya_sponsor' );
	add_submenu_page( 'efya', 'Settings & Import', 'Settings & Import', 'manage_options', 'efya-settings', 'efya_page_settings' );
}

// Keep the EFY Event Management menu open on taxonomy screens.
add_filter(
	'parent_file',
	function ( $parent ) {
		global $current_screen;
		if ( $current_screen && in_array( $current_screen->taxonomy, array( 'efya_event', 'efya_hall', 'efya_track', 'efya_sponsor_section' ), true ) ) {
			return 'efya';
		}
		return $parent;
	}
);

function efya_page_help() {
	?>
	<div class="wrap">
		<h1>EFY Event Management: how to use</h1>
		<ol style="font-size:14px;line-height:1.8;max-width:760px">
			<li><b>Events:</b> create one per expo (for example <code>gujarat-2026</code>) and fill in venue, registration link and agenda page URL.</li>
			<li><b>Halls</b> and <b>Tracks:</b> add each hall (with its colour) and each conference track.</li>
			<li><b>Speakers:</b> add name, designation, company, photo (Speaker photo box) and bio. Tick the event.</li>
			<li><b>Sessions:</b> add title, date, start and end time, type, then pick speakers in order. For panels, pick the chair as Moderator. Tick event, hall and track. Use type <i>Break</i> for lunch (leave hall empty to show it in all halls).</li>
			<li>Only <b>Published</b> sessions appear. Keep unconfirmed sessions as <b>Draft</b>.</li>
			<li>Place the schedule on any page with the shortcode <code>[efy_agenda event="gujarat-2026"]</code>. In Elementor, use the Shortcode widget.</li>
		</ol>
		<p>Shortcode options: <code>hero="no"</code> hides the black header with logo (use it when the page already has the site header and a title), <code>heading="..."</code> overrides the heading.</p>
		<h2>Speaker grid</h2>
		<p><code>[efy_speakers event="gujarat-2026" title="Featured speakers"]</code> shows every speaker in the event's published sessions, with photo, name, designation and company. It updates whenever sessions or speakers change. Clicking a speaker opens their session on the agenda page (set the event's Agenda page URL).</p>
		<p>Options: <code>include="all"</code> also shows speakers ticked for the event who have no session (delegates, advisors); <code>order="agenda"</code> (default, by first session), <code>order="name"</code> or <code>order="manual"</code> (the Order box on each speaker, lowest first); <code>columns="6"</code>; <code>shape="square"</code> for square photos; <code>layout="frame"</code> for the 2027 homepage look (left-aligned heading with the castle icon, square photo in a black frame with an offset red or blue outline, name and role below, LinkedIn icon under the outline's corner; it uses the homepage fonts Space Grotesk and Inter when "Load fonts" is ticked under Settings &amp; Import, add <code>font="theme"</code> to use the site's fonts instead); <code>link="no"</code> to turn off links; <code>hint="..."</code> changes the line under the heading ("Tap a speaker to see their profile and where to meet them."), <code>hint=""</code> hides it.</p>
		<h2>Advisory Council</h2>
		<p><code>[efy_advisors event="gujarat-2026" title="Advisory Council"]</code> shows speakers ticked "Member of the Advisory Council" and ticked for the event, ordered by their Order box. LinkedIn buttons show here (add <code>linkedin="no"</code> to hide). It takes the same <code>columns</code>, <code>shape</code> and <code>layout="frame"</code> options as the speaker grid. Add <code>linkedin="no"</code> to either block to hide the buttons. Each card opens the advisor profile on the agenda page. The line under the heading ("Tap a name to see their profile.") can be changed with <code>hint="..."</code> or hidden with <code>hint=""</code>.</p>
		<h2>Sponsors &amp; exhibitors</h2>
		<p><code>[efy_sponsors event="pune-2027"]</code> shows the event's sponsor and exhibitor logos, section by section, as in the "Sponsors &amp; Exhibitors" block of the 2027 homepages.</p>
		<ol style="font-size:14px;line-height:1.8;max-width:760px">
			<li><b>Sponsor sections:</b> one per tier, for example Platinum Sponsor, Registration Partner, Exhibitors, Media Partners. Pick a style: <i>Box with label</i> (a bordered box per logo with the section name on a coloured label) or <i>Logo grid</i> (a heading and equal tiles, short last row centred). <b>Logo width</b> sets the size, so tiers can differ: a box at 400 px for Platinum, 280 px (30% smaller) for Registration Partner; tiles at 150 px for Exhibitors and Media Partners. <b>Position</b> sets the order. A grid section can show a "To be announced" box while it has no logos.</li>
			<li><b>Sponsors &amp; Exhibitors:</b> add one per company: name as the title, Logo URL (or the Logo box in the sidebar) and website. Tick the event and the section(s). The Order box sets the position within a section.</li>
		</ol>
		<p>Options: <code>title="Sponsors &amp; Exhibitors of 2027"</code> adds the homepage-style heading with the castle icon (leave it out when the page already has the heading); <code>section="platinum-sponsor,registration-partner"</code> shows only those sections, in that order; <code>empty="no"</code> hides the "To be announced" boxes; <code>font="theme"</code> uses the site's fonts instead of Space Grotesk and Inter.</p>
		<p>Test live mode before the event by adding <code>?efya_now=2026-12-04T12:05</code> to the page URL (logged-in editors only).</p>
	</div>
	<?php
}

/* ---------- Meta boxes ---------- */
add_action( 'add_meta_boxes', 'efya_meta_boxes' );
function efya_meta_boxes() {
	add_meta_box( 'efya_session_box', 'Session details', 'efya_session_box', 'efya_session', 'normal', 'high' );
	add_meta_box( 'efya_speaker_box', 'Speaker details', 'efya_speaker_box', 'efya_speaker', 'normal', 'high' );
}

function efya_m( $id, $k ) {
	return get_post_meta( $id, '_efya_' . $k, true );
}

function efya_session_box( $post ) {
	wp_nonce_field( 'efya_save', 'efya_nonce' );
	$type     = efya_m( $post->ID, 'type' ) ? efya_m( $post->ID, 'type' ) : 'talk';
	$speakers = array_filter( array_map( 'intval', explode( ',', (string) efya_m( $post->ID, 'speakers' ) ) ) );
	$mod      = (int) efya_m( $post->ID, 'moderator' );
	$all      = get_posts(
		array(
			'post_type'   => 'efya_speaker',
			'numberposts' => -1,
			'orderby'     => 'title',
			'order'       => 'ASC',
			'post_status' => array( 'publish', 'draft' ),
		)
	);
	$names    = array();
	foreach ( $all as $sp ) {
		$co                 = efya_m( $sp->ID, 'company' );
		$names[ $sp->ID ] = $sp->post_title . ( $co ? ' (' . $co . ')' : '' );
	}
	?>
	<style>
		.efya-f{display:grid;grid-template-columns:160px minmax(0,1fr);gap:10px 16px;align-items:start;max-width:900px}
		.efya-f label{font-weight:600;padding-top:6px}
		.efya-f textarea{width:100%}
		.efya-pick li{display:flex;gap:6px;align-items:center;background:#f6f7f7;border:1px solid #dcdcde;border-radius:4px;padding:4px 8px;margin:0 0 4px}
		.efya-pick li span{flex:1}
		.efya-help{color:#646970;font-size:12px;margin:4px 0 0}
	</style>
	<div class="efya-f">
		<label for="efya_date">Date</label>
		<input type="date" id="efya_date" name="efya[date]" value="<?php echo esc_attr( efya_m( $post->ID, 'date' ) ); ?>" required>
		<label for="efya_start">Time</label>
		<div><input type="time" id="efya_start" name="efya[start]" value="<?php echo esc_attr( efya_m( $post->ID, 'start' ) ); ?>" required> to
			<input type="time" name="efya[end]" value="<?php echo esc_attr( efya_m( $post->ID, 'end' ) ); ?>" required>
			<p class="efya-help">Event local time (IST).</p></div>
		<label for="efya_type">Type</label>
		<select id="efya_type" name="efya[type]">
			<?php foreach ( efya_session_types() as $k => $v ) : ?>
				<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $type, $k ); ?>><?php echo esc_html( $v ); ?></option>
			<?php endforeach; ?>
		</select>
		<label>Speakers</label>
		<div class="efya-pick">
			<ul id="efya-picked">
				<?php foreach ( $speakers as $sid ) : if ( ! isset( $names[ $sid ] ) ) { continue; } ?>
					<li data-id="<?php echo (int) $sid; ?>"><span><?php echo esc_html( $names[ $sid ] ); ?></span><button type="button" class="button-link efya-up" aria-label="Move up">&uarr;</button><button type="button" class="button-link efya-rm" aria-label="Remove">Remove</button></li>
				<?php endforeach; ?>
			</ul>
			<select id="efya-add" style="max-width:100%">
				<option value="">+ Add a speaker…</option>
				<?php foreach ( $names as $sid => $n ) : ?>
					<option value="<?php echo (int) $sid; ?>"><?php echo esc_html( $n ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="hidden" name="efya[speakers]" id="efya-speakers" value="<?php echo esc_attr( implode( ',', $speakers ) ); ?>">
			<p class="efya-help">Order matters: speakers show in this order. Speaker missing? <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=efya_speaker' ) ); ?>" target="_blank">Add a speaker</a>, then reload this page.</p>
		</div>
		<label for="efya_mod">Moderator / Chair</label>
		<div><select id="efya_mod" name="efya[moderator]">
			<option value="0">None</option>
			<?php foreach ( $names as $sid => $n ) : ?>
				<option value="<?php echo (int) $sid; ?>" <?php selected( $mod, $sid ); ?>><?php echo esc_html( $n ); ?></option>
			<?php endforeach; ?>
		</select><p class="efya-help">For panels. The chair is shown first with a "Chair" label. Do not add them again under Speakers.</p></div>
		<label for="efya_abs">Abstract</label>
		<textarea id="efya_abs" name="efya[abstract]" rows="5"><?php echo esc_textarea( efya_m( $post->ID, 'abstract' ) ); ?></textarea>
		<label for="efya_tk">Key takeaways</label>
		<div><textarea id="efya_tk" name="efya[takeaways]" rows="5"><?php echo esc_textarea( efya_m( $post->ID, 'takeaways' ) ); ?></textarea><p class="efya-help">One takeaway per line. Shown as a bullet list.</p></div>
		<label for="efya_price">Price tag</label>
		<div><input type="text" id="efya_price" name="efya[price]" value="<?php echo esc_attr( efya_m( $post->ID, 'price' ) ); ?>" placeholder="Rs. 2,499 or Free"><p class="efya-help">Optional. Shown as a black tag, for paid workshops.</p></div>
		<label for="efya_link">Button</label>
		<div><input type="url" id="efya_link" name="efya[link]" value="<?php echo esc_attr( efya_m( $post->ID, 'link' ) ); ?>" placeholder="https://" style="width:60%"> <input type="text" name="efya[link_label]" value="<?php echo esc_attr( efya_m( $post->ID, 'link_label' ) ); ?>" placeholder="Book workshop"><p class="efya-help">Optional. A red button in the session details, for example a workshop booking page.</p></div>
		<label for="efya_note">Attendee note</label>
		<div><textarea id="efya_note" name="efya[note]" rows="2"><?php echo esc_textarea( efya_m( $post->ID, 'note' ) ); ?></textarea><p class="efya-help">Optional highlighted note, for example "Bring a charged laptop".</p></div>
	</div>
	<script>
	(function(){
		var ul=document.getElementById('efya-picked'),sel=document.getElementById('efya-add'),inp=document.getElementById('efya-speakers');
		function sync(){inp.value=[].map.call(ul.children,function(li){return li.dataset.id;}).join(',');}
		sel.addEventListener('change',function(){
			if(!sel.value||ul.querySelector('[data-id="'+sel.value+'"]')){sel.value='';return;}
			var li=document.createElement('li');li.dataset.id=sel.value;
			li.innerHTML='<span></span><button type="button" class="button-link efya-up" aria-label="Move up">&uarr;</button><button type="button" class="button-link efya-rm">Remove</button>';
			li.firstChild.textContent=sel.options[sel.selectedIndex].text;ul.appendChild(li);sel.value='';sync();
		});
		ul.addEventListener('click',function(e){var li=e.target.closest('li');if(!li)return;
			if(e.target.classList.contains('efya-rm'))li.remove();
			if(e.target.classList.contains('efya-up')&&li.previousElementSibling)ul.insertBefore(li,li.previousElementSibling);
			sync();});
	})();
	</script>
	<?php
}

function efya_speaker_box( $post ) {
	wp_nonce_field( 'efya_save', 'efya_nonce' );
	?>
	<style>.efya-f{display:grid;grid-template-columns:160px minmax(0,1fr);gap:10px 16px;max-width:900px}.efya-f label{font-weight:600;padding-top:6px}.efya-f input[type=text],.efya-f input[type=url],.efya-f textarea{width:100%}.efya-help{color:#646970;font-size:12px;margin:4px 0 0}</style>
	<div class="efya-f">
		<label for="efya_des">Designation</label>
		<input type="text" id="efya_des" name="efya[designation]" value="<?php echo esc_attr( efya_m( $post->ID, 'designation' ) ); ?>">
		<label for="efya_co">Company</label>
		<input type="text" id="efya_co" name="efya[company]" value="<?php echo esc_attr( efya_m( $post->ID, 'company' ) ); ?>">
		<label for="efya_li">LinkedIn URL</label>
		<input type="url" id="efya_li" name="efya[linkedin]" value="<?php echo esc_attr( efya_m( $post->ID, 'linkedin' ) ); ?>">
		<label for="efya_ph">Photo URL</label>
		<div><input type="url" id="efya_ph" name="efya[photo_url]" value="<?php echo esc_attr( efya_m( $post->ID, 'photo_url' ) ); ?>"><p class="efya-help">Only if you do not set a Speaker photo in the sidebar. The sidebar photo wins. No photo? An initials avatar is shown.</p></div>
		<label for="efya_adv">Advisory Council</label>
		<div><label><input type="checkbox" id="efya_adv" name="efya[advisory]" value="1" <?php checked( efya_m( $post->ID, 'advisory' ), '1' ); ?>> Member of the Advisory Council</label><p class="efya-help">Shown in the [efy_advisors] block. Tick the event in the sidebar too. Use the Order box (Page Attributes) to set their position, lowest first.</p></div>
		<label for="efya_bio">Bio</label>
		<textarea id="efya_bio" name="efya[bio]" rows="10"><?php echo esc_textarea( efya_m( $post->ID, 'bio' ) ); ?></textarea>
	</div>
	<?php
}

add_action( 'save_post', 'efya_save_post', 10, 2 );
function efya_save_post( $post_id, $post ) {
	if ( ! in_array( $post->post_type, array( 'efya_session', 'efya_speaker', 'efya_sponsor' ), true ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! isset( $_POST['efya_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['efya_nonce'] ) ), 'efya_save' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) || empty( $_POST['efya'] ) || ! is_array( $_POST['efya'] ) ) {
		return;
	}
	$in = wp_unslash( $_POST['efya'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field below.
	if ( 'efya_session' === $post->post_type ) {
		efya_save_session_meta( $post_id, $in );
	} elseif ( 'efya_sponsor' === $post->post_type ) {
		efya_save_sponsor_meta( $post_id, $in );
	} else {
		efya_save_speaker_meta( $post_id, $in );
	}
	efya_bust_cache();
}

function efya_clean_time( $t ) {
	return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $t ) ? $t : '';
}

function efya_save_session_meta( $id, $in ) {
	$date  = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $in['date'] ?? '' ) ) ? $in['date'] : '';
	$start = efya_clean_time( $in['start'] ?? '' );
	$type  = isset( efya_session_types()[ $in['type'] ?? '' ] ) ? $in['type'] : 'talk';
	$spk   = implode( ',', array_filter( array_map( 'absint', explode( ',', (string) ( $in['speakers'] ?? '' ) ) ) ) );
	update_post_meta( $id, '_efya_date', $date );
	update_post_meta( $id, '_efya_start', $start );
	update_post_meta( $id, '_efya_end', efya_clean_time( $in['end'] ?? '' ) );
	update_post_meta( $id, '_efya_sort', $date . ' ' . $start );
	update_post_meta( $id, '_efya_type', $type );
	update_post_meta( $id, '_efya_speakers', $spk );
	update_post_meta( $id, '_efya_moderator', absint( $in['moderator'] ?? 0 ) );
	update_post_meta( $id, '_efya_price', sanitize_text_field( $in['price'] ?? '' ) );
	update_post_meta( $id, '_efya_link', esc_url_raw( $in['link'] ?? '' ) );
	update_post_meta( $id, '_efya_link_label', sanitize_text_field( $in['link_label'] ?? '' ) );
	foreach ( array( 'abstract', 'takeaways', 'note' ) as $k ) {
		update_post_meta( $id, '_efya_' . $k, sanitize_textarea_field( $in[ $k ] ?? '' ) );
	}
}

function efya_save_speaker_meta( $id, $in ) {
	update_post_meta( $id, '_efya_designation', sanitize_text_field( $in['designation'] ?? '' ) );
	update_post_meta( $id, '_efya_company', sanitize_text_field( $in['company'] ?? '' ) );
	update_post_meta( $id, '_efya_linkedin', esc_url_raw( $in['linkedin'] ?? '' ) );
	update_post_meta( $id, '_efya_photo_url', esc_url_raw( $in['photo_url'] ?? '' ) );
	update_post_meta( $id, '_efya_bio', sanitize_textarea_field( $in['bio'] ?? '' ) );
	update_post_meta( $id, '_efya_advisory', empty( $in['advisory'] ) ? '' : '1' );
}

/* ---------- Cache busting ---------- */
function efya_bust_cache() {
	update_option( 'efya_cache_ver', (string) microtime( true ), false );
}
function efya_is_ours_post( $post ) {
	$post = get_post( $post );
	return $post && in_array( $post->post_type, array( 'efya_session', 'efya_speaker', 'efya_sponsor' ), true );
}
add_action( 'deleted_post', function ( $id, $post = null ) { if ( $post && efya_is_ours_post( $post ) ) { efya_bust_cache(); } }, 10, 2 );
add_action( 'trashed_post', function ( $id ) { if ( efya_is_ours_post( $id ) ) { efya_bust_cache(); } } );
add_action( 'untrashed_post', function ( $id ) { if ( efya_is_ours_post( $id ) ) { efya_bust_cache(); } } );
add_action( 'transition_post_status', function ( $new, $old, $post ) { if ( $new !== $old && efya_is_ours_post( $post ) ) { efya_bust_cache(); } }, 10, 3 );
foreach ( array( 'edited_term', 'created_term', 'delete_term' ) as $efya_hook ) {
	add_action( $efya_hook, function ( $term_id, $tt_id, $tax ) { if ( 0 === strpos( (string) $tax, 'efya_' ) ) { efya_bust_cache(); } }, 20, 3 );
}
add_action( 'set_object_terms', function ( $object_id, $terms, $tt_ids, $tax ) { if ( 0 === strpos( (string) $tax, 'efya_' ) ) { efya_bust_cache(); } }, 10, 4 );
add_action( 'set_post_thumbnail', function ( $id ) { if ( efya_is_ours_post( $id ) ) { efya_bust_cache(); } } );
add_action( 'deleted_post_meta', function ( $mids, $id, $key ) { if ( '_thumbnail_id' === $key && efya_is_ours_post( $id ) ) { efya_bust_cache(); } }, 10, 3 );

/* ---------- Term meta: event fields, hall colour ---------- */
add_action( 'efya_event_add_form_fields', function () { efya_event_term_fields( null ); } );
add_action( 'efya_event_edit_form_fields', 'efya_event_term_fields' );
function efya_event_term_fields( $term ) {
	foreach ( efya_event_fields() as $k => $f ) {
		$v = $term ? get_term_meta( $term->term_id, 'efya_' . $k, true ) : $f[1];
		if ( $term ) {
			echo '<tr class="form-field"><th><label for="efya_' . esc_attr( $k ) . '">' . esc_html( $f[0] ) . '</label></th><td><input type="text" id="efya_' . esc_attr( $k ) . '" name="efya_term[' . esc_attr( $k ) . ']" value="' . esc_attr( $v ) . '"></td></tr>';
		} else {
			echo '<div class="form-field"><label for="efya_' . esc_attr( $k ) . '">' . esc_html( $f[0] ) . '</label><input type="text" id="efya_' . esc_attr( $k ) . '" name="efya_term[' . esc_attr( $k ) . ']" value="' . esc_attr( $v ) . '"></div>';
		}
	}
	wp_nonce_field( 'efya_term', 'efya_term_nonce' );
}
add_action( 'efya_hall_add_form_fields', function () { efya_hall_term_fields( null ); } );
add_action( 'efya_hall_edit_form_fields', 'efya_hall_term_fields' );
function efya_hall_term_fields( $term ) {
	$v = $term ? get_term_meta( $term->term_id, 'efya_color', true ) : '#000000';
	$i = '<input type="color" name="efya_term[color]" value="' . esc_attr( $v ? $v : '#000000' ) . '">';
	if ( current_filter() === 'efya_hall_add_form_fields' || current_filter() === 'efya_hall_edit_form_fields' ) {
		$sn = $term ? get_term_meta( $term->term_id, 'efya_show_name', true ) : '';
		$i .= '<p><label><input type="checkbox" name="efya_term[show_name]" value="1" ' . checked( $sn, '1', false ) . '> Show this hall\'s name on the schedule instead of the track name (for example, Workshop Hall)</label></p>';
	}
	if ( $term ) {
		echo '<tr class="form-field"><th>Colour</th><td>' . $i . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	} else {
		echo '<div class="form-field"><label>Colour</label>' . $i . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	wp_nonce_field( 'efya_term', 'efya_term_nonce' );
}
add_action( 'efya_track_add_form_fields', function () { efya_hall_term_fields( null ); } );
add_action( 'efya_track_edit_form_fields', 'efya_hall_term_fields' );
add_action( 'created_term', 'efya_save_term', 10, 3 );
add_action( 'edited_term', 'efya_save_term', 10, 3 );
function efya_save_term( $term_id, $tt_id, $taxonomy ) {
	if ( ! in_array( $taxonomy, array( 'efya_event', 'efya_hall', 'efya_track' ), true ) || empty( $_POST['efya_term'] ) ) {
		return;
	}
	if ( ! isset( $_POST['efya_term_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['efya_term_nonce'] ) ), 'efya_term' ) || ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	$in = wp_unslash( $_POST['efya_term'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( 'efya_hall' === $taxonomy || 'efya_track' === $taxonomy ) {
		update_term_meta( $term_id, 'efya_color', sanitize_hex_color( $in['color'] ?? '' ) );
		if ( 'efya_hall' === $taxonomy ) {
			update_term_meta( $term_id, 'efya_show_name', empty( $in['show_name'] ) ? '' : '1' );
		}
		return;
	}
	foreach ( efya_event_fields() as $k => $f ) {
		$v = $in[ $k ] ?? '';
		$v = in_array( $k, array( 'register_url', 'agenda_url', 'logo' ), true ) ? esc_url_raw( $v ) : sanitize_text_field( $v );
		update_term_meta( $term_id, 'efya_' . $k, $v );
	}
}

/* ---------- Session list columns ---------- */
add_filter(
	'manage_efya_session_posts_columns',
	function ( $c ) {
		$new = array();
		foreach ( $c as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['efya_when']     = 'When';
				$new['efya_type']     = 'Type';
				$new['efya_speakers'] = 'Speakers';
			}
		}
		unset( $new['date'] );
		return $new;
	}
);
add_action(
	'manage_efya_session_posts_custom_column',
	function ( $col, $id ) {
		if ( 'efya_when' === $col ) {
			$d = efya_m( $id, 'date' );
			echo esc_html( $d ? date_i18n( 'D j M', strtotime( $d ) ) . ', ' . efya_m( $id, 'start' ) . ' to ' . efya_m( $id, 'end' ) : 'Not set' );
		} elseif ( 'efya_type' === $col ) {
			$t = efya_session_types();
			echo esc_html( $t[ efya_m( $id, 'type' ) ] ?? '' );
		} elseif ( 'efya_speakers' === $col ) {
			$ids = array_filter( array_map( 'intval', explode( ',', (string) efya_m( $id, 'speakers' ) ) ) );
			$mod = (int) efya_m( $id, 'moderator' );
			if ( $mod ) {
				array_unshift( $ids, $mod );
			}
			$ids = array_filter( $ids, function ( $i ) { return 'efya_speaker' === get_post_type( $i ); } );
			echo esc_html( implode( ', ', array_map( 'get_the_title', $ids ) ) );
		}
	},
	10,
	2
);
add_filter( 'manage_edit-efya_session_sortable_columns', function ( $c ) { $c['efya_when'] = 'efya_when'; return $c; } );
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || 'efya_session' !== $q->get( 'post_type' ) ) {
			return;
		}
		if ( ! $q->get( 'orderby' ) || 'efya_when' === $q->get( 'orderby' ) ) {
			$q->set( 'meta_key', '_efya_sort' );
			$q->set( 'orderby', 'meta_value' );
			if ( ! $q->get( 'order' ) ) {
				$q->set( 'order', 'ASC' );
			}
		}
	}
);
add_action(
	'restrict_manage_posts',
	function ( $type ) {
		if ( ! in_array( $type, array( 'efya_session', 'efya_speaker', 'efya_sponsor' ), true ) ) {
			return;
		}
		$cur = isset( $_GET['efya_event'] ) ? sanitize_title( wp_unslash( $_GET['efya_event'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_dropdown_categories(
			array(
				'taxonomy'        => 'efya_event',
				'name'            => 'efya_event',
				'value_field'     => 'slug',
				'selected'        => $cur,
				'show_option_all' => 'All events',
				'hide_empty'      => false,
			)
		);
	}
);
// Speakers list: show company column.
add_filter( 'manage_efya_speaker_posts_columns', function ( $c ) { $c['efya_co'] = 'Designation, company'; $c['efya_li'] = 'LinkedIn'; $c['efya_ph'] = 'Photo'; return $c; } );
add_action(
	'manage_efya_speaker_posts_custom_column',
	function ( $col, $id ) {
		if ( 'efya_co' === $col ) {
			echo esc_html( trim( efya_m( $id, 'designation' ) . ', ' . efya_m( $id, 'company' ), ', ' ) );
		}
		if ( 'efya_ph' === $col ) {
			$u = efya_speaker_photo( $id );
			echo $u ? '<img src="' . esc_url( $u ) . '" width="40" height="40" style="border-radius:8px;object-fit:cover" alt="">' : '<span style="color:#b32d2e">Missing</span>';
		}
	},
	10,
	2
);

/* ---------- Quick Edit: LinkedIn URL on the Speakers list ---------- */
add_action(
	'manage_efya_speaker_posts_custom_column',
	function ( $col, $id ) {
		if ( 'efya_li' !== $col ) {
			return;
		}
		$u = (string) get_post_meta( $id, '_efya_linkedin', true );
		echo $u ? '<a href="' . esc_url( $u ) . '" target="_blank" rel="noopener">Profile</a>' : '<span style="color:#8c8f94">None</span>';
		echo '<span class="hidden efya-li-raw">' . esc_html( $u ) . '</span>';
	},
	10,
	2
);
add_action(
	'quick_edit_custom_box',
	function ( $col, $type ) {
		if ( 'efya_li' !== $col || 'efya_speaker' !== $type ) {
			return;
		}
		wp_nonce_field( 'efya_qe', 'efya_qe_nonce' );
		?>
		<fieldset class="inline-edit-col-right"><div class="inline-edit-col">
			<label><span class="title">LinkedIn</span><span class="input-text-wrap"><input type="url" name="efya_qe_linkedin" value="" placeholder="https://www.linkedin.com/in/..."></span></label>
		</div></fieldset>
		<?php
	},
	10,
	2
);
add_action(
	'admin_footer-edit.php',
	function () {
		if ( 'efya_speaker' !== get_current_screen()->post_type ) {
			return;
		}
		?>
		<script>
		(function ($) {
			if (!window.inlineEditPost) return;
			var orig = inlineEditPost.edit;
			inlineEditPost.edit = function (id) {
				orig.apply(this, arguments);
				var pid = typeof id === 'object' ? parseInt(this.getId(id), 10) : id;
				var raw = $('#post-' + pid + ' .efya-li-raw').text();
				$('#edit-' + pid + ' input[name="efya_qe_linkedin"]').val(raw);
			};
		})(jQuery);
		</script>
		<?php
	}
);
add_action(
	'save_post_efya_speaker',
	function ( $post_id ) {
		if ( ! isset( $_POST['efya_qe_nonce'], $_POST['efya_qe_linkedin'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['efya_qe_nonce'] ) ), 'efya_qe' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_efya_linkedin', esc_url_raw( wp_unslash( $_POST['efya_qe_linkedin'] ) ) );
		efya_bust_cache();
	}
);
