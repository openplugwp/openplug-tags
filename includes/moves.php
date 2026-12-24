<?php
/**
 * What comes here from other plugins. The page that does it is in move.php.
 *
 * @package OpenPlug\Tags
 */

namespace OpenPlug\Tags;

defined( 'ABSPATH' ) || exit;

/**
 * Codes of statistics and advertising written in other plugins.
 *
 * @return array[] See sdk/INTERFACE.md.
 */
function moves() {
	$moves = array();
	$list  = array();
	foreach ( importable() as $key => $one ) {
		$list[ $one['from'] ]['file']   = $one['file'];
		$list[ $one['from'] ]['keys'][] = $key;
	}
	$brought = (array) settings()->get( '_from' ); // Our tags that came from there, by file.
	foreach ( $brought as $file => $keys ) {
		$name           = array_search( $file, tag_plugins(), true );
		$list          += array( $name => array( 'file' => $file, 'keys' => array() ) );
	}
	foreach ( $list as $name => $found ) {
		$file                               = $found['file'];
		$came                               = isset( $brought[ $file ] ) ? array_values( array_intersect( $brought[ $file ], array_map( 'strval', array_keys( tags() ) ) ) ) : array();
		if ( ! $found['keys'] && ! $came ) {
			continue;
		}
		$many                               = $found['keys'] ? count( $found['keys'] ) : count( $came );
		$moves[ sanitize_title( $name ) ]   = array(
			'name'  => $name,
			'files' => array( $file ),
			/* translators: %s: number of codes. */
			'what'  => sprintf( _n( '%s code of statistics or advertising', '%s codes of statistics or advertising', $many, 'openplug-tags' ), number_format_i18n( $many ) ),
			'left'  => count( $found['keys'] ),
			'said'  => __( 'While the other plugin is on, the copies wait turned off, or every visit would count twice. They turn on by themselves when you turn it off from here.', 'openplug-tags' ),
			'url'   => settings()->url(),
			'copy'  => static function () use ( $found ) {
				$done = import_tags( $found['keys'] );
				return is_wp_error( $done ) ? $done : true;
			},
			'after' => static function () use ( $came ) {
				foreach ( $came as $key ) {
					$tag = tags()[ $key ];
					empty( $tag['on'] ) && save_tag( array( 'on' => 1 ) + $tag, $key );
				}
			},
		);
	}
	return $moves;
}

/**
 * Main files of the plugins whose codes we can read.
 *
 * @return string[] By name.
 */
function tag_plugins() {
	return array(
		'Site Kit'            => 'google-site-kit/google-site-kit.php',
		'GTM4WP'              => 'duracelltomi-google-tag-manager/duracelltomi-google-tag-manager-for-wordpress.php',
		'PixelYourSite'       => 'pixelyoursite/facebook-pixel-master.php',
		'MonsterInsights'     => 'google-analytics-for-wordpress/googleanalytics.php',
		'GA Google Analytics' => 'ga-google-analytics/ga-google-analytics.php',
		'Microsoft Clarity'   => 'microsoft-clarity/clarity.php',
		'Hotjar'              => 'hotjar/hotjar.php',
		'WPCode'              => 'insert-headers-and-footers/ihaf.php',
	);
}
