<?php
require_once 'config.php';

if (isLogged()) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Preencha todos os campos!';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = TRUE");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Regenerar ID da sessão por segurança [^6^]
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['last_activity'] = time();

            // Atualizar último login
            $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);

            // Log de atividade
            $pdo->prepare("INSERT INTO admin_logs (admin_id, action, details) VALUES (?, 'login', 'Login realizado com sucesso')")
                ->execute([$user['id']]);

            redirect('index.php');
        } else {
            $error = 'Usuário ou senha incorretos!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SEFF - Login Gamer</title>
    <link rel="stylesheet" href="assets/css/login.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="login-container">
        <div class="login-bg"></div>
        <div class="particles" id="particles"></div>

        <div class="login-box">
            <div class="logo-area">
                <h1 class="logo-text">SEFF</h1>
                <div class="logo-glow"></div>
                <p class="logo-subtitle">GAMER NETWORK</p>
                <div class="cyber-line"></div>
            </div>

            <?php if ($error): ?>
            <div class="error-msg">
                <span class="error-icon">⚠️</span>
                <?php echo $error; ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="login-form">
                <div class="input-group">
                    <label class="input-label">
                        <span class="label-icon">👤</span>
                        USUÁRIO
                    </label>
                    <input type="text" name="username" class="input-field" 
                           placeholder="Digite seu usuário gamer" required 
                           autocomplete="username">
                    <div class="input-glow"></div>
                </div>

                <div class="input-group">
                    <label class="input-label">
                        <span class="label-icon">🔒</span>
                        SENHA
                    </label>
                    <input type="password" name="password" class="input-field" 
                           placeholder="••••••••" required 
                           autocomplete="current-password">
                    <div class="input-glow"></div>
                </div>

                <button type="submit" class="login-btn">
                    <span class="btn-text">ENTRAR NO JOGO</span>
                    <span class="btn-icon">🎮</span>
                    <div class="btn-glow"></div>
                </button>
            </form>

            <div class="login-footer">
                <p class="cyber-text">Sistema de Entretenimento e Fidelização de Fãs</p>
                <div class="version">v1.0.0</div>
            </div>
        </div>

        <div class="side-info">
            <div class="rank-showcase">
                <h3>RANKS DISPONÍVEIS</h3>
                <div class="ranks-list">
                    <div class="rank-item starter">
                        <span class="rank-stars">⭐</span>
                        <span class="rank-name">Starter</span>
                        <span class="rank-pts">100 pts</span>
                    </div>
                    <div class="rank-item neon">
                        <span class="rank-stars">⚡</span>
                        <span class="rank-name">Neon</span>
                        <span class="rank-pts">200 pts</span>
                    </div>
                    <div class="rank-item shadow">
                        <span class="rank-stars">🌑</span>
                        <span class="rank-name">Shadow</span>
                        <span class="rank-pts">300 pts</span>
                    </div>
                    <div class="rank-item dominator">
                        <span class="rank-stars">👑</span>
                        <span class="rank-name">Dominator</span>
                        <span class="rank-pts">400 pts</span>
                    </div>
                    <div class="rank-item elite">
                        <span class="rank-stars">🔥</span>
                        <span class="rank-name">Elite Force</span>
                        <span class="rank-pts">600 pts</span>
                    </div>
                    <div class="rank-item legend">
                        <span class="rank-stars">💎</span>
                        <span class="rank-name">Legend</span>
                        <span class="rank-pts">800 pts</span>
                    </div>
                    <div class="rank-item infinity">
                        <span class="rank-stars">∞</span>
                        <span class="rank-name">Infinity</span>
                        <span class="rank-pts">1000 pts</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Partículas animadas
        const particlesContainer = document.getElementById('particles');
        for (let i = 0; i < 50; i++) {
            const particle = document.createElement('div');
            particle.className = 'particle';
            particle.style.left = Math.random() * 100 + '%';
            particle.style.animationDuration = (Math.random() * 3 + 2) + 's';
            particle.style.animationDelay = Math.random() * 2 + 's';
            particlesContainer.appendChild(particle);
        }
    </script>
</body>
</html>
