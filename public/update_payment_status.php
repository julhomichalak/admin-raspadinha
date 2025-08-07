<?php
// api/admin/update_payment_status.php
// Endpoint exclusivo para administradores atualizarem o status de um método de pagamento.

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
session_start();

// 1. VERIFICAÇÃO DE PERMISSÃO DE ADMINISTRADOR (MUITO IMPORTANTE!)
// Garante que apenas administradores possam usar esta API.
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    http_response_code(403); // Forbidden
    echo json_encode(['ok' => false, 'error' => 'Acesso negado. Apenas administradores.']);
    exit;
}

// 2. Garante que o método da requisição seja POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['ok' => false, 'error' => 'Método não permitido.']);
    exit;
}

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

// 4. Pega os dados enviados no corpo da requisição
$input = json_decode(file_get_contents('php://input'), true);

$method_id = $input['method_id'] ?? null;
$is_active = $input['is_active'] ?? null;

// 5. Validação dos dados recebidos
if (!is_numeric($method_id) || !is_bool($is_active)) {
    http_response_code(400); // Bad Request
    echo json_encode(['ok' => false, 'error' => 'Dados inválidos ou ausentes. É esperado "method_id" (número) e "is_active" (true/false).']);
    exit;
}

try {
    $pdo = db();

    // 6. Atualiza o banco de dados
    $stmt = $pdo->prepare("UPDATE payment_methods SET is_active = ? WHERE id = ?");
    $stmt->execute([$is_active, (int)$method_id]);

    // 7. Retorna uma resposta de sucesso ou falha
    if ($stmt->rowCount() > 0) {
        http_response_code(200);
        echo json_encode(['ok' => true, 'message' => 'Status do método de pagamento atualizado com sucesso.']);
    } else {
        http_response_code(404); // Not Found
        echo json_encode(['ok' => false, 'error' => 'Método de pagamento não encontrado ou o status já era o mesmo.']);
    }
} catch (Exception $e) {
    error_log("Erro em update_payment_status.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Erro interno do servidor ao atualizar o status.']);
}