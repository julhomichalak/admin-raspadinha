<?php
// api/admin/update_payment_status.php
// Versão com validação de booleano à prova de falhas.

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

// 1. Verificação de permissão de administrador (usando seu padrão)
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

// Garante que o método da requisição seja POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método não permitido.']);
    exit;
}

global $pdo;

// Pega os dados JSON que o JavaScript do dashboard envia
$input = json_decode(file_get_contents('php://input'), true);
$method_id = $input['method_id'] ?? null;
$is_active = $input['is_active'] ?? null; // O valor vem do JS como um booleano (true/false)

// ### CORREÇÃO APLICADA AQUI ###
// A nova validação é mais estrita: ela garante que 'is_active' não seja
// apenas algo que *parece* um booleano, mas que seja EXATAMENTE true ou false.
if (!is_numeric($method_id) || ($is_active !== true && $is_active !== false)) {
    http_response_code(400); // Bad Request
    // Log detalhado para depuração
    error_log("Dados inválidos recebidos em update_payment_status.php. method_id: " . print_r($method_id, true) . ", is_active: " . print_r($is_active, true));
    echo json_encode(['ok' => false, 'error' => 'Dados inválidos ou ausentes. O status deve ser um valor booleano (true/false).']);
    exit;
}

try {
    // Agora temos certeza que $is_active é um booleano válido.
    $stmt = $pdo->prepare("UPDATE payment_methods SET is_active = ? WHERE id = ?");
    $stmt->execute([$is_active, (int)$method_id]);

    if ($stmt->rowCount() > 0) {
        http_response_code(200);
        echo json_encode(['ok' => true, 'message' => 'Status do método de pagamento atualizado com sucesso.']);
    } else {
        http_response_code(200); // Não é um erro se nada mudou, então retornamos 200 OK.
        echo json_encode(['ok' => true, 'message' => 'Nenhuma alteração necessária (o status já era o mesmo).']);
    }
} catch (Exception $e) {
    error_log("Erro em update_payment_status.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Erro interno do servidor ao atualizar o status.']);
}