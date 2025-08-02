<?php
// public/admin/actions/manage_user.php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php?page=dashboard");
    exit();
}

global $pdo;

$action = $_POST['action'] ?? '';
$user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$redirect_to = $_POST['redirect_to'] ?? '../index.php?page=usuarios';

if (!$user_id) {
    header("Location: " . $redirect_to . "&status=error&message=ID de usuário inválido.");
    exit();
}

try {
    if ($action === 'delete_user') {
        // INÍCIO DA TRANSAÇÃO: Crucial para ações de exclusão complexas
        $pdo->beginTransaction();

        // 1. Opcional, mas recomendado: Excluir dependências (se não estiver configurado CASCADE DELETE no DB)
        // Se suas chaves estrangeiras já estiverem com ON DELETE CASCADE, as linhas relacionadas
        // em `transactions`, `historicplay`, `commission_transactions`, etc., serão excluídas automaticamente.
        // Se não tiver CASCADE, você precisará excluir manualmente aqui:
        // $pdo->prepare("DELETE FROM transactions WHERE user_id = ?")->execute([$user_id]);
        // $pdo->prepare("DELETE FROM historicplay WHERE user_id = ?")->execute([$user_id]);
        // $pdo->prepare("DELETE FROM commission_transactions WHERE user_id = ?")->execute([$user_id]);
        // ...outras tabelas relacionadas...

        // 2. Excluir o usuário
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);

        $pdo->commit(); // Confirma a transação
        header("Location: ../index.php?page=usuarios&status=success&message=Usuário excluído com sucesso.");
        exit();

    } elseif ($action === 'toggle_block_user') {
        $current_blocked_status = (bool)($_POST['current_status'] ?? false); // Pega o status atual do formulário
        $new_blocked_status = !$current_blocked_status; // Inverte o status

        $stmt = $pdo->prepare("UPDATE users SET is_blocked = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$new_blocked_status, $user_id]);

        $status_message = $new_blocked_status ? "bloqueado" : "desbloqueado";
        header("Location: " . $redirect_to . "&status=success&message=Usuário " . $status_message . " com sucesso.");
        exit();

    } else {
        header("Location: " . $redirect_to . "&status=error&message=Ação inválida.");
        exit();
    }

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack(); // Reverte a transação em caso de erro
    }
    error_log("Erro no manage_user.php: " . $e->getMessage());
    header("Location: " . $redirect_to . "&status=error&message=Erro no banco de dados: " . urlencode($e->getMessage()));
    exit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erro inesperado no manage_user.php: " . $e->getMessage());
    header("Location: " . $redirect_to . "&status=error&message=Erro inesperado: " . urlencode($e->getMessage()));
    exit();
}
?>