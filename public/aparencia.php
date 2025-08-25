<?php
// public/aparencia.php
require_once __DIR__ . '/../config/database.php';

// Define a página atual para o menu lateral
$page = 'aparencia';

// Busca as configurações de tema atuais do banco de dados
try {
    $stmt = $pdo->query("SELECT nome_config, valor_config FROM configuracoes_tema");
    // PDO::FETCH_KEY_PAIR cria um array associativo ('nome_config' => 'valor_config')
    $cores_atuais = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Exception $e) {
    // Em caso de erro, define um array vazio para não quebrar o formulário
    $cores_atuais = [];
    // Você pode querer logar o erro $e->getMessage()
}

// Pega a mensagem de feedback da sessão, se houver
$feedback = $_SESSION['form_feedback'] ?? null;
unset($_SESSION['form_feedback']);
?>

<div class="page-header">
    <h1>Gerenciar Aparência</h1>
    <p class="text-secondary">Personalize as cores principais do seu site.</p>
</div>

<?php if ($feedback): ?>
    <div class="feedback-box <?= htmlspecialchars($feedback['type']) ?>">
        <strong><?= htmlspecialchars($feedback['message']) ?></strong>
    </div>
<?php endif; ?>

<div class="card">
    <h2>Cores do Tema</h2>
    <form action="salvar_cores.php" method="POST">
        <div class="form-group">
            <label for="primary">Cor Primária (Destaques, botões e links)</label>
            <input type="color" id="primary" name="primary" value="<?= htmlspecialchars($cores_atuais['primary'] ?? '#28e504') ?>">
        </div>

        <div class="form-group">
            <label for="background">Cor de Fundo Principal</label>
            <input type="color" id="background" name="background" value="<?= htmlspecialchars($cores_atuais['background'] ?? '#111111') ?>">
        </div>

        <div class="form-group">
            <label for="foreground">Cor do Texto Principal</label>
            <input type="color" id="foreground" name="foreground" value="<?= htmlspecialchars($cores_atuais['foreground'] ?? '#e0e0e0') ?>">
        </div>

        <div class="form-group">
            <label for="border">Cor das Bordas e Separadores</label>
            <input type="color" id="border" name="border" value="<?= htmlspecialchars($cores_atuais['border'] ?? '#27272a') ?>">
        </div>

        <button type="submit" class="submit-btn" style="width: auto; padding: 0.8rem 1.5rem;">Salvar Alterações</button>
    </form>
</div>