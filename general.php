<?php
require_once '../config.php';

if (!isLogged()) {
    redirect('../login.php');
}

$user = getUserData($pdo, $_SESSION['user_id']);

// Enviar mensagem
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $message = trim($_POST['message']);
    if (!empty($message)) {
        $stmt = $pdo->prepare("INSERT INTO chat_general (user_id, message) VALUES (?, ?)");
        $stmt->execute([$_SESSION['user_id'], $message]);

        // Dar estrela e pontos por interação
        $pdo->prepare("UPDATE users SET stars = stars + ?, points = points + ? WHERE id = ?")
            ->execute([STARS_PER_INTERACTION, POINTS_PER_POST, $_SESSION['user_id']]);

        // Verificar bônus de estrelas
        $userStars = $pdo->query("SELECT stars FROM users WHERE id = " . $_SESSION['user_id'])->fetchColumn();
        if ($userStars % STAR_BONUS_THRESHOLD === 0 && $userStars > 0) {
            $pdo->prepare("UPDATE users SET points = points + ? WHERE id = ?")
                ->execute([STAR_BONUS_POINTS, $_SESSION['user_id']]);
        }
    }
    redirect('general.php');
}

// Buscar mensagens (últimas 100)
$messages = $pdo->query("SELECT cg.*, u.username, u.display_name, u.avatar, u.role, u.points 
    FROM chat_general cg 
    JOIN users u ON cg.user_id = u.id 
    ORDER BY cg.created_at DESC 
    LIMIT 100")->fetchAll();
$messages = array_reverse($messages);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SEFF - Chat Geral</title>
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
            <a href="general.php" class="active">💬 Chat Geral</a>
            <a href="private.php">📨 Privado</a>
            <a href="../profile/view.php?id=<?php echo $_SESSION['user_id']; ?>">👤 Perfil</a>
            <?php if (isAdmin()): ?>
            <a href="../admin/panel.php" class="admin-link">⚡ ADM</a>
            <?php endif; ?>
            <a href="../logout.php" class="logout-btn">Sair</a>
        </div>
    </nav>

    <main class="chat-main">
        <div class="chat-container">
            <div class="chat-header">
                <h2>💬 Chat Geral</h2>
                <span class="online-count">🟢 <span id="online-count">0</span> online</span>
            </div>

            <div class="chat-messages" id="chat-messages">
                <?php foreach ($messages as $msg): 
                    $rank = getRankInfo($msg['points']);
                    $isMe = $msg['user_id'] == $_SESSION['user_id'];
                ?>
                <div class="message <?php echo $isMe ? 'message-me' : ''; ?> <?php echo $msg['role'] === 'master' ? 'message-master' : ($msg['role'] === 'admin' ? 'message-admin' : ''); ?>">
                    <img src="../<?php echo $msg['avatar']; ?>" alt="" class="message-avatar">
                    <div class="message-content">
                        <div class="message-header">
                            <a href="../profile/view.php?id=<?php echo $msg['user_id']; ?>" class="message-author">
                                <?php echo $msg['display_name'] ?: $msg['username']; ?>
                            </a>
                            <span class="message-rank"><?php echo $rank['icon'] . ' ' . $rank['name']; ?></span>
                            <?php if ($msg['role'] === 'master'): ?>
                            <span class="role-tag-master">MESTRE</span>
                            <?php elseif ($msg['role'] === 'admin'): ?>
                            <span class="role-tag-admin">ADMIN</span>
                            <?php endif; ?>
                            <span class="message-time"><?php echo date('H:i', strtotime($msg['created_at'])); ?></span>
                        </div>
                        <p class="message-text"><?php echo sanitize($msg['message']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <form class="chat-input-form" method="POST">
                <input type="text" name="message" class="chat-input" 
                       placeholder="Digite sua mensagem... (Ganhe ⭐ + ⚡ por interação)" 
                       required maxlength="500" autocomplete="off">
                <button type="submit" class="chat-send">📤</button>
            </form>
        </div>

        <!-- Sidebar: Usuários Online -->
        <aside class="chat-sidebar">
            <div class="online-panel">
                <h3>🟢 Online Agora</h3>
                <div class="online-list" id="online-list">
                    <!-- Populado via AJAX -->
                </div>
            </div>

            <div class="chat-info">
                <h3>ℹ️ Info</h3>
                <p>Cada mensagem ganha:</p>
                <ul>
                    <li>⭐ <?php echo STARS_PER_INTERACTION; ?> Estrela</li>
                    <li>⚡ <?php echo POINTS_PER_POST; ?> Pontos</li>
                </ul>
                <p>A cada <?php echo STAR_BONUS_THRESHOLD; ?> estrelas = +<?php echo STAR_BONUS_POINTS; ?> pts bônus!</p>
            </div>
        </aside>
    </main>

    <script>
        // Scroll para o final
        const chatMessages = document.getElementById('chat-messages');
        chatMessages.scrollTop = chatMessages.scrollHeight;

        // Atualizar online count
        function updateOnline() {
            fetch('../api/online.php')
                .then(r => r.json())
                .then(data => {
                    document.getElementById('online-count').textContent = data.count;
                });
        }
        updateOnline();
        setInterval(updateOnline, 30000);
    </script>
</body>
</html>
