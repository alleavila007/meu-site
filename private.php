<?php
require_once '../config.php';

if (!isLogged()) {
    redirect('../login.php');
}

$user = getUserData($pdo, $_SESSION['user_id']);
$chatUserId = isset($_GET['user']) ? intval($_GET['user']) : 0;

// Buscar contatos (usuários que já conversaram)
$contacts = $pdo->prepare("SELECT DISTINCT 
    CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END as contact_id,
    u.username, u.display_name, u.avatar, u.points, u.role
    FROM chat_private cp
    JOIN users u ON (CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END) = u.id
    WHERE sender_id = ? OR receiver_id = ?
    ORDER BY (SELECT MAX(created_at) FROM chat_private WHERE 
        (sender_id = ? AND receiver_id = u.id) OR (sender_id = u.id AND receiver_id = ?)) DESC");
$contacts->execute([$_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id'], 
                   $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']]);
$contacts = $contacts->fetchAll();

// Buscar mensagens do chat atual
$messages = [];
$chatUser = null;
if ($chatUserId > 0) {
    $chatUser = getUserData($pdo, $chatUserId);
    if ($chatUser) {
        $stmt = $pdo->prepare("SELECT cp.*, u.username, u.display_name, u.avatar 
            FROM chat_private cp
            JOIN users u ON cp.sender_id = u.id
            WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
            ORDER BY created_at ASC LIMIT 100");
        $stmt->execute([$_SESSION['user_id'], $chatUserId, $chatUserId, $_SESSION['user_id']]);
        $messages = $stmt->fetchAll();

        // Marcar como lido
        $pdo->prepare("UPDATE chat_private SET is_read = TRUE WHERE receiver_id = ? AND sender_id = ?")
            ->execute([$_SESSION['user_id'], $chatUserId]);
    }
}

// Enviar mensagem
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message']) && $chatUserId > 0) {
    $message = trim($_POST['message']);
    if (!empty($message)) {
        $stmt = $pdo->prepare("INSERT INTO chat_private (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $chatUserId, $message]);

        // Dar estrela e pontos
        $pdo->prepare("UPDATE users SET stars = stars + ?, points = points + ? WHERE id = ?")
            ->execute([STARS_PER_INTERACTION, POINTS_PER_POST, $_SESSION['user_id']]);
    }
    redirect('private.php?user=' . $chatUserId);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SEFF - Chat Privado</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/chat.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">
            <span class="logo-seff">SEFF</span>
        </div>
        <div class="nav-links">
            <a href="../index.php">🏠 Home</a>
            <a href="general.php">💬 Chat Geral</a>
            <a href="private.php" class="active">📨 Privado</a>
            <a href="../profile/view.php?id=<?php echo $_SESSION['user_id']; ?>">👤 Perfil</a>
            <?php if (isAdmin()): ?>
            <a href="../admin/panel.php" class="admin-link">⚡ ADM</a>
            <?php endif; ?>
            <a href="../logout.php" class="logout-btn">Sair</a>
        </div>
    </nav>

    <main class="chat-main private-layout">
        <!-- Lista de Contatos -->
        <aside class="contacts-sidebar">
            <div class="contacts-header">
                <h3>📨 Conversas</h3>
                <div class="search-box">
                    <input type="text" id="search-user" placeholder="Buscar usuário...">
                </div>
            </div>
            <div class="contacts-list">
                <?php foreach ($contacts as $c): 
                    $rank = getRankInfo($c['points']);
                    $unread = $pdo->prepare("SELECT COUNT(*) FROM chat_private WHERE sender_id = ? AND receiver_id = ? AND is_read = FALSE");
                    $unread->execute([$c['contact_id'], $_SESSION['user_id']]);
                    $unreadCount = $unread->fetchColumn();
                ?>
                <a href="private.php?user=<?php echo $c['contact_id']; ?>" 
                   class="contact-item <?php echo $chatUserId == $c['contact_id'] ? 'active' : ''; ?>">
                    <img src="../<?php echo $c['avatar']; ?>" alt="" class="contact-avatar">
                    <div class="contact-info">
                        <span class="contact-name"><?php echo $c['display_name'] ?: $c['username']; ?></span>
                        <span class="contact-rank"><?php echo $rank['icon'] . ' ' . $rank['name']; ?></span>
                    </div>
                    <?php if ($unreadCount > 0): ?>
                    <span class="unread-badge"><?php echo $unreadCount; ?></span>
                    <?php endif; ?>
                </a>
                <?php endforeach; ?>

                <?php if (empty($contacts)): ?>
                <div class="no-contacts">
                    <p>Nenhuma conversa ainda</p>
                    <p class="hint">Inicie uma conversa pelo perfil de um usuário</p>
                </div>
                <?php endif; ?>
            </div>
        </aside>

        <!-- Área de Chat -->
        <div class="chat-area">
            <?php if ($chatUser): ?>
            <div class="chat-header private-header">
                <img src="../<?php echo $chatUser['avatar']; ?>" alt="" class="header-avatar">
                <div class="header-info">
                    <a href="../profile/view.php?id=<?php echo $chatUser['id']; ?>" class="header-name">
                        <?php echo $chatUser['display_name'] ?: $chatUser['username']; ?>
                    </a>
                    <span class="header-status">🟢 Online</span>
                </div>
            </div>

            <div class="chat-messages private-messages" id="private-messages">
                <?php foreach ($messages as $msg): 
                    $isMe = $msg['sender_id'] == $_SESSION['user_id'];
                ?>
                <div class="message <?php echo $isMe ? 'message-me' : 'message-other'; ?>">
                    <div class="message-bubble">
                        <p><?php echo sanitize($msg['message']); ?></p>
                        <span class="message-time"><?php echo date('H:i', strtotime($msg['created_at'])); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <form class="chat-input-form" method="POST">
                <input type="text" name="message" class="chat-input" 
                       placeholder="Mensagem privada..." required maxlength="500" autocomplete="off">
                <button type="submit" class="chat-send">📤</button>
            </form>
            <?php else: ?>
            <div class="no-chat-selected">
                <span class="no-chat-icon">💬</span>
                <h3>Selecione uma conversa</h3>
                <p>Escolha um contato para iniciar o chat privado</p>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        const privateMessages = document.getElementById('private-messages');
        if (privateMessages) {
            privateMessages.scrollTop = privateMessages.scrollHeight;
        }
    </script>
</body>
</html>
