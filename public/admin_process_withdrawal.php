<?php
// public/admin_process_withdrawal.php
// API para o administrador processar (aprovar/rejeitar) solicitações de saque

// Inicia a sessão (se já não estiver iniciada globalmente)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Verifica se é um admin logado (pode ser um auth_check.php mais específico para admin)
// Assumindo que $_SESSION['admin_user'] ou similar indica um admin.
if (!isset($_SESSION['admin_user'])) {
    http_response_code(403); // Forbidden
    echo json_encode(['success' => false, 'message' => 'Acesso não autorizado. Somente administradores.']);
    exit;
}

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Considere restringir em produção
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

date_default_timezone_set('America/Sao_Paulo');

$response = ['success' => false, 'message' => 'Erro desconhecido.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    $withdrawal_id = filter_var($data['withdrawal_id'] ?? null, FILTER_VALIDATE_INT);
    $user_id = filter_var($data['user_id'] ?? null, FILTER_VALIDATE_INT); // ID do usuário do saque
    $amount = filter_var($data['amount'] ?? null, FILTER_VALIDATE_FLOAT); // Valor do saque
    $action = filter_var($data['action'] ?? '', FILTER_SANITIZE_STRING); // 'approve_withdrawal' ou 'reject_withdrawal'
    $rejection_reason = filter_var($data['rejection_reason'] ?? null, FILTER_SANITIZE_STRING);

    if (!$withdrawal_id || !$user_id || $amount === false || !in_array($action, ['approve_withdrawal', 'reject_withdrawal'])) {
        $response['message'] = 'Dados inválidos para processar o saque.';
        echo json_encode($response);
        exit;
    }

    $pdo = db(); // Obtém o objeto PDO

    try {
        $pdo->beginTransaction();

        // Verificar o status atual do saque para evitar processamento duplicado
        $current_withdrawal_stmt = $pdo->prepare("SELECT status FROM withdrawals WHERE id = ?");
        $current_withdrawal_stmt->execute([$withdrawal_id]);
        $current_status = $current_withdrawal_stmt->fetchColumn();

        if ($current_status !== 'PENDING') {
            $pdo->rollBack();
            $response['message'] = "Saque ID {$withdrawal_id} já foi processado (Status atual: {$current_status}).";
            echo json_encode($response);
            exit;
        }

        if ($action === 'approve_withdrawal') {
            // Atualizar status na tabela 'withdrawals'
            $update_withdrawal_stmt = $pdo->prepare("UPDATE withdrawals SET status = 'APPROVED', processed_at = NOW() WHERE id = ?");
            $update_withdrawal_stmt->execute([$withdrawal_id]);

            // Atualizar status na tabela 'transactions'
            $update_transaction_stmt = $pdo->prepare("UPDATE transactions SET status = 'APPROVED', updated_at = NOW() WHERE user_id = ? AND withdrawal_id = ?");
            $update_transaction_stmt->execute([$user_id, $withdrawal_id]);

            // **OPCIONAL:** Atualizar 'total_withdrawn' do usuário.
            // Se o 'total_withdrawn' já é atualizado automaticamente por triggers ou outro processo, ignore.
            // Caso contrário, você pode precisar fazer:
            /*
            $update_user_total_withdrawn = $pdo->prepare("UPDATE users SET total_withdrawn = total_withdrawn + ? WHERE id = ?");
            $update_user_total_withdrawn->execute([$amount, $user_id]);
            */

            $response['success'] = true;
            $response['message'] = "Saque ID {$withdrawal_id} aprovado com sucesso.";

        } elseif ($action === 'reject_withdrawal') {
            if (empty($rejection_reason)) {
                $pdo->rollBack();
                $response['message'] = 'Motivo da rejeição é obrigatório.';
                echo json_encode($response);
                exit;
            }

            // Atualizar status na tabela 'withdrawals' e adicionar motivo
            $update_withdrawal_stmt = $pdo->prepare("UPDATE withdrawals SET status = 'REJECTED', processed_at = NOW(), rejection_reason = ? WHERE id = ?");
            $update_withdrawal_stmt->execute([$rejection_reason, $withdrawal_id]);

            // Atualizar status na tabela 'transactions'
            $update_transaction_stmt = $pdo->prepare("UPDATE transactions SET status = 'REJECTED', updated_at = NOW(), description = description || ' (Motivo da Rejeição: ' || ? || ')' WHERE user_id = ? AND withdrawal_id = ?");
            $update_transaction_stmt->execute([$rejection_reason, $user_id, $withdrawal_id]);

            // Estornar o valor para o saldo do usuário
            $revert_balance_stmt = $pdo->prepare("UPDATE users SET saldo = saldo + ?, updated_at = NOW() WHERE id = ?");
            $revert_balance_stmt->execute([$amount, $user_id]);

            $response['success'] = true;
            $response['message'] = "Saque ID {$withdrawal_id} rejeitado com sucesso. Valor estornado.";
        }

        $pdo->commit();

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("Erro ao processar saque admin (ID: {$withdrawal_id}, Ação: {$action}): " . $e->getMessage());
        $response['message'] = 'Erro interno do servidor ao processar o saque.';
    }
} else {
    http_response_code(405);
    $response['message'] = 'Método não permitido.';
}

echo json_encode($response);