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

        register_rest_route('eom/v1', '/my-votes', [
            'methods' => 'GET',
            'callback' => [$this, 'get_my_votes'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('eom/v1', '/live-rating', [
            'methods' => 'GET',
            'callback' => [$this, 'get_live_rating'],
            'permission_callback' => '__return_true'
        ]);

        register_rest_route('eom/v1', '/employee-votes', [
            'methods' => 'GET',
            'callback' => [$this, 'get_employee_votes'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route('eom/v1', '/export-month', [
            'methods' => 'GET',
            'callback' => [$this, 'export_month'],
            'permission_callback' => function () {
                return current_user_can('manage_options');  
            },
        ]);

        register_rest_route('eom/v1', '/export-year', [
            'methods' => 'GET',
            'callback' => [$this, 'export_year'],
            'permission_callback' => function () {
                return current_user_can('manage_options'); 
            },
        ]);
    }

    public function get_employee_votes()
    {
        global $wpdb;

        $email = sanitize_email($_GET['email'] ?? '');
        $month = sanitize_text_field($_GET['month'] ?? date('Y-m'));

        if (!$email)
            return rest_ensure_response([]);

        $table = $wpdb->prefix . 'eom_votes';

        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT voter_name, is_anonymous, gratitude_text, value_type, created_at
         FROM $table
         WHERE employee_email = %s AND month_key = %s
         ORDER BY created_at ASC",
            $email, $month
        ), ARRAY_A);

        return rest_ensure_response($results);
    }

    public function get_my_votes()
    {
        global $wpdb;

        if (empty($_SESSION['eom_google_user']['email'])) {
            return rest_ensure_response([]);
        }

        $voter_email = sanitize_email($_SESSION['eom_google_user']['email']);
        $month_key = date('Y-m');

        $results = $wpdb->get_col($wpdb->prepare(
            "SELECT employee_email 
             FROM {$wpdb->prefix}eom_votes 
             WHERE voter_email = %s AND month_key = %s",
            $voter_email,
            $month_key
        ));

        return rest_ensure_response($results ?: []);
    }

    public function handle_vote($request)
    {
        global $wpdb;

        if (empty($_SESSION['eom_google_user']) || empty($_SESSION['eom_google_user']['email'])) {
            return new WP_REST_Response(['message' => 'Необхідна авторизація'], 403);
        }

        $table = $wpdb->prefix . 'eom_votes';
        $data = $request->get_json_params() ?? [];

        $employees = $data['employees'] ?? [];
        $gratitude = sanitize_textarea_field($data['gratitude_text'] ?? '');
        $value_type = sanitize_text_field($data['value_type'] ?? '');
        $fingerprint = sanitize_text_field($data['fingerprint'] ?? '');

        if (empty($employees) || empty($gratitude) || empty($value_type)) {
            return new WP_REST_Response(['message' => 'Заповніть усі поля'], 400);
        }

        $current_user = $_SESSION['eom_google_user'];
        $voter_email = sanitize_email($current_user['email']);
        $voter_name = !empty($data['anonymous']) ? 'Анонім|' . sanitize_text_field($current_user['name']) : sanitize_text_field($current_user['name']);
        $month_key = date('Y-m');

        $inserted_count = 0;

        foreach ($employees as $emp_email) {
            $emp_email = sanitize_email($emp_email);

            $exists = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) 
             FROM $table 
             WHERE voter_email = %s 
             AND employee_email = %s 
             AND month_key = %s",
                $voter_email,
                $emp_email,
                $month_key
            ));

            if ($exists > 0) {
                continue;
            }

            $wpdb->insert(
                $table,
                [
                    'voter_email' => $voter_email,
                    'voter_name' => $voter_name,
                    'employee_email' => $emp_email,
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

            $inserted_count++;

            // Email
            /*wp_mail(
                $emp_email,
                'Вам подяка від колеги 🎉',
                str_starts_with('Анонім|') ? "Ви отримали голос!\n\nПодяка: $gratitude\nКатегорія: $value_type\nВід: Анонім" : "Ви отримали голос!\n\nПодяка: $gratitude\nКатегорія: $value_type\nВід: $voter_name"
            );*/
        }

        if ($inserted_count === 0) {
            return new WP_REST_Response([
                'message' => 'Ви вже голосували за цього працівника у цьому місяці'
            ], 403);
        }

        return new WP_REST_Response(['message' => 'Голосування успішне']);
    }

    public function get_live_rating($request)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'eom_votes';

        $month = $request->get_param('month') ?: date('Y-m');
        $location = $request->get_param('location');

        $employees_file = WP_CONTENT_DIR . '/uploads/eom_cache/employees.json';

        if (!file_exists($employees_file)) {
            return rest_ensure_response([]);
        }

        $employees = json_decode(file_get_contents($employees_file), true);

        $allowed_locations = [53759, 58604, 58602];

        if ($location && $location !== 'all') {
            $allowed_locations = [(int) $location];
        }

        $employee_map = [];
        $employee_emails = [];

        foreach ($employees as $emp) {
            if (!isset($emp['location']['id']))
                continue;

            if (!in_array($emp['location']['id'], $allowed_locations))
                continue;

            $email = sanitize_email($emp['email']);

            $employee_emails[] = $email;

            $employee_map[$email] = [
                'name' => $emp['full_name'],
                'avatar' => $emp['avatar_url']
            ];
        }

        if (!$employee_emails)
            return rest_ensure_response([]);

        $placeholders = implode(',', array_fill(0, count($employee_emails), '%s'));

        $query = "
        SELECT employee_email, COUNT(*) as votes
        FROM $table
        WHERE month_key = %s
        AND employee_email IN ($placeholders)
        GROUP BY employee_email
        ORDER BY votes DESC
    ";

        $params = array_merge([$month], $employee_emails);

        $results = $wpdb->get_results(
            $wpdb->prepare($query, ...$params),
            ARRAY_A
        );

        foreach ($results as &$row) {
            $email = $row['employee_email'];

            $row['name'] = $employee_map[$email]['name'] ?? $email;
            $row['avatar'] = $employee_map[$email]['avatar'] ?? '';
        }

        return rest_ensure_response($results);
    }

    public function export_month($request) {
    global $wpdb;
    $table = $wpdb->prefix . 'eom_votes';
    $month = sanitize_text_field($request->get_param('month') ?? date('Y-m'));

    $results = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT employee_email, COUNT(*) as votes
             FROM $table
             WHERE month_key = %s
             GROUP BY employee_email
             ORDER BY votes DESC",
            $month
        ),
        ARRAY_A
    );

    // Формуємо CSV
    $csv = "Employee Email,Votes\n";
    foreach ($results as $row) {
        $csv .= "{$row['employee_email']},{$row['votes']}\n";
    }

    return rest_ensure_response([
        'content' => $csv,
        'filename' => "votes_{$month}.csv"
    ]);
}

public function export_year($request) {
    global $wpdb;
    $table = $wpdb->prefix . 'eom_votes';
    $year = sanitize_text_field($request->get_param('year') ?? date('Y'));

    $results = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT employee_email, COUNT(*) as votes
             FROM $table
             WHERE month_key LIKE %s
             GROUP BY employee_email
             ORDER BY votes DESC",
            $year . '%'
        ),
        ARRAY_A
    );

    $csv = "Employee Email,Votes\n";
    foreach ($results as $row) {
        $csv .= "{$row['employee_email']},{$row['votes']}\n";
    }

    return rest_ensure_response([
        'content' => $csv,
        'filename' => "votes_{$year}.csv"
    ]);
}
}
