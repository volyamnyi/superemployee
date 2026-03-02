<?php
/**
 * Plugin Name: Super Employee
 * Description: Enterprise voting system with PeopleForce integration, 3D slider and live rating.
 * Version: 1.0.0
 * Author: Internal IT
 */

if (!defined('ABSPATH')) exit;

define('EOM_VERSION', '1.0.0');
define('EOM_PATH', plugin_dir_path(__FILE__));
define('EOM_URL', plugin_dir_url(__FILE__));

require_once EOM_PATH . 'includes/Core/Activator.php';
require_once EOM_PATH . 'includes/Core/Plugin.php';

register_activation_hook(__FILE__, ['EOM\Core\Activator', 'activate']);
register_deactivation_hook(__FILE__, ['EOM\Core\Activator', 'deactivate']);

add_action('plugins_loaded', function() {
    (new \EOM\Core\Plugin())->init();
});
