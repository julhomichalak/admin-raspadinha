<?php
// Lógica de dados para a página de usuários
$recent_users_stmt = $pdo->query("SELECT id, name, email, saldo FROM users ORDER BY created_at DESC LIMIT 100");
$users = $recent_users_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="page-header">
    <h1>Gerenciamento de Usuários</h1>
</div>

<input type="text" id="search-input" placeholder="Buscar por nome ou email..." style="width:100%; padding: 12px; margin-bottom: 1rem; background-color: var(--bg-dark); border: 1px solid var(--border-color); border-radius: 6px; color: var(--text-primary); font-size: 1rem;">
<table>
    <thead>
        <tr><th>ID</th><th>Nome</th><th>Email</th><th>Saldo</th><th>Ações</th></tr>
    </thead>
    <tbody id="user-table-body">
        <?php foreach ($users as $user): ?>
            <tr>
                <td><?= htmlspecialchars($user['id']) ?></td>
                <td><?= htmlspecialchars($user['name']) ?></td>
                <td><?= htmlspecialchars($user['email']) ?></td>
                <td>R$ <?= number_format($user['saldo'], 2, ',', '.') ?></td>
                <td><a href="user.php?id=<?= $user['id'] ?>" class="btn">Gerenciar</a></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<script>
// Script de busca
document.getElementById('search-input').addEventListener('keyup', function() {
    const filter = this.value.toLowerCase();
    const rows = document.getElementById('user-table-body').getElementsByTagName('tr');
    for (let row of rows) {
        const name = row.cells[1].textContent.toLowerCase();
        const email = row.cells[2].textContent.toLowerCase();
        row.style.display = (name.includes(filter) || email.includes(filter)) ? "" : "none";
    }
});
</script>