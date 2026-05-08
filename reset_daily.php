#!/usr/bin/env php
<?php
/**
 * SEFF - Script de Cron para Reset Diário
 * Execute às 00:00 BRT todos os dias
 * 
 * Configuração no crontab:
 * 0 0 * * * /usr/bin/php /caminho/para/seff/cron/reset_daily.php
 */

require_once __DIR__ . '/../config.php';

echo "[SEFF] Iniciando reset diário...
";

// Resetar contadores de posts dos usuários
$pdo->exec("UPDATE users SET photo_posts_today = 0, text_posts_today = 0");
echo "[SEFF] ✓ Contadores de posts resetados
";

// Resetar limites diários dos admins
$pdo->exec("UPDATE users SET daily_points_given = 0, daily_stars_given = 0 WHERE role IN ('admin', 'master')");
echo "[SEFF] ✓ Limites de admin resetados
";

// Atualizar data do último reset
setSetting($pdo, 'last_admin_reset', date('Y-m-d'));
echo "[SEFF] ✓ Data de reset atualizada
";

// Limpar uploads antigos (mais de 30 dias)
$dirs = ['../assets/uploads/', '../assets/avatars/', '../assets/banners/'];
$now = time();
foreach ($dirs as $dir) {
    if (!is_dir($dir)) continue;
    foreach (glob($dir . '*') as $file) {
        if (is_file($file) && ($now - filemtime($file)) > (30 * 86400)) {
            @unlink($file);
        }
    }
}
echo "[SEFF] ✓ Uploads antigos limpos
";

echo "[SEFF] Reset diário concluído com sucesso!
";
?>
