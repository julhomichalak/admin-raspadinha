<?php
// Este arquivo é incluído por index.php.
// index.php já incluiu auth_check.php e database.php,
// então $pdo e $_SESSION['admin_user'] já estão disponíveis.

$admin_user = $_SESSION['admin_user'] ?? 'Admin';
$page = 'financeiro'; // Define a página atual para o menu de navegação lateral

$deposits = []; // Inicializa como array vazio para evitar erros caso a consulta falhe

try {
    global $pdo; // Garante acesso ao objeto PDO

    // Lógica de dados para a página financeira
    // A consulta foi modificada para selecionar os últimos 100 depósitos (mais que 50)
    // e também para incluir o 'id' do usuário, caso precise de links diretos.
    $deposits_stmt = $pdo->query("
        SELECT 
            d.id, 
            d.amount, 
            d.status, 
            d.created_at, 
            u.name as user_name,
            u.id as user_id 
        FROM deposits d 
        JOIN users u ON d.user_id = u.id 
        ORDER BY d.created_at DESC 
        LIMIT 100
    ");
    $deposits = $deposits_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Se ocorrer um erro no banco de dados, exibe a mensagem de erro
    // Em produção, você registraria isso em um log e mostraria uma mensagem amigável ao usuário.
    echo "<div style='color: red; background-color: #ffe6e6; padding: 15px; border: 1px solid red; border-radius: 8px;'>";
    echo "<h3>Erro ao carregar depósitos:</h3>";
    echo "<p>Por favor, verifique a conexão com o banco de dados e os nomes das tabelas/colunas.</p>";
    echo "<p>Detalhes do erro: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
    // Opcional: Para depuração mais profunda, você pode interromper a execução aqui
    // die(); 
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
        .deposit-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); /* Cards adaptáveis, um pouco maiores */
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .deposit-card {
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
        .deposit-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.3);
        }
        
        /* Efeito de borda futurista para os cards de depósito (similar ao de usuários) */
        .deposit-card::before {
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
        .deposit-card:hover::before {
            opacity: 0.6;
        }

        .deposit-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
            border-bottom: 1px dashed var(--border-color);
            padding-bottom: 1rem;
        }
        .deposit-card-header .deposit-icon {
            font-size: 2.2rem;
            color: var(--accent-blue);
            background-color: #2a3038;
            border-radius: 50%;
            padding: 0.4rem;
        }
        .deposit-card-header .deposit-id {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .deposit-card-info p {
            margin: 0.5rem 0;
            color: var(--text-secondary);
            font-size: 0.95rem;
        }
        .deposit-card-info strong {
            color: var(--text-primary);
        }
        .deposit-card-info .user-link {
            color: var(--accent-blue);
            text-decoration: none;
            transition: color 0.2s;
        }
        .deposit-card-info .user-link:hover {
            text-decoration: underline;
        }

        .deposit-card-amount {
            font-size: 1.8rem;
            font-weight: 700;
            margin-top: 1rem;
            text-align: right;
            border-top: 1px dashed var(--border-color);
            padding-top: 1rem;
            color: var(--accent-green); /* Valor do depósito em verde */
        }
        .deposit-card-amount span {
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--text-secondary);
            display: block;
            margin-bottom: 0.2rem;
        }

        .deposit-card-status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            margin-top: 0.8rem; /* Espaço do valor */
            align-self: flex-start; /* Alinha o status à esquerda no card */
        }
        /* Cores de status */
        .status-completed { background-color: rgba(63, 185, 80, 0.2); color: var(--accent-green); border: 1px solid var(--accent-green); }
        .status-pending { background-color: rgba(255, 193, 7, 0.2); color: var(--accent-yellow); border: 1px solid var(--accent-yellow); }
        .status-failed, .status-cancelled { background-color: rgba(226, 76, 76, 0.2); color: var(--accent-red); border: 1px solid var(--accent-red); }

        .no-deposits-found {
            text-align: center;
            color: var(--text-secondary);
            padding: 2rem;
            border: 1px dashed var(--border-color);
            border-radius: 8px;
            margin-top: 2rem;
        }
        .no-deposits-found i {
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
                <h1>Painel Financeiro</h1>
            </div>

            <h2>Últimos Depósitos</h2>
            
            <div class="deposit-cards-grid">
                <?php if (!empty($deposits)): ?>
                    <?php foreach ($deposits as $deposit): 
                        $deposit_date = date('d/m/Y H:i', strtotime($deposit['created_at']));
                        // Define a classe CSS baseada no status
                        $status_class = 'status-' . strtolower(str_replace(' ', '-', $deposit['status']));
                    ?>
                        <div class="deposit-card">
                            <div class="deposit-card-header">
                                <i class="bi bi-currency-dollar deposit-icon"></i>
                                <span class="deposit-id">Depósito ID: <?= htmlspecialchars($deposit['id']) ?></span>
                            </div>
                            <div class="deposit-card-info">
                                <p><i class="bi bi-person"></i> <strong>Usuário:</strong> <a href="index.php?page=usuarios&user_id=<?= $deposit['user_id'] ?>" class="user-link"><?= htmlspecialchars($deposit['user_name']) ?></a></p>
                                <p><i class="bi bi-calendar-event"></i> <strong>Data:</strong> <?= $deposit_date ?></p>
                            </div>
                            <div class="deposit-card-amount">
                                <span>Valor:</span> R$ <?= number_format($deposit['amount'], 2, ',', '.') ?>
                            </div>
                            <span class="deposit-card-status <?= $status_class ?>">
                                <?= htmlspecialchars($deposit['status']) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-deposits-found">
                        <i class="bi bi-coin"></i>
                        <p>Nenhum depósito encontrado.</p>
                        <p>Ainda não há transações para exibir aqui.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    </body>
</html>