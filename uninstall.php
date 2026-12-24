<?php
/**
 * Removes the tags and the settings.
 *
 * @package OpenPlug\Tags
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require __DIR__ . '/includes/leave.php';

( static function () {
	foreach ( is_multisite() ? get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) : array( 0 ) as $site ) {
		$site && switch_to_blog( $site );
		delete_option( 'openplug_tags' );
		delete_option( 'openplug_tags_list' );
		delete_option( 'openplug_tags_seen' );
		$GLOBALS['wpdb']->query( "DELETE FROM {$GLOBALS['wpdb']->options} WHERE option_name LIKE '\_transient%openplug\_tags\_%'" ); // phpcs:ignore WordPress.DB -- What was typed in a form nobody finished.
		$site && restore_current_blog();
	}
} )();
