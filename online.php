<?php
require_once '../config.php';

header('Content-Type: application/json');

if (!isLogged()) {
    echo json_encode(['success' => false, 'error' => 'Não logado']);
    exit;
}

// Atualizar última atividade
$pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$_SESSION['user_id']]);

// Buscar usuários online (últimos 15 minutos)
$stmt = $pdo->query("SELECT id, username, avatar FROM users WHERE last_login >= DATE_SUB(NOW(), INTERVAL 15 MINUTE) ORDER BY username");
$users = $stmt->fetchAll();

echo json_encode(['success' => true, 'count' => count($users), 'users' => $users]);
?>
