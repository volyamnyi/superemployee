<?php
namespace EOM\Core;

/*class Cron_Service
{
    public function init()
    {
        if (!wp_next_scheduled('eom_calculate_results')) {
            wp_schedule_event(strtotime('first day of next month 00:00:00'), 'monthly', 'eom_calculate_results');
        }

        add_action('eom_calculate_results', [$this, 'calculate_results']);
    }

    public function calculate_results()
    {
        global $wpdb;
        $month = date('Y-m', strtotime('-1 month'));

        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT employee_email, COUNT(*) as votes
             FROM {$wpdb->prefix}eom_votes
             WHERE month_key = %s
             GROUP BY employee_email
             ORDER BY votes DESC
             LIMIT 3",
            $month
        ));

        $place = 1;
        foreach ($results as $row) {
            $wpdb->insert($wpdb->prefix . 'eom_results', [
                'month_key' => $month,
                'employee_email' => $row->employee_email,
                'place' => $place,
                'votes' => $row->votes
            ]);
            $place++;
        }
    }
}*/