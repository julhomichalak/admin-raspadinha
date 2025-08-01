<?php
// 1. LÓGICA PHP PRINCIPAL
// =================================================================
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

// Pega o nome do admin da sessão
$admin_user = $_SESSION['admin_user'] ?? 'Admin';

// --- Roteamento Simples ---
// Lista de páginas permitidas para segurança
$allowed_pages = ['dashboard', 'usuarios', 'financeiro', 'relatorios'];
// Pega a página da URL, ou usa 'dashboard' como padrão
$page = $_GET['page'] ?? 'dashboard';
// Se a página não for permitida, volta para o dashboard
if (!in_array($page, $allowed_pages)) {
    $page = 'dashboard';
}
// Constrói o caminho para o arquivo a ser incluído
$page_to_include = $page . '.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?= ucfirst($page) ?></title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-dark: #0D1117; --bg-light: #161B22; --border-color: #30363D;
            --text-primary: #c9d1d9; --text-secondary: #8b949e;
            --accent-blue: #58A6FF; --accent-green: #3FB950;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif; margin: 0; background-color: var(--bg-dark);
            color: var(--text-primary); overflow-x: hidden;
        }
        .dashboard-grid { display: grid; grid-template-columns: 280px 1fr; gap: 2rem; padding: 2rem; height: 100vh; }
        .sidebar { background-color: var(--bg-light); border: 1px solid var(--border-color); border-radius: 10px; padding: 1.5rem; display: flex; flex-direction: column; }
        .admin-profile { text-align: center; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; }
        .admin-profile .icon { font-size: 4rem; color: var(--accent-blue); }
        .admin-profile h3 { margin: 0.5rem 0 0.2rem 0; font-weight: 600; }
        .admin-profile p { margin: 0; font-size: 0.9rem; color: var(--text-secondary); }
        .sidebar-nav { list-style: none; padding: 0; margin: 1.5rem 0; }
        .sidebar-nav a { display: flex; align-items: center; gap: 0.75rem; color: var(--text-secondary); text-decoration: none; padding: 0.75rem 1rem; border-radius: 6px; font-weight: 500; transition: background-color 0.2s, color 0.2s; }
        .sidebar-nav a:hover { background-color: #2a3038; color: var(--text-primary); }
        .sidebar-nav a.active { background-color: var(--accent-blue); color: #fff; font-weight: 600; }
        .logout-btn { margin-top: auto; }
        .logout-btn a { background-color: transparent; border: 1px solid var(--text-secondary); }
        .main-content { overflow-y: auto; }
        h1, h2 { color: var(--text-primary); font-weight: 600; }
        .page-header { border-bottom: 1px solid var(--border-color); padding-bottom: 1rem; margin-bottom: 2rem; }
        
        /* Estilos genéricos para os cartões e tabelas, que serão usados nas páginas incluídas */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; }
        .stat-card { background-color: var(--bg-light); padding: 1.5rem; border-radius: 8px; border: 1px solid var(--border-color); }
        .stat-card-header { display: flex; align-items: center; gap: 0.75rem; color: var(--text-secondary); font-size: 0.9rem; }
        .stat-card .stat-number { font-size: 2.25rem; font-weight: 700; margin: 0.75rem 0 0.25rem 0; }
        .stat-card .stat-details { color: var(--accent-green); font-size: 0.9rem; }
        table { width: 100%; border-collapse: collapse; text-align: left; background-color: var(--bg-light); border-radius: 8px; overflow: hidden; border: 1px solid var(--border-color); }
        th, td { padding: 14px 18px; border-bottom: 1px solid var(--border-color); }
        th { font-weight: 600; color: var(--text-secondary); text-transform: uppercase; font-size: 0.75rem; }
        tbody tr:hover { background-color: #222831; }
        .btn { background-color: transparent; border: 1px solid var(--accent-blue); color: var(--accent-blue); padding: 6px 10px; text-decoration: none; border-radius: 6px; font-size: 0.85rem; font-weight: 500; transition: all 0.2s; }
        .btn:hover { background-color: var(--accent-blue); color: var(--bg-dark); }
        /* Adicione estas novas regras ao CSS existente no seu index.php */

        .stat-card-header.with-filter {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
        }

        .card-filter {
            display: flex;
            gap: 5px;
            background-color: var(--bg-dark);
            padding: 4px;
            border-radius: 6px;
        }

        .card-filter a {
            text-decoration: none;
            color: var(--text-secondary);
            font-size: 0.75rem;
            font-weight: 500;
            padding: 4px 8px;
            border-radius: 4px;
            transition: all 0.2s ease-in-out;
        }

        .card-filter a:hover {
            background-color: #30363d;
            color: var(--text-primary);
        }

        .card-filter a.active {
            background-color: var(--accent-blue);
            color: #fff;
        }

        .date-filter-form {
            display: flex;
            gap: 10px;
            margin-top: 1rem;
            align-items: center;
        }

        .date-filter-form input[type="date"] {
            background-color: var(--bg-dark);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            border-radius: 4px;
            padding: 6px;
            font-family: 'Inter', sans-serif;
        }
        
        .date-filter-form button {
             background-color: transparent; border: 1px solid var(--accent-green);
             color: var(--accent-green); cursor: pointer; padding: 6px 10px;
             border-radius: 4px; transition: all 0.2s ease-in-out;
        }
        
        .date-filter-form button:hover {
            background-color: var(--accent-green);
            color: var(--bg-dark);
        }

        .stat-details {
             color: var(--text-secondary); /* Mudança para cor neutra */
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
            <?php
                // Inclui o arquivo da página solicitada
                if (file_exists($page_to_include)) {
                    include $page_to_include;
                } else {
                    echo "<h2>Página não encontrada</h2><p>O arquivo <strong>$page_to_include</strong> não existe.</p>";
                }
            ?>
        </main>
    </div>
</body>
</html>