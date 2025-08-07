<?php
// public/admin/actions/update_payment_status.php
// Script para ativar/desativar métodos de pagamento, no padrão do seu admin.

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php?page=dashboard");
    exit();
}

global $pdo;

// Pega os dados enviados pelo formulário via $_POST
$method_id = filter_input(INPUT_POST, 'method_id', FILTER_VALIDATE_INT);
$is_active_str = $_POST['is_active'] ?? null; // Virá como 'true' ou 'false'
$redirect_to = $_POST['redirect_to'] ?? '../index.php?page=dashboard';

// Validação dos dados
if (!$method_id || !in_array($is_active_str, ['true', 'false'])) {
    header("Location: " . $redirect_to . "&status=error&message=" . urlencode("Dados inválidos fornecidos."));
    exit();
}

// Converte a string 'true'/'false' para um booleano (1/0) para o banco de dados
$is_active_bool = ($is_active_str === 'true');

try {
    $stmt = $pdo->prepare("UPDATE payment_methods SET is_active = ? WHERE id = ?");
    $stmt->execute([$is_active_bool, $method_id]);

    // Redireciona com mensagem de sucesso
    header("Location: " . $redirect_to . "&status=success&message=" . urlencode("Status do método de pagamento atualizado."));
    exit();

} catch (PDOException $e) {
    error_log("Erro em update_payment_status.php: " . $e->getMessage());
    // Redireciona com mensagem de erro
    header("Location: " . $redirect_to . "&status=error&message=" . urlencode("Erro de banco de dados ao atualizar."));
    exit();
}