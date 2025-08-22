<?php
// public/reset_faturamento.php
session_start();
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    $_SESSION['form_feedback'] = ['type' => 'error', 'message' => 'Acesso não autorizado.'];
    header("Location: /index.php?page=gerenciarjogos");
    exit;
}

if (!isset($_POST['game_name'])) {
    $_SESSION['form_feedback'] = ['type' => 'error', 'message' => 'Nome do jogo não especificado.'];
    header("Location: /index.php?page=gerenciarjogos");
    exit;
}

$game_name = $_POST['game_name'];

try {
    global $pdo;

    $sql = "UPDATE bonus_system SET current_faturamento = 0 WHERE game_name = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$game_name]);

    $_SESSION['form_feedback'] = ['type' => 'success', 'message' => "O faturamento do jogo '{$game_name}' foi zerado com sucesso."];
} catch (PDOException $e) {
    error_log("Erro ao zerar faturamento: " . $e->getMessage());
    $_SESSION['form_feedback'] = ['type' => 'error', 'message' => 'Erro no banco de dados.'];
}

header("Location: /index.php?page=gerenciarjogos");
exit;