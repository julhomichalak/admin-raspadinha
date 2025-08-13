<?php
// Este arquivo é incluído por index.php.
// index.php já incluiu auth_check.php e database.php,
// então $pdo e $_SESSION['admin_user'] já estão disponíveis.

// Definir o fuso horário para São Paulo (GMT-3)
// É ideal que esta linha esteja em um arquivo de configuração global (ex: config/app.php)
// que é incluído no início de todas as requisições.
date_default_timezone_set('America/Sao_Paulo');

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
            --card-bg: #1e2a3a; /* Novo tom para os cards, similar ao financeiro */
            --card-border: #30363D; /* Borda mais discreta para os cards de usuário */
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
            gap: 1rem;
        }
        #search-input {
            flex-grow: 1;
            padding: 12px;
            background-color: var(--bg-light);
            border: 1px solid var(--border-color);
            border-radius: 8px;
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
            text-decoration: none;
        }
        .add-user-btn:hover {
            background-color: #359f44;
            transform: translateY(-1px);
        }
        .add-user-btn:active {
            transform: translateY(0);
        }

        .user-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        /* Estilos do Card de Usuário (Ajustados para a imagem) */
        .user-card {
            background-color: var(--bg-light); /* Fundo similar ao da imagem */
            border: 1px solid var(--border-color); /* Borda sutil */
            border-radius: 10px;
            padding: 1.2rem; /* Padding ajustado */
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); /* Sombra mais suave */
            display: flex;
            flex-direction: column;
            justify-content: flex-start; /* Alinha o conteúdo ao topo */
            transition: transform 0.2s, border-color 0.2s, box-shadow 0.2s;
            text-decoration: none; /* Para garantir que o card inteiro possa ser clicável se for um link */
            color: inherit; /* Herda a cor do texto para links */
        }
        .user-card:hover {
            transform: translateY(-3px); /* Efeito de levitar sutil */
            border-color: var(--accent-blue); /* Borda azul no hover */
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.2); /* Sombra mais pronunciada */
        }

        .user-card-content { /* Novo wrapper para o conteúdo principal */
            display: flex;
            align-items: center;
            gap: 0.8rem;
            margin-bottom: 0.5rem; /* Espaço após nome/email */
        }
        .user-card-content .user-icon {
            font-size: 1.5rem; /* Ícone menor */
            color: var(--accent-blue); /* Cor do ícone */
        }
        .user-card-details {
            display: flex;
            flex-direction: column;
            text-align: left;
            word-wrap: break-word;      /* Para navegadores mais antigos (IE, Chrome 23) */
            overflow-wrap: break-word;  /* Para navegadores modernos */
        }
        .user-card-details h3 {
            margin: 0;
            font-size: 1.1rem; /* Tamanho da fonte do nome */
            color: var(--accent-blue); /* Cor azul para o nome */
            font-weight: 600; /* Negrito para o nome */
        }
        .user-card-details p {
            margin: 0;
            font-size: 0.85rem; /* Tamanho da fonte do email */
            color: var(--text-secondary); /* Cor secundária para o email */
        }
        .user-card-date {
            font-size: 0.8rem; /* Tamanho da fonte da data */
            color: var(--text-secondary); /* Cor secundária para a data */
            margin-top: 0.5rem; /* Espaço para a data */
            align-self: flex-start; /* Alinha a data à esquerda, abaixo do email */
        }

        /* Oculta saldo e ações conforme a imagem, ou mova para uma página de detalhes */
        .user-card-balance, .user-card-actions {
            display: none; /* Esconde estes elementos do layout principal do card */
            /* Se precisar que apareçam em algum contexto, remova este 'display: none;' */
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
            /* ---------------------------------------------------- */
        /* RESPONSIVIDADE */
        /* ---------------------------------------------------- */
        @media (max-width: 992px) {
            .dashboard-grid {
                grid-template-columns: 1fr; /* Muda para uma coluna, empilhando sidebar e main-content */
                gap: 1.5rem;
                padding: 1.5rem;
            }
            .sidebar {
                order: 2; /* Move a sidebar para baixo em telas menores */
            }
            .main-content {
                order: 1; /* Garante que o conteúdo principal fique no topo */
            }
            .user-cards-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); /* Ajusta a largura mínima dos cards */
                gap: 1rem; /* Reduz o espaçamento entre os cards */
            }
            .search-container {
                flex-direction: column; /* Empilha a barra de busca e o botão de adicionar */
                gap: 0.75rem;
            }
            .add-user-btn {
                width: 100%; /* O botão de adicionar ocupa a largura total */
                justify-content: center; /* Centraliza o ícone e o texto no botão */
            }
        }

        @media (max-width: 768px) {
            .sidebar-nav a, .logout-btn a {
                padding: 0.65rem 0.8rem;
                font-size: 0.9rem;
            }
            h1 {
                font-size: 1.5rem;
            }
            .page-header {
                margin-bottom: 1rem;
            }
            .user-card {
                padding: 1rem;
            }
            .user-card-details h3 {
                font-size: 1rem;
            }
            .user-card-details p {
                font-size: 0.8rem;
            }
        }

        @media (max-width: 480px) {
            .dashboard-grid {
                padding: 0.5rem;
                gap: 0.5rem;
            }
            .sidebar, .user-card, #search-input, .add-user-btn {
                padding: 0.75rem;
            }
            .admin-profile h3 {
                font-size: 1.2rem;
            }
            .admin-profile p {
                font-size: 0.8rem;
            }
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
                        // Formata a data de cadastro para exibição no fuso horário de São Paulo
                        // Garanta que date_default_timezone_set('America/Sao_Paulo'); esteja no topo ou em um arquivo global
                        $registered_date = date('d/m/Y', strtotime($user['created_at'])); // Apenas data, sem hora, como na imagem
                    ?>
                        <a href="user_details.php?id=<?= $user['id'] ?>" class="user-card"
                           data-name="<?= htmlspecialchars(strtolower($user['name'])) ?>"
                           data-email="<?= htmlspecialchars(strtolower($user['email'])) ?>">
                            <div class="user-card-content">
                                <i class="bi bi-person-circle user-icon"></i>
                                <div class="user-card-details">
                                    <h3><?= htmlspecialchars($user['name']) ?></h3>
                                    <p><?= htmlspecialchars($user['email']) ?></p>
                                </div>
                            </div>
                            <span class="user-card-date">Membro desde: <?= $registered_date ?></span>

                            </a>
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
                    // Atualiza o texto da mensagem para refletir a busca
                    noUsersMessage.innerHTML = '<i class="bi bi-people-fill"></i><p>Nenhum usuário encontrado com esse filtro.</p>';
                } else {
                    // Se encontrar usuários ou o filtro estiver vazio, esconde a mensagem
                    noUsersMessage.style.display = 'none';
                    // Opcional: restaurar a mensagem original se não houver filtro ativo e nenhum usuário.
                    // Isso exigiria guardar o HTML original ou recriá-lo.
                }
            }
        });
    </script>
</body>
</html>