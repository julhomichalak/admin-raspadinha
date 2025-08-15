<?php
// public/toggle_bonus_status.php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /index.php?page=gerenciarjogos");
    exit();
}

global $pdo;

$game_name = $_POST['game_name'] ?? null;

if (empty($game_name)) {
    // A sessão já está ativa, então este session_start() é redundante.
    $_SESSION['form_feedback'] = ['type' => 'error', 'message' => 'Nome do jogo inválido.'];
    header("Location: /index.php?page=gerenciarjogos");
    exit();
}

try {
    $pdo->beginTransaction();

    // Busca o status atual do bônus, usando um alias para a coluna
    $stmt = $pdo->prepare("SELECT is_bonus_active FROM bonus_system WHERE game_name = ? FOR UPDATE");
    $stmt->execute([$game_name]);
    $current_status = $stmt->fetchColumn();

    // ✅ CORREÇÃO: Verifique se o resultado é NULL (nenhuma linha encontrada)
    if ($current_status === null) {
        throw new Exception("Sistema de bônus para '$game_name' não encontrado.");
    }

    // A PDO pode retornar o valor 'f' como uma string. Converta para booleano.
    $current_status = ($current_status === 't' || $current_status === true);

    $new_status = !$current_status;
    $status_text = $new_status ? 'ativado' : 'desativado';

    // Se o bônus está sendo ativado, zera o faturamento e o bônus já pago para começar um novo ciclo.
    if ($new_status) {
        $update_stmt = $pdo->prepare("UPDATE bonus_system SET is_bonus_active = ?, current_faturamento = 0.00, current_bonus_paid = 0.00 WHERE game_name = ?");
        $update_stmt->execute([$new_status, $game_name]);
    } else {
        $update_stmt = $pdo->prepare("UPDATE bonus_system SET is_bonus_active = ? WHERE game_name = ?");
        $update_stmt->execute([$new_status, $game_name]);
    }

    $pdo->commit();

    // A sessão já está ativa.
    $_SESSION['form_feedback'] = ['type' => 'success', 'message' => "Sistema de bônus para '$game_name' foi $status_text com sucesso."];
    header("Location: /index.php?page=gerenciarjogos");
    exit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    error_log("Erro ao alternar status do bônus: " . $e->getMessage());
    // A sessão já está ativa.
    $_SESSION['form_feedback'] = ['type' => 'error', 'message' => $e->getMessage() ?: 'Erro no banco de dados ao alternar o status do bônus.'];
    header("Location: /index.php?page=gerenciarjogos");
    exit();
}