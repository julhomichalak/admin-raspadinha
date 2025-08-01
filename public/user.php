<?php
// user.php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$userId) {
    header("Location: index.php");
    exit;
}

// Lógica para atualizar o saldo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_balance'])) {
    $newBalance = filter_input(INPUT_POST, 'saldo', FILTER_VALIDATE_FLOAT);
    if ($newBalance !== false) {
        $updateStmt = $pdo->prepare("UPDATE users SET saldo = ? WHERE id = ?");
        $updateStmt->execute([$newBalance, $userId]);
        // Redireciona para evitar reenvio do formulário
        header("Location: user.php?id=$userId&status=success");
        exit;
    }
}


// Busca os dados completos do usuário
$stmt = $pdo->prepare("SELECT u.*, rl.name as level_name FROM users u LEFT JOIN referral_levels rl ON u.level_id = rl.id WHERE u.id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header("Location: index.php");
    exit;
}

// Busca históricos (ex: últimos 10)
$deposits = $pdo->prepare("SELECT * FROM deposits WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$deposits->execute([$userId]);

$plays = $pdo->prepare("SELECT * FROM historicplay WHERE user_id = ? ORDER BY played_at DESC LIMIT 10");
$plays->execute([$userId]);


require_once __DIR__ . '/../includes/header.php';
?>

<a href="index.php">&larr; Voltar para a lista</a>
<h2>Detalhes do Usuário: <?= htmlspecialchars($user['name']) ?></h2>

<?php if (isset($_GET['status']) && $_GET['status'] == 'success'): ?>
    <p class="success-message">Saldo atualizado com sucesso!</p>
<?php endif; ?>

<div class="user-details">
    <h3>Informações Principais</h3>
    <div class="details-grid">
        <div><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></div>
        <div><strong>Telefone:</strong> <?= htmlspecialchars($user['phone']) ?></div>
        <div><strong>CPF:</strong> <?= htmlspecialchars($user['document']) ?></div>
        <div><strong>Nível de Indicação:</strong> <?= htmlspecialchars($user['level_name']) ?></div>
        <div><strong>Código de Referência:</strong> <code><?= htmlspecialchars($user['referral_code']) ?></code></div>
        <div><strong>Indicado por (ID):</strong> <?= htmlspecialchars($user['referrer_id'] ?? 'Nenhum') ?></div>
    </div>
    
    <h3>Financeiro</h3>
    <div class="details-grid">
        <div><strong>Saldo Atual:</strong> R$ <?= number_format($user['saldo'], 2, ',', '.') ?></div>
        <div><strong>Comissão Acumulada:</strong> R$ <?= number_format($user['commission_balance'], 2, ',', '.') ?></div>
        <div><strong>Total Depositado:</strong> R$ <?= number_format($user['total_deposited'], 2, ',', '.') ?></div>
        <div><strong>Total Sacado:</strong> R$ <?= number_format($user['total_withdrawn'], 2, ',', '.') ?></div>
    </div>

    <h3>Gerenciamento</h3>
    <form method="POST" action="user.php?id=<?= $userId ?>" class="form-inline">
        <label for="saldo">Alterar Saldo:</label>
        <input type="number" step="0.01" name="saldo" id="saldo" value="<?= htmlspecialchars($user['saldo']) ?>">
        <button type="submit" name="update_balance">Salvar Saldo</button>
    </form>
</div>

<h3>Últimos Depósitos</h3>
<table>
    <thead>
        <tr><th>ID</th><th>Valor</th><th>Método</th><th>Status</th><th>Data</th></tr>
    </thead>
    <tbody>
        <?php while($row = $deposits->fetch(PDO::FETCH_ASSOC)): ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td>R$ <?= number_format($row['amount'], 2, ',', '.') ?></td>
                <td><?= htmlspecialchars($row['payment_method']) ?></td>
                <td><?= htmlspecialchars($row['status']) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<h3>Últimas Jogadas</h3>
<table>
    <thead>
        <tr><th>Jogo</th><th>Aposta (R$)</th><th>Prêmio (R$)</th><th>Data</th></tr>
    </thead>
    <tbody>
        <?php while($row = $plays->fetch(PDO::FETCH_ASSOC)): ?>
            <tr>
                <td><?= htmlspecialchars($row['game_name']) ?></td>
                <td>R$ <?= number_format($row['bet_amount'], 2, ',', '.') ?></td>
                <td>R$ <?= number_format($row['prize_amount'], 2, ',', '.') ?></td>
                <td><?= date('d/m/Y H:i', strtotime($row['played_at'])) ?></td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>