<?php
// Lógica de dados para relatórios
$users_stats_stmt = $pdo->query("SELECT COUNT(CASE WHEN created_at >= CURRENT_DATE THEN 1 END) AS users_today, COUNT(CASE WHEN created_at >= date_trunc('month', CURRENT_TIMESTAMP) THEN 1 END) AS users_this_month FROM users");
$stats_users = $users_stats_stmt->fetch(PDO::FETCH_ASSOC);
$users_month_other_days = $stats_users['users_this_month'] - $stats_users['users_today'];
?>
<div class="page-header">
    <h1>Relatórios</h1>
</div>

<div style="max-width: 400px; margin: auto; background-color: var(--bg-light); padding: 2rem; border-radius: 8px;">
    <h2>Novos Usuários no Mês</h2>
    <canvas id="usersPieChart"></canvas>
</div>

<script>
// Script do gráfico
const ctx = document.getElementById('usersPieChart');
if (ctx) {
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Cadastrados Hoje', 'Outros Dias do Mês'],
            datasets: [{
                data: [<?= $stats_users['users_today'] ?>, <?= $users_month_other_days ?>],
                backgroundColor: ['#3FB950', '#58A6FF'],
                borderColor: 'var(--bg-light)',
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { labels: { color: 'var(--text-primary)' } } }
        }
    });
}
</script>