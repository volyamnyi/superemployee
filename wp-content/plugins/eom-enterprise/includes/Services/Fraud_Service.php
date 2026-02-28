<?php
namespace EOM\Services;

class Fraud_Service
{
    public function validate($email, $ip, $fingerprint, $month)
    {
        global $wpdb;

        // Перевірка повторного голосування
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}eom_votes WHERE voter_email = %s AND month_key = %s",
            $email, $month
        ));
        if ($exists > 0) throw new \Exception('Ви вже голосували цього місяця');

        // Ліміт голосів з одного IP
        $ipCount = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}eom_votes WHERE ip_address = %s AND month_key = %s",
            $ip, $month
        ));
        if ($ipCount > 3) {
            $this->log($email, $ip, 'IP limit exceeded');
            throw new \Exception('Сумнівна активність з вашого IP');
        }
    }

    private function log($email, $ip, $reason)
    {
        global $wpdb;
        $wpdb->insert($wpdb->prefix . 'eom_fraud_log', [
            'voter_email' => $email,
            'ip_address'  => $ip,
            'reason'      => $reason,
            'created_at'  => current_time('mysql')
        ]);
    }
}