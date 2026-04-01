async function renderCharts() {
    const res = await fetch('/wp-json/eom/v1/live');
    const data = await res.json();
    const ctx = document.getElementById('eom-chart').getContext('2d');

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.map(e => e.employee_email),
            datasets: [{
                label: 'Голоси',
                data: data.map(e => e.votes),
                backgroundColor: 'rgba(75, 192, 192, 0.5)'
            }]
        }
    });
}
renderCharts();