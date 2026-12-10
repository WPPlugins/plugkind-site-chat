<?php

/**
 * Plugin Name:       Plugkind Site Chat
 * Description:       On-site chat for WooCommerce stores: visitors write from any page or product, you answer from one inbox in WordPress. One conversation per visitor, product context, unlimited chats.
 * Version:           1.0.6
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Plugkind
 * Author URI:        https://plugkind.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       plugkind-site-chat
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/* WooCommerce: compatible with High-Performance Order Storage (HPOS). */
add_action( 'before_woocommerce_init', function () {
    if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
} );
define( 'PKSC_VER', '1.0.6' );
define( 'PKSC_FILE', __FILE__ );
define( 'PKSC_URL', plugin_dir_url( __FILE__ ) );
/* Freemius SDK bootstrap */
if ( !function_exists( 'pksc_fs' ) ) {
    function pksc_fs() {
        global $pksc_fs;
        if ( !isset( $pksc_fs ) ) {
            require_once dirname( __FILE__ ) . '/vendor/freemius/start.php';
            $pksc_fs = fs_dynamic_init( array(
                'id'               => '45350',
                'slug'             => 'plugkind-site-chat',
                'type'             => 'plugin',
                'public_key'       => 'pk_7aafdd1ea00f27c7eb3765abc151f',
                'is_premium'       => false,
                'premium_suffix'   => 'Pro',
                'has_addons'       => false,
                'has_paid_plans'   => true,
                'is_org_compliant' => true,
                'menu'             => array(
                    'slug'    => 'pksc-inbox',
                    'contact' => true,
                    'support' => false,
                    'account' => true,
                    'pricing' => true,
                ),
                'is_live'          => true,
            ) );
        }
        return $pksc_fs;
    }

    pksc_fs();
    do_action( 'pksc_fs_loaded' );
}
function pksc_pro() {
    return pksc_fs()->can_use_premium_code() && is_readable( __DIR__ . '/includes/pro.php' );
}

require_once __DIR__ . '/includes/core.php';
require_once __DIR__ . '/includes/admin.php';
require_once __DIR__ . '/includes/front.php';
register_deactivation_hook( __FILE__, function () {
    wp_clear_scheduled_hook( 'pksc_ai' );
    wp_clear_scheduled_hook( 'pksc_cleanup_chat_rate' );
} );
