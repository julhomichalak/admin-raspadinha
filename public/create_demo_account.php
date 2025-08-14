<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *'); // ✅ AJUSTE PARA O DOMÍNIO DO SEU PAINEL ADMIN
header('Access-Control-Allow-Headers: Content-Type, Authorization'); // Permitir cabeçalhos de autorização
header('Access-Control-Allow-Methods: POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

// =========================================================================
// ⚠️ SEGURANÇA: Este script deve ser protegido!
// Apenas administradores logados devem poder acessá-lo.
// Inclua aqui a sua lógica de verificação de sessão de admin.
// Exemplo:
// session_start();
// if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
//     http_response_code(403); // Forbidden
//     echo json_encode(['ok' => false, 'error' => 'Acesso não autorizado.']);
//     exit;
// }
// =========================================================================

require_once __DIR__ . '/../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);

$name     = trim($data['name']     ?? '');
$email    = strtolower(trim($data['email'] ?? ''));
$win_rate = filter_var($data['win_rate'], FILTER_VALIDATE_FLOAT); // Captura a % de ganho

// --- Validação ---
$validation_errors = [];
if (!$name) {
    $validation_errors['name'] = 'O campo Nome é obrigatório.';
}
if (!$email) {
    $validation_errors['email'] = 'O campo Email é obrigatório.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $validation_errors['email'] = 'Formato de email inválido.';
}
if ($win_rate === false || $win_rate < 0 || $win_rate > 100) {
    $validation_errors['win_rate'] = 'A porcentagem de ganho deve ser um número entre 0 e 100.';
}

if (!empty($validation_errors)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Falha na validação.', 'fields' => $validation_errors]);
    exit;
}

try {
    $pdo = db();

    // 1. Verificar se o email já existe
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        http_response_code(409); // Conflict
        echo json_encode(['ok' => false, 'error' => 'Email já cadastrado.', 'fields' => ['email' => 'Este email já está em uso.']]);
        exit;
    }

    // 2. Gerar uma senha aleatória para a conta demo
    // O admin passará essa senha para o usuário de teste.
    $password_plain = substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 10);
    $hash = password_hash($password_plain, PASSWORD_DEFAULT);

    // 3. Gerar um referral_code único (reaproveitando sua lógica)
    $new_user_referral_code = null;
    for ($i = 0; $i < 10; $i++) {
        $potential_code = substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyz"), 0, 6);
        $stmt_check_code = $pdo->prepare('SELECT id FROM users WHERE referral_code = ?');
        $stmt_check_code->execute([$potential_code]);
        if (!$stmt_check_code->fetch()) {
            $new_user_referral_code = $potential_code;
            break;
        }
    }
    if (is_null($new_user_referral_code)) {
        // Se falhar, usa um fallback para não travar o processo
        $new_user_referral_code = 'demo' . time();
    }

    // 4. Inserir o novo usuário DEMO no banco
    $stmt = $pdo->prepare('
        INSERT INTO users (name, email, password_hash, referral_code, is_demo, demo_win_rate)
        VALUES (?, ?, ?, ?, ?, ?)
    ');

    // Para `is_demo`, passamos TRUE. Para `demo_win_rate`, passamos a taxa recebida.
    $stmt->execute([$name, $email, $hash, $new_user_referral_code, true, $win_rate]);

    $user_id = $pdo->lastInsertId();

    // Responde com sucesso, incluindo a senha gerada para o admin
    echo json_encode([
        'ok'   => true,
        'message' => 'Conta demo criada com sucesso!',
        'user' => [
            'id'       => $user_id,
            'name'     => $name,
            'email'    => $email,
            'password' => $password_plain, // Retorna a senha em texto plano APENAS AQUI
            'is_demo'  => true,
            'win_rate' => $win_rate
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Erro no servidor', 'detail' => $e->getMessage()]);
}