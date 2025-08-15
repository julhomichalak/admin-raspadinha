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
    $_SESSION['form_feedback'] = ['type' => 'error', 'message' => 'Nome do jogo inválido.'];
    header("Location: /index.php?page=gerenciarjogos");
    exit();
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT is_bonus_active FROM bonus_system WHERE game_name = ? FOR UPDATE");
    $stmt->execute([$game_name]);
    $current_status = $stmt->fetchColumn();

    if ($current_status === null) {
        throw new Exception("Sistema de bônus para '$game_name' não encontrado.");
    }

    // A PDO pode retornar o valor 'f' como uma string. Converta para booleano.
    $current_status = ($current_status === 't' || $current_status === true);

    $new_status = !$current_status;
    $status_text = $new_status ? 'ativado' : 'desativado';

    // ✅ CORREÇÃO: Converte o valor booleano para a string 't' ou 'f' antes de passar para a consulta.
    $new_status_db = $new_status ? 't' : 'f';

    if ($new_status) {
        // Quando ativa, zera o faturamento e o bônus pago
        $update_stmt = $pdo->prepare("UPDATE bonus_system SET is_bonus_active = ?, current_faturamento = 0.00, current_bonus_paid = 0.00 WHERE game_name = ?");
        $update_stmt->execute([$new_status_db, $game_name]);
    } else {
        // Quando desativa, apenas atualiza o status
        $update_stmt = $pdo->prepare("UPDATE bonus_system SET is_bonus_active = ? WHERE game_name = ?");
        $update_stmt->execute([$new_status_db, $game_name]);
    }

    $pdo->commit();

    $_SESSION['form_feedback'] = ['type' => 'success', 'message' => "Sistema de bônus para '$game_name' foi $status_text com sucesso."];
    header("Location: /index.php?page=gerenciarjogos");
    exit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    error_log("Erro ao alternar status do bônus: " . $e->getMessage());
    $_SESSION['form_feedback'] = ['type' => 'error', 'message' => $e->getMessage() ?: 'Erro no banco de dados ao alternar o status do bônus.'];
    header("Location: /index.php?page=gerenciarjogos");
    exit();
}