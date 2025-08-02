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
$redirect_to = $_POST['redirect_to'] ?? '../index.php?page=usuarios';

if (!$user_id) {
    header("Location: " . $redirect_to . "&status=error&message=" . urlencode("ID de usuário inválido para atualização."));
    exit();
}

try {
    $update_fields = [];
    $update_values = [];

    // --- Nome ---
    if (isset($_POST['name'])) {
        $name = trim($_POST['name']);
        if (!empty($name)) {
            $update_fields[] = 'name = ?';
            $update_values[] = $name;
        } else {
            header("Location: " . $redirect_to . "&status=error&message=" . urlencode("Nome não pode ser vazio."));
            exit();
        }
    }

    // --- Email ---
    if (isset($_POST['email'])) {
        $email = strtolower(trim($_POST['email']));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            header("Location: " . $redirect_to . "&status=error&message=" . urlencode("Email inválido."));
            exit();
        }
        // VERIFICAÇÃO DE UNICIDADE PARA EMAIL
        $stmt_check = $pdo->prepare("SELECT id, name FROM users WHERE email = ? AND id != ? LIMIT 1");
        $stmt_check->execute([$email, $user_id]);
        if ($existing_user = $stmt_check->fetch(PDO::FETCH_ASSOC)) {
            header("Location: " . $redirect_to . "&status=error&message=" . urlencode("Email já em uso pelo usuário ID " . $existing_user['id'] . " (" . $existing_user['name'] . ")."));
            exit();
        }
        $update_fields[] = 'email = ?';
        $update_values[] = $email;
    }

    // --- Telefone ---
    if (isset($_POST['phone'])) {
        $phone = trim($_POST['phone']);
        // Se o telefone não for vazio, verifica unicidade
        if (!empty($phone)) {
            $stmt_check = $pdo->prepare("SELECT id, name FROM users WHERE phone = ? AND id != ? LIMIT 1");
            $stmt_check->execute([$phone, $user_id]);
            if ($existing_user = $stmt_check->fetch(PDO::FETCH_ASSOC)) {
                header("Location: " . $redirect_to . "&status=error&message=" . urlencode("Telefone já em uso pelo usuário ID " . $existing_user['id'] . " (" . $existing_user['name'] . ")."));
                exit();
            }
        }
        $update_fields[] = 'phone = ?';
        $update_values[] = empty($phone) ? null : $phone;
    }

    // --- CPF/Documento ---
    if (isset($_POST['document'])) {
        $document = trim($_POST['document']);
        // Se o documento não for vazio, verifica unicidade
        if (!empty($document)) {
            $stmt_check = $pdo->prepare("SELECT id, name FROM users WHERE document = ? AND id != ? LIMIT 1");
            $stmt_check->execute([$document, $user_id]);
            if ($existing_user = $stmt_check->fetch(PDO::FETCH_ASSOC)) {
                header("Location: " . $redirect_to . "&status=error&message=" . urlencode("Documento/CPF já em uso pelo usuário ID " . $existing_user['id'] . " (" . $existing_user['name'] . ")."));
                exit();
            }
        }
        $update_fields[] = 'document = ?';
        $update_values[] = empty($document) ? null : $document;
    }

    // --- Username (Caso você adicione um campo para editá-lo no futuro) ---
    /*
    if (isset($_POST['username'])) {
        $username = trim($_POST['username']);
        if (!empty($username)) {
            $stmt_check = $pdo->prepare("SELECT id, name FROM users WHERE username = ? AND id != ? LIMIT 1");
            $stmt_check->execute([$username, $user_id]);
            if ($existing_user = $stmt_check->fetch(PDO::FETCH_ASSOC)) {
                header("Location: " . $redirect_to . "&status=error&message=" . urlencode("Nome de usuário já em uso pelo usuário ID " . $existing_user['id'] . " (" . $existing_user['name'] . ")."));
                exit();
            }
        }
        $update_fields[] = 'username = ?';
        $update_values[] = empty($username) ? null : $username;
    }
    */

    // --- XP ---
    if (isset($_POST['xp'])) {
        $xp = filter_input(INPUT_POST, 'xp', FILTER_VALIDATE_INT);
        if ($xp !== false && $xp >= 0) {
            $update_fields[] = 'xp = ?';
            $update_values[] = $xp;
        } else {
            header("Location: " . $redirect_to . "&status=error&message=" . urlencode("XP inválido: deve ser um número inteiro não negativo."));
            exit();
        }
    }

    // --- Nível (level_id) ---
    if (isset($_POST['level_id'])) {
        $level_id = filter_input(INPUT_POST, 'level_id', FILTER_VALIDATE_INT);
        // Opcional: validar se level_id existe na tabela referral_levels
        // $check_level_stmt = $pdo->prepare("SELECT COUNT(id) FROM referral_levels WHERE id = ?");
        // $check_level_stmt->execute([$level_id]);
        // if ($level_id !== false && $level_id > 0 && $check_level_stmt->fetchColumn() > 0) {
        if ($level_id !== false && $level_id > 0) {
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

    $update_fields[] = 'updated_at = NOW()'; // Atualiza o timestamp

    $sql = "UPDATE users SET " . implode(', ', $update_fields) . " WHERE id = ?";
    $update_values[] = $user_id;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($update_values);

    header("Location: " . $redirect_to . "&status=success&message=" . urlencode("Perfil do usuário atualizado com sucesso."));
    exit();

} catch (PDOException $e) {
    // Para erros que não foram pegos pela verificação prévia (ex: alguma outra restrição UNIQUE)
    // ou erros de DB genéricos.
    $error_message = "Erro no banco de dados: " . $e->getMessage();
    error_log("Erro ao atualizar perfil do usuário: " . $e->getMessage());
    header("Location: " . $redirect_to . "&status=error&message=" . urlencode($error_message));
    exit();
} catch (Exception $e) {
    error_log("Erro inesperado ao atualizar perfil do usuário: " . $e->getMessage());
    header("Location: " . $redirect_to . "&status=error&message=" . urlencode("Erro inesperado ao atualizar."));
    exit();
}