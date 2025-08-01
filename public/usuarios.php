<?php
// Este arquivo é incluído por index.php.
// index.php já incluiu auth_check.php e database.php,
// então $pdo e $_SESSION['admin_user'] já estão disponíveis.

$admin_user = $_SESSION['admin_user'] ?? 'Admin';
$page = 'usuarios'; // Define a página atual para o menu de navegação lateral

// Lógica PHP específica para a página de usuários
// Agora selecionamos também a coluna 'created_at'
$recent_users_stmt = $pdo->query("SELECT id, name, email, saldo, created_at FROM users ORDER BY created_at DESC LIMIT 100");
$users = $recent_users_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Usuários</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* Estilos base (mantidos para consistência se não houver um common.css) */
        :root {
            --bg-dark: #0D1117; --bg-light: #161B22; --border-color: #30363D;
            --text-primary: #c9d1d9; --text-secondary: #8b949e;
            --accent-blue: #58A6FF; --accent-green: #3FB950;
            --card-bg: #1e2a3a; /* Novo tom para os cards */
            --card-border: #4a5a6a; /* Nova borda para os cards */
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

        /* Estilos Específicos para a Página de Usuários */
        .search-container {
            margin-bottom: 1.5rem;
            display: flex;
            gap: 1rem; /* Espaço entre a busca e o botão */
        }
        #search-input {
            flex-grow: 1; /* Faz o input ocupar o espaço disponível */
            padding: 12px;
            background-color: var(--bg-light); /* Fundo mais claro para contraste */
            border: 1px solid var(--border-color);
            border-radius: 8px; /* Cantos mais arredondados */
            color: var(--text-primary);
            font-size: 1rem;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        #search-input::placeholder {
            color: var(--text-secondary);
        }
        #search-input:focus {
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(88, 166, 255, 0.2);
        }
        .add-user-btn {
            padding: 12px 20px;
            background-color: var(--accent-green);
            color: #fff;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: background-color 0.2s, transform 0.1s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none; /* Para caso seja um link */
        }
        .add-user-btn:hover {
            background-color: #359f44; /* Um tom mais escuro de verde */
            transform: translateY(-1px);
        }
        .add-user-btn:active {
            transform: translateY(0);
        }

        .user-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); /* Cards adaptáveis */
            gap: 1.5rem; /* Espaço entre os cards */
            margin-top: 1.5rem;
        }

        .user-card {
            background-color: var(--bg-light); /* Fundo um pouco mais escuro */
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.2s, box-shadow 0.2s;
            position: relative; /* Para o ícone de status online */
            overflow: hidden; /* Para o gradiente da borda */
        }
        .user-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.3);
            border-color: var(--accent-blue); /* Borda fica azul no hover */
        }
        
        /* Efeito de borda futurista */
        .user-card::before {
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
            border-radius: 12px; /* Maior que o card para o efeito */
        }
        .user-card:hover::before {
            opacity: 0.6; /* Aumenta a opacidade no hover */
        }

        .user-card-header {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
            border-bottom: 1px dashed var(--border-color); /* Linha divisória sutil */
            padding-bottom: 1rem;
        }
        .user-card-header .user-icon {
            font-size: 2.5rem;
            color: var(--accent-blue);
            margin-right: 1rem;
            background-color: #2a3038;
            border-radius: 50%;
            padding: 0.5rem;
        }
        .user-card-header h3 {
            margin: 0;
            color: var(--text-primary);
            font-size: 1.3rem;
        }
        .user-card-header p {
            margin: 0;
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
        .user-card-info {
            font-size: 1rem;
            line-height: 1.6;
            margin-bottom: 1rem;
        }
        .user-card-info p {
            margin: 0.5rem 0;
            color: var(--text-secondary);
        }
        .user-card-info strong {
            color: var(--text-primary);
        }
        .user-card-balance {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--accent-green); /* Saldo em verde */
            margin-top: 1rem;
            text-align: right; /* Alinha o saldo à direita */
            border-top: 1px dashed var(--border-color);
            padding-top: 1rem;
        }
        .user-card-balance span {
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--text-secondary);
            display: block;
            margin-bottom: 0.2rem;
        }
        .user-card-actions {
            margin-top: 1.5rem;
            text-align: right;
        }
        .user-card-actions .btn {
            background-color: var(--accent-blue);
            color: #fff;
            padding: 10px 18px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: background-color 0.2s, transform 0.1s;
            display: inline-flex; /* Para alinhar o ícone */
            align-items: center;
            gap: 0.5rem;
        }
        .user-card-actions .btn:hover {
            background-color: #4a90e2;
            transform: translateY(-1px);
        }
        
        /* Placeholder para mensagem de nenhum usuário encontrado */
        .no-users-found {
            text-align: center;
            color: var(--text-secondary);
            padding: 2rem;
            border: 1px dashed var(--border-color);
            border-radius: 8px;
            margin-top: 2rem;
        }
        .no-users-found i {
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
                <h1>Gerenciamento de Usuários</h1>
            </div>

            <div class="search-container">
                <input type="text" id="search-input" placeholder="Buscar por nome ou email...">
                <a href="add_user.php" class="add-user-btn">
                    <i class="bi bi-plus-circle"></i> Adicionar Novo Usuário
                </a>
            </div>

            <div class="user-cards-grid" id="user-cards-grid">
                <?php if (!empty($users)): ?>
                    <?php foreach ($users as $user): 
                        // Formata a data de cadastro para exibição
                        $registered_date = date('d/m/Y H:i', strtotime($user['created_at']));
                    ?>
                        <div class="user-card" data-name="<?= htmlspecialchars(strtolower($user['name'])) ?>" data-email="<?= htmlspecialchars(strtolower($user['email'])) ?>">
                            <div class="user-card-header">
                                <i class="bi bi-person-circle user-icon"></i>
                                <div>
                                    <h3><?= htmlspecialchars($user['name']) ?></h3>
                                    <p>ID: <?= htmlspecialchars($user['id']) ?></p>
                                </div>
                            </div>
                            <div class="user-card-info">
                                <p><i class="bi bi-envelope"></i> <strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
                                <p><i class="bi bi-calendar-event"></i> <strong>Cadastrado em:<br></strong> <?= $registered_date ?></p>
                            </div>
                            <div class="user-card-balance">
                                <span>Saldo Atual:</span> R$ <?= number_format($user['saldo'], 2, ',', '.') ?>
                            </div>
                            <div class="user-card-actions">
                                <a href="user_details.php?id=<?= $user['id'] ?>" class="btn"><i class="bi bi-gear-fill"></i> Gerenciar</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-users-found">
                        <i class="bi bi-people-fill"></i>
                        <p>Nenhum usuário encontrado.</p>
                        <p>Comece adicionando novos usuários!</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <script>
        // Script de busca atualizado para os cards
        document.getElementById('search-input').addEventListener('keyup', function() {
            const filter = this.value.toLowerCase();
            const cards = document.querySelectorAll('.user-card'); // Seleciona todos os cards de usuário
            
            let found = false;
            cards.forEach(card => {
                const name = card.dataset.name; // Pega o nome do atributo data-name
                const email = card.dataset.email; // Pega o email do atributo data-email

                if (name.includes(filter) || email.includes(filter)) {
                    card.style.display = ""; // Mostra o card
                    found = true;
                } else {
                    card.style.display = "none"; // Esconde o card
                }
            });

            // Exibir mensagem "Nenhum usuário encontrado" se não houver cards visíveis
            const noUsersMessage = document.querySelector('.no-users-found');
            if (noUsersMessage) { // Verifica se o elemento existe
                if (!found && filter !== '') { // Se não encontrou e o filtro não está vazio
                    noUsersMessage.style.display = 'block';
                } else {
                    noUsersMessage.style.display = 'none'; // Esconde se encontrou ou filtro está vazio
                }
            }
        });
    </script>
</body>
</html>