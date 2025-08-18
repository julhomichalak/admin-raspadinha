<?php
// public/gerenciar_pagamentos.php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$page = 'gerenciar_pagamentos';
$admin_user = $_SESSION['admin_user'] ?? 'Admin';

// Busca os métodos de pagamento no banco de dados
try {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, name, is_active FROM payment_methods ORDER BY id ASC");
    $stmt->execute();
    $payment_methods = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Em caso de erro, armazena a mensagem de feedback
    $_SESSION['form_feedback'] = [
        'type' => 'error',
        'message' => 'Erro ao buscar métodos de pagamento: ' . $e->getMessage()
    ];
    $payment_methods = [];
}

// Verifica se há alguma mensagem de feedback na sessão
$feedback = $_SESSION['form_feedback'] ?? null;
unset($_SESSION['form_feedback']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Admin - Métodos de Pagamento</title>
    </head>
<body>
    <div class="dashboard-grid">
        <main class="main-content">
            <div class="page-header">
                <h1>Gerenciar Métodos de Pagamento</h1>
                <p class="text-secondary">Ative ou desative os métodos de pagamento disponíveis no site.</p>
            </div>

            <?php if ($feedback): ?>
                <div class="feedback-box <?= htmlspecialchars($feedback['type']) ?>">
                    <strong><?= htmlspecialchars($feedback['message']) ?></strong>
                </div>
            <?php endif; ?>

            <div class="card">
                <h2>Métodos de Pagamento</h2>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nome</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($payment_methods)): ?>
                                <?php foreach ($payment_methods as $method): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($method['id']) ?></td>
                                        <td><?= htmlspecialchars($method['name']) ?></td>
                                        <td>
                                            <span style="color: <?= $method['is_active'] ? 'var(--accent-green)' : 'var(--accent-red)' ?>;">
                                                <?= $method['is_active'] ? 'Ativo' : 'Inativo' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" action="toggle_payment_method.php">
                                                <input type="hidden" name="id" value="<?= htmlspecialchars($method['id']) ?>">
                                                <input type="hidden" name="is_active" value="<?= $method['is_active'] ? 'false' : 'true' ?>">
                                                <button type="submit" class="submit-btn" style="background-color: <?= $method['is_active'] ? 'var(--accent-red)' : 'var(--accent-green)' ?>;">
                                                    <?= $method['is_active'] ? 'Desativar' : 'Ativar' ?>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" style="text-align: center;">Nenhum método de pagamento encontrado.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>