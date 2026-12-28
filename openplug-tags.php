<?php
/**
 * Plugin Name:       OPTags
 * Description:       Google Analytics, Tag Manager, Meta Pixel, chats and others, started only after the visitor's yes. Counts forms, calls and orders.
 * Version:           1.2.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            OpenPlugWP
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       openplug-tags
 * Update URI:        https://openplugwp.com/plugins/openplug-tags/
 *
 * @package OpenPlug\Tags
 */

namespace OpenPlug\Tags;

defined( 'ABSPATH' ) || exit;

const VERSION = '1.2.0';
const TAGS    = 'openplug_tags_list'; // The tags, by key.
const SEEN    = 'openplug_tags_seen'; // The last look at the site: time, banner, twice.

require_once __DIR__ . '/includes/suite.php';
require_once __DIR__ . '/includes/actions.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/services.php';
require_once __DIR__ . '/includes/tags.php';
require_once __DIR__ . '/includes/show.php';
require_once __DIR__ . '/includes/shop.php';

/**
 * Loads what only the dashboard needs, and who asks for it from outside: see actions.php.
 */
function load_admin() {
	require_once __DIR__ . '/includes/import.php';
	require_once __DIR__ . '/includes/page.php';
	require_once __DIR__ . '/includes/edit.php';
	require_once __DIR__ . '/includes/requests.php';
	require_once __DIR__ . '/includes/abilities.php';
	require_once __DIR__ . '/includes/moves.php';
}
if ( is_admin() ) {
	load_admin();
}

/**
 * Settings of the plugin.
 *
 * @return Settings
 */
function settings() {
	static $settings = null;
	if ( null === $settings ) {
		$settings = new Settings(
			'openplug_tags',
			array(
				'consent' => 'banner',
				'team'    => 1,
				'events'  => array( 'form', 'contact', 'shop' ),
			),
			__NAMESPACE__ . '\\settings_page'
		);
	}
	return $settings;
}
settings();
