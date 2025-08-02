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
    <title>Login - Admin GameTech</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        /* Variáveis de Cores (Consistentes com o Admin Dashboard, mas com nuances para este tema) */
        :root {
            --bg-dark: #0A0A10; /* Fundo principal mais escuro, quase preto */
            --bg-light: #1A1A2E; /* Fundo de elementos como formulários */
            --border-color: #2C2C40; /* Borda de elementos */
            --text-primary: #E0E0FF; /* Texto principal mais claro */
            --text-secondary: #8A8AE6; /* Texto secundário/placeholder */
            --accent-blue: #6A0DAD; /* Azul elétrico/roxo para destaque */
            --accent-green: #00FFC0; /* Verde ciano neon */
            --accent-red: #FF4D4D; /* Vermelho vibrante para erro */

            /* Cores específicas do tema GameTech */
            --glow-color: #00BFFF; /* Ciano/Azul claro para brilhos */
            --input-bg-focus: #282845; /* Fundo do input no foco */
            --button-bg-hover: #5A0CA0; /* Tom mais escuro do roxo/azul no hover */
            --form-shadow: rgba(0, 0, 0, 0.6); /* Sombra mais difusa */
        }

        /* Base Body e Reset */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-dark);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: var(--text-primary);
            overflow: hidden; /* Para evitar scroll indesejado com o canvas */
            position: relative;
        }

        /* Canvas de Fundo (para o efeito de partículas) */
        canvas {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            opacity: 0.2; /* Transparência para o efeito ser sutil */
        }

        /* Contêiner do Login */
        .login-container {
            background-color: var(--bg-light);
            border: 1px solid var(--border-color);
            border-radius: 16px; /* Mais arredondado */
            padding: 3rem 2.5rem;
            width: 100%;
            max-width: 420px; /* Um pouco maior */
            box-shadow: 0 15px 40px var(--form-shadow); /* Sombra mais pronunciada */
            text-align: center;
            position: relative;
            z-index: 1;
            animation: fadeInSlideUp 0.8s ease-out forwards;
            backdrop-filter: blur(5px); /* Efeito de blur no fundo do container */
            -webkit-backdrop-filter: blur(5px);
        }

        @keyframes fadeInSlideUp {
            from { opacity: 0; transform: translateY(50px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-container::before { /* Elemento decorativo superior */
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 8px;
            background: linear-gradient(90deg, transparent, var(--accent-green), transparent);
            border-radius: 4px;
            margin-top: -4px; /* Posiciona um pouco para cima */
            box-shadow: 0 0 15px var(--accent-green);
        }

        .login-container h2 {
            color: var(--accent-green); /* Título em verde neon */
            font-size: 2.5rem; /* Título maior */
            margin-bottom: 2.5rem;
            text-shadow: 0 0 15px var(--accent-green), 0 0 20px rgba(0,255,192,0.3); /* Brilho neon */
            letter-spacing: 0.08em; /* Espaçamento de letras */
        }
        .login-container h2 .bi { /* Ícone no título */
            font-size: 2.5rem;
            vertical-align: middle;
            margin-right: 10px;
        }

        /* Grupos de Formulário */
        .form-group {
            margin-bottom: 1.8rem; /* Mais espaço entre campos */
            text-align: left;
            position: relative; /* Para ícones no input */
        }

        .form-group label {
            display: block;
            margin-bottom: 0.8rem;
            color: var(--text-secondary); /* Cor secundária para labels */
            font-size: 0.95rem;
            font-weight: 500;
        }

        .form-group input {
            width: 100%;
            padding: 14px 18px; /* Padding maior */
            padding-left: 45px; /* Espaço para o ícone */
            background-color: var(--bg-dark); /* Fundo do input mais escuro */
            border: 1px solid var(--border-color);
            border-radius: 10px; /* Mais arredondado */
            color: var(--text-primary);
            font-size: 1.05rem;
            outline: none;
            transition: border-color 0.3s ease, box-shadow 0.3s ease, background-color 0.3s ease;
        }

        .form-group input:focus {
            border-color: var(--accent-blue);
            background-color: var(--input-bg-focus); /* Fundo muda no foco */
            box-shadow: 0 0 0 4px rgba(106, 13, 173, 0.4); /* Brilho roxo/azul no foco */
        }

        .form-group .bi { /* Ícones dentro dos inputs */
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(calc(-50% + 10px)); /* Ajusta a posição vertical do ícone */
            color: var(--text-secondary);
            font-size: 1.2rem;
            pointer-events: none;
        }

        /* Mensagem de Erro */
        p.error {
            background-color: rgba(var(--accent-red), 0.2);
            color: var(--accent-red);
            border: 1px solid var(--accent-red);
            border-radius: 10px; /* Mais arredondado */
            padding: 1.2rem; /* Mais padding */
            margin-bottom: 2rem; /* Mais espaço */
            font-size: 0.95rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            justify-content: center;
        }
        p.error .bi {
            font-size: 1.4rem;
        }

        /* Botão de Entrar */
        button[type="submit"] {
            width: 100%;
            padding: 16px; /* Padding maior */
            background: linear-gradient(45deg, var(--accent-blue), var(--accent-green)); /* Gradiente neon */
            color: var(--bg-dark); /* Texto escuro no botão */
            border: none;
            border-radius: 10px; /* Mais arredondado */
            font-size: 1.2rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            box-shadow: 0 5px 25px rgba(var(--accent-blue), 0.5); /* Sombra com brilho */
        }

        button[type="submit"]:hover {
            background: linear-gradient(45deg, var(--button-bg-hover), var(--accent-green));
            transform: translateY(-3px); /* Efeito de levitar mais pronunciado */
            box-shadow: 0 8px 30px rgba(var(--accent-blue), 0.7);
        }

        button[type="submit"]:active {
            transform: translateY(0);
            box-shadow: 0 2px 10px rgba(var(--accent-blue), 0.3);
        }

    </style>
</head>
<body>
    <canvas id="backgroundCanvas"></canvas> <div class="login-container">
        <h2><i class="bi bi-dice-5-fill"></i> Admin Login</h2> <form action="login.php" method="post">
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

    <script>
        // Efeito de Fundo - Partículas/Moedas Caindo
        const canvas = document.getElementById('backgroundCanvas');
        const ctx = canvas.getContext('2d');
        let particles = [];
        const numParticles = 100;
        const particleSize = 3; // Tamanho base da partícula
        const particleColors = ['#00FFC0', '#6A0DAD', '#00BFFF', '#E0E0FF']; // Cores neon/tech

        // Ajusta o tamanho do canvas para a tela
        function resizeCanvas() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
            particles = []; // Reseta partículas ao redimensionar
            initParticles();
        }

        class Particle {
            constructor(x, y, size, color, speedY) {
                this.x = x;
                this.y = y;
                this.size = size;
                this.color = color;
                this.speedY = speedY;
                this.opacity = Math.random() * 0.7 + 0.3; // Opacidade variada
            }

            draw() {
                ctx.beginPath();
                ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(${parseInt(this.color.slice(1,3), 16)}, ${parseInt(this.color.slice(3,5), 16)}, ${parseInt(this.color.slice(5,7), 16)}, ${this.opacity})`;
                ctx.fill();
            }

            update() {
                this.y += this.speedY;
                // Reinicia a partícula quando sai da tela
                if (this.y > canvas.height + this.size) {
                    this.y = -this.size;
                    this.x = Math.random() * canvas.width;
                    this.speedY = Math.random() * 1.5 + 0.5; // Velocidade variada
                    this.opacity = Math.random() * 0.7 + 0.3;
                    this.size = Math.random() * particleSize + 1; // Tamanho variad
                }
            }
        }

        function initParticles() {
            for (let i = 0; i < numParticles; i++) {
                const x = Math.random() * canvas.width;
                const y = Math.random() * canvas.height;
                const size = Math.random() * particleSize + 1;
                const color = particleColors[Math.floor(Math.random() * particleColors.length)];
                const speedY = Math.random() * 1.5 + 0.5;
                particles.push(new Particle(x, y, size, color, speedY));
            }
        }

        function animateParticles() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            for (let i = 0; i < particles.length; i++) {
                particles[i].update();
                particles[i].draw();
            }
            requestAnimationFrame(animateParticles);
        }

        window.addEventListener('resize', resizeCanvas);
        initParticles();
        animateParticles();
    </script>
</body>
</html>