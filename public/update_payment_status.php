<?php
// api/admin/update_payment_status.php
// Versão final que retorna JSON e NÃO redireciona.

declare(strict_types=1);

// Inicia a sessão e define o cabeçalho para a resposta JSON
session_start();
header('Content-Type: application/json; charset=utf-8');

// 1. Verificação de permissão de administrador
// Como o painel de admin é separado, verificamos apenas a flag de admin.
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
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

// 3. Inclui o banco de dados (usando o seu padrão db.php)
require_once __DIR__ . '/../config/database.php';

// 4. Pega e valida os dados de entrada
$input = json_decode(file_get_contents('php://input'), true);
$method_id = $input['method_id'] ?? null;
$is_active = $input['is_active'] ?? null;

if (!is_numeric($method_id) || !is_bool($is_active)) {
    http_response_code(400); // Bad Request
    echo json_encode(['ok' => false, 'error' => 'Dados inválidos ou ausentes.']);
    exit;
}

try {
    $pdo = db();

    // 5. Atualiza o banco de dados
    $stmt = $pdo->prepare("UPDATE payment_methods SET is_active = ? WHERE id = ?");
    $stmt->execute([$is_active, (int)$method_id]);

    // 6. Retorna uma resposta de sucesso ou aviso em JSON
    if ($stmt->rowCount() > 0) {
        echo json_encode(['ok' => true, 'message' => 'Status atualizado com sucesso.']);
    } else {
        echo json_encode(['ok' => true, 'message' => 'Nenhuma alteração necessária (o status já era o mesmo).']);
    }
} catch (Exception $e) {
    error_log("Erro em update_payment_status.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Erro interno do servidor.']);
}