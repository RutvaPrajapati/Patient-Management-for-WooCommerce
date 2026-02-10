<?php
if (! defined('ABSPATH')) exit;

// Handle save blocked categories
add_action('admin_init', function () {
  if (!isset($_POST['save_blocked_categories']) || !isset($_POST['patient_id']) || !current_user_can('manage_woocommerce')) {
    return;
  }

  check_admin_referer('save_blocked_categories_nonce');

  $user_id = (int) $_POST['patient_id'];

  $blocked_categories = isset($_POST['blocked_categories']) ? array_map('intval', (array) $_POST['blocked_categories']) : [];

  update_user_meta($user_id, 'blocked_product_categories', $blocked_categories);

  wp_redirect(
    add_query_arg('blocked_saved', 1, wp_get_referer())
  );
  exit;
});

function render_patient_dashboard_page()
{
  global $wpdb;

  $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
  if (! $user_id) {
    echo '<div class="wrap"><h2>Invalid patient</h2></div>';
    return;
  }

  $user = get_user_by('id', $user_id);
  if (! $user) {
    echo '<div class="wrap"><h2>Patient not found</h2></div>';
    return;
  }

  // Blocked categories
  $blocked_categories = (array) get_user_meta($user_id, 'blocked_product_categories', true);

  // All product categories
  $product_categories = get_terms([
    'taxonomy'   => 'product_cat',
    'hide_empty' => false,
  ]);

  // Billing details
  $billing_phone   = get_user_meta($user_id, 'billing_phone', true);
  $billing_address = get_user_meta($user_id, 'billing_address_1', true);
  $billing_city    = get_user_meta($user_id, 'billing_city', true);
  $billing_post    = get_user_meta($user_id, 'billing_postcode', true);

  // Orders
  $orders = wc_get_orders([
    'customer_id' => $user_id,
    'limit'       => -1,
    'orderby'     => 'date',
    'order'       => 'DESC',
  ]);

  $total_orders = count($orders);
  $total_spent  = 0;
  $last_order   = '—';

  foreach ($orders as $order) {
    $total_spent += (float) $order->get_total();
  }

  if (! empty($orders)) {
    $last_order = $orders[0]->get_date_created()->date('d/m/Y');
  }

  // Treatment orders count
  $treatment_orders = $wpdb->get_var($wpdb->prepare("
        SELECT COUNT(DISTINCT p.ID)
        FROM {$wpdb->posts} p
        INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
        INNER JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id
        WHERE p.post_type = 'shop_order'
        AND pm.meta_key = %s
        AND pm2.meta_key = '_customer_user'
        AND pm2.meta_value = %d
    ", '_treatment_data_id', $user_id));
?>

  <div class="wrap dashboard-wrap">
    <div class="header">
      <div class="header-content">
        <h1>Patient Dashboard</h1>
      </div>

    </div>
    <div class="content">
      <div class="patient-info row">
        <div class="col-md-3 p-3 card pt-dtl-col">
          <!-- PATIENT INFO -->
          <!-- <h2>Patient Details</h2> -->
          <img src="<?php echo esc_url(get_avatar_url(get_current_user_id(), ['size' => 150])); ?>" class="card-img-top pt-avatar" alt="User Avatar">
          <h2 class="mt-3 pt-avatar-name"><?php echo esc_html($user->display_name); ?></h2>
          <div class="mt-3 pt-more-dtl">
            <table class="widefat">
              <!-- striped -->
              <!-- <tr>
                <th>Name</th>
                <td><?php /* echo esc_html($user->display_name); */ ?></td>
              </tr> -->
              <tr>
                <th>Email</th>
                <td><?php echo esc_html($user->user_email); ?></td>
              </tr>
              <tr>
                <th>Phone</th>
                <td><?php echo esc_html($billing_phone ?: '—'); ?></td>
              </tr>
              <tr>
                <th>Address</th>
                <td>
                  <?php echo esc_html(trim("$billing_address, $billing_city, $billing_post", ', ')); ?>
                </td>
              </tr>
              <tr>
                <th>Registered</th>
                <td><?php echo date('d/m/Y', strtotime($user->user_registered)); ?></td>
              </tr>
            </table>
          </div>
        </div>
        <div class="col p-3 card ord-dtl-col">
          <div class="ord-btns">
            <!-- ACTIONS -->
            <p class="mt-3 mb-0 d-flex col ord-btns-cols">
              <a class="button button-primary" href="<?php echo admin_url('admin.php?page=patient_orders&user_id=' . $user_id); ?>">View All Orders</a>
              <a class="button" href="<?php echo admin_url('user-edit.php?user_id=' . $user_id); ?>">Edit Patient</a>
            </p>
          </div>
          <hr>
          <!-- ORDER SUMMARY -->
          <h2 class="ord-smry">Order Summary</h2>
          <div class="d-flex gap-3">
            <div class="col">
              <div class="card custom-card card-block card-stretch card-height border-box border-box-1 light-gn">
                <div class="card-body p-0">
                  <div class="d-flex align-items-center justify-content-between">
                    <h5 class="m-0 smry-lbl">Total Orders</h5>
                    <h3 class="m-0 smry-count"><?php echo esc_html($total_orders); ?></h3>
                  </div>
                </div>
              </div>
            </div>
            <div class="col">
              <div class="card custom-card card-block card-stretch card-height border-box border-box-1 light-gn">
                <div class="card-body p-0">
                  <div class="d-flex align-items-center justify-content-between">
                    <h5 class="m-0 smry-lbl">Treatment Orders</h5>
                    <h3 class="m-0 smry-count"><?php echo esc_html($treatment_orders); ?></h3>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="d-flex gap-3">
            <div class="col">
              <div class="card custom-card card-block card-stretch card-height border-box border-box-1 light-gn">
                <div class="card-body p-0">
                  <div class="d-flex align-items-center justify-content-between">
                    <h5 class="m-0 smry-lbl">Last Order</h5>
                    <h3 class="m-0 smry-count"><?php echo esc_html($last_order); ?></h3>
                  </div>
                </div>
              </div>
            </div>
            <div class="col">
              <div class="card custom-card card-block card-stretch card-height border-box border-box-1 light-gn">
                <div class="card-body p-0">
                  <div class="d-flex align-items-center justify-content-between">
                    <h5 class="m-0 smry-lbl">Total Spent</h5>
                    <h3 class="m-0 smry-count"><?php echo wc_price($total_spent); ?></h3>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- <table class="widefat striped">
            <tr>
              <th>Total Orders</th>
              <td><?php /*echo esc_html($total_orders); ?></td>
            </tr>
            <tr>
              <th>Treatment Orders</th>
              <td><?php echo esc_html($treatment_orders); ?></td>
            </tr>
            <tr>
              <th>Last Order</th>
              <td><?php echo esc_html($last_order); ?></td>
            </tr>
            <tr>
              <th>Total Spent</th>
              <td><?php echo wc_price($total_spent);*/ ?></td>
            </tr>
          </table> -->
          <hr class="my-4">
          <div class="block-cat">
            <h2 class="ord-smry">Blocked Product Categories</h2>

            <?php if (isset($_GET['blocked_saved'])) : ?>
              <div class="notice notice-success is-dismissible">
                <p>Blocked categories updated successfully.</p>
              </div>
            <?php endif; ?>

            <form method="post">
              <?php wp_nonce_field('save_blocked_categories_nonce'); ?>
              <input type="hidden" name="patient_id" value="<?php echo esc_attr($user_id); ?>">

              <table class="form-table">
                <tr>
                  <th scope="row">
                    <label for="blocked_categories">Blocked Categories</label>
                  </th>
                  <td>
                    <select name="blocked_categories[]" id="blocked_categories" class="wc-enhanced-select" multiple="multiple" style="width: 400px;">
                      <?php foreach ($product_categories as $category) : ?>
                        <option
                          value="<?php echo esc_attr($category->term_id); ?>"
                          <?php selected(in_array($category->term_id, $blocked_categories)); ?>>
                          <?php echo esc_html($category->name); ?>
                        </option>
                      <?php endforeach; ?>
                    </select>

                    <p class="description">
                      Selected categories will be blocked for this patient.
                    </p>
                  </td>
                </tr>
              </table>

              <p>
                <button type="submit" name="save_blocked_categories" class="button button-primary">
                  Save Blocked Categories
                </button>
              </p>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php
}
add_action('admin_enqueue_scripts', function ($hook) {
  // WooCommerce Select2
  wp_enqueue_script('select2');
  wp_enqueue_style('select2');
  wp_enqueue_style('woocommerce_admin_styles');

  // WC wrapper for select2
  wp_enqueue_script('wc-enhanced-select');
});
