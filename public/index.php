<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$admin_user = $_SESSION['admin_user'] ?? 'Admin';
$allowed_pages = ['dashboard', 'usuarios', 'financeiro', 'relatorios'];
$page = $_GET['page'] ?? 'dashboard';
if (!in_array($page, $allowed_pages)) { $page = 'dashboard'; }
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
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <style>
        :root {
            --bg-dark: #0D1117; --bg-light: #161B22; --border-color: #30363D;
            --text-primary: #c9d1d9; --text-secondary: #8b949e;
            --accent-blue: #58A6FF; --accent-green: #3FB950;
        }
        * { box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; margin: 0; background-color: var(--bg-dark); color: var(--text-primary); }
        .dashboard-grid { display: grid; grid-template-columns: 280px 1fr; gap: 2rem; padding: 2rem; height: 100vh; }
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
        .logout-btn a { border: 1px solid var(--text-secondary); }
        .main-content { overflow-y: auto; }
        h1, h2 { font-weight: 600; }
        .page-header { border-bottom: 1px solid var(--border-color); padding-bottom: 1rem; margin-bottom: 2rem; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem; }
        .stat-card { background-color: var(--bg-light); padding: 1.5rem; border-radius: 8px; border: 1px solid var(--border-color); }
        .stat-card-header { display: flex; align-items: center; gap: 0.75rem; color: var(--text-secondary); font-size: 0.9rem; }
        .stat-card .stat-number { font-size: 2.25rem; font-weight: 700; margin: 0.75rem 0 0.25rem 0; }
        .stat-card .stat-details { color: var(--text-secondary); font-size: 0.9rem; }
        .stat-card-header.with-filter { justify-content: space-between; }
        .card-filter { display: flex; gap: 5px; background-color: var(--bg-dark); padding: 4px; border-radius: 6px; }
        .card-filter a { text-decoration: none; color: var(--text-secondary); font-size: 0.75rem; padding: 4px 8px; border-radius: 4px; transition: all 0.2s; }
        .card-filter a:hover { background-color: #30363d; color: var(--text-primary); }
        .card-filter a.active { background-color: var(--accent-blue); color: #fff; font-weight: 600; }

        /* CSS CORRETO PARA O TEMA ESCURO DO FLATPCIKR */
        .flatpickr-calendar { background: #161B22; border-color: var(--border-color); border-radius: 8px; box-shadow: 0 5px 15px rgba(0,0,0,0.3); color: var(--text-primary); }
        .flatpickr-months .flatpickr-month, .flatpickr-current-month { color: inherit; fill: var(--text-primary); }
        .flatpickr-weekday { color: var(--accent-blue); }
        .flatpickr-day { color: var(--text-primary); }
        .flatpickr-day:hover { background: #30363D; }
        .flatpickr-day.today { border-color: var(--accent-blue); }
        .flatpickr-day.selected, .flatpickr-day.startRange, .flatpickr-day.endRange { background: var(--accent-blue); border-color: var(--accent-blue); color: #fff; }
        .flatpickr-day.inRange { background: rgba(88, 166, 255, 0.2); border-color: transparent; box-shadow: -5px 0 0 rgba(88, 166, 255, 0.2), 5px 0 0 rgba(88, 166, 255, 0.2); }
        span.flatpickr-day.today:hover { background: var(--accent-blue); }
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
                if (file_exists($page_to_include)) {
                    include $page_to_include;
                } else {
                    echo "<h2>Página não encontrada</h2>";
                }
            ?>
        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Inicializa o calendário Flatpickr UMA VEZ
        const fp = flatpickr("#date-range-picker", {
            mode: 'range',
            dateFormat: 'Y-m-d',
            disableMobile: true, // Garante que o calendário nativo do celular não apareça
            onClose: function(selectedDates, dateStr, instance) {
                if (selectedDates.length === 2) {
                    const startDate = instance.formatDate(selectedDates[0], "Y-m-d");
                    const endDate = instance.formatDate(selectedDates[1], "Y-m-d");
                    
                    const paramPrefix = instance.paramPrefix;
                    
                    // Constrói a URL MANTENDO OS FILTROS DOS OUTROS CARDS
                    const url = new URL(window.location);
                    // Define os parâmetros para o card que abriu o calendário
                    url.searchParams.set(paramPrefix, 'custom');
                    url.searchParams.set(paramPrefix + '_start', startDate);
                    url.searchParams.set(paramPrefix + '_end', endDate);
                    
                    window.location.href = url.toString();
                }
            }
        });

        // Adiciona o evento de clique a todos os botões de 'Data'
        document.querySelectorAll('.date-picker-trigger').forEach(trigger => {
            trigger.addEventListener('click', function(e) {
                e.preventDefault();
                // Diz ao calendário qual o prefixo do parâmetro do card atual
                fp.set('paramPrefix', this.dataset.paramPrefix);
                fp.open();
            });
        });

        // Mantém os filtros dos outros cards ao clicar em "Hoje", "Semana", "Mês"
        document.querySelectorAll('.card-filter a').forEach(link => {
            if (!link.classList.contains('date-picker-trigger')) {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    const targetUrl = new URL(this.href);
                    const currentUrl = new URL(window.location);
                    
                    // Copia todos os parâmetros da URL atual para a nova, exceto os que serão substituídos
                    const newParamName = new URLSearchParams(targetUrl.search).keys().next().value;
                    
                    currentUrl.searchParams.forEach((value, key) => {
                        if (!key.startsWith(newParamName.split('_')[0])) {
                            targetUrl.searchParams.set(key, value);
                        }
                    });

                    window.location.href = targetUrl.toString();
                });
            }
        });
    });
    </script>
</body>
</html>