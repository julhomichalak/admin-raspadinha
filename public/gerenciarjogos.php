<?php
// public/gerenciar_jogos.php
require_once __DIR__ . '/../config/database.php';
date_default_timezone_set('America/Sao_Paulo');

// A sessão já deve ter sido iniciada pelo index.php
$admin_user = $_SESSION['admin_user'] ?? 'Admin';
$page = 'gerenciar_jogos';

// Verifica se há mensagens de feedback na sessão
$feedback = $_SESSION['form_feedback'] ?? null;
unset($_SESSION['form_feedback']);

// Lógica para buscar os dados dos jogos e bônus
try {
    global $pdo;

    // Busca todos os jogos
    $games_stmt = $pdo->prepare("SELECT * FROM games");
    $games_stmt->execute();
    $games = $games_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Busca os dados do sistema de bônus
    $bonus_system_stmt = $pdo->prepare("SELECT * FROM bonus_system");
    $bonus_system_stmt->execute();
    $bonus_systems = $bonus_system_stmt->fetchAll(PDO::FETCH_ASSOC);
    $bonus_systems_map = array_column($bonus_systems, null, 'game_name');

} catch (PDOException $e) {
    $feedback = [
        'type' => 'error',
        'message' => 'Erro ao carregar dados: ' . $e->getMessage()
    ];
    $games = [];
    $bonus_systems_map = [];
}
?>

<div class="dashboard-grid">
    <aside class="sidebar">
        </aside>

    <main class="main-content">
        <div class="page-header">
            <h1>Gerenciamento de Jogos e Bônus</h1>
            <p class="text-secondary">Controle a porcentagem de ganho, custo da aposta e sistema de bônus para cada jogo.</p>
        </div>

        <?php if ($feedback): ?>
            <div class="feedback-box <?= htmlspecialchars($feedback['type']) ?>">
                <strong><?= htmlspecialchars($feedback['message']) ?></strong>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2>Configurações de Jogos</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Jogo</th>
                            <th>Custo da Aposta (R$)</th>
                            <th>Chance de Ganho (%)</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($games)): ?>
                            <?php foreach ($games as $game): ?>
                                <tr>
                                    <td><?= htmlspecialchars($game['name']) ?></td>
                                    <td>R$ <?= number_format($game['bet_cost'], 2, ',', '.') ?></td>
                                    <td>
                                        <form method="POST" action="update_game_settings.php">
                                            <input type="hidden" name="game_name" value="<?= htmlspecialchars($game['name']) ?>">
                                            <input type="number" name="win_chance" value="<?= htmlspecialchars($game['win_chance_percent']) ?>" step="0.1" min="0" max="100" style="width: 80px;">
                                            %
                                            <button type="submit" class="submit-btn" style="width: auto; padding: 0.4rem 0.8rem;">Atualizar</button>
                                        </form>
                                    </td>
                                    <td>
                                        </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: var(--text-secondary);">Nenhum jogo encontrado.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card" style="margin-top: 2rem;">
            <h2>Sistema de Bônus</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Jogo</th>
                            <th>Faturamento Atual (R$)</th>
                            <th>Meta de Faturamento (R$)</th>
                            <th>Bônus a Pagar (R$)</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($bonus_systems)): ?>
                            <?php foreach ($bonus_systems as $bonus): ?>
                                <tr>
                                    <td><?= htmlspecialchars($bonus['game_name']) ?></td>
                                    <td>R$ <?= number_format($bonus['current_faturamento'], 2, ',', '.') ?></td>
                                    <td>R$ <?= number_format($bonus['faturamento_meta'], 2, ',', '.') ?></td>
                                    <td>R$ <?= number_format($bonus['bonus_amount'] - $bonus['current_bonus_paid'], 2, ',', '.') ?></td>
                                    <td>
                                        <span style="color: <?= $bonus['is_bonus_active'] ? 'var(--accent-green)' : 'var(--accent-red)' ?>;">
                                            <?= $bonus['is_bonus_active'] ? 'Ativo' : 'Inativo' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" action="toggle_bonus_status.php">
                                            <input type="hidden" name="game_name" value="<?= htmlspecialchars($bonus['game_name']) ?>">
                                            <button type="submit" class="submit-btn" style="width: auto; padding: 0.4rem 0.8rem; background-color: <?= $bonus['is_bonus_active'] ? 'var(--accent-red)' : 'var(--accent-green)' ?>;">
                                                <?= $bonus['is_bonus_active'] ? 'Desativar' : 'Ativar' ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--text-secondary);">Nenhum sistema de bônus configurado.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>