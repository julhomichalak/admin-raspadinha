<?php
// Lógica de dados específica para o dashboard
$users_stats_stmt = $pdo->query("SELECT COUNT(id) AS total_users, COUNT(CASE WHEN created_at >= CURRENT_DATE THEN 1 END) AS users_today FROM users");
$stats_users = $users_stats_stmt->fetch(PDO::FETCH_ASSOC);

$deposits_stats_stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) AS value_total, COALESCE(SUM(CASE WHEN created_at >= CURRENT_DATE THEN amount ELSE 0 END), 0) AS value_today FROM deposits WHERE status = 'completed'");
$stats_deposits = $deposits_stats_stmt->fetch(PDO::FETCH_ASSOC);
?>

<div class="page-header">
    <h1>Boas-vindas, <?= htmlspecialchars($admin_user) ?>!</h1>
    <p style="color: var(--text-secondary);">Aqui está um resumo rápido da sua plataforma.</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header"><i class="bi bi-people"></i><span>Total de Usuários</span></div>
        <p class="stat-number"><?= $stats_users['total_users'] ?></p>
    </div>
    <div class="stat-card">
        <div class="stat-card-header"><i class="bi bi-person-plus"></i><span>Novos Hoje</span></div>
        <p class="stat-number"><?= $stats_users['users_today'] ?></p>
    </div>
    <div class="stat-card">
        <div class="stat-card-header"><i class="bi bi-cash-stack"></i><span>Depósitos Hoje</span></div>
        <p class="stat-number">R$ <?= number_format($stats_deposits['value_today'], 2, ',', '.') ?></p>
    </div>
    <div class="stat-card">
        <div class="stat-card-header"><i class="bi bi-bank"></i><span>Total Arrecadado</span></div>
        <p class="stat-number">R$ <?= number_format($stats_deposits['value_total'], 2, ',', '.') ?></p>
    </div>
</div>