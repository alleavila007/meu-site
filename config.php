```php
<?php
// SEFF - Sistema de Entretenimento e Fidelização de Fãs
// Configuração Principal

define('DB_HOST', 'sql111.byetcluster.com');
define('DB_USER', 'b11_41847480');
define('DB_PASS', 'chuvisco');
define('DB_NAME', 'b11_41847480_seff');
define('SITE_URL', 'https://6ix7.byethost11.com');
define('SITE_NAME', 'SEFF');

// Configurações de Limites
define('MAX_PHOTO_POSTS_PER_DAY', 2);
define('MAX_TEXT_POSTS_PER_DAY', 5);
define('ADMIN_DAILY_POINTS_LIMIT', 600);
define('ADMIN_DAILY_STARS_LIMIT', 100);
define('POINTS_PER_POST', 2);
define('STARS_PER_INTERACTION', 1);
define('STAR_BONUS_THRESHOLD', 5);
define('STAR_BONUS_POINTS', 5);

// Configurações de Reset (meia-noite BRT)
define('RESET_HOUR', '00:00:00');
define('TIMEZONE', 'America/Sao_Paulo');

// Credenciais Mestre
define('MASTER_DEFAULT_USER', 'Alleavila');
define('MASTER_DEFAULT_PASS', 'chuvisco');

// Sessão - Configurações de segurança
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_httponly', 1);

if(isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on'){
    ini_set('session.cookie_secure', 1);
} else {
    ini_set('session.cookie_secure', 0);
}

ini_set('session.gc_maxlifetime', 3600);

session_start();

date_default_timezone_set(TIMEZONE);

// Regenerar sessão
if (
    isset($_SESSION['last_regenerate']) &&
    (time() - $_SESSION['last_regenerate'] > 300)
) {
    session_regenerate_id(true);
    $_SESSION['last_regenerate'] = time();
}

// Conexão PDO
try {

    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {

    die("Erro de conexão: " . $e->getMessage());

}

// Função sanitize
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Redirecionamento
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// Login
function isLogged() {
    return isset($_SESSION['user_id']);
}

// Admin
function isAdmin() {
    return isset($_SESSION['role']) &&
           in_array($_SESSION['role'], ['admin', 'master']);
}

// Master
function isMaster() {
    return isset($_SESSION['role']) &&
           $_SESSION['role'] === 'master';
}

// Dados usuário
function getUserData($pdo, $userId) {

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);

    return $stmt->fetch();
}

// Configurações
function getSetting($pdo, $key) {

    $stmt = $pdo->prepare("SELECT value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);

    $result = $stmt->fetch();

    return $result ? $result['value'] : null;
}

function setSetting($pdo, $key, $value) {

    $stmt = $pdo->prepare("
        INSERT INTO settings (setting_key, value)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE value = ?
    ");

    $stmt->execute([$key, $value, $value]);
}

// Reset diário admins
function checkAdminDailyReset($pdo) {

    $today = date('Y-m-d');

    $lastReset = getSetting($pdo, 'last_admin_reset');

    if ($lastReset !== $today) {

        $pdo->exec("
            UPDATE users
            SET
                daily_points_given = 0,
                daily_stars_given = 0
            WHERE role IN ('admin', 'master')
        ");

        setSetting($pdo, 'last_admin_reset', $today);
    }
}

// Patentes
function getRankInfo($points) {

    $ranks = [

        [
            'name' => 'Starter',
            'min' => 0,
            'max' => 99,
            'icon' => '⭐'
        ],

        [
            'name' => 'Neon',
            'min' => 100,
            'max' => 199,
            'icon' => '⚡'
        ],

        [
            'name' => 'Shadow',
            'min' => 200,
            'max' => 299,
            'icon' => '🌑'
        ],

        [
            'name' => 'Dominator',
            'min' => 300,
            'max' => 399,
            'icon' => '👑'
        ],

        [
            'name' => 'Elite Force',
            'min' => 400,
            'max' => 599,
            'icon' => '🔥'
        ],

        [
            'name' => 'Legend',
            'min' => 600,
            'max' => 799,
            'icon' => '💎'
        ],

        [
            'name' => 'Infinity',
            'min' => 800,
            'max' => 999999,
            'icon' => '∞'
        ]
    ];

    foreach ($ranks as $rank) {

        if (
            $points >= $rank['min'] &&
            $points <= $rank['max']
        ) {
            return $rank;
        }
    }

    return $ranks[0];
}

// Limites de posts
function checkUserPostLimits($pdo, $userId) {

    $today = date('Y-m-d');

    $stmt = $pdo->prepare("
        SELECT
            COUNT(CASE WHEN type='photo' THEN 1 END) as photo_count,
            COUNT(CASE WHEN type='text' THEN 1 END) as text_count
        FROM posts
        WHERE user_id = ?
        AND DATE(created_at) = ?
    ");

    $stmt->execute([$userId, $today]);

    return $stmt->fetch();
}

// Verificar manutenção
$maintenance = getSetting($pdo, 'maintenance_mode');

if (
    $maintenance === '1' &&
    (
        !isset($_SESSION['role']) ||
        $_SESSION['role'] !== 'master'
    )
) {

    if (basename($_SERVER['PHP_SELF']) !== 'login.php') {

        http_response_code(503);

        die('
        <h1 style="text-align:center;color:#00f0ff;font-family:Arial;">
        🔧 MANUTENÇÃO
        </h1>

        <p style="text-align:center;">
        O SEFF está em manutenção.
        </p>
        ');
    }
}
?>
```
