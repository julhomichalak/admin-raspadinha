<?php
// 1. LÓGICA DE FILTRO E BUSCA DE DADOS
// =================================================================

// Define o período padrão como 'hoje' se nenhum for especificado
$period = $_GET['period'] ?? 'today';
$start_date = $_GET['start_date'] ?? null;
$end_date = $_GET['end_date'] ?? null;

$params = [];
$where_clause = "";
$period_label = "Hoje";

switch ($period) {
    case 'week':
        $where_clause = "created_at >= date_trunc('week', CURRENT_TIMESTAMP)";
        $period_label = "Esta Semana";
        break;
    case 'month':
        $where_clause = "created_at >= date_trunc('month', CURRENT_TIMESTAMP)";
        $period_label = "Este Mês";
        break;
    case 'custom':
        if ($start_date && $end_date) {
            $where_clause = "created_at BETWEEN :start_date AND :end_date";
            $params = [':start_date' => $start_date, ':end_date' => $end_date . ' 23:59:59'];
            $period_label = date('d/m/Y', strtotime($start_date)) . " - " . date('d/m/Y', strtotime($end_date));
        } else {
             $where_clause = "created_at >= CURRENT_DATE"; // Fallback para hoje
        }
        break;
    case 'today':
    default:
        $where_clause = "created_at >= CURRENT_DATE";
        break;
}

// -- Busca as estatísticas dinâmicas (baseadas no filtro de período) --
$sql_dynamic = "
    SELECT
        (SELECT COUNT(id) FROM users WHERE {$where_clause}) AS new_users_period,
        (SELECT COALESCE(SUM(amount), 0) FROM deposits WHERE status = 'completed' AND {$where_clause}) AS deposits_value_period,
        (SELECT COUNT(DISTINCT user_id) FROM deposits WHERE status = 'completed' AND {$where_clause}) AS depositing_users_period
";
$dynamic_stmt = $pdo->prepare($sql_dynamic);
$dynamic_stmt->execute($params);
$stats_dynamic = $dynamic_stmt->fetch(PDO::FETCH_ASSOC);

// -- Busca as estatísticas totais (não mudam com o filtro) --
$total_users_stmt = $pdo->query("SELECT COUNT(id) AS total_users FROM users");
$total_users = $total_users_stmt->fetch(PDO::FETCH_ASSOC);

$total_deposits_stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) AS value_total FROM deposits WHERE status = 'completed'");
$total_deposits = $total_deposits_stmt->fetch(PDO::FETCH_ASSOC);

?>

<div class="page-header">
    <h1>Boas-vindas, <?= htmlspecialchars($admin_user) ?>!</h1>
    <p style="color: var(--text-secondary);">Aqui está um resumo rápido da sua plataforma.</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header"><i class="bi bi-people"></i><span>Total de Usuários</span></div>
        <p class="stat-number"><?= $total_users['total_users'] ?></p>
    </div>

    <div class="stat-card">
        <div class="stat-card-header with-filter">
            <span><i class="bi bi-person-plus"></i><span>Novos Usuários</span></span>
            <div class="card-filter">
                <a href="?page=dashboard&period=today" class="<?= $period === 'today' ? 'active' : '' ?>">Hoje</a>
                <a href="?page=dashboard&period=week" class="<?= $period === 'week' ? 'active' : '' ?>">Semana</a>
                <a href="?page=dashboard&period=month" class="<?= $period === 'month' ? 'active' : '' ?>">Mês</a>
            </div>
        </div>
        <p class="stat-number" title="Período: <?= $period_label ?>"><?= $stats_dynamic['new_users_period'] ?></p>
        <form class="date-filter-form" method="GET">
            <input type="hidden" name="page" value="dashboard">
            <input type="hidden" name="period" value="custom">
            <input type="date" name="start_date" value="<?= htmlspecialchars($start_date ?? '') ?>">
            <input type="date" name="end_date" value="<?= htmlspecialchars($end_date ?? '') ?>">
            <button type="submit">Filtrar</button>
        </form>
    </div>

    <div class="stat-card">
        <div class="stat-card-header with-filter">
             <span><i class="bi bi-cash-stack"></i><span>Depósitos</span></span>
             <div class="card-filter">
                <a href="?page=dashboard&period=today" class="<?= $period === 'today' ? 'active' : '' ?>">Hoje</a>
                <a href="?page=dashboard&period=week" class="<?= $period === 'week' ? 'active' : '' ?>">Semana</a>
                <a href="?page=dashboard&period=month" class="<?= $period === 'month' ? 'active' : '' ?>">Mês</a>
            </div>
        </div>
        <p class="stat-number" title="Período: <?= $period_label ?>">R$ <?= number_format($stats_dynamic['deposits_value_period'], 2, ',', '.') ?></p>
        <p class="stat-details"><?= $stats_dynamic['depositing_users_period'] ?> usuários depositaram neste período</p>
    </div>
    
    <div class="stat-card">
        <div class="stat-card-header"><i class="bi bi-bank"></i><span>Total Arrecadado</span></div>
        <p class="stat-number">R$ <?= number_format($total_deposits['value_total'], 2, ',', '.') ?></p>
    </div>
</div>