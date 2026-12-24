<?php
/**
 * The tags of the site: reading them, checking them, saving them.
 *
 * @package OpenPlug\Tags
 */

namespace OpenPlug\Tags;

defined( 'ABSPATH' ) || exit;

/**
 * The tags.
 *
 * @return array[] By key: type, name, on, purpose, values, place (head, body or footer, for a code), pages (all, only or
 *                 except) and paths.
 */
function tags() {
	$tags = get_option( TAGS );
	return is_array( $tags ) ? $tags : array();
}

/**
 * Whether who is signed in may write a code by hand.
 *
 * @return bool
 */
function may_code() {
	return current_user_can( 'manage_options' ) && current_user_can( 'unfiltered_html' );
}

/**
 * Checks a tag.
 *
 * @param array $tag See tags(). What is missing takes its usual value.
 * @return array|\WP_Error Clean.
 */
function check_tag( array $tag ) {
	$services = services();
	$type     = isset( $tag['type'] ) ? (string) $tag['type'] : '';
	if ( ! isset( $services[ $type ] ) ) {
		return new \WP_Error( 'openplug_type', __( 'Choose one of the services. Nothing was saved.', 'openplug-tags' ), array( 'status' => 400 ) );
	}
	if ( 'code' === $type && ! may_code() ) {
		return new \WP_Error( 'openplug_code', __( 'Your role may not write codes: it takes an administrator who may write HTML without limits. Nothing was saved.', 'openplug-tags' ), array( 'status' => 403 ) );
	}
	$service = $services[ $type ];
	$values  = array();
	foreach ( $service['fields'] as $name => $field ) {
		$value = isset( $tag['values'][ $name ] ) && is_scalar( $tag['values'][ $name ] ) ? trim( (string) $tag['values'][ $name ] ) : '';
		if ( 'code' === $name ) {
			if ( '' === $value ) {
				return new \WP_Error( 'openplug_empty', __( 'Paste the code. Nothing was saved.', 'openplug-tags' ), array( 'status' => 400 ) );
			}
			if ( strlen( $value ) > 100000 || preg_match( '/<\?(?:php|=)/i', $value ) ) {
				return new \WP_Error( 'openplug_code', __( 'Here goes a code for the pages, in HTML: not PHP, and no longer than 100 KB. Nothing was saved.', 'openplug-tags' ), array( 'status' => 400 ) );
			}
			$values[ $name ] = $value;
			continue;
		}
		if ( '' === $value && ! empty( $field['optional'] ) ) {
			$values[ $name ] = '';
			continue;
		}
		if ( ! empty( $field['optional'] ) ) {
			$value = false !== strpos( $value, '/' ) ? substr( $value, strrpos( $value, '/' ) + 1 ) : $value; // AW-123/label.
			if ( ! preg_match( '/^[A-Za-z0-9_-]{4,40}$/D', $value ) ) {
				/* translators: %s: name of a field. */
				return new \WP_Error( 'openplug_field', sprintf( __( '“%s” is not right: it is a word of letters and numbers. Nothing was saved.', 'openplug-tags' ), $field['label'] ), array( 'status' => 400 ) );
			}
			$values[ $name ] = $value;
			continue;
		}
		if ( ! preg_match( $field['form'], $value ) ) {
			$whole = recognize( $value ); // Somebody has pasted all the code: the ID is in it.
			$loose = isset( $whole[ $type ][ $name ] ) ? $whole[ $type ][ $name ] : ( 'url' === $name ? trailingslashit( $value ) : strtoupper( $value ) );
			if ( ! preg_match( $field['form'], $loose ) ) {
				/* translators: 1: name of a field, 2: example of a right value. */
				return new \WP_Error( 'openplug_field', sprintf( __( '“%1$s” is not right: it looks like %2$s. Nothing was saved.', 'openplug-tags' ), $field['label'], $field['example'] ), array( 'status' => 400 ) );
			}
			$value = $loose;
		}
		$values[ $name ] = $value;
	}
	$pages = isset( $tag['pages'] ) && in_array( $tag['pages'], array( 'only', 'except' ), true ) ? $tag['pages'] : 'all';
	$paths = 'all' === $pages ? array() : clean_paths( isset( $tag['paths'] ) ? $tag['paths'] : array() );
	if ( 'all' !== $pages && ! $paths ) {
		return new \WP_Error( 'openplug_pages', __( 'Write the address of at least one page, or choose all pages. Nothing was saved.', 'openplug-tags' ), array( 'status' => 400 ) );
	}
	$name = isset( $tag['name'] ) ? trim( sanitize_text_field( $tag['name'] ) ) : '';
	return array(
		'type'    => $type,
		'name'    => '' === $name ? $service['name'] : mb_substr( $name, 0, 100 ),
		'on'      => ! isset( $tag['on'] ) || $tag['on'] ? 1 : 0,
		'purpose' => isset( $tag['purpose'], purposes()[ $tag['purpose'] ] ) ? $tag['purpose'] : $service['purpose'],
		'values'  => $values,
		'place'   => 'code' === $type && isset( $tag['place'] ) && in_array( $tag['place'], array( 'body', 'footer' ), true ) ? $tag['place'] : 'head',
		'pages'   => $pages,
		'paths'   => $paths,
	);
}

/**
 * Addresses of pages, from the root of the site. A star at the end stands for all those that begin so.
 *
 * @param string[]|string $paths Addresses, or one for each line.
 * @return string[]
 */
function clean_paths( $paths ) {
	$clean = array();
	foreach ( is_array( $paths ) ? $paths : preg_split( '/\R/', (string) $paths ) as $path ) {
		$path = trim( sanitize_text_field( (string) $path ) );
		if ( '' === $path ) {
			continue;
		}
		$path    = (string) preg_replace( '~^(?:https?:)?//[^/]+~i', '', $path );
		$path    = (string) strtok( '/' . ltrim( $path, '/' ), '?#' );
		$clean[] = rawurldecode( $path );
	}
	return array_slice( array_values( array_unique( $clean ) ), 0, 200 );
}

/**
 * Whether an address is one of a list.
 *
 * @param string   $path  Address, from the root of the site.
 * @param string[] $paths List.
 * @return bool
 */
function is_among( $path, array $paths ) {
	$path = trailingslashit( rawurldecode( $path ) );
	foreach ( $paths as $one ) {
		if ( '*' === substr( $one, -1 ) ? 0 === strpos( $path, substr( $one, 0, -1 ) ) : trailingslashit( $one ) === $path ) {
			return true;
		}
	}
	return false;
}

/**
 * Saves a tag.
 *
 * @param array  $tag See tags().
 * @param string $key Which one, or empty for a new one.
 * @return string|\WP_Error Its key.
 */
function save_tag( array $tag, $key = '' ) {
	$tags = tags();
	if ( '' !== $key && ! isset( $tags[ $key ] ) ) {
		return no_tag();
	}
	if ( '' !== $key && 'code' === $tags[ $key ]['type'] && ! may_code() ) {
		return new \WP_Error( 'openplug_code', __( 'Your role may not change codes. Nothing was saved.', 'openplug-tags' ), array( 'status' => 403 ) );
	}
	$tag = check_tag( $tag );
	if ( is_wp_error( $tag ) ) {
		return $tag;
	}
	foreach ( $tags as $other => $one ) {
		if ( (string) $other !== $key && 'code' !== $tag['type'] && $one['type'] === $tag['type'] && $one['values'] === $tag['values'] ) {
			/* translators: %s: name of a tag. */
			return new \WP_Error( 'openplug_twice', sprintf( __( 'This one is already here, as “%s”: twice, it would count every visit twice. Nothing was saved.', 'openplug-tags' ), $one['name'] ), array( 'status' => 409 ) );
		}
	}
	$key          = '' === $key ? 't' . strtolower( wp_generate_password( 8, false ) ) : $key;
	$tags[ $key ] = $tag;
	update_option( TAGS, $tags );
	refresh_pages();
	return $key;
}

/**
 * Deletes a tag.
 *
 * @param string $key Which one.
 * @return array|\WP_Error What it was.
 */
function delete_tag( $key ) {
	$tags = tags();
	if ( ! isset( $tags[ $key ] ) ) {
		return no_tag();
	}
	$tag = $tags[ $key ];
	unset( $tags[ $key ] );
	update_option( TAGS, $tags );
	refresh_pages();
	return $tag;
}

/**
 * The answer when a tag is not there.
 *
 * @return \WP_Error
 */
function no_tag() {
	return new \WP_Error( 'openplug_no_tag', __( 'This tag is no longer there. Nothing has changed.', 'openplug-tags' ), array( 'status' => 404 ) );
}

/**
 * Empties the caches of the pages, which hold the tags of before.
 */
function refresh_pages() {
	foreach ( array( '\\OpenPlug\\Cache\\purge_all', 'wp_cache_clear_cache', 'w3tc_flush_all', 'rocket_clean_domain', 'wpfc_clear_all_cache', 'sg_cachepress_purge_cache', 'wphb_clear_page_cache' ) as $function ) {
		if ( function_exists( $function ) ) {
			call_user_func( $function );
		}
	}
	foreach ( array( 'cache_enabler_clear_complete_cache', 'litespeed_purge_all', 'breeze_clear_all_cache' ) as $action ) {
		do_action( $action ); // phpcs:ignore WordPress.NamingConventions -- Actions the page caches listen to.
	}
}
add_action( 'update_option_openplug_tags', __NAMESPACE__ . '\\refresh_pages', 20 );

add_action( 'update_option_' . TAGS, __NAMESPACE__ . '\\remember_tags', 10, 2 );
add_action(
	'add_option_' . TAGS,
	static function ( $name, $tags ) {
		remember_tags( array(), $tags );
	},
	10,
	2
);

/**
 * Tells the history how to go back.
 *
 * @param mixed $old Tags before.
 * @param mixed $new Tags now.
 */
function remember_tags( $old, $new ) {
	$old   = (array) $old;
	$new   = (array) $new;
	$words = static function ( $tag, $field ) {
		$value = isset( $tag[ $field ] ) ? $tag[ $field ] : '';
		return 'on' === $field && $tag ? ( $value ? __( 'On', 'openplug-tags' ) : __( 'Off', 'openplug-tags' ) ) : implode( ', ', array_filter( (array) $value, 'is_scalar' ) );
	};
	$names = array(
		'name'    => __( 'Name', 'openplug-tags' ),
		'on'      => __( 'On', 'openplug-tags' ),
		'values'  => __( 'Settings', 'openplug-tags' ),
		'purpose' => __( 'Purpose', 'openplug-tags' ),
		'pages'   => __( 'Pages', 'openplug-tags' ),
		'paths'   => __( 'Addresses', 'openplug-tags' ),
	);
	foreach ( array_keys( $old + $new ) as $key ) {
		$was = isset( $old[ $key ] ) ? $old[ $key ] : null;
		$now = isset( $new[ $key ] ) ? $new[ $key ] : null;
		if ( $was === $now ) {
			continue;
		}
		$lines = array();
		foreach ( $was && $now ? $names : array() as $field => $name ) {
			if ( $words( $was, $field ) !== $words( $now, $field ) ) {
				$lines[] = array( $name, $words( $was, $field ), $words( $now, $field ) );
			}
		}
		History::way( 'openplug-tags/put-tags', array( 'rows' => array( array( $key, $was ) ) ), $lines, array( 'tag-' . $key => $now ? $now['name'] : $was['name'] ) );
	}
}

/**
 * Puts back tags as they were.
 *
 * @param array $input rows: key, and the tag, or null when there was none.
 * @return array|\WP_Error
 */
function put_tags( array $input ) {
	$tags = tags();
	foreach ( array_reverse( $input['rows'] ) as $row ) {
		list( $key, $tag ) = $row;
		if ( ! may_code() && in_array( 'code', array( isset( $tags[ $key ] ) ? $tags[ $key ]['type'] : '', $tag ? $tag['type'] : '' ), true ) ) {
			return new \WP_Error( 'openplug_code', __( 'Your role may not change codes. Nothing was saved.', 'openplug-tags' ), array( 'status' => 403 ) );
		}
		$tags[ $key ] = $tag;
	}
	update_option( TAGS, array_filter( $tags ) );
	refresh_pages();
	return array( 'done' => true );
}
