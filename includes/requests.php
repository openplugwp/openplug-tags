<?php
/**
 * What the page asks for.
 *
 * @package OpenPlug\Tags
 */

namespace OpenPlug\Tags;

defined( 'ABSPATH' ) || exit;

foreach ( array( 'save', 'delete', 'switch', 'paste', 'import' ) as $openplug_tags_act ) {
	add_action( 'admin_post_openplug_tags_' . $openplug_tags_act, __NAMESPACE__ . '\\handle_' . $openplug_tags_act );
}
unset( $openplug_tags_act );
add_action( 'wp_ajax_openplug_tags_seen', __NAMESPACE__ . '\\ajax_seen' );

// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- Every handler starts with verify(). What is sent goes through check_tag(), which takes only what it knows; a code stays as it is written, by who may write it.

/**
 * A text that was sent.
 *
 * @param string $name Name.
 * @return string
 */
function sent( $name ) {
	return isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ? wp_unslash( $_POST[ $name ] ) : '';
}

/**
 * Remembers what was typed, for the next page.
 *
 * @param array $tag Tag.
 */
function remember( array $tag ) {
	set_transient( 'openplug_tags_typed_' . get_current_user_id(), $tag, 5 * MINUTE_IN_SECONDS );
}

/**
 * Saves a tag.
 */
function handle_save() {
	settings()->verify( 'openplug_tags_save' );
	$key  = sent( 'key' );
	$tags = tags();
	$tag  = array(
		'type'    => isset( $tags[ $key ] ) ? $tags[ $key ]['type'] : sent( 'type' ),
		'name'    => sent( 'name' ),
		'on'      => isset( $tags[ $key ] ) ? $tags[ $key ]['on'] : 1,
		'purpose' => sent( 'purpose' ),
		'values'  => isset( $_POST['values'] ) && is_array( $_POST['values'] ) ? wp_unslash( $_POST['values'] ) : array(),
		'place'   => sent( 'place' ),
		'pages'   => sent( 'pages' ),
		'paths'   => preg_split( '/\R/', sent( 'paths' ) ),
	);
	$done = save_tag( $tag, $key );
	if ( is_wp_error( $done ) ) {
		remember( $tag );
		settings()->finish( 'tags', $done->get_error_message(), 'error', array( 'tag' => '' === $key ? 'new-' . sanitize_key( $tag['type'] ) : rawurlencode( $key ) ) );
	}
	settings()->finish( 'tags', '' === $key ? __( 'Added. Look at the site, to see it start.', 'openplug-tags' ) : __( 'Saved.', 'openplug-tags' ) );
}

/**
 * Deletes a tag.
 */
function handle_delete() {
	settings()->verify( 'openplug_tags_delete' );
	$done = delete_tag( sent( 'key' ) );
	settings()->finish( 'tags', is_wp_error( $done ) ? $done->get_error_message() : __( 'Deleted.', 'openplug-tags' ), is_wp_error( $done ) ? 'error' : 'success' );
}

/**
 * Turns a tag on or off.
 */
function handle_switch() {
	settings()->verify( 'openplug_tags_switch' );
	$done = switch_tag( sent( 'key' ), '1' === sent( 'on' ) );
	settings()->finish( 'tags', is_wp_error( $done ) ? $done->get_error_message() : __( 'Saved.', 'openplug-tags' ), is_wp_error( $done ) ? 'error' : 'success' );
}

/**
 * Turns a tag on or off.
 *
 * @param string $key Which one.
 * @param bool   $on  Whether it is on.
 * @return true|\WP_Error
 */
function switch_tag( $key, $on ) {
	$tags = tags();
	if ( ! isset( $tags[ $key ] ) ) {
		return no_tag();
	}
	if ( $on && 'code' === $tags[ $key ]['type'] && ! may_code() ) {
		return new \WP_Error( 'openplug_code', __( 'Your role may not turn on codes. Nothing has changed.', 'openplug-tags' ), array( 'status' => 403 ) );
	}
	$tags[ $key ]['on'] = $on ? 1 : 0;
	update_option( TAGS, $tags );
	refresh_pages();
	return true;
}

/**
 * Recognizes a code, and opens the page of its service with the ID already there.
 */
function handle_paste() {
	settings()->verify( 'openplug_tags_paste' );
	$code  = trim( sent( 'code' ) );
	$found = recognize( $code );
	if ( ! $found ) { // Only the ID?
		foreach ( array( 'ga4', 'gtm', 'ads' ) as $type ) {
			if ( preg_match( services()[ $type ]['fields']['id']['form'], strtoupper( $code ) ) ) {
				$found = array( $type => array( 'id' => strtoupper( $code ) ) );
			}
		}
	}
	if ( $found ) {
		// Pasted again for the other services in it: first those that are not here yet.
		$news  = array_diff_key( $found, wp_list_pluck( tags(), 'type', 'type' ) );
		$found = $news + $found;
		$type  = (string) key( $found );
		remember(
			array(
				'type'   => $type,
				'values' => $found[ $type ],
			)
		);
		$others = array_map( static function ( $other ) { return services()[ $other ]['name']; }, array_diff( array_keys( $news ), array( $type ) ) );
		/* translators: %s: name of a service. */
		$text = sprintf( __( 'It is %s. Check, then add it.', 'openplug-tags' ), services()[ $type ]['name'] );
		/* translators: %s: names of services. */
		$text .= $others ? ' ' . sprintf( __( 'In the same code there is also: %s. Paste it again for that one.', 'openplug-tags' ), implode( ', ', $others ) ) : '';
		settings()->finish( 'tags', $text, 'info', array( 'tag' => 'new-' . $type ) );
	}
	if ( false === strpos( $code, '<' ) ) {
		settings()->finish( 'tags', __( 'We don\'t recognize this ID: many services use only numbers. Choose the service below.', 'openplug-tags' ), 'warning' );
	}
	if ( ! may_code() ) {
		settings()->finish( 'tags', __( 'We don\'t know this service, and your role may not add codes of its own.', 'openplug-tags' ), 'error' );
	}
	remember(
		array(
			'type'   => 'code',
			'values' => array( 'code' => $code ),
		)
	);
	settings()->finish( 'tags', __( 'We don\'t know this service, so it is added as a code of yours. Say what it is for.', 'openplug-tags' ), 'info', array( 'tag' => 'new-code' ) );
}

/**
 * Brings the tags of other plugins.
 */
function handle_import() {
	settings()->verify( 'openplug_tags_import' );
	$done = import_tags( isset( $_POST['keys'] ) ? array_map( 'sanitize_key', (array) $_POST['keys'] ) : array() );
	/* translators: %s: number of tags. */
	settings()->finish( 'tags', is_wp_error( $done ) ? $done->get_error_message() : sprintf( _n( '%s tag is here.', '%s tags are here.', $done, 'openplug-tags' ), number_format_i18n( $done ) ), is_wp_error( $done ) ? 'error' : 'success' );
}

/**
 * Remembers what the panel on the site has found.
 */
function ajax_seen() {
	check_ajax_referer( 'openplug_tags_seen' );
	$banner = sanitize_key( sent( 'banner' ) );
	if ( ! current_user_can( 'manage_options' ) || ! in_array( $banner, array( 'openplug', 'api', 'google', 'free', 'unknown' ), true ) ) {
		wp_send_json_error( null, 403 );
	}
	update_option(
		SEEN,
		array(
			'time'   => time(),
			'banner' => $banner,
			'twice'  => isset( $_POST['twice'] ) ? array_values( array_intersect( array_map( 'sanitize_key', (array) $_POST['twice'] ), array_map( 'strval', array_keys( tags() ) ) ) ) : array(),
		),
		false
	);
	wp_send_json_success();
}
