<?php
// public/contas_demo.php
// Este arquivo será incluído pelo index.php principal.
// As verificações de autenticação já foram feitas.

// Define a variável $page para que o menu lateral marque o item correto como 'active'
$page = 'contas_demo';
$admin_user = $_SESSION['admin_user'] ?? 'Admin';

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Criar Contas Demo</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Cole aqui todo o CSS do seu arquivo dashboard.php para manter a consistência visual */
        :root {
            --bg-dark: #0D1117;
            --bg-light: #161B22;
            --border-color: #30363D;
            --text-primary: #c9d1d9;
            --text-secondary: #8b949e;
            --accent-blue: #58A6FF;
            --accent-green: #3FB950;
        }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-dark); color: var(--text-primary); margin:0; }
        .dashboard-grid { display: grid; grid-template-columns: 280px 1fr; gap: 2rem; padding: 2rem; min-height: 100vh; }
        .sidebar { background-color: var(--bg-light); border: 1px solid var(--border-color); border-radius: 10px; padding: 1.5rem; display: flex; flex-direction: column; }
        /* ... Cole o resto do seu CSS aqui ... */

        /* Estilos adicionais para o formulário */
        .form-container {
            background-color: var(--bg-light);
            padding: 2rem;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            max-width: 600px;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--text-secondary);
        }
        .form-group input {
            width: 100%;
            padding: 0.75rem;
            background-color: var(--bg-dark);
            border: 1px solid var(--border-color);
            border-radius: 6px;
            color: var(--text-primary);
            font-size: 1rem;
        }
        .form-group input:focus {
            outline: none;
            border-color: var(--accent-blue);
        }
        .submit-btn {
            width: 100%;
            padding: 0.8rem;
            background-color: var(--accent-blue);
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .submit-btn:hover {
            background-color: #4a90e2;
        }
        #form-result {
            margin-top: 1.5rem;
            padding: 1rem;
            border-radius: 6px;
            display: none; /* Começa escondido */
        }
        #form-result.success {
            background-color: rgba(63, 185, 80, 0.1);
            border: 1px solid var(--accent-green);
            color: var(--accent-green);
            display: block;
        }
        #form-result.error {
            background-color: rgba(226, 76, 76, 0.1);
            border: 1px solid #E24C4C;
            color: #E24C4C;
            display: block;
        }
    </style>
</head>
<body>
    <div class="dashboard-grid">

        <?php include 'sidebar.php'; // Assumindo que você moveu a sidebar para um arquivo separado ?>

        <main class="main-content">
            <div class="page-header">
                <h1>Criar Conta de Demonstração</h1>
                <p class="text-secondary">Preencha os dados para gerar uma nova conta com taxa de ganho personalizada.</p>
            </div>

            <div class="form-container">
                <form id="demo-account-form">
                    <div class="form-group">
                        <label for="name">Nome do Usuário</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="win_rate">Porcentagem de Ganho (%)</label>
                        <input type="number" id="win_rate" name="win_rate" step="0.1" min="0" max="100" required>
                    </div>
                    <button type="submit" class="submit-btn">Gerar Conta Demo</button>
                </form>
                <div id="form-result"></div>
            </div>
        </main>
    </div>

    <script>
        document.getElementById('demo-account-form').addEventListener('submit', function(event) {
            event.preventDefault();

            const resultDiv = document.getElementById('form-result');
            const submitButton = event.target.querySelector('button[type="submit"]');

            // Desabilita o botão para evitar múltiplos envios
            submitButton.disabled = true;
            submitButton.textContent = 'Gerando...';

            const formData = {
                name: document.getElementById('name').value,
                email: document.getElementById('email').value,
                win_rate: parseFloat(document.getElementById('win_rate').value)
            };

            // Certifique-se que a URL está correta.
            // Se sua API está na pasta /api, a URL seria '../api/create_demo_account.php'
            fetch('../api/create_demo_account.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(formData)
            })
            .then(response => response.json())
            .then(data => {
                resultDiv.className = ''; // Limpa classes anteriores
                if (data.ok) {
                    resultDiv.classList.add('success');
                    resultDiv.innerHTML = `
                        <strong>Sucesso!</strong> Conta criada.<br>
                        <strong>Email:</strong> ${data.user.email}<br>
                        <strong>Senha:</strong> ${data.user.password}<br>
                        <small>Anote a senha, ela não será exibida novamente.</small>
                    `;
                    event.target.reset(); // Limpa o formulário
                } else {
                    resultDiv.classList.add('error');
                    resultDiv.innerHTML = `<strong>Erro:</strong> ${data.error || 'Não foi possível criar a conta.'}`;
                }
            })
            .catch(error => {
                resultDiv.className = '';
                resultDiv.classList.add('error');
                resultDiv.innerHTML = '<strong>Erro de conexão.</strong> Verifique o console para mais detalhes.';
                console.error('Fetch Error:', error);
            })
            .finally(() => {
                // Reabilita o botão após a conclusão
                submitButton.disabled = false;
                submitButton.textContent = 'Gerar Conta Demo';
            });
        });
    </script>
</body>
</html>