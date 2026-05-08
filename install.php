<?php
/**
 * SEFF - Instalador Automático
 * Execute este arquivo uma vez para configurar o banco de dados
 * Depois delete-o por segurança
 */

$step = $_GET['step'] ?? 1;
$error = '';
$success = '';

// Verificar requisitos
function checkRequirements() {
    $requirements = [
        'PHP >= 7.4' => version_compare(PHP_VERSION, '7.4.0', '>='),
        'PDO MySQL' => extension_loaded('pdo_mysql'),
        'GD' => extension_loaded('gd'),
        'mbstring' => extension_loaded('mbstring'),
        'json' => extension_loaded('json'),
        'session' => extension_loaded('session'),
        'fileinfo' => extension_loaded('fileinfo'),
    ];
    return $requirements;
}

function checkWritable() {
    $dirs = [
        'assets/uploads',
        'assets/avatars',
        'assets/banners',
        'assets/backgrounds',
    ];
    $writable = [];
    foreach ($dirs as $dir) {
        $writable[$dir] = is_dir($dir) && is_writable($dir);
    }
    return $writable;
}

// Processar instalação
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step == 2) {
        $dbHost = $_POST['db_host'] ?? 'localhost';
        $dbUser = $_POST['db_user'] ?? '';
        $dbPass = $_POST['db_pass'] ?? '';
        $dbName = $_POST['db_name'] ?? 'seff_database';
        $siteUrl = $_POST['site_url'] ?? 'https://' . $_SERVER['HTTP_HOST'];

        try {
            // Testar conexão
            $pdo = new PDO("mysql:host=$dbHost;charset=utf8mb4", $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);

            // Criar banco
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$dbName`");

            // Executar SQL
            $sql = file_get_contents('database.sql');
            $pdo->exec($sql);

            // Atualizar config.php
            $config = file_get_contents('config.php');
            $config = str_replace("define('DB_HOST', 'localhost')", "define('DB_HOST', '$dbHost')", $config);
            $config = str_replace("define('DB_USER', 'seff_user')", "define('DB_USER', '$dbUser')", $config);
            $config = str_replace("define('DB_PASS', 'seff_password')", "define('DB_PASS', '$dbPass')", $config);
            $config = str_replace("define('DB_NAME', 'seff_database')", "define('DB_NAME', '$dbName')", $config);
            $config = str_replace("define('SITE_URL', 'https://seusite.com')", "define('SITE_URL', '$siteUrl')", $config);
            file_put_contents('config.php', $config);

            $success = 'Instalação concluída com sucesso!';
            $step = 3;

        } catch (Exception $e) {
            $error = 'Erro: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SEFF - Instalador</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0a0a0f 0%, #151520 100%);
            color: #e0e0e0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .install-box {
            background: #12121a;
            border: 2px solid #00f0ff;
            border-radius: 20px;
            padding: 3rem;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 0 40px rgba(0, 240, 255, 0.2);
        }
        h1 {
            color: #00f0ff;
            text-align: center;
            margin-bottom: 0.5rem;
            font-size: 2.5rem;
            text-shadow: 0 0 20px rgba(0, 240, 255, 0.5);
        }
        .subtitle {
            text-align: center;
            color: #888;
            margin-bottom: 2rem;
        }
        .step-indicator {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 2px solid #2a2a3a;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        .step.active {
            border-color: #00f0ff;
            background: rgba(0, 240, 255, 0.1);
            color: #00f0ff;
        }
        .step.done {
            border-color: #00ff88;
            background: rgba(0, 255, 136, 0.1);
            color: #00ff88;
        }
        .requirement {
            display: flex;
            justify-content: space-between;
            padding: 0.8rem;
            background: rgba(0, 0, 0, 0.3);
            border-radius: 8px;
            margin-bottom: 0.5rem;
        }
        .requirement.ok { border-left: 3px solid #00ff88; }
        .requirement.fail { border-left: 3px solid #ff0055; }
        .status { font-weight: bold; }
        .status.ok { color: #00ff88; }
        .status.fail { color: #ff0055; }
        .form-group {
            margin-bottom: 1.2rem;
        }
        label {
            display: block;
            color: #00f0ff;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        input {
            width: 100%;
            padding: 0.8rem;
            background: rgba(0, 0, 0, 0.3);
            border: 2px solid #2a2a3a;
            border-radius: 8px;
            color: #e0e0e0;
            font-size: 1rem;
        }
        input:focus {
            border-color: #00f0ff;
            outline: none;
        }
        .btn {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #00f0ff, #ff0055);
            border: none;
            border-radius: 8px;
            color: white;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.3s;
        }
        .btn:hover { transform: translateY(-2px); }
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        .alert-error { background: rgba(255, 0, 64, 0.1); border: 1px solid #ff0055; color: #ff0055; }
        .alert-success { background: rgba(0, 255, 136, 0.1); border: 1px solid #00ff88; color: #00ff88; }
        .warning-box {
            background: rgba(255, 204, 0, 0.1);
            border: 1px solid #ffcc00;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
            font-size: 0.9rem;
        }
        .credentials-box {
            background: rgba(0, 240, 255, 0.1);
            border: 2px solid #00f0ff;
            border-radius: 12px;
            padding: 1.5rem;
            margin: 1.5rem 0;
            text-align: center;
        }
        .credentials-box h3 {
            color: #00f0ff;
            margin-bottom: 1rem;
        }
        .credential-item {
            font-size: 1.2rem;
            margin: 0.5rem 0;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="install-box">
        <h1>SEFF</h1>
        <p class="subtitle">Instalador do Sistema</p>

        <div class="step-indicator">
            <div class="step <?php echo $step >= 1 ? 'done' : ''; ?> <?php echo $step == 1 ? 'active' : ''; ?>">1</div>
            <div class="step <?php echo $step >= 2 ? 'done' : ''; ?> <?php echo $step == 2 ? 'active' : ''; ?>">2</div>
            <div class="step <?php echo $step >= 3 ? 'done' : ''; ?> <?php echo $step == 3 ? 'active' : ''; ?>">3</div>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if ($step == 1): ?>
        <h3 style="margin-bottom: 1rem;">📋 Requisitos do Sistema</h3>

        <h4 style="margin: 1rem 0 0.5rem; color: #888;">Extensões PHP</h4>
        <?php foreach (checkRequirements() as $name => $ok): ?>
        <div class="requirement <?php echo $ok ? 'ok' : 'fail'; ?>">
            <span><?php echo $name; ?></span>
            <span class="status <?php echo $ok ? 'ok' : 'fail'; ?>"><?php echo $ok ? '✓ OK' : '✗ Faltando'; ?></span>
        </div>
        <?php endforeach; ?>

        <h4 style="margin: 1rem 0 0.5rem; color: #888;">Permissões de Pastas</h4>
        <?php foreach (checkWritable() as $dir => $ok): ?>
        <div class="requirement <?php echo $ok ? 'ok' : 'fail'; ?>">
            <span><?php echo $dir; ?></span>
            <span class="status <?php echo $ok ? 'ok' : 'fail'; ?>"><?php echo $ok ? '✓ Gravável' : '✗ Não gravável'; ?></span>
        </div>
        <?php endforeach; ?>

        <?php 
        $allOk = array_product(checkRequirements()) && array_product(checkWritable());
        if ($allOk): 
        ?>
        <a href="?step=2" class="btn" style="display: block; text-decoration: none; text-align: center; margin-top: 1.5rem;">Continuar →</a>
        <?php else: ?>
        <div class="alert alert-error" style="margin-top: 1rem;">
            Corrija os requisitos acima antes de continuar.
        </div>
        <?php endif; ?>

        <?php elseif ($step == 2): ?>
        <h3 style="margin-bottom: 1rem;">⚙️ Configuração do Banco de Dados</h3>

        <form method="POST">
            <div class="form-group">
                <label>Host do Banco</label>
                <input type="text" name="db_host" value="localhost" required>
            </div>
            <div class="form-group">
                <label>Usuário do Banco</label>
                <input type="text" name="db_user" placeholder="seu_usuario" required>
            </div>
            <div class="form-group">
                <label>Senha do Banco</label>
                <input type="password" name="db_pass" placeholder="sua_senha">
            </div>
            <div class="form-group">
                <label>Nome do Banco</label>
                <input type="text" name="db_name" value="seff_database" required>
            </div>
            <div class="form-group">
                <label>URL do Site</label>
                <input type="text" name="site_url" value="https://<?php echo $_SERVER['HTTP_HOST']; ?>" required>
            </div>
            <button type="submit" class="btn">🚀 Instalar SEFF</button>
        </form>

        <?php elseif ($step == 3): ?>
        <div class="credentials-box">
            <h3>👑 Credenciais do Mestre</h3>
            <div class="credential-item">👤 Usuário: <strong>Alleavila</strong></div>
            <div class="credential-item">🔒 Senha: <strong>chuvisco</strong></div>
        </div>

        <a href="login.php" class="btn" style="display: block; text-decoration: none; text-align: center;">🎮 Entrar no SEFF</a>

        <div class="warning-box">
            <strong>⚠️ Importante:</strong><br>
            1. Delete o arquivo <strong>install.php</strong> após a instalação<br>
            2. Altere a senha do mestre no primeiro login<br>
            3. Configure o cron job para reset diário (veja README.md)
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
