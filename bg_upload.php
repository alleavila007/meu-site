<?php
require_once '../config.php';

if (!isLogged()) {
    redirect('../login.php');
}

$user = getUserData($pdo, $_SESSION['user_id']);
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['bg_image'])) {
    if ($_FILES['bg_image']['error'] === 0) {
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (in_array($_FILES['bg_image']['type'], $allowed)) {
            $ext = pathinfo($_FILES['bg_image']['name'], PATHINFO_EXTENSION);
            $filename = 'profile_bg_' . $_SESSION['user_id'] . '_' . uniqid() . '.' . $ext;
            $uploadDir = '../assets/backgrounds/';

            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

            if (move_uploaded_file($_FILES['bg_image']['tmp_name'], $uploadDir . $filename)) {
                // Deletar background antigo
                if ($user['profile_background']) {
                    @unlink('../' . $user['profile_background']);
                }
                $pdo->prepare("UPDATE users SET profile_background = ? WHERE id = ?")
                    ->execute(['assets/backgrounds/' . $filename, $_SESSION['user_id']]);
                $success = 'Background do perfil atualizado!';
                $user = getUserData($pdo, $_SESSION['user_id']);
            } else {
                $error = 'Erro ao fazer upload.';
            }
        } else {
            $error = 'Formato inválido. Use JPG, PNG, GIF ou WEBP.';
        }
    }
}

// Remover background
if (isset($_GET['remove'])) {
    if ($user['profile_background']) {
        @unlink('../' . $user['profile_background']);
    }
    $pdo->prepare("UPDATE users SET profile_background = NULL WHERE id = ?")->execute([$_SESSION['user_id']]);
    redirect('bg_upload.php');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SEFF - Background do Perfil</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/post.css">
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

    <main class="post-main">
        <div class="post-creator">
            <h1 class="section-title">🖼️ Background do Perfil</h1>

            <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <?php if ($user['profile_background']): ?>
            <div class="form-group">
                <label>Background Atual</label>
                <img src="../<?php echo $user['profile_background']; ?>" alt="Background" style="width: 100%; max-height: 200px; object-fit: cover; border-radius: 12px; border: 2px solid var(--primary);">
                <a href="?remove=1" class="btn btn-danger" style="margin-top: 1rem; display: inline-block;">❌ Remover</a>
            </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="post-form">
                <div class="form-group">
                    <label>Novo Background</label>
                    <div class="upload-area" id="bg-upload">
                        <span class="upload-icon">📤</span>
                        <span class="upload-text">Arraste uma imagem ou clique para selecionar</span>
                        <input type="file" name="bg_image" accept="image/*" required id="bg-input">
                    </div>
                    <div class="image-preview" id="bg-preview"></div>
                </div>

                <button type="submit" class="btn btn-primary btn-large">🚀 Aplicar Background</button>
            </form>
        </div>
    </main>

    <script>
        const uploadArea = document.getElementById('bg-upload');
        const bgInput = document.getElementById('bg-input');
        const bgPreview = document.getElementById('bg-preview');

        uploadArea.addEventListener('click', () => bgInput.click());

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
                bgInput.files = files;
                showPreview(files[0]);
            }
        });

        bgInput.addEventListener('change', function() {
            if (this.files.length > 0) showPreview(this.files[0]);
        });

        function showPreview(file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                bgPreview.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
            };
            reader.readAsDataURL(file);
        }
    </script>
</body>
</html>
