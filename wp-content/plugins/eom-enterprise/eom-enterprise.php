<?php
/**
 * Plugin Name: Super Employee
 * Description: Enterprise voting system with PeopleForce integration, 3D slider and live rating.
 * Version: 1.0.0
 * Author: Internal IT
 */
if (!defined('ABSPATH'))
    exit;

define('EOM_VERSION', '1.0.0');
define('EOM_PATH', plugin_dir_path(__FILE__));
define('EOM_URL', plugin_dir_url(__FILE__));

if (file_exists(EOM_PATH . 'vendor/autoload.php')) {
    require_once EOM_PATH . 'vendor/autoload.php';
}

require_once EOM_PATH . 'includes/Core/Activator.php';
require_once EOM_PATH . 'includes/Core/Plugin.php';
require_once EOM_PATH . 'includes/Services/Google_Auth_Service.php';

if (file_exists(EOM_PATH . 'includes/Core/Activator.php')) {
    require_once EOM_PATH . 'includes/Core/Activator.php';
}


add_action('admin_post_eom_google_auth', ['EOM\Services\Google_Auth_Service', 'handle_redirect']);
add_action('admin_post_nopriv_eom_google_auth', ['EOM\Services\Google_Auth_Service', 'handle_redirect']);

register_activation_hook(__FILE__, ['EOM\Core\Activator', 'activate']);
register_deactivation_hook(__FILE__, ['EOM\Core\Activator', 'deactivate']);

add_action('plugins_loaded', function () {
    (new \EOM\Core\Plugin())->init();
});


// ================== Google OAuth redirect ==================
add_action('admin_post_nopriv_eom_google_auth', [\EOM\Services\Google_Auth_Service::class, 'handle_redirect']);
add_action('init', function () {
    if (!session_id()) {
        session_start();
    }
}, 1);

add_action('init', function () {
    if (isset($_GET['eom_logout'])) {
        if (!session_id())
            session_start();
        session_destroy();
        wp_redirect(home_url());
        exit;
    }
});
