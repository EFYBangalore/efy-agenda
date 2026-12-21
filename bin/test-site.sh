#!/usr/bin/env bash
# Builds a throwaway WordPress test site for this plugin in one step.
# Made for Claude Code's temporary cloud workspace (Linux), works on any machine with PHP 7.4+ and git.
#
#   bin/test-site.sh            build (if needed) and start on http://localhost:8099
#   bin/test-site.sh stop       stop the server
#   bin/test-site.sh reset      delete the site and build it again
#
# Login: admin / admin. Pages: /schedule/ (agenda), /speakers/ (advisors + speakers).
# The plugin folder is linked, not copied, so edits in this repo show up on refresh.
# Uses SQLite instead of MySQL. Nothing is public: only reachable from this machine.

set -euo pipefail

REPO="$(cd "$(dirname "$0")/.." && pwd)"
SITE="${EFYA_TEST_DIR:-/tmp/efya-test-site}"
PORT="${EFYA_TEST_PORT:-8099}"
URL="http://localhost:${PORT}"
WP_TAG="${EFYA_WP_VERSION:-6.8.1}"

stop_server() { pkill -f "php -S localhost:${PORT}" 2>/dev/null || true; }

case "${1:-}" in
	stop) stop_server; echo "Stopped."; exit 0 ;;
	reset) stop_server; rm -rf "$SITE"; echo "Removed $SITE." ;;
esac

# 1. PHP with SQLite and the usual WordPress extensions.
if ! command -v php >/dev/null || ! php -m | grep -qi pdo_sqlite; then
	echo "Installing PHP..."
	if command -v apt-get >/dev/null; then
		(sudo -n true 2>/dev/null && SUDO=sudo || SUDO=)
		$SUDO apt-get update -qq
		$SUDO apt-get install -y -qq php-cli php-sqlite3 php-xml php-mbstring php-curl php-gd php-zip >/dev/null
	else
		echo "Please install PHP 7.4+ with the pdo_sqlite extension, then run this again." >&2
		exit 1
	fi
fi

# 2. WordPress + SQLite integration, only on first run.
if [ ! -f "$SITE/wp-config.php" ]; then
	echo "Downloading WordPress $WP_TAG and the SQLite plugin..."
	mkdir -p "$SITE"
	tmp="$(mktemp -d)"
	git clone -q --depth 1 --branch "$WP_TAG" https://github.com/WordPress/WordPress.git "$tmp/wp"
	git clone -q --depth 1 https://github.com/WordPress/sqlite-database-integration.git "$tmp/sq"
	cp -r "$tmp/wp/." "$SITE/" && rm -rf "$SITE/.git"

	SQ="$SITE/wp-content/plugins/sqlite-database-integration"
	if [ -d "$tmp/sq/packages/plugin-sqlite-database-integration" ]; then
		# Newer layout: the plugin lives in packages/ and its driver is a symlink we replace with a copy.
		cp -r "$tmp/sq/packages/plugin-sqlite-database-integration" "$SQ"
		rm -rf "$SQ/wp-includes/database"
		cp -r "$tmp/sq/packages/mysql-on-sqlite/src" "$SQ/wp-includes/database"
	else
		cp -r "$tmp/sq" "$SQ" && rm -rf "$SQ/.git"
	fi
	sed -e "s#{SQLITE_IMPLEMENTATION_FOLDER_PATH}#$SQ#" -e "s#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#" "$SQ/db.copy" > "$SITE/wp-content/db.php"
	rm -rf "$tmp"

	mkdir -p "$SITE/wp-content/database"
	cat > "$SITE/wp-config.php" <<PHP
<?php
define( 'DB_NAME', 'wp' ); define( 'DB_USER', '' ); define( 'DB_PASSWORD', '' ); define( 'DB_HOST', '' );
define( 'DB_CHARSET', 'utf8' ); define( 'DB_COLLATE', '' );
define( 'DB_DIR', __DIR__ . '/wp-content/database/' ); define( 'DB_FILE', 'wp.sqlite' );
\$table_prefix = 'wp_';
foreach ( array( 'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT' ) as \$k ) { define( \$k, 'efya-test-' . \$k ); }
define( 'WP_DEBUG', true ); define( 'WP_DEBUG_LOG', true ); define( 'WP_DEBUG_DISPLAY', false );
define( 'WP_HOME', '$URL' ); define( 'WP_SITEURL', '$URL' );
define( 'AUTOMATIC_UPDATER_DISABLED', true );
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', __DIR__ . '/' ); }
require_once ABSPATH . 'wp-settings.php';
PHP
fi

# 3. Link this repo as the plugin (edits show up on refresh).
ln -sfn "$REPO" "$SITE/wp-content/plugins/efy-agenda"

# 4. Install WordPress, activate, import the sample event, create test pages.
cat > "$SITE/efya-setup.php" <<'PHP'
<?php
define( 'WP_INSTALLING', true );
$_SERVER['HTTP_HOST'] = parse_url( getenv( 'EFYA_URL' ), PHP_URL_HOST ) . ':' . parse_url( getenv( 'EFYA_URL' ), PHP_URL_PORT );
require __DIR__ . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
if ( ! is_blog_installed() ) {
	wp_install( 'EFY Agenda test', 'admin', 'admin@example.com', false, '', 'admin' );
}
update_option( 'permalink_structure', '/%postname%/' );
$r = activate_plugin( 'efy-agenda/efy-agenda.php' );
if ( is_wp_error( $r ) ) { fwrite( STDERR, $r->get_error_message() . "\n" ); exit( 1 ); }
// Already active on a re-run: activate_plugin() then skips loading it (plugins do not load while WP_INSTALLING).
if ( ! function_exists( 'efya_import' ) ) {
	include_once WP_PLUGIN_DIR . '/efy-agenda/efy-agenda.php';
	efya_register_types();
	efya_register_sponsor_types();
}
wp_set_current_user( 1 );
echo efya_import( json_decode( file_get_contents( WP_PLUGIN_DIR . '/efy-agenda/examples/sample-event.json' ), true ), 'sample', false, false ), "\n";
$term = get_term_by( 'slug', 'sample', 'efya_event' );
update_term_meta( $term->term_id, 'efya_agenda_url', home_url( '/schedule/' ) );
$pages = array(
	'schedule' => '[efy_agenda event="sample" hero="no"]',
	'speakers' => "[efy_advisors event=\"sample\" title=\"Advisory Council\"]\n\n[efy_speakers event=\"sample\" title=\"Featured speakers\"]",
);
foreach ( $pages as $slug => $content ) {
	$p    = get_page_by_path( $slug );
	$args = array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => ucfirst( $slug ), 'post_name' => $slug, 'post_content' => $content );
	if ( $p ) { $args['ID'] = $p->ID; }
	wp_insert_post( $args );
}
flush_rewrite_rules();
efya_bust_cache();
PHP
EFYA_URL="$URL" php "$SITE/efya-setup.php"

# 5. Start the server.
stop_server
: > "$SITE/wp-content/debug.log"
# setsid keeps the server running after the calling shell exits.
$(command -v setsid || true) nohup php -S "localhost:${PORT}" -t "$SITE" > "$SITE/server.log" 2>&1 < /dev/null &
disown || true
sleep 1
code="$(curl -s -m 20 -o /dev/null -w '%{http_code}' "$URL/schedule/" || true)"
echo "Test site: $URL  (HTTP $code)"
echo "  Schedule:  $URL/schedule/"
echo "  Speakers:  $URL/speakers/"
echo "  Admin:     $URL/wp-admin/  (admin / admin)"
echo "  PHP log:   $SITE/wp-content/debug.log"
