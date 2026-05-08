<?php
require_once 'config.php';

if (!isLogged()) {
    redirect('login.php');
}

$user = getUserData($pdo, $_SESSION['user_id']);
checkAdminDailyReset($pdo);

// Buscar posts em destaque
$stmt = $pdo->query("SELECT p.*, u.username, u.display_name, u.avatar, u.points, u.stars 
    FROM posts p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.is_highlighted = TRUE OR p.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
    ORDER BY p.created_at DESC LIMIT 20");
$posts = $stmt->fetchAll();

// Buscar backgrounds ativos
$bg = $pdo->query("SELECT * FROM site_backgrounds WHERE is_active = TRUE LIMIT 1")->fetch();
$animation = $bg ? $bg['animation_type'] : 'none';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SEFF - Home</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/animations.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-gamer <?php echo $animation !== 'none' ? 'animation-' . $animation : ''; ?>">
    <?php if ($bg): ?>
    <div class="site-bg" style="background-image: url('<?php echo $bg['image_path']; ?>')"></div>
    <?php endif; ?>

    <!-- Efeitos de animação -->
    <div id="particles-container"></div>

    <nav class="navbar">
        <div class="nav-brand">
            <span class="logo-seff">SEFF</span>
            <span class="logo-sub">GAMER NETWORK</span>
        </div>
        <div class="nav-links">
            <a href="index.php" class="active">🏠 Home</a>
            <a href="chat/general.php">💬 Chat Geral</a>
            <a href="chat/private.php">📨 Mensagens</a>
            <a href="profile/view.php?id=<?php echo $user['id']; ?>">👤 Perfil</a>
            <?php if (isAdmin()): ?>
            <a href="admin/panel.php" class="admin-link">⚡ Painel ADM</a>
            <?php endif; ?>
            <a href="logout.php" class="logout-btn">Sair</a>
        </div>
        <div class="nav-user">
            <div class="user-stats">
                <span class="stat-points">⚡ <?php echo $user['points']; ?> PTS</span>
                <span class="stat-stars <?php echo isAdmin() ? 'stars-admin' : 'stars-user'; ?>">
                    ⭐ <?php echo $user['stars']; ?>
                </span>
            </div>
            <img src="<?php echo $user['avatar']; ?>" alt="Avatar" class="nav-avatar">
        </div>
    </nav>

    <main class="main-container">
        <!-- Sidebar Esquerda -->
        <aside class="sidebar-left">
            <div class="user-card">
                <div class="user-rank">
                    <?php $rank = getRankInfo($user['points']); ?>
                    <div class="rank-icon"><?php echo $rank['icon']; ?></div>
                    <div class="rank-name"><?php echo $rank['name']; ?></div>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo min(100, ($user['points'] % 100)); ?>%"></div>
                </div>
                <div class="user-actions">
                    <a href="post/create.php" class="btn btn-primary">📝 Novo Post</a>
                    <a href="profile/edit.php" class="btn btn-secondary">✏️ Editar Perfil</a>
                </div>
            </div>

            <div class="limits-card">
                <h3>Limites Diários</h3>
                <?php $limits = checkUserPostLimits($pdo, $user['id']); ?>
                <div class="limit-item">
                    <span>📷 Fotos</span>
                    <div class="limit-bar">
                        <div class="limit-fill" style="width: <?php echo ($limits['photo_count']/MAX_PHOTO_POSTS_PER_DAY)*100; ?>%"></div>
                    </div>
                    <span><?php echo $limits['photo_count']; ?>/<?php echo MAX_PHOTO_POSTS_PER_DAY; ?></span>
                </div>
                <div class="limit-item">
                    <span>📝 Textos</span>
                    <div class="limit-bar">
                        <div class="limit-fill" style="width: <?php echo ($limits['text_count']/MAX_TEXT_POSTS_PER_DAY)*100; ?>%"></div>
                    </div>
                    <span><?php echo $limits['text_count']; ?>/<?php echo MAX_TEXT_POSTS_PER_DAY; ?></span>
                </div>
            </div>
        </aside>

        <!-- Feed Principal -->
        <section class="feed">
            <div class="feed-header">
                <h1>🔥 Destaques da Comunidade</h1>
                <div class="feed-filters">
                    <button class="filter-btn active" data-filter="all">Todos</button>
                    <button class="filter-btn" data-filter="photo">📷 Fotos</button>
                    <button class="filter-btn" data-filter="text">📝 Textos</button>
                </div>
            </div>

            <div class="posts-container">
                <?php foreach ($posts as $post): ?>
                <article class="post-card" data-type="<?php echo $post['type']; ?>">
                    <div class="post-header">
                        <img src="<?php echo $post['avatar']; ?>" alt="" class="post-avatar">
                        <div class="post-info">
                            <a href="profile/view.php?id=<?php echo $post['user_id']; ?>" class="post-author">
                                <?php echo $post['display_name'] ?: $post['username']; ?>
                            </a>
                            <span class="post-rank"><?php echo getRankInfo($post['points'])['name']; ?></span>
                            <span class="post-time"><?php echo date('d/m/Y H:i', strtotime($post['created_at'])); ?></span>
                        </div>
                        <?php if ($post['is_highlighted']): ?>
                        <span class="highlight-badge">⭐ DESTAQUE</span>
                        <?php endif; ?>
                    </div>

                    <div class="post-content">
                        <?php if ($post['type'] === 'photo' && $post['image_path']): ?>
                        <img src="<?php echo $post['image_path']; ?>" alt="Post" class="post-image">
                        <?php endif; ?>
                        <p><?php echo nl2br(sanitize($post['content'])); ?></p>
                    </div>

                    <div class="post-actions">
                        <button class="action-btn like-btn" data-post="<?php echo $post['id']; ?>">
                            ❤️ <span class="count"><?php echo $post['likes_count']; ?></span>
                        </button>
                        <button class="action-btn comment-btn" onclick="toggleComments(<?php echo $post['id']; ?>)">
                            💬 <?php echo $post['comments_count']; ?>
                        </button>
                        <button class="action-btn share-btn">🔗 Compartilhar</button>
                    </div>

                    <div class="comments-section" id="comments-<?php echo $post['id']; ?>" style="display:none;">
                        <div class="comments-list"></div>
                        <form class="comment-form" data-post="<?php echo $post['id']; ?>">
                            <input type="text" placeholder="Escreva um comentário..." required>
                            <button type="submit">Enviar</button>
                        </form>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Sidebar Direita -->
        <aside class="sidebar-right">
            <div class="online-users">
                <h3>🟢 Online Agora</h3>
                <div class="users-list" id="online-users">
                    <!-- Populado via AJAX -->
                </div>
            </div>

            <div class="top-ranking">
                <h3>🏆 Top Players</h3>
                <?php
                $top = $pdo->query("SELECT username, points, stars FROM users WHERE role = 'user' ORDER BY points DESC LIMIT 5");
                $pos = 1;
                foreach ($top as $t):
                ?>
                <div class="rank-item">
                    <span class="rank-pos">#<?php echo $pos++; ?></span>
                    <span class="rank-name"><?php echo $t['username']; ?></span>
                    <span class="rank-pts"><?php echo $t['points']; ?>pts</span>
                </div>
                <?php endforeach; ?>
            </div>
        </aside>
    </main>

    <script src="assets/js/main.js"></script>
</body>
</html>
