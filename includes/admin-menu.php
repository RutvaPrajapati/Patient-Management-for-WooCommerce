<?php
if ( ! defined('ABSPATH') ) exit;

add_action('admin_menu', function () {
  add_menu_page(
    'Patients',
    'Patients',
    'manage_woocommerce',
    'patients_list',
    'render_patients_list_page',
    'dashicons-id-alt',
    56
  );
  // Hidden but CONNECTED submenu pages
  add_submenu_page(
    'patients_list', // MUST be parent slug
    'Patient Dashboard',
    'Patient Dashboard',
    'manage_woocommerce',
    'patient_dashboard',
    'render_patient_dashboard_page'
  );
  add_submenu_page(
    'patients_list',
    'Patient Orders',
    'Patient Orders',
    'manage_woocommerce',
    'patient_orders',
    'render_patient_orders_page'
  );
});
add_action('admin_head', function () {
  remove_submenu_page('patients_list', 'patient_dashboard');
  remove_submenu_page('patients_list', 'patient_orders');
});

// function pm_patients_router() {

//   $view    = $_GET['view'] ?? 'list';
//   $user_id = absint($_GET['user_id'] ?? 0);

//   if ($view === 'dashboard' && $user_id) {
//     require PM_INC . 'patient-dashboard.php';
//     return;
//   }

//   if ($view === 'orders' && $user_id) {
//     require PM_INC . 'patient-orders.php';
//     return;
//   }

//   // DEFAULT → PATIENT LIST
//   require PM_INC . 'patients-list.php';
// }