<?php
// public/manage_demo_account.php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

// Redireciona se a requisição não for POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /index.php?page=contasdemo");
    exit();
}

global $pdo;

// Captura e valida os dados do formulário
$user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';

if ($user_id === false || empty($action)) {
    $_SESSION['form_feedback'] = [
        'type' => 'error',
        'message' => 'Ação ou ID de usuário inválidos.'
    ];
    header("Location: /index.php?page=contasdemo");
    exit();
}

try {
    switch ($action) {
        case 'update_win_rate':
            $new_win_rate = filter_input(INPUT_POST, 'new_win_rate', FILTER_VALIDATE_FLOAT);
            if ($new_win_rate === false || $new_win_rate < 0 || $new_win_rate > 100) {
                $_SESSION['form_feedback'] = ['type' => 'error', 'message' => 'Taxa de ganho inválida.'];
                break;
            }
            $stmt = $pdo->prepare("UPDATE users SET demo_win_rate = ?, updated_at = NOW() WHERE id = ? AND is_demo = TRUE");
            $stmt->execute([$new_win_rate, $user_id]);
            $message = 'Taxa de ganho atualizada com sucesso.';
            break;

        case 'change_password':
            $new_password = $_POST['new_password'] ?? '';
            if (empty($new_password)) {
                $_SESSION['form_feedback'] = ['type' => 'error', 'message' => 'A nova senha não pode ser vazia.'];
                break;
            }
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ? AND is_demo = TRUE");
            $stmt->execute([$hashed_password, $user_id]);
            $message = 'Senha da conta demo alterada com sucesso.';
            break;

        case 'delete_account':
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND is_demo = TRUE");
            $stmt->execute([$user_id]);
            $message = 'Conta demo excluída com sucesso.';
            break;

        default:
            $_SESSION['form_feedback'] = ['type' => 'error', 'message' => 'Ação desconhecida.'];
            break;
    }

    if ($stmt->rowCount() > 0) {
        $_SESSION['form_feedback'] = ['type' => 'success', 'message' => $message];
    } else {
        $_SESSION['form_feedback'] = ['type' => 'error', 'message' => 'Nenhuma alteração foi realizada. Verifique se o ID está correto.'];
    }

} catch (PDOException $e) {
    error_log("Erro ao gerenciar conta demo: " . $e->getMessage());
    $_SESSION['form_feedback'] = ['type' => 'error', 'message' => 'Erro no banco de dados: ' . $e->getMessage()];
}

header("Location: /index.php?page=contasdemo");
exit();
?>