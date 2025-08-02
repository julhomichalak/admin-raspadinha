<?php
// public/admin/actions/update_user_profile.php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php?page=dashboard");
    exit();
}

global $pdo;

$user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
$redirect_to = $_POST['redirect_to'] ?? '../index.php?page=usuarios'; // Redireciona para a página de detalhes ou para a lista

if (!$user_id) {
    header("Location: " . $redirect_to . "&status=error&message=" . urlencode("ID de usuário inválido para atualização."));
    exit();
}

try {
    $update_fields = [];
    $update_values = [];

    // Validar e adicionar campos para atualização
    if (isset($_POST['name'])) {
        $name = trim($_POST['name']);
        if (!empty($name)) {
            $update_fields[] = 'name = ?';
            $update_values[] = $name;
        } else {
            // Se o nome for obrigatório e veio vazio, tratar erro
            header("Location: " . $redirect_to . "&status=error&message=" . urlencode("Nome não pode ser vazio."));
            exit();
        }
    }

    if (isset($_POST['email'])) {
        $email = strtolower(trim($_POST['email']));
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $update_fields[] = 'email = ?';
            $update_values[] = $email;
        } else {
            header("Location: " . $redirect_to . "&status=error&message=" . urlencode("Email inválido."));
            exit();
        }
    }

    if (isset($_POST['phone'])) {
        $phone = trim($_POST['phone']);
        // Adicione validação de telefone mais robusta se necessário
        $update_fields[] = 'phone = ?';
        $update_values[] = empty($phone) ? null : $phone; // Salva como NULL se vazio
    }

    if (isset($_POST['document'])) {
        $document = trim($_POST['document']);
        // Adicione validação de CPF/Documento mais robusta se necessário
        $update_fields[] = 'document = ?';
        $update_values[] = empty($document) ? null : $document; // Salva como NULL se vazio
    }

    if (isset($_POST['xp'])) {
        $xp = filter_input(INPUT_POST, 'xp', FILTER_VALIDATE_INT);
        if ($xp !== false && $xp >= 0) {
            $update_fields[] = 'xp = ?';
            $update_values[] = $xp;
        } else {
            header("Location: " . $redirect_to . "&status=error&message=" . urlencode("XP inválido."));
            exit();
        }
    }

    if (isset($_POST['level_id'])) {
        $level_id = filter_input(INPUT_POST, 'level_id', FILTER_VALIDATE_INT);
        // Opcional: validar se level_id existe na tabela referral_levels
        if ($level_id !== false && $level_id > 0) { // Assumindo IDs de nível > 0
            $update_fields[] = 'level_id = ?';
            $update_values[] = $level_id;
        } else {
            header("Location: " . $redirect_to . "&status=error&message=" . urlencode("ID de nível inválido."));
            exit();
        }
    }

    if (empty($update_fields)) {
        header("Location: " . $redirect_to . "&status=error&message=" . urlencode("Nenhum campo para atualizar."));
        exit();
    }

    // Adiciona updated_at
    $update_fields[] = 'updated_at = NOW()';

    $sql = "UPDATE users SET " . implode(', ', $update_fields) . " WHERE id = ?";
    $update_values[] = $user_id;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($update_values);

    header("Location: " . $redirect_to . "&status=success&message=" . urlencode("Perfil do usuário atualizado com sucesso."));
    exit();

} catch (PDOException $e) {
    // Erro comum: Email duplicado (PostgreSQL SQLSTATE 23505 para UNIQUE violation)
    if ($e->getCode() === '23505') {
        $error_message = "Erro: Este email já está em uso por outro usuário.";
    } else {
        $error_message = "Erro no banco de dados: " . $e->getMessage();
    }
    error_log("Erro ao atualizar perfil do usuário: " . $e->getMessage());
    header("Location: " . $redirect_to . "&status=error&message=" . urlencode($error_message));
    exit();
} catch (Exception $e) {
    error_log("Erro inesperado ao atualizar perfil do usuário: " . $e->getMessage());
    header("Location: " . $redirect_to . "&status=error&message=" . urlencode("Erro inesperado ao atualizar."));
    exit();
}
?>