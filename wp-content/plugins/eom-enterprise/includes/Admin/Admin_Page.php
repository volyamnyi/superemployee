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
                        <input type="password" name="eom_google_client_id"
                               value="<?php echo esc_attr(get_option('eom_google_client_id')); ?>"
                               style="width: 400px;">
                    </td>
                </tr>
                <tr valign="top">
                    <th scope="row">Google Client Secret</th>
                    <td>
                        <input type="password" name="eom_google_client_secret"
                               value="<?php echo esc_attr(get_option('eom_google_client_secret')); ?>"
                               style="width: 400px;">
                    </td>
                </tr>
                <tr valign="top">
                    <th scope="row">PeopleForce API Token</th>
                    <td>
                        <input type="password" name="eom_pf_token"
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
        <h2>🏆 TOP-3 працівники</h2>
        <div id="top-employees" style="display:flex;gap:30px;margin-bottom:20px;"></div>

        <div style="margin-bottom:15px;">
            <button id="prev-month">⬅ Попередній місяць</button>
            <input type="month" id="eom-month-select" value="<?php echo date('Y-m'); ?>">
            <button id="next-month">Наступний місяць ➡</button>
        </div>
        <div style="margin-bottom:15px;">
    <strong>Локація:</strong>
        <button class="eom-location-filter" data-location="all">Всі</button>
        <button class="eom-location-filter" data-location="53759">Львів</button>
        <button class="eom-location-filter" data-location="51910">Київ</button>
        <button class="eom-location-filter" data-location="58604">Дніпро</button>
        <button class="eom-location-filter" data-location="58602">Одеса</button>
        <button class="eom-location-filter" data-location="50369">Віддалена робота</button>
    </div>
    <div style="margin-bottom:20px;">
        <button id="export-month">⬇ Експорт місяця</button>
        <button id="export-year">⬇ Експорт року</button>
    </div>

    
        <canvas id="eomChart" width="800" height="400"></canvas>

        <div id="employee-details" style="margin-top:30px;">
            <h2>Деталі голосування</h2>
            <ul id="employee-votes-list"></ul>
        </div>

        <script>
            const eomRestNonce = '<?php echo wp_create_nonce('wp_rest'); ?>';
        </script>

        <script>
document.addEventListener('DOMContentLoaded', async () => {
    const ctx = document.getElementById('eomChart').getContext('2d');
    let chart;
    let currentLocation = 'all';
    const monthInput = document.getElementById('eom-month-select');

    const eomRestNonce = '<?php echo wp_create_nonce('wp_rest'); ?>';

    function adjustMonth(dateStr, delta) {
        const [year, month] = dateStr.split('-').map(Number);
        const d = new Date(year, month - 1 + delta);
        const m = (d.getMonth() + 1).toString().padStart(2, '0');
        return `${d.getFullYear()}-${m}`;
    }

    async function loadChart(month = null) {
        let url = "<?php echo esc_url(rest_url('eom/v1/live-rating')); ?>";
        const params = new URLSearchParams();
        if (month) params.append('month', month);
        if (currentLocation !== 'all') params.append('location', currentLocation);
        url += '?' + params.toString();

        const res = await fetch(url, { headers: { 'X-WP-Nonce': eomRestNonce } });
        const data = await res.json();

        renderTopEmployees(data);

        const labels = data.map(e => e.name);
        const emails = data.map(e => e.employee_email);
        const votes = data.map(e => e.votes);

        if (chart) {
            chart.data.labels = labels;
            chart.data.emails = emails;
            chart.data.datasets[0].data = votes;
            chart.update();
        } else {
            chart = new Chart(ctx, {
                type: 'bar',
                data: { labels, datasets: [{ label: 'Голосів', data: votes, backgroundColor: 'rgba(54, 162, 235, 0.6)' }] },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0, stepSize: 1 } } }
                }
            });

            ctx.canvas.onclick = (evt) => {
                const points = chart.getElementsAtEventForMode(evt, 'nearest', { intersect: true }, true);
                if (points.length) {
                    const firstPoint = points[0];
                    const email = chart.data.emails[firstPoint.index];
                    loadEmployeeDetails(email, monthInput.value);
                }
            };
        }
    }

    function renderTopEmployees(data) {
        const container = document.getElementById('top-employees');
        container.innerHTML = '';
        if (!data.length) return;

        const sorted = [...data].sort((a,b) => b.votes - a.votes);
        const medals = ['🥇','🥈','🥉'];

        let lastVotes = null;
        let lastMedalIndex = 0;

        sorted.slice(0,3).forEach((emp,index) => {
            if (emp.votes !== lastVotes) {
                lastMedalIndex = index;
                lastVotes = emp.votes;
            }

            const medal = medals[lastMedalIndex] || '🏅';
            const div = document.createElement('div');
            div.style.textAlign = 'center';
            div.innerHTML = `
                <div style="font-size:28px">${medal}</div>
                <img src="${emp.avatar}" style="width:80px;height:80px;border-radius:50%">
                <div><b>${emp.name}</b></div>
                <div>${emp.votes} голосів</div>
            `;
            container.appendChild(div);
        });
    }

    async function loadEmployeeDetails(email, month) {
        const list = document.getElementById('employee-votes-list');
        list.innerHTML = '<li>Завантаження...</li>';
        try {
            const res = await fetch("<?php echo esc_url(rest_url('eom/v1/employee-votes')); ?>" +
                                    '?email=' + encodeURIComponent(email) +
                                    '&month=' + encodeURIComponent(month),
                                    { headers: { 'X-WP-Nonce': eomRestNonce } });
            const votes = await res.json();
            list.innerHTML = '';
            if (!votes.length) { list.innerHTML = '<li>Голосів ще немає</li>'; return; }
            votes.forEach(vote => {
                const voter = vote.voter_name;
                const li = document.createElement('li');
                li.textContent = `${vote.created_at} — ${voter} — Категорія: ${vote.value_type} — Подяка: ${vote.gratitude_text}`;
                list.appendChild(li);
            });
        } catch(err) {
            console.error(err);
            list.innerHTML = '<li>Помилка завантаження</li>';
        }
    }

    async function downloadCSV(url) {
        const res = await fetch(url, { headers: { 'X-WP-Nonce': eomRestNonce } });
        const data = await res.json();
        const blob = new Blob([data.content], { type: 'text/csv' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = data.filename;
        link.click();
    }

    loadChart(monthInput.value);

    document.getElementById('prev-month').addEventListener('click', () => {
        monthInput.value = adjustMonth(monthInput.value, -1);
        loadChart(monthInput.value);
    });
    document.getElementById('next-month').addEventListener('click', () => {
        monthInput.value = adjustMonth(monthInput.value, 1);
        loadChart(monthInput.value);
    });
    monthInput.addEventListener('change', () => loadChart(monthInput.value));

    document.querySelectorAll('.eom-location-filter').forEach(btn => {
        btn.addEventListener('click', () => {
            currentLocation = btn.dataset.location;
            document.querySelectorAll('.eom-location-filter').forEach(b => b.style.fontWeight='normal');
            btn.style.fontWeight = 'bold';
            loadChart(monthInput.value);
        });
    });

    document.getElementById('export-month').addEventListener('click', () => {
    const url = "<?php echo esc_url(rest_url('eom/v1/export-month')); ?>?month=" + monthInput.value + "&location=" + currentLocation;
    downloadCSV(url);
});

document.getElementById('export-year').addEventListener('click', () => {
    const year = monthInput.value.substring(0,4);
    const url = "<?php echo esc_url(rest_url('eom/v1/export-year')); ?>?year=" + year + "&location=" + currentLocation;
    downloadCSV(url);
});

    setInterval(() => {
        const today = new Date();
        const currentMonth = `${today.getFullYear()}-${(today.getMonth()+1).toString().padStart(2,'0')}`;
        if (monthInput.value === currentMonth) loadChart(monthInput.value);
    }, 5000);

});
</script>
    </div>
    <?php
    }
}
