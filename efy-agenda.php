<?php
/**
 * Plugin Name: EFY Event Management
 * Description: Conference schedule, speakers, Advisory Council and sponsor logos for EFY Expos. Enter them in WP admin and place them with shortcodes such as [efy_agenda event="slug"] and [efy_sponsors event="slug"].
 * Version: 1.8.2
 * Author: EFY Group
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Update URI: https://github.com/EFYBangalore/efy-agenda
 * Text Domain: efy-agenda
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EFYA_VER', '1.8.2' );
define( 'EFYA_DIR', plugin_dir_path( __FILE__ ) );
define( 'EFYA_URL', plugin_dir_url( __FILE__ ) );

require_once EFYA_DIR . 'includes/types.php';
require_once EFYA_DIR . 'includes/admin.php';
require_once EFYA_DIR . 'includes/data.php';
require_once EFYA_DIR . 'includes/shortcode.php';
require_once EFYA_DIR . 'includes/tools.php';
require_once EFYA_DIR . 'includes/speakers.php';
require_once EFYA_DIR . 'includes/sponsors.php';

/*
 * Updates from GitHub (EFYBangalore/efy-agenda, branch main).
 * Bump "Version:" above and push to main: every site shows "Update available".
 * Private repo: add define( 'EFYA_GITHUB_TOKEN', 'github_pat_...' ); to wp-config.php
 * (a fine-grained token with read-only Contents access to this one repository).
 */
require_once EFYA_DIR . 'lib/plugin-update-checker/plugin-update-checker.php';
$efya_updates = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
	'https://github.com/EFYBangalore/efy-agenda/',
	__FILE__,
	'efy-agenda'
);
$efya_updates->setBranch( 'main' );
if ( defined( 'EFYA_GITHUB_TOKEN' ) && EFYA_GITHUB_TOKEN ) {
	$efya_updates->setAuthentication( EFYA_GITHUB_TOKEN );
}

register_activation_hook(
	__FILE__,
	function () {
		efya_register_types();
		efya_register_sponsor_types();
		flush_rewrite_rules();
	}
);
