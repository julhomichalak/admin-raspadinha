<?php
// 1. LÓGICA PHP
// =================================================================
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$userId) {
    header("Location: index.php");
    exit;
}

// Lógica para atualizar o saldo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_balance'])) {
    // Adicionando uma verificação de segurança simples (CSRF token seria ideal aqui no futuro)
    $newBalance = filter_input(INPUT_POST, 'saldo', FILTER_VALIDATE_FLOAT);
    if ($newBalance !== false && $newBalance >= 0) { // Garante que o saldo não seja negativo
        $updateStmt = $pdo->prepare("UPDATE users SET saldo = ? WHERE id = ?");
        $updateStmt->execute([$newBalance, $userId]);
        header("Location: user.php?id=$userId&status=success");
        exit;
    } else {
        header("Location: user.php?id=$userId&status=error");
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

// Busca históricos (ex: últimos 20)
$deposits = $pdo->prepare("SELECT * FROM deposits WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
$deposits->execute([$userId]);

$plays = $pdo->prepare("SELECT * FROM historicplay WHERE user_id = ? ORDER BY played_at DESC LIMIT 20");
$plays->execute([$userId]);

$commissions = $pdo->prepare("SELECT * FROM commission_transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
$commissions->execute([$userId]);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Detalhes de <?= htmlspecialchars($user['name']) ?></title>
    
    <style>
        :root {
            --background-color: #121212;
            --surface-color: #1e1e1e;
            --primary-color: #bb86fc;
            --primary-variant-color: #3700b3;
            --secondary-color: #03dac6;
            --text-primary: #e0e0e0;
            --text-secondary: #a0a0a0;
            --border-color: #333;
            --success-color: #4caf50;
            --error-color: #f44336;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 2rem;
            background-color: var(--background-color);
            color: var(--text-primary);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .back-link {
            color: var(--secondary-color);
            text-decoration: none;
            font-weight: bold;
        }

        h2, h3 {
            color: var(--primary-color);
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 0.5rem;
            margin-top: 2rem;
        }
        
        .user-details, .history-section {
            background-color: var(--surface-color);
            padding: 1.5rem 2rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .details-grid div {
            background-color: #2a2a2a;
            padding: 1rem;
            border-radius: 4px;
        }
        .details-grid strong {
            color: var(--text-secondary);
            display: block;
            margin-bottom: 0.25rem;
        }
        
        .form-inline {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 1rem;
        }
        .form-inline input {
            padding: 10px;
            background-color: #333;
            border: 1px solid #555;
            border-radius: 4px;
            color: var(--text-primary);
            font-size: 1rem;
        }
        .form-inline button {
            background-color: var(--primary-variant-color);
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .form-inline button:hover {
            background-color: var(--primary-color);
        }

        .message {
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
            text-align: center;
            font-weight: bold;
        }
        .success-message { background-color: var(--success-color); color: white; }
        .error-message { background-color: var(--error-color); color: white; }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        th, td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--border-color);
        }
        thead tr { background-color: #2a2a2a; }
        th { font-weight: 600; color: var(--text-secondary); text-transform: uppercase; font-size: 0.85rem; }
        tbody tr:hover { background-color: #2c2c2c; }
    </style>
</head>
<body>

    <div class="container">
        <header class="header">
            <a href="index.php" class="back-link">&larr; Voltar para a lista</a>
            <a href="../logout.php" class="back-link" style="color: #cf6679;">Sair</a>
        </header>

        <h2>Detalhes do Usuário: <?= htmlspecialchars($user['name']) ?></h2>

        <?php if (isset($_GET['status'])): ?>
            <?php if ($_GET['status'] == 'success'): ?>
                <p class="message success-message">Operação realizada com sucesso!</p>
            <?php elseif ($_GET['status'] == 'error'): ?>
                <p class="message error-message">Ocorreu um erro na operação.</p>
            <?php endif; ?>
        <?php endif; ?>

        <div class="user-details">
            <h3>Informações Principais</h3>
            <div class="details-grid">
                <div><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></div>
                <div><strong>Telefone:</strong> <?= htmlspecialchars($user['phone'] ?? 'N/A') ?></div>
                <div><strong>CPF:</strong> <?= htmlspecialchars($user['document'] ?? 'N/A') ?></div>
                <div><strong>Nível:</strong> <?= htmlspecialchars($user['level_name']) ?></div>
                <div><strong>Código de Referência:</strong> <code><?= htmlspecialchars($user['referral_code']) ?></code></div>
                <div><strong>Indicado por (ID):</strong> <?= htmlspecialchars($user['referrer_id'] ?? 'Nenhum') ?></div>
            </div>
            
            <h3>Financeiro</h3>
            <div class="details-grid">
                <div><strong>Saldo Atual:</strong> R$ <?= number_format($user['saldo'], 2, ',', '.') ?></div>
                <div><strong>Comissão em Saldo:</strong> R$ <?= number_format($user['commission_balance'], 2, ',', '.') ?></div>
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

        <div class="history-section">
            <h3>Últimos Depósitos</h3>
            <table>
                <thead>
                    <tr><th>ID</th><th>Valor (R$)</th><th>Método</th><th>Status</th><th>Data</th></tr>
                </thead>
                <tbody>
                    <?php while($row = $deposits->fetch(PDO::FETCH_ASSOC)): ?>
                        <tr>
                            <td><?= $row['id'] ?></td>
                            <td><?= number_format($row['amount'], 2, ',', '.') ?></td>
                            <td><?= htmlspecialchars($row['payment_method']) ?></td>
                            <td><?= htmlspecialchars($row['status']) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="history-section">
            <h3>Últimas Jogadas</h3>
            <table>
                <thead>
                    <tr><th>Jogo</th><th>Aposta (R$)</th><th>Prêmio (R$)</th><th>Data</th></tr>
                </thead>
                <tbody>
                    <?php while($row = $plays->fetch(PDO::FETCH_ASSOC)): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['game_name']) ?></td>
                            <td><?= number_format($row['bet_amount'], 2, ',', '.') ?></td>
                            <td><?= number_format($row['prize_amount'], 2, ',', '.') ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($row['played_at'])) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <div class="history-section">
            <h3>Últimas Transações de Comissão</h3>
            <table>
                <thead>
                    <tr><th>ID</th><th>Tipo</th><th>Valor (R$)</th><th>Descrição</th><th>Data</th></tr>
                </thead>
                <tbody>
                    <?php while($row = $commissions->fetch(PDO::FETCH_ASSOC)): ?>
                        <tr>
                            <td><?= $row['id'] ?></td>
                            <td><?= htmlspecialchars($row['type']) ?></td>
                            <td><?= number_format($row['amount'], 2, ',', '.') ?></td>
                            <td><?= htmlspecialchars($row['description']) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </div>

</body>
</html>