<?php
// public/admin/relatorios.php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

// Definir o fuso horário para São Paulo (GMT-3)
date_default_timezone_set('America/Sao_Paulo');

$admin_user = $_SESSION['admin_user'] ?? 'Admin';
$page = 'relatorios'; // Define a página atual para o menu de navegação lateral

// --- Funções Auxiliares para Filtros de Período (Repetidas aqui ou em um helper.php) ---
function get_period_query_parts($param_name, $default_period = 'all_time', $date_column = 'created_at') {
    $period = $_GET[$param_name] ?? $default_period;
    $start_date = $_GET[$param_name . '_start'] ?? null;
    $end_date = $_GET[$param_name . '_end'] ?? null;

    $params = [];
    $where_condition = "";
    $label = "Todo o Período";

    switch ($period) {
        case 'today':
            // Para "today", queremos desde o início do dia até o final do dia
            $where_condition = "{$date_column} >= CURRENT_DATE AND {$date_column} < (CURRENT_DATE + INTERVAL '1 day')";
            $label = "Hoje";
            break;
        case 'week':
            $where_condition = "{$date_column} >= date_trunc('week', CURRENT_TIMESTAMP) AND {$date_column} < (date_trunc('week', CURRENT_TIMESTAMP) + INTERVAL '1 week')";
            $label = "Esta Semana";
            break;
        case 'month':
            $where_condition = "{$date_column} >= date_trunc('month', CURRENT_TIMESTAMP) AND {$date_column} < (date_trunc('month', CURRENT_TIMESTAMP) + INTERVAL '1 month')";
            $label = "Este Mês";
            break;
        case 'custom':
            if ($start_date && $end_date) {
                // Para custom, inclui depósitos até o final do dia de $end_date
                $where_condition = "DATE({$date_column}) BETWEEN ? AND ?";
                $params = [$start_date, $end_date];
                $label = date('d/m', strtotime($start_date)) . " a " . date('d/m', strtotime($end_date));
            } else {
                $period = 'all_time';
                $label = "Todo o Período";
            }
            break;
        case 'all_time':
            $where_condition = ""; // Sem condição para todo o período
            $params = [];
            $label = "Todo o Período";
            break;
        case 'until_today': // NOVO: Até hoje, incluindo passadas
            $where_condition = "{$date_column} <= (CURRENT_DATE + INTERVAL '1 day' - INTERVAL '1 second')"; // Até o final de hoje
            $label = "Até Hoje";
            break;
        case 'all_including_future': // NOVO: Todas, incluindo futuras
            // Nenhuma condição WHERE específica para a data, apenas status
            $where_condition = "";
            $label = "Todas (Futuras incluídas)";
            break;
        default:
            $period = 'all_time'; // Default para todo o período se inválido
            $where_condition = "";
            $label = "Todo o Período";
            break;
    }
    return ['condition' => $where_condition, 'params' => $params, 'label' => $label, 'period' => $period];
}

// --- Lógica de Carregamento de Dados para Relatórios ---
global $pdo; // Garante que $pdo esteja acessível

// Filtros para Faturamento (Depósitos Aprovados)
$deposits_revenue_filter = get_period_query_parts('deposits_revenue_period', 'today', 'created_at');
$deposits_revenue_where = $deposits_revenue_filter['condition'] ? "AND ({$deposits_revenue_filter['condition']})" : ""; // Adiciona parênteses

// Busca Faturamento Total (todos os tempos)
$total_revenue = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM transactions WHERE amount > 0 AND status = 'APPROVED'")->fetchColumn();

// Busca Faturamento por Período
$current_revenue_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM transactions WHERE amount > 0 AND status = 'APPROVED' {$deposits_revenue_where}");
$current_revenue_stmt->execute($deposits_revenue_filter['params']);
$current_period_revenue = $current_revenue_stmt->fetchColumn();


// Filtros para Saques Aprovados
$approved_withdrawals_filter = get_period_query_parts('approved_withdrawals_period', 'today', 'created_at');
$approved_withdrawals_where = $approved_withdrawals_filter['condition'] ? "AND ({$approved_withdrawals_filter['condition']})" : "";

// Busca Saques Aprovados por Período (usando tabela 'transactions' com amount < 0)
$current_approved_withdrawals_stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM transactions
    WHERE amount < 0 AND status = 'APPROVED' {$approved_withdrawals_where}
");
$current_approved_withdrawals_stmt->execute($approved_withdrawals_filter['params']);
$current_period_approved_withdrawals = abs($current_approved_withdrawals_stmt->fetchColumn());


// NOVO: Filtros para Total de Depósitos (APROVADOS OU PENDENTES)
$all_deposits_filter = get_period_query_parts('all_deposits_period', 'until_today', 'created_at'); // Default para 'até hoje'
$all_deposits_where = $all_deposits_filter['condition'] ? "AND ({$all_deposits_filter['condition']})" : "";

$all_deposits_total_stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM transactions
    WHERE amount > 0 AND (status = 'APPROVED' OR status = 'PENDING') {$all_deposits_where}
");
$all_deposits_total_stmt->execute($all_deposits_filter['params']);
$all_deposits_current_period = $all_deposits_total_stmt->fetchColumn();


// --- Dados para Gráfico de Novos Usuários (Mantido) ---
$users_stats_stmt = $pdo->query("SELECT COUNT(CASE WHEN created_at >= CURRENT_DATE THEN 1 END) AS users_today, COUNT(CASE WHEN created_at >= date_trunc('month', CURRENT_TIMESTAMP) THEN 1 END) AS users_this_month FROM users");
$stats_users = $users_stats_stmt->fetch(PDO::FETCH_ASSOC);
$users_month_other_days = $stats_users['users_this_month'] - $stats_users['users_today'];

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Relatórios</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        /* Variáveis CSS globais (copiadas do dashboard/user_details) */
        :root {
            --bg-dark: #0D1117; --bg-light: #161B22; --border-color: #30363D;
            --text-primary: #c9d1d9; --text-secondary: #8b949e;
            --accent-blue: #58A6FF; --accent-green: #3FB950;
            --accent-red: #E24C4C;
            --accent-yellow: #FFC107;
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

        /* Estilos de Card genéricos para relatórios */
        .report-card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .report-card {
            background-color: var(--bg-light);
            padding: 1.5rem;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }
        .report-card-title {
            font-size: 1.1rem;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
            border-bottom: 1px dashed var(--border-color);
            padding-bottom: 0.8rem;
            width: 100%;
            justify-content: space-between; /* Para o filtro */
        }
        .report-card-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--accent-green); /* Verde para faturamento/depósitos */
            margin-bottom: 0.5rem;
        }
        .report-card-value.red {
             color: var(--accent-red); /* Vermelho para saques */
        }
        .report-card-details {
            font-size: 0.9rem;
            color: var(--text-secondary);
        }

        /* Estilos dos filtros de período (copiados) */
        .card-filter {
            display: flex;
            gap: 5px;
            background-color: var(--bg-dark);
            padding: 4px;
            border-radius: 6px;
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
        /* Estilos Flatpickr (copiados) */
        .flatpickr-calendar { background: #161B22; border-color: var(--border-color); border-radius: 8px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); color: var(--text-primary); }
        .flatpickr-months .flatpickr-month, .flatpickr-current-month { color: inherit; fill: var(--text-primary); }
        .flatpickr-weekday { color: var(--accent-blue); }
        .flatpickr-day { color: var(--text-primary); }
        .flatpickr-day:hover { background: #30363D; }
        .flatpickr-day.today { border-color: var(--accent-blue); }
        .flatpickr-day.selected, .flatpickr-day.startRange, .flatpickr-day.endRange { background: var(--accent-blue); border-color: var(--accent-blue); color: #fff; }
        .flatpickr-day.inRange { background: rgba(88, 166, 255, 0.2); border-color: transparent; box-shadow: -5px 0 0 rgba(88, 166, 255, 0.2), 5px 0 0 rgba(88, 166, 255, 0.2); }

        /* Estilos para Gráficos */
        .chart-container {
            background-color: var(--bg-light);
            padding: 1.5rem;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            margin-bottom: 2rem;
            text-align: center;
        }
        .chart-container h2 {
            font-size: 1.3rem;
            color: var(--text-primary);
            margin-bottom: 1.5rem;
            border-bottom: 1px dashed var(--border-color);
            padding-bottom: 0.8rem;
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
                <h1>Relatórios Financeiros e de Usuários</h1>
            </div>

            <div class="report-card-grid">
                <div class="report-card">
                    <div class="report-card-title">
                        <span><i class="bi bi-coin"></i> Faturamento Total</span>
                    </div>
                    <span class="report-card-value">R$ <?= number_format($total_revenue, 2, ',', '.') ?></span>
                    <span class="report-card-details">Total arrecadado em depósitos aprovados.</span>
                </div>

                <div class="report-card">
                    <div class="report-card-title">
                        <span><i class="bi bi-currency-dollar"></i> Faturamento no Período</span>
                        <div class="card-filter">
                            <a href="?<?= http_build_query(array_merge($_GET, ['deposits_revenue_period' => 'today', 'deposits_revenue_period_start' => null, 'deposits_revenue_period_end' => null])) ?>"
                               class="<?= $deposits_revenue_filter['period'] === 'today' ? 'active' : '' ?>">Hoje</a>
                            <a href="?<?= http_build_query(array_merge($_GET, ['deposits_revenue_period' => 'week', 'deposits_revenue_period_start' => null, 'deposits_revenue_period_end' => null])) ?>"
                               class="<?= $deposits_revenue_filter['period'] === 'week' ? 'active' : '' ?>">Semana</a>
                            <a href="?<?= http_build_query(array_merge($_GET, ['deposits_revenue_period' => 'month', 'deposits_revenue_period_start' => null, 'deposits_revenue_period_end' => null])) ?>"
                               class="<?= $deposits_revenue_filter['period'] === 'month' ? 'active' : '' ?>">Mês</a>
                            <a href="?<?= http_build_query(array_merge($_GET, ['deposits_revenue_period' => 'all_time', 'deposits_revenue_period_start' => null, 'deposits_revenue_period_end' => null])) ?>"
                               class="<?= $deposits_revenue_filter['period'] === 'all_time' ? 'active' : '' ?>">Todo Período</a>
                            <a href="#" class="date-picker-trigger" data-param-prefix="deposits_revenue_period">Data</a>
                        </div>
                    </div>
                    <span class="report-card-value">R$ <?= number_format($current_period_revenue, 2, ',', '.') ?></span>
                    <span class="report-card-details">Faturamento de depósitos aprovados: <strong><?= $deposits_revenue_filter['label'] ?></strong></span>
                </div>

                <div class="report-card">
                    <div class="report-card-title">
                        <span><i class="bi bi-cash-coin"></i> Saques Aprovados</span>
                        <div class="card-filter">
                            <a href="?<?= http_build_query(array_merge($_GET, ['approved_withdrawals_period' => 'today', 'approved_withdrawals_period_start' => null, 'approved_withdrawals_period_end' => null])) ?>"
                               class="<?= $approved_withdrawals_filter['period'] === 'today' ? 'active' : '' ?>">Hoje</a>
                            <a href="?<?= http_build_query(array_merge($_GET, ['approved_withdrawals_period' => 'week', 'approved_withdrawals_period_start' => null, 'approved_withdrawals_period_end' => null])) ?>"
                               class="<?= $approved_withdrawals_filter['period'] === 'week' ? 'active' : '' ?>">Semana</a>
                            <a href="?<?= http_build_query(array_merge($_GET, ['approved_withdrawals_period' => 'month', 'approved_withdrawals_period_start' => null, 'approved_withdrawals_period_end' => null])) ?>"
                               class="<?= $approved_withdrawals_filter['period'] === 'month' ? 'active' : '' ?>">Mês</a>
                            <a href="?<?= http_build_query(array_merge($_GET, ['approved_withdrawals_period' => 'all_time', 'approved_withdrawals_period_start' => null, 'approved_withdrawals_period_end' => null])) ?>"
                               class="<?= $approved_withdrawals_filter['period'] === 'all_time' ? 'active' : '' ?>">Todo Período</a>
                            <a href="#" class="date-picker-trigger" data-param-prefix="approved_withdrawals_period">Data</a>
                        </div>
                    </div>
                    <span class="report-card-value red">R$ <?= number_format($current_period_approved_withdrawals, 2, ',', '.') ?></span>
                    <span class="report-card-details">Saques aprovados: <strong><?= $approved_withdrawals_filter['label'] ?></strong></span>
                </div>

                <div class="report-card">
                    <div class="report-card-title">
                        <span><i class="bi bi-cash-stack"></i> Total Depósitos (Aprov./Pend.)</span>
                        <div class="card-filter">
                            <a href="?<?= http_build_query(array_merge($_GET, ['all_deposits_period' => 'today', 'all_deposits_period_start' => null, 'all_deposits_period_end' => null])) ?>"
                               class="<?= $all_deposits_filter['period'] === 'today' ? 'active' : '' ?>">Hoje</a>
                            <a href="?<?= http_build_query(array_merge($_GET, ['all_deposits_period' => 'week', 'all_deposits_period_start' => null, 'all_deposits_period_end' => null])) ?>"
                               class="<?= $all_deposits_filter['period'] === 'week' ? 'active' : '' ?>">Semana</a>
                            <a href="?<?= http_build_query(array_merge($_GET, ['all_deposits_period' => 'month', 'all_deposits_period_start' => null, 'all_deposits_period_end' => null])) ?>"
                               class="<?= $all_deposits_filter['period'] === 'month' ? 'active' : '' ?>">Mês</a>
                            <a href="?<?= http_build_query(array_merge($_GET, ['all_deposits_period' => 'until_today', 'all_deposits_period_start' => null, 'all_deposits_period_end' => null])) ?>"
                               class="<?= $all_deposits_filter['period'] === 'until_today' ? 'active' : '' ?>">Até Hoje</a>
                            <a href="?<?= http_build_query(array_merge($_GET, ['all_deposits_period' => 'all_time', 'all_deposits_period_start' => null, 'all_deposits_period_end' => null])) ?>"
                               class="<?= $all_deposits_filter['period'] === 'all_time' ? 'active' : '' ?>">Todo Período</a>
                            <a href="?<?= http_build_query(array_merge($_GET, ['all_deposits_period' => 'all_including_future', 'all_deposits_period_start' => null, 'all_deposits_period_end' => null])) ?>"
                               class="<?= $all_deposits_filter['period'] === 'all_including_future' ? 'active' : '' ?>">Incl. Futuras</a>
                            <a href="#" class="date-picker-trigger" data-param-prefix="all_deposits_period">Data</a>
                        </div>
                    </div>
                    <span class="report-card-value">R$ <?= number_format($all_deposits_current_period, 2, ',', '.') ?></span>
                    <span class="report-card-details">Depósitos aprovados e pendentes: <strong><?= $all_deposits_filter['label'] ?></strong></span>
                </div>
            </div>

            <div class="chart-container">
                <h2><i class="bi bi-person-plus-fill"></i> Novos Usuários no Mês</h2>
                <div style="max-width: 400px; margin: auto;">
                    <canvas id="usersPieChart"></canvas>
                </div>
            </div>

            <div class="history-section">
                 <h3><i class="bi bi-card-checklist"></i> Saques Pendentes (Em breve...)</h3>
                 <p class="text-secondary" style="text-align: center;">Esta seção listará as solicitações de saque pendentes para revisão.</p>
            </div>


        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // --- LÓGICA DO CALENDÁRIO (Flatpickr) para MÚLTIPLOS FILTROS ---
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

                        // Redireciona a página para aplicar o filtro
                        window.location.href = url.toString();
                    }
                }
            });

            // --- LÓGICA PARA LINKS DE FILTRO (Hoje/Semana/Mês/Todo Período) ---
            // NENHUM JAVASCRIPT É NECESSÁRIO AQUI PARA REDIRECIONAR.
            // O PHP já gera a URL completa nos 'href' dos links (ex: ?page=relatorios&deposits_revenue_period=today).
            // O navegador seguirá esses links diretamente e o PHP no próximo carregamento
            // definirá a classe 'active' e filtrará os dados.
            // Isso também impede o scroll para o topo desnecessário que acontece com e.preventDefault() + window.location.href.


            // --- Script do gráfico de Novos Usuários (Mantido do original) ---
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
                        plugins: {
                            legend: {
                                labels: {
                                    color: 'var(--text-primary)' // Cor do texto da legenda
                                }
                            },
                            tooltip: { // Melhorar tooltip para moeda
                                callbacks: {
                                    label: function(context) {
                                        let label = context.label || '';
                                        if (label) {
                                            label += ': ';
                                        }
                                        if (context.parsed !== null) {
                                            label += new Intl.NumberFormat('pt-BR', { style: 'decimal' }).format(context.parsed);
                                        }
                                        return label;
                                    }
                                }
                            }
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>