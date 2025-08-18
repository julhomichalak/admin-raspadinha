<?php
// public/toggle_payment_method.php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

// Redireciona se a requisição não for POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /index.php?page=gerenciarpagamentos");
    exit();
}

global $pdo;

// Captura e valida os dados
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$is_active_string = $_POST['is_active'] ?? '';

// Converte a string 'true' ou 'false' para um booleano de forma segura.
// filter_var é mais robusto para garantir que o valor seja um booleano válido.
$is_active = filter_var($is_active_string, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

// Se o filtro retornar null, significa que o valor não é 'true' ou 'false'.
// Neste caso, ele é inválido e deve ser tratado como um erro.
if ($id === false || $is_active === null) {
    $_SESSION['form_feedback'] = ['type' => 'error', 'message' => 'ID ou status de método de pagamento inválido.'];
    header("Location: /index.php?page=gerenciarpagamentos");
    exit();
}

try {
    // Prepara a consulta para atualizar o status
    $stmt = $pdo->prepare("UPDATE payment_methods SET is_active = ? WHERE id = ?");
    $stmt->execute([$is_active, $id]);

    if ($stmt->rowCount() > 0) {
        $status_text = $is_active ? 'ativado' : 'desativado';
        $_SESSION['form_feedback'] = ['type' => 'success', 'message' => "Método de pagamento {$status_text} com sucesso."];
    } else {
        $_SESSION['form_feedback'] = ['type' => 'error', 'message' => 'Nenhuma alteração foi realizada.'];
    }

} catch (PDOException $e) {
    error_log("Erro ao alterar status de pagamento: " . $e->getMessage());
    $_SESSION['form_feedback'] = ['type' => 'error', 'message' => 'Erro no banco de dados ao tentar atualizar o status.'];
}

// Redireciona de volta para a página de gerenciamento
header("Location: /index.php?page=gerenciarpagamentos");
exit();