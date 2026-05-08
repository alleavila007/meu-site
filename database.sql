-- SEFF - Sistema de Entretenimento e Fidelização de Fãs
-- Banco de dados completo

-- Tabela de usuários
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    display_name VARCHAR(100),
    bio TEXT,
    avatar VARCHAR(255) DEFAULT 'default_avatar.png',
    banner_id INT DEFAULT NULL,
    profile_background VARCHAR(255) DEFAULT NULL,
    points INT DEFAULT 0,
    stars INT DEFAULT 0,
    role ENUM('user', 'admin', 'master') DEFAULT 'user',
    daily_points_given INT DEFAULT 0,
    daily_stars_given INT DEFAULT 0,
    photo_posts_today INT DEFAULT 0,
    text_posts_today INT DEFAULT 0,
    last_post_reset DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL
);

-- Tabela de configurações do site
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabela de banners
CREATE TABLE banners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    visibility ENUM('public', 'private') DEFAULT 'public',
    allowed_users TEXT DEFAULT NULL,
    star_effect ENUM('none', 'gold', 'silver', 'red', 'blue', 'green', 'purple') DEFAULT 'none',
    glow_effect ENUM('none', 'neon_red', 'neon_blue', 'neon_green', 'neon_purple', 'neon_gold') DEFAULT 'none',
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de posts
CREATE TABLE posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('text', 'photo') NOT NULL,
    content TEXT,
    image_path VARCHAR(255) DEFAULT NULL,
    likes_count INT DEFAULT 0,
    comments_count INT DEFAULT 0,
    is_highlighted BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de curtidas
CREATE TABLE likes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_like (post_id, user_id)
);

-- Tabela de comentários
CREATE TABLE comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de chat geral
CREATE TABLE chat_general (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de chats privados
CREATE TABLE chat_private (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de notificações
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    related_id INT DEFAULT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de backgrounds do site
CREATE TABLE site_backgrounds (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    image_path VARCHAR(255) NOT NULL,
    is_active BOOLEAN DEFAULT FALSE,
    animation_type ENUM('none', 'particles', 'neon', 'rain', 'snow', 'fireworks') DEFAULT 'none',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de logs dos admins
CREATE TABLE admin_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    target_user_id INT DEFAULT NULL,
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de follows
CREATE TABLE follows (
    id INT AUTO_INCREMENT PRIMARY KEY,
    follower_id INT NOT NULL,
    following_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_follow (follower_id, following_id)
);

-- Índices
CREATE INDEX idx_posts_user ON posts(user_id);
CREATE INDEX idx_posts_created ON posts(created_at);
CREATE INDEX idx_chat_general_created ON chat_general(created_at);

-- Usuário mestre padrão
INSERT INTO users (
    username,
    password,
    display_name,
    role,
    points,
    stars
) VALUES (
    'alleavila',
    '$2y$10$k7ykO.yohSQ/H6EgBKyjJeCTDFT.iZKX.XGb1UWnualfTBTq0L6bK',
    'Administrador Mestre',
    'master',
    99999,
    99999
);

-- Configurações padrão
INSERT INTO settings (setting_key, value) VALUES
('site_name', 'SEFF'),
('site_background', 'default'),
('site_animation', 'none'),
('maintenance_mode', '0'),
('max_photo_posts', '2'),
('max_text_posts', '5');

-- Banners padrão
INSERT INTO banners (
    name,
    image_path,
    visibility,
    star_effect,
    glow_effect
) VALUES
('Banner Gamer', 'default_banner.jpg', 'public', 'gold', 'neon_blue'),
('Banner Neon', 'neon_banner.jpg', 'public', 'silver', 'neon_purple');