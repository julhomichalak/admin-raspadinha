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
    'primary'           => $_POST['primary'] ?? null,
    'background'        => $_POST['background'] ?? null,
    'foreground'        => $_POST['foreground'] ?? null,
    'border'            => $_POST['border'] ?? null,
    'nav-background'    => $_POST['nav-background'] ?? null,
    'user-balance-text' => $_POST['user-balance-text'] ?? null,
];

try {
    global $pdo;
    $pdo->beginTransaction();

    // Sintaxe do PostgreSQL para "UPSERT":
    // Se a 'nome_config' já existir, atualiza. Se não, insere.
    $sql = "INSERT INTO configuracoes_tema (nome_config, valor_config) VALUES (:nome, :valor)
            ON CONFLICT (nome_config)
            DO UPDATE SET valor_config = EXCLUDED.valor_config";

    $stmt = $pdo->prepare($sql);

    foreach ($cores_para_salvar as $nome => $valor) {
        // Valida se a cor é um código hexadecimal válido (simplificado)
        if ($valor && preg_match('/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/', $valor)) {
            $stmt->execute([':nome' => $nome, ':valor' => $valor]);
        }
    }

    $pdo->commit();
    $_SESSION['form_feedback'] = ['type' => 'success', 'message' => 'Cores atualizadas com sucesso!'];

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Para depuração: error_log($e->getMessage());
    $_SESSION['form_feedback'] = ['type' => 'error', 'message' => 'Erro ao salvar as cores.'];
}

header('Location: index.php?page=aparencia');
exit;