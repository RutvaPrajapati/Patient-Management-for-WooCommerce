<?php
if (! defined('ABSPATH')) exit;

add_action('wp_ajax_load_patient_orders', 'pm_load_patient_orders');

function pm_load_patient_orders() {
  if (! current_user_can('manage_woocommerce')) {
    wp_send_json_error('Unauthorized');
  }

  $status  = sanitize_text_field($_POST['status'] ?? 'all');
  $limit   = intval($_POST['limit'] ?? 10);
  $date    = sanitize_text_field($_POST['date'] ?? '');
  $search  = sanitize_text_field($_POST['search'] ?? '');
  $user_id = intval($_POST['user_id'] ?? 0);

  $args = [
    'limit'   => $limit,
    'orderby' => 'date',
    'order'   => 'DESC',
  ];

  if ($status !== 'all') {
    $args['status'] = $status;
  }
  if ($date) {
    $args['date_created'] = $date;
  }
  if ($user_id) {
    $args['customer_id'] = $user_id;
  }
  if ($search) {
    $args['s'] = $search;
  }

  $orders = wc_get_orders($args);

  // Status counts
  $count_args = $user_id ? ['customer_id' => $user_id] : [];

  $counts = [
    'all'        => count(wc_get_orders(array_merge($count_args, ['limit' => -1]))),
    'pending'    => count(wc_get_orders(array_merge($count_args, ['status' => 'pending', 'limit' => -1]))),
    'completed'  => count(wc_get_orders(array_merge($count_args, ['status' => 'completed', 'limit' => -1]))),
    'cancelled'  => count(wc_get_orders(array_merge($count_args, ['status' => 'cancelled', 'limit' => -1]))),
    'processing' => count(wc_get_orders(array_merge($count_args, ['status' => 'processing', 'limit' => -1]))),
  ];

  ob_start();

  if (!$orders) {
    echo '<tr><td colspan="5">No orders found.</td></tr>';
  }

  function get_order_treatment_name_from_meta( $order_id ) {
    $meta_value = get_post_meta( $order_id, '_treatment_data', true );
    if ( empty( $meta_value ) ) {
      return '-';
    }
    // Extract Treatment Name from string
    if ( preg_match( '/Treatment Name:\s*([^|]+)/i', $meta_value, $matches ) ) {
      return trim( esc_html( $matches[1] ) );
    }
    return '-';
  }

  foreach ($orders as $order) {
    $items = [];
    $treatment_name = get_order_treatment_name_from_meta( $order->get_id() );
    foreach ($order->get_items() as $item) {
      $items[] = esc_html($item->get_name()) . ' (Qty: ' . $item->get_quantity() . ')';
    }
?>
    <tr>
      <td>
        <strong>#<?php echo esc_html($order->get_order_number()); ?></strong><br>
        <?php echo esc_html($order->get_date_created()->date('d/m/Y h:i A')); ?>
      </td>
      <td><?php echo $treatment_name; ?></td>
      <td><?php echo implode('<br>', $items); ?></td>
      <!-- <td><?php //echo wc_price($order->get_total()); ?></td> -->
      <td>
        Payment Method: <?php echo esc_html($order->get_payment_method_title()); ?><br>
        Transaction ID: <?php echo esc_html($order->get_transaction_id() ?: '—'); ?><br>
        Subtotal: <?php echo wc_price($order->get_subtotal()); ?><br><strong>
        Grand Total: <?php echo wc_price($order->get_total()); ?></strong>
      </td>
      <td>
        <a href="<?php echo esc_url($order->get_edit_order_url()); ?>" class="button" target="_blank">View Order</a>
      </td>
    </tr>
<?php
  }
  wp_send_json_success([
    'html'   => ob_get_clean(),
    'counts' => $counts
  ]);
}