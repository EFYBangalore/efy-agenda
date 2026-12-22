<?php
/**
 * Sponsors and exhibitors: logos grouped in sections (Platinum Sponsor, Registration Partner, Exhibitors, Media Partners, ...).
 *
 * [efy_sponsors event="pune-2027" title="Sponsors & Exhibitors of 2027" section="" font="homepage|theme"]
 *
 * Each section is a term of efya_sponsor_section with a style:
 * - box:  one bordered box per logo with the section name on a coloured label (as the Platinum Sponsor on the 2027 homepages);
 * - grid: a heading and a grid of equal tiles, short last row centred (as Exhibitors and Media Partners).
 * "Logo width" (px) sets the size, so tiers can differ: a box section at 280 is 30% smaller than one at 400.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Defaults for a section's settings (term meta efya_<key>). */
function efya_section_fields() {
	return array(
		'style'       => 'grid',
		'width'       => 150,
		'color'       => '#000000',
		'order'       => 10,
		'empty'       => '',
		'empty_label' => '',
		'empty_link'  => '',
	);
}

add_action( 'init', 'efya_register_sponsor_types', 11 );
function efya_register_sponsor_types() {
	register_post_type(
		'efya_sponsor',
		array(
			'labels'          => array(
				'name'                  => 'Sponsors & Exhibitors',
				'menu_name'             => 'Sponsors & Exhibitors',
				'singular_name'         => 'Sponsor',
				'add_new_item'          => 'Add sponsor or exhibitor',
				'edit_item'             => 'Edit sponsor or exhibitor',
				'all_items'             => 'Sponsors & Exhibitors',
				'featured_image'        => 'Logo',
				'set_featured_image'    => 'Set logo',
				'remove_featured_image' => 'Remove logo',
				'use_featured_image'    => 'Use as logo',
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'efya',
			'show_in_rest'    => false,
			'supports'        => array( 'title', 'thumbnail', 'page-attributes' ),
			'capability_type' => 'post',
		)
	);
	register_taxonomy_for_object_type( 'efya_event', 'efya_sponsor' );
	register_taxonomy(
		'efya_sponsor_section',
		array( 'efya_sponsor' ),
		array(
			'labels'            => array(
				'name'          => 'Sponsor sections',
				'singular_name' => 'Sponsor section',
				'add_new_item'  => 'Add sponsor section',
				'edit_item'     => 'Edit sponsor section',
				'menu_name'     => 'Sponsor sections',
			),
			'public'            => false,
			'show_ui'           => true,
			'show_in_menu'      => true,
			'show_admin_column' => true,
			'hierarchical'      => true, // Checkbox UI. A company can be in more than one section.
			'show_in_rest'      => false,
			'rewrite'           => false,
		)
	);
}

/* ---------- Admin: sponsor details ---------- */
add_action(
	'add_meta_boxes',
	function () {
		add_meta_box( 'efya_sponsor_box', 'Logo and link', 'efya_sponsor_box', 'efya_sponsor', 'normal', 'high' );
	}
);
function efya_sponsor_box( $post ) {
	wp_nonce_field( 'efya_save', 'efya_nonce' );
	?>
	<style>.efya-f{display:grid;grid-template-columns:160px minmax(0,1fr);gap:10px 16px;max-width:900px}.efya-f label{font-weight:600;padding-top:6px}.efya-f input[type=url]{width:100%}.efya-help{color:#646970;font-size:12px;margin:4px 0 0}</style>
	<div class="efya-f">
		<label for="efya_logo">Logo URL</label>
		<div><input type="url" id="efya_logo" name="efya[logo_url]" value="<?php echo esc_attr( efya_m( $post->ID, 'logo_url' ) ); ?>" placeholder="https://"><p class="efya-help">Or set the Logo in the sidebar (it wins over this URL). Use a logo with a transparent or white background.</p></div>
		<label for="efya_slink">Website</label>
		<div><input type="url" id="efya_slink" name="efya[link]" value="<?php echo esc_attr( efya_m( $post->ID, 'link' ) ); ?>" placeholder="https://"><p class="efya-help">Optional. The logo links here (opens in a new tab).</p></div>
	</div>
	<p class="efya-help">The title above is the company name: screen readers read it and it shows if the logo is missing. Tick the event and the section (for example Platinum Sponsor or Exhibitors) in the sidebar. The Order box (Page Attributes) sets the position within the section, lowest first; logos with the same order are sorted by name.</p>
	<?php
}

function efya_save_sponsor_meta( $id, $in ) {
	update_post_meta( $id, '_efya_logo_url', esc_url_raw( $in['logo_url'] ?? '' ) );
	update_post_meta( $id, '_efya_link', esc_url_raw( $in['link'] ?? '' ) );
}

function efya_sponsor_logo( $id ) {
	$thumb = get_the_post_thumbnail_url( $id, 'medium' );
	return $thumb ? $thumb : (string) get_post_meta( $id, '_efya_logo_url', true );
}

// List columns: logo preview.
add_filter(
	'manage_efya_sponsor_posts_columns',
	function ( $c ) {
		$new = array();
		foreach ( $c as $k => $v ) {
			if ( 'title' === $k ) {
				$new['efya_logo'] = 'Logo';
			}
			$new[ $k ] = $v;
		}
		unset( $new['date'] );
		return $new;
	}
);
add_action(
	'manage_efya_sponsor_posts_custom_column',
	function ( $col, $id ) {
		if ( 'efya_logo' === $col ) {
			$u = efya_sponsor_logo( $id );
			echo $u ? '<img src="' . esc_url( $u ) . '" style="max-width:110px;max-height:44px;width:auto;height:auto" alt="">' : '<span style="color:#b32d2e">Missing</span>';
		}
	},
	10,
	2
);
add_action( 'admin_head', function () { echo '<style>.post-type-efya_sponsor .column-efya_logo{width:130px}.taxonomy-efya_sponsor_section .term-parent-wrap,.taxonomy-efya_sponsor_section .term-description-wrap{display:none}</style>'; } );
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() && $q->is_main_query() && 'efya_sponsor' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
			$q->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
		}
	}
);

/* ---------- Admin: section settings ---------- */
add_action( 'efya_sponsor_section_add_form_fields', function () { efya_section_term_fields( null ); } );
add_action( 'efya_sponsor_section_edit_form_fields', 'efya_section_term_fields' );
function efya_section_term_fields( $term ) {
	$v    = efya_section_settings( $term ? $term->term_id : 0 );
	$rows = array(
		array(
			'Style',
			'<select name="efya_sec[style]"><option value="box"' . selected( $v['style'], 'box', false ) . '>Box with label (for example Platinum Sponsor)</option><option value="grid"' . selected( $v['style'], 'grid', false ) . '>Logo grid with heading (for example Exhibitors, Media Partners)</option></select>',
			'Box: one bordered box per logo, the section name on a coloured label at the top. Grid: the section name as a heading, then equal tiles; a short last row is centred.',
		),
		array(
			'Logo width (px)',
			'<input type="number" min="60" max="1200" step="1" name="efya_sec[width]" value="' . esc_attr( $v['width'] ) . '" style="width:100px">',
			'Sets the size, so tiers can differ. Box: width of the box (Platinum 400; Registration Partner 280 is 30% smaller). The logo height scales with it. Grid: width of each tile (150 matches Media Partners). Boxes shrink to fit on phones.',
		),
		array(
			'Label colour',
			'<input type="color" name="efya_sec[color]" value="' . esc_attr( $v['color'] ) . '">',
			'Box style only: the label behind the section name. Red #ED1C24 for Platinum, black for other tiers.',
		),
		array(
			'Position',
			'<input type="number" step="1" name="efya_sec[order]" value="' . esc_attr( $v['order'] ) . '" style="width:100px">',
			'Sections show in this order, lowest first. Boxes that follow each other sit side by side.',
		),
		array(
			'When empty, show',
			'<input type="text" name="efya_sec[empty]" value="' . esc_attr( $v['empty'] ) . '" placeholder="For example: Exhibitors of 2027: To be announced soon.">',
			'Grid style only. Text in a dashed box while the section has no logos for the event. Leave blank to hide an empty section.',
		),
		array(
			'Link in the empty box',
			'<input type="text" name="efya_sec[empty_label]" value="' . esc_attr( $v['empty_label'] ) . '" placeholder="Link text, for example: Exhibit with us" style="width:49%"> <input type="url" name="efya_sec[empty_link]" value="' . esc_attr( $v['empty_link'] ) . '" placeholder="https://" style="width:49%">',
			'Optional link text and address.',
		),
	);
	foreach ( $rows as $r ) {
		if ( $term ) {
			echo '<tr class="form-field"><th>' . esc_html( $r[0] ) . '</th><td>' . $r[1] . '<p class="description">' . esc_html( $r[2] ) . '</p></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} else {
			echo '<div class="form-field"><label>' . esc_html( $r[0] ) . '</label>' . $r[1] . '<p>' . esc_html( $r[2] ) . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
	wp_nonce_field( 'efya_sec', 'efya_sec_nonce' );
}
add_action( 'created_efya_sponsor_section', 'efya_save_section_term' );
add_action( 'edited_efya_sponsor_section', 'efya_save_section_term' );
function efya_save_section_term( $term_id ) {
	if ( empty( $_POST['efya_sec'] ) || ! isset( $_POST['efya_sec_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['efya_sec_nonce'] ) ), 'efya_sec' ) || ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	efya_update_section( $term_id, wp_unslash( $_POST['efya_sec'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in efya_update_section().
	efya_bust_cache();
}

/** Writes a section's settings. Keys not in $in are left as they are. */
function efya_update_section( $term_id, $in ) {
	$clean = array(
		'style'       => function ( $v ) { return 'box' === $v ? 'box' : 'grid'; },
		'width'       => function ( $v ) { return max( 60, min( 1200, absint( $v ) ) ); },
		'color'       => function ( $v ) { return sanitize_hex_color( $v ) ? sanitize_hex_color( $v ) : '#000000'; },
		'order'       => 'intval',
		'empty'       => 'sanitize_text_field',
		'empty_label' => 'sanitize_text_field',
		'empty_link'  => 'esc_url_raw',
	);
	foreach ( $clean as $k => $fn ) {
		if ( array_key_exists( $k, $in ) && is_scalar( $in[ $k ] ) ) {
			update_term_meta( $term_id, 'efya_' . $k, call_user_func( $fn, (string) $in[ $k ] ) );
		}
	}
}

function efya_section_settings( $term_id ) {
	$v = efya_section_fields();
	if ( ! $term_id ) {
		return $v;
	}
	foreach ( $v as $k => $def ) {
		$m = get_term_meta( $term_id, 'efya_' . $k, true );
		if ( '' !== $m && false !== $m ) {
			$v[ $k ] = $m;
		}
	}
	$v['width'] = max( 60, min( 1200, (int) $v['width'] ) );
	$v['order'] = (int) $v['order'];
	return $v;
}

// Sections list: show style, width and position.
add_filter(
	'manage_edit-efya_sponsor_section_columns',
	function ( $c ) {
		unset( $c['description'], $c['slug'] );
		$c['efya_style'] = 'Style';
		$c['efya_width'] = 'Logo width';
		$c['efya_order'] = 'Position';
		return $c;
	}
);
add_filter(
	'manage_efya_sponsor_section_custom_column',
	function ( $out, $col, $term_id ) {
		$v = efya_section_settings( $term_id );
		if ( 'efya_style' === $col ) {
			return 'box' === $v['style'] ? '<span style="display:inline-block;width:10px;height:10px;background:' . esc_attr( $v['color'] ) . ';margin-right:6px"></span>Box with label' : 'Logo grid';
		}
		if ( 'efya_width' === $col ) {
			return esc_html( $v['width'] . ' px' );
		}
		if ( 'efya_order' === $col ) {
			return esc_html( (string) $v['order'] );
		}
		return $out;
	},
	10,
	3
);

/* ---------- Data ---------- */

/**
 * Sections of an event, in order, each with its published logos.
 *
 * @return array|null Null if the event does not exist.
 */
function efya_get_sponsors( $slug ) {
	$term = get_term_by( 'slug', $slug, 'efya_event' );
	if ( ! $term ) {
		return null;
	}
	$ckey   = 'efya_sp_' . md5( $slug . '|' . get_option( 'efya_cache_ver', '1' ) );
	$cached = get_transient( $ckey );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$posts = get_posts(
		array(
			'post_type'   => 'efya_sponsor',
			'post_status' => 'publish',
			'numberposts' => -1,
			'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'tax_query'   => array( array( 'taxonomy' => 'efya_event', 'field' => 'term_id', 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	$by = array();
	foreach ( $posts as $p ) {
		$logo = efya_sponsor_logo( $p->ID );
		$item = array(
			'name'  => html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ),
			'logo'  => $logo,
			'link'  => (string) get_post_meta( $p->ID, '_efya_link', true ),
			'order' => (int) $p->menu_order,
		);
		$secs = wp_get_post_terms( $p->ID, 'efya_sponsor_section', array( 'fields' => 'ids' ) );
		foreach ( is_wp_error( $secs ) ? array() : $secs as $sid ) {
			$by[ $sid ][] = $item;
		}
	}
	// Every section, so an empty one can show its "to be announced" box.
	$terms = get_terms( array( 'taxonomy' => 'efya_sponsor_section', 'hide_empty' => false ) );
	$out   = array();
	foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
		$s = efya_section_settings( $t->term_id );
		$out[] = array(
			'id'          => $t->slug,
			'name'        => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
			'style'       => $s['style'],
			'width'       => $s['width'],
			'color'       => $s['color'],
			'order'       => $s['order'],
			'emptyText'   => $s['empty'],
			'emptyLabel'  => $s['empty_label'],
			'emptyLink'   => $s['empty_link'],
			'sponsors'    => $by[ $t->term_id ] ?? array(),
		);
	}
	usort( $out, function ( $x, $y ) { return ( $x['order'] <=> $y['order'] ) ?: strcasecmp( $x['name'], $y['name'] ); } );
	set_transient( $ckey, $out, DAY_IN_SECONDS );
	return $out;
}

/* ---------- Shortcode ---------- */
add_shortcode( 'efy_sponsors', 'efya_sponsors_shortcode' );
function efya_sponsors_shortcode( $atts ) {
	$a = shortcode_atts(
		array(
			'event'   => '',
			'title'   => '',
			'section' => '',
			'font'    => 'homepage',
			'empty'   => 'yes',
		),
		$atts,
		'efy_sponsors'
	);
	if ( ! $a['event'] ) {
		$first      = get_terms( array( 'taxonomy' => 'efya_event', 'number' => 1, 'hide_empty' => false ) );
		$a['event'] = ( ! is_wp_error( $first ) && $first ) ? $first[0]->slug : '';
	}
	$secs = efya_get_sponsors( sanitize_title( $a['event'] ) );
	if ( null === $secs ) {
		return current_user_can( 'edit_posts' ) ? '<p><b>EFY Sponsors:</b> event "' . esc_html( $a['event'] ) . '" not found.</p>' : '';
	}
	$off       = array( 'no', '0', 'false', 'off' );
	$show_tba  = ! in_array( strtolower( trim( $a['empty'] ) ), $off, true );
	// section="platinum-sponsor,exhibitors": only these sections (slugs or names), in the order given.
	$only = array_filter( array_map( 'trim', explode( ',', (string) $a['section'] ) ) );
	if ( $only ) {
		$pick = array();
		foreach ( $only as $want ) {
			foreach ( $secs as $s ) {
				if ( sanitize_title( $want ) === $s['id'] || 0 === strcasecmp( $want, $s['name'] ) ) {
					$pick[] = $s;
				}
			}
		}
		$secs = $pick;
	}
	$secs = array_values(
		array_filter(
			$secs,
			function ( $s ) use ( $show_tba ) {
				return $s['sponsors'] || ( $show_tba && 'grid' === $s['style'] && '' !== $s['emptyText'] );
			}
		)
	);
	if ( ! $secs ) {
		return current_user_can( 'edit_posts' ) ? '<p><b>EFY Sponsors:</b> no sponsors or exhibitors for this event yet. Add them under EFY Event Management &rsaquo; Sponsors &amp; Exhibitors.</p>' : '';
	}

	wp_enqueue_style( 'efya-speakers' );
	$gfont = 'theme' !== strtolower( trim( $a['font'] ) ) && ! empty( efya_settings()['fonts'] );
	if ( $gfont ) {
		wp_enqueue_style( 'efya-fonts' );
	}
	$out = '<div class="efysp' . ( $gfont ? ' efysp-gfont' : '' ) . '">';
	if ( '' !== trim( $a['title'] ) ) {
		$out .= '<div class="efysp-head"><svg class="efysp-icon" aria-hidden="true" width="30" height="38" viewBox="0 0 30 38"><path d="M1 12 V3 H6 V7 H10 V3 H14 V7 H16 V3 H20 V7 H24 V3 H29 V12 Z" fill="#000"/><rect x="1" y="12" width="28" height="25" fill="currentColor"/><path d="M10 37 V25 Q15 17 20 25 V37 Z" fill="#fff"/></svg><h2 class="efysp-title">' . esc_html( $a['title'] ) . '</h2></div>';
	}
	$logo = function ( $sp ) {
		$img = $sp['logo']
			? '<img src="' . esc_url( $sp['logo'] ) . '" alt="' . esc_attr( $sp['name'] ) . '" loading="lazy" decoding="async">'
			: '<span class="efysp-name">' . esc_html( $sp['name'] ) . '</span>';
		return $sp['link']
			? '<a href="' . esc_url( $sp['link'] ) . '" target="_blank" rel="noopener">' . $img . '</a>'
			: '<div>' . $img . '</div>';
	};
	$open_boxes = false;
	$after_grid = false;
	foreach ( $secs as $s ) {
		if ( 'box' === $s['style'] ) {
			if ( ! $open_boxes ) {
				$out       .= '<div class="efysp-boxes' . ( $after_grid ? ' efysp-gap' : '' ) . '">';
				$open_boxes = true;
			}
			foreach ( $s['sponsors'] as $sp ) {
				$out .= '<div class="efysp-box efysp-sec-' . esc_attr( $s['id'] ) . '" style="--w:' . (int) $s['width'] . 'px;--lc:' . esc_attr( $s['color'] ) . '"><span class="efysp-label">' . esc_html( $s['name'] ) . '</span>' . $logo( $sp ) . '</div>';
			}
			continue;
		}
		if ( $open_boxes ) {
			$out       .= '</div>';
			$open_boxes = false;
		}
		$out .= '<h3 class="efysp-sub' . ( $after_grid ? ' efysp-gap' : '' ) . '">' . esc_html( $s['name'] ) . '</h3>';
		if ( $s['sponsors'] ) {
			// Three tiles a row on phones; two when the tiles are large.
			$out .= '<div class="efysp-logos efysp-sec-' . esc_attr( $s['id'] ) . '" style="--w:' . (int) $s['width'] . 'px;--mc:' . ( $s['width'] > 200 ? 2 : 3 ) . '">';
			foreach ( $s['sponsors'] as $sp ) {
				$out .= $logo( $sp );
			}
			$out .= '</div>';
		} else {
			$out .= '<div class="efysp-tba"><b>' . esc_html( $s['emptyText'] ) . '</b>' . ( $s['emptyLabel'] && $s['emptyLink'] ? '<a href="' . esc_url( $s['emptyLink'] ) . '">' . esc_html( $s['emptyLabel'] ) . ' <span aria-hidden="true">&rarr;</span></a>' : '' ) . '</div>';
		}
		$after_grid = true;
	}
	if ( $open_boxes ) {
		$out .= '</div>';
	}
	return $out . '</div>';
}

/* ---------- Import and export ---------- */

/** The existing sponsor of this event an import would update, matched by name. */
function efya_find_sponsor( $name, $eid ) {
	if ( ! $eid ) {
		return null;
	}
	$all = get_posts(
		array(
			'post_type'   => 'efya_sponsor',
			'post_status' => 'any',
			'numberposts' => -1,
			'tax_query'   => array( array( 'taxonomy' => 'efya_event', 'field' => 'term_id', 'terms' => $eid ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	foreach ( $all as $p ) {
		if ( 0 === strcasecmp( trim( html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ) ), trim( (string) $name ) ) ) {
			return $p;
		}
	}
	return null;
}

/** Problems in the sponsorSections and sponsors lists of an import file. */
function efya_sponsor_import_check( $d ) {
	$err  = array();
	$warn = array();
	foreach ( array( 'sponsorSections', 'sponsors' ) as $k ) {
		if ( isset( $d[ $k ] ) && ! is_array( $d[ $k ] ) ) {
			$err[] = sprintf( '"%s" is a single value. It should be a list.', $k );
		}
	}
	if ( $err ) {
		return array( $err, $warn );
	}
	$ids = array();
	foreach ( array_values( (array) ( $d['sponsorSections'] ?? array() ) ) as $i => $s ) {
		if ( ! is_array( $s ) || empty( $s['id'] ) || ! is_scalar( $s['id'] ) ) {
			$err[] = sprintf( 'Sponsor section %d has no "id".', $i + 1 );
			continue;
		}
		$ids[ (string) $s['id'] ] = true;
		if ( isset( $s['style'] ) && ! in_array( $s['style'], array( 'box', 'grid' ), true ) ) {
			$warn[] = sprintf( 'Sponsor section "%s" has style "%s". Use "box" or "grid"; it will be a grid.', $s['id'], is_scalar( $s['style'] ) ? $s['style'] : '?' );
		}
	}
	foreach ( array_values( (array) ( $d['sponsors'] ?? array() ) ) as $i => $p ) {
		if ( ! is_array( $p ) || '' === trim( (string) ( $p['name'] ?? '' ) ) ) {
			$err[] = sprintf( 'Sponsor %d has no "name".', $i + 1 );
			continue;
		}
		$list = (array) ( $p['section'] ?? array() );
		if ( ! $list ) {
			$warn[] = sprintf( 'Sponsor "%s" has no "section", so it will not show anywhere.', $p['name'] );
		}
		foreach ( $list as $sec ) {
			if ( ! is_scalar( $sec ) || ( ! isset( $ids[ (string) $sec ] ) && ! get_term_by( 'slug', sanitize_title( (string) $sec ), 'efya_sponsor_section' ) ) ) {
				$warn[] = sprintf( 'Sponsor "%s" is in section "%s", which is not in sponsorSections or on the site. It will be created as a logo grid.', $p['name'], is_scalar( $sec ) ? $sec : '?' );
			}
		}
		if ( isset( $p['status'] ) && '' === efya_sponsor_import_status( $p ) ) {
			$warn[] = sprintf( 'Sponsor "%s" has status "%s". Use "draft" or "publish"; it will be ignored.', $p['name'], is_scalar( $p['status'] ) ? $p['status'] : '?' );
		}
		if ( empty( $p['logo'] ) ) {
			$warn[] = sprintf( 'Sponsor "%s" has no "logo", so its name shows as text.', $p['name'] );
		}
	}
	return array( $err, $warn );
}

/** "status" of a sponsor in an import file: "draft" or "publish", or '' when the file does not set one. */
function efya_sponsor_import_status( $p ) {
	$v = ( is_array( $p ) && isset( $p['status'] ) && is_scalar( $p['status'] ) ) ? strtolower( trim( (string) $p['status'] ) ) : '';
	return in_array( $v, array( 'draft', 'publish' ), true ) ? $v : '';
}

/** Adds sections and sponsors from the file to the event. Returns array( sponsors, new sponsors ). */
function efya_import_sponsors( $d, $eid, $sideload ) {
	$sec = array();
	foreach ( (array) ( $d['sponsorSections'] ?? array() ) as $s ) {
		if ( ! is_array( $s ) || empty( $s['id'] ) || ! is_scalar( $s['id'] ) ) {
			continue;
		}
		$tid = efya_term( 'efya_sponsor_section', sanitize_title( $s['id'] ), empty( $s['name'] ) ? $s['id'] : $s['name'] );
		if ( ! $tid ) {
			continue;
		}
		if ( ! empty( $s['name'] ) ) {
			wp_update_term( $tid, 'efya_sponsor_section', array( 'name' => sanitize_text_field( $s['name'] ) ) );
		}
		$map = array( 'style' => 'style', 'width' => 'width', 'color' => 'color', 'order' => 'order', 'emptyText' => 'empty', 'emptyLabel' => 'empty_label', 'emptyLink' => 'empty_link' );
		$in  = array();
		foreach ( $map as $from => $to ) {
			if ( isset( $s[ $from ] ) ) {
				$in[ $to ] = $s[ $from ];
			}
		}
		efya_update_section( $tid, $in );
		$sec[ (string) $s['id'] ] = $tid;
	}
	$n   = 0;
	$new = 0;
	foreach ( (array) ( $d['sponsors'] ?? array() ) as $p ) {
		if ( ! is_array( $p ) || '' === trim( (string) ( $p['name'] ?? '' ) ) ) {
			continue;
		}
		$found  = efya_find_sponsor( $p['name'], $eid );
		$status = efya_sponsor_import_status( $p );
		$arr    = array( 'post_type' => 'efya_sponsor', 'post_status' => $status ? $status : 'publish', 'post_title' => sanitize_text_field( $p['name'] ) );
		if ( $found ) {
			$arr['ID'] = $found->ID;
			// Without "status" in the file, a sponsor keeps its status on the site (one moved to Draft stays in Draft).
			$arr['post_status'] = $status ? $status : $found->post_status;
		}
		if ( isset( $p['order'] ) ) {
			$arr['menu_order'] = (int) $p['order'];
		}
		$pid = wp_insert_post( $arr );
		if ( ! $pid || is_wp_error( $pid ) ) {
			continue;
		}
		$n++;
		$new += $found ? 0 : 1;
		efya_save_sponsor_meta( $pid, array( 'logo_url' => $p['logo'] ?? '', 'link' => $p['link'] ?? '' ) );
		$tids = array();
		foreach ( (array) ( $p['section'] ?? array() ) as $s ) {
			if ( ! is_scalar( $s ) || '' === (string) $s ) {
				continue;
			}
			$tids[] = $sec[ (string) $s ] ?? efya_term( 'efya_sponsor_section', sanitize_title( (string) $s ), (string) $s );
		}
		wp_set_object_terms( $pid, array_values( array_filter( $tids ) ), 'efya_sponsor_section' );
		wp_set_object_terms( $pid, $eid, 'efya_event', true );
		if ( $sideload && ! empty( $p['logo'] ) && ! has_post_thumbnail( $pid ) ) {
			$att = media_sideload_image( $p['logo'], $pid, $p['name'], 'id' );
			if ( ! is_wp_error( $att ) ) {
				set_post_thumbnail( $pid, $att );
			}
		}
	}
	return array( $n, $new );
}

/** sponsorSections and sponsors of an event, in the import format (for Export). */
function efya_export_sponsors( $slug ) {
	$term = get_term_by( 'slug', $slug, 'efya_event' );
	if ( ! $term ) {
		return array( array(), array() );
	}
	$secs  = array();
	$terms = get_terms( array( 'taxonomy' => 'efya_sponsor_section', 'hide_empty' => false ) );
	foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
		$s      = efya_section_settings( $t->term_id );
		$secs[] = array(
			'id'         => $t->slug,
			'name'       => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
			'style'      => $s['style'],
			'width'      => $s['width'],
			'color'      => $s['color'],
			'order'      => $s['order'],
			'emptyText'  => $s['empty'],
			'emptyLabel' => $s['empty_label'],
			'emptyLink'  => $s['empty_link'],
		);
	}
	$list  = array();
	$posts = get_posts(
		array(
			'post_type'   => 'efya_sponsor',
			'post_status' => 'publish',
			'numberposts' => -1,
			'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'tax_query'   => array( array( 'taxonomy' => 'efya_event', 'field' => 'term_id', 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	foreach ( $posts as $p ) {
		$in     = wp_get_post_terms( $p->ID, 'efya_sponsor_section', array( 'fields' => 'slugs' ) );
		$list[] = array(
			'name'    => html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ),
			'section' => is_wp_error( $in ) ? array() : $in,
			'logo'    => efya_sponsor_logo( $p->ID ),
			'link'    => (string) get_post_meta( $p->ID, '_efya_link', true ),
			'order'   => (int) $p->menu_order,
		);
	}
	return array( $secs, $list );
}
