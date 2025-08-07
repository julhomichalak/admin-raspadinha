<?php
// api/admin/update_payment_status.php
// RECONSTRUÍDO PARA SEGUIR 100% O PADRÃO DO SEU ADMIN

declare(strict_types=1);

// 1. USA EXATAMENTE OS SEUS INCLUDES PARA AUTENTICAÇÃO E BANCO DE DADOS
// O seu auth_check.php cuidará da verificação de admin.
// O caminho assume que este arquivo está em 'public/api/admin/' e os includes em 'public/includes/'
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

// Define que a resposta será JSON. Isto é essencial para o JavaScript do dashboard funcionar.
header('Content-Type: application/json; charset=utf-8');

// Garante que a requisição seja POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método não permitido.']);
    exit;
}

// 2. USA A VARIÁVEL GLOBAL $pdo, como nos seus exemplos.
global $pdo;

// Pega os dados JSON que o JavaScript do dashboard envia
$input = json_decode(file_get_contents('php://input'), true);
$method_id = $input['method_id'] ?? null;
$is_active = $input['is_active'] ?? null;

// Validação dos dados
if (!is_numeric($method_id) || !is_bool($is_active)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Dados inválidos ou ausentes.']);
    exit;
}

try {
    // Atualiza o banco de dados
    $stmt = $pdo->prepare("UPDATE payment_methods SET is_active = ? WHERE id = ?");
    $stmt->execute([$is_active, (int)$method_id]);

    // Retorna uma resposta de sucesso ou aviso em JSON
    if ($stmt->rowCount() > 0) {
        echo json_encode(['ok' => true, 'message' => 'Status atualizado com sucesso.']);
    } else {
        // Se nenhuma linha foi afetada, pode ser que o status já era o mesmo. Isso não é um erro.
        echo json_encode(['ok' => true, 'message' => 'Nenhuma alteração necessária.']);
    }

} catch (Exception $e) {
    error_log("Erro em update_payment_status.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Erro interno do servidor ao tentar atualizar o status.']);
}