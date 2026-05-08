<?php
require_once '../config.php';

if (!isLogged()) {
    redirect('../login.php');
}

$profileId = isset($_GET['id']) ? intval($_GET['id']) : $_SESSION['user_id'];
$profileUser = getUserData($pdo, $profileId);

if (!$profileUser) {
    redirect('../index.php');
}

// Buscar banner do usuário
$banner = null;
if ($profileUser['banner_id']) {
    $stmt = $pdo->prepare("SELECT * FROM banners WHERE id = ?");
    $stmt->execute([$profileUser['banner_id']]);
    $banner = $stmt->fetch();
}

// Buscar últimos 7 posts
$stmt = $pdo->prepare("SELECT * FROM posts WHERE user_id = ? ORDER BY created_at DESC LIMIT 7");
$stmt->execute([$profileId]);
$posts = $stmt->fetchAll();

// Buscar contadores
$followersCount = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE following_id = ?")->execute([$profileId]);
$followingCount = $pdo->prepare("SELECT COUNT(*) FROM follows WHERE follower_id = ?")->execute([$profileId]);

$rank = getRankInfo($profileUser['points']);
$isOwner = $profileId == $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $profileUser['display_name'] ?: $profileUser['username']; ?> - SEFF</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/profile.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">
            <span class="logo-seff">SEFF</span>
        </div>
        <div class="nav-links">
            <a href="../index.php">🏠 Home</a>
            <a href="../chat/general.php">💬 Chat</a>
            <a href="view.php?id=<?php echo $_SESSION['user_id']; ?>">👤 Meu Perfil</a>
            <?php if (isAdmin()): ?>
            <a href="../admin/panel.php" class="admin-link">⚡ ADM</a>
            <?php endif; ?>
            <a href="../logout.php" class="logout-btn">Sair</a>
        </div>
    </nav>

    <main class="profile-main">
        <!-- Banner Section -->
        <section class="profile-banner" 
                 style="background-image: url('<?php echo $banner ? '../' . $banner['image_path'] : '../assets/images/default_banner.jpg'; ?>')">
            <div class="banner-overlay"></div>

            <!-- Efeitos de brilho do banner -->
            <?php if ($banner && $banner['glow_effect'] !== 'none'): ?>
            <div class="banner-glow glow-<?php echo $banner['glow_effect']; ?>"></div>
            <?php endif; ?>

            <!-- Avatar - Cant Esquerdo -->
            <div class="profile-avatar-container">
                <div class="avatar-frame <?php echo $profileUser['role'] === 'master' ? 'frame-master' : ($profileUser['role'] === 'admin' ? 'frame-admin' : 'frame-user'); ?>">
                    <img src="../<?php echo $profileUser['avatar']; ?>" alt="Avatar" class="profile-avatar">
                    <?php if ($profileUser['role'] === 'master'): ?>
                    <div class="crown-icon">👑</div>
                    <?php endif; ?>
                </div>
                <?php if ($isOwner): ?>
                <a href="edit.php" class="edit-avatar-btn">📷</a>
                <?php endif; ?>
            </div>

            <!-- Patente - Cant Superior Direito -->
            <div class="profile-patente top-right">
                <div class="patente-badge rank-<?php echo strtolower(str_replace(' ', '-', $rank['name'])); ?>">
                    <div class="patente-icon"><?php echo $rank['icon']; ?></div>
                    <div class="patente-name"><?php echo $rank['name']; ?></div>
                    <div class="patente-glow"></div>
                </div>
            </div>

            <!-- Estrelas - Cant Inferior Direito -->
            <div class="profile-stars bottom-right">
                <div class="stars-container <?php echo in_array($profileUser['role'], ['admin', 'master']) ? 'stars-admin-glow' : 'stars-user-glow'; ?>">
                    <div class="stars-icon">⭐</div>
                    <div class="stars-count"><?php echo $profileUser['stars']; ?></div>
                    <div class="stars-label">ESTRELAS</div>
                    <?php if ($banner && $banner['star_effect'] !== 'none'): ?>
                    <div class="star-effect effect-<?php echo $banner['star_effect']; ?>"></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Info do Usuário -->
            <div class="profile-info">
                <h1 class="profile-name">
                    <?php echo $profileUser['display_name'] ?: $profileUser['username']; ?>
                    <?php if ($profileUser['role'] === 'master'): ?>
                    <span class="role-badge master">MESTRE</span>
                    <?php elseif ($profileUser['role'] === 'admin'): ?>
                    <span class="role-badge admin">ADMIN</span>
                    <?php endif; ?>
                </h1>
                <p class="profile-username">@<?php echo $profileUser['username']; ?></p>

                <?php if ($profileUser['bio']): ?>
                <p class="profile-bio"><?php echo nl2br(sanitize($profileUser['bio'])); ?></p>
                <?php endif; ?>

                <div class="profile-stats">
                    <div class="stat-box">
                        <span class="stat-value"><?php echo $profileUser['points']; ?></span>
                        <span class="stat-label">PONTOS</span>
                    </div>
                    <div class="stat-box">
                        <span class="stat-value"><?php echo count($posts); ?></span>
                        <span class="stat-label">POSTS</span>
                    </div>
                    <div class="stat-box">
                        <span class="stat-value"><?php echo $followersCount; ?></span>
                        <span class="stat-label">SEGUIDORES</span>
                    </div>
                    <div class="stat-box">
                        <span class="stat-value"><?php echo $followingCount; ?></span>
                        <span class="stat-label">SEGUINDO</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Background do Perfil (se usuário tiver) -->
        <?php if ($profileUser['profile_background']): ?>
        <div class="profile-bg" style="background-image: url('../<?php echo $profileUser['profile_background']; ?>')"></div>
        <?php endif; ?>

        <!-- Ações -->
        <div class="profile-actions">
            <?php if ($isOwner): ?>
            <a href="edit.php" class="btn btn-primary">✏️ Editar Perfil</a>
            <a href="banner_select.php" class="btn btn-secondary">🎨 Alterar Banner</a>
            <a href="bg_upload.php" class="btn btn-secondary">🖼️ Fundo do Perfil</a>
            <?php else: ?>
            <button class="btn btn-primary" id="follow-btn" data-user="<?php echo $profileId; ?>">
                ➕ Seguir
            </button>
            <a href="../chat/private.php?user=<?php echo $profileId; ?>" class="btn btn-secondary">
                💬 Mensagem
            </a>
            <?php endif; ?>
        </div>

        <!-- Posts do Usuário -->
        <section class="profile-posts">
            <h2 class="section-title">
                <span class="title-icon">📱</span>
                Últimos Posts
                <span class="post-count">(<?php echo count($posts); ?>/7)</span>
            </h2>

            <div class="posts-grid">
                <?php foreach ($posts as $post): ?>
                <article class="profile-post-card">
                    <?php if ($post['type'] === 'photo' && $post['image_path']): ?>
                    <div class="post-image-wrapper">
                        <img src="../<?php echo $post['image_path']; ?>" alt="Post" class="post-thumb">
                        <span class="post-type-icon">📷</span>
                    </div>
                    <?php else: ?>
                    <div class="post-text-preview">
                        <span class="post-type-icon">📝</span>
                        <p><?php echo substr(sanitize($post['content']), 0, 100); ?>...</p>
                    </div>
                    <?php endif; ?>
                    <div class="post-meta">
                        <span class="post-date"><?php echo date('d/m/Y', strtotime($post['created_at'])); ?></span>
                        <span class="post-stats">❤️ <?php echo $post['likes_count']; ?> 💬 <?php echo $post['comments_count']; ?></span>
                    </div>
                </article>
                <?php endforeach; ?>

                <?php if (empty($posts)): ?>
                <div class="no-posts">
                    <span class="no-posts-icon">📭</span>
                    <p>Nenhum post ainda</p>
                </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <script src="../assets/js/profile.js"></script>
</body>
</html>
