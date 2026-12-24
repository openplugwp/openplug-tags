<?php
/**
 * What happens in the shop: a product seen, put in the cart, the checkout, the order.
 *
 * @package OpenPlug\Tags
 */

namespace OpenPlug\Tags;

defined( 'ABSPATH' ) || exit;

add_action( 'wp_footer', __NAMESPACE__ . '\\print_shop', 5 );
add_filter( 'woocommerce_loop_add_to_cart_args', __NAMESPACE__ . '\\mark_button', 10, 2 );

/**
 * Whether the shop is counted on this page.
 *
 * @return bool
 */
function counts_shop() {
	return function_exists( 'wc_get_product' ) && in_array( 'shop', (array) settings()->get( 'events' ), true ) && tags_here();
}

/**
 * A product, for the services.
 *
 * @param \WC_Product $product  Product.
 * @param int         $quantity How many.
 * @param float|null  $price    Price of one, or null for the one shown.
 * @return array
 */
function shop_item( $product, $quantity = 1, $price = null ) {
	$group = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
	$names = wp_list_pluck( (array) get_the_terms( $group, 'product_cat' ), 'name' );
	return array(
		'id'       => (string) $product->get_id(),
		'name'     => wp_strip_all_tags( $product->get_name() ),
		'category' => $names ? (string) reset( $names ) : '',
		'price'    => round( (float) ( null === $price ? wc_get_price_to_display( $product ) : $price ), 2 ),
		'quantity' => (int) $quantity,
	);
}

/**
 * Prints what has happened on this page of the shop, as data.
 */
function print_shop() {
	if ( ! counts_shop() ) {
		return;
	}
	$data = null;
	if ( is_order_received_page() ) {
		$order = wc_get_order( absint( get_query_var( 'order-received' ) ) );
		// phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- Compared with the one of the order: it is what tells that this is who bought.
		$key = isset( $_GET['key'] ) && is_string( $_GET['key'] ) ? wp_unslash( $_GET['key'] ) : '';
		if ( $order && hash_equals( (string) $order->get_order_key(), $key ) && ! $order->has_status( array( 'failed', 'cancelled' ) ) ) {
			$items = array();
			foreach ( $order->get_items() as $item ) {
				$product = $item->get_product();
				if ( $product ) {
					$items[] = shop_item( $product, $item->get_quantity(), $order->get_item_total( $item, true ) );
				}
			}
			$data = array(
				'event'    => 'purchase',
				'id'       => (string) $order->get_order_number(),
				'value'    => round( (float) $order->get_total(), 2 ),
				'tax'      => round( (float) $order->get_total_tax(), 2 ),
				'shipping' => round( (float) $order->get_shipping_total(), 2 ),
				'currency' => $order->get_currency(),
				'items'    => $items,
			);
		}
	} elseif ( is_checkout() && WC()->cart && ! WC()->cart->is_empty() ) {
		$items = array();
		foreach ( WC()->cart->get_cart() as $line ) {
			$items[] = shop_item( $line['data'], $line['quantity'] );
		}
		$data = array(
			'event'    => 'checkout',
			'value'    => round( (float) WC()->cart->get_total( 'edit' ), 2 ),
			'currency' => get_woocommerce_currency(),
			'items'    => $items,
		);
	} elseif ( is_product() ) {
		$product = wc_get_product( get_queried_object_id() );
		if ( $product ) {
			$item = shop_item( $product );
			$data = array(
				'event'    => 'view',
				'value'    => $item['price'],
				'currency' => get_woocommerce_currency(),
				'items'    => array( $item ),
			);
			if ( $product->is_type( 'grouped' ) ) {
				$data['parts'] = array_map( __NAMESPACE__ . '\\shop_item', array_values( array_filter( array_map( 'wc_get_product', $product->get_children() ) ) ) );
			}
		}
	}
	$data = $data ? $data : array( 'currency' => get_woocommerce_currency() );
	echo '<script type="application/json" id="openplug-tags-shop">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON, without signs of HTML.
}

/**
 * Writes on the buttons of the lists which product they add, and its price.
 *
 * @param array       $args    Arguments of the button.
 * @param \WC_Product $product Product.
 * @return array
 */
function mark_button( $args, $product ) {
	if ( counts_shop() ) {
		$args['attributes']                       = isset( $args['attributes'] ) ? $args['attributes'] : array();
		$args['attributes']['data-openplug-item'] = wp_json_encode( shop_item( $product ) );
	}
	return $args;
}
