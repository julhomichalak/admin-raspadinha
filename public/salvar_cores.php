<?php
// public/salvar_cores.php
require_once __DIR__ . '/../config/database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?page=aparencia');
    exit;
}

// Lista de cores que esperamos receber do formulário
$cores_para_salvar = [
    // Cores Gerais
    'general-primary'               => $_POST['general-primary'] ?? null,
    'general-background'            => $_POST['general-background'] ?? null,
    'general-foreground'            => $_POST['general-foreground'] ?? null,
    'general-border'                => $_POST['general-border'] ?? null,
    'header-background'     => $_POST['header-background'] ?? null,

    // Cores do Header
    'header-link-color'     => $_POST['header-link-color'] ?? null,
    'header-link-hover-bg'  => $_POST['header-link-hover-bg'] ?? null,
    'header-login-bg'       => $_POST['header-login-bg'] ?? null,
    'header-login-hover-bg' => $_POST['header-login-hover-bg'] ?? null,
    'header-register-bg'    => $_POST['header-register-bg'] ?? null,
    'header-bottom-nav-bg' => $_POST['header-bottom-nav-bg'] ?? null,

    // Cores dos Modais
    'modal-background'                 => $_POST['modal-background'] ?? null,
    'modal-border'             => $_POST['modal-border'] ?? null,
    'modal-input-bg'           => $_POST['modal-input-bg'] ?? null,
    'modal-input-border'       => $_POST['modal-input-border'] ?? null,
    'modal-input-color'        => $_POST['modal-input-color'] ?? null,
    'modal-input-focus-border' => $_POST['modal-input-focus-border'] ?? null,
    'modal-input-icon'         => $_POST['modal-input-icon'] ?? null,
    'modal-separator-color'    => $_POST['modal-separator-color'] ?? null,
    'modal-register-link-color'=> $_POST['modal-register-link-color'] ?? null,
    'modal-login-link-color'   => $_POST['modal-login-link-color'] ?? null,
    'modal-close-btn-color'    => $_POST['modal-close-btn-color'] ?? null,
    'modal-close-btn-hover-color' => $_POST['modal-close-btn-hover-color'] ?? null,
    'modal-success-color'      => $_POST['modal-success-color'] ?? null,
    'modal-error-color'        => $_POST['modal-error-color'] ?? null,
    'modal-gradient-primary'   => $_POST['modal-gradient-primary'] ?? null,
    'modal-gradient-secondary' => $_POST['modal-gradient-secondary'] ?? null,
];

try {
    global $pdo;
    $pdo->beginTransaction();

    $sql = "INSERT INTO configuracoes_tema (nome_config, valor_config) VALUES (:nome, :valor)
            ON CONFLICT (nome_config)
            DO UPDATE SET valor_config = EXCLUDED.valor_config";

    $stmt = $pdo->prepare($sql);

    foreach ($cores_para_salvar as $nome => $valor) {
        if ($valor !== null) {
            $stmt->execute([':nome' => $nome, ':valor' => $valor]);
        }
    }

    $pdo->commit();
    $_SESSION['form_feedback'] = ['type' => 'success', 'message' => 'Cores atualizadas com sucesso!'];

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['form_feedback'] = ['type' => 'error', 'message' => 'Erro ao salvar as cores.'];
}

$redirect_tab = $_POST['tab'] ?? 'geral';
header('Location: index.php?page=aparencia&tab=' . urlencode($redirect_tab));
exit;