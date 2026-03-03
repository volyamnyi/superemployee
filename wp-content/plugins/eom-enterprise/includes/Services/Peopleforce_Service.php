<?php
namespace EOM\Services;

class Peopleforce_Service
{
    private $base_endpoint = 'https://app.peopleforce.io/api/public/v3/employees?status=active';
    private $cache_file;

    public function __construct()
    {
        $this->cache_file = WP_CONTENT_DIR . '/uploads/eom_cache/employees.json';
        if (!file_exists(dirname($this->cache_file))) {
            mkdir(dirname($this->cache_file), 0755, true);
        }
    }

    /**
     * Отримати працівників з кешу (JSON файл) або API
     */
    public function get_employees(): array
    {
        if (file_exists($this->cache_file)) {
            $data = file_get_contents($this->cache_file);
            $employees = json_decode($data, true);
            if (is_array($employees)) {
                return $employees; // повертаємо кеш
            }
        }

        // Якщо файлу немає або він порожній, викликаємо API
        return $this->fetch_employees_from_api();
    }

    /**
     * Примусово отримати працівників з API та зберегти у файл
     */
    public function fetch_employees_from_api(): array
    {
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
                    'X-API-KEY' => trim($api_key),
                    'Accept' => '*/*'
                ],
                'timeout' => 20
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

            foreach ($data['data'] as $emp) {
                $status = $emp['status'] ?? '';
                $access = $emp['access'] ?? false;
                if (in_array($status, ['employed','probation'], true) && $access) {
                    $allEmployees[] = $emp;
                }
            }

            $totalPages = $data['metadata']['pagination']['pages'] ?? 1;
            $page++;
        } while ($page <= $totalPages);

        // Зберігаємо у JSON файл
        file_put_contents($this->cache_file, wp_json_encode($allEmployees, JSON_PRETTY_PRINT));

        error_log('Employees cached to file: ' . count($allEmployees));

        return $allEmployees;
    }

    /**
     * Очистити кеш (видалити файл)
     */
    public function clear_cache()
    {
        if (file_exists($this->cache_file)) {
            unlink($this->cache_file);
        }
    }
}