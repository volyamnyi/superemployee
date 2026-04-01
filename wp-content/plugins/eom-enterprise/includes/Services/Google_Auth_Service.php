<?php
namespace EOM\Services;

use Google\Client;

class Google_Auth_Service
{
    public function verify($token)
    {
        $client = new Client(['client_id' => get_option('eom_google_client_id')]);
        $payload = $client->verifyIdToken($token);

        if (!$payload)
            throw new \Exception('Invalid Google token');

        if (!isset($payload['email_verified']) || !$payload['email_verified'])
            throw new \Exception('Email not verified');

        return [
            'email' => sanitize_email($payload['email']),
            'name' => sanitize_text_field($payload['name'])
        ];
    }

    public static function handle_redirect()
    {
        if (!isset($_GET['code'])) {
            wp_redirect(home_url());
            exit;
        }

        $code = $_GET['code'];
        $client_id = get_option('eom_google_client_id');
        $client_secret = get_option('eom_google_client_secret');
        $redirect_uri = admin_url('admin-post.php?action=eom_google_auth');

        // Обмін коду на токен
        $response = wp_remote_post('https://oauth2.googleapis.com/token', [
            'headers' => ['Content-Type' => 'application/x-www-form-urlencoded'],
            'body' => http_build_query([
                'code' => $code,
                'client_id' => $client_id,
                'client_secret' => $client_secret,
                'redirect_uri' => $redirect_uri,
                'grant_type' => 'authorization_code'
            ])
        ]);

        if (is_wp_error($response))
            wp_die('Google Auth Error: ' . $response->get_error_message());

        $body = json_decode(wp_remote_retrieve_body($response), true);
        if (isset($body['error']))
            wp_die('Google Auth Error: ' . esc_html($body['error_description'] ?? $body['error']));

        $id_token = $body['id_token'] ?? null;
        if (!$id_token)
            wp_die('Invalid ID token');

        $google_service = new self();
        $user_data = $google_service->verify($id_token);

        if (!session_id())
            session_start();
        $_SESSION['eom_google_user'] = $user_data;  
        wp_redirect(home_url('/voting/'));
        exit;
    }
}
