<?php
// public/dashboard.php
// Este arquivo será incluído por index.php.
// index.php já incluiu auth_check.php e database.php,
// então $pdo e $_SESSION['admin_user'] já estão disponíveis.

$admin_user = $_SESSION['admin_user'] ?? 'Admin';

// Define a página atual para o menu de navegação do sidebar.
$page = 'dashboard';

// --- Lógica da Função Auxiliar (idealmente em um arquivo comum como 'includes/helpers.php') ---
// Para este exemplo, a função foi mantida aqui, mas considere movê-la.
function get_period_query_parts($param_name, $date_column = 'created_at', $default_period = 'today') {
    $period = $_GET[$param_name] ?? $default_period;
    $start_date = $_GET[$param_name . '_start'] ?? null;
    $end_date = $_GET[$param_name . '_end'] ?? null;

    $params = [];
    $where_clause = ""; // Inicializa vazio para controle
    $label = "Hoje";

    switch ($period) {
        case 'today':
            $where_clause = "{$date_column} >= CURRENT_DATE AND {$date_column} < (CURRENT_DATE + INTERVAL '1 day')";
            $label = "Hoje";
            break;
        case 'week':
            $where_clause = "{$date_column} >= date_trunc('week', CURRENT_TIMESTAMP) AND {$date_column} < (date_trunc('week', CURRENT_TIMESTAMP) + INTERVAL '1 week')";
            $label = "Esta Semana";
            break;
        case 'month':
            $where_clause = "{$date_column} >= date_trunc('month', CURRENT_TIMESTAMP) AND {$date_column} < (date_trunc('month', CURRENT_TIMESTAMP) + INTERVAL '1 month')";
            $label = "Este Mês";
            break;
        case 'custom':
            if ($start_date && $end_date) {
                $where_clause = "DATE({$date_column}) BETWEEN ? AND ?";
                $params = [$start_date, $end_date];
                $label = date('d/m', strtotime($start_date)) . " a " . date('d/m', strtotime($end_date));
            } else {
                // Fallback para 'today' se 'custom' for selecionado sem datas válidas
                $period = 'today';
                $where_clause = "{$date_column} >= CURRENT_DATE AND {$date_column} < (CURRENT_DATE + INTERVAL '1 day')";
                $label = "Hoje";
            }
            break;
        case 'all_time': // Adicionado 'all_time' como opção explícita
            $where_clause = "";
            $params = [];
            $label = "Todo o Período";
            break;
        default: // Em caso de valor inválido no GET, reverte para o padrão
            $period = $default_period;
            if ($default_period == 'today') {
                 $where_clause = "{$date_column} >= CURRENT_DATE AND {$date_column} < (CURRENT_DATE + INTERVAL '1 day')";
                 $label = "Hoje";
            } else if ($default_period == 'all_time') {
                 $where_clause = "";
                 $label = "Todo o Período";
            }
            break;
    }
    return ['where' => $where_clause, 'params' => $params, 'label' => $label, 'period' => $period];
}

// --- Executa as consultas específicas do dashboard ---
global $pdo; // Garante que a variável $pdo, que vem de database.php, esteja acessível aqui

// Filtro de período para as estatísticas de novos usuários e depósitos no dashboard
// Nota: O card 'Total de Usuários' NÃO usará este filtro para sua contagem principal.
// Ele só é usado para 'Novos Usuários' e métricas financeiras por período.
$dashboard_filter = get_period_query_parts('dashboard_period', 'created_at', 'today');
$dashboard_where = $dashboard_filter['where'] ? "WHERE {$dashboard_filter['where']}" : "";
$dashboard_params = $dashboard_filter['params'];

// --- Estatísticas para o Dashboard ---

// 1. Total de Usuários Cadastrados (todos os tempos, SEMPRE sem filtro de período)
$total_users = $pdo->query("SELECT COUNT(id) FROM users")->fetchColumn();

// 2. Novos Usuários no Período Selecionado (USA o filtro do dashboard)
$new_users_stmt = $pdo->prepare("SELECT COUNT(id) FROM users {$dashboard_where}");
$new_users_stmt->execute($dashboard_params);
$dashboard_new_users = $new_users_stmt->fetchColumn();

// 3. Valor Total de Depósitos Aprovados no Período Selecionado (USA o filtro do dashboard)
// Coluna 'created_at' em 'transactions'
$total_deposits_amount_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM transactions {$dashboard_where} AND status = 'APPROVED'");
$total_deposits_amount_stmt->execute($dashboard_params);
$dashboard_total_deposits = $total_deposits_amount_stmt->fetchColumn();

// 4. Número de Depósitos Aprovados no Período Selecionado (USA o filtro do dashboard)
// Coluna 'created_at' em 'transactions'
$count_approved_deposits_stmt = $pdo->prepare("SELECT COUNT(id) FROM transactions {$dashboard_where} AND status = 'APPROVED'");
$count_approved_deposits_stmt->execute($dashboard_params);
$dashboard_approved_deposits_count = $count_approved_deposits_stmt->fetchColumn();

// 5. Número de Depósitos Pendentes no Período Selecionado (USA o filtro do dashboard)
// Coluna 'created_at' em 'transactions'
$count_pending_deposits_stmt = $pdo->prepare("SELECT COUNT(id) FROM transactions {$dashboard_where} AND status = 'PENDING'");
$count_pending_deposits_stmt->execute($dashboard_params);
$dashboard_pending_deposits_count = $count_pending_deposits_stmt->fetchColumn();

// 6. Valor Total de Saques Aprovados no Período Selecionado (USA o filtro do dashboard)
// Coluna 'created_at' em 'transactions' para saques (amount < 0)
$total_withdrawals_amount_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM transactions {$dashboard_where} AND status = 'APPROVED' AND amount < 0");
$total_withdrawals_amount_stmt->execute($dashboard_params);
$dashboard_total_withdrawals = abs($total_withdrawals_amount_stmt->fetchColumn()); // Usar abs para valor positivo

// 7. Total de Afiliados Cadastrados (todos os tempos, SEMPRE sem filtro de período)
$total_affiliates = $pdo->query("SELECT COUNT(id) FROM users WHERE referrer_id IS NOT NULL")->fetchColumn();

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Resumo Geral</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <style>
        /* Variáveis CSS globais */
        :root {
            --bg-dark: #0D1117; --bg-light: #161B22; --border-color: #30363D;
            --text-primary: #c9d1d9; --text-secondary: #8b949e;
            --accent-blue: #58A6FF; --accent-green: #3FB950;
            --accent-red: #E24C4C;
            --accent-yellow: #FFC107;
            --card-user-bg: #22364c; /* Um tom de azul para cards de usuário */
            --card-finance-bg: #2a3a22; /* Um tom de verde para cards financeiros */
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

        /* Estilos dos Cards de Resumo */
        .summary-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .summary-card {
            background-color: var(--bg-light);
            padding: 1.5rem;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 150px; /* Garante altura mínima para alinhamento */
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
            position: relative; /* Para o link de "Ver Mais" */
        }
        .summary-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }

        .summary-card.users-card { background-color: var(--card-user-bg); }
        .summary-card.finance-card { background-color: var(--card-finance-bg); }

        .summary-card-title {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: var(--text-secondary);
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }
        .summary-card-title i {
            font-size: 1.5rem;
            color: var(--accent-blue); /* Ícone padrão */
        }
        .summary-card.users-card .summary-card-title i { color: #87CEEB; /* Azul claro para usuários */ }
        .summary-card.finance-card .summary-card-title i { color: #ADFF2F; /* Verde amarelado para finanças */ }

        .summary-card-value {
            font-size: 2.8rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            line-height: 1.2;
        }
        .summary-card-value.money { color: var(--accent-green); }
        .summary-card-value.negative { color: var(--accent-red); }

        .summary-card-details {
            font-size: 0.9rem;
            color: var(--text-secondary);
            margin-top: auto; /* Empurra para o fundo */
        }

        .summary-card-link {
            display: block;
            text-align: right;
            margin-top: 1rem;
            font-size: 0.9rem;
            color: var(--accent-blue);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s;
        }
        .summary-card-link:hover {
            color: #4a90e2;
            text-decoration: underline;
        }
        .summary-card-link i {
            margin-left: 0.5rem;
            font-size: 0.8rem;
        }

        /* Estilos dos filtros de período no cabeçalho dos cards */
        .card-filter {
            display: flex;
            gap: 5px;
            background-color: var(--bg-dark);
            padding: 4px;
            border-radius: 6px;
            margin-left: auto; /* Alinha à direita */
        }
        .card-filter a {
            text-decoration: none;
            color: var(--text-secondary);
            font-size: 0.75rem;
            padding: 4px 8px;
            border-radius: 4px;
            transition: all 0.2s;
            white-space: nowrap;
        }
        .card-filter a:hover {
            background-color: #30363d;
            color: var(--text-primary);
        }
        .card-filter a.active {
            background-color: var(--accent-blue);
            color: #fff;
            font-weight: 600;
        }
        /* Estilos Flatpickr */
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
                <p class="text-secondary">Visão geral rápida das atividades do sistema.</p>
            </div>

            <div class="summary-cards-grid">
                <div class="summary-card users-card">
                    <div class="summary-card-title">
                        <i class="bi bi-people"></i>
                        <span>Total de Usuários</span>
                        </div>
                    <p class="summary-card-value"><?= number_format($total_users, 0, ',', '.') ?></p>
                    <p class="summary-card-details">
                        Usuários cadastrados no sistema (todos os tempos).
                    </p>
                    <a href="index.php?page=usuarios" class="summary-card-link">Ver Todos os Usuários <i class="bi bi-arrow-right-circle"></i></a>
                </div>

                <div class="summary-card users-card">
                    <div class="summary-card-title">
                        <i class="bi bi-person-plus"></i>
                        <span>Novos Usuários</span>
                        <div class="card-filter">
                            <?php
                                // Parâmetros para os links de filtro
                                $current_url_params = $_GET;
                                $current_url_params['page'] = 'dashboard';
                            ?>
                            <a href="?<?= http_build_query(array_merge($current_url_params, ['dashboard_period' => 'today', 'dashboard_period_start' => null, 'dashboard_period_end' => null])) ?>"
                               class="<?= $dashboard_filter['period'] === 'today' ? 'active' : '' ?>">Hoje</a>
                            <a href="?<?= http_build_query(array_merge($current_url_params, ['dashboard_period' => 'week', 'dashboard_period_start' => null, 'dashboard_period_end' => null])) ?>"
                               class="<?= $dashboard_filter['period'] === 'week' ? 'active' : '' ?>">Semana</a>
                            <a href="?<?= http_build_query(array_merge($current_url_params, ['dashboard_period' => 'month', 'dashboard_period_start' => null, 'dashboard_period_end' => null])) ?>"
                               class="<?= $dashboard_filter['period'] === 'month' ? 'active' : '' ?>">Mês</a>
                            <a href="?<?= http_build_query(array_merge($current_url_params, ['dashboard_period' => 'all_time', 'dashboard_period_start' => null, 'dashboard_period_end' => null])) ?>"
                               class="<?= $dashboard_filter['period'] === 'all_time' ? 'active' : '' ?>">Total</a>
                            <a href="#" class="date-picker-trigger" data-param-prefix="dashboard_period">Data</a>
                        </div>
                    </div>
                    <p class="summary-card-value"><?= number_format($dashboard_new_users, 0, ',', '.') ?></p>
                    <p class="summary-card-details">
                        Novos usuários cadastrados <?= strtolower($dashboard_filter['label']) ?>.
                    </p>
                    <a href="index.php?page=relatorios&new_users_period=<?= $dashboard_filter['period'] ?>&new_users_period_start=<?= htmlspecialchars($_GET['dashboard_period_start'] ?? '') ?>&new_users_period_end=<?= htmlspecialchars($_GET['dashboard_period_end'] ?? '') ?>" class="summary-card-link">Ver Relatórios de Usuários <i class="bi bi-arrow-right-circle"></i></a>
                </div>

                <div class="summary-card finance-card">
                    <div class="summary-card-title">
                        <i class="bi bi-cash-stack"></i>
                        <span>Depósitos Aprovados</span>
                         <div class="card-filter">
                            <a href="?<?= http_build_query(array_merge($current_url_params, ['dashboard_period' => 'today', 'dashboard_period_start' => null, 'dashboard_period_end' => null])) ?>"
                               class="<?= $dashboard_filter['period'] === 'today' ? 'active' : '' ?>">Hoje</a>
                            <a href="?<?= http_build_query(array_merge($current_url_params, ['dashboard_period' => 'week', 'dashboard_period_start' => null, 'dashboard_period_end' => null])) ?>"
                               class="<?= $dashboard_filter['period'] === 'week' ? 'active' : '' ?>">Semana</a>
                            <a href="?<?= http_build_query(array_merge($current_url_params, ['dashboard_period' => 'month', 'dashboard_period_start' => null, 'dashboard_period_end' => null])) ?>"
                               class="<?= $dashboard_filter['period'] === 'month' ? 'active' : '' ?>">Mês</a>
                             <a href="?<?= http_build_query(array_merge($current_url_params, ['dashboard_period' => 'all_time', 'dashboard_period_start' => null, 'dashboard_period_end' => null])) ?>"
                               class="<?= $dashboard_filter['period'] === 'all_time' ? 'active' : '' ?>">Total</a>
                            <a href="#" class="date-picker-trigger" data-param-prefix="dashboard_period">Data</a>
                        </div>
                    </div>
                    <p class="summary-card-value money">R$ <?= number_format($dashboard_total_deposits, 2, ',', '.') ?></p>
                    <p class="summary-card-details">
                        <?= number_format($dashboard_approved_deposits_count, 0, ',', '.') ?> depósitos aprovados <?= strtolower($dashboard_filter['label']) ?>.
                    </p>
                    <a href="index.php?page=financeiro&deposits_revenue_period=<?= $dashboard_filter['period'] ?>&deposits_revenue_period_start=<?= htmlspecialchars($_GET['dashboard_period_start'] ?? '') ?>&deposits_revenue_period_end=<?= htmlspecialchars($_GET['dashboard_period_end'] ?? '') ?>" class="summary-card-link">Ver Detalhes Financeiros <i class="bi bi-arrow-right-circle"></i></a>
                </div>

                <div class="summary-card finance-card">
                    <div class="summary-card-title">
                        <i class="bi bi-cash-coin"></i>
                        <span>Saques Aprovados</span>
                         <div class="card-filter">
                            <a href="?<?= http_build_query(array_merge($current_url_params, ['dashboard_period' => 'today', 'dashboard_period_start' => null, 'dashboard_period_end' => null])) ?>"
                               class="<?= $dashboard_filter['period'] === 'today' ? 'active' : '' ?>">Hoje</a>
                            <a href="?<?= http_build_query(array_merge($current_url_params, ['dashboard_period' => 'week', 'dashboard_period_start' => null, 'dashboard_period_end' => null])) ?>"
                               class="<?= $dashboard_filter['period'] === 'week' ? 'active' : '' ?>">Semana</a>
                            <a href="?<?= http_build_query(array_merge($current_url_params, ['dashboard_period' => 'month', 'dashboard_period_start' => null, 'dashboard_period_end' => null])) ?>"
                               class="<?= $dashboard_filter['period'] === 'month' ? 'active' : '' ?>">Mês</a>
                             <a href="?<?= http_build_query(array_merge($current_url_params, ['dashboard_period' => 'all_time', 'dashboard_period_start' => null, 'dashboard_period_end' => null])) ?>"
                               class="<?= $dashboard_filter['period'] === 'all_time' ? 'active' : '' ?>">Total</a>
                            <a href="#" class="date-picker-trigger" data-param-prefix="dashboard_period">Data</a>
                        </div>
                    </div>
                    <p class="summary-card-value negative">R$ <?= number_format($dashboard_total_withdrawals, 2, ',', '.') ?></p>
                    <p class="summary-card-details">
                        Total de saques aprovados <?= strtolower($dashboard_filter['label']) ?>.
                    </p>
                    <a href="index.php?page=financeiro&approved_withdrawals_period=<?= $dashboard_filter['period'] ?>&approved_withdrawals_period_start=<?= htmlspecialchars($_GET['dashboard_period_start'] ?? '') ?>&approved_withdrawals_period_end=<?= htmlspecialchars($_GET['dashboard_period_end'] ?? '') ?>" class="summary-card-link">Gerenciar Saques <i class="bi bi-arrow-right-circle"></i></a>
                </div>

                <div class="summary-card finance-card">
                    <div class="summary-card-title">
                        <i class="bi bi-hourglass-split"></i>
                        <span>Depósitos Pendentes</span>
                         <div class="card-filter">
                            <a href="?<?= http_build_query(array_merge($current_url_params, ['dashboard_period' => 'today', 'dashboard_period_start' => null, 'dashboard_period_end' => null])) ?>"
                               class="<?= $dashboard_filter['period'] === 'today' ? 'active' : '' ?>">Hoje</a>
                            <a href="?<?= http_build_query(array_merge($current_url_params, ['dashboard_period' => 'week', 'dashboard_period_start' => null, 'dashboard_period_end' => null])) ?>"
                               class="<?= $dashboard_filter['period'] === 'week' ? 'active' : '' ?>">Semana</a>
                            <a href="?<?= http_build_query(array_merge($current_url_params, ['dashboard_period' => 'month', 'dashboard_period_start' => null, 'dashboard_period_end' => null])) ?>"
                               class="<?= $dashboard_filter['period'] === 'month' ? 'active' : '' ?>">Mês</a>
                             <a href="?<?= http_build_query(array_merge($current_url_params, ['dashboard_period' => 'all_time', 'dashboard_period_start' => null, 'dashboard_period_end' => null])) ?>"
                               class="<?= $dashboard_filter['period'] === 'all_time' ? 'active' : '' ?>">Total</a>
                            <a href="#" class="date-picker-trigger" data-param-prefix="dashboard_period">Data</a>
                        </div>
                    </div>
                    <p class="summary-card-value" style="color: var(--accent-yellow);"><?= number_format($dashboard_pending_deposits_count, 0, ',', '.') ?></p>
                    <p class="summary-card-details">
                        Transações de depósito aguardando aprovação <?= strtolower($dashboard_filter['label']) ?>.
                    </p>
                    <a href="index.php?page=financeiro&show_pending_deposits=true&all_deposits_detail_period=<?= $dashboard_filter['period'] ?>&all_deposits_detail_period_start=<?= htmlspecialchars($_GET['dashboard_period_start'] ?? '') ?>&all_deposits_detail_period_end=<?= htmlspecialchars($_GET['dashboard_period_end'] ?? '') ?>" class="summary-card-link">Revisar Depósitos <i class="bi bi-arrow-right-circle"></i></a>
                </div>

                <div class="summary-card users-card">
                    <div class="summary-card-title">
                        <i class="bi bi-person-lines-fill"></i>
                        <span>Total de Afiliados</span>
                        </div>
                    <p class="summary-card-value"><?= number_format($total_affiliates, 0, ',', '.') ?></p>
                    <p class="summary-card-details">
                        Usuários que indicaram outros usuários para a plataforma.
                    </p>
                    <a href="index.php?page=relatorios" class="summary-card-link">Ver Relatórios de Afiliados <i class="bi bi-arrow-right-circle"></i></a>
                </div>

                <div class="summary-card">
                    <div class="summary-card-title">
                        <i class="bi bi-bar-chart-line"></i>
                        <span>Relatórios Detalhados</span>
                        </div>
                    <p class="summary-card-value" style="font-size: 1.8rem;">Análises Completas</p>
                    <p class="summary-card-details">
                        Acesse métricas avançadas e visualize tendências do sistema.
                    </p>
                    <a href="index.php?page=relatorios" class="summary-card-link">Ir para Relatórios <i class="bi bi-arrow-right-circle"></i></a>
                </div>

            </div>
        </main>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // --- LÓGICA DO CALENDÁRIO para MÚLTIPLOS FILTROS ---
            flatpickr(".date-picker-trigger", {
                mode: 'range',
                dateFormat: 'Y-m-d',
                disableMobile: true,
                onClose: function(selectedDates, dateStr, instance) {
                    if (selectedDates.length === 2) {
                        const startDate = instance.formatDate(selectedDates[0], "Y-m-d");
                        const endDate = instance.formatDate(selectedDates[1], "Y-m-d");
                        const paramPrefix = instance.element.dataset.paramPrefix;

                        const url = new URL(window.location.href);

                        url.searchParams.set(paramPrefix, 'custom');
                        url.searchParams.set(paramPrefix + '_start', startDate);
                        url.searchParams.set(paramPrefix + '_end', endDate);

                        // Garante que o parâmetro 'page' seja mantido como 'dashboard'
                        url.searchParams.set('page', 'dashboard');

                        window.location.href = url.toString();
                    }
                }
            });
        });
    </script>
</body>
</html>