<?php
/**
 * The services we know: what they ask for, what they are for, and how their code looks when it is pasted.
 *
 * How each one starts, and what it is told, is in assets/tags.js.
 *
 * @package OpenPlug\Tags
 */

namespace OpenPlug\Tags;

defined( 'ABSPATH' ) || exit;

/**
 * Every service.
 *
 * @return array[] By type: name, known (what a cookie banner calls it, if another name), text, purpose, where (page of the service with the ID) and fields: label, form (what a
 *                 right one looks like), paste (how to find it in a code), example, help, optional.
 */
function services() {
	static $services = null;
	if ( null !== $services ) {
		return $services;
	}
	$label    = static function ( $what ) {
		return array(
			'label'    => $what,
			'optional' => true,
		);
	};
	$services = array(
		'ga4'       => array(
			'name'    => 'Google Analytics',
			'text'    => __( 'How many visitors, from where, and what they look at.', 'openplug-tags' ),
			'purpose' => 'statistics',
			'where'   => __( 'In Google Analytics: Admin, Data streams, your site, Measurement ID.', 'openplug-tags' ),
			'fields'  => array(
				'id' => array(
					'label'   => __( 'Measurement ID', 'openplug-tags' ),
					'form'    => '/^G-[A-Z0-9]{6,14}$/',
					'paste'   => '/\b(G-[A-Z0-9]{6,14})\b/',
					'example' => 'G-ABC123DEF4',
				),
			),
		),
		'gtm'       => array(
			'name'    => 'Google Tag Manager',
			'text'    => __( 'A container where you or your agency manage all the tags.', 'openplug-tags' ),
			'purpose' => 'statistics marketing',
			'where'   => __( 'In Tag Manager: at the top, beside the name of the container.', 'openplug-tags' ),
			'fields'  => array(
				'id' => array(
					'label'   => __( 'Container ID', 'openplug-tags' ),
					'form'    => '/^GTM-[A-Z0-9]{4,12}$/',
					'paste'   => '/\b(GTM-[A-Z0-9]{4,12})\b/',
					'example' => 'GTM-ABC1234',
				),
			),
		),
		'ads'       => array(
			'name'    => 'Google Ads',
			'text'    => __( 'Which ads bring forms, calls and orders.', 'openplug-tags' ),
			'purpose' => 'marketing',
			'where'   => __( 'In Google Ads: Goals, Conversions, your conversion, Tag setup. The label is what comes after the slash in “send_to”.', 'openplug-tags' ),
			'fields'  => array(
				'id'       => array(
					'label'   => __( 'Conversion ID', 'openplug-tags' ),
					'form'    => '/^AW-\d{8,12}$/',
					'paste'   => '/\b(AW-\d{8,12})\b/',
					'example' => 'AW-123456789',
				),
				'form'     => $label( __( 'Label for a form sent', 'openplug-tags' ) ),
				'contact'  => $label( __( 'Label for a click on phone, WhatsApp or email', 'openplug-tags' ) ),
				'purchase' => $label( __( 'Label for an order', 'openplug-tags' ) ),
			),
		),
		'meta'      => array(
			'name'    => 'Meta Pixel',
			'text'    => __( 'For the ads on Facebook and Instagram.', 'openplug-tags' ),
			'purpose' => 'marketing',
			'where'   => __( 'In Meta Events Manager: Data sources, your pixel, Settings.', 'openplug-tags' ),
			'fields'  => array(
				'id' => array(
					'label'   => __( 'Pixel ID', 'openplug-tags' ),
					'form'    => '/^\d{12,20}$/',
					'paste'   => '/fbq\(\s*["\']init["\']\s*,\s*["\'](\d{12,20})["\']/',
					'example' => '123456789012345',
				),
			),
		),
		'tiktok'    => array(
			'name'    => 'TikTok Pixel',
			'known'   => 'TikTok',
			'text'    => __( 'For the ads on TikTok.', 'openplug-tags' ),
			'purpose' => 'marketing',
			'where'   => __( 'In TikTok Ads Manager: Tools, Events, Web events.', 'openplug-tags' ),
			'fields'  => array(
				'id' => array(
					'label'   => __( 'Pixel ID', 'openplug-tags' ),
					'form'    => '/^[A-Z0-9]{16,24}$/',
					'paste'   => '/ttq\.load\(\s*["\']([A-Z0-9]{16,24})["\']/',
					'example' => 'C1ABCDEFGHIJ2KLMNOP3',
				),
			),
		),
		'linkedin'  => array(
			'name'    => 'LinkedIn Insight Tag',
			'known'   => 'LinkedIn',
			'text'    => __( 'For the ads on LinkedIn.', 'openplug-tags' ),
			'purpose' => 'marketing',
			'where'   => __( 'In LinkedIn Campaign Manager: Data, Signals manager, Insight Tag. The number of a conversion is in its image tag, after “conversionId”.', 'openplug-tags' ),
			'fields'  => array(
				'id'       => array(
					'label'   => __( 'Partner ID', 'openplug-tags' ),
					'form'    => '/^\d{4,10}$/',
					'paste'   => '/_linkedin_partner_id\s*=\s*["\'](\d{4,10})["\']/',
					'example' => '1234567',
				),
				'form'     => $label( __( 'Conversion ID for a form sent', 'openplug-tags' ) ),
				'contact'  => $label( __( 'Conversion ID for a click on phone, WhatsApp or email', 'openplug-tags' ) ),
				'purchase' => $label( __( 'Conversion ID for an order', 'openplug-tags' ) ),
			),
		),
		'pinterest' => array(
			'name'    => 'Pinterest Tag',
			'known'   => 'Pinterest',
			'text'    => __( 'For the ads on Pinterest.', 'openplug-tags' ),
			'purpose' => 'marketing',
			'where'   => __( 'In Pinterest Ads: Conversions, Tag manager.', 'openplug-tags' ),
			'fields'  => array(
				'id' => array(
					'label'   => __( 'Tag ID', 'openplug-tags' ),
					'form'    => '/^\d{10,16}$/',
					'paste'   => '/pintrk\(\s*["\']load["\']\s*,\s*["\'](\d{10,16})["\']/',
					'example' => '2612345678901',
				),
			),
		),
		'bing'      => array(
			'name'    => 'Microsoft Advertising',
			'text'    => __( 'For the ads on Bing (UET tag).', 'openplug-tags' ),
			'purpose' => 'marketing',
			'where'   => __( 'In Microsoft Advertising: Tools, UET tag.', 'openplug-tags' ),
			'fields'  => array(
				'id' => array(
					'label'   => __( 'Tag ID', 'openplug-tags' ),
					'form'    => '/^\d{6,12}$/',
					'paste'   => '/\bti\s*:\s*["\'](\d{6,12})["\']/',
					'example' => '12345678',
				),
			),
		),
		'clarity'   => array(
			'name'    => 'Microsoft Clarity',
			'text'    => __( 'Recordings of the visits, and maps of the clicks. Free.', 'openplug-tags' ),
			'purpose' => 'statistics',
			'where'   => __( 'In Clarity: Settings, Overview, Project ID.', 'openplug-tags' ),
			'fields'  => array(
				'id' => array(
					'label'   => __( 'Project ID', 'openplug-tags' ),
					'form'    => '/^[a-z0-9]{8,14}$/',
					'paste'   => '~["\']clarity["\']\s*,\s*["\']script["\']\s*,\s*["\']([a-z0-9]{8,14})["\']|clarity\.ms/tag/([a-z0-9]{8,14})~',
					'example' => 'abcd1234ef',
				),
			),
		),
		'hotjar'    => array(
			'name'    => 'Hotjar',
			'text'    => __( 'Recordings of the visits, maps of the clicks and small surveys.', 'openplug-tags' ),
			'purpose' => 'statistics',
			'where'   => __( 'In Hotjar: Sites and organizations, the number beside your site.', 'openplug-tags' ),
			'fields'  => array(
				'id' => array(
					'label'   => __( 'Site ID', 'openplug-tags' ),
					'form'    => '/^\d{5,9}$/',
					'paste'   => '/\bhjid\s*:\s*(\d{5,9})/',
					'example' => '1234567',
				),
			),
		),
		'matomo'    => array(
			'name'    => 'Matomo',
			'text'    => __( 'Statistics on a server of yours, or on theirs.', 'openplug-tags' ),
			'purpose' => 'statistics',
			'where'   => __( 'In Matomo: Administration, Websites, Tracking code.', 'openplug-tags' ),
			'fields'  => array(
				'url' => array(
					'label'   => __( 'Address of Matomo', 'openplug-tags' ),
					'form'    => '~^https://[^\s"\'<>]+/$~',
					'paste'   => '~var\s+u\s*=\s*["\']((?:https:)?//[^"\'\s]+/)["\']~',
					'example' => 'https://stats.example.com/',
				),
				'id'  => array(
					'label'   => __( 'Number of the site', 'openplug-tags' ),
					'form'    => '/^\d{1,6}$/',
					'paste'   => '/setSiteId["\']\s*,\s*["\'](\d{1,6})["\']/',
					'example' => '1',
				),
			),
		),
		'code'      => array(
			'name'    => __( 'Your own code', 'openplug-tags' ),
			'text'    => __( 'Any other service that gives you a code to paste: chat, verification, surveys.', 'openplug-tags' ),
			'purpose' => 'marketing',
			'where'   => '',
			'fields'  => array(
				'code' => array(
					'label' => __( 'Code', 'openplug-tags' ),
				),
			),
		),
	);
	return $services;
}

/**
 * What a tag can be for.
 *
 * @return array[] Name and what it means.
 */
function purposes() {
	return array(
		'statistics'           => array( __( 'Statistics', 'openplug-tags' ), __( 'It starts after a yes to statistics.', 'openplug-tags' ) ),
		'marketing'            => array( __( 'Marketing', 'openplug-tags' ), __( 'It starts after a yes to marketing.', 'openplug-tags' ) ),
		'statistics marketing' => array( __( 'Statistics or marketing', 'openplug-tags' ), __( 'It starts after a yes to one of them. For a container with tags of both kinds: inside it, each must ask for its own consent.', 'openplug-tags' ) ),
		'preferences'          => array( __( 'Preferences', 'openplug-tags' ), __( 'It starts after a yes to preferences.', 'openplug-tags' ) ),
		'none'                 => array( __( 'It needs no consent', 'openplug-tags' ), __( 'It starts at once, for everyone. Right for a code that verifies the site, or that leaves nothing on the visitor\'s device.', 'openplug-tags' ) ),
	);
}

/**
 * The IDs inside a code that somebody has pasted.
 *
 * @param string $text Text.
 * @return array[] By type: values.
 */
function recognize( $text ) {
	$found = array();
	foreach ( services() as $type => $service ) {
		$values = array();
		foreach ( $service['fields'] as $name => $field ) {
			if ( empty( $field['paste'] ) ) {
				continue;
			}
			if ( ! preg_match( $field['paste'], $text, $match ) ) {
				$values = array();
				break;
			}
			$values[ $name ] = 0 === strpos( end( $match ), '//' ) ? 'https:' . end( $match ) : end( $match );
		}
		if ( $values ) {
			$found[ $type ] = $values;
		}
	}
	return $found;
}
