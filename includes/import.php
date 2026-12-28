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
	// Codes pasted in a box for the head of the page: what we recognize becomes a tag, the rest stays there.
	foreach ( array(
		array( 'WPCode', 'insert-headers-and-footers/ihaf.php', 'ihaf_insert_header' ),
		array( 'WPCode', 'insert-headers-and-footers/ihaf.php', 'ihaf_insert_body' ),
		array( 'WPCode', 'insert-headers-and-footers/ihaf.php', 'ihaf_insert_footer' ),
	) as $one ) {
		list( $from, $file, $option ) = $one;
		$code                         = $read( $option );
		if ( '' === $code ) {
			continue;
		}
		$on = is_on( $file );
		foreach ( read_box( wp_unslash( $code ) ) as $tag ) { // It keeps them with slashes.
			$list[] = compact( 'from', 'file', 'on' ) + array( 'tag' => $tag );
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
 * The tags in a box where somebody has pasted codes, one under the other: those of the services we know.
 *
 * @param string $code What is in the box.
 * @return array[] Tags.
 */
function read_box( $code ) {
	$tags = array();
	foreach ( preg_split( '~(<!--.*?-->|<(script|noscript|style)\b.*?</\2\s*>)~is', $code, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY ) as $piece ) {
		if ( 0 === strpos( $piece, '<!--' ) ) {
			continue;
		}
		foreach ( recognize( $piece ) as $type => $values ) {
			$tags[ $type . implode( ' ', $values ) ] = compact( 'type', 'values' );
		}
	}
	return array_values( $tags );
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
