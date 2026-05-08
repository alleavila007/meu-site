<?php
// SEFF - Funções Auxiliares

/**
 * Enviar notificação para um usuário
 */
function sendNotification($pdo, $userId, $type, $message, $relatedId = null) {
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, message, related_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $type, $message, $relatedId]);
}

/**
 * Buscar notificações não lidas
 */
function getUnreadNotifications($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = FALSE ORDER BY created_at DESC LIMIT 10");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/**
 * Marcar notificação como lida
 */
function markNotificationRead($pdo, $notificationId, $userId) {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?");
    $stmt->execute([$notificationId, $userId]);
}

/**
 * Verificar se usuário pode postar foto hoje
 */
function canPostPhoto($pdo, $userId) {
    $limits = checkUserPostLimits($pdo, $userId);
    return $limits['photo_count'] < MAX_PHOTO_POSTS_PER_DAY;
}

/**
 * Verificar se usuário pode postar texto hoje
 */
function canPostText($pdo, $userId) {
    $limits = checkUserPostLimits($pdo, $userId);
    return $limits['text_count'] < MAX_TEXT_POSTS_PER_DAY;
}

/**
 * Formatar tempo relativo
 */
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;

    if ($diff < 60) return 'agora';
    if ($diff < 3600) return floor($diff / 60) . ' min';
    if ($diff < 86400) return floor($diff / 3600) . ' h';
    if ($diff < 604800) return floor($diff / 86400) . ' d';
    return date('d/m/Y', $time);
}

/**
 * Gerar cor baseada no username (para avatares padrão)
 */
function generateUserColor($username) {
    $colors = ['#00f0ff', '#ff0055', '#ffcc00', '#00ff88', '#aa00ff', '#ff6600'];
    $index = array_sum(array_map('ord', str_split($username))) % count($colors);
    return $colors[$index];
}

/**
 * Validar força da senha
 */
function validatePassword($password) {
    if (strlen($password) < 6) return 'Senha deve ter no mínimo 6 caracteres';
    return true;
}

/**
 * Limpar uploads antigos (manter últimos 30 dias)
 */
function cleanupOldUploads($directory, $days = 30) {
    $now = time();
    foreach (glob($directory . '/*') as $file) {
        if (is_file($file) && ($now - filemtime($file)) > ($days * 86400)) {
            @unlink($file);
        }
    }
}

/**
 * Verificar se é novo dia para reset de contadores
 */
function checkDailyReset($pdo, $userId) {
    $user = getUserData($pdo, $userId);
    $today = date('Y-m-d');

    if ($user['last_post_reset'] !== $today) {
        $pdo->prepare("UPDATE users SET photo_posts_today = 0, text_posts_today = 0, last_post_reset = ? WHERE id = ?")
            ->execute([$today, $userId]);
    }
}

/**
 * Obter estatísticas do usuário
 */
function getUserStats($pdo, $userId) {
    $stats = [];

    // Total de posts
    $stats['total_posts'] = $pdo->query("SELECT COUNT(*) FROM posts WHERE user_id = $userId")->fetchColumn();

    // Total de curtidas recebidas
    $stats['total_likes'] = $pdo->query("SELECT SUM(likes_count) FROM posts WHERE user_id = $userId")->fetchColumn() ?: 0;

    // Total de comentários recebidos
    $stats['total_comments'] = $pdo->query("SELECT SUM(comments_count) FROM posts WHERE user_id = $userId")->fetchColumn() ?: 0;

    // Posição no ranking
    $rank = $pdo->prepare("SELECT COUNT(*) + 1 FROM users WHERE points > (SELECT points FROM users WHERE id = ?) AND role = 'user'");
    $rank->execute([$userId]);
    $stats['rank_position'] = $rank->fetchColumn();

    // Seguidores
    $stats['followers'] = $pdo->query("SELECT COUNT(*) FROM follows WHERE following_id = $userId")->fetchColumn();

    // Seguindo
    $stats['following'] = $pdo->query("SELECT COUNT(*) FROM follows WHERE follower_id = $userId")->fetchColumn();

    return $stats;
}

/**
 * Criar miniatura de imagem
 */
function createThumbnail($source, $destination, $maxWidth = 300, $maxHeight = 300) {
    list($width, $height, $type) = getimagesize($source);

    $ratio = min($maxWidth / $width, $maxHeight / $height);
    $newWidth = round($width * $ratio);
    $newHeight = round($height * $ratio);

    $thumb = imagecreatetruecolor($newWidth, $newHeight);

    switch ($type) {
        case IMAGETYPE_JPEG:
            $sourceImage = imagecreatefromjpeg($source);
            break;
        case IMAGETYPE_PNG:
            $sourceImage = imagecreatefrompng($source);
            imagealphablending($thumb, false);
            imagesavealpha($thumb, true);
            break;
        case IMAGETYPE_GIF:
            $sourceImage = imagecreatefromgif($source);
            break;
        default:
            return false;
    }

    imagecopyresampled($thumb, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

    switch ($type) {
        case IMAGETYPE_JPEG:
            imagejpeg($thumb, $destination, 85);
            break;
        case IMAGETYPE_PNG:
            imagepng($thumb, $destination, 8);
            break;
        case IMAGETYPE_GIF:
            imagegif($thumb, $destination);
            break;
    }

    imagedestroy($thumb);
    imagedestroy($sourceImage);

    return true;
}

/**
 * Escapar output JSON
 */
function jsonResponse($data) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Verificar manutenção
 */
function checkMaintenance($pdo) {
    $maintenance = getSetting($pdo, 'maintenance_mode');
    if ($maintenance === '1' && !isAdmin()) {
        http_response_code(503);
        die('<h1>Manutenção</h1><p>O sistema está em manutenção. Volte em breve!</p>');
    }
}
?>
