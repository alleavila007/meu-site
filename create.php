<?php
require_once '../config.php';

if (!isLogged()) {
    redirect('../login.php');
}

$user = getUserData($pdo, $_SESSION['user_id']);
$limits = checkUserPostLimits($pdo, $_SESSION['user_id']);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? 'text';
    $content = trim($_POST['content'] ?? '');

    // Verificar limites diários
    if ($type === 'photo') {
        if ($limits['photo_count'] >= MAX_PHOTO_POSTS_PER_DAY) {
            $error = 'Limite de posts de foto atingido para hoje! (Máximo ' . MAX_PHOTO_POSTS_PER_DAY . ')';
        }
    } else {
        if ($limits['text_count'] >= MAX_TEXT_POSTS_PER_DAY) {
            $error = 'Limite de posts de texto atingido para hoje! (Máximo ' . MAX_TEXT_POSTS_PER_DAY . ')';
        }
    }

    if (empty($error)) {
        $imagePath = null;

        // Upload de imagem
        if ($type === 'photo' && isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $fileType = $_FILES['image']['type'];

            if (in_array($fileType, $allowed)) {
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $filename = uniqid() . '_' . $_SESSION['user_id'] . '.' . $ext;
                $uploadDir = '../assets/uploads/';

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename)) {
                    $imagePath = 'assets/uploads/' . $filename;
                } else {
                    $error = 'Erro ao fazer upload da imagem.';
                }
            } else {
                $error = 'Formato de imagem não suportado. Use JPG, PNG, GIF ou WEBP.';
            }
        }

        if (empty($error) && ($type === 'text' || ($type === 'photo' && $imagePath))) {
            $stmt = $pdo->prepare("INSERT INTO posts (user_id, type, content, image_path) VALUES (?, ?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $type, $content, $imagePath]);

            // Dar pontos e estrelas
            $pdo->prepare("UPDATE users SET stars = stars + ?, points = points + ?, 
                photo_posts_today = photo_posts_today + ?, 
                text_posts_today = text_posts_today + ? 
                WHERE id = ?")
                ->execute([
                    STARS_PER_INTERACTION, 
                    POINTS_PER_POST,
                    $type === 'photo' ? 1 : 0,
                    $type === 'text' ? 1 : 0,
                    $_SESSION['user_id']
                ]);

            // Verificar bônus de estrelas
            $currentStars = $pdo->query("SELECT stars FROM users WHERE id = " . $_SESSION['user_id'])->fetchColumn();
            if ($currentStars % STAR_BONUS_THRESHOLD === 0 && $currentStars > 0) {
                $pdo->prepare("UPDATE users SET points = points + ? WHERE id = ?")
                    ->execute([STAR_BONUS_POINTS, $_SESSION['user_id']]);
                $success = 'Post criado! +⭐ +⚡ + BÔNUS de ' . STAR_BONUS_POINTS . ' pts!';
            } else {
                $success = 'Post criado com sucesso! +⭐ +⚡';
            }

            // Resetar contadores se for novo dia
            $today = date('Y-m-d');
            if ($user['last_post_reset'] !== $today) {
                $pdo->prepare("UPDATE users SET photo_posts_today = 0, text_posts_today = 0, last_post_reset = ? WHERE id = ?")
                    ->execute([$today, $_SESSION['user_id']]);
            }
        }
    }
}

// Recalcular limites após possível post
$limits = checkUserPostLimits($pdo, $_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SEFF - Novo Post</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/post.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">
            <span class="logo-seff">SEFF</span>
        </div>
        <div class="nav-links">
            <a href="../index.php">🏠 Home</a>
            <a href="create.php" class="active">📝 Novo Post</a>
            <a href="../profile/view.php?id=<?php echo $_SESSION['user_id']; ?>">👤 Perfil</a>
            <a href="../logout.php" class="logout-btn">Sair</a>
        </div>
    </nav>

    <main class="post-main">
        <div class="post-creator">
            <h1 class="section-title">📝 Criar Novo Post</h1>

            <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <!-- Limites -->
            <div class="limits-display">
                <div class="limit-box <?php echo $limits['photo_count'] >= MAX_PHOTO_POSTS_PER_DAY ? 'limit-full' : ''; ?>">
                    <span class="limit-icon">📷</span>
                    <span class="limit-text">Fotos hoje: <?php echo $limits['photo_count']; ?>/<?php echo MAX_PHOTO_POSTS_PER_DAY; ?></span>
                </div>
                <div class="limit-box <?php echo $limits['text_count'] >= MAX_TEXT_POSTS_PER_DAY ? 'limit-full' : ''; ?>">
                    <span class="limit-icon">📝</span>
                    <span class="limit-text">Textos hoje: <?php echo $limits['text_count']; ?>/<?php echo MAX_TEXT_POSTS_PER_DAY; ?></span>
                </div>
            </div>

            <!-- Tabs de tipo -->
            <div class="post-type-tabs">
                <button type="button" class="type-tab active" data-type="text" 
                        <?php echo $limits['text_count'] >= MAX_TEXT_POSTS_PER_DAY ? 'disabled' : ''; ?>>
                    📝 Texto
                </button>
                <button type="button" class="type-tab" data-type="photo"
                        <?php echo $limits['photo_count'] >= MAX_PHOTO_POSTS_PER_DAY ? 'disabled' : ''; ?>>
                    📷 Foto
                </button>
            </div>

            <form method="POST" enctype="multipart/form-data" class="post-form" id="post-form">
                <input type="hidden" name="type" id="post-type" value="text">

                <div class="form-group">
                    <label>Conteúdo</label>
                    <textarea name="content" id="post-content" rows="5" 
                              placeholder="O que você está pensando, gamer?" 
                              maxlength="1000"></textarea>
                </div>

                <div class="form-group image-upload" id="image-group" style="display:none;">
                    <label>Imagem</label>
                    <div class="upload-area" id="upload-area">
                        <span class="upload-icon">📤</span>
                        <span class="upload-text">Arraste uma imagem ou clique para selecionar</span>
                        <input type="file" name="image" id="image-input" accept="image/*">
                    </div>
                    <div class="image-preview" id="image-preview"></div>
                </div>

                <div class="post-rewards">
                    <span class="reward-badge">⭐ +<?php echo STARS_PER_INTERACTION; ?> Estrela</span>
                    <span class="reward-badge">⚡ +<?php echo POINTS_PER_POST; ?> Pontos</span>
                    <span class="reward-badge bonus">🎁 A cada <?php echo STAR_BONUS_THRESHOLD; ?> estrelas = +<?php echo STAR_BONUS_POINTS; ?> pts</span>
                </div>

                <button type="submit" class="btn btn-primary btn-large" id="submit-btn">
                    🚀 Publicar
                </button>
            </form>
        </div>
    </main>

    <script>
        // Alternar tipo de post
        document.querySelectorAll('.type-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                if (this.disabled) return;
                document.querySelectorAll('.type-tab').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                const type = this.dataset.type;
                document.getElementById('post-type').value = type;

                if (type === 'photo') {
                    document.getElementById('image-group').style.display = 'block';
                    document.getElementById('post-content').placeholder = 'Legenda da foto (opcional)';
                } else {
                    document.getElementById('image-group').style.display = 'none';
                    document.getElementById('post-content').placeholder = 'O que você está pensando, gamer?';
                }
            });
        });

        // Preview de imagem
        const uploadArea = document.getElementById('upload-area');
        const imageInput = document.getElementById('image-input');
        const imagePreview = document.getElementById('image-preview');

        uploadArea.addEventListener('click', () => imageInput.click());

        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });

        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragover');
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                imageInput.files = files;
                showPreview(files[0]);
            }
        });

        imageInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                showPreview(this.files[0]);
            }
        });

        function showPreview(file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                imagePreview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
            };
            reader.readAsDataURL(file);
        }
    </script>
</body>
</html>
