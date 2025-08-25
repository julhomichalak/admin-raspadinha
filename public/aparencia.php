<?php
// public/aparencia.php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$page = 'aparencia';
$tab = $_GET['tab'] ?? 'geral';
$admin_user = $_SESSION['admin_user'] ?? 'Admin';

try {
    global $pdo;
    $stmt = $pdo->prepare("SELECT nome_config, valor_config FROM configuracoes_tema");
    $stmt->execute();
    $cores_atuais = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $e) {
    $_SESSION['form_feedback'] = [
        'type' => 'error',
        'message' => 'Erro ao buscar configurações de aparência: ' . $e->getMessage()
    ];
    $cores_atuais = [];
}

$feedback = $_SESSION['form_feedback'] ?? null;
unset($_SESSION['form_feedback']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Admin - Gerenciar Aparência</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* CSS GERAL DA DASHBOARD (COPIADO DO SEU PADRÃO) */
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
        * { box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-dark); color: var(--text-primary); margin:0; }
        .dashboard-grid {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 2rem;
            padding: 2rem;
            min-height: 100vh;
        }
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
        .page-header { border-bottom: 1px solid var(--border-color); padding-bottom: 1rem; margin-bottom: 2rem; }
        .card { background-color: var(--bg-light); padding: 2rem; border-radius: 10px; border: 1px solid var(--border-color); }
        .submit-btn { padding: 0.8rem 1.5rem; background-color: var(--accent-blue); color: #fff; border: none; border-radius: 6px; font-size: 0.9rem; font-weight: 600; cursor: pointer; transition: background-color 0.2s; }
        .submit-btn:hover { background-color: #4a90e2; }
        .feedback-box { padding: 1rem; margin-bottom: 1.5rem; border-radius: 6px; border: 1px solid transparent; }
        .feedback-box.success { background-color: rgba(63, 185, 80, 0.1); border-color: var(--accent-green); color: var(--accent-green); }
        .feedback-box.error { background-color: rgba(226, 76, 76, 0.1); border-color: var(--accent-red); color: var(--accent-red); }

        /* ESTILOS ESPECÍFICOS PARA O FORMULÁRIO DE CORES */
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-secondary);
        }
        .form-group input[type="color"] {
            width: 100px;
            height: 40px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            cursor: pointer;
            padding: 0.25rem;
            background-color: var(--bg-light);
        }
        .form-group input[type="text"] {
            width: 100%;
            padding: 0.5rem;
            background-color: var(--bg-light);
            border: 1px solid var(--border-color);
            border-radius: 6px;
            color: var(--text-primary);
        }
        /* ESTILOS DAS ABAS */
        .tab-nav {
            display: flex;
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 2rem;
            padding-left: 0;
            list-style: none;
        }
        .tab-nav-item {
            margin-bottom: -1px;
        }
        .tab-nav-link {
            display: block;
            padding: 0.75rem 1.25rem;
            color: var(--text-secondary);
            text-decoration: none;
            border-bottom: 2px solid transparent;
            transition: all 0.2s;
        }
        .tab-nav-link.active {
            color: var(--accent-blue);
            border-bottom-color: var(--accent-blue);
            font-weight: 600;
        }
        .tab-content .tab-pane {
            display: none;
        }
        .tab-content .tab-pane.active {
            display: block;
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
                <li><a href="index.php?page=contasdemo" class="<?= ($page === 'contasdemo') ? 'active' : '' ?>"><i class="bi bi-joystick"></i> Contas Demo</a></li>
                <li><a href="index.php?page=gerenciarjogos" class="<?= ($page === 'gerenciarjogos') ? 'active' : '' ?>"><i class="bi bi-gear-fill"></i> Gerenciar Jogos</a></li>
                <li><a href="index.php?page=aparencia" class="<?= ($page === 'aparencia') ? 'active' : '' ?>"><i class="bi bi-palette-fill"></i> Aparência</a></li>
                <li><a href="index.php?page=gerenciarpagamentos" class="<?= ($page === 'gerenciarpagamentos') ? 'active' : '' ?>"><i class="bi bi-credit-card-fill"></i> Métodos de Pagamento</a></li>
            </ul>
            <div class="logout-btn">
                <a href="../logout.php"><i class="bi bi-box-arrow-right"></i> Sair da Conta</a>
            </div>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <h1>Gerenciar Aparência</h1>
                <p class="text-secondary">Personalize o tema e as cores do seu site.</p>
            </div>

            <?php if ($feedback): ?>
                <div class="feedback-box <?= htmlspecialchars($feedback['type']) ?>">
                    <strong><?= htmlspecialchars($feedback['message']) ?></strong>
                </div>
            <?php endif; ?>

            <ul class="tab-nav">
                <li class="tab-nav-item">
                    <a href="?page=aparencia&tab=geral" class="tab-nav-link <?= ($tab === 'geral') ? 'active' : '' ?>">Geral</a>
                </li>
                <li class="tab-nav-item">
                    <a href="?page=aparencia&tab=header" class="tab-nav-link <?= ($tab === 'header') ? 'active' : '' ?>">Header</a>
                </li>
                <li class="tab-nav-item">
                    <a href="?page=aparencia&tab=modals" class="tab-nav-link <?= ($tab === 'modals') ? 'active' : '' ?>">Modais</a>
                </li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane <?= ($tab === 'geral') ? 'active' : '' ?>">
                    <div class="card">
                        <h2>Cores Gerais do Tema</h2>
                        <p class="text-secondary">Edite as cores principais que afetam todo o site, exceto o header e os modais.</p>
                        <hr style="border-color: var(--border-color); margin: 1.5rem 0;">
                        <form action="salvar_cores.php" method="POST">
                            <input type="hidden" name="tab" value="geral">
                            <div class="form-group">
                                <label for="background">Cor de Fundo do Site</label>
                                <input type="color" id="background" name="background" value="<?= htmlspecialchars($cores_atuais['background'] ?? '#111111') ?>">
                            </div>
                            <div class="form-group">
                                <label for="primary">Cor Primária (Destaques, botões e links)</label>
                                <input type="color" id="primary" name="primary" value="<?= htmlspecialchars($cores_atuais['primary'] ?? '#28e504') ?>">
                            </div>
                            <div class="form-group">
                                <label for="foreground">Cor do Texto Principal</label>
                                <input type="color" id="foreground" name="foreground" value="<?= htmlspecialchars($cores_atuais['foreground'] ?? '#e0e0e0') ?>">
                            </div>
                            <div class="form-group">
                                <label for="border">Cor das Bordas e Separadores</label>
                                <input type="color" id="border" name="border" value="<?= htmlspecialchars($cores_atuais['border'] ?? '#27272a') ?>">
                            </div>
                            <button type="submit" class="submit-btn">Salvar Alterações</button>
                        </form>
                    </div>
                </div>

                <div class="tab-pane <?= ($tab === 'header') ? 'active' : '' ?>">
                    <div class="card">
                        <h2>Cores do Header e Botões de Acesso</h2>
                        <p class="text-secondary">Ajuste as cores da barra de navegação principal e dos botões de login/registro.</p>
                        <hr style="border-color: var(--border-color); margin: 1.5rem 0;">
                        <form action="salvar_cores.php" method="POST">
                            <input type="hidden" name="tab" value="header">
                            <div class="form-group">
                                <label for="header-background">Cor de Fundo do Header</label>
                                <input type="color" id="header-background" name="header-background" value="<?= htmlspecialchars($cores_atuais['header-background'] ?? '#111111') ?>">
                            </div>
                            <div class="form-group">
                                <label for="header-link-color">Cor dos Links do Menu</label>
                                <input type="color" id="header-link-color" name="header-link-color" value="<?= htmlspecialchars($cores_atuais['header-link-color'] ?? '#fafafa') ?>">
                            </div>
                            <div class="form-group">
                                <label for="header-link-hover-bg">Cor de Fundo do Hover dos Links</label>
                                <input type="color" id="header-link-hover-bg" name="header-link-hover-bg" value="<?= htmlspecialchars($cores_atuais['header-link-hover-bg'] ?? '#27272a') ?>">
                            </div>
                            <div class="form-group">
                                <label for="header-login-bg">Fundo do Botão de Login</label>
                                <input type="color" id="header-login-bg" name="header-login-bg" value="<?= htmlspecialchars($cores_atuais['header-login-bg'] ?? '#1c1c1c') ?>">
                            </div>
                            <div class="form-group">
                                <label for="header-login-hover-bg">Hover do Botão de Login</label>
                                <input type="color" id="header-login-hover-bg" name="header-login-hover-bg" value="<?= htmlspecialchars($cores_atuais['header-login-hover-bg'] ?? '#2c2c2c') ?>">
                            </div>
                            <div class="form-group">
                                <label for="header-register-bg">Cor de Fundo do Botão de Registro</label>
                                <input type="color" id="header-register-bg" name="header-register-bg" value="<?= htmlspecialchars($cores_atuais['header-register-bg'] ?? '#28e504') ?>">
                            </div>
                            <div class="form-group">
                                <label for="header-bottom-nav-bg">Fundo do Menu Inferior (mobile)</label>
                                <input type="color" id="header-bottom-nav-bg" name="header-bottom-nav-bg" value="<?= htmlspecialchars($cores_atuais['header-bottom-nav-bg'] ?? '#111111') ?>">
                            </div>
                            <button type="submit" class="submit-btn">Salvar Alterações</button>
                        </form>
                    </div>
                </div>

                <div class="tab-pane <?= ($tab === 'modals') ? 'active' : '' ?>">
                    <div class="card">
                        <h2>Cores dos Modais (Login e Registro)</h2>
                        <p class="text-secondary">Personalize as cores dos pop-ups de login e registro.</p>
                        <hr style="border-color: var(--border-color); margin: 1.5rem 0;">
                        <form action="salvar_cores.php" method="POST">
                            <input type="hidden" name="tab" value="modals">
                            <div class="form-group">
                                <label for="modal-background">Fundo do Modal</label>
                                <input type="color" id="modal-background" name="modal-background" value="<?= htmlspecialchars($cores_atuais['modal-background'] ?? '#111111') ?>">
                            </div>
                            <div class="form-group">
                                <label for="modal-border">Borda do Modal e Formulário</label>
                                <input type="color" id="modal-border" name="modal-border" value="<?= htmlspecialchars($cores_atuais['modal-border'] ?? '#27272a') ?>">
                            </div>
                            <div class="form-group">
                                <label for="modal-input-bg">Fundo dos Campos de Input</label>
                                <input type="color" id="modal-input-bg" name="modal-input-bg" value="<?= htmlspecialchars($cores_atuais['modal-input-bg'] ?? 'transparent') ?>">
                            </div>
                            <div class="form-group">
                                <label for="modal-input-border">Borda dos Campos de Input</label>
                                <input type="color" id="modal-input-border" name="modal-input-border" value="<?= htmlspecialchars($cores_atuais['modal-input-border'] ?? '#27272a') ?>">
                            </div>
                            <div class="form-group">
                                <label for="modal-input-color">Cor do Texto dos Inputs</label>
                                <input type="color" id="modal-input-color" name="modal-input-color" value="<?= htmlspecialchars($cores_atuais['modal-input-color'] ?? '#e0e0e0') ?>">
                            </div>
                            <div class="form-group">
                                <label for="modal-input-icon">Cor dos Ícones nos Inputs</label>
                                <input type="color" id="modal-input-icon" name="modal-input-icon" value="<?= htmlspecialchars($cores_atuais['modal-input-icon'] ?? '#777') ?>">
                            </div>
                            <div class="form-group">
                                <label for="modal-separator-color">Cor do Separador "OU"</label>
                                <input type="color" id="modal-separator-color" name="modal-separator-color" value="<?= htmlspecialchars($cores_atuais['modal-separator-color'] ?? '#555') ?>">
                            </div>
                            <div class="form-group">
                                <label for="modal-register-link-color">Cor do Link "Registrar"</label>
                                <input type="color" id="modal-register-link-color" name="modal-register-link-color" value="<?= htmlspecialchars($cores_atuais['modal-register-link-color'] ?? '#28e504') ?>">
                            </div>
                            <div class="form-group">
                                <label for="modal-login-link-color">Cor do Link "Entrar"</label>
                                <input type="color" id="modal-login-link-color" name="modal-login-link-color" value="<?= htmlspecialchars($cores_atuais['modal-login-link-color'] ?? '#28e504') ?>">
                            </div>
                            <div class="form-group">
                                <label for="modal-close-btn-color">Cor do Botão Fechar</label>
                                <input type="color" id="modal-close-btn-color" name="modal-close-btn-color" value="<?= htmlspecialchars($cores_atuais['modal-close-btn-color'] ?? '#777') ?>">
                            </div>
                            <div class="form-group">
                                <label for="modal-close-btn-hover-color">Hover do Botão Fechar</label>
                                <input type="color" id="modal-close-btn-hover-color" name="modal-close-btn-hover-color" value="<?= htmlspecialchars($cores_atuais['modal-close-btn-hover-color'] ?? '#fff') ?>">
                            </div>
                            <div class="form-group">
                                <label for="modal-success-color">Cor da Mensagem de Sucesso</label>
                                <input type="color" id="modal-success-color" name="modal-success-color" value="<?= htmlspecialchars($cores_atuais['modal-success-color'] ?? '#28e504') ?>">
                            </div>
                            <div class="form-group">
                                <label for="modal-error-color">Cor da Mensagem de Erro</label>
                                <input type="color" id="modal-error-color" name="modal-error-color" value="<?= htmlspecialchars($cores_atuais['modal-error-color'] ?? '#ff6b6b') ?>">
                            </div>
                            <div class="form-group">
                                <label for="modal-gradient-primary">Cor 1 do Gradiente (RGBA)</label>
                                <input type="text" id="modal-gradient-primary" name="modal-gradient-primary" value="<?= htmlspecialchars($cores_atuais['modal-gradient-primary'] ?? 'rgba(40, 229, 4, .15)') ?>">
                                <small class="text-secondary">Use o formato RGBA (ex: rgba(40, 229, 4, .15))</small>
                            </div>
                            <div class="form-group">
                                <label for="modal-gradient-secondary">Cor 2 do Gradiente (RGBA)</label>
                                <input type="text" id="modal-gradient-secondary" name="modal-gradient-secondary" value="<?= htmlspecialchars($cores_atuais['modal-gradient-secondary'] ?? 'rgba(40, 229, 4, .1)') ?>">
                                <small class="text-secondary">Use o formato RGBA (ex: rgba(40, 229, 4, .1))</small>
                            </div>
                            <button type="submit" class="submit-btn">Salvar Alterações</button>
                        </form>
                    </div>
                </div>

                <div class="tab-pane <?= ($tab === 'geral') ? 'active' : '' ?>">
                    <div class="card">
                        <h2>Cores Gerais do Tema</h2>
                        <p class="text-secondary">Edite as cores principais que afetam todo o site, como o fundo, texto, etc.</p>
                        <hr style="border-color: var(--border-color); margin: 1.5rem 0;">
                        <form action="salvar_cores.php" method="POST">
                            <input type="hidden" name="tab" value="geral">
                            <div class="form-group">
                                <label for="background">Cor de Fundo do Site</label>
                                <input type="color" id="background" name="background" value="<?= htmlspecialchars($cores_atuais['background'] ?? '#111111') ?>">
                            </div>
                            <div class="form-group">
                                <label for="primary">Cor Primária (Destaques, botões e links)</label>
                                <input type="color" id="primary" name="primary" value="<?= htmlspecialchars($cores_atuais['primary'] ?? '#28e504') ?>">
                            </div>
                            <div class="form-group">
                                <label for="foreground">Cor do Texto Principal</label>
                                <input type="color" id="foreground" name="foreground" value="<?= htmlspecialchars($cores_atuais['foreground'] ?? '#e0e0e0') ?>">
                            </div>
                            <div class="form-group">
                                <label for="border">Cor das Bordas e Separadores</label>
                                <input type="color" id="border" name="border" value="<?= htmlspecialchars($cores_atuais['border'] ?? '#27272a') ?>">
                            </div>
                            <button type="submit" class="submit-btn">Salvar Alterações</button>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>