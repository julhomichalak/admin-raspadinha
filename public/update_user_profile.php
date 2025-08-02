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
    $new_level_id = null; // Para armazenar o novo nível, se for atualizado
    $new_commission_rate = null; // Para armazenar a nova taxa, se aplicável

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

    // --- XP ---
    if (isset($_POST['xp'])) {
        $xp = filter_input(INPUT_POST, 'xp', FILTER_VALIDATE_INT);
        if ($xp !== false && $xp >= 0) {
            $update_fields[] = 'xp = ?';
            $update_values[] = $xp;

            // Lógica para determinar o novo nível baseado no XP, se aplicável
            // (Se o XP determina o nível automaticamente e não o admin manualmente)
            // Se o nível for SEMPRE definido pelo admin, esta parte pode ser removida
            /*
            $stmt_level_by_xp = $pdo->prepare("SELECT id, commission_rate FROM referral_levels WHERE min_xp <= ? ORDER BY min_xp DESC LIMIT 1");
            $stmt_level_by_xp->execute([$xp]);
            if ($new_level_data_from_xp = $stmt_level_by_xp->fetch(PDO::FETCH_ASSOC)) {
                $new_level_id = $new_level_data_from_xp['id'];
                $new_commission_rate = $new_level_data_from_xp['commission_rate'];
            }
            */
        } else {
            header("Location: " . $redirect_to . "&status=error&message=" . urlencode("XP inválido: deve ser um número inteiro não negativo."));
            exit();
        }
    }

    // --- Nível (level_id) ---
    if (isset($_POST['level_id'])) {
        $potential_new_level_id = filter_input(INPUT_POST, 'level_id', FILTER_VALIDATE_INT);
        if ($potential_new_level_id !== false && $potential_new_level_id > 0) {
            // Buscamos a taxa de comissão para o novo nível selecionado
            $stmt_commission_rate = $pdo->prepare("SELECT commission_rate FROM referral_levels WHERE id = ?");
            $stmt_commission_rate->execute([$potential_new_level_id]);
            $fetched_commission_rate = $stmt_commission_rate->fetchColumn();

            if ($fetched_commission_rate !== false) { // Se o nível existe e a taxa foi encontrada
                $new_level_id = $potential_new_level_id; // Confirma que o novo nível é válido
                $new_commission_rate = $fetched_commission_rate; // Atribui a taxa encontrada

                $update_fields[] = 'level_id = ?';
                $update_values[] = $new_level_id;

                // Se a comissão é atrelada ao nível e o nível foi alterado:
                $update_fields[] = 'commission_rate = ?';
                $update_values[] = $new_commission_rate;

            } else {
                header("Location: " . $redirect_to . "&status=error&message=" . urlencode("Nível selecionado não encontrado na base de dados."));
                exit();
            }
        } else {
            header("Location: " . $redirect_to . "&status=error&message=" . urlencode("ID de nível inválido."));
            exit();
        }
    }

    // Se o XP foi atualizado, mas o nível não foi alterado manualmente,
    // e se a comissão_rate precisa ser atualizada APENAS se o nível mudar (e o nível é guiado pelo XP),
    // esta lógica precisaria ser refinada.
    // Pelo que entendi, a commission_rate é sempre ligada ao level_id que o admin *define*.
    // Portanto, o bloco acima 'if (isset($_POST['level_id']))' já lida com isso.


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