<?php
// login.php
session_start();

// Se já estiver logado, redireciona para o dashboard
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: index.php");
    exit;
}

$error = '';
// Credenciais fixas (IMPORTANTE: para um sistema real, use um banco de dados com senhas hasheadas)
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', '123'); // Em produção, armazene hashes de senha no banco de dados!

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user = $_POST['username'] ?? '';
    $pass = $_POST['password'] ?? '';

    // Credenciais fixas, para um sistema real, você buscaria em um banco de dados
    // e verificaria a senha usando password_verify()
    if ($user === ADMIN_USER && $pass === ADMIN_PASS) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = $user;
        header("Location: index.php");
        exit;
    } else {
        $error = 'Usuário ou senha inválidos.';
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Admin Cassino</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        /* Variáveis de Cores (Consistentes com o Admin Dashboard) */
        :root {
            --bg-dark: #0D1117; /* Fundo principal */
            --bg-light: #161B22; /* Fundo de elementos como formulários */
            --border-color: #30363D; /* Borda de elementos */
            --text-primary: #c9d1d9; /* Texto principal */
            --text-secondary: #8b949e; /* Texto secundário/placeholder */
            --accent-blue: #58A6FF; /* Cor de destaque azul (para botões/foco) */
            --accent-green: #3FB950; /* Cor de sucesso */
            --accent-red: #E24C4C; /* Cor de erro */

            /* Cores específicas do tema Cassino/Luxo */
            --casino-gold: #FFD700; /* Dourado vibrante */
            --casino-red-deep: #8B0000; /* Vermelho profundo */
            --shadow-strong: rgba(0, 0, 0, 0.7); /* Sombra mais forte */
        }

        /* Base Body e Reset */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, var(--bg-dark) 0%, #000000 100%); /* Gradiente escuro */
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: var(--text-primary);
            overflow: hidden; /* Para evitar scroll indesejado */
            position: relative;
        }

        /* Efeito de fundo sutil (opcional: elementos abstratos de cassino/chips) */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            /* Exemplo de SVG para um padrão discreto, ajuste ou remova */
            background: url('data:image/svg+xml;utf8,<svg width="200" height="200" viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg"><g opacity=".05"><path d="M0 0h200v200H0z" fill="%230D1117"/><path d="M100 0c55.228 0 100 44.772 100 100s-44.772 100-100 100S0 155.228 0 100 44.772 0 100 0zm0 180c44.183 0 80-35.817 80-80s-35.817-80-80-80-80 35.817-80 80 35.817 80 80 80z" fill="%23FFD700"/><path d="M100 20c44.183 0 80 35.817 80 80s-35.817 80-80 80-80-35.817-80-80 35.817-80 80-80zM100 170c38.66 0 70-31.34 70-70s-31.34-70-70-70-70 31.34-70 70 31.34 70 70 70z" fill="%238B0000"/></g></svg>') repeat;
            opacity: 0.1; /* Transparência sutil */
            pointer-events: none; /* Não interfere com cliques */
            z-index: -1; /* Fica no fundo */
        }

        /* Contêiner do Login */
        .login-container {
            background-color: var(--bg-light);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 3rem 2.5rem;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 10px 30px var(--shadow-strong);
            text-align: center;
            position: relative;
            z-index: 1; /* Para estar acima do fundo */
            animation: fadeInScale 0.5s ease-out forwards;
        }

        @keyframes fadeInScale {
            from { opacity: 0; transform: scale(0.9) translateY(20px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        .login-container h2 {
            color: var(--casino-gold); /* Título em dourado */
            font-size: 2.2rem;
            margin-bottom: 2rem;
            text-shadow: 0 0 10px rgba(255, 215, 0, 0.3); /* Brilho dourado */
        }

        /* Grupos de Formulário */
        .form-group {
            margin-bottom: 1.5rem;
            text-align: left;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.6rem;
            color: var(--text-primary);
            font-size: 0.95rem;
            font-weight: 500;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            background-color: var(--bg-dark);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            color: var(--text-primary);
            font-size: 1rem;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .form-group input:focus {
            border-color: var(--accent-blue);
            box-shadow: 0 0 0 3px rgba(88, 166, 255, 0.3); /* Brilho no foco */
        }

        /* Mensagem de Erro */
        p.error {
            background-color: rgba(var(--accent-red), 0.2); /* Fundo vermelho translúcido */
            color: var(--accent-red);
            border: 1px solid var(--accent-red);
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            font-weight: 500;
        }

        /* Botão de Entrar */
        button[type="submit"] {
            width: 100%;
            padding: 14px;
            background-color: var(--casino-gold); /* Botão em dourado */
            color: var(--bg-dark); /* Texto escuro no botão dourado */
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.1s ease, box-shadow 0.2s ease;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.4); /* Sombra dourada */
        }

        button[type="submit"]:hover {
            background-color: #e6c200; /* Dourado um pouco mais escuro */
            transform: translateY(-2px); /* Efeito de levitar */
            box-shadow: 0 6px 20px rgba(255, 215, 0, 0.6);
        }

        button[type="submit"]:active {
            transform: translateY(0);
            box-shadow: 0 2px 5px rgba(255, 215, 0, 0.2);
        }

        /* Opcional: Ícones nos campos de input */
        .form-group {
            position: relative;
        }
        .form-group input {
            padding-left: 40px; /* Espaço para o ícone */
        }
        .form-group .bi {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(calc(-50% + 10px)); /* Ajusta a posição vertical do ícone */
            color: var(--text-secondary);
            font-size: 1.1rem;
            pointer-events: none; /* Não interfere com o input */
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Admin Login</h2>
        <form action="login.php" method="post">
            <div class="form-group">
                <label for="username">Usuário</label>
                <i class="bi bi-person-fill"></i> <input type="text" name="username" id="username" required autocomplete="username">
            </div>
            <div class="form-group">
                <label for="password">Senha</label>
                <i class="bi bi-lock-fill"></i> <input type="password" name="password" id="password" required autocomplete="current-password">
            </div>
            <?php if ($error): ?>
                <p class="error"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>
            <button type="submit">Entrar</button>
        </form>
    </div>
</body>
</html>