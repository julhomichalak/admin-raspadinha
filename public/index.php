<?php
// 1. LÓGICA PHP
// =================================================================
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

// Pega o nome do admin da sessão para o perfil
$admin_user = $_SESSION['admin_user'] ?? 'Admin';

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

// Prepara dados para o gráfico
$users_month_other_days = $stats_users['users_this_month'] - $stats_users['users_today'];
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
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
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            margin: 0; background-color: var(--bg-dark); color: var(--text-primary);
            overflow-x: hidden;
        }
        
        /* Layout Principal de 3 Colunas */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 280px 1fr 380px;
            gap: 2rem;
            padding: 2rem;
            height: 100vh;
        }

        /* Coluna Esquerda (Sidebar) */
        .sidebar {
            background-color: var(--bg-light);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
        }
        .admin-profile { text-align: center; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; }
        .admin-profile .icon { font-size: 4rem; color: var(--accent-blue); }
        .admin-profile h3 { margin: 0.5rem 0 0.2rem 0; font-weight: 600; }
        .admin-profile p { margin: 0; font-size: 0.9rem; color: var(--text-secondary); }
        
        .sidebar-nav { list-style: none; padding: 0; margin: 1.5rem 0; }
        .sidebar-nav a {
            display: flex; align-items: center; gap: 0.75rem;
            color: var(--text-secondary); text-decoration: none;
            padding: 0.75rem 1rem; border-radius: 6px; font-weight: 500;
            transition: background-color 0.2s, color 0.2s;
        }
        .sidebar-nav a:hover { background-color: #2a3038; color: var(--text-primary); }
        .sidebar-nav a.active { background-color: var(--accent-blue); color: #fff; font-weight: 600; }

        .logout-btn { margin-top: auto; }
        .logout-btn a { background-color: transparent; border: 1px solid var(--text-secondary); }

        /* Coluna Central (Conteúdo Principal) */
        .main-content { overflow-y: auto; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; }
        .stat-card { background-color: var(--bg-light); padding: 1.5rem; border-radius: 8px; border: 1px solid var(--border-color); }
        .stat-card-header { display: flex; align-items: center; gap: 0.75rem; color: var(--text-secondary); font-size: 0.9rem; font-weight: 500; }
        .stat-card .icon { color: var(--accent-blue); }
        .stat-card .stat-number { color: var(--text-primary); font-size: 2.25rem; font-weight: 700; margin: 0.75rem 0 0.25rem 0; }
        .stat-card .stat-details { color: var(--accent-green); font-size: 0.9rem; font-weight: 500; }
        .stat-card .stat-details.neutral { color: var(--text-secondary); }
        .table-container { margin-top: 2rem; background-color: var(--bg-light); padding: 1.5rem; border-radius: 8px; border: 1px solid var(--border-color); }
        h2 { margin-top: 0; font-weight: 600; }
        
        #search-input { width: 100%; padding: 12px; margin-bottom: 1rem; background-color: var(--bg-dark); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); font-size: 1rem; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: 12px 15px; border-bottom: 1px solid var(--border-color); }
        th { font-weight: 600; color: var(--text-secondary); text-transform: uppercase; font-size: 0.75rem; }
        tbody tr:hover { background-color: #222831; }
        .btn { background-color: transparent; border: 1px solid var(--accent-blue); color: var(--accent-blue); padding: 6px 10px; text-decoration: none; border-radius: 6px; font-size: 0.85rem; font-weight: 500; transition: all 0.2s; }
        .btn:hover { background-color: var(--accent-blue); color: var(--bg-dark); }

        /* Coluna Direita (Widgets) */
        .right-sidebar { display: flex; flex-direction: column; gap: 1.5rem; }
        .chart-container, .summary-container { background-color: var(--bg-light); padding: 1.5rem; border-radius: 8px; border: 1px solid var(--border-color); }
        
        /* Responsividade */
        @media (max-width: 1400px) {
            .dashboard-grid { grid-template-columns: 280px 1fr; }
            .right-sidebar { display: none; } /* Oculta a barra direita em telas menores */
        }
        @media (max-width: 900px) {
            .dashboard-grid { grid-template-columns: 1fr; }
            .sidebar { display: none; } /* Oculta a barra esquerda em telas mobile */
        }
    </style>
</head>
<body>

    <div class="dashboard-grid">
        <aside class="sidebar">
            <div class="admin-profile">
                <i class="bi bi-person-circle icon"></i>
                <h3><?= htmlspecialchars($admin_user) ?></h3>
                <p>Administrador</p>
            </div>
            <ul class="sidebar-nav">
                <li><a href="#" class="active"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a></li>
                <li><a href="#"><i class="bi bi-people-fill"></i> Usuários</a></li>
                <li><a href="#"><i class="bi bi-file-earmark-bar-graph-fill"></i> Relatórios</a></li>
                <li><a href="#"><i class="bi bi-gear-fill"></i> Configurações</a></li>
            </ul>
            <div class="logout-btn">
                 <a href="../logout.php"><i class="bi bi-box-arrow-right"></i> Sair da Conta</a>
            </div>
        </aside>

        <main class="main-content">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-card-header"><i class="bi bi-people icon"></i><span>Total de Usuários</span></div>
                    <p class="stat-number"><?= $stats_users['total_users'] ?></p>
                </div>
                <div class="stat-card">
                    <div class="stat-card-header"><i class="bi bi-person-plus icon"></i><span>Novos Hoje</span></div>
                    <p class="stat-number"><?= $stats_users['users_today'] ?></p>
                </div>
                <div class="stat-card">
                    <div class="stat-card-header"><i class="bi bi-cash-stack icon"></i><span>Depósitos Hoje</span></div>
                    <p class="stat-number">R$ <?= number_format($stats_deposits['value_today'], 2, ',', '.') ?></p>
                </div>
                <div class="stat-card">
                    <div class="stat-card-header"><i class="bi bi-bank icon"></i><span>Total Arrecadado</span></div>
                    <p class="stat-number">R$ <?= number_format($stats_deposits['value_total'], 2, ',', '.') ?></p>
                </div>
            </div>
            <div class="table-container">
                <h2>Usuários Recentes</h2>
                <input type="text" id="search-input" placeholder="Buscar por nome ou email...">
                <table>
                    <thead>
                        <tr><th>ID</th><th>Nome</th><th>Email</th><th>Saldo</th><th>Ações</th></tr>
                    </thead>
                    <tbody id="user-table-body">
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= htmlspecialchars($user['id']) ?></td>
                                <td><?= htmlspecialchars($user['name']) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td>R$ <?= number_format($user['saldo'], 2, ',', '.') ?></td>
                                <td><a href="user.php?id=<?= $user['id'] ?>" class="btn">Gerenciar</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>

        <aside class="right-sidebar">
            <div class="chart-container">
                <h2>Usuários do Mês</h2>
                <canvas id="usersPieChart"></canvas>
            </div>
            <div class="summary-container">
                <h2>Resumo de Atividade</h2>
                 <table>
                    <thead><tr><th>Período</th><th>Novos Usuários</th><th>Depositantes</th></tr></thead>
                    <tbody>
                        <tr><td>Hoje</td><td><?= $stats_users['users_today'] ?></td><td><?= $stats_deposits['depositors_today'] ?></td></tr>
                        <tr><td>Esta Semana</td><td><?= $stats_users['users_this_week'] ?></td><td>-</td></tr>
                        <tr><td>Este Mês</td><td><?= $stats_users['users_this_month'] ?></td><td>-</td></tr>
                    </tbody>
                </table>
            </div>
        </aside>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Lógica para o Gráfico
        const ctx = document.getElementById('usersPieChart');
        if (ctx) {
            Chart.defaults.color = 'var(--text-secondary)';
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Cadastrados Hoje', 'Outros Dias do Mês'],
                    datasets: [{
                        data: [<?= $stats_users['users_today'] ?>, <?= $users_month_other_days ?>],
                        backgroundColor: ['#3FB950', '#58A6FF'],
                        borderColor: 'var(--bg-light)',
                        borderWidth: 4,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true, cutout: '70%',
                    plugins: { legend: { display: false } }
                }
            });
        }

        // Lógica para o Filtro da Tabela
        const searchInput = document.getElementById('search-input');
        const tableBody = document.getElementById('user-table-body');
        const rows = tableBody.getElementsByTagName('tr');
        searchInput.addEventListener('keyup', () => {
            const filter = searchInput.value.toLowerCase();
            for (let row of rows) {
                const nameCell = row.cells[1].textContent.toLowerCase();
                const emailCell = row.cels[2].textContent.toLowerCase();
                row.style.display = (nameCell.includes(filter) || emailCell.includes(filter)) ? "" : "none";
            }
        });
    });
    </script>

</body>
</html>