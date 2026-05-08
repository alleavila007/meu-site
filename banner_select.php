<?php
require_once '../config.php';

if (!isLogged()) {
    redirect('../login.php');
}

$user = getUserData($pdo, $_SESSION['user_id']);
$success = '';

// Buscar banners disponíveis (públicos + privados permitidos)
$stmt = $pdo->prepare("SELECT * FROM banners WHERE visibility = 'public' OR (visibility = 'private' AND allowed_users LIKE ?) ORDER BY created_at DESC");
$stmt->execute(['%' . $_SESSION['user_id'] . '%']);
$banners = $stmt->fetchAll();

// Selecionar banner
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['banner_id'])) {
    $bannerId = intval($_POST['banner_id']);
    $pdo->prepare("UPDATE users SET banner_id = ? WHERE id = ?")->execute([$bannerId, $_SESSION['user_id']]);
    $success = 'Banner atualizado!';
    $user = getUserData($pdo, $_SESSION['user_id']);
}

// Remover banner
if (isset($_GET['remove'])) {
    $pdo->prepare("UPDATE users SET banner_id = NULL WHERE id = ?")->execute([$_SESSION['user_id']]);
    redirect('banner_select.php');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SEFF - Selecionar Banner</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/profile.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand"><span class="logo-seff">SEFF</span></div>
        <div class="nav-links">
            <a href="../index.php">🏠 Home</a>
            <a href="view.php?id=<?php echo $_SESSION['user_id']; ?>">👤 Perfil</a>
            <a href="../logout.php" class="logout-btn">Sair</a>
        </div>
    </nav>

    <main class="profile-main">
        <h1 class="section-title">🎨 Selecionar Banner</h1>

        <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if ($user['banner_id']): ?>
        <div style="margin-bottom: 2rem;">
            <a href="?remove=1" class="btn btn-danger">❌ Remover Banner Atual</a>
        </div>
        <?php endif; ?>

        <div class="banners-grid">
            <?php foreach ($banners as $banner): ?>
            <div class="banner-card <?php echo $user['banner_id'] == $banner['id'] ? 'active-bg' : ''; ?>">
                <img src="../<?php echo $banner['image_path']; ?>" alt="<?php echo $banner['name']; ?>">
                <div class="banner-info">
                    <h4><?php echo $banner['name']; ?></h4>
                    <div class="banner-effects">
                        <span>⭐ <?php echo $banner['star_effect']; ?></span>
                        <span>✨ <?php echo $banner['glow_effect']; ?></span>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="banner_id" value="<?php echo $banner['id']; ?>">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <?php echo $user['banner_id'] == $banner['id'] ? '✓ Selecionado' : '👆 Selecionar'; ?>
                        </button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if (empty($banners)): ?>
            <div class="no-posts" style="grid-column: 1 / -1;">
                <span class="no-posts-icon">🎨</span>
                <p>Nenhum banner disponível no momento</p>
            </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
