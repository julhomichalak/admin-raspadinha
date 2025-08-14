<?php
// public/contasdemo.php
require_once __DIR__ . '/../config/database.php'; // Adicionado aqui para a consulta
date_default_timezone_set('America/Sao_Paulo');

// A sessão já deve ter sido iniciada pelo index.php.
$admin_user = $_SESSION['admin_user'] ?? 'Admin';

// Verifica se há alguma mensagem de feedback na sessão
$feedback = $_SESSION['form_feedback'] ?? null;
unset($_SESSION['form_feedback']);

// Lógica para buscar todas as contas demo
try {
    global $pdo;
    $demo_users_stmt = $pdo->prepare("SELECT id, name, email, saldo, created_at, demo_win_rate FROM users WHERE is_demo = TRUE ORDER BY created_at DESC");
    $demo_users_stmt->execute();
    $demo_users = $demo_users_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Em caso de erro, definimos uma mensagem de feedback
    $feedback = [
        'type' => 'error',
        'message' => 'Erro ao buscar contas de demonstração: ' . $e->getMessage()
    ];
    $demo_users = [];
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Gerenciar Contas Demo</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Cole aqui todo o CSS do seu arquivo dashboard.php para manter a consistência visual */
        :root {
            --bg-dark: #0D1117;
            --bg-light: #161B22;
            --border-color: #30363D;
            --text-primary: #c9d1d9;
            --text-secondary: #8b949e;
            --accent-blue: #58A6FF;
            --accent-green: #3FB950;
            --accent-red: #E24C4C;
        }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-dark); color: var(--text-primary); margin:0; }
        .dashboard-grid { display: grid; grid-template-columns: 280px 1fr; gap: 2rem; padding: 2rem; min-height: 100vh; }
        .sidebar { background-color: var(--bg-light); border: 1px solid var(--border-color); border-radius: 10px; padding: 1.5rem; display: flex; flex-direction: column; }

        .form-container, .card { background-color: var(--bg-light); padding: 2rem; border-radius: 10px; border: 1px solid var(--border-color); }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; color: var(--text-secondary); }
        .form-group input { width: 100%; padding: 0.75rem; background-color: var(--bg-dark); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); font-size: 1rem; }
        .form-group input:focus { outline: none; border-color: var(--accent-blue); }
        .submit-btn { width: 100%; padding: 0.8rem; background-color: var(--accent-blue); color: #fff; border: none; border-radius: 6px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: background-color 0.2s; }
        .submit-btn:hover { background-color: #4a90e2; }

        .feedback-box { padding: 1rem; margin-bottom: 1.5rem; border-radius: 6px; border: 1px solid transparent; }
        .feedback-box.success { background-color: rgba(63, 185, 80, 0.1); border-color: var(--accent-green); color: var(--accent-green); }
        .feedback-box.error { background-color: rgba(226, 76, 76, 0.1); border-color: var(--accent-red); color: var(--accent-red); }
        .feedback-box p { margin: 0.2rem 0; }
        .feedback-box small { opacity: 0.8; }

        /* Estilos para a tabela de contas demo */
        .table-container { overflow-x: auto; margin-top: 2rem; }
        .table-container table { width: 100%; border-collapse: collapse; background-color: var(--bg-light); }
        .table-container th, .table-container td { padding: 1rem; text-align: left; border-bottom: 1px solid var(--border-color); }
        .table-container th { background-color: #1e2a3a; font-weight: 600; }
        .table-container tbody tr:hover { background-color: #2a3038; }
        .table-container td form { display: flex; align-items: center; gap: 0.5rem; }
        .table-container td input[type="number"] { width: 80px; text-align: center; }
        .table-container td button { padding: 0.4rem 0.8rem; font-size: 0.9rem; }
    </style>
</head>
<body>
    <div class="dashboard-grid">
        <main class="main-content">
            <div class="page-header">
                <h1>Gerenciamento de Contas Demo</h1>
                <p class="text-secondary">Crie novas contas de demonstração e gerencie as existentes.</p>
            </div>

            <?php if ($feedback): ?>
                <div class="feedback-box <?= htmlspecialchars($feedback['type']) ?>">
                    <strong><?= htmlspecialchars($feedback['message']) ?></strong>
                    <?php if (isset($feedback['account_details'])): ?>
                        <hr style="border-color: rgba(255,255,255,0.1); margin: 0.8rem 0;">
                        <p><strong>Email:</strong> <?= htmlspecialchars($feedback['account_details']['email']) ?></p>
                        <p><strong>Senha:</strong> <?= htmlspecialchars($feedback['account_details']['password']) ?></p>
                        <p><small>Anote a senha, ela não será exibida novamente.</small></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <h2>Criar Nova Conta</h2>
            <div class="form-container">
                <form id="demo-account-form" method="POST" action="create_demo_account.php">
                    <div class="form-group">
                        <label for="name">Nome do Usuário</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="win_rate">Porcentagem de Ganho (%)</label>
                        <input type="number" id="win_rate" name="win_rate" step="0.1" min="0" max="100" required>
                    </div>
                    <button type="submit" class="submit-btn">Gerar Conta Demo</button>
                </form>
            </div>

            <h2 style="margin-top: 2rem;">Contas Demo Existentes</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Email</th>
                            <th>Saldo</th>
                            <th>Criado em</th>
                            <th>Taxa de Ganho (%)</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($demo_users)): ?>
                            <?php foreach ($demo_users as $user): ?>
                                <tr>
                                    <td><?= htmlspecialchars($user['name']) ?></td>
                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                    <td>R$ <?= number_format($user['saldo'], 2, ',', '.') ?></td>
                                    <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                                    <td>
                                        <form method="POST" action="update_demo_win_rate.php">
                                            <input type="hidden" name="user_id" value="<?= htmlspecialchars($user['id']) ?>">
                                            <input type="number" name="new_win_rate" value="<?= htmlspecialchars($user['demo_win_rate']) ?>" step="0.1" min="0" max="100">
                                            %
                                            <button type="submit" class="submit-btn" style="width: auto; padding: 0.4rem 0.8rem;">Atualizar</button>
                                        </form>
                                    </td>
                                    <td>
                                        </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--text-secondary);">Nenhuma conta de demonstração encontrada.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </main>
    </div>
</body>
</html>