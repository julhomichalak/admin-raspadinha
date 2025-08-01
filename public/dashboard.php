<?php
// Função auxiliar para criar a cláusula WHERE e os parâmetros para cada filtro
function get_period_query_parts($param_name, $pdo) {
    $period = $_GET[$param_name] ?? 'today';
    $start_date = $_GET[$param_name . '_start'] ?? null;
    $end_date = $_GET[$param_name . '_end'] ?? null;

    $params = [];
    $where_clause = "created_at >= CURRENT_DATE"; // Padrão
    $label = "Hoje";

    switch ($period) {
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
                // Usando prepared statements com '?' para segurança
                $where_clause = "DATE(created_at) BETWEEN ? AND ?";
                $params = [$start_date, $end_date];
                $label = date('d/m', strtotime($start_date)) . " a " . date('d/m', strtotime($end_date));
            }
            break;
    }
    return ['where' => $where_clause, 'params' => $params, 'label' => $label, 'period' => $period];
}

// Pega os dados para cada card dinâmico INDEPENDENTEMENTE
$users_filter = get_period_query_parts('users_period', $pdo);
$deposits_filter = get_period_query_parts('deposits_period', $pdo);
// Adicione um filtro para saques, se tiver a tabela
// $withdraws_filter = get_period_query_parts('withdraws_period', $pdo);

// -- Busca estatísticas de Novos Usuários --
$users_stmt = $pdo->prepare("SELECT COUNT(id) FROM users WHERE {$users_filter['where']}");
$users_stmt->execute($users_filter['params']);
$stats_new_users = $users_stmt->fetchColumn();

// -- Busca estatísticas de Depósitos --
$deposits_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total, COUNT(DISTINCT user_id) as count FROM deposits WHERE status = 'completed' AND {$deposits_filter['where']}");
$deposits_stmt->execute($deposits_filter['params']);
$stats_deposits = $deposits_stmt->fetch(PDO::FETCH_ASSOC);

// -- Busca estatísticas totais (não mudam com o filtro) --
$total_users = $pdo->query("SELECT COUNT(id) FROM users")->fetchColumn();
$total_deposits = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM deposits WHERE status = 'completed'")->fetchColumn();

?>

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
                <a href="?page=dashboard&users_period=today" class="<?= $users_filter['period'] === 'today' ? 'active' : '' ?>">Hoje</a>
                <a href="?page=dashboard&users_period=week" class="<?= $users_filter['period'] === 'week' ? 'active' : '' ?>">Semana</a>
                <a href="?page=dashboard&users_period=month" class="<?= $users_filter['period'] === 'month' ? 'active' : '' ?>">Mês</a>
                <a href="#" class="date-picker-trigger" data-param-prefix="users_period">Data</a>
            </div>
        </div>
        <p class="stat-number" title="Período: <?= $users_filter['label'] ?>"><?= $stats_new_users ?></p>
    </div>

    <div class="stat-card">
        <div class="stat-card-header with-filter">
             <span><i class="bi bi-arrow-down-circle"></i><span>Depósitos</span></span>
             <div class="card-filter">
                <a href="?page=dashboard&deposits_period=today" class="<?= $deposits_filter['period'] === 'today' ? 'active' : '' ?>">Hoje</a>
                <a href="?page=dashboard&deposits_period=week" class="<?= $deposits_filter['period'] === 'week' ? 'active' : '' ?>">Semana</a>
                <a href="?page=dashboard&deposits_period=month" class="<?= $deposits_filter['period'] === 'month' ? 'active' : '' ?>">Mês</a>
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