<?php
namespace EOM\Services;

class Voting_Service
{
    public function store_vote($user, $employees, $anonymous, $ip, $fingerprint)
    {
        global $wpdb;
        $month = date('Y-m');

        foreach ($employees as $employee) {
            $wpdb->insert(
                $wpdb->prefix . 'eom_votes',
                [
                    'voter_email'   => $user['email'],
                    'voter_name'    => $user['name'],
                    'employee_email'=> sanitize_email($employee),
                    'month_key'     => $month,
                    'ip_address'    => $ip,
                    'user_agent'    => $_SERVER['HTTP_USER_AGENT'],
                    'fingerprint'   => sanitize_text_field($fingerprint),
                    'is_anonymous'  => $anonymous ? 1 : 0,
                    'created_at'    => current_time('mysql')
                ]
            );
        }
    }
}