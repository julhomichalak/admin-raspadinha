<?php
// public/admin/actions/update_payment_status.php
// Script para ativar/desativar métodos de pagamento, seguindo o padrão do seu admin.

// 1. Inclui os arquivos de autenticação e banco de dados, como nos seus outros scripts.
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

// Garante que o método da requisição seja POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php?page=dashboard");
    exit();
}

global $pdo;

// 2. Pega os dados via $_POST, como no seu script de perfil.
$method_id = filter_input(INPUT_POST, 'method_id', FILTER_VALIDATE_INT);
$is_active_str = $_POST['is_active'] ?? null; // Virá como 'true' ou 'false' do JavaScript
$redirect_to = $_POST['redirect_to'] ?? '../index.php?page=dashboard';

// Validação dos dados
if (!$method_id || !in_array($is_active_str, ['true', 'false'])) {
    header("Location: " . $redirect_to . "&status=error&message=" . urlencode("Dados inválidos fornecidos."));
    exit();
}

// Converte a string 'true'/'false' para um booleano real para o banco de dados
$is_active = ($is_active_str === 'true');

try {
    // Atualiza o banco de dados
    $stmt = $pdo->prepare("UPDATE payment_methods SET is_active = ? WHERE id = ?");
    $stmt->execute([$is_active, $method_id]);

    // 3. Redireciona com mensagem de sucesso ou aviso, como no seu padrão.
    if ($stmt->rowCount() > 0) {
        header("Location: " . $redirect_to . "&status=success&message=" . urlencode("Status do método de pagamento atualizado com sucesso."));
    } else {
        header("Location: " . $redirect_to . "&status=warning&message=" . urlencode("Nenhuma alteração foi feita (status já era o mesmo)."));
    }
    exit();

} catch (PDOException $e) {
    error_log("Erro em update_payment_status.php: " . $e->getMessage());
    header("Location: " . $redirect_to . "&status=error&message=" . urlencode("Erro de banco de dados ao atualizar."));
    exit();
}