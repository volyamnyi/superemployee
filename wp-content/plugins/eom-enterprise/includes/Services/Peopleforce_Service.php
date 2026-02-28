<?php
namespace EOM\Services;

class Peopleforce_Service
{
    private $base_endpoint = 'https://app.peopleforce.io/api/public/v3/employees?status=active';

    /**
     * Повертає список усіх активних працівників з PeopleForce
     * @return array
     */
    public function get_employees()
    {
        // Кеш на 6 годин
        /*$cached = get_transient('eom_pf_employees');
        if ($cached) {
            return $cached;
        }*/

        $api_key = get_option('eom_pf_token'); 
        if (empty($api_key)) {
            error_log('[EOM] PeopleForce API Key не вказаний');
            return [];
        }

        $allEmployees = [];
        $page = 1;
        $totalPages = 1;

        do {
            $url = $this->base_endpoint . '&page=' . $page;

            $response = wp_remote_get($url, [
                'headers' => [
                    "X-API-KEY" => trim($api_key),
                    'Accept'    => '*/*'
                ],
                'timeout' => 15
            ]);

            if (is_wp_error($response)) {
                error_log('[EOM] PeopleForce API error: ' . $response->get_error_message());
                break;
            }

            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);

            if (!isset($data['data']) || !is_array($data['data'])) {
                error_log('[EOM] PeopleForce API returned invalid data: ' . substr($body, 0, 200));
                break;
            }

            $employees = array_filter($data['data'], function ($emp) {
                return isset($emp['status'], $emp['access']) &&
                       $emp['status'] === 'employed' || $emp['status'] === 'probation' &&
                       $emp['access'] === true;
            });

            $allEmployees = array_merge($allEmployees, $employees);

            // Отримуємо загальну кількість сторінок
            $totalPages = $data['metadata']['pagination']['pages'] ?? 1;
            $page++;

        } while ($page <= $totalPages);

        set_transient('eom_pf_employees', $allEmployees, 6 * HOUR_IN_SECONDS);

        return $allEmployees;
    }

    /**
     * Перевіряє, чи є email дійсним працівником
     * @param string $email
     * @return bool
     */
    public function is_valid_employee($email)
    {
        $employees = $this->get_employees();
        foreach ($employees as $emp) {
            if (isset($emp['email']) && $emp['email'] === $email) return true;
        }
        return false;
    }

    /**
     * Очистка кешу (для дебагу)
     */
    public function clear_cache()
    {
        delete_transient('eom_pf_employees');
    }
}