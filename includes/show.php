<?php
/**
 * What goes in the pages of the site.
 *
 * The page holds only the list of the tags, as data: assets/tags.js starts each one when the visitor has said yes. So the
 * same page, kept by a cache, is right for everybody.
 *
 * @package OpenPlug\Tags
 */

namespace OpenPlug\Tags;

defined( 'ABSPATH' ) || exit;

add_action( 'wp_head', __NAMESPACE__ . '\\print_tags', 2 );
add_action( 'wp_body_open', static function () { print_codes( 'body' ); }, 1 ); // phpcs:ignore Generic.Functions.FunctionCallArgumentSpacing
add_action( 'wp_footer', static function () { print_codes( 'footer' ); }, 20 ); // phpcs:ignore Generic.Functions.FunctionCallArgumentSpacing

/**
 * Whether somebody who owns the site is looking at how the tags go.
 *
 * @return bool
 */
function is_look() {
	// phpcs:ignore WordPress.Security.NonceVerification -- Only shows more, to who may see it.
	return isset( $_GET['openplug-tags'] ) && 'look' === $_GET['openplug-tags'] && current_user_can( 'manage_options' );
}

/**
 * The tags of this page.
 *
 * @return array[] By key.
 */
function tags_here() {
	static $here = null;
	if ( null !== $here ) {
		return $here;
	}
	$here = array();
	if ( is_customize_preview() || is_preview() || apply_filters( 'openplug_is_preview', false ) || ( ! is_look() && settings()->get( 'team' ) && current_user_can( 'edit_posts' ) ) ) {
		return $here;
	}
	$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) strtok( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), '?#' ) : '/';
	foreach ( tags() as $key => $tag ) {
		$right = 'all' === $tag['pages'] || is_among( $path, $tag['paths'] ) === ( 'only' === $tag['pages'] );

		/**
		 * Filters whether a tag is on this page.
		 *
		 * @param bool   $right Whether it is.
		 * @param array  $tag   Tag: type, name, purpose, values.
		 * @param string $key   Its key.
		 */
		if ( $tag['on'] && service_of( $tag ) && apply_filters( 'openplug_tags_here', $right, $tag, $key ) ) {
			$here[ $key ] = $tag;
		}
	}
	return $here;
}

/**
 * Prints the list of the tags, and loads what starts them.
 */
function print_tags() {
	$list   = array();
	$google = false;
	foreach ( tags_here() as $key => $tag ) {
		if ( 'code' === $tag['type'] && 'none' === $tag['purpose'] ) {
			continue; // Printed as it is: see print_codes().
		}
		$google = $google || in_array( $tag['type'], array( 'ga4', 'gtm', 'ads' ), true );
		$list[] = array(
			'key'     => $key,
			'type'    => $tag['type'],
			'service' => banner_name( $tag ),
			'name'    => $tag['name'],
			'purpose' => $tag['purpose'],
			'place'   => isset( $tag['place'] ) ? $tag['place'] : 'head',
			'values'  => $tag['values'],
		);
	}
	if ( $list || is_look() ) {
		if ( $google ) { // For a code of the site that tells Google something before the tag has started.
			wp_print_inline_script_tag( 'window.dataLayer=window.dataLayer||[];window.gtag=window.gtag||function(){dataLayer.push(arguments)};' );
		}
		$data = array(
			'tags'   => $list,
			'free'   => 'free' === settings()->get( 'consent' ),
			'events' => array_values( (array) settings()->get( 'events' ) ),
		);
		if ( is_look() ) {
			$data['look'] = look_data();
			wp_enqueue_script( 'openplug-tags-look', plugins_url( 'assets/look.js', __DIR__ ), array( 'openplug-tags' ), VERSION, array( 'strategy' => 'defer' ) );
		}
		// Data, not a script: a banner that looks for services in the scripts must not take the whole list for one of them.
		echo '<script type="application/json" id="openplug-tags">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, without signs of HTML.
		wp_enqueue_script( 'openplug-tags', plugins_url( 'assets/tags.js', __DIR__ ), array(), VERSION, array( 'strategy' => 'defer' ) );
	}
	print_codes( 'head' );
}

/**
 * What a cookie banner calls the service of a tag, for the visitors who choose the services one by one.
 *
 * @param array $tag Tag.
 * @return string
 */
function banner_name( array $tag ) {
	$service = service_of( $tag );
	return 'code' === $tag['type'] ? str_replace( ' + ', ' ', $tag['name'] ) : ( isset( $service['known'] ) ? $service['known'] : $service['name'] );
}

/**
 * Prints the codes of before 1.1 that need no consent, as they were written.
 *
 * @param string $place head, body or footer.
 */
function print_codes( $place ) {
	foreach ( tags_here() as $tag ) {
		if ( 'code' === $tag['type'] && 'none' === $tag['purpose'] && $place === $tag['place'] ) {
			echo "\n" . $tag['values']['code'] . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- Written by an administrator who may write HTML without limits.
		}
	}
}

/**
 * What the panel for who looks needs.
 *
 * @return array
 */
function look_data() {
	return array(
		'url'   => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'openplug_tags_seen' ),
		'back'  => admin_url( 'admin.php?page=openplug-tags' ),
		'codes' => array_values( wp_list_pluck( array_filter( tags_here(), static function ( $tag ) { return 'code' === $tag['type'] && 'none' === $tag['purpose']; } ), 'name' ) ),
		'words' => array(
			'title'    => __( 'Tags on this page', 'openplug-tags' ),
			'hint'     => __( 'Only you see this. Answer the banner, send a form, click on a phone number, and see what happens. The visit counts.', 'openplug-tags' ),
			'none'     => __( 'No tag is on this page.', 'openplug-tags' ),
			'started'  => __( 'Started', 'openplug-tags' ),
			'waits'    => __( 'Waits for a yes', 'openplug-tags' ),
			'printed'  => __( 'Started, without consent', 'openplug-tags' ),
			'blocked'  => __( 'Could not load: an ad blocker, or the network', 'openplug-tags' ),
			'twice'    => __( 'Something else on the site adds it too: every visit counts twice. Look in the theme and in your plugins.', 'openplug-tags' ),
			'events'   => __( 'What was counted', 'openplug-tags' ),
			'nothing'  => __( 'Nothing yet.', 'openplug-tags' ),
			'consent'  => __( 'Consent', 'openplug-tags' ),
			'openplug' => __( 'We hear the banner of OpenPlugWP.', 'openplug-tags' ),
			'api'      => __( 'We hear your banner, through the WP Consent API.', 'openplug-tags' ),
			'google'   => __( 'We hear your banner, through the consent mode of Google.', 'openplug-tags' ),
			'free'     => __( 'Tags start without asking: you chose so in the settings.', 'openplug-tags' ),
			'unknown'  => __( 'We hear no banner: the tags that need a yes don\'t start.', 'openplug-tags' ),
			'close'    => __( 'Back to the dashboard', 'openplug-tags' ),
			'form'     => __( 'Form sent', 'openplug-tags' ),
			'contact'  => __( 'Click on a contact', 'openplug-tags' ),
			'view'     => __( 'Product seen', 'openplug-tags' ),
			'cart'     => __( 'Added to the cart', 'openplug-tags' ),
			'checkout' => __( 'Checkout begun', 'openplug-tags' ),
			'purchase' => __( 'Order', 'openplug-tags' ),
		),
	);
}
