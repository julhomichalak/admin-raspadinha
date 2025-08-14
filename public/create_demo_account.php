<?php
// Inicia a sessão para podermos passar mensagens de feedback para a página de origem.
session_start();

// Inclui os mesmos arquivos de verificação de autenticação e conexão com o banco.
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/database.php';

// 1. Garante que a requisição seja do tipo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /index.php?page=dashboard");
    exit();
}

// 2. Garante que o objeto PDO esteja disponível globalmente
global $pdo;

// 3. Captura e valida os dados do formulário via $_POST
$name = trim($_POST['name'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$win_rate = filter_var($_POST['win_rate'] ?? '', FILTER_VALIDATE_FLOAT);

// URL de redirecionamento em caso de erro ou sucesso
$redirect_to = '/index.php?page=contas_demo';

// Validação dos campos
if (empty($name) || !filter_var($email, FILTER_VALIDATE_EMAIL) || $win_rate === false || $win_rate < 0 || $win_rate > 100) {
    // Guarda uma mensagem de erro na sessão para ser exibida na página
    $_SESSION['form_feedback'] = ['type' => 'error', 'message' => 'Por favor, preencha todos os campos corretamente.'];
    header("Location: " . $redirect_to);
    exit();
}

try {
    // 4. Lógica de criação da conta (adaptada do script anterior)

    // Verificar se o email já existe
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $_SESSION['form_feedback'] = ['type' => 'error', 'message' => 'Este email já está cadastrado.'];
        header("Location: " . $redirect_to);
        exit();
    }

    // Gerar senha aleatória
    $password_plain = substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 10);
    $hash = password_hash($password_plain, PASSWORD_DEFAULT);

    // Gerar referral_code
    $new_user_referral_code = 'demo' . time(); // Lógica simplificada para o exemplo

    // Inserir o novo usuário DEMO no banco
    $stmt = $pdo->prepare('
        INSERT INTO users (name, email, password_hash, referral_code, is_demo, demo_win_rate)
        VALUES (:name, :email, :password_hash, :referral_code, :is_demo, :demo_win_rate)
    ');

    $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':password_hash' => $hash,
        ':referral_code' => $new_user_referral_code,
        ':is_demo' => true,
        ':demo_win_rate' => $win_rate
    ]);

    // 5. Redireciona com sucesso, passando os dados da conta criada via sessão
    $_SESSION['form_feedback'] = [
        'type' => 'success',
        'message' => 'Conta demo criada com sucesso!',
        'account_details' => [
            'email' => $email,
            'password' => $password_plain,
            'win_rate' => $win_rate
        ]
    ];
    header("Location: " . $redirect_to);
    exit();

} catch (PDOException $e) {
    error_log("Erro ao criar conta demo: " . $e->getMessage()); // Registra o erro real no log do servidor
    $_SESSION['form_feedback'] = ['type' => 'error', 'message' => 'Ocorreu um erro no banco de dados. Tente novamente.'];
    header("Location: " . $redirect_to);
    exit();
}
?>