<?php
// 1. LÓGICA PHP
// =================================================================
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

// Busca todos os usuários e o nome do nível de referência
$stmt = $pdo->query("
    SELECT u.id, u.name, u.email, u.saldo, u.created_at, u.total_deposited, rl.name as level_name
    FROM users u
    LEFT JOIN referral_levels rl ON u.level_id = rl.id
    ORDER BY u.created_at DESC
");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Dashboard de Usuários</title>

    <style>
        :root {
            --background-color: #121212;
            --surface-color: #1e1e1e;
            --primary-color: #bb86fc;
            --primary-variant-color: #3700b3;
            --secondary-color: #03dac6;
            --text-primary: #e0e0e0;
            --text-secondary: #a0a0a0;
            --border-color: #333;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 2rem;
            background-color: var(--background-color);
            color: var(--text-primary);
            font-size: 16px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background-color: var(--surface-color);
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 1rem;
            margin-bottom: 1rem;
        }

        h1 {
            color: var(--primary-color);
            margin: 0;
        }

        .logout-btn {
            color: var(--secondary-color);
            text-decoration: none;
            font-weight: bold;
            padding: 8px 16px;
            border: 1px solid var(--secondary-color);
            border-radius: 4px;
            transition: background-color 0.2s, color 0.2s;
        }

        .logout-btn:hover {
            background-color: var(--secondary-color);
            color: var(--background-color);
        }
        
        #search-input {
            width: 100%;
            padding: 12px;
            margin-bottom: 2rem;
            background-color: #333;
            border: 1px solid #555;
            border-radius: 4px;
            color: var(--text-primary);
            font-size: 1rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th, td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--border-color);
        }

        thead tr {
            background-color: #2a2a2a;
        }

        th {
            font-weight: 600;
            color: var(--text-secondary);
            text-transform: uppercase;
            font-size: 0.85rem;
        }
        
        tbody tr:hover {
            background-color: #2c2c2c;
        }

        .btn {
            background-color: var(--primary-variant-color);
            color: white;
            padding: 8px 12px;
            text-decoration: none;
            border-radius: 4px;
            font-size: 0.9rem;
            transition: background-color 0.2s;
        }

        .btn:hover {
            background-color: var(--primary-color);
        }
    </style>
</head>
<body>

    <div class="container">
        <header class="header">
            <h1>Dashboard de Usuários</h1>
            <a href="../logout.php" class="logout-btn">Sair</a>
        </header>

        <p>Total de usuários cadastrados: <strong><?= count($users) ?></strong></p>
        
        <input type="text" id="search-input" placeholder="Buscar por nome ou email...">

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nome</th>
                    <th>Email</th>
                    <th>Saldo (R$)</th>
                    <th>Nível</th>
                    <th>Total Depositado (R$)</th>
                    <th>Data de Cadastro</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody id="user-table-body">
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= htmlspecialchars($user['id']) ?></td>
                        <td><?= htmlspecialchars($user['name']) ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><?= number_format($user['saldo'], 2, ',', '.') ?></td>
                        <td><?= htmlspecialchars($user['level_name']) ?></td>
                        <td><?= number_format($user['total_deposited'], 2, ',', '.') ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></td>
                        <td>
                            <a href="user.php?id=<?= $user['id'] ?>" class="btn">Ver Detalhes</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('search-input');
            const tableBody = document.getElementById('user-table-body');
            const rows = tableBody.getElementsByTagName('tr');

            searchInput.addEventListener('keyup', function() {
                const filter = searchInput.value.toLowerCase();

                for (let i = 0; i < rows.length; i++) {
                    // Colunas de Nome (1) e Email (2)
                    const nameCell = rows[i].getElementsByTagName('td')[1];
                    const emailCell = rows[i].getElementsByTagName('td')[2];
                    
                    if (nameCell || emailCell) {
                        const nameText = nameCell.textContent || nameCell.innerText;
                        const emailText = emailCell.textContent || emailCell.innerText;

                        if (nameText.toLowerCase().indexOf(filter) > -1 || emailText.toLowerCase().indexOf(filter) > -1) {
                            rows[i].style.display = "";
                        } else {
                            rows[i].style.display = "none";
                        }
                    }
                }
            });
        });
    </script>

</body>
</html>