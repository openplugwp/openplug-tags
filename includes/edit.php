<?php
/**
 * The page of one tag.
 *
 * @package OpenPlug\Tags
 */

namespace OpenPlug\Tags;

defined( 'ABSPATH' ) || exit;

/**
 * Prints the form of a tag.
 *
 * @param string $key Key, or empty for a new one.
 * @param array  $tag Tag. A new one has only its type.
 */
function render_edit( $key, array $tag ) {
	$service = services()[ $tag['type'] ];
	$memory  = 'openplug_tags_typed_' . get_current_user_id();
	$typed   = get_transient( $memory );
	if ( is_array( $typed ) && $typed['type'] === $tag['type'] ) { // What was sent and refused, or recognized in a code.
		delete_transient( $memory );
		$tag = $typed + $tag;
	}
	$tag += array(
		'name'    => $service['name'],
		'on'      => 1,
		'purpose' => $service['purpose'],
		'values'  => array(),
		'place'   => 'head',
		'pages'   => 'all',
		'paths'   => array(),
	);
	$code = 'code' === $tag['type'];
	$row  = static function ( $id, $label ) {
		echo '<tr><th scope="row"><label for="openplug-' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
	};
	echo '<p><a href="' . esc_url( settings()->url( 'tags' ) ) . '">&larr; ' . esc_html__( 'All the tags', 'openplug-tags' ) . '</a></p>';
	settings()->open_panel( '' === $key ? $service['name'] : $tag['name'], esc_html( $service['text'] ) );
	echo '<div class="openplug-body">';
	settings()->open_form( 'openplug_tags_save' );
	echo '<input type="hidden" name="key" value="' . esc_attr( $key ) . '"><input type="hidden" name="type" value="' . esc_attr( $tag['type'] ) . '"><table class="form-table" role="presentation">';
	foreach ( $service['fields'] as $name => $field ) {
		if ( ! empty( $field['optional'] ) ) {
			continue;
		}
		$value = isset( $tag['values'][ $name ] ) ? $tag['values'][ $name ] : '';
		$row( $name, $field['label'] );
		if ( 'code' === $name ) {
			echo '<textarea id="openplug-code" name="values[code]" rows="10" class="large-text code" required spellcheck="false">' . esc_textarea( $value ) . '</textarea><p class="description">' . esc_html__( 'As the service gave it to you, with its <script> signs.', 'openplug-tags' ) . '</p>';
		} else {
			echo '<input type="text" id="openplug-' . esc_attr( $name ) . '" name="values[' . esc_attr( $name ) . ']" value="' . esc_attr( $value ) . '" class="regular-text code" required spellcheck="false" autocomplete="off"><p class="description">' . esc_html( sprintf( /* translators: %s: example. */ __( 'It looks like %s.', 'openplug-tags' ), $field['example'] ) . ( 'id' === $name ? ' ' . $service['where'] : '' ) ) . '</p>';
		}
		echo '</td></tr>';
	}
	if ( $code ) {
		$row( 'name', __( 'Name', 'openplug-tags' ) );
		echo '<input type="text" id="openplug-name" name="name" value="' . esc_attr( $tag['name'] ) . '" class="regular-text" maxlength="100"><p class="description">' . esc_html__( 'Only you see it.', 'openplug-tags' ) . '</p></td></tr>';
	}
	echo '<tr><th scope="row">' . esc_html__( 'What it is for', 'openplug-tags' ) . '</th><td><fieldset><legend class="screen-reader-text">' . esc_html__( 'What it is for', 'openplug-tags' ) . '</legend>';
	foreach ( purposes() as $purpose => $words ) {
		if ( ! $code && 'preferences' === $purpose && $purpose !== $tag['purpose'] ) {
			continue;
		}
		echo '<label><input type="radio" name="purpose" value="' . esc_attr( $purpose ) . '"' . checked( $purpose, $tag['purpose'], false ) . '> ' . esc_html( $words[0] ) . ( ! $code && $purpose === $service['purpose'] ? ' <span class="openplug-tag">' . esc_html__( 'Recommended', 'openplug-tags' ) . '</span>' : '' ) . '<span class="description">' . esc_html( $words[1] ) . '</span></label><br>';
	}
	echo '</fieldset></td></tr></table>';

	$labels = wp_list_filter( $service['fields'], array( 'optional' => true ) );
	if ( $labels ) {
		echo '<h3>' . esc_html__( 'What to count', 'openplug-tags' ) . '</h3><p>' . esc_html__( 'This service counts something only if you give it a name for it. Leave empty what you don\'t need.', 'openplug-tags' ) . '</p><table class="form-table" role="presentation">';
		foreach ( $labels as $name => $field ) {
			$row( $name, $field['label'] );
			echo '<input type="text" id="openplug-' . esc_attr( $name ) . '" name="values[' . esc_attr( $name ) . ']" value="' . esc_attr( isset( $tag['values'][ $name ] ) ? $tag['values'][ $name ] : '' ) . '" class="regular-text code" spellcheck="false" autocomplete="off"></td></tr>';
		}
		echo '</table>';
	}

	echo '<details class="openplug-more"' . ( 'all' !== $tag['pages'] ? ' open' : '' ) . '><summary>' . esc_html( $code ? __( 'Pages, and place in the page', 'openplug-tags' ) : __( 'Name and pages', 'openplug-tags' ) ) . '</summary><table class="form-table" role="presentation">';
	if ( ! $code ) {
		$row( 'name', __( 'Name', 'openplug-tags' ) );
		echo '<input type="text" id="openplug-name" name="name" value="' . esc_attr( $tag['name'] ) . '" class="regular-text" maxlength="100"><p class="description">' . esc_html__( 'Only you see it. Useful with two of the same service.', 'openplug-tags' ) . '</p></td></tr>';
	} else {
		$row( 'place', __( 'Place in the page', 'openplug-tags' ) );
		echo '<select id="openplug-place" name="place">';
		foreach ( array(
			'head'   => __( 'Head: right for most codes', 'openplug-tags' ),
			'body'   => __( 'Beginning of the body', 'openplug-tags' ),
			'footer' => __( 'End of the page', 'openplug-tags' ),
		) as $place => $words ) {
			echo '<option value="' . esc_attr( $place ) . '"' . selected( $place, $tag['place'], false ) . '>' . esc_html( $words ) . '</option>';
		}
		echo '</select></td></tr>';
	}
	$row( 'pages', __( 'Pages', 'openplug-tags' ) );
	echo '<select id="openplug-pages" name="pages" data-openplug-pages>';
	foreach ( array(
		'all'    => __( 'All', 'openplug-tags' ),
		'only'   => __( 'Only some', 'openplug-tags' ),
		'except' => __( 'All except some', 'openplug-tags' ),
	) as $pages => $words ) {
		echo '<option value="' . esc_attr( $pages ) . '"' . selected( $pages, $tag['pages'], false ) . '>' . esc_html( $words ) . '</option>';
	}
	echo '</select><div data-openplug-paths><p><label for="openplug-paths">' . esc_html__( 'Addresses, one for each line', 'openplug-tags' ) . '</label></p><textarea id="openplug-paths" name="paths" rows="4" class="large-text code" placeholder="/contact/">' . esc_textarea( implode( "\n", (array) $tag['paths'] ) ) . '</textarea><p class="description">' . esc_html__( 'A star at the end stands for all those that begin so: /shop/*', 'openplug-tags' ) . '</p></div></td></tr></table></details>';
	echo '<p><button type="submit" class="button button-primary">' . esc_html( '' === $key ? __( 'Add the tag', 'openplug-tags' ) : __( 'Save Changes', 'openplug-tags' ) ) . '</button></p></form>';
	if ( '' !== $key ) {
		settings()->open_form( 'openplug_tags_delete' );
		echo '<input type="hidden" name="key" value="' . esc_attr( $key ) . '"><button type="submit" class="button" data-openplug-confirm="' . esc_attr__( 'The tag is deleted from the site. What the service has already counted stays with the service.', 'openplug-tags' ) . '" data-openplug-yes="' . esc_attr__( 'Delete', 'openplug-tags' ) . '">' . esc_html__( 'Delete the tag', 'openplug-tags' ) . '</button></form>';
	}
	echo '</div>';
	settings()->close_panel();
}
