setInterval(async () => {
    const container = document.getElementById('eom-live-ranking');
    const res = await fetch('/wp-json/eom/v1/live');
    const data = await res.json();

    container.innerHTML = '';
    data.forEach(emp => {
        const div = document.createElement('div');
        div.textContent = `${emp.employee_email}: ${emp.votes} голосів`;
        container.appendChild(div);
    });
}, 10000); // оновлення кожні 10 секунд