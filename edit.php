<?php
require_once '../config.php';

if (!isLogged()) {
    redirect('../login.php');
}

$user = getUserData($pdo, $_SESSION['user_id']);
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $displayName = trim($_POST['display_name'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';
    $currentPassword = $_POST['current_password'] ?? '';

    // Verificar senha atual se for alterar senha
    if (!empty($newPassword)) {
        if (empty($currentPassword) || !password_verify($currentPassword, $user['password'])) {
            $error = 'Senha atual incorreta!';
        } else {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $_SESSION['user_id']]);
            $success = 'Senha alterada com sucesso!';
        }
    }

    // Upload de avatar
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === 0 && empty($error)) {
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (in_array($_FILES['avatar']['type'], $allowed)) {
            $ext = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
            $filename = 'avatar_' . $_SESSION['user_id'] . '_' . uniqid() . '.' . $ext;
            $uploadDir = '../assets/avatars/';

            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $uploadDir . $filename)) {
                // Deletar avatar antigo se não for o padrão
                if ($user['avatar'] !== 'default_avatar.png') {
                    @unlink('../' . $user['avatar']);
                }
                $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?")
                    ->execute(['assets/avatars/' . $filename, $_SESSION['user_id']]);
                $success = 'Avatar atualizado!';
            }
        } else {
            $error = 'Formato de imagem inválido.';
        }
    }

    // Atualizar dados
    if (empty($error)) {
        $pdo->prepare("UPDATE users SET display_name = ?, bio = ? WHERE id = ?")
            ->execute([$displayName, $bio, $_SESSION['user_id']]);

        if (empty($success)) {
            $success = 'Perfil atualizado com sucesso!';
        }
    }

    // Recarregar dados
    $user = getUserData($pdo, $_SESSION['user_id']);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SEFF - Editar Perfil</title>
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
        <div class="post-creator" style="max-width: 600px; margin: 2rem auto;">
            <h1 class="section-title">✏️ Editar Perfil</h1>

            <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="post-form">
                <div class="form-group">
                    <label>Avatar Atual</label>
                    <div class="current-avatar">
                        <img src="../<?php echo $user['avatar']; ?>" alt="Avatar" style="width: 100px; height: 100px; border-radius: 16px; border: 3px solid var(--primary);">
                    </div>
                    <div class="upload-area" id="avatar-upload">
                        <span class="upload-icon">📤</span>
                        <span class="upload-text">Clique para alterar avatar</span>
                        <input type="file" name="avatar" accept="image/*" id="avatar-input">
                    </div>
                </div>

                <div class="form-group">
                    <label>Nome de Exibição</label>
                    <input type="text" name="display_name" value="<?php echo htmlspecialchars($user['display_name'] ?? ''); ?>" 
                           class="input-field" placeholder="Seu nome público">
                </div>

                <div class="form-group">
                    <label>Bio</label>
                    <textarea name="bio" rows="4" placeholder="Conte um pouco sobre você..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                </div>

                <div class="form-group">
                    <label>Alterar Senha (opcional)</label>
                    <input type="password" name="current_password" class="input-field" placeholder="Senha atual">
                    <input type="password" name="new_password" class="input-field" placeholder="Nova senha" style="margin-top: 0.5rem;">
                </div>

                <button type="submit" class="btn btn-primary btn-large">💾 Salvar Alterações</button>
            </form>
        </div>
    </main>

    <script>
        document.getElementById('avatar-upload').addEventListener('click', () => {
            document.getElementById('avatar-input').click();
        });
    </script>
</body>
</html>
