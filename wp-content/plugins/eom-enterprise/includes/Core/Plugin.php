<?php
namespace EOM\Core;

class Plugin
{
    public function init()
    {
        require_once EOM_PATH . 'includes/Admin/Admin_Page.php';
        require_once EOM_PATH . 'includes/API/Rest_Controller.php';
        require_once EOM_PATH . 'includes/Services/Peopleforce_Service.php';

        (new \EOM\Admin\Admin_Page())->init();

        add_action('init', [$this, 'register_shortcode']);

        add_action('rest_api_init', function () {
            (new \EOM\API\Rest_Controller())->register();
        });

        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
    }

    public function register_shortcode()
    {
        add_shortcode('eom_voting', function ($atts) {
            $pfService = new \EOM\Services\Peopleforce_Service();
            $employees = $pfService->get_employees();
            ob_start();
            include EOM_PATH . 'templates/voting-form.php';
            return ob_get_clean();
        });
    }

    public function enqueue_assets()
    {
        wp_enqueue_style(
            'glider-css',
            'https://cdn.jsdelivr.net/npm/glider-js@1/glider.min.css'
        );

        wp_enqueue_script(
            'glider-js',
            'https://cdn.jsdelivr.net/npm/glider-js@1/glider.min.js',
            [],
            null,
            true
        );

        wp_enqueue_style('eom-style', EOM_URL . 'public/css/style.css');
        wp_enqueue_script('eom-app', EOM_URL . 'public/js/app.js', ['glider-js'], null, true);

        wp_localize_script('eom-app', 'eomData', [
            'restUrl' => esc_url(rest_url('eom/v1/')),
            'googleClientId' => get_option('eom_google_client_id'),
            'googleRedirectUri' => admin_url('admin-post.php?action=eom_google_auth')
        ]);
    }
}
