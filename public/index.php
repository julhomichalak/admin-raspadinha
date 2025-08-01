<?php
// index.php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

// Busca todos os usuários e o nome do nível de referência
$stmt = $pdo->query("
    SELECT u.id, u.name, u.email, u.saldo, u.created_at, u.total_deposited, rl.name as level_name
    FROM users u
    LEFT JOIN referral_levels rl ON u.level_id = rl.id
    ORDER BY u.created_at DESC
");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<h1>Dashboard de Usuários</h1>
<p>Total de usuários cadastrados: <strong><?= count($users) ?></strong></p>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Nome</th>
            <th>Email</th>
            <th>Saldo (R$)</th>
            <th>Nível</th>
            <th>Total Depositado (R$)</th>
            <th>Data de Cadastro</th>
            <th>Ações</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($users as $user): ?>
            <tr>
                <td><?= htmlspecialchars($user['id']) ?></td>
                <td><?= htmlspecialchars($user['name']) ?></td>
                <td><?= htmlspecialchars($user['email']) ?></td>
                <td><?= number_format($user['saldo'], 2, ',', '.') ?></td>
                <td><?= htmlspecialchars($user['level_name']) ?></td>
                <td><?= number_format($user['total_deposited'], 2, ',', '.') ?></td>
                <td><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></td>
                <td>
                    <a href="user.php?id=<?= $user['id'] ?>" class="btn">Ver Detalhes</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>