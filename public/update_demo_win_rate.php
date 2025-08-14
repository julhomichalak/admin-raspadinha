<?php
// public/update_demo_win_rate.php

// Inclui os arquivos de verificação de autenticação e conexão com o banco de dados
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
$new_win_rate = filter_input(INPUT_POST, 'new_win_rate', FILTER_VALIDATE_FLOAT);

// Verifica se os dados são válidos
if ($user_id === false || $new_win_rate === false || $new_win_rate < 0 || $new_win_rate > 100) {
    session_start();
    $_SESSION['form_feedback'] = [
        'type' => 'error',
        'message' => 'Dados de atualização inválidos. Verifique o ID do usuário e a taxa de ganho.'
    ];
    header("Location: /index.php?page=contasdemo");
    exit();
}

try {
    // Prepara a consulta SQL para atualizar a taxa de ganho
    // A condição 'is_demo = TRUE' garante que apenas contas demo possam ser atualizadas por este script
    $stmt = $pdo->prepare("UPDATE users SET demo_win_rate = ?, updated_at = NOW() WHERE id = ? AND is_demo = TRUE");

    // Executa a consulta com os novos valores
    $stmt->execute([$new_win_rate, $user_id]);

    // Verifica se alguma linha foi afetada para saber se a atualização foi bem-sucedida
    if ($stmt->rowCount() > 0) {
        session_start();
        $_SESSION['form_feedback'] = [
            'type' => 'success',
            'message' => 'Taxa de ganho da conta demo atualizada com sucesso.'
        ];
    } else {
        // Se nenhuma linha foi afetada, pode ser que o usuário não exista, não seja uma conta demo,
        // ou a taxa de ganho já tinha o mesmo valor.
        session_start();
        $_SESSION['form_feedback'] = [
            'type' => 'error',
            'message' => 'Nenhuma conta demo encontrada com o ID fornecido, ou a taxa de ganho não foi alterada.'
        ];
    }

    // Redireciona de volta para a página de gerenciamento de contas demo
    header("Location: /index.php?page=contasdemo");
    exit();

} catch (PDOException $e) {
    // Em caso de erro no banco de dados, registra o erro e exibe uma mensagem genérica
    error_log("Erro ao atualizar taxa de ganho da conta demo: " . $e->getMessage());
    session_start();
    $_SESSION['form_feedback'] = [
        'type' => 'error',
        'message' => 'Erro no banco de dados ao tentar atualizar a taxa de ganho.'
    ];
    header("Location: /index.php?page=contasdemo");
    exit();
}

?>