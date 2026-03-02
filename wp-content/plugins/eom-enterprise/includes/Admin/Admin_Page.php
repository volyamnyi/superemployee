<?php

namespace EOM\Admin;

class Admin_Page
{
    public function init()
    {
        add_action('admin_menu', function () {
            add_menu_page(
                'Super Employee',
                'EOM Dashboard',
                'manage_options',
                'eom-dashboard',
                [$this, 'render_settings_page'],
                'dashicons-awards',
                3
            );

            add_submenu_page(
                'eom-dashboard',
                'Live Rating',
                'Live Rating',
                'manage_options',
                'eom-live-rating',
                [$this, 'render_live_rating_page']
            );
        });

        add_action('admin_init', function () {
            register_setting('eom_settings_group', 'eom_google_client_id');
            register_setting('eom_settings_group', 'eom_pf_token');
            register_setting('eom_settings_group', 'eom_google_client_secret');
        });
    }

    public function render_settings_page()
    {
        ?>
    <div class="wrap">
        <h1>Super Employee – Налаштування</h1>

        <!-- ================= Основні налаштування ================= -->
        <form method="post" action="options.php">
            <?php
            settings_fields('eom_settings_group');
            do_settings_sections('eom_settings_group');
            ?>
            <table class="form-table">
                <tr valign="top">
                    <th scope="row">Google Client ID</th>
                    <td>
                        <input type="text" name="eom_google_client_id"
                               value="<?php echo esc_attr(get_option('eom_google_client_id')); ?>"
                               style="width: 400px;">
                    </td>
                </tr>
                <tr valign="top">
                    <th scope="row">Google Client Secret</th>
                    <td>
                        <input type="text" name="eom_google_client_secret"
                               value="<?php echo esc_attr(get_option('eom_google_client_secret')); ?>"
                               style="width: 400px;">
                    </td>
                </tr>
                <tr valign="top">
                    <th scope="row">PeopleForce API Token</th>
                    <td>
                        <input type="text" name="eom_pf_token"
                               value="<?php echo esc_attr(get_option('eom_pf_token')); ?>"
                               style="width: 400px;">
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>

       <h2>Синхронізація працівників PeopleForce</h2>
<form method="post">
    <?php wp_nonce_field('eom_sync_employees', 'eom_sync_nonce'); ?>
    <input type="submit" name="eom_sync_button" class="button button-primary" value="Синхронізувати зараз">
</form>

<?php
        if (!empty($_POST['eom_sync_button']) && check_admin_referer('eom_sync_employees', 'eom_sync_nonce')) {
            $service = new \EOM\Services\Peopleforce_Service();
            $employees = $service->fetch_employees_from_api();

            echo '<div class="notice notice-success is-dismissible"><p>Синхронізація завершена! Завантажено ' . count($employees) . ' працівників.</p></div>';
        }
?>
    </div>
    <?php
    }

    public function render_live_rating_page()
    {
        if (!current_user_can('manage_options'))
            return;

        wp_enqueue_script('chart-js', 'https://cdn.jsdelivr.net/npm/chart.js', [], null, true);

        ?>
        <div class="wrap">
            <h1>Live Rating – Super Employee</h1>
            <canvas id="eomChart" width="800" height="400"></canvas>
            <script>
                document.addEventListener('DOMContentLoaded', async () => {
                    const ctx = document.getElementById('eomChart').getContext('2d');
                    let chart;

                    async function loadChart() {
                        try {
                            const res = await fetch("<?php echo esc_url(rest_url('eom/v1/live-rating')); ?>");
                            const data = await res.json();

                            const labels = data.map(e => e.employee_email);
                            const votes = data.map(e => e.votes);

                            if (chart) {
                                chart.data.labels = labels;
                                chart.data.datasets[0].data = votes;
                                chart.update();
                            } else {
                                chart = new Chart(ctx, {
                                    type: 'bar',
                                    data: {
                                        labels: labels,
                                        datasets: [{
                                            label: 'Голосів',
                                            data: votes,
                                            backgroundColor: 'rgba(54, 162, 235, 0.6)'
                                        }]
                                    },
                                    options: {
                                        responsive: true,
                                        plugins: {
                                            legend: {
                                                display: false
                                            }
                                        },
                                        scales: {
                                            y: {
                                                beginAtZero: true,
                                                ticks: {
                                                    precision: 0,
                                                    stepSize: 1
                                                }
                                            }
                                        }
                                    }
                                });
                            }
                        } catch (err) {
                            console.error('Live rating error:', err);
                        }
                    }

                    loadChart();
                    setInterval(loadChart, 5000);
                });
            </script>
        </div>
<?php
    }
}
