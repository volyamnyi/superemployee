<?php

namespace EOM\API;

use WP_REST_Controller;
use WP_REST_Response;

class Rest_Controller extends WP_REST_Controller
{
    public function register()
    {
        register_rest_route('eom/v1', '/vote', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_vote'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('eom/v1', '/live-rating', [
            'methods' => 'GET',
            'callback' => [$this, 'get_live_rating'],
            'permission_callback' => '__return_true'
        ]);
    }

    public function handle_vote($request)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'eom_votes';

        $data = $request->get_json_params() ?? [];

        $employees = $data['employees'] ?? [];
        $gratitude = sanitize_textarea_field($data['gratitude_text'] ?? '');
        $value_type = sanitize_text_field($data['value_type'] ?? '');
        $fingerprint = sanitize_text_field($data['fingerprint'] ?? '');

        if (empty($employees) || empty($gratitude) || empty($value_type)) {
            return new WP_REST_Response(['message' => 'Заповніть усі поля'], 400);
        }

        // $current_user = wp_get_current_user();
        $current_user = $_SESSION['eom_google_user'] ?? [
            'email' => 'guest@example.com',
            'name' => 'Гість'
        ];

        $voter_email = $current_user->user_email ?: 'guest';
        $voter_name = !empty($data['anonymous']) ? 'Анонім' : $current_user->display_name;

        $month_key = date('Y-m');  // для фільтрації по місяцю

        foreach ($employees as $emp_email) {
            $inserted = $wpdb->insert(
                $table,
                [
                    'voter_email' => $voter_email,
                    'voter_name' => $voter_name,
                    'employee_email' => sanitize_email($emp_email),
                    'month_key' => $month_key,
                    'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                    'fingerprint' => $fingerprint,
                    'is_anonymous' => !empty($data['anonymous']) ? 1 : 0,
                    'created_at' => current_time('mysql'),
                    'gratitude_text' => $gratitude,
                    'value_type' => $value_type
                ],
                ['%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s']
            );

            if ($inserted === false) {
                return new WP_REST_Response([
                    'message' => 'DB ERROR',
                    'sql_error' => $wpdb->last_error
                ], 500);
            }

            // EMAIL
            $subject = 'Вам подяка від колеги 🎉';

            $message = "
                Ви отримали голос!

                Подяка:
            $gratitude

            Категорія: $value_type

            Від: $voter_name
            ";

            wp_mail($emp_email, $subject, $message);
        }

        return new WP_REST_Response(['message' => 'Голосування успішне']);
    }

    public function get_live_rating()
    {
        global $wpdb;

        $table = $wpdb->prefix . 'eom_votes';
        $month_key = date('Y-m');

        $results = $wpdb->get_results(
            $wpdb->prepare("
            SELECT employee_email, COUNT(*) as votes
            FROM $table
            WHERE month_key = %s
            GROUP BY employee_email
            ORDER BY votes DESC
        ", $month_key),
            ARRAY_A
        );

        return rest_ensure_response($results);
    }
}
