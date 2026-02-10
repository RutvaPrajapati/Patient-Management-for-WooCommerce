<?php
if (!defined('ABSPATH')) exit;

/**
 * Get blocked categories for current user
 */
function pm_get_blocked_categories(): array {
  if (!is_user_logged_in()) {
    return [];
  }

  return (array) get_user_meta(
    get_current_user_id(),
    'blocked_product_categories',
    true
  );
}

/**
 * Block add to cart
 */
add_filter('woocommerce_add_to_cart_validation', function ($passed, $product_id) {

  $blocked = pm_get_blocked_categories();
  if (empty($blocked)) {
    return $passed;
  }

  $product_cats = wc_get_product_term_ids($product_id, 'product_cat');

  if (array_intersect($blocked, $product_cats)) {
    wc_add_notice(
      __('You are not allowed to purchase this product.', 'woocommerce'),
      'error'
    );
    return false;
  }

  return $passed;
}, 10, 2);

/**
 * Block checkout
 */
add_action('woocommerce_check_cart_items', function () {

  $blocked = pm_get_blocked_categories();
  if (empty($blocked)) {
    return;
  }

  foreach (WC()->cart->get_cart() as $cart_item) {
    $product_cats = wc_get_product_term_ids(
      $cart_item['product_id'],
      'product_cat'
    );

    if (array_intersect($blocked, $product_cats)) {
      wc_add_notice(
        __('Your cart contains products you are not allowed to purchase.', 'woocommerce'),
        'error'
      );
      break;
    }
  }
});

/**
 * Hide add-to-cart on listings + related products
 */
add_filter('woocommerce_loop_add_to_cart_link', function ($html, $product) {

  if (!is_user_logged_in()) {
    return $html;
  }

  if (!(
    is_shop() ||
    is_product_category() ||
    is_search() ||
    is_product() // related / upsells
  )) {
    return $html;
  }

  $blocked = pm_get_blocked_categories();
  if (empty($blocked)) {
    return $html;
  }

  $product_cats = wc_get_product_term_ids(
    $product->get_id(),
    'product_cat'
  );

  if (array_intersect($blocked, $product_cats)) {
    return ''; // hide button only
  }

  return $html;
}, 10, 2);