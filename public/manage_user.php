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
    header("Location: " . $redirect_to . "&status=error&message=" . urlencode("ID de usuário inválido."));
    exit();
}

try {
    if ($action === 'delete_user') {
        $pdo->beginTransaction();

        // Se suas chaves estrangeiras já estiverem com ON DELETE CASCADE,
        // as linhas relacionadas serão excluídas automaticamente.
        // Caso contrário, descomente e adapte as linhas abaixo:
        // $pdo->prepare("DELETE FROM transactions WHERE user_id = ?")->execute([$user_id]);
        // $pdo->prepare("DELETE FROM historicplay WHERE user_id = ?")->execute([$user_id]);
        // $pdo->prepare("DELETE FROM commission_transactions WHERE user_id = ?")->execute([$user_id]);
        // ...outras tabelas relacionadas...

        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);

        $pdo->commit();
        header("Location: ../index.php?page=usuarios&status=success&message=" . urlencode("Usuário excluído com sucesso."));
        exit();

    } elseif ($action === 'toggle_block_user') {
        // Pega o status atual enviado pelo formulário (string 'true' ou 'false')
        $current_status_string = $_POST['current_status'] ?? 'false';
        // Converte para booleano: 'true' (string) vira true, 'false' (string) vira false
        $current_blocked_status = ($current_status_string === 'true'); 
        
        // Inverte o status
        $new_blocked_status = !$current_blocked_status;

        // *** A CORREÇÃO PRINCIPAL ESTÁ AQUI: Convertendo para um tipo que o PDO/PostgreSQL entenda para BOOLEAN ***
        // Para PostgreSQL, é comum que o PDO envie booleano como 1/0 ou t/f.
        // De forma explícita, podemos enviar 0 ou 1:
        $value_for_db = $new_blocked_status ? 1 : 0; // Converte true para 1, false para 0

        $stmt = $pdo->prepare("UPDATE users SET is_blocked = ? WHERE id = ?");
        $stmt->execute([$value_for_db, $user_id]); // Passando 0 ou 1

        $status_message = $new_blocked_status ? "bloqueado" : "desbloqueado";
        header("Location: " . $redirect_to . "&status=success&message=" . urlencode("Usuário " . $status_message . " com sucesso."));
        exit();

    } else {
        header("Location: " . $redirect_to . "&status=error&message=" . urlencode("Ação inválida."));
        exit();
    }

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erro no manage_user.php: " . $e->getMessage());
    header("Location: " . $redirect_to . "&status=error&message=" . urlencode("Erro no banco de dados: " . $e->getMessage()));
    exit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erro inesperado no manage_user.php: " . $e->getMessage());
    header("Location: " . $redirect_to . "&status=error&message=" . urlencode("Erro inesperado: " . $e->getMessage()));
    exit();
}
?>