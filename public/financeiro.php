<?php
// Este arquivo é incluído por index.php.
// index.php já incluiu auth_check.php e database.php,
// então $pdo e $_SESSION['admin_user'] já estão disponíveis.

$admin_user = $_SESSION['admin_user'] ?? 'Admin';
$page = 'financeiro'; // Define a página atual para o menu de navegação lateral

$deposits_or_transactions = []; // Renomeado para refletir que são transações

try {
    global $pdo; // Garante acesso ao objeto PDO

    // Lógica de dados para a página financeira
    // *** CORREÇÃO AQUI: USANDO A TABELA 'transactions' ***
    $transactions_stmt = $pdo->query("
        SELECT 
            t.id, 
            t.amount, 
            t.status, 
            t.created_at, 
            u.name as user_name,
            u.id as user_id,
            t.provider,  -- Adicionado 'provider' para exibir de qual raspadinha/provedor veio
            t.provider_transaction_id -- Adicionado para mais detalhes
        FROM transactions t 
        JOIN users u ON t.user_id = u.id 
        ORDER BY t.created_at DESC 
        LIMIT 100
    ");
    $deposits_or_transactions = $transactions_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo "<div style='color: red; background-color: #ffe6e6; padding: 15px; border: 1px solid red; border-radius: 8px;'>";
    echo "<h3>Erro ao carregar transações financeiras:</h3>";
    echo "<p>Por favor, verifique a conexão com o banco de dados e os nomes das tabelas/colunas.</p>";
    echo "<p>Detalhes do erro: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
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
        .transaction-cards-grid { /* Renomeado de .deposit-cards-grid */
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .transaction-card { /* Renomeado de .deposit-card */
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
        
        /* Efeito de borda futurista para os cards de transação */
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

        .transaction-card-header { /* Renomeado de .deposit-card-header */
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
            border-bottom: 1px dashed var(--border-color);
            padding-bottom: 1rem;
        }
        .transaction-card-header .transaction-icon { /* Renomeado de .deposit-icon */
            font-size: 2.2rem;
            color: var(--accent-blue);
            background-color: #2a3038;
            border-radius: 50%;
            padding: 0.4rem;
        }
        .transaction-card-header .transaction-id { /* Renomeado de .deposit-id */
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .transaction-card-info p { /* Renomeado de .deposit-card-info */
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

        .transaction-card-amount { /* Renomeado de .deposit-card-amount */
            font-size: 1.8rem;
            font-weight: 700;
            margin-top: 1rem;
            text-align: right;
            border-top: 1px dashed var(--border-color);
            padding-top: 1rem;
            color: var(--accent-green); /* Valor da transação em verde */
        }
        .transaction-card-amount span {
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--text-secondary);
            display: block;
            margin-bottom: 0.2rem;
        }

        .transaction-card-status { /* Renomeado de .deposit-card-status */
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            margin-top: 0.8rem;
            align-self: flex-start;
        }
        /* Cores de status - mantidas as mesmas classes para compatibilidade */
        .status-completed { background-color: rgba(63, 185, 80, 0.2); color: var(--accent-green); border: 1px solid var(--accent-green); }
        .status-pending { background-color: rgba(255, 193, 7, 0.2); color: var(--accent-yellow); border: 1px solid var(--accent-yellow); }
        .status-failed, .status-cancelled { background-color: rgba(226, 76, 76, 0.2); color: var(--accent-red); border: 1px solid var(--accent-red); }

        .no-transactions-found { /* Renomeado de .no-deposits-found */
            text-align: center;
            color: var(--text-secondary);
            padding: 2rem;
            border: 1px dashed var(--border-color);
            border-radius: 8px;
            margin-top: 2rem;
        }
        .no-transactions-found i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--accent-blue);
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
                <h1>Painel Financeiro - Transações</h1>
            </div>

            <h2>Últimas Transações</h2>
            
            <div class="transaction-cards-grid">
                <?php if (!empty($deposits_or_transactions)): // Variável renomeada ?>
                    <?php foreach ($deposits_or_transactions as $transaction): // Iterando sobre 'transaction' ?>
                        <?php 
                            $transaction_date = date('d/m/Y H:i', strtotime($transaction['created_at']));
                            // Define a classe CSS baseada no status
                            $status_class = 'status-' . strtolower(str_replace(' ', '-', $transaction['status']));
                        ?>
                        <div class="transaction-card">
                            <div class="transaction-card-header">
                                <i class="bi bi-receipt transaction-icon"></i> <span class="transaction-id">Transação ID: <?= htmlspecialchars($transaction['id']) ?></span>
                            </div>
                            <div class="transaction-card-info">
                                <p><i class="bi bi-person"></i> <strong>Usuário:</strong> <a href="index.php?page=usuarios&user_id=<?= $transaction['user_id'] ?>" class="user-link"><?= htmlspecialchars($transaction['user_name']) ?></a></p>
                                <p><i class="bi bi-box"></i> <strong>Provedor:</strong> <?= htmlspecialchars($transaction['provider'] ?? 'N/A') ?></p>
                                <p><i class="bi bi-hash"></i> <strong>ID Provedor:</strong> <?= htmlspecialchars($transaction['provider_transaction_id'] ?? 'N/A') ?></p>
                                <p><i class="bi bi-calendar-event"></i> <strong>Data:</strong> <?= $transaction_date ?></p>
                            </div>
                            <div class="transaction-card-amount">
                                <span>Valor:</span> R$ <?= number_format($transaction['amount'], 2, ',', '.') ?>
                            </div>
                            <span class="transaction-card-status <?= $status_class ?>">
                                <?= htmlspecialchars($transaction['status']) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-transactions-found">
                        <i class="bi bi-receipt-cutoff"></i> <p>Nenhuma transação encontrada.</p>
                        <p>Ainda não há dados de transações para exibir aqui.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    </body>
</html>