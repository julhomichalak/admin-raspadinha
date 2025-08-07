<?php
// public/dashboard.php
// Este arquivo será incluído por index.php.
// index.php já incluiu auth_check.php e database.php,
// então $pdo e $_SESSION['admin_user'] já estão disponíveis.

// Definir o fuso horário para São Paulo (GMT-3)
date_default_timezone_set('America/Sao_Paulo');

$admin_user = $_SESSION['admin_user'] ?? 'Admin';
$page = 'dashboard';

// --- Lógica da Função Auxiliar ---
function get_period_query_parts($param_name, $date_column = 'created_at', $default_period = 'today') {
    $period = $_GET[$param_name] ?? $default_period;
    $start_date = $_GET[$param_name . '_start'] ?? null;
    $end_date = $_GET[$param_name . '_end'] ?? null;
    $params = [];
    $where_clause = "";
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
                $period = 'today';
                $where_clause = "{$date_column} >= CURRENT_DATE AND {$date_column} < (CURRENT_DATE + INTERVAL '1 day')";
                $label = "Hoje";
            }
            break;
        case 'all_time':
            $where_clause = "";
            $params = [];
            $label = "Todo o Período";
            break;
        default:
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
global $pdo;

// Filtro padrão para a dashboard ("Hoje")
$today_filter = get_period_query_parts('dashboard_period', 'created_at', 'today');
$today_params = $today_filter['params'];

// --- ✨ LÓGICA DE CONSULTA CORRIGIDA ✨ ---
function build_where_clause($base_conditions, $date_filter) {
    $conditions = $base_conditions;
    if (!empty($date_filter['where'])) {
        $conditions[] = $date_filter['where'];
    }
    // Retorna string vazia se não houver condições, para evitar 'WHERE ' sozinho.
    return !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';
}

// --- Estatísticas que SEMPRE são "Todos os Tempos" ---
$total_users = $pdo->query("SELECT COUNT(id) FROM users")->fetchColumn();
$total_affiliates = $pdo->query("SELECT COUNT(id) FROM users WHERE referrer_id IS NOT NULL")->fetchColumn();

// --- Estatísticas do DIA ATUAL ---
$new_users_where = build_where_clause([], $today_filter);
$new_users_stmt = $pdo->prepare("SELECT COUNT(id) FROM users {$new_users_where}");
$new_users_stmt->execute($today_params);
$dashboard_new_users = $new_users_stmt->fetchColumn();

$approved_deposits_where = build_where_clause(["status = 'APPROVED'", "type = 'deposit'"], $today_filter);
$total_deposits_amount_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM transactions {$approved_deposits_where}");
$total_deposits_amount_stmt->execute($today_params);
$dashboard_total_deposits = $total_deposits_amount_stmt->fetchColumn();

$count_approved_deposits_stmt = $pdo->prepare("SELECT COUNT(id) FROM transactions {$approved_deposits_where}");
$count_approved_deposits_stmt->execute($today_params);
$dashboard_approved_deposits_count = $count_approved_deposits_stmt->fetchColumn();

$pending_deposits_where = build_where_clause(["status = 'PENDING'", "type = 'deposit'"], $today_filter);
$count_pending_deposits_stmt = $pdo->prepare("SELECT COUNT(id) FROM transactions {$pending_deposits_where}");
$count_pending_deposits_stmt->execute($today_params);
$dashboard_pending_deposits_count = $count_pending_deposits_stmt->fetchColumn();

// Correção na consulta de saques para usar a tabela 'withdrawals'
$approved_withdrawals_where = build_where_clause(["status = 'APPROVED'"], $today_filter);
$total_withdrawals_amount_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM withdrawals {$approved_withdrawals_where}");
$total_withdrawals_amount_stmt->execute($today_params);
$dashboard_total_withdrawals = abs((float)$total_withdrawals_amount_stmt->fetchColumn());


// ### NOVO: BUSCA OS MÉTODOS DE PAGAMENTO PARA O PAINEL DE CONTROLE ###
$payment_methods_stmt = $pdo->query("SELECT id, name, provider_key, is_active FROM payment_methods ORDER BY id");
$payment_methods = $payment_methods_stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Resumo Geral</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* --- (Seu CSS existente vai aqui, sem alterações) --- */
        :root {
            --bg-dark: #0D1117; --bg-light: #161B22; --border-color: #30363D;
            --text-primary: #c9d1d9; --text-secondary: #8b949e;
            --accent-blue: #58A6FF; --accent-green: #3FB950;
            --accent-red: #E24C4C; --accent-yellow: #FFC107;
            --card-user-bg: #22364c; --card-finance-bg: #2a3a22;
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
        .summary-cards-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .summary-card { background-color: var(--bg-light); padding: 1.5rem; border-radius: 10px; border: 1px solid var(--border-color); box-shadow: 0 4px 10px rgba(0,0,0,0.1); display: flex; flex-direction: column; justify-content: space-between; min-height: 150px; transition: transform 0.2s, box-shadow 0.2s; position: relative; }
        .summary-card:hover { transform: translateY(-5px); box-shadow: 0 8px 20px rgba(0,0,0,0.2); }
        .summary-card.users-card { background-color: var(--card-user-bg); }
        .summary-card.finance-card { background-color: var(--card-finance-bg); }
        .summary-card-title { display: flex; align-items: center; gap: 0.75rem; color: var(--text-secondary); font-size: 1.1rem; margin-bottom: 0.5rem; }
        .summary-card-title i { font-size: 1.5rem; }
        .summary-card-value { font-size: 1.8rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.5rem; line-height: 1.2; }
        .summary-card-value.money { color: var(--accent-green); }
        .summary-card-value.negative { color: var(--accent-red); }
        .summary-card-details { font-size: 0.9rem; color: var(--text-secondary); margin-top: auto; }
        .summary-card-link { display: block; text-align: right; margin-top: 1rem; font-size: 0.9rem; color: var(--accent-blue); text-decoration: none; font-weight: 600; transition: color 0.2s; }

        /* ### NOVO: CSS PARA O PAINEL DE CONTROLE DE PAGAMENTOS ### */
        .settings-list { list-style: none; padding: 0; margin-top: 1rem; display: flex; flex-direction: column; gap: 1rem; }
        .setting-item { display: flex; justify-content: space-between; align-items: center; }
        .setting-item span { font-weight: 500; }
        .toggle-switch { position: relative; display: inline-block; width: 50px; height: 26px; }
        .toggle-switch input { opacity: 0; width: 0; height: 0; }
        .toggle-slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #333; transition: .4s; border-radius: 34px; }
        .toggle-slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 4px; bottom: 4px; background-color: white; transition: .4s; border-radius: 50%; }
        input:checked + .toggle-slider { background-color: var(--accent-green); }
        input:disabled + .toggle-slider { cursor: not-allowed; opacity: 0.6; }
        input:checked + .toggle-slider:before { transform: translateX(24px); }
        .toast-notification { position: fixed; top: 20px; right: 20px; background-color: #333; color: white; padding: 15px 20px; border-radius: 8px; z-index: 10000; opacity: 0; visibility: hidden; transition: opacity 0.3s, transform 0.3s; transform: translateY(-20px); }
        .toast-notification.show { opacity: 1; visibility: visible; transform: translateY(0); }
        .toast-notification.success { background-color: var(--accent-green); color: #000; font-weight: 600; }
        .toast-notification.error { background-color: var(--accent-red); color: #fff; font-weight: 600; }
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
                    <div class="summary-card-title"><i class="bi bi-people"></i><span>Total de Usuários</span></div>
                    <p class="summary-card-value"><?= number_format($total_users, 0, ',', '.') ?></p>
                    <p class="summary-card-details">Usuários cadastrados no sistema (todos os tempos).</p>
                </div>

                <div class="summary-card users-card">
                    <div class="summary-card-title"><i class="bi bi-person-plus"></i><span>Novos Usuários (Hoje)</span></div>
                    <p class="summary-card-value"><?= number_format($dashboard_new_users, 0, ',', '.') ?></p>
                    <p class="summary-card-details">Novos usuários cadastrados hoje.</p>
                </div>

                <div class="summary-card finance-card">
                    <div class="summary-card-title"><i class="bi bi-cash-stack"></i><span>Depósitos Aprovados (Hoje)</span></div>
                    <p class="summary-card-value money">R$ <?= number_format($dashboard_total_deposits, 2, ',', '.') ?></p>
                    <p class="summary-card-details"><?= number_format($dashboard_approved_deposits_count, 0, ',', '.') ?> depósitos aprovados hoje.</p>
                </div>

                <div class="summary-card finance-card">
                    <div class="summary-card-title"><i class="bi bi-cash-coin"></i><span>Saques Aprovados (Hoje)</span></div>
                    <p class="summary-card-value negative">R$ <?= number_format($dashboard_total_withdrawals, 2, ',', '.') ?></p>
                    <p class="summary-card-details">Total de saques aprovados hoje.</p>
                </div>

                <div class="summary-card finance-card">
                    <div class="summary-card-title"><i class="bi bi-hourglass-split"></i><span>Depósitos Pendentes (Hoje)</span></div>
                    <p class="summary-card-value" style="color: var(--accent-yellow);"><?= number_format($dashboard_pending_deposits_count, 0, ',', '.') ?></p>
                    <p class="summary-card-details">Transações aguardando aprovação.</p>
                </div>

                <div class="summary-card users-card">
                    <div class="summary-card-title"><i class="bi bi-person-lines-fill"></i><span>Total de Afiliados</span></div>
                    <p class="summary-card-value"><?= number_format($total_affiliates, 0, ',', '.') ?></p>
                    <p class="summary-card-details">Usuários que indicaram outros.</p>
                </div>
                <div class="summary-card">
                    <div class="summary-card-title">
                        <i class="bi bi-gear-fill" style="color: var(--accent-yellow);"></i>
                        <span>Gerenciar Métodos de Depósito</span>
                    </div>
                    <p class="summary-card-details" style="margin-top: 1rem; margin-bottom: 1rem;">
                        Ative ou desative os provedores de pagamento em tempo real.
                    </p>
                    <ul class="settings-list" id="payment-methods-container">
                        <?php if (!empty($payment_methods)): ?>
                            <?php foreach ($payment_methods as $method): ?>
                                <li class="setting-item">
                                    <span><?= htmlspecialchars($method['name']) ?></span>
                                    <label class="toggle-switch">
                                        <input type="checkbox" class="payment-method-toggle"
                                               data-id="<?= $method['id'] ?>"
                                               <?= $method['is_active'] ? 'checked' : '' ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                </li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li class="summary-card-details">Nenhum método de pagamento encontrado.</li>
                        <?php endif; ?>
                    </ul>
                </div>
                </div>
        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const container = document.getElementById('payment-methods-container');

        if (container) {
            container.addEventListener('change', async (event) => {
                if (event.target.classList.contains('payment-method-toggle')) {
                    const toggleSwitch = event.target;
                    const methodId = toggleSwitch.dataset.id;
                    const newStatus = toggleSwitch.checked;

                    toggleSwitch.disabled = true;

                    try {
                        const response = await fetch('/update_payment_status.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({
                                method_id: parseInt(methodId, 10),
                                is_active: newStatus
                            })
                        });

                        const result = await response.json();

                        if (!response.ok || !result.ok) {
                            toggleSwitch.checked = !newStatus;
                            showToast(`Erro: ${result.error || 'Falha ao atualizar'}`, 'error');
                        } else {
                            showToast('Status do método de depósito atualizado!', 'success');
                        }

                    } catch (error) {
                        toggleSwitch.checked = !newStatus;
                        showToast('Erro de comunicação com o servidor.', 'error');
                        console.error('Falha na requisição:', error);
                    } finally {
                        toggleSwitch.disabled = false;
                    }
                }
            });
        }

        function showToast(message, type = 'success') {
            const existingToast = document.querySelector('.toast-notification');
            if (existingToast) {
                existingToast.remove();
            }

            const toast = document.createElement('div');
            toast.className = `toast-notification ${type}`;
            toast.textContent = message;
            document.body.appendChild(toast);

            requestAnimationFrame(() => {
                toast.classList.add('show');
            });

            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }
    });
    </script>
</body>
</html>