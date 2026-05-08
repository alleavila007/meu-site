<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLogged()) {
    echo json_encode(['success' => false, 'error' => 'Não logado']);
    exit;
}

$userId = intval($_POST['user_id'] ?? 0);

if ($userId <= 0 || $userId == $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'error' => 'Usuário inválido']);
    exit;
}

$check = $pdo->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
$check->execute([$_SESSION['user_id'], $userId]);

if ($check->fetch()) {
    $pdo->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?")->execute([$_SESSION['user_id'], $userId]);
    $following = false;
} else {
    $pdo->prepare("INSERT INTO follows (follower_id, following_id) VALUES (?, ?)")->execute([$_SESSION['user_id'], $userId]);
    $following = true;
}

echo json_encode(['success' => true, 'following' => $following]);
?>
