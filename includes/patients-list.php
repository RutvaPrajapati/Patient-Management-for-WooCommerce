<?php
// Patients list
function render_patients_list_page() {
   global $wpdb;
  // Get filters FIRST
  $search     = isset($_GET['patient_search']) ? sanitize_text_field($_GET['patient_search']) : '';
  $has_orders = isset($_GET['has_orders']) ? sanitize_text_field($_GET['has_orders']) : '';

  // Build user query
  $args = [
    'role__in' => ['customer', 'subscriber'],
  ];

  if (! empty($search)) {
    $args['search'] = '*' . esc_attr($search) . '*';
    $args['search_columns'] = ['user_login', 'user_email', 'display_name'];
  }

  $users = get_users($args); ?>
  <div class="wrap mx-4">
    <h1>Patients</h1>
    <form method="get" style="margin-bottom:15px;">
      <input type="hidden" name="page" value="patients_list">
      <input type="text" name="patient_search" placeholder="Search by name or email" value="<?php echo esc_attr($search); ?>" style="width:250px;">
      <select name="has_orders">
        <option value="">All Patients</option>
        <option value="yes" <?php selected($has_orders, 'yes'); ?>>With Orders</option>
        <option value="no" <?php selected($has_orders, 'no'); ?>>Without Orders</option>
        <option value="treatment" <?php selected($has_orders, 'treatment'); ?>>With Treatment Orders</option>
      </select>
      <button class="button">Filter</button>
      <a href="<?php echo admin_url('admin.php?page=patients'); ?>" class="button">Reset</a>
    </form>

    <table class="widefat striped">
      <thead>
        <tr>
          <th>Sr.</th>
          <th>Name</th>
          <th>Email</th>
          <th>Total orders</th>
          <th>Treatment orders</th>
          <th>Last order date</th>
          <th>Total order value</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php
        if (!$users) {
          echo '<tr><td colspan="5">No patients found.</td></tr>';
        }
        $i = 1;
        foreach ($users as $user) :
          $order_count = wc_get_customer_order_count($user->ID);

          $treatment_order_count = $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(DISTINCT p.ID)
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE p.post_type = 'shop_order'
            AND pm.meta_key = %s
            AND p.post_author = %d
        ", '_treatment_data_id', $user->ID));

          // Filter: has orders
          if ($has_orders === 'yes' && $order_count == 0) continue;
          if ($has_orders === 'no' && $order_count > 0) continue;
          if ($has_orders === 'treatment' && $treatment_order_count == 0) continue;

          // Get all completed + processing orders for customer
          $orders = wc_get_orders([
            'customer_id' => $user->ID,
            'status'      => ['wc-processing', 'wc-completed'],
            'limit'       => -1,
            'orderby'     => 'date',
            'order'       => 'DESC',
          ]);

          $last_order_date   = '-';
          $total_order_value = 0;

          if (! empty($orders)) {
            // Last order date (first order because sorted DESC)
            $last_order_date = $orders[0]->get_date_created() ? $orders[0]->get_date_created()->date('d/m/Y') : '-';

            // Total order value
            foreach ($orders as $order) {
              $total_order_value += (float) $order->get_total();
            }
          }
        ?>
          <tr>
            <td><?php echo $i++; ?></td>
            <td><?php echo esc_html($user->display_name); ?></td>
            <td><?php echo esc_html($user->user_email); ?></td>
            <td><?php echo esc_html($order_count); ?></td>
            <td><?php echo esc_html($treatment_order_count); ?></td>
            <td><?php echo esc_html($last_order_date); ?></td>
            <td><?php echo wc_price($total_order_value); ?></td>
            <td>
              <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=patient_dashboard&user_id=' . $user->ID)); ?>">View Details</a>
              <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=patient_orders&user_id=' . $user->ID)); ?>">View Orders</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php
}
// Link inside order edit area admin side page
// add_action('woocommerce_admin_order_data_after_billing_address', function($order) {
//   $user_id = $order->get_user_id();
//   if (!$user_id) return;
//   $url = admin_url('admin.php?page=patient_orders&user_id='.$user_id);
//   echo '<p><a class="button" href="'.esc_url($url).'">View Patient Order History</a></p>';
// });