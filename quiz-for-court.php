<?php
/*
* Plugin Name: Quiz For Court
* Description: Wordpress Custom Plugin For Quiz Court With Woocommerce
* Version: 1.0
* Author: 610 Web Lab
*/

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 


define('QFC_PLUGIN_NAME', plugin_basename(__FILE__));

define('QFC_PLUGIN_PATH', __DIR__);

define('QFC_PLUGIN_URL', plugin_dir_url(__FILE__));

define('QFC_CERTIFICATE_PREFIX', 73301);



include_once(QFC_PLUGIN_PATH.'/class-quiz-court.php');

include_once(QFC_PLUGIN_PATH.'/class-quiz-frontend.php');

include_once(QFC_PLUGIN_PATH.'/quiz-language-label.php');

function qfc_checking_woocommerce() {
    global $wpdb;

    // Check if WooCommerce is active

    if ( ! class_exists( 'WooCommerce' ) ) {

        add_action( 'admin_notices', 'qfc_woocommerce_missing_notice' );

        return; // Stop further execution

    }

    $table = $wpdb->prefix . 'qfc_quiz';
    $tableOption = "{$wpdb->prefix}qfc_quiz_options";

    $column = $wpdb->get_results("SHOW COLUMNS FROM $table LIKE 'language'");
    if (empty($column)) {
        $wpdb->query("ALTER TABLE $table ADD `language` VARCHAR(20) DEFAULT 'en'");
    }

    $column = $wpdb->get_results("SHOW COLUMNS FROM $tableOption LIKE 'introduction_spanish'");
    if (empty($column)) {
        $wpdb->query("ALTER TABLE $tableOption ADD `introduction_spanish` text DEFAULT NULL After introduction");
    }

    $column = $wpdb->get_results("SHOW COLUMNS FROM $tableOption LIKE 'conclusion_spanish'");
    if (empty($column)) {
        $wpdb->query("ALTER TABLE $tableOption ADD `conclusion_spanish` text DEFAULT NULL After conclusion");
    }

    global  $QFC_QuizCourt;

    // Initialize the main plugin class
    $QFC_QuizCourt = QFC_QuizCourt::GetInstance();

    $QFC_QuizCourt->InitPlugin();
}

// Display admin notice if WooCommerce is not active
function qfc_woocommerce_missing_notice() {
    echo '<div class="notice notice-error"><p>';
        esc_html_e( 'WooCommerce is required for this plugin to work. Please activate WooCommerce.');
    echo '</p></div>';
}

// Hook into `plugins_loaded`
add_action( 'plugins_loaded', 'qfc_checking_woocommerce' );

// Register the activation hook
register_activation_hook( __FILE__, 'qfc_plugin_activation' );

function qfc_plugin_activation() {

    if ( ! class_exists( 'WooCommerce' ) ) {
        wp_die(
            esc_html__( 'WooCommerce is required for this plugin to be activated. Please install and activate WooCommerce.'),
            esc_html__( 'Plugin Activation Error'),
            array( 'back_link' => true )
        );

    }

    // Initialize the plugin for the first time (e.g., create tables)
    $QFC_QuizCourt = QFC_QuizCourt::GetInstance();

    $QFC_QuizCourt->Activate();
}
function force_https_for_multisite_uploads($wp_upload_dir) {

    // Check if the site is using HTTPS

    if (is_ssl()) {

        // Force HTTPS in the upload URL for multisite

        $wp_upload_dir['url'] = str_replace('http://', 'https://', $wp_upload_dir['url']);

    }

    return $wp_upload_dir;

}

add_filter('upload_dir', 'force_https_for_multisite_uploads');