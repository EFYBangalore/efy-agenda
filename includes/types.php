<?php
/**
 * Post types, taxonomies and meta definitions.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function efya_session_types() {
	return array(
		'talk'      => 'Talk',
		'keynote'   => 'Keynote',
		'panel'     => 'Panel discussion',
		'fireside'  => 'Fireside chat',
		'workshop'  => 'Workshop',
		'inaugural' => 'Inaugural',
		'break'     => 'Break (lunch, tea)',
	);
}

/** Term meta fields for the Event taxonomy. */
function efya_event_fields() {
	return array(
		'heading'        => array( 'Page heading', 'Conference schedule' ),
		'logo'           => array( 'Logo URL (white logo, shown on black header)', '' ),
		'tagline'        => array( 'Tagline', '' ),
		'venue'          => array( 'Venue', 'Helipad Exhibition Centre, Gandhinagar' ),
		'utc_offset'     => array( 'UTC offset', '+05:30' ),
		'timezone'       => array( 'Time zone (IANA)', 'Asia/Kolkata' ),
		'register_url'   => array( 'Registration URL', '' ),
		'register_label' => array( 'Registration button text', 'Get Your Pass' ),
		'agenda_url'     => array( 'Agenda page URL (for share links and SEO)', '' ),
	);
}

add_action( 'init', 'efya_register_types' );
function efya_register_types() {
	$menu = 'efya';

	register_post_type(
		'efya_session',
		array(
			'labels'       => array(
				'name'          => 'Sessions',
				'singular_name' => 'Session',
				'add_new_item'  => 'Add session',
				'edit_item'     => 'Edit session',
				'all_items'     => 'Sessions',
			),
			'public'       => false,
			'show_ui'      => true,
			'show_in_menu' => $menu,
			'show_in_rest' => false,
			'supports'     => array( 'title' ),
			'capability_type' => 'post',
		)
	);

	register_post_type(
		'efya_speaker',
		array(
			'labels'       => array(
				'name'               => 'Speakers & Advisors',
				'menu_name'          => 'Speakers & Advisors',
				'singular_name'      => 'Speaker',
				'add_new_item'       => 'Add speaker',
				'edit_item'          => 'Edit speaker',
				'all_items'          => 'Speakers & Advisors',
				'featured_image'     => 'Speaker photo',
				'set_featured_image' => 'Set speaker photo',
			),
			'public'       => false,
			'show_ui'      => true,
			'show_in_menu' => $menu,
			'show_in_rest' => false,
			'supports'     => array( 'title', 'thumbnail', 'page-attributes' ),
		)
	);

	$tax = array(
		'efya_event' => array( 'Events', 'Event', array( 'efya_session', 'efya_speaker' ) ),
		'efya_hall'  => array( 'Halls', 'Hall', array( 'efya_session' ) ),
		'efya_track' => array( 'Tracks', 'Track', array( 'efya_session' ) ),
	);
	foreach ( $tax as $slug => $t ) {
		register_taxonomy(
			$slug,
			$t[2],
			array(
				'labels'            => array(
					'name'          => $t[0],
					'singular_name' => $t[1],
					'add_new_item'  => 'Add ' . strtolower( $t[1] ),
					'edit_item'     => 'Edit ' . strtolower( $t[1] ),
				),
				'public'            => false,
				'show_ui'           => true,
				'show_in_menu'      => true,
				'show_admin_column' => true,
				'hierarchical'      => true, // checkbox UI, easier for the team.
				'show_in_rest'      => false,
				'rewrite'           => false,
			)
		);
	}
}
