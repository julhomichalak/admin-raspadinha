<?php
// api/admin/update_payment_status.php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método não permitido.']);
    exit;
}

global $pdo;

$raw_input = file_get_contents('php://input');

// Log de depuração (manter por enquanto para monitorar)
error_log("RAW INPUT BODY em update_payment_status.php: " . $raw_input);

$input = json_decode($raw_input, true);

$method_id = $input['method_id'] ?? null;
$is_active_raw = $input['is_active'] ?? null;

if (!is_numeric($method_id)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'ID do método inválido.']);
    exit;
}

// ### A CORREÇÃO ESTÁ AQUI ###
// Converte o valor para um booleano de forma segura.
$is_active_bool = false;
if ($is_active_raw === true || $is_active_raw === 1 || $is_active_raw === '1' || strtolower((string)$is_active_raw) === 'true') {
    $is_active_bool = true;
}
// ### FIM DA CORREÇÃO ###

try {
    $stmt = $pdo->prepare("UPDATE payment_methods SET is_active = ? WHERE id = ?");
    $stmt->execute([$is_active_bool, (int)$method_id]);

    if ($stmt->rowCount() > 0) {
        http_response_code(200);
        echo json_encode(['ok' => true, 'message' => 'Status atualizado com sucesso.']);
    } else {
        http_response_code(200);
        echo json_encode(['ok' => true, 'message' => 'Nenhuma alteração necessária.']);
    }

} catch (Exception $e) {
    error_log("Erro em update_payment_status.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Erro interno do servidor.']);
}