<?php
/**
 * Plugin Name: Patient Management for WooCommerce
 * Description: Admin-side patient & order management system for online treatments.
 * Version: 1.0.0
 * Author: Rutva Prajapati
 */

if ( ! defined('ABSPATH') ) exit;

define('PM_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('PM_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * Check WooCommerce dependency
 */
add_action('plugins_loaded', function () {
  if ( ! class_exists('WooCommerce') ) {
    add_action('admin_notices', function () {
      echo '<div class="error"><p><strong>Patient Management</strong> requires WooCommerce to be installed and active.</p></div>';
    });
    return;
  }
  // Load plugin files
  require_once PM_PLUGIN_PATH . 'includes/admin-menu.php';
  require_once PM_PLUGIN_PATH . 'includes/ajax-handlers.php';
  require_once PM_PLUGIN_PATH . 'includes/patient-dashboard.php';
  require_once PM_PLUGIN_PATH . 'includes/patient-category-hooks.php';
  require_once PM_PLUGIN_PATH . 'includes/patients-list.php';
  require_once PM_PLUGIN_PATH . 'includes/patient-orders.php';
});

add_action('admin_enqueue_scripts', function ($hook) {
    // Load only on your plugin pages
    if (
        !isset($_GET['page']) ||
        !in_array($_GET['page'], [
            'patient_dashboard',
            'patient_orders',
            'patients_list'
        ], true)
    ) {
        return;
    }

    wp_enqueue_style(
        'pm-dashboard',
        PM_PLUGIN_URL . 'assets/dashboard.css',
        []
    );

    wp_enqueue_style(
        'pm-bootstrap',
        PM_PLUGIN_URL . 'assets/bootstrap.min.css',
        []
    );
});

