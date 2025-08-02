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
    <title>Login - Admin Console</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        /* Variáveis de Cores (Refinadas para Minimalismo + Tema) */
        :root {
            --bg-dark-primary: #121212; /* Fundo mais escuro */
            --bg-dark-secondary: #1E1E1E; /* Fundo do container, um pouco mais claro */
            --border-subtle: #333333; /* Borda bem sutil */
            --text-light: #F0F0F0; /* Texto principal muito claro */
            --text-medium: #A0A0A0; /* Texto secundário */
            --accent-main: #007BFF; /* Azul principal para destaque sutil */
            --accent-hover: #0056B3; /* Azul no hover */
            --error-light: #FF6B6B; /* Vermelho mais suave para erro */
            --shadow-soft: rgba(0, 0, 0, 0.4); /* Sombra mais suave */

            /* Toques de "Cassino" sutis */
            --themed-accent: #FFC107; /* Um amarelo/dourado mais contido para pequenos destaques */
        }

        /* Base Body e Reset */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-dark-primary);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: var(--text-light);
            overflow: hidden;
            position: relative;
        }

        /* Fundo Abstrato/Sutil (Pode ser uma grade, ruído, gradiente radial) */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            /* Exemplo: Gradiente radial sutil para profundidade */
            background: radial-gradient(circle at center, #1a1a1a 0%, #0a0a0a 100%);
            /* Exemplo: Padrão de grade sutil (remova ou ajuste para preferência) */
            background-image: linear-gradient(0deg, transparent 24%, rgba(255, 255, 255, .03) 25%, rgba(255, 255, 255, .03) 26%, transparent 27%, transparent 74%, rgba(255, 255, 255, .03) 75%, rgba(255, 255, 255, .03) 76%, transparent 77%, transparent), linear-gradient(90deg, transparent 24%, rgba(255, 255, 255, .03) 25%, rgba(255, 255, 255, .03) 26%, transparent 27%, transparent 74%, rgba(255, 255, 255, .03) 75%, rgba(255, 255, 255, .03) 76%, transparent 77%, transparent);
            background-size: 50px 50px; /* Tamanho da célula da grade */
            opacity: 0.8; /* Apenas visível no fundo */
            pointer-events: none;
            z-index: -1;
        }

        /* Contêiner do Login */
        .login-container {
            background-color: var(--bg-dark-secondary);
            border: 1px solid var(--border-subtle);
            border-radius: 10px; /* Mais contido */
            padding: 2.5rem 2rem;
            width: 100%;
            max-width: 380px; /* Mais compacto */
            box-shadow: 0 8px 25px var(--shadow-soft);
            text-align: center;
            position: relative;
            z-index: 1;
            animation: fadeIn 0.6s ease-out forwards;
            /* backdrop-filter: blur(8px); */ /* Desativado por padrão, pode reativar se gostar */
            /* -webkit-backdrop-filter: blur(8px); */
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-container h2 {
            color: var(--text-light); /* Título principal, cor padrão */
            font-size: 2rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .login-container h2 .bi {
            font-size: 1.8rem;
            color: var(--themed-accent); /* Ícone com o toque de cor temática */
            text-shadow: 0 0 8px rgba(255, 193, 7, 0.4); /* Brilho sutil */
        }

        /* Grupos de Formulário */
        .form-group {
            margin-bottom: 1.2rem;
            text-align: left;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-medium);
            font-size: 0.9rem;
            font-weight: 500;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            padding-left: 40px; /* Espaço para o ícone */
            background-color: var(--bg-dark-primary); /* Fundo do input mais escuro */
            border: 1px solid var(--border-subtle);
            border-radius: 8px;
            color: var(--text-light);
            font-size: 0.95rem;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .form-group input:focus {
            border-color: var(--accent-main);
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.3);
        }

        .form-group .bi {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(calc(-50% + 10px));
            color: var(--text-medium);
            font-size: 1rem;
            pointer-events: none;
        }

        /* Mensagem de Erro */
        p.error {
            background-color: rgba(var(--error-light), 0.1);
            color: var(--error-light);
            border: 1px solid var(--error-light);
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            justify-content: center;
        }
        p.error .bi {
            font-size: 1.2rem;
        }

        /* Botão de Entrar */
        button[type="submit"] {
            width: 100%;
            padding: 14px;
            background-color: var(--accent-main); /* Azul principal */
            color: var(--text-light);
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.1s ease;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            box-shadow: 0 4px 15px var(--shadow-soft);
        }

        button[type="submit"]:hover {
            background-color: var(--accent-hover);
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.5);
        }

        button[type="submit"]:active {
            transform: translateY(0);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2><i class="bi bi-controller"></i> Admin Access</h2> <form action="login.php" method="post">
            <div class="form-group">
                <label for="username">Usuário</label>
                <i class="bi bi-person-fill"></i>
                <input type="text" name="username" id="username" required autocomplete="username">
            </div>
            <div class="form-group">
                <label for="password">Senha</label>
                <i class="bi bi-lock-fill"></i>
                <input type="password" name="password" id="password" required autocomplete="current-password">
            </div>
            <?php if ($error): ?>
                <p class="error"><i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?></p>
            <?php endif; ?>
            <button type="submit">Entrar</button>
        </form>
    </div>
</body>
</html>