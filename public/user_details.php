<?php
// 1. LÓGICA PHP
// =================================================================
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

// Definir o fuso horário para São Paulo (GMT-3)
// É ideal que esta linha esteja em um arquivo de configuração global (ex: config/app.php)
// que é incluído no início de todas as requisições.
date_default_timezone_set('America/Sao_Paulo');

$admin_user = $_SESSION['admin_user'] ?? 'Admin'; // Pega o nome do admin para a sidebar
$page = 'usuarios'; // Define a página atual para o menu de navegação lateral (para destacar 'Usuários')


$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$userId) {
    // Redireciona para a página de listagem de usuários se o ID for inválido
    header("Location: index.php?page=usuarios"); 
    exit;
}

// Lógica para atualizar o saldo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_balance'])) {
    $newBalance = filter_input(INPUT_POST, 'saldo', FILTER_VALIDATE_FLOAT);
    if ($newBalance !== false && $newBalance >= 0) {
        $updateStmt = $pdo->prepare("UPDATE users SET saldo = ?, updated_at = NOW() WHERE id = ?");
        $updateStmt->execute([$newBalance, $userId]);
        header("Location: user_details.php?id=$userId&status=success"); // Renomeado user.php para user_details.php
        exit;
    } else {
        header("Location: user_details.php?id=$userId&status=error"); // Renomeado user.php para user_details.php
        exit;
    }
}

// Busca os dados completos do usuário
$stmt = $pdo->prepare("SELECT u.*, rl.name as level_name FROM users u LEFT JOIN referral_levels rl ON u.level_id = rl.id WHERE u.id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    // Redireciona se o usuário não for encontrado
    header("Location: index.php?page=usuarios&error=user_not_found");
    exit;
}

// Busca históricos (ex: últimos 20)
// Ajustado para usar a tabela 'transactions' para depósitos
$deposits = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? AND amount > 0 AND status = 'APPROVED' ORDER BY created_at DESC LIMIT 20");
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
    <title>Admin Dashboard - Detalhes de <?= htmlspecialchars($user['name']) ?></title>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* Variáveis CSS globais (copiadas das outras páginas) */
        :root {
            --bg-dark: #0D1117; --bg-light: #161B22; --border-color: #30363D;
            --text-primary: #c9d1d9; --text-secondary: #8b949e;
            --accent-blue: #58A6FF; --accent-green: #3FB950;
            --accent-red: #E24C4C; /* Para status de falha/cancelado */
            --accent-yellow: #FFC107; /* Para status pendente */
            --card-bg: #1e2a3a;
            --delete-btn-bg: #E24C4C;
            --delete-btn-hover: #c43c3c;
        }

        /* Estilos base do corpo (copiados das outras páginas) */
        * { box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; margin: 0; background-color: var(--bg-dark); color: var(--text-primary); }

        /* Estrutura de Grid do Dashboard (copiada das outras páginas) */
        .dashboard-grid { display: grid; grid-template-columns: 280px 1fr; gap: 2rem; padding: 2rem; min-height: 100vh; }
        .sidebar { background-color: var(--bg-light); border: 1px solid var(--border-color); border-radius: 10px; padding: 1.5rem; display: flex; flex-direction: column; }
        .admin-profile { text-align: center; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; }
        .admin-profile .icon { font-size: 4rem; color: var(--accent-blue); }
        .admin-profile h3 { margin: 0.5rem 0 0.2rem 0; }
        .admin-profile p { margin: 0; font-size: 0.9rem; color: var(--text-secondary); }
        .sidebar-nav { list-style: none; padding: 0; margin: 1.5rem 0; }
        .sidebar-nav a { display: flex; align-items: center; gap: 0.75rem; color: var(--text-secondary); text-decoration: none; padding: 0.75rem 1rem; border-radius: 6px; font-weight: 500; transition: all 0.2s; }
        .sidebar-nav a:hover { background-color: #2a3038; color: var(--text-primary); }
        .sidebar-nav a.active { background-color: var(--accent-blue); color: #fff; font-weight: 600; }
        .logout-btn { margin-top: auto; }
        .logout-btn a { display: flex; align-items: center; gap: 0.75rem; color: var(--text-secondary); text-decoration: none; padding: 0.75rem 1rem; border-radius: 6px; font-weight: 500; border: 1px solid var(--text-secondary); }
        .logout-btn a:hover { background-color: #2a3038; color: var(--text-primary); }
        .main-content { overflow-y: auto; }
        h1, h2 { font-weight: 600; }
        .page-header { border-bottom: 1px solid var(--border-color); padding-bottom: 1rem; margin-bottom: 2rem; }

        /* Mensagens de Sucesso/Erro */
        .alert-message {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        .alert-message.success {
            background-color: rgba(63, 185, 80, 0.2);
            color: var(--accent-green);
            border: 1px solid var(--accent-green);
        }
        .alert-message.error {
            background-color: rgba(226, 76, 76, 0.2);
            color: var(--accent-red);
            border: 1px solid var(--accent-red);
        }
        .alert-message i {
            font-size: 1.5rem;
        }

        /* Botão Voltar (para a lista de usuários) */
        .back-button {
            background-color: var(--accent-blue);
            color: #fff;
            padding: 10px 18px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: background-color 0.2s, transform 0.1s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
        }
        .back-button:hover {
            background-color: #4a90e2;
            transform: translateY(-1px);
        }

        /* Seção de Detalhes do Usuário (Informações Principais, Financeiro, Gerenciamento) */
        .details-card-section {
            background-color: var(--bg-light);
            padding: 1.5rem;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            margin-bottom: 2rem;
        }
        .details-card-section h3 {
            color: var(--text-primary);
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 0.8rem;
            margin-top: 0;
            margin-bottom: 1.5rem;
            font-size: 1.3rem;
            font-weight: 600;
        }
        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem; /* Espaço entre as grades de detalhes */
        }
        .details-item {
            background-color: var(--bg-dark); /* Fundo mais escuro para cada item de detalhe */
            padding: 1rem;
            border-radius: 6px;
            border: 1px solid var(--border-color);
            font-size: 0.95rem;
        }
        .details-item strong {
            color: var(--text-secondary);
            display: block;
            margin-bottom: 0.2rem;
            font-weight: 500;
        }
        .details-item span {
            color: var(--text-primary);
            font-weight: 600;
        }
        .details-item.balance span { color: var(--accent-green); } /* Cor verde para saldo */
        .details-item.commission span { color: var(--accent-blue); } /* Cor azul para comissão */
        .details-item.total-withdrawn span { color: var(--accent-red); } /* Cor vermelha para total sacado */

        /* Formulário de Alterar Saldo */
        .form-inline {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 1.5rem;
            flex-wrap: wrap; /* Para responsividade */
        }
        .form-inline label {
            color: var(--text-primary);
            font-weight: 500;
            font-size: 0.95rem;
        }
        .form-inline input[type="number"] {
            padding: 10px;
            background-color: var(--bg-dark);
            border: 1px solid var(--border-color);
            border-radius: 6px;
            color: var(--text-primary);
            font-size: 1rem;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
            max-width: 150px; /* Limita largura do input */
        }
        .form-inline input[type="number"]:focus {
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 2px rgba(88, 166, 255, 0.2);
        }
        .form-inline button {
            background-color: var(--accent-blue);
            color: #fff;
            padding: 10px 18px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: background-color 0.2s, transform 0.1s;
        }
        .form-inline button:hover {
            background-color: #4a90e2;
            transform: translateY(-1px);
        }

        /* Seções de Histórico (Últimos Depósitos, Jogadas, Comissões) */
        .history-section {
            background-color: var(--bg-light);
            padding: 1.5rem;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            margin-bottom: 2rem;
        }
        .history-section h3 {
            color: var(--text-primary);
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 0.8rem;
            margin-top: 0;
            margin-bottom: 1.5rem;
            font-size: 1.3rem;
            font-weight: 600;
        }
        .history-section table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.9rem;
        }
        .history-section th, .history-section td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--border-color);
        }
        .history-section thead tr { 
            background-color: var(--bg-dark); /* Fundo do cabeçalho da tabela */
        }
        .history-section th { 
            font-weight: 600; 
            color: var(--text-secondary); 
            text-transform: uppercase; 
            font-size: 0.8rem; /* Fonte menor para cabeçalhos */
        }
        .history-section tbody tr:hover { 
            background-color: #2c2c2c; 
        }
        .history-section tbody tr:last-child td {
            border-bottom: none; /* Remove a borda da última linha */
        }
        /* Estilos para células de status dentro das tabelas */
        .history-section .status-cell {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        /* Cores de status, alinhadas com as do financeiro.php */
        .history-section .status-approved { background-color: rgba(63, 185, 80, 0.2); color: var(--accent-green); border: 1px solid var(--accent-green); }
        .history-section .status-pending { background-color: rgba(255, 193, 7, 0.2); color: var(--accent-yellow); border: 1px solid var(--accent-yellow); }
        .history-section .status-failed, .history-section .status-cancelled, .history-section .status-rejected { background-color: rgba(226, 76, 76, 0.2); color: var(--accent-red); border: 1px solid var(--accent-red); }
        .history-section .status-processing { background-color: rgba(88, 166, 255, 0.2); color: var(--accent-blue); border: 1px solid var(--accent-blue); }

        /* Mensagens "Sem dados" nas tabelas */
        .history-section .no-data-row td {
            text-align: center;
            color: var(--text-secondary);
            font-style: italic;
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="dashboard-grid">
        <aside class="sidebar">
            <div class="admin-profile">
                <i class="bi bi-person-circle icon"></i>
                <h3><?= htmlspecialchars($admin_user) ?></h3>
                <p>Administrador</p>
            </div>
            <ul class="sidebar-nav">
                <li><a href="index.php?page=dashboard" class="<?= ($page === 'dashboard') ? 'active' : '' ?>"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a></li>
                <li><a href="index.php?page=usuarios" class="<?= ($page === 'usuarios') ? 'active' : '' ?>"><i class="bi bi-people-fill"></i> Usuários</a></li>
                <li><a href="index.php?page=financeiro" class="<?= ($page === 'financeiro') ? 'active' : '' ?>"><i class="bi bi-wallet2"></i> Financeiro</a></li>
                <li><a href="index.php?page=relatorios" class="<?= ($page === 'relatorios') ? 'active' : '' ?>"><i class="bi bi-file-earmark-bar-graph-fill"></i> Relatórios</a></li>
            </ul>
            <div class="logout-btn">
                <a href="../logout.php"><i class="bi bi-box-arrow-right"></i> Sair da Conta</a>
            </div>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <h1>Detalhes do Usuário: <?= htmlspecialchars($user['name']) ?></h1>
            </div>

            <a href="index.php?page=usuarios" class="back-button"><i class="bi bi-arrow-left"></i> Voltar para a Lista de Usuários</a>

            <?php if (isset($_GET['status'])): ?>
                <?php if ($_GET['status'] == 'success'): ?>
                    <p class="alert-message success"><i class="bi bi-check-circle-fill"></i> Operação realizada com sucesso!</p>
                <?php elseif ($_GET['status'] == 'error'): ?>
                    <p class="alert-message error"><i class="bi bi-exclamation-triangle-fill"></i> Ocorreu um erro na operação.</p>
                <?php endif; ?>
            <?php endif; ?>

            <div class="details-card-section">
                <h3><i class="bi bi-person-circle"></i> Informações Principais</h3>
                <div class="details-grid">
                    <div class="details-item"><strong>ID:</strong> <span><?= htmlspecialchars($user['id']) ?></span></div>
                    <div class="details-item"><strong>Email:</strong> <span><?= htmlspecialchars($user['email']) ?></span></div>
                    <div class="details-item"><strong>Username:</strong> <span><?= htmlspecialchars($user['username'] ?? 'N/A') ?></span></div>
                    <div class="details-item"><strong>Telefone:</strong> <span><?= htmlspecialchars($user['phone'] ?? 'N/A') ?></span></div>
                    <div class="details-item"><strong>CPF/Documento:</strong> <span><?= htmlspecialchars($user['document'] ?? 'N/A') ?></span></div>
                    <div class="details-item"><strong>Nível:</strong> <span><?= htmlspecialchars($user['level_name'] ?? 'N/A') ?></span></div>
                    <div class="details-item"><strong>Código de Referência:</strong> <span><code><?= htmlspecialchars($user['referral_code'] ?? 'N/A') ?></code></span></div>
                    <div class="details-item"><strong>Indicado por (ID):</strong> <span><?= htmlspecialchars($user['referrer_id'] ?? 'Nenhum') ?></span></div>
                    <div class="details-item"><strong>XP:</strong> <span><?= htmlspecialchars(number_format($user['xp'], 0, ',', '.')) ?></span></div>
                    <div class="details-item"><strong>Membro Desde:</strong> <span><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></span></div>
                    <div class="details-item"><strong>Último Login:</strong> <span><?= htmlspecialchars($user['last_login'] ? date('d/m/Y H:i', strtotime($user['last_login'])) : 'N/A') ?></span></div>
                </div>
                
                <h3><i class="bi bi-wallet2"></i> Dados Financeiros</h3>
                <div class="details-grid">
                    <div class="details-item balance"><strong>Saldo Atual:</strong> <span>R$ <?= number_format($user['saldo'], 2, ',', '.') ?></span></div>
                    <div class="details-item commission"><strong>Comissão em Saldo:</strong> <span>R$ <?= number_format($user['commission_balance'], 2, ',', '.') ?></span></div>
                    <div class="details-item"><strong>Total Depositado:</strong> <span>R$ <?= number_format($user['total_deposited'], 2, ',', '.') ?></span></div>
                    <div class="details-item total-withdrawn"><strong>Total Sacado:</strong> <span>R$ <?= number_format($user['total_withdrawn'], 2, ',', '.') ?></span></div>
                    <div class="details-item"><strong>Ganhos Cashback:</strong> <span>R$ <?= number_format($user['cashback_earnings'], 2, ',', '.') ?></span></div>
                    <div class="details-item"><strong>Comissão Ganhada:</strong> <span>R$ <?= number_format($user['total_commission_earned'], 2, ',', '.') ?></span></div>
                    <div class="details-item"><strong>Comissão Sacada:</strong> <span>R$ <?= number_format($user['total_commission_withdrawn'], 2, ',', '.') ?></span></div>
                    <div class="details-item"><strong>Taxa Comissão:</strong> <span><?= htmlspecialchars($user['commission_rate'] * 100) ?>%</span></div>
                </div>

                <h3><i class="bi bi-gear-fill"></i> Gerenciamento de Saldo</h3>
                <form method="POST" action="user_details.php?id=<?= $userId ?>" class="form-inline">
                    <label for="saldo"><i class="bi bi-currency-dollar"></i> Alterar Saldo:</label>
                    <input type="number" step="0.01" name="saldo" id="saldo" value="<?= htmlspecialchars($user['saldo']) ?>">
                    <button type="submit" name="update_balance"><i class="bi bi-save"></i> Salvar Saldo</button>
                </form>
            </div>

            <div class="history-section">
                <h3><i class="bi bi-cash-stack"></i> Últimos Depósitos</h3>
                <table>
                    <thead>
                        <tr><th>ID Transação</th><th>Valor (R$)</th><th>Provedor</th><th>Status</th><th>Data</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($deposits->rowCount() > 0): ?>
                            <?php while($row = $deposits->fetch(PDO::FETCH_ASSOC)): 
                                $transaction_date = date('d/m/Y H:i', strtotime($row['created_at']));
                                $status_class = 'status-' . strtolower(str_replace(' ', '-', $row['status']));
                            ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['id']) ?></td>
                                    <td>R$ <?= number_format($row['amount'], 2, ',', '.') ?></td>
                                    <td><?= htmlspecialchars($row['provider'] ?? 'N/A') ?></td>
                                    <td><span class="status-cell <?= $status_class ?>"><?= htmlspecialchars($row['status']) ?></span></td>
                                    <td><?= $transaction_date ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr class="no-data-row"><td colspan="5">Nenhum depósito encontrado.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="history-section">
                <h3><i class="bi bi-controller"></i> Últimas Jogadas</h3>
                <table>
                    <thead>
                        <tr><th>Jogo</th><th>Aposta (R$)</th><th>Prêmio (R$)</th><th>Data</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($plays->rowCount() > 0): ?>
                            <?php while($row = $plays->fetch(PDO::FETCH_ASSOC)): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['game_name'] ?? 'N/A') ?></td>
                                    <td>R$ <?= number_format($row['bet_amount'], 2, ',', '.') ?></td>
                                    <td>R$ <?= number_format($row['prize_amount'], 2, ',', '.') ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($row['played_at'])) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr class="no-data-row"><td colspan="4">Nenhuma jogada encontrada.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="history-section">
                <h3><i class="bi bi-piggy-bank"></i> Últimas Transações de Comissão</h3>
                <table>
                    <thead>
                        <tr><th>ID</th><th>Tipo</th><th>Valor (R$)</th><th>Descrição</th><th>Data</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($commissions->rowCount() > 0): ?>
                            <?php while($row = $commissions->fetch(PDO::FETCH_ASSOC)): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['id']) ?></td>
                                    <td><?= htmlspecialchars($row['type'] ?? 'N/A') ?></td>
                                    <td>R$ <?= number_format($row['amount'], 2, ',', '.') ?></td>
                                    <td><?= htmlspecialchars($row['description'] ?? 'N/A') ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr class="no-data-row"><td colspan="5">Nenhuma transação de comissão encontrada.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </main>
    </div>

</body>
</html>