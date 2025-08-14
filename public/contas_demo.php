<?php
// public/contas_demo.php

// 1. Inicia a sessão para poder LER as mensagens de feedback do script de ação
session_start();

// Define a variável $page para o menu lateral
$page = 'contas_demo';
$admin_user = $_SESSION['admin_user'] ?? 'Admin';

// 2. Verifica se há alguma mensagem de feedback na sessão
$feedback = $_SESSION['form_feedback'] ?? null;
// Limpa a mensagem da sessão para que ela não seja exibida em recarregamentos futuros
unset($_SESSION['form_feedback']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Criar Contas Demo</title>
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
        /* Adicione o restante do seu CSS aqui para garantir a formatação completa */

        /* Estilos para o formulário */
        .form-container { background-color: var(--bg-light); padding: 2rem; border-radius: 10px; border: 1px solid var(--border-color); max-width: 600px; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; color: var(--text-secondary); }
        .form-group input { width: 100%; padding: 0.75rem; background-color: var(--bg-dark); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); font-size: 1rem; }
        .form-group input:focus { outline: none; border-color: var(--accent-blue); }
        .submit-btn { width: 100%; padding: 0.8rem; background-color: var(--accent-blue); color: #fff; border: none; border-radius: 6px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: background-color 0.2s; }
        .submit-btn:hover { background-color: #4a90e2; }

        /* Estilos para a caixa de feedback */
        .feedback-box { padding: 1rem; margin-bottom: 1.5rem; border-radius: 6px; border: 1px solid transparent; }
        .feedback-box.success { background-color: rgba(63, 185, 80, 0.1); border-color: var(--accent-green); color: var(--accent-green); }
        .feedback-box.error { background-color: rgba(226, 76, 76, 0.1); border-color: var(--accent-red); color: var(--accent-red); }
        .feedback-box p { margin: 0.2rem 0; }
        .feedback-box small { opacity: 0.8; }
    </style>
</head>
<body>
    <div class="dashboard-grid">

        <?php include 'sidebar.php'; // Ou o caminho correto para sua sidebar ?>

        <main class="main-content">
            <div class="page-header">
                <h1>Criar Conta de Demonstração</h1>
                <p class="text-secondary">Preencha os dados para gerar uma nova conta com taxa de ganho personalizada.</p>
            </div>

            <div class="form-container">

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

                <form id="demo-account-form" method="POST" action="admin/actions/create_demo_action.php">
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
        </main>
    </div>

    </body>
</html>