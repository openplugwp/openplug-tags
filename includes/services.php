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
		'x'         => array(
			'name'    => 'X Pixel',
			'known'   => 'X',
			'text'    => __( 'For the ads on X.', 'openplug-tags' ),
			'purpose' => 'marketing',
			'where'   => __( 'In X Ads: Tools, Events manager. The ID of an event begins with “tw-”.', 'openplug-tags' ),
			'fields'  => array(
				'id'       => array(
					'label'   => __( 'Pixel ID', 'openplug-tags' ),
					'form'    => '/^[a-z0-9]{4,10}$/',
					'paste'   => '/twq\(\s*["\'](?:config|init)["\']\s*,\s*["\']([a-z0-9]{4,10})["\']/',
					'example' => 'o1abc',
				),
				'form'     => $label( __( 'ID of the event for a form sent', 'openplug-tags' ) ),
				'contact'  => $label( __( 'ID of the event for a click on phone, WhatsApp or email', 'openplug-tags' ) ),
				'purchase' => $label( __( 'ID of the event for an order', 'openplug-tags' ) ),
			),
		),
		'snapchat'  => array(
			'name'    => 'Snapchat Pixel',
			'known'   => 'Snapchat',
			'text'    => __( 'For the ads on Snapchat.', 'openplug-tags' ),
			'purpose' => 'marketing',
			'where'   => __( 'In Snapchat Ads Manager: Events manager, your pixel, Set up.', 'openplug-tags' ),
			'fields'  => array(
				'id' => array(
					'label'   => __( 'Pixel ID', 'openplug-tags' ),
					'form'    => '/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/',
					'paste'   => '/snaptr\(\s*["\']init["\']\s*,\s*["\']([0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12})["\']/',
					'example' => '12345678-90ab-cdef-1234-567890abcdef',
				),
			),
		),
		'reddit'    => array(
			'name'    => 'Reddit Pixel',
			'known'   => 'Reddit',
			'text'    => __( 'For the ads on Reddit.', 'openplug-tags' ),
			'purpose' => 'marketing',
			'where'   => __( 'In Reddit Ads: Events manager, your pixel.', 'openplug-tags' ),
			'fields'  => array(
				'id' => array(
					'label'   => __( 'Pixel ID', 'openplug-tags' ),
					'form'    => '/^(?:a2|t2)_[a-z0-9]{4,20}$/',
					'paste'   => '/rdt\(\s*["\']init["\']\s*,\s*["\']((?:a2|t2)_[a-z0-9]{4,20})["\']/',
					'example' => 'a2_abc123def456',
				),
			),
		),
		'plausible' => array(
			'name'    => 'Plausible',
			'text'    => __( 'Simple statistics, without cookies.', 'openplug-tags' ),
			'purpose' => 'statistics',
			'where'   => __( 'In Plausible: Site settings, Site installation. It is in the address of the script.', 'openplug-tags' ),
			'fields'  => array(
				'id' => array(
					'label'   => __( 'Name of the script', 'openplug-tags' ),
					'form'    => '/^pa-[A-Za-z0-9_-]{8,40}$/',
					'paste'   => '~plausible\.io/js/(pa-[A-Za-z0-9_-]{8,40})\.js~',
					'example' => 'pa-AbCdEfGhIjKlMnOpQrStU',
				),
			),
		),
		'fathom'    => array(
			'name'    => 'Fathom',
			'text'    => __( 'Simple statistics, without cookies.', 'openplug-tags' ),
			'purpose' => 'statistics',
			'where'   => __( 'In Fathom: Settings, Sites, beside the name of your site.', 'openplug-tags' ),
			'fields'  => array(
				'id' => array(
					'label'   => __( 'Site ID', 'openplug-tags' ),
					'form'    => '/^[A-Z]{8}$/',
					'paste'   => '/data-site=["\']([A-Z]{8})["\']/',
					'example' => 'ABCDEFGH',
				),
			),
		),
		'umami'     => array(
			'name'    => 'Umami',
			'text'    => __( 'Simple statistics, without cookies. The version on their servers.', 'openplug-tags' ),
			'purpose' => 'statistics',
			'where'   => __( 'In Umami Cloud: Settings, Websites, Edit.', 'openplug-tags' ),
			'fields'  => array(
				'id' => array(
					'label'   => __( 'Website ID', 'openplug-tags' ),
					'form'    => '/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/',
					'paste'   => '~(?=[^>]*cloud\.umami\.is/)[^>]*data-website-id=["\']([0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12})["\']~',
					'example' => '12345678-90ab-cdef-1234-567890abcdef',
				),
			),
		),
		'hubspot'   => array(
			'name'    => 'HubSpot',
			'text'    => __( 'Visits, forms and chat, beside your contacts.', 'openplug-tags' ),
			'purpose' => 'marketing',
			'where'   => __( 'In HubSpot: Settings, Tracking code. It is in the code, before “.js”.', 'openplug-tags' ),
			'fields'  => array(
				'id' => array(
					'label'   => __( 'Address of the script', 'openplug-tags' ),
					'form'    => '~^js(?:-[a-z]{2}\d)?\.hs-scripts\.com/\d{2,12}$~',
					'paste'   => '~//(js(?:-[a-z]{2}\d)?\.hs-scripts\.com/\d{2,12})\.js~',
					'example' => 'js-eu1.hs-scripts.com/12345678',
				),
			),
		),
		'klaviyo'   => array(
			'name'    => 'Klaviyo',
			'text'    => __( 'Sign-up forms, and visits for your newsletters.', 'openplug-tags' ),
			'purpose' => 'marketing',
			'where'   => __( 'In Klaviyo: Settings, Account, API keys, Public API key.', 'openplug-tags' ),
			'fields'  => array(
				'id' => array(
					'label'   => __( 'Public key', 'openplug-tags' ),
					'form'    => '/^[A-Za-z0-9]{6}$/',
					'paste'   => '~static\.klaviyo\.com/onsite/js/(?:([A-Za-z0-9]{6})/klaviyo\.js|klaviyo\.js\?company_id=([A-Za-z0-9]{6})\b)~',
					'example' => 'AbC123',
				),
			),
		),
		'tawk'      => array(
			'name'    => 'Tawk.to',
			'text'    => __( 'A chat with your visitors.', 'openplug-tags' ),
			'purpose' => 'preferences',
			'where'   => __( 'In Tawk.to: Administration, Channels, Chat widget. It is in the code, after “embed.tawk.to”.', 'openplug-tags' ),
			'fields'  => array(
				'id' => array(
					'label'   => __( 'The two IDs of the chat', 'openplug-tags' ),
					'form'    => '~^[0-9a-f]{24}/[A-Za-z0-9]{4,20}$~',
					'paste'   => '~embed\.tawk\.to/([0-9a-f]{24}/[A-Za-z0-9]{4,20})~',
					'example' => '0123456789abcdef01234567/1abcdefgh',
				),
			),
		),
		'crisp'     => array(
			'name'    => 'Crisp',
			'text'    => __( 'A chat with your visitors.', 'openplug-tags' ),
			'purpose' => 'preferences',
			'where'   => __( 'In Crisp: Settings, Workspace settings, Setup instructions.', 'openplug-tags' ),
			'fields'  => array(
				'id' => array(
					'label'   => __( 'Website ID', 'openplug-tags' ),
					'form'    => '/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/',
					'paste'   => '/CRISP_WEBSITE_ID\s*=\s*["\']([0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12})["\']/',
					'example' => '12345678-90ab-cdef-1234-567890abcdef',
				),
			),
		),
		'tidio'     => array(
			'name'    => 'Tidio',
			'text'    => __( 'A chat with your visitors.', 'openplug-tags' ),
			'purpose' => 'preferences',
			'where'   => __( 'In Tidio: Settings, Installation. It is in the address of the script, before “.js”.', 'openplug-tags' ),
			'fields'  => array(
				'id' => array(
					'label'   => __( 'Public key', 'openplug-tags' ),
					'form'    => '/^[a-z0-9]{24,40}$/',
					'paste'   => '~code\.tidio\.co/([a-z0-9]{24,40})\.js~',
					'example' => 'abcdefgh12345678abcdefgh12345678',
				),
			),
		),
	);
	return $services;
}

/**
 * The service of a tag that is on the site.
 *
 * Until 1.0 anybody could also paste a code of their own. No more: but those already here go on until a next version, so
 * that an update breaks no site.
 *
 * @param array $tag Tag.
 * @return array|null As in services().
 */
function service_of( array $tag ) {
	if ( 'code' === $tag['type'] ) {
		return array(
			'name'    => __( 'Your own code', 'openplug-tags' ),
			'text'    => __( 'It still works, but it will stop with one of the next versions.', 'openplug-tags' ),
			'purpose' => 'marketing',
			'fields'  => array(),
		);
	}
	return isset( services()[ $tag['type'] ] ) ? services()[ $tag['type'] ] : null;
}

/**
 * The services in groups, to choose from.
 *
 * @return array[] By name of the group: types.
 */
function service_groups() {
	return array(
		__( 'Statistics', 'openplug-tags' )           => array( 'ga4', 'gtm', 'matomo', 'clarity', 'hotjar', 'plausible', 'fathom', 'umami' ),
		__( 'Ads', 'openplug-tags' )                  => array( 'ads', 'meta', 'tiktok', 'linkedin', 'pinterest', 'bing', 'x', 'snapchat', 'reddit' ),
		__( 'Chat and newsletters', 'openplug-tags' ) => array( 'tawk', 'crisp', 'tidio', 'hubspot', 'klaviyo' ),
	);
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
		'none'                 => array( __( 'It needs no consent', 'openplug-tags' ), __( 'It starts at once, for everyone. Right for a service that leaves nothing on the visitor\'s device.', 'openplug-tags' ) ),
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
