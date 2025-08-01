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
        COALESCE(SUM(amount), 0) AS value_total,
        COALESCE(SUM(CASE WHEN created_at >= CURRENT_DATE THEN amount ELSE 0 END), 0) AS value_today,
        COUNT(DISTINCT CASE WHEN created_at >= CURRENT_DATE THEN user_id END) AS depositors_today
    FROM deposits
    WHERE status = 'completed'
");
$stats_deposits = $deposits_stats_stmt->fetch(PDO::FETCH_ASSOC);

// -- Busca os últimos 50 usuários para a tabela --
$recent_users_stmt = $pdo->query("
    SELECT u.id, u.name, u.email, u.saldo, u.created_at
    FROM users u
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
    <title>Admin Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-dark: #0D1117;
            --bg-light: #161B22;
            --border-color: #30363D;
            --text-primary: #c9d1d9;
            --text-secondary: #8b949e;
            --accent-blue: #58A6FF;
            --accent-green: #3FB950;
            --accent-purple: #BC8EFF;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            margin: 0; padding: 2rem; background-color: var(--bg-dark); color: var(--text-primary);
        }
        .container { max-width: 1600px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
        h1 { font-weight: 600; }
        .logout-btn { color: var(--accent-blue); text-decoration: none; font-weight: 500; padding: 8px 16px; border: 1px solid var(--border-color); border-radius: 6px; transition: all 0.2s ease-in-out; }
        .logout-btn:hover { background-color: var(--accent-blue); color: var(--bg-dark); border-color: var(--accent-blue); }

        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; }
        .stat-card {
            background-color: var(--bg-light);
            padding: 1.5rem;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            display: flex;
            flex-direction: column;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 8px 24px rgba(0,0,0,0.3); }
        .stat-card-header { display: flex; align-items: center; gap: 0.75rem; color: var(--text-secondary); font-size: 0.9rem; font-weight: 500; }
        .stat-card-header .icon { font-size: 1.2rem; color: var(--accent-purple); }
        .stat-card .stat-number { color: var(--text-primary); font-size: 2.25rem; font-weight: 700; margin: 0.75rem 0 0.25rem 0; }
        .stat-card .stat-details { color: var(--accent-green); font-size: 0.9rem; font-weight: 500; }
        .stat-card .stat-details.neutral { color: var(--text-secondary); }

        .main-content-grid { display: grid; grid-template-columns: 1fr 2fr; gap: 1.5rem; margin-top: 2.5rem; }
        @media (max-width: 1200px) { .main-content-grid { grid-template-columns: 1fr; } }
        .chart-container, .table-container { background-color: var(--bg-light); padding: 1.5rem; border-radius: 8px; border: 1px solid var(--border-color); }
        h2 { margin-top: 0; font-weight: 600; }
        
        #search-input { width: 100%; padding: 12px; margin-bottom: 1rem; background-color: var(--bg-dark); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); font-size: 1rem; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: 12px 15px; border-bottom: 1px solid var(--border-color); }
        th { font-weight: 600; color: var(--text-secondary); text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.5px; }
        tbody tr { transition: background-color 0.15s ease-in-out; }
        tbody tr:hover { background-color: #222831; }
        .btn { background-color: transparent; border: 1px solid var(--accent-blue); color: var(--accent-blue); padding: 6px 10px; text-decoration: none; border-radius: 6px; font-size: 0.85rem; font-weight: 500; transition: all 0.2s ease-in-out; }
        .btn:hover { background-color: var(--accent-blue); color: var(--bg-dark); }
    </style>
</head>
<body>

    <div class="container">
        <header class="header">
            <h1>Admin Dashboard</h1>
            <a href="../logout.php" class="logout-btn">Sair</a>
        </header>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-card-header"><span class="icon">👥</span><span>Total de Usuários</span></div>
                <p class="stat-number"><?= $stats_users['total_users'] ?></p>
                <p class="stat-details neutral">&nbsp;</p> </div>
            <div class="stat-card">
                <div class="stat-card-header"><span class="icon">📈</span><span>Novos Usuários Hoje</span></div>
                <p class="stat-number"><?= $stats_users['users_today'] ?></p>
                <p class="stat-details neutral">Na última semana: <?= $stats_users['users_this_week'] ?></p>
            </div>
            <div class="stat-card">
                <div class="stat-card-header"><span class="icon">💰</span><span>Depósitos Hoje</span></div>
                <p class="stat-number">R$ <?= number_format($stats_deposits['value_today'], 2, ',', '.') ?></p>
                <p class="stat-details"><?= $stats_deposits['depositors_today'] ?> usuários depositaram</p>
            </div>
            <div class="stat-card">
                <div class="stat-card-header"><span class="icon">🏦</span><span>Total Arrecadado</span></div>
                <p class="stat-number">R$ <?= number_format($stats_deposits['value_total'], 2, ',', '.') ?></p>
                <p class="stat-details neutral">&nbsp;</p> </div>
        </div>

        <div class="main-content-grid">
            <div class="chart-container">
                <h2>Usuários do Mês</h2>
                <canvas id="usersPieChart"></canvas>
            </div>
            <div class="table-container">
                <h2>Usuários Recentes</h2>
                <input type="text" id="search-input" placeholder="Buscar por nome ou email...">
                <table>
                    <thead>
                        <tr><th>ID</th><th>Nome</th><th>Email</th><th>Saldo</th><th>Data de Cadastro</th><th>Ações</th></tr>
                    </thead>
                    <tbody id="user-table-body">
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= htmlspecialchars($user['id']) ?></td>
                                <td><?= htmlspecialchars($user['name']) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td>R$ <?= number_format($user['saldo'], 2, ',', '.') ?></td>
                                <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                                <td><a href="user.php?id=<?= $user['id'] ?>" class="btn">Gerenciar</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Lógica para o Gráfico de Pizza
        const ctx = document.getElementById('usersPieChart');
        if (ctx) {
            Chart.defaults.color = 'var(--text-secondary)';
            new Chart(ctx, {
                type: 'doughnut', // Gráfico de rosca, mais moderno
                data: {
                    labels: ['Cadastrados Hoje', 'Outros Dias do Mês'],
                    datasets: [{
                        label: 'Novos Usuários',
                        data: [<?= $stats_users['users_today'] ?>, <?= $users_month_other_days ?>],
                        backgroundColor: ['rgba(59, 185, 80, 0.8)', 'rgba(88, 166, 255, 0.8)'],
                        borderColor: ['#0D1117'],
                        borderWidth: 2,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    cutout: '70%', // Cria o buraco no meio para o efeito de rosca
                    plugins: {
                        legend: { position: 'bottom', labels: { padding: 20 } }
                    }
                }
            });
        }

        // Lógica para o Filtro da Tabela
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