<?php
// Este arquivo será incluído por index.php.
// index.php já incluiu auth_check.php e database.php,
// então $pdo e $_SESSION['admin_user'] já estão disponíveis.

$admin_user = $_SESSION['admin_user'] ?? 'Admin';

// Define a página atual para o menu de navegação do sidebar.
// Isso é crucial para que o link "Dashboard" no menu fique ativo quando esta página é exibida.
$page = 'dashboard'; 

// --- Lógica da Função Auxiliar (preferencialmente em um arquivo comum como 'includes/helpers.php') ---
function get_period_query_parts($param_name) {
    $period = $_GET[$param_name] ?? 'today';
    $start_date = $_GET[$param_name . '_start'] ?? null;
    $end_date = $_GET[$param_name . '_end'] ?? null;

    $params = [];
    $where_clause = ""; // Inicializa vazio para controle
    $label = "Hoje";

    switch ($period) {
        case 'today':
            $where_clause = "created_at >= CURRENT_DATE";
            $label = "Hoje";
            break;
        case 'week':
            $where_clause = "created_at >= date_trunc('week', CURRENT_TIMESTAMP)";
            $label = "Esta Semana";
            break;
        case 'month':
            $where_clause = "created_at >= date_trunc('month', CURRENT_TIMESTAMP)";
            $label = "Este Mês";
            break;
        case 'custom':
            if ($start_date && $end_date) {
                $where_clause = "DATE(created_at) BETWEEN ? AND ?";
                $params = [$start_date, $end_date];
                $label = date('d/m', strtotime($start_date)) . " a " . date('d/m', strtotime($end_date));
            } else {
                // Fallback para 'today' se 'custom' for selecionado sem datas válidas
                $period = 'today';
                $where_clause = "created_at >= CURRENT_DATE";
                $label = "Hoje";
            }
            break;
        default: // Em caso de valor inválido no GET, reverte para 'today'
            $period = 'today';
            $where_clause = "created_at >= CURRENT_DATE";
            $label = "Hoje";
            break;
    }
    return ['where' => $where_clause, 'params' => $params, 'label' => $label, 'period' => $period];
}

// --- Executa as consultas específicas do dashboard ---
$users_filter = get_period_query_parts('users_period');
$deposits_filter = get_period_query_parts('deposits_period');

global $pdo; // Garante que a variável $pdo, que vem de database.php, esteja acessível aqui

// -- Busca estatísticas de Novos Usuários --
$users_where = $users_filter['where'] ? "WHERE {$users_filter['where']}" : "";
$users_stmt = $pdo->prepare("SELECT COUNT(id) FROM users {$users_where}");
$users_stmt->execute($users_filter['params']);
$stats_new_users = $users_stmt->fetchColumn();

// -- Busca estatísticas de Depósitos --
// Inicia a query com a cláusula básica 'status = completed'
$deposits_query_sql = "SELECT COALESCE(SUM(amount), 0) as total, COUNT(DISTINCT user_id) as count FROM deposits WHERE status = 'completed'";
// Adiciona a cláusula de período SE ela não estiver vazia
if (!empty($deposits_filter['where'])) {
    $deposits_query_sql .= " AND {$deposits_filter['where']}";
}
$deposits_stmt = $pdo->prepare($deposits_query_sql);
$deposits_stmt->execute($deposits_filter['params']);
$stats_deposits = $deposits_stmt->fetch(PDO::FETCH_ASSOC);

// -- Busca estatísticas totais --
$total_users = $pdo->query("SELECT COUNT(id) FROM users")->fetchColumn();
$total_deposits = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM deposits WHERE status = 'completed'")->fetchColumn();

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Dashboard</title> 
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <style>
        /* Seção CSS permanece igual ao que você já tinha */
        :root {
            --bg-dark: #0D1117; --bg-light: #161B22; --border-color: #30363D;
            --text-primary: #c9d1d9; --text-secondary: #8b949e;
            --accent-blue: #58A6FF; --accent-green: #3FB950;
        }
        * { box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; margin: 0; background-color: var(--bg-dark); color: var(--text-primary); }
        .dashboard-grid { display: grid; grid-template-columns: 280px 1fr; gap: 2rem; padding: 2rem; min-height: 100vh; }
        .sidebar { background-color: var(--bg-light); border: 1px solid var(--border-color); border-radius: 10px; padding: 1.5rem; display: flex; flex-direction: column; }
        .admin-profile { text-align: center; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; }
        .admin-profile .icon { font-size: 4rem; color: var(--accent-blue); }
        .admin-profile h3 { margin: 0.5rem 0 0.2rem 0; }
        .admin-profile p { margin: 0; font-size: 0.9rem; color: var(--text-secondary); }
        .sidebar-nav { list-style: none; padding: 0; margin: 1.5rem 0; }
        .sidebar-nav a { display: flex; align-items: center; gap: 0.75rem; color: var(--text-secondary); text-decoration: none; padding: 0.75rem 1rem; border-radius: 6px; font-weight: 500; transition: all 0.2s; }
        .sidebar-nav a:hover { background-color: #2a3038; color: var(--text-primary); }
        .sidebar-nav a.active { background-color: var(--accent-blue); color: #fff; font-weight: 600; }
        .logout-btn { margin-top: auto; }
        .logout-btn a { display: flex; align-items: center; gap: 0.75rem; color: var(--text-secondary); text-decoration: none; padding: 0.75rem 1rem; border-radius: 6px; font-weight: 500; border: 1px solid var(--text-secondary); }
        .logout-btn a:hover { background-color: #2a3038; color: var(--text-primary); }
        .main-content { overflow-y: auto; }
        h1, h2 { font-weight: 600; }
        .page-header { border-bottom: 1px solid var(--border-color); padding-bottom: 1rem; margin-bottom: 2rem; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem; }
        .stat-card { background-color: var(--bg-light); padding: 1.5rem; border-radius: 8px; border: 1px solid var(--border-color); }
        .stat-card-header { display: flex; align-items: center; gap: 0.75rem; color: var(--text-secondary); font-size: 0.9rem; }
        .stat-card .stat-number { font-size: 2.25rem; font-weight: 700; margin: 0.75rem 0 0.25rem 0; }
        .stat-card .stat-details { color: var(--text-secondary); font-size: 0.9rem; }
        .stat-card-header.with-filter { justify-content: space-between; }
        .card-filter { display: flex; gap: 5px; background-color: var(--bg-dark); padding: 4px; border-radius: 6px; }
        .card-filter a { text-decoration: none; color: var(--text-secondary); font-size: 0.75rem; padding: 4px 8px; border-radius: 4px; transition: all 0.2s; }
        .card-filter a:hover { background-color: #30363d; color: var(--text-primary); }
        .card-filter a.active { background-color: var(--accent-blue); color: #fff; font-weight: 600; }
        .flatpickr-calendar { background: #161B22; border-color: var(--border-color); border-radius: 8px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); color: var(--text-primary); }
        .flatpickr-months .flatpickr-month, .flatpickr-current-month { color: inherit; fill: var(--text-primary); }
        .flatpickr-weekday { color: var(--accent-blue); }
        .flatpickr-day { color: var(--text-primary); }
        .flatpickr-day:hover { background: #30363D; }
        .flatpickr-day.today { border-color: var(--accent-blue); }
        .flatpickr-day.selected, .flatpickr-day.startRange, .flatpickr-day.endRange { background: var(--accent-blue); border-color: var(--accent-blue); color: #fff; }
        .flatpickr-day.inRange { background: rgba(88, 166, 255, 0.2); border-color: transparent; box-shadow: -5px 0 0 rgba(88, 166, 255, 0.2), 5px 0 0 rgba(88, 166, 255, 0.2); }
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
                <li><a href="index.php?page=dashboard" class="<?= ($page === 'dashboard') ? 'active' : '' ?>"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a></li>
                <li><a href="index.php?page=usuarios" class="<?= ($page === 'usuarios') ? 'active' : '' ?>"><i class="bi bi-people-fill"></i> Usuários</a></li>
                <li><a href="index.php?page=financeiro" class="<?= ($page === 'financeiro') ? 'active' : '' ?>"><i class="bi bi-wallet2"></i> Financeiro</a></li>
                <li><a href="index.php?page=relatorios" class="<?= ($page === 'relatorios') ? 'active' : '' ?>"><i class="bi bi-file-earmark-bar-graph-fill"></i> Relatórios</a></li>
            </ul>
            <div class="logout-btn">
                <a href="../logout.php"><i class="bi bi-box-arrow-right"></i> Sair da Conta</a>
            </div>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <h1>Boas-vindas, <?= htmlspecialchars($admin_user) ?>!</h1>
            </div>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-card-header"><i class="bi bi-people"></i><span>Total de Usuários</span></div>
                    <p class="stat-number"><?= $total_users ?></p>
                </div>
                <div class="stat-card">
                    <div class="stat-card-header with-filter">
                        <span><i class="bi bi-person-plus"></i><span>Novos Usuários</span></span>
                        <div class="card-filter">
                            <?php 
                                $current_url_params = $_GET; // Copia os parâmetros GET atuais
                                $current_url_params['page'] = 'dashboard'; // Garante que a página seja sempre dashboard
                            ?>
                            <a href="?<?= http_build_query(array_merge($current_url_params, ['users_period' => 'today', 'users_period_start' => null, 'users_period_end' => null])) ?>" 
                               class="<?= $users_filter['period'] === 'today' ? 'active' : '' ?>">Hoje</a>
                            <a href="?<?= http_build_query(array_merge($current_url_params, ['users_period' => 'week', 'users_period_start' => null, 'users_period_end' => null])) ?>" 
                               class="<?= $users_filter['period'] === 'week' ? 'active' : '' ?>">Semana</a>
                            <a href="?<?= http_build_query(array_merge($current_url_params, ['users_period' => 'month', 'users_period_start' => null, 'users_period_end' => null])) ?>" 
                               class="<?= $users_filter['period'] === 'month' ? 'active' : '' ?>">Mês</a>
                            <a href="#" class="date-picker-trigger" data-param-prefix="users_period">Data</a>
                        </div>
                    </div>
                    <p class="stat-number" title="Período: <?= $users_filter['label'] ?>"><?= $stats_new_users ?></p>
                </div>
                <div class="stat-card">
                    <div class="stat-card-header with-filter">
                        <span><i class="bi bi-arrow-down-circle"></i><span>Depósitos</span></span>
                        <div class="card-filter">
                            <a href="?<?= http_build_query(array_merge($current_url_params, ['deposits_period' => 'today', 'deposits_period_start' => null, 'deposits_period_end' => null])) ?>" 
                               class="<?= $deposits_filter['period'] === 'today' ? 'active' : '' ?>">Hoje</a>
                            <a href="?<?= http_build_query(array_merge($current_url_params, ['deposits_period' => 'week', 'deposits_period_start' => null, 'deposits_period_end' => null])) ?>" 
                               class="<?= $deposits_filter['period'] === 'week' ? 'active' : '' ?>">Semana</a>
                            <a href="?<?= http_build_query(array_merge($current_url_params, ['deposits_period' => 'month', 'deposits_period_start' => null, 'deposits_period_end' => null])) ?>" 
                               class="<?= $deposits_filter['period'] === 'month' ? 'active' : '' ?>">Mês</a>
                            <a href="#" class="date-picker-trigger" data-param-prefix="deposits_period">Data</a>
                        </div>
                    </div>
                    <p class="stat-number" title="Período: <?= $deposits_filter['label'] ?>">R$ <?= number_format($stats_deposits['total'], 2, ',', '.') ?></p>
                    <p class="stat-details"><?= $stats_deposits['count'] ?> usuários depositaram</p>
                </div>
                <div class="stat-card">
                    <div class="stat-card-header"><i class="bi bi-bank"></i><span>Total Arrecadado</span></div>
                    <p class="stat-number">R$ <?= number_format($total_deposits, 2, ',', '.') ?></p>
                </div>
            </div>
            <input type="text" id="date-range-picker" style="visibility: hidden; position: fixed;">
        </main>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // --- LÓGICA DO CALENDÁRIO ---
            flatpickr(".date-picker-trigger", {
                mode: 'range', 
                dateFormat: 'Y-m-d', 
                disableMobile: true,
                onClose: function(selectedDates, dateStr, instance) {
                    if (selectedDates.length === 2) {
                        const startDate = instance.formatDate(selectedDates[0], "Y-m-d");
                        const endDate = instance.formatDate(selectedDates[1], "Y-m-d");
                        const paramPrefix = instance.element.dataset.paramPrefix;
                        
                        const url = new URL(window.location);
                        url.searchParams.set(paramPrefix, 'custom');
                        url.searchParams.set(paramPrefix + '_start', startDate);
                        url.searchParams.set(paramPrefix + '_end', endDate);
                        
                        window.location.href = url.toString();
                    }
                }
            });

            // --- LÓGICA CORRIGIDA PARA FILTROS HOJE/SEMANA/MÊS ---
            // Não precisamos mais de JavaScript para esses links se eles gerarem URLs completas em PHP.
            // O PHP já está gerando URLs com todos os parâmetros, e a navegação direta funciona.
            // Eu removi o event listener para os links "Hoje", "Semana", "Mês"
            // pois o PHP já os gera corretamente. Apenas o "Data" (Flatpickr) precisa de JS.
        });
    </script>
</body>
</html>