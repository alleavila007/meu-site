<?php
require_once '../config.php';

if (!isAdmin()) {
    redirect('../index.php');
}

checkAdminDailyReset($pdo);

$master = getUserData($pdo, $_SESSION['user_id']);
$isMaster = isMaster();

// Estatísticas
$stats = [
    'users' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn(),
    'admins' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn(),
    'posts' => $pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn(),
    'online' => $pdo->query("SELECT COUNT(*) FROM users WHERE last_login >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)")->fetchColumn()
];

// Buscar usuários
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 50")->fetchAll();

// Buscar banners
$banners = $pdo->query("SELECT b.*, u.username as creator_name FROM banners b LEFT JOIN users u ON b.created_by = u.id ORDER BY b.created_at DESC")->fetchAll();

// Buscar backgrounds
$backgrounds = $pdo->query("SELECT * FROM site_backgrounds ORDER BY created_at DESC")->fetchAll();

// Limites do admin atual
$adminLimits = $pdo->prepare("SELECT daily_points_given, daily_stars_given FROM users WHERE id = ?");
$adminLimits->execute([$_SESSION['user_id']]);
$limits = $adminLimits->fetch();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SEFF - Painel Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;700;900&family=Rajdhani:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">
            <span class="logo-seff">SEFF</span>
            <span class="logo-sub">PAINEL ADMIN</span>
        </div>
        <div class="nav-links">
            <a href="../index.php">🏠 Home</a>
            <a href="../profile/view.php?id=<?php echo $_SESSION['user_id']; ?>">👤 Perfil</a>
            <a href="../logout.php" class="logout-btn">Sair</a>
        </div>
        <div class="nav-user">
            <div class="user-stats">
                <span class="stat-points">⚡ <?php echo $master['daily_points_given']; ?>/<?php echo ADMIN_DAILY_POINTS_LIMIT; ?> PTS (Hoje)</span>
                <span class="stat-stars stars-admin">⭐ <?php echo $master['daily_stars_given']; ?>/<?php echo ADMIN_DAILY_STARS_LIMIT; ?> EST (Hoje)</span>
            </div>
        </div>
    </nav>

    <main class="admin-main">
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-number"><?php echo $stats['users']; ?></div>
                <div class="stat-label">Usuários</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⚡</div>
                <div class="stat-number"><?php echo $stats['admins']; ?></div>
                <div class="stat-label">Admins</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📝</div>
                <div class="stat-number"><?php echo $stats['posts']; ?></div>
                <div class="stat-label">Posts</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🟢</div>
                <div class="stat-number"><?php echo $stats['online']; ?></div>
                <div class="stat-label">Online</div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="admin-tabs">
            <button class="tab-btn active" onclick="showTab('users')">👥 Usuários</button>
            <button class="tab-btn" onclick="showTab('create')">➕ Criar Usuário</button>
            <button class="tab-btn" onclick="showTab('banners')">🎨 Banners</button>
            <button class="tab-btn" onclick="showTab('backgrounds')">🖼️ Backgrounds</button>
            <?php if ($isMaster): ?>
            <button class="tab-btn" onclick="showTab('admins')">⚡ Gerenciar Admins</button>
            <button class="tab-btn" onclick="showTab('master')">👑 Config Mestre</button>
            <?php endif; ?>
            <button class="tab-btn" onclick="showTab('logs')">📋 Logs</button>
        </div>

        <!-- Tab: Usuários -->
        <div id="tab-users" class="tab-content active">
            <h2 class="section-title">Gerenciar Usuários</h2>
            <div class="users-table-wrapper">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Usuário</th>
                            <th>Nome</th>
                            <th>Role</th>
                            <th>Pontos</th>
                            <th>Estrelas</th>
                            <th>Posts Hoje</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?php echo $u['id']; ?></td>
                            <td>
                                <a href="../profile/view.php?id=<?php echo $u['id']; ?>" target="_blank">
                                    @<?php echo $u['username']; ?>
                                </a>
                            </td>
                            <td><?php echo $u['display_name'] ?: '-'; ?></td>
                            <td>
                                <span class="role-tag role-<?php echo $u['role']; ?>">
                                    <?php echo strtoupper($u['role']); ?>
                                </span>
                            </td>
                            <td><?php echo $u['points']; ?></td>
                            <td><?php echo $u['stars']; ?></td>
                            <td>
                                📷 <?php echo $u['photo_posts_today']; ?> | 
                                📝 <?php echo $u['text_posts_today']; ?>
                            </td>
                            <td class="actions">
                                <button class="action-icon" onclick="openPointsModal(<?php echo $u['id']; ?>, '<?php echo $u['username']; ?>')" title="Enviar Pontos/Estrelas">
                                    ⚡
                                </button>
                                <?php if ($isMaster || ($u['role'] === 'user' && !$isMaster === false)): ?>
                                <button class="action-icon delete" onclick="deleteUser(<?php echo $u['id']; ?>)" title="Excluir">
                                    🗑️
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab: Criar Usuário -->
        <div id="tab-create" class="tab-content">
            <h2 class="section-title">Criar Novo Usuário</h2>
            <form class="admin-form" id="create-user-form">
                <div class="form-row">
                    <div class="form-group">
                        <label>Usuário *</label>
                        <input type="text" name="username" required placeholder="Nome de usuário">
                    </div>
                    <div class="form-group">
                        <label>Senha *</label>
                        <input type="password" name="password" required placeholder="Senha inicial">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Nome de Exibição</label>
                        <input type="text" name="display_name" placeholder="Nome público">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" placeholder="email@exemplo.com">
                    </div>
                </div>
                <div class="form-group">
                    <label>Função</label>
                    <select name="role">
                        <option value="user">Usuário Padrão</option>
                        <?php if ($isMaster): ?>
                        <option value="admin">Administrador</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Pontos Iniciais</label>
                    <input type="number" name="points" value="0" min="0">
                </div>
                <div class="form-group">
                    <label>Estrelas Iniciais</label>
                    <input type="number" name="stars" value="0" min="0">
                </div>
                <button type="submit" class="btn btn-primary">➕ Criar Usuário</button>
            </form>
        </div>

        <!-- Tab: Banners -->
        <div id="tab-banners" class="tab-content">
            <h2 class="section-title">Gerenciar Banners</h2>

            <form class="admin-form" id="upload-banner-form" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Nome do Banner</label>
                    <input type="text" name="name" required placeholder="Ex: Banner Elite 2024">
                </div>
                <div class="form-group">
                    <label>Imagem do Banner</label>
                    <input type="file" name="banner_image" accept="image/*" required>
                </div>
                <div class="form-group">
                    <label>Visibilidade</label>
                    <select name="visibility" id="banner-visibility">
                        <option value="public">Público (Todos)</option>
                        <option value="private">Privado (Selecionar Usuários)</option>
                    </select>
                </div>
                <div class="form-group" id="private-users" style="display:none;">
                    <label>Usuários Permitidos (IDs separados por vírgula)</label>
                    <input type="text" name="allowed_users" placeholder="1, 5, 10">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Efeito Estrela</label>
                        <select name="star_effect">
                            <option value="none">Nenhum</option>
                            <option value="gold">Dourado</option>
                            <option value="silver">Prateado</option>
                            <option value="red">Vermelho</option>
                            <option value="blue">Azul</option>
                            <option value="green">Verde</option>
                            <option value="purple">Roxo</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Efeito Glow</label>
                        <select name="glow_effect">
                            <option value="none">Nenhum</option>
                            <option value="neon_red">Neon Vermelho</option>
                            <option value="neon_blue">Neon Azul</option>
                            <option value="neon_green">Neon Verde</option>
                            <option value="neon_purple">Neon Roxo</option>
                            <option value="neon_gold">Neon Dourado</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">📤 Upload Banner</button>
            </form>

            <h3 class="sub-title">Banners Existentes</h3>
            <div class="banners-grid">
                <?php foreach ($banners as $b): ?>
                <div class="banner-card">
                    <img src="../<?php echo $b['image_path']; ?>" alt="<?php echo $b['name']; ?>">
                    <div class="banner-info">
                        <h4><?php echo $b['name']; ?></h4>
                        <span class="visibility-badge <?php echo $b['visibility']; ?>">
                            <?php echo $b['visibility'] === 'public' ? '🌍 Público' : '🔒 Privado'; ?>
                        </span>
                        <div class="banner-effects">
                            <span>⭐ <?php echo $b['star_effect']; ?></span>
                            <span>✨ <?php echo $b['glow_effect']; ?></span>
                        </div>
                        <button class="btn btn-danger btn-sm" onclick="deleteBanner(<?php echo $b['id']; ?>)">🗑️ Excluir</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Tab: Backgrounds -->
        <div id="tab-backgrounds" class="tab-content">
            <h2 class="section-title">Backgrounds do Site</h2>

            <form class="admin-form" id="upload-bg-form" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Nome</label>
                    <input type="text" name="name" placeholder="Nome do background">
                </div>
                <div class="form-group">
                    <label>Imagem de Fundo</label>
                    <input type="file" name="bg_image" accept="image/*" required>
                </div>
                <div class="form-group">
                    <label>Animação</label>
                    <select name="animation">
                        <option value="none">Nenhuma</option>
                        <option value="particles">Partículas</option>
                        <option value="neon">Neon</option>
                        <option value="rain">Chuva</option>
                        <option value="snow">Neve</option>
                        <option value="fireworks">Fogos</option>
                    </select>
                </div>
                <div class="form-check">
                    <input type="checkbox" name="is_active" id="bg-active">
                    <label for="bg-active">Ativar imediatamente</label>
                </div>
                <button type="submit" class="btn btn-primary">📤 Upload Background</button>
            </form>

            <h3 class="sub-title">Backgrounds Existentes</h3>
            <div class="banners-grid">
                <?php foreach ($backgrounds as $bg): ?>
                <div class="banner-card <?php echo $bg['is_active'] ? 'active-bg' : ''; ?>">
                    <img src="../<?php echo $bg['image_path']; ?>" alt="<?php echo $bg['name']; ?>">
                    <div class="banner-info">
                        <h4><?php echo $bg['name'] ?: 'Sem nome'; ?></h4>
                        <span class="anim-badge">🎬 <?php echo $bg['animation_type']; ?></span>
                        <?php if ($bg['is_active']): ?>
                        <span class="active-badge">✅ Ativo</span>
                        <?php endif; ?>
                        <div class="banner-actions">
                            <?php if (!$bg['is_active']): ?>
                            <button class="btn btn-secondary btn-sm" onclick="activateBg(<?php echo $bg['id']; ?>)">✅ Ativar</button>
                            <?php endif; ?>
                            <button class="btn btn-danger btn-sm" onclick="deleteBg(<?php echo $bg['id']; ?>)">🗑️</button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($isMaster): ?>
        <!-- Tab: Gerenciar Admins -->
        <div id="tab-admins" class="tab-content">
            <h2 class="section-title">Gerenciar Administradores</h2>
            <div class="users-table-wrapper">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Usuário</th>
                            <th>Nome</th>
                            <th>Criado em</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $admins = $pdo->query("SELECT * FROM users WHERE role = 'admin' ORDER BY created_at DESC")->fetchAll();
                        foreach ($admins as $a): 
                        ?>
                        <tr>
                            <td><?php echo $a['id']; ?></td>
                            <td>@<?php echo $a['username']; ?></td>
                            <td><?php echo $a['display_name'] ?: '-'; ?></td>
                            <td><?php echo date('d/m/Y', strtotime($a['created_at'])); ?></td>
                            <td>
                                <button class="action-icon delete" onclick="demoteAdmin(<?php echo $a['id']; ?>)">
                                    ⬇️ Rebaixar
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab: Config Mestre -->
        <div id="tab-master" class="tab-content">
            <h2 class="section-title">Configurações do Mestre</h2>
            <form class="admin-form" id="master-config-form">
                <div class="alert alert-info">
                    ⚠️ Alterar as credenciais do mestre afetará o login principal do sistema.
                </div>
                <div class="form-group">
                    <label>Novo Usuário Mestre</label>
                    <input type="text" name="master_username" value="<?php echo getSetting($pdo, 'master_username') ?: MASTER_DEFAULT_USER; ?>">
                </div>
                <div class="form-group">
                    <label>Nova Senha Mestre</label>
                    <input type="password" name="master_password" placeholder="Deixe em branco para manter atual">
                </div>
                <button type="submit" class="btn btn-primary">💾 Salvar Configurações</button>
            </form>
        </div>
        <?php endif; ?>

        <!-- Tab: Logs -->
        <div id="tab-logs" class="tab-content">
            <h2 class="section-title">Logs de Atividade</h2>
            <div class="users-table-wrapper">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Admin</th>
                            <th>Ação</th>
                            <th>Alvo</th>
                            <th>Detalhes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $logs = $pdo->query("SELECT l.*, a.username as admin_name, t.username as target_name 
                            FROM admin_logs l 
                            JOIN users a ON l.admin_id = a.id 
                            LEFT JOIN users t ON l.target_user_id = t.id 
                            ORDER BY l.created_at DESC LIMIT 100")->fetchAll();
                        foreach ($logs as $log):
                        ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($log['created_at'])); ?></td>
                            <td>@<?php echo $log['admin_name']; ?></td>
                            <td><?php echo $log['action']; ?></td>
                            <td><?php echo $log['target_name'] ? '@' . $log['target_name'] : '-'; ?></td>
                            <td><?php echo $log['details']; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal: Enviar Pontos/Estrelas -->
    <div id="points-modal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal()">&times;</span>
            <h3>Enviar Recursos para <span id="target-user"></span></h3>
            <form id="send-points-form">
                <input type="hidden" name="target_user_id" id="target-user-id">
                <div class="form-group">
                    <label>Pontos (Restante hoje: <?php echo ADMIN_DAILY_POINTS_LIMIT - $limits['daily_points_given']; ?>)</label>
                    <input type="number" name="points" min="0" max="<?php echo ADMIN_DAILY_POINTS_LIMIT - $limits['daily_points_given']; ?>" value="0">
                </div>
                <div class="form-group">
                    <label>Estrelas (Restante hoje: <?php echo ADMIN_DAILY_STARS_LIMIT - $limits['daily_stars_given']; ?>)</label>
                    <input type="number" name="stars" min="0" max="<?php echo ADMIN_DAILY_STARS_LIMIT - $limits['daily_stars_given']; ?>" value="0">
                </div>
                <button type="submit" class="btn btn-primary">⚡ Enviar</button>
            </form>
        </div>
    </div>

    <script src="../assets/js/admin.js"></script>
</body>
</html>
