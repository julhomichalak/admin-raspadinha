<?php
// 1. LÓGICA PHP - BUSCANDO AS ESTATÍSTICAS
// =================================================================
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

// -- Estatísticas de Usuários --
$users_stats_stmt = $pdo->query("
    SELECT
        COUNT(id) AS total_users,
        COUNT(CASE WHEN created_at >= CURRENT_DATE THEN 1 END) AS users_today,
        COUNT(CASE WHEN created_at >= date_trunc('week', CURRENT_TIMESTAMP) THEN 1 END) AS users_this_week,
        COUNT(CASE WHEN created_at >= date_trunc('month', CURRENT_TIMESTAMP) THEN 1 END) AS users_this_month
    FROM users
");
$stats_users = $users_stats_stmt->fetch(PDO::FETCH_ASSOC);

// -- Estatísticas de Depósitos --
$deposits_stats_stmt = $pdo->query("
    SELECT
        COALESCE(SUM(CASE WHEN created_at >= CURRENT_DATE THEN amount ELSE 0 END), 0) AS value_today,
        COUNT(DISTINCT CASE WHEN created_at >= CURRENT_DATE THEN user_id END) AS depositors_today,

        COALESCE(SUM(CASE WHEN created_at >= date_trunc('week', CURRENT_TIMESTAMP) THEN amount ELSE 0 END), 0) AS value_this_week,
        COUNT(DISTINCT CASE WHEN created_at >= date_trunc('week', CURRENT_TIMESTAMP) THEN user_id END) AS depositors_this_week,

        COALESCE(SUM(CASE WHEN created_at >= date_trunc('month', CURRENT_TIMESTAMP) THEN amount ELSE 0 END), 0) AS value_this_month,
        COUNT(DISTINCT CASE WHEN created_at >= date_trunc('month', CURRENT_TIMESTAMP) THEN user_id END) AS depositors_this_month
    FROM deposits
    WHERE status = 'completed'
");
$stats_deposits = $deposits_stats_stmt->fetch(PDO::FETCH_ASSOC);


// -- Busca os últimos 50 usuários para a tabela --
$recent_users_stmt = $pdo->query("
    SELECT u.id, u.name, u.email, u.saldo, u.created_at, u.total_deposited, rl.name as level_name
    FROM users u
    LEFT JOIN referral_levels rl ON u.level_id = rl.id
    ORDER BY u.created_at DESC
    LIMIT 50
");
$users = $recent_users_stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepara dados para o gráfico de pizza
$users_month_other_days = $stats_users['users_this_month'] - $stats_users['users_today'];
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --background-color: #121212;
            --surface-color: #1e1e1e;
            --primary-color: #bb86fc;
            --secondary-color: #03dac6;
            --text-primary: #e0e0e0;
            --text-secondary: #a0a0a0;
            --border-color: #333;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            margin: 0; padding: 2rem; background-color: var(--background-color); color: var(--text-primary);
        }
        .container { max-width: 1400px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 1rem; margin-bottom: 2rem; }
        h1 { color: var(--primary-color); margin: 0; }
        h2 { color: var(--text-primary); border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem; margin-top: 2.5rem; }
        .logout-btn { color: var(--secondary-color); text-decoration: none; font-weight: bold; padding: 8px 16px; border: 1px solid var(--secondary-color); border-radius: 4px; transition: background-color 0.2s, color 0.2s; }
        .logout-btn:hover { background-color: var(--secondary-color); color: var(--background-color); }

        /* Estilos para os cartões de estatísticas */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; }
        .stat-card { background-color: var(--surface-color); padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.2); }
        .stat-card h3 { color: var(--text-secondary); font-size: 0.9rem; margin: 0 0 0.5rem 0; text-transform: uppercase; border: none; }
        .stat-card .stat-number { color: var(--primary-color); font-size: 2.5rem; font-weight: bold; margin: 0; }
        .stat-card .stat-details { color: var(--text-secondary); font-size: 0.9rem; }
        
        /* Estilos para a seção de gráficos e tabelas de resumo */
        .main-content-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-top: 2.5rem; }
        .chart-container, .summary-container { background-color: var(--surface-color); padding: 1.5rem; border-radius: 8px; }
        @media (max-width: 900px) { .main-content-grid { grid-template-columns: 1fr; } }

        /* Estilos para a tabela principal de usuários */
        #search-input { width: 100%; padding: 12px; margin-bottom: 1rem; background-color: #333; border: 1px solid #555; border-radius: 4px; color: var(--text-primary); font-size: 1rem; box-sizing: border-box; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: 12px 15px; border-bottom: 1px solid var(--border-color); }
        thead tr { background-color: #2a2a2a; }
        th { font-weight: 600; color: var(--text-secondary); text-transform: uppercase; font-size: 0.85rem; }
        tbody tr:hover { background-color: #2c2c2c; }
        .btn { background-color: #3700b3; color: white; padding: 8px 12px; text-decoration: none; border-radius: 4px; font-size: 0.9rem; transition: background-color 0.2s; }
        .btn:hover { background-color: var(--primary-color); }
    </style>
</head>
<body>

    <div class="container">
        <header class="header">
            <h1>Dashboard Principal</h1>
            <a href="../logout.php" class="logout-btn">Sair</a>
        </header>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total de Usuários</h3>
                <p class="stat-number"><?= $stats_users['total_users'] ?></p>
            </div>
            <div class="stat-card">
                <h3>Novos Usuários Hoje</h3>
                <p class="stat-number"><?= $stats_users['users_today'] ?></p>
            </div>
            <div class="stat-card">
                <h3>Depósitos Hoje</h3>
                <p class="stat-number">R$ <?= number_format($stats_deposits['value_today'], 2, ',', '.') ?></p>
                <p class="stat-details"><?= $stats_deposits['depositors_today'] ?> usuários depositaram</p>
            </div>
            <div class="stat-card">
                <h3>Depósitos este Mês</h3>
                <p class="stat-number">R$ <?= number_format($stats_deposits['value_this_month'], 2, ',', '.') ?></p>
                <p class="stat-details"><?= $stats_deposits['depositors_this_month'] ?> usuários depositaram</p>
            </div>
        </div>

        <div class="main-content-grid">
            <div class="chart-container">
                <h3>Novos Usuários (Este Mês)</h3>
                <canvas id="usersPieChart"></canvas>
            </div>
            <div class="summary-container">
                <h3>Resumo de Atividade</h3>
                <table>
                    <thead><tr><th>Período</th><th>Novos Usuários</th><th>Depositantes</th><th>Valor Dep. (R$)</th></tr></thead>
                    <tbody>
                        <tr>
                            <td>Hoje</td>
                            <td><?= $stats_users['users_today'] ?></td>
                            <td><?= $stats_deposits['depositors_today'] ?></td>
                            <td><?= number_format($stats_deposits['value_today'], 2, ',', '.') ?></td>
                        </tr>
                        <tr>
                            <td>Esta Semana</td>
                            <td><?= $stats_users['users_this_week'] ?></td>
                            <td><?= $stats_deposits['depositors_this_week'] ?></td>
                            <td><?= number_format($stats_deposits['value_this_week'], 2, ',', '.') ?></td>
                        </tr>
                        <tr>
                            <td>Este Mês</td>
                            <td><?= $stats_users['users_this_month'] ?></td>
                            <td><?= $stats_deposits['depositors_this_month'] ?></td>
                            <td><?= number_format($stats_deposits['value_this_month'], 2, ',', '.') ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        
        <h2>Usuários Recentes</h2>
        <input type="text" id="search-input" placeholder="Buscar por nome ou email nos usuários recentes...">

        <table>
            <thead>
                <tr>
                    <th>ID</th><th>Nome</th><th>Email</th><th>Saldo (R$)</th>
                    <th>Nível</th><th>Total Depositado (R$)</th><th>Data de Cadastro</th><th>Ações</th>
                </tr>
            </thead>
            <tbody id="user-table-body">
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= htmlspecialchars($user['id']) ?></td>
                        <td><?= htmlspecialchars($user['name']) ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><?= number_format($user['saldo'], 2, ',', '.') ?></td>
                        <td><?= htmlspecialchars($user['level_name']) ?></td>
                        <td><?= number_format($user['total_deposited'], 2, ',', '.') ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></td>
                        <td><a href="user.php?id=<?= $user['id'] ?>" class="btn">Ver Detalhes</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Lógica para o Gráfico de Pizza
        const ctx = document.getElementById('usersPieChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: ['Cadastrados Hoje', 'Outros Dias do Mês'],
                    datasets: [{
                        label: 'Novos Usuários',
                        // Dados vêm do PHP
                        data: [<?= $stats_users['users_today'] ?>, <?= $users_month_other_days ?>],
                        backgroundColor: [
                            'rgba(3, 218, 198, 0.7)', // --secondary-color
                            'rgba(187, 134, 252, 0.7)' // --primary-color
                        ],
                        borderColor: [
                            'rgba(3, 218, 198, 1)',
                            'rgba(187, 134, 252, 1)'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: { color: 'var(--text-primary)' }
                        }
                    }
                }
            });
        }

        // Lógica para o Filtro da Tabela de Usuários
        const searchInput = document.getElementById('search-input');
        const tableBody = document.getElementById('user-table-body');
        const rows = tableBody.getElementsByTagName('tr');

        searchInput.addEventListener('keyup', function() {
            const filter = searchInput.value.toLowerCase();
            for (let row of rows) {
                const nameCell = row.cells[1].textContent.toLowerCase();
                const emailCell = row.cells[2].textContent.toLowerCase();
                if (nameCell.includes(filter) || emailCell.includes(filter)) {
                    row.style.display = "";
                } else {
                    row.style.display = "none";
                }
            }
        });
    });
    </script>

</body>
</html>