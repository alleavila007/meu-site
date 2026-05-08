<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isAdmin()) {
    echo json_encode(['success' => false, 'error' => 'Acesso negado']);
    exit;
}

$action = $_POST['action'] ?? '';
$response = ['success' => false];

checkAdminDailyReset($pdo);

switch ($action) {
    case 'create_user':
        if (!isMaster() && $_POST['role'] === 'admin') {
            $response['error'] = 'Apenas o mestre pode criar admins';
            break;
        }

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $displayName = trim($_POST['display_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'user';
        $points = intval($_POST['points'] ?? 0);
        $stars = intval($_POST['stars'] ?? 0);

        if (empty($username) || empty($password)) {
            $response['error'] = 'Preencha usuário e senha';
            break;
        }

        // Verificar se usuário existe
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $check->execute([$username]);
        if ($check->fetch()) {
            $response['error'] = 'Usuário já existe';
            break;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, display_name, email, role, points, stars) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$username, $hash, $displayName, $email, $role, $points, $stars]);

        $newUserId = $pdo->lastInsertId();

        // Log
        $pdo->prepare("INSERT INTO admin_logs (admin_id, action, target_user_id, details) VALUES (?, 'create_user', ?, ?)")
            ->execute([$_SESSION['user_id'], $newUserId, "Criou usuário @$username com role $role"]);

        $response['success'] = true;
        $response['message'] = "Usuário @$username criado com sucesso!";
        break;

    case 'delete_user':
        $userId = intval($_POST['user_id'] ?? 0);
        if ($userId <= 0) {
            $response['error'] = 'ID inválido';
            break;
        }

        // Verificar permissões
        $target = getUserData($pdo, $userId);
        if (!$target) {
            $response['error'] = 'Usuário não encontrado';
            break;
        }

        if ($target['role'] === 'master') {
            $response['error'] = 'Não é possível excluir o mestre';
            break;
        }

        if ($target['role'] === 'admin' && !isMaster()) {
            $response['error'] = 'Apenas o mestre pode excluir admins';
            break;
        }

        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$userId]);

        $pdo->prepare("INSERT INTO admin_logs (admin_id, action, target_user_id, details) VALUES (?, 'delete_user', ?, ?)")
            ->execute([$_SESSION['user_id'], $userId, "Excluiu usuário @$target[username]"]);

        $response['success'] = true;
        $response['message'] = "Usuário excluído com sucesso!";
        break;

    case 'send_points':
        $targetId = intval($_POST['target_user_id'] ?? 0);
        $points = intval($_POST['points'] ?? 0);
        $stars = intval($_POST['stars'] ?? 0);

        if ($targetId <= 0) {
            $response['error'] = 'Usuário inválido';
            break;
        }

        // Verificar limites diários
        $adminData = getUserData($pdo, $_SESSION['user_id']);

        if (!isMaster()) {
            $remainingPoints = ADMIN_DAILY_POINTS_LIMIT - $adminData['daily_points_given'];
            $remainingStars = ADMIN_DAILY_STARS_LIMIT - $adminData['daily_stars_given'];

            if ($points > $remainingPoints) {
                $response['error'] = "Limite de pontos excedido. Restante: $remainingPoints";
                break;
            }
            if ($stars > $remainingStars) {
                $response['error'] = "Limite de estrelas excedido. Restante: $remainingStars";
                break;
            }
        }

        // Atualizar usuário
        $pdo->prepare("UPDATE users SET points = points + ?, stars = stars + ? WHERE id = ?")
            ->execute([$points, $stars, $targetId]);

        // Atualizar contadores do admin
        if (!isMaster()) {
            $pdo->prepare("UPDATE users SET daily_points_given = daily_points_given + ?, daily_stars_given = daily_stars_given + ? WHERE id = ?")
                ->execute([$points, $stars, $_SESSION['user_id']]);
        }

        $pdo->prepare("INSERT INTO admin_logs (admin_id, action, target_user_id, details) VALUES (?, 'send_points', ?, ?)")
            ->execute([$_SESSION['user_id'], $targetId, "Enviou $points pts e $stars stars"]);

        $response['success'] = true;
        $response['message'] = "Enviado $points pontos e $stars estrelas!";
        break;

    case 'upload_banner':
        if (!isset($_FILES['banner_image']) || $_FILES['banner_image']['error'] !== 0) {
            $response['error'] = 'Erro no upload';
            break;
        }

        $name = trim($_POST['name'] ?? 'Banner');
        $visibility = $_POST['visibility'] ?? 'public';
        $starEffect = $_POST['star_effect'] ?? 'none';
        $glowEffect = $_POST['glow_effect'] ?? 'none';
        $allowedUsers = $_POST['allowed_users'] ?? null;

        $ext = pathinfo($_FILES['banner_image']['name'], PATHINFO_EXTENSION);
        $filename = 'banner_' . uniqid() . '.' . $ext;
        $uploadDir = '../assets/banners/';

        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        if (move_uploaded_file($_FILES['banner_image']['tmp_name'], $uploadDir . $filename)) {
            $stmt = $pdo->prepare("INSERT INTO banners (name, image_path, visibility, allowed_users, star_effect, glow_effect, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, 'assets/banners/' . $filename, $visibility, $allowedUsers, $starEffect, $glowEffect, $_SESSION['user_id']]);

            $response['success'] = true;
            $response['message'] = "Banner '$name' enviado com sucesso!";
        } else {
            $response['error'] = 'Erro ao salvar arquivo';
        }
        break;

    case 'delete_banner':
        $bannerId = intval($_POST['banner_id'] ?? 0);
        $banner = $pdo->prepare("SELECT * FROM banners WHERE id = ?");
        $banner->execute([$bannerId]);
        $b = $banner->fetch();

        if ($b) {
            @unlink('../' . $b['image_path']);
            $pdo->prepare("DELETE FROM banners WHERE id = ?")->execute([$bannerId]);
            $response['success'] = true;
        }
        break;

    case 'upload_background':
        if (!isset($_FILES['bg_image']) || $_FILES['bg_image']['error'] !== 0) {
            $response['error'] = 'Erro no upload';
            break;
        }

        $name = trim($_POST['name'] ?? 'Background');
        $animation = $_POST['animation'] ?? 'none';
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $ext = pathinfo($_FILES['bg_image']['name'], PATHINFO_EXTENSION);
        $filename = 'bg_' . uniqid() . '.' . $ext;
        $uploadDir = '../assets/backgrounds/';

        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        if (move_uploaded_file($_FILES['bg_image']['tmp_name'], $uploadDir . $filename)) {
            if ($isActive) {
                $pdo->exec("UPDATE site_backgrounds SET is_active = FALSE");
            }

            $stmt = $pdo->prepare("INSERT INTO site_backgrounds (name, image_path, animation_type, is_active) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, 'assets/backgrounds/' . $filename, $animation, $isActive]);

            $response['success'] = true;
            $response['message'] = "Background enviado!";
        }
        break;

    case 'activate_background':
        $bgId = intval($_POST['bg_id'] ?? 0);
        $pdo->exec("UPDATE site_backgrounds SET is_active = FALSE");
        $pdo->prepare("UPDATE site_backgrounds SET is_active = TRUE WHERE id = ?")->execute([$bgId]);
        $response['success'] = true;
        break;

    case 'delete_background':
        $bgId = intval($_POST['bg_id'] ?? 0);
        $bg = $pdo->prepare("SELECT * FROM site_backgrounds WHERE id = ?");
        $bg->execute([$bgId]);
        $b = $bg->fetch();

        if ($b) {
            @unlink('../' . $b['image_path']);
            $pdo->prepare("DELETE FROM site_backgrounds WHERE id = ?")->execute([$bgId]);
            $response['success'] = true;
        }
        break;

    case 'update_master':
        if (!isMaster()) {
            $response['error'] = 'Apenas o mestre';
            break;
        }

        $newUsername = trim($_POST['master_username'] ?? '');
        $newPassword = $_POST['master_password'] ?? '';

        if (!empty($newUsername)) {
            setSetting($pdo, 'master_username', $newUsername);
            $pdo->prepare("UPDATE users SET username = ? WHERE role = 'master'")->execute([$newUsername]);
        }

        if (!empty($newPassword)) {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            setSetting($pdo, 'master_password_hash', $hash);
            $pdo->prepare("UPDATE users SET password = ? WHERE role = 'master'")->execute([$hash]);
        }

        $response['success'] = true;
        $response['message'] = 'Configurações atualizadas!';
        break;

    case 'demote_admin':
        if (!isMaster()) {
            $response['error'] = 'Apenas o mestre';
            break;
        }

        $adminId = intval($_POST['admin_id'] ?? 0);
        $pdo->prepare("UPDATE users SET role = 'user' WHERE id = ? AND role = 'admin'")->execute([$adminId]);

        $pdo->prepare("INSERT INTO admin_logs (admin_id, action, target_user_id, details) VALUES (?, 'demote_admin', ?, 'Rebaixou admin')")
            ->execute([$_SESSION['user_id'], $adminId]);

        $response['success'] = true;
        break;

    default:
        $response['error'] = 'Ação desconhecida';
}

echo json_encode($response);
?>
