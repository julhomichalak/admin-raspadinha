<?php
// Este arquivo é incluído por index.php.
// index.php já incluiu auth_check.php e database.php,
// então $pdo e $_SESSION['admin_user'] já estão disponíveis.

$admin_user = $_SESSION['admin_user'] ?? 'Admin';
$page = 'financeiro'; // Define a página atual para o menu de navegação lateral

// Define a visualização atual
$view = $_GET['view'] ?? 'overview'; // 'overview', 'deposits_by_user', 'user_deposits', 'withdrawals'
$user_id_selected = $_GET['user_id'] ?? null;

$data = []; // Variável para armazenar os dados de qualquer visualização

try {
    global $pdo; // Garante acesso ao objeto PDO

    switch ($view) {
        case 'overview':
            // Não carrega dados específicos, apenas mostra as opções.
            // Poderíamos adicionar um resumo financeiro aqui futuramente.
            break;

        case 'deposits_by_user':
            // Busca usuários que têm pelo menos um depósito.
            // Ordena por nome do usuário para facilitar a busca
            $users_with_deposits_stmt = $pdo->query("
                SELECT DISTINCT u.id, u.name, u.email, u.created_at
                FROM users u
                JOIN transactions t ON u.id = t.user_id
                WHERE t.amount > 0 AND t.status = 'completed' -- Considerando apenas depósitos 'completed'
                ORDER BY u.name ASC
            ");
            $data['users_with_deposits'] = $users_with_deposits_stmt->fetchAll(PDO::FETCH_ASSOC);
            break;

        case 'user_deposits':
            if ($user_id_selected && is_numeric($user_id_selected)) {
                // Busca o nome do usuário para exibição no cabeçalho
                $user_name_stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
                $user_name_stmt->execute([$user_id_selected]);
                $data['selected_user_name'] = $user_name_stmt->fetchColumn();

                // Busca todas as transações (depósitos) para o usuário selecionado
                $user_transactions_stmt = $pdo->prepare("
                    SELECT 
                        t.id, t.amount, t.status, t.created_at, 
                        t.provider, t.provider_transaction_id
                    FROM transactions t 
                    WHERE t.user_id = ? AND t.amount > 0 -- Considera transações positivas como depósitos
                    ORDER BY t.created_at DESC
                ");
                $user_transactions_stmt->execute([$user_id_selected]);
                $data['user_deposits'] = $user_transactions_stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                // Redireciona de volta para a lista de usuários se user_id for inválido
                header("Location: index.php?page=financeiro&view=deposits_by_user");
                exit();
            }
            break;

        case 'withdrawals':
            // **IMPORTANTE**: Assumo que você tem uma tabela `withdrawals` ou 
            // um campo 'type' na tabela `transactions` para diferenciar saques.
            // Ajuste a consulta abaixo conforme a sua estrutura de DB.

            // Exemplo 1: Se você tiver uma tabela 'withdrawals' dedicada
            $withdrawals_stmt = $pdo->query("
                SELECT 
                    w.id, w.amount, w.status, w.created_at, 
                    u.name as user_name, u.id as user_id,
                    w.payment_method, w.transaction_id
                FROM withdrawals w 
                JOIN users u ON w.user_id = u.id 
                ORDER BY w.created_at DESC 
                LIMIT 100
            ");
            $data['withdrawals'] = $withdrawals_stmt->fetchAll(PDO::FETCH_ASSOC);

            // Exemplo 2: Se 'saques' estiverem na tabela 'transactions' com um campo 'type'
            /*
            $withdrawals_stmt = $pdo->query("
                SELECT 
                    t.id, t.amount, t.status, t.created_at, 
                    u.name as user_name, u.id as user_id,
                    t.provider as payment_method, t.provider_transaction_id as transaction_id
                FROM transactions t 
                JOIN users u ON t.user_id = u.id 
                WHERE t.type = 'withdrawal' OR t.amount < 0 -- Exemplo: transações negativas ou com type 'withdrawal'
                ORDER BY t.created_at DESC 
                LIMIT 100
            ");
            $data['withdrawals'] = $withdrawals_stmt->fetchAll(PDO::FETCH_ASSOC);
            */
            break;
    }

} catch (PDOException $e) {
    echo "<div style='color: red; background-color: #ffe6e6; padding: 15px; border: 1px solid red; border-radius: 8px;'>";
    echo "<h3>Erro ao carregar dados financeiros:</h3>";
    echo "<p>Por favor, verifique a conexão com o banco de dados e os nomes das tabelas/colunas.</p>";
    echo "<p>Detalhes do erro: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
    // Opcional: em produção, você registraria o erro e mostraria uma mensagem genérica.
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Financeiro</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* Estilos base (mantidos para consistência se não houver um common.css) */
        :root {
            --bg-dark: #0D1117; --bg-light: #161B22; --border-color: #30363D;
            --text-primary: #c9d1d9; --text-secondary: #8b949e;
            --accent-blue: #58A6FF; --accent-green: #3FB950;
            --accent-red: #E24C4C; /* Para status de falha/cancelado */
            --accent-yellow: #FFC107; /* Para status pendente */
            --card-bg: #1e2a3a; /* Tom para os cards */
        }
        * { box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; margin: 0; background-color: var(--bg-dark); color: var(--text-primary); }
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

        /* Estilos Específicos para a Página Financeiro */
        .option-buttons {
            display: flex;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .option-button {
            background-color: var(--bg-light);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 1.5rem;
            flex: 1;
            text-align: center;
            text-decoration: none;
            color: var(--text-primary);
            font-size: 1.2rem;
            font-weight: 600;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.8rem;
            transition: transform 0.2s, background-color 0.2s, border-color 0.2s;
        }
        .option-button:hover {
            transform: translateY(-5px);
            background-color: #2a3038;
            border-color: var(--accent-blue);
        }
        .option-button .icon {
            font-size: 3rem;
            color: var(--accent-blue);
        }
        /* Active state for option buttons if desired, though links handle direct navigation */
        /* .option-button.active { ... } */

        /* Estilos para lista de usuários com depósitos (similar ao de usuários, mas mais simples) */
        .user-list-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }
        .user-deposit-card {
            background-color: var(--bg-light);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 1.2rem;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s, box-shadow 0.2s;
            text-decoration: none; /* Para o link */
            color: var(--text-primary);
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 0.5rem;
        }
        .user-deposit-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2);
            border-color: var(--accent-blue);
        }
        .user-deposit-card h3 {
            margin: 0;
            font-size: 1.1rem;
            color: var(--accent-blue);
        }
        .user-deposit-card p {
            margin: 0;
            font-size: 0.9rem;
            color: var(--text-secondary);
        }
        #user-search-input {
            width: 100%;
            padding: 12px;
            background-color: var(--bg-light);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            color: var(--text-primary);
            font-size: 1rem;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
            margin-bottom: 1.5rem;
        }
        #user-search-input:focus {
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(88, 166, 255, 0.2);
        }
        
        /* Estilos para cards de transação (reutilizados do anterior) */
        .transaction-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }
        .transaction-card {
            background-color: var(--bg-light);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.2s, box-shadow 0.2s;
            position: relative;
            overflow: hidden;
        }
        .transaction-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.3);
        }
        .transaction-card::before {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            background: linear-gradient(45deg, var(--accent-blue), var(--accent-green));
            z-index: -1;
            filter: blur(8px);
            opacity: 0;
            transition: opacity 0.3s ease-in-out;
            border-radius: 12px;
        }
        .transaction-card:hover::before {
            opacity: 0.6;
        }
        .transaction-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
            border-bottom: 1px dashed var(--border-color);
            padding-bottom: 1rem;
        }
        .transaction-card-header .transaction-icon {
            font-size: 2.2rem;
            color: var(--accent-blue);
            background-color: #2a3038;
            border-radius: 50%;
            padding: 0.4rem;
        }
        .transaction-card-header .transaction-id {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        .transaction-card-info p {
            margin: 0.5rem 0;
            color: var(--text-secondary);
            font-size: 0.95rem;
        }
        .transaction-card-info strong {
            color: var(--text-primary);
        }
        .transaction-card-info .user-link {
            color: var(--accent-blue);
            text-decoration: none;
            transition: color 0.2s;
        }
        .transaction-card-info .user-link:hover {
            text-decoration: underline;
        }
        .transaction-card-amount {
            font-size: 1.8rem;
            font-weight: 700;
            margin-top: 1rem;
            text-align: right;
            border-top: 1px dashed var(--border-color);
            padding-top: 1rem;
        }
        /* Cores baseadas no status, para transações de depósito (verde) ou saque (vermelho) */
        .transaction-card-amount.deposit { color: var(--accent-green); }
        .transaction-card-amount.withdrawal { color: var(--accent-red); }

        .transaction-card-amount span {
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--text-secondary);
            display: block;
            margin-bottom: 0.2rem;
        }
        .transaction-card-status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            margin-top: 0.8rem;
            align-self: flex-start;
        }
        .status-completed { background-color: rgba(63, 185, 80, 0.2); color: var(--accent-green); border: 1px solid var(--accent-green); }
        .status-pending { background-color: rgba(255, 193, 7, 0.2); color: var(--accent-yellow); border: 1px solid var(--accent-yellow); }
        .status-failed, .status-cancelled, .status-rejected { background-color: rgba(226, 76, 76, 0.2); color: var(--accent-red); border: 1px solid var(--accent-red); }
        .status-processing { background-color: rgba(88, 166, 255, 0.2); color: var(--accent-blue); border: 1px solid var(--accent-blue); }

        /* Mensagens de Vazio */
        .no-data-found {
            text-align: center;
            color: var(--text-secondary);
            padding: 2rem;
            border: 1px dashed var(--border-color);
            border-radius: 8px;
            margin-top: 2rem;
        }
        .no-data-found i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--accent-blue);
        }

        /* Botão Voltar */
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
                <h1>Painel Financeiro</h1>
            </div>

            <?php if ($view === 'overview'): ?>
                <h2>Selecione uma opção:</h2>
                <div class="option-buttons">
                    <a href="index.php?page=financeiro&view=deposits_by_user" class="option-button">
                        <i class="bi bi-cash-stack icon"></i>
                        <span>Depósitos dos Usuários</span>
                    </a>
                    <a href="index.php?page=financeiro&view=withdrawals" class="option-button">
                        <i class="bi bi-credit-card-2-front icon"></i>
                        <span>Solicitações de Saque</span>
                    </a>
                </div>

            <?php elseif ($view === 'deposits_by_user'): ?>
                <a href="index.php?page=financeiro" class="back-button"><i class="bi bi-arrow-left"></i> Voltar às Opções</a>
                <h2>Depósitos por Usuário</h2>
                <input type="text" id="user-search-input" placeholder="Buscar usuário por nome ou email...">
                
                <div class="user-list-grid" id="user-list-grid">
                    <?php if (!empty($data['users_with_deposits'])): ?>
                        <?php foreach ($data['users_with_deposits'] as $user): ?>
                            <a href="index.php?page=financeiro&view=user_deposits&user_id=<?= htmlspecialchars($user['id']) ?>" 
                               class="user-deposit-card"
                               data-name="<?= htmlspecialchars(strtolower($user['name'])) ?>"
                               data-email="<?= htmlspecialchars(strtolower($user['email'])) ?>">
                                <h3><i class="bi bi-person-circle"></i> <?= htmlspecialchars($user['name']) ?></h3>
                                <p><?= htmlspecialchars($user['email']) ?></p>
                                <p class="text-secondary">Membro desde: <?= date('d/m/Y', strtotime($user['created_at'])) ?></p>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-data-found">
                            <i class="bi bi-people"></i>
                            <p>Nenhum usuário com depósitos encontrados.</p>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($view === 'user_deposits'): ?>
                <a href="index.php?page=financeiro&view=deposits_by_user" class="back-button"><i class="bi bi-arrow-left"></i> Voltar à Lista de Usuários</a>
                <h2>Depósitos de <?= htmlspecialchars($data['selected_user_name'] ?? 'Usuário Desconhecido') ?></h2>
                
                <div class="transaction-cards-grid">
                    <?php if (!empty($data['user_deposits'])): ?>
                        <?php foreach ($data['user_deposits'] as $transaction): 
                            $transaction_date = date('d/m/Y H:i', strtotime($transaction['created_at']));
                            $status_class = 'status-' . strtolower(str_replace(' ', '-', $transaction['status']));
                        ?>
                            <div class="transaction-card">
                                <div class="transaction-card-header">
                                    <i class="bi bi-receipt transaction-icon"></i>
                                    <span class="transaction-id">Depósito ID: <?= htmlspecialchars($transaction['id']) ?></span>
                                </div>
                                <div class="transaction-card-info">
                                    <p><i class="bi bi-box"></i> <strong>Provedor:</strong> <?= htmlspecialchars($transaction['provider'] ?? 'N/A') ?></p>
                                    <p><i class="bi bi-hash"></i> <strong>ID Provedor:</strong> <?= htmlspecialchars($transaction['provider_transaction_id'] ?? 'N/A') ?></p>
                                    <p><i class="bi bi-calendar-event"></i> <strong>Data:</strong> <?= $transaction_date ?></p>
                                </div>
                                <div class="transaction-card-amount deposit"> <span>Valor:</span> R$ <?= number_format($transaction['amount'], 2, ',', '.') ?>
                                </div>
                                <span class="transaction-card-status <?= $status_class ?>">
                                    <?= htmlspecialchars($transaction['status']) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-data-found">
                            <i class="bi bi-coin"></i>
                            <p>Nenhum depósito encontrado para este usuário.</p>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($view === 'withdrawals'): ?>
                <a href="index.php?page=financeiro" class="back-button"><i class="bi bi-arrow-left"></i> Voltar às Opções</a>
                <h2>Solicitações de Saque</h2>
                
                <div class="transaction-cards-grid">
                    <?php if (!empty($data['withdrawals'])): ?>
                        <?php foreach ($data['withdrawals'] as $withdrawal): 
                            $withdrawal_date = date('d/m/Y H:i', strtotime($withdrawal['created_at']));
                            $status_class = 'status-' . strtolower(str_replace(' ', '-', $withdrawal['status']));
                        ?>
                            <div class="transaction-card">
                                <div class="transaction-card-header">
                                    <i class="bi bi-cash-coin transaction-icon"></i> <span class="transaction-id">Saque ID: <?= htmlspecialchars($withdrawal['id']) ?></span>
                                </div>
                                <div class="transaction-card-info">
                                    <p><i class="bi bi-person"></i> <strong>Usuário:</strong> <a href="index.php?page=usuarios&user_id=<?= $withdrawal['user_id'] ?>" class="user-link"><?= htmlspecialchars($withdrawal['user_name']) ?></a></p>
                                    <p><i class="bi bi-credit-card"></i> <strong>Método:</strong> <?= htmlspecialchars($withdrawal['payment_method'] ?? 'N/A') ?></p>
                                    <p><i class="bi bi-hash"></i> <strong>ID Transação:</strong> <?= htmlspecialchars($withdrawal['transaction_id'] ?? 'N/A') ?></p>
                                    <p><i class="bi bi-calendar-event"></i> <strong>Data:</strong> <?= $withdrawal_date ?></p>
                                </div>
                                <div class="transaction-card-amount withdrawal"> <span>Valor:</span> R$ <?= number_format($withdrawal['amount'], 2, ',', '.') ?>
                                </div>
                                <span class="transaction-card-status <?= $status_class ?>">
                                    <?= htmlspecialchars($withdrawal['status']) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-data-found">
                            <i class="bi bi-cash-coin"></i>
                            <p>Nenhuma solicitação de saque encontrada.</p>
                            <p>Não há saques pendentes ou históricos no momento.</p>
                        </div>
                    <?php endif; ?>
                </div>

            <?php endif; ?>
        </main>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Lógica de busca para a lista de usuários com depósitos
            const userSearchInput = document.getElementById('user-search-input');
            if (userSearchInput) { // Apenas se o input existir na página atual
                userSearchInput.addEventListener('keyup', function() {
                    const filter = this.value.toLowerCase();
                    const userCards = document.querySelectorAll('.user-deposit-card');
                    let foundUsers = false;

                    userCards.forEach(card => {
                        const name = card.dataset.name;
                        const email = card.dataset.email;
                        
                        if (name.includes(filter) || email.includes(filter)) {
                            card.style.display = "";
                            foundUsers = true;
                        } else {
                            card.style.display = "none";
                        }
                    });

                    const noDataFoundMessage = document.querySelector('.no-data-found');
                    if (noDataFoundMessage) {
                        if (!foundUsers && filter !== '') {
                            noDataFoundMessage.style.display = 'block';
                            noDataFoundMessage.innerHTML = '<i class="bi bi-people"></i><p>Nenhum usuário encontrado com esse filtro.</p>';
                        } else {
                            // Se encontrar usuários ou o filtro estiver vazio, esconde a mensagem
                            noDataFoundMessage.style.display = 'none';
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>