<?php
/**
 * Tags written in other plugins: finds them, and brings them here. The other plugins are not changed.
 *
 * @package OpenPlug\Tags
 */

namespace OpenPlug\Tags;

defined( 'ABSPATH' ) || exit;

/**
 * The tags other plugins have in their settings.
 *
 * @return array[] By key: from (name of the plugin), on (whether it is active) and tag. Those already here are left out.
 */
function importable() {
	$read = static function ( $option, ...$path ) {
		$value = get_option( $option );
		foreach ( $path as $key ) {
			$value = is_array( $value ) && isset( $value[ $key ] ) ? $value[ $key ] : null;
		}
		$value = is_array( $value ) ? reset( $value ) : $value;
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	};
	$list = array();
	foreach ( array(
		array( 'Site Kit', 'google-site-kit/google-site-kit.php', 'ga4', $read( 'googlesitekit_analytics-4_settings', 'measurementID' ) ),
		array( 'Site Kit', 'google-site-kit/google-site-kit.php', 'gtm', $read( 'googlesitekit_tagmanager_settings', 'containerID' ) ),
		array( 'Site Kit', 'google-site-kit/google-site-kit.php', 'ads', $read( 'googlesitekit_ads_settings', 'conversionID' ) ),
		array( 'GTM4WP', 'duracelltomi-google-tag-manager/duracelltomi-google-tag-manager-for-wordpress.php', 'gtm', $read( 'gtm4wp-options', 'gtm-code' ) ),
		array( 'PixelYourSite', 'pixelyoursite/facebook-pixel-master.php', 'meta', $read( 'pys_facebook', 'pixel_id' ) ),
		array( 'PixelYourSite', 'pixelyoursite/facebook-pixel-master.php', 'ga4', $read( 'pys_ga', 'tracking_id' ) ),
		array( 'PixelYourSite', 'pixelyoursite/facebook-pixel-master.php', 'gtm', $read( 'pys_gtm', 'gtm_id' ) ),
		array( 'MonsterInsights', 'google-analytics-for-wordpress/googleanalytics.php', 'ga4', $read( 'monsterinsights_site_profile', 'v4' ) ),
		array( 'MonsterInsights', 'google-analytics-for-wordpress/googleanalytics.php', 'ga4', $read( 'monsterinsights_site_profile', 'manual_v4' ) ), // Written by hand.
		array( 'GA Google Analytics', 'ga-google-analytics/ga-google-analytics.php', 'ga4', $read( 'gap_options', 'gap_id' ) ),
		array( 'Microsoft Clarity', 'microsoft-clarity/clarity.php', 'clarity', $read( 'clarity_project_id' ) ),
		array( 'Hotjar', 'hotjar/hotjar.php', 'hotjar', $read( 'hotjar_site_id' ) ),
	) as $one ) {
		list( $from, $file, $type, $id ) = $one;
		$form                            = services()[ $type ]['fields']['id']['form'];
		foreach ( preg_split( '/[\s,;]+/', $id, -1, PREG_SPLIT_NO_EMPTY ) as $each ) {
			if ( preg_match( $form, $each ) ) {
				$list[] = array(
					'from' => $from,
					'file' => $file,
					'on'   => is_on( $file ),
					'tag'  => array(
						'type'   => $type,
						'values' => array( 'id' => $each ),
					),
				);
			}
		}
	}
	// Codes pasted in a box for the head of the page: what we recognize becomes a tag, the rest stays a code.
	foreach ( array(
		array( 'WPCode', 'insert-headers-and-footers/ihaf.php', 'ihaf_insert_header', 'head' ),
		array( 'WPCode', 'insert-headers-and-footers/ihaf.php', 'ihaf_insert_body', 'body' ),
		array( 'WPCode', 'insert-headers-and-footers/ihaf.php', 'ihaf_insert_footer', 'footer' ),
	) as $one ) {
		list( $from, $file, $option, $place ) = $one;
		$code                                 = $read( $option );
		if ( '' === $code ) {
			continue;
		}
		$on = is_on( $file );
		foreach ( read_box( wp_unslash( $code ), $place ) as $tag ) { // It keeps them with slashes.
			$list[] = compact( 'from', 'file', 'on' ) + array( 'tag' => $tag + ( 'code' === $tag['type'] ? array( 'name' => $from ) : array() ) );
		}
	}
	$news = array();
	foreach ( $list as $one ) {
		$there = false;
		foreach ( tags() as $tag ) {
			$there = $there || ( $tag['type'] === $one['tag']['type'] && ! array_diff_assoc( $one['tag']['values'], $tag['values'] ) );
		}
		if ( ! $there ) {
			$news[ substr( md5( wp_json_encode( $one['tag'] ) ), 0, 12 ) ] = $one;
		}
	}
	return $news;
}

/**
 * Whether a plugin is on, for this site or for the whole network.
 *
 * @param string $file Its main file.
 * @return bool
 */
function is_on( $file ) {
	return in_array( $file, (array) get_option( 'active_plugins', array() ), true ) || ( is_multisite() && isset( get_site_option( 'active_sitewide_plugins', array() )[ $file ] ) );
}

/**
 * The tags in a box where somebody has pasted codes, one under the other. Nothing is left behind: what we don't recognize
 * stays a code.
 *
 * @param string $code  What is in the box.
 * @param string $place head, body or footer.
 * @return array[] Tags.
 */
function read_box( $code, $place ) {
	$tags = array();
	$rest = array( 'none' => '', 'marketing' => '' ); // By purpose.
	foreach ( preg_split( '~(<!--.*?-->|<(script|noscript|style)\b.*?</\2\s*>)~is', $code, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY ) as $piece ) {
		if ( '' === trim( $piece ) || 0 === strpos( $piece, '<!--' ) || preg_match( '~^(?:script|noscript|style)$~i', $piece ) ) {
			continue;
		}
		$found = recognize( $piece );
		foreach ( $found as $type => $values ) {
			$tags[ $type . implode( ' ', $values ) ] = compact( 'type', 'values' );
		}
		if ( ! $found && ! is_of( $piece, wp_list_pluck( $tags, 'type' ) ) ) {
			$rest[ is_mark( $piece ) ? 'none' : 'marketing' ] .= trim( $piece ) . "\n";
		}
	}
	foreach ( may_code() ? array_filter( $rest ) : array() as $purpose => $code ) {
		$tags[] = array(
			'type'    => 'code',
			'values'  => array( 'code' => trim( $code ) ),
			'purpose' => $purpose,
			'place'   => $place,
		);
	}
	return array_values( $tags );
}

/**
 * Whether a piece of code is only a mark in the head, as those that verify the site, or a style: it must be there for
 * everybody. Not when it takes something from another server, as a font: that waits for a yes.
 *
 * @param string $piece Piece.
 * @return bool
 */
function is_mark( $piece ) {
	$rest = preg_replace( '~<meta\b[^>]*>~i', '', $piece );
	$own  = preg_quote( (string) wp_parse_url( home_url(), PHP_URL_HOST ), '~' );
	return ! preg_match( '~<(?!/?(?:link|style)\b)[a-z]~i', preg_replace( '~<style\b.*?</style\s*>~is', '', $rest ) )
		&& ! preg_match( '~//(?!(?:' . $own . '|www\.w3\.org)(?![\w.-]))[\w\[]~i', $rest );
}

/**
 * Whether a piece of code only goes with a service we have already recognized: the second half of its code, or its picture for
 * who has no JavaScript.
 *
 * @param string   $piece Piece.
 * @param string[] $types Types of the services recognized so far.
 * @return bool
 */
function is_of( $piece, array $types ) {
	$hosts = array(
		'ga4'       => 'googletagmanager.com/gtag/',
		'ads'       => 'googletagmanager.com/gtag/',
		'gtm'       => 'googletagmanager.com/ns.html',
		'meta'      => 'facebook.com/tr',
		'tiktok'    => 'analytics.tiktok.com',
		'linkedin'  => 'licdn.com|ads.linkedin.com',
		'pinterest' => 'ct.pinterest.com|s.pinimg.com/ct/',
		'bing'      => 'bat.bing.com',
		'clarity'   => 'clarity.ms',
		'hotjar'    => 'static.hotjar.com',
		'matomo'    => 'matomo.php|matomo.js',
	);
	foreach ( array_intersect_key( $hosts, array_flip( $types ) ) as $pieces ) {
		foreach ( explode( '|', $pieces ) as $address ) {
			if ( false !== strpos( $piece, $address ) ) {
				return true;
			}
		}
	}
	return false;
}

/**
 * Brings some of them. They arrive turned off when the other plugin is on, or every visit would count twice.
 *
 * @param string[] $keys Which ones, from importable().
 * @return int|\WP_Error How many.
 */
function import_tags( array $keys ) {
	$count = 0;
	$came  = (array) settings()->get( '_from' );
	foreach ( array_intersect_key( importable(), array_flip( $keys ) ) as $one ) {
		$done = save_tag( array( 'on' => $one['on'] ? 0 : 1 ) + $one['tag'] );
		if ( is_wp_error( $done ) ) {
			return $done;
		}
		$came[ $one['file'] ][] = $done;
		++$count;
	}
	settings()->update( array( '_from' => $came ) );
	return $count ? $count : new \WP_Error( 'openplug_none', __( 'Choose at least one. Nothing has changed.', 'openplug-tags' ), array( 'status' => 400 ) );
}
