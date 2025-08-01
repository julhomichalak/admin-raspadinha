<?php
// Lógica de dados para a página financeira
$deposits = $pdo->query("SELECT d.id, d.amount, d.status, d.created_at, u.name as user_name FROM deposits d JOIN users u ON d.user_id = u.id ORDER BY d.created_at DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="page-header">
    <h1>Financeiro</h1>
</div>

<h2>Últimos 50 Depósitos</h2>
<table>
    <thead>
        <tr><th>ID Dep.</th><th>Usuário</th><th>Valor (R$)</th><th>Status</th><th>Data</th></tr>
    </thead>
    <tbody>
        <?php foreach ($deposits as $deposit): ?>
            <tr>
                <td><?= $deposit['id'] ?></td>
                <td><?= htmlspecialchars($deposit['user_name']) ?></td>
                <td><?= number_format($deposit['amount'], 2, ',', '.') ?></td>
                <td><?= htmlspecialchars($deposit['status']) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($deposit['created_at'])) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>