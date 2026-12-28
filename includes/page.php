<?php
/**
 * The page of the plugin: the tags, and the settings.
 *
 * @package OpenPlug\Tags
 */

namespace OpenPlug\Tags;

defined( 'ABSPATH' ) || exit;

add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\\enqueue_page' );

/**
 * Loads the style of our page.
 */
function enqueue_page() {
	if ( settings()->is_here() ) {
		wp_enqueue_style( 'openplug-tags', plugins_url( 'assets/page.css', __DIR__ ), array(), VERSION );
		wp_enqueue_script( 'openplug-tags-edit', plugins_url( 'assets/edit.js', __DIR__ ), array(), VERSION, true );
	}
}

/**
 * Describes the page.
 *
 * @return array
 */
function settings_page() {
	return array(
		'name'     => 'OPTags',
		'title'    => __( 'Tags', 'openplug-tags' ),
		'menu'     => __( 'Tags', 'openplug-tags' ),
		'intro'    => esc_html__( 'Analytics, pixels and chats, started only after the visitor\'s yes.', 'openplug-tags' ),
		'overview' => __NAMESPACE__ . '\\overview',
		'tabs'     => array(
			'tags'     => array(
				'title'  => __( 'Tags', 'openplug-tags' ),
				'render' => __NAMESPACE__ . '\\render_tags',
			),
			'settings' => array(
				'title'    => __( 'Settings', 'openplug-tags' ),
				'sections' => array(
					array(
						'title'  => __( 'Consent', 'openplug-tags' ),
						'text'   => __( 'In Europe and in many other places, statistics and marketing need a yes first. We don\'t ask it: a cookie banner does, and we listen to it.', 'openplug-tags' ),
						'fields' => array(
							'consent' => array(
								'type'        => 'radio',
								'label'       => __( 'When tags start', 'openplug-tags' ),
								'recommended' => 'banner',
								'options'     => array(
									'banner' => array( __( 'After the yes given in the banner', 'openplug-tags' ), __( 'It works with OPConsent, and with every banner that uses the WP Consent API or the consent mode of Google.', 'openplug-tags' ) ),
									'free'   => array( __( 'At once, without asking', 'openplug-tags' ), __( 'Only if the law where your visitors are does not ask for consent. It is your responsibility.', 'openplug-tags' ) ),
								),
							),
						),
					),
					array(
						'title'  => __( 'What is counted', 'openplug-tags' ),
						'text'   => __( 'Told to every tag that understands it, with the right name for each. Never names, emails or phone numbers.', 'openplug-tags' ),
						'fields' => array(
							'events' => array(
								'type'    => 'checks',
								'label'   => __( 'What visitors do', 'openplug-tags' ),
								'options' => array(
									'form'    => array( __( 'Forms sent', 'openplug-tags' ), __( 'Those of OPForms and of the best-known form plugins.', 'openplug-tags' ) ),
									'contact' => array( __( 'Clicks on phone, WhatsApp and email', 'openplug-tags' ), __( 'Only that there was a click, and on what kind of contact.', 'openplug-tags' ) ),
									'shop'    => array( __( 'The shop', 'openplug-tags' ), __( 'Products seen, put in the cart, checkout and orders with their total. For WooCommerce.', 'openplug-tags' ) ),
								),
							),
							'team'   => array(
								'type'  => 'checkbox',
								'label' => __( 'Who works on the site', 'openplug-tags' ),
								'text'  => __( 'Leave out signed-in people who can write posts', 'openplug-tags' ),
								'help'  => __( 'So your own visits are not in the numbers.', 'openplug-tags' ),
							),
						),
					),
				),
			),
		),
	);
}

/**
 * Whether something on the site asks for consent, as far as we know.
 *
 * @return string openplug, api, google, unknown, free, or empty when we have not looked yet.
 */
function banner() {
	if ( 'free' === settings()->get( 'consent' ) ) {
		return 'free';
	}
	if ( function_exists( 'OpenPlug\Consent\settings' ) && \OpenPlug\Consent\settings()->get( 'on' ) ) {
		return 'openplug';
	}
	$seen = get_option( SEEN );
	return is_array( $seen ) ? $seen['banner'] : '';
}

/**
 * How things are, for Home and for our page.
 *
 * @return array
 */
function overview() {
	$tags = wp_list_filter( tags(), array( 'on' => 1 ) );
	$todo = array();
	if ( ! $tags ) {
		return array(
			'state' => 'off',
			'title' => tags() ? __( 'All tags are off', 'openplug-tags' ) : __( 'No tags yet', 'openplug-tags' ),
			'text'  => __( 'Choose a service, or paste the code it gave you.', 'openplug-tags' ),
			'todo'  => array(),
		);
	}
	$asking = array_filter(
		$tags,
		static function ( $tag ) {
			return 'none' !== $tag['purpose'];
		}
	);
	$banner = banner();
	$look   = array(
		'url'    => look_url(),
		'button' => __( 'Look at the site', 'openplug-tags' ),
	);
	if ( $asking && 'unknown' === $banner ) {
		$todo[] = array(
			'state' => 'bad',
			'title' => __( 'Tags don\'t start: no cookie banner was heard', 'openplug-tags' ),
			'text'  => __( 'They wait for a yes that nobody asks for. Turn on a cookie banner. If there is one already, turn on its consent mode of Google, or the WP Consent API. Then look again.', 'openplug-tags' ),
		) + $look;
	} elseif ( $asking && '' === $banner ) {
		$todo[] = array(
			'state' => 'warning',
			'title' => __( 'Check that they start', 'openplug-tags' ),
			'text'  => __( 'The site opens with a panel that only you see: answer the banner, and it says which tags have started.', 'openplug-tags' ),
		) + $look;
	}
	$seen = get_option( SEEN );
	foreach ( is_array( $seen ) ? $seen['twice'] : array() as $key ) {
		if ( isset( $tags[ $key ] ) ) {
			$todo[] = array(
				'state' => 'warning',
				/* translators: %s: name of a tag. */
				'title' => sprintf( __( '%s is on the site twice', 'openplug-tags' ), $tags[ $key ]['name'] ),
				'text'  => __( 'Your theme or another plugin adds it too, so every visit counts twice. Take it away there, then look again.', 'openplug-tags' ),
			) + $look;
		}
	}
	foreach ( wp_list_filter( $tags, array( 'type' => 'code' ) ) as $key => $tag ) {
		$todo[] = array(
			'state'  => 'warning',
			/* translators: %s: name of a tag. */
			'title'  => sprintf( __( '“%s” will stop with one of the next versions', 'openplug-tags' ), $tag['name'] ),
			'text'   => __( 'It is a code of your own, and OPTags is becoming only for the services it knows. Until then it works as before.', 'openplug-tags' ),
			'url'    => tag_url( (string) $key ),
			'button' => __( 'See what to do', 'openplug-tags' ),
		);
	}
	$bad = wp_list_filter( $todo, array( 'state' => 'bad' ) );
	return array(
		'state'  => $bad ? 'bad' : ( $todo ? 'warning' : 'good' ),
		'title'  => $todo ? $todo[0]['title'] : __( 'Tags are on', 'openplug-tags' ),
		'text'   => $todo ? $todo[0]['text'] : ( 'free' === $banner ? __( 'They start at once, without asking.', 'openplug-tags' ) : __( 'They start after the visitor\'s yes.', 'openplug-tags' ) ),
		'number' => number_format_i18n( count( $tags ) ),
		'label'  => _n( 'tag on', 'tags on', count( $tags ), 'openplug-tags' ),
		'todo'   => $todo,
	);
}

/**
 * Address of the site with our panel.
 *
 * @return string
 */
function look_url() {
	return add_query_arg( 'openplug-tags', 'look', home_url( '/' ) );
}

/**
 * Address of the page of one tag.
 *
 * @param string $key Key, or type of a new one after "new-".
 * @return string
 */
function tag_url( $key ) {
	return settings()->url( 'tags', array( 'tag' => $key ) );
}

/**
 * Prints the first tab.
 */
function render_tags() {
	// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- Only chooses what to show, among what there is.
	$which = isset( $_GET['tag'] ) && is_string( $_GET['tag'] ) ? $_GET['tag'] : '';
	// phpcs:enable
	$tags = tags();
	$type = 0 === strpos( $which, 'new-' ) ? substr( $which, 4 ) : '';
	if ( isset( $tags[ $which ] ) ) {
		render_edit( $which, $tags[ $which ] );
		return;
	}
	if ( isset( services()[ $type ] ) ) {
		render_edit( '', array( 'type' => $type ) );
		return;
	}
	if ( $tags ) {
		$now = overview();
		settings()->status(
			$now['state'],
			$now['title'],
			esc_html( $now['text'] ),
			array(),
			static function () use ( $now ) {
				if ( $now['todo'] && look_url() !== $now['todo'][0]['url'] ) {
					echo '<a class="button button-primary" href="' . esc_url( $now['todo'][0]['url'] ) . '">' . esc_html( $now['todo'][0]['button'] ) . '</a>';
					return;
				}
				echo '<a class="button button-primary" href="' . esc_url( look_url() ) . '" target="_blank">' . esc_html__( 'Look at the site', 'openplug-tags' ) . '<span class="screen-reader-text"> ' . esc_html__( '(in a new tab)', 'openplug-tags' ) . '</span></a>';
			}
		);
		settings()->todo( array_slice( $now['todo'], 1 ) );
		settings()->open_panel( __( 'Your tags', 'openplug-tags' ) );
		echo '<div class="openplug-body"><ul class="openplug-records">';
		foreach ( $tags as $key => $tag ) {
			render_row( (string) $key, $tag );
		}
		echo '</ul></div>';
		settings()->close_panel();
	}
	render_import();
	render_add();
}

/**
 * Prints one tag of the list.
 *
 * @param string $key Key.
 * @param array  $tag Tag.
 */
function render_row( $key, array $tag ) {
	$service = service_of( $tag );
	if ( ! $service ) {
		return;
	}
	$facts = array_filter(
		array(
			$service['name'] !== $tag['name'] ? $service['name'] : '',
			isset( $tag['values']['id'] ) ? $tag['values']['id'] : '',
			purposes()[ $tag['purpose'] ][0],
			/* translators: %s: number of pages. */
			'only' === $tag['pages'] ? sprintf( _n( 'Only on %s address', 'Only on %s addresses', count( $tag['paths'] ), 'openplug-tags' ), number_format_i18n( count( $tag['paths'] ) ) ) : '',
			/* translators: %s: number of pages. */
			'except' === $tag['pages'] ? sprintf( _n( 'Everywhere except on %s address', 'Everywhere except on %s addresses', count( $tag['paths'] ), 'openplug-tags' ), number_format_i18n( count( $tag['paths'] ) ) ) : '',
		)
	);
	echo '<li><div><strong><a href="' . esc_url( tag_url( $key ) ) . '">' . esc_html( $tag['name'] ) . '</a></strong> <span class="openplug-mood openplug-' . ( $tag['on'] ? 'good' : 'off' ) . '">' . esc_html( $tag['on'] ? __( 'On', 'openplug-tags' ) : __( 'Off', 'openplug-tags' ) ) . '</span><p>' . esc_html( implode( ', ', $facts ) ) . '</p></div>';
	settings()->open_form( 'openplug_tags_switch' );
	echo '<input type="hidden" name="key" value="' . esc_attr( $key ) . '"><input type="hidden" name="on" value="' . ( $tag['on'] ? 0 : 1 ) . '"><div class="openplug-buttons"><button type="submit" class="button">' . esc_html( $tag['on'] ? __( 'Turn off', 'openplug-tags' ) : __( 'Turn on', 'openplug-tags' ) ) . '<span class="screen-reader-text"> ' . esc_html( $tag['name'] ) . '</span></button><a class="button" href="' . esc_url( tag_url( $key ) ) . '">' . esc_html__( 'Edit', 'openplug-tags' ) . '<span class="screen-reader-text"> ' . esc_html( $tag['name'] ) . '</span></a></div></form></li>';
}

/**
 * Prints the ways to add a tag: pasting a code, or choosing a service.
 */
function render_add() {
	settings()->open_panel( tags() ? __( 'Add a tag', 'openplug-tags' ) : __( 'Add your first tag', 'openplug-tags' ), esc_html__( 'Paste what the service gave you, code or ID: we recognize it. Or choose the service.', 'openplug-tags' ) );
	echo '<div class="openplug-body">';
	settings()->open_form( 'openplug_tags_paste' );
	echo '<p><label for="openplug-paste">' . esc_html__( 'Code or ID', 'openplug-tags' ) . '</label><textarea id="openplug-paste" name="code" rows="3" class="large-text code" required spellcheck="false"></textarea></p><p><button type="submit" class="button' . ( tags() ? '' : ' button-primary' ) . '">' . esc_html__( 'Recognize it', 'openplug-tags' ) . '</button></p></form>';
	foreach ( service_groups() as $group => $types ) {
		echo '<h3>' . esc_html( $group ) . '</h3><ul class="openplug-tags-services">';
		foreach ( $types as $type ) {
			$service = services()[ $type ];
			echo '<li><a href="' . esc_url( tag_url( 'new-' . $type ) ) . '"><strong>' . esc_html( $service['name'] ) . '</strong><span>' . esc_html( $service['text'] ) . '</span></a></li>';
		}
		echo '</ul>';
	}
	echo '</div>';
	settings()->close_panel();
}

/**
 * Prints the tags found in other plugins.
 */
function render_import() {
	$found = importable();
	if ( ! $found ) {
		return;
	}
	settings()->open_panel( __( 'Tags of other plugins', 'openplug-tags' ), esc_html__( 'We found these in their settings. Codes of services we don\'t know stay where they are. Where the other plugin is on, the tag arrives turned off: turn off the other plugin, then turn it on here.', 'openplug-tags' ), (bool) tags() );
	echo '<div class="openplug-body">';
	settings()->open_form( 'openplug_tags_import' );
	echo '<fieldset><legend class="screen-reader-text">' . esc_html__( 'Tags of other plugins', 'openplug-tags' ) . '</legend>';
	foreach ( $found as $key => $one ) {
		$tag = $one['tag'];
		echo '<p><label><input type="checkbox" name="keys[]" value="' . esc_attr( $key ) . '" checked> ' . esc_html( services()[ $tag['type'] ]['name'] . ( isset( $tag['values']['id'] ) ? ' ' . $tag['values']['id'] : '' ) ) . ' <span class="openplug-from">' . esc_html( $one['from'] ) . '</span></label></p>';
	}
	echo '</fieldset><p><button type="submit" class="button">' . esc_html__( 'Bring them', 'openplug-tags' ) . '</button></p></form></div>';
	settings()->close_panel( (bool) tags() );
}
