# 🎮 SEFF - Sistema de Entretenimento e Fidelização de Fãs

## Rede Social Gamer Profissional

---

## 📋 Índice

1. [Requisitos](#requisitos)
2. [Instalação](#instalação)
3. [Configuração do Banco de Dados](#configuração-do-banco-de-dados)
4. [Configuração do Sistema](#configuração-do-sistema)
5. [Estrutura de Arquivos](#estrutura-de-arquivos)
6. [Funcionalidades](#funcionalidades)
7. [Sistema de Ranks](#sistema-de-ranks)
8. [Permissões de Admin](#permissões-de-admin)
9. [Segurança](#segurança)
10. [Solução de Problemas](#solução-de-problemas)

---

## 🔧 Requisitos

### Servidor
- **PHP**: Versão 7.4 ou superior (recomendado 8.0+)
- **MySQL/MariaDB**: Versão 5.7 ou superior
- **Apache/Nginx**: Com suporte a mod_rewrite
- **SSL**: Recomendado para produção (HTTPS)

### Extensões PHP Necessárias
```
- PDO (com suporte a MySQL)
- GD ou ImageMagick (para processamento de imagens)
- mbstring
- json
- session
- fileinfo
```

### Verificar Extensões
```bash
php -m | grep -E "pdo|gd|mbstring|json|fileinfo"
```

---

## 🚀 Instalação

### Passo 1: Upload dos Arquivos

1. Faça o upload de todos os arquivos para a pasta raiz do seu servidor web:
   ```
   /public_html/seff/
   ou
   /var/www/html/seff/
   ```

2. Certifique-se de que as seguintes pastas tenham permissão de escrita (chmod 755 ou 777):
   ```
   assets/uploads/
   assets/avatars/
   assets/banners/
   assets/backgrounds/
   ```

### Passo 2: Criar Banco de Dados

1. Acesse o phpMyAdmin ou use o terminal MySQL
2. Execute o arquivo `database.sql`:

```bash
# Via terminal
mysql -u seu_usuario -p < database.sql

# Ou via phpMyAdmin
# Importe o arquivo database.sql pela interface
```

O script irá:
- Criar o banco de dados `seff_database`
- Criar todas as tabelas necessárias
- Inserir o usuário mestre padrão
- Configurar as configurações iniciais

### Passo 3: Configurar Conexão com Banco

Edite o arquivo `config.php`:

```php
// Localize estas linhas e altere conforme seu servidor
define('DB_HOST', 'localhost');        // Host do banco
define('DB_USER', 'seff_user');        // Usuário do banco
define('DB_PASS', 'seff_password');    // Senha do banco
define('DB_NAME', 'seff_database');    // Nome do banco

// URL do site (importante para links e redirecionamentos)
define('SITE_URL', 'https://seusite.com');
```

### Passo 4: Configurar Credenciais Mestre (Opcional)

Por padrão, o sistema vem configurado com:
- **Usuário**: `Alleavila`
- **Senha**: `chuvisco`

**IMPORTANTE**: Altere a senha do mestre após o primeiro login no painel de administração!

---

## 🗄️ Configuração do Banco de Dados

### Tabelas Criadas

| Tabela | Descrição |
|--------|-----------|
| `users` | Usuários do sistema |
| `posts` | Posts dos usuários |
| `likes` | Curtidas em posts |
| `comments` | Comentários em posts |
| `chat_general` | Mensagens do chat geral |
| `chat_private` | Mensagens privadas |
| `banners` | Banners disponíveis |
| `site_backgrounds` | Backgrounds do site |
| `follows` | Relacionamentos de follow |
| `notifications` | Notificações |
| `admin_logs` | Logs de atividades admin |
| `settings` | Configurações do sistema |

### Dados Iniciais

O script SQL já insere:
- Usuário mestre `Alleavila`
- Configurações padrão
- 3 banners de exemplo

---

## ⚙️ Configuração do Sistema

### Limites e Regras (config.php)

```php
// Limites de posts por dia
define('MAX_PHOTO_POSTS_PER_DAY', 2);
define('MAX_TEXT_POSTS_PER_DAY', 5);

// Limites de distribuição admin
define('ADMIN_DAILY_POINTS_LIMIT', 600);
define('ADMIN_DAILY_STARS_LIMIT', 100);

// Recompensas
define('POINTS_PER_POST', 2);           // Pontos por post/interação
define('STARS_PER_INTERACTION', 1);     // Estrelas por interação
define('STAR_BONUS_THRESHOLD', 5);      // Estrelas para bônus
define('STAR_BONUS_POINTS', 5);         // Pontos de bônus

// Reset diário (meia-noite BRT)
define('RESET_HOUR', '00:00:00');
define('TIMEZONE', 'America/Sao_Paulo');
```

### Configurações via Painel Admin

Acesse `/admin/panel.php` após logar como mestre para:
- Alterar credenciais do mestre
- Gerenciar backgrounds do site
- Configurar animações

---

## 📁 Estrutura de Arquivos

```
seff/
├── .htaccess                 # Configurações de segurança
├── config.php                # Configuração principal
├── database.sql              # Script do banco de dados
├── index.php                 # Página inicial
├── login.php                 # Tela de login
├── logout.php                # Logout
│
├── admin/
│   └── panel.php             # Painel de administração
│
├── api/
│   ├── ajax_handler.php      # Handler AJAX do admin
│   ├── comments.php          # API de comentários
│   ├── follow.php            # API de follow
│   ├── like.php              # API de curtidas
│   └── online.php            # API de usuários online
│
├── assets/
│   ├── css/
│   │   ├── style.css         # CSS principal
│   │   ├── login.css         # CSS do login
│   │   ├── profile.css       # CSS do perfil
│   │   ├── admin.css         # CSS do admin
│   │   ├── chat.css          # CSS dos chats
│   │   ├── post.css          # CSS de posts
│   │   └── animations.css    # Animações
│   │
│   ├── js/
│   │   ├── main.js           # JavaScript principal
│   │   ├── admin.js          # JavaScript do admin
│   │   └── profile.js        # JavaScript do perfil
│   │
│   ├── images/               # Imagens do sistema
│   ├── uploads/              # Uploads de posts
│   ├── avatars/              # Avatares dos usuários
│   ├── banners/              # Banners do admin
│   └── backgrounds/          # Backgrounds do site/perfil
│
├── chat/
│   ├── general.php           # Chat geral
│   └── private.php           # Chat privado
│
├── post/
│   └── create.php            # Criar posts
│
└── profile/
    ├── view.php              # Visualizar perfil
    ├── edit.php              # Editar perfil
    ├── banner_select.php     # Selecionar banner
    └── bg_upload.php         # Upload de background
```

---

## 🎯 Funcionalidades

### Para Usuários
- ✅ Login seguro com sessões
- ✅ Feed de posts com destaques
- ✅ Criar posts (2 fotos + 5 textos por dia)
- ✅ Sistema de curtidas e comentários
- ✅ Chat geral e privado
- ✅ Perfil personalizado com:
  - Banner do admin
  - Avatar personalizado
  - Background do perfil
  - Bio
  - Últimos 7 posts
- ✅ Sistema de seguir usuários
- ✅ Sistema de ranks e patentes
- ✅ Estrelas e pontos por interação

### Para Admins
- ✅ Painel de controle completo
- ✅ Criar usuários
- ✅ Enviar pontos e estrelas (limite diário)
- ✅ Gerenciar banners (públicos/privados)
- ✅ Gerenciar backgrounds do site
- ✅ Logs de atividades
- ✅ Excluir usuários (sem cargo)

### Para Mestre
- ✅ Todos os privilégios de admin
- ✅ Criar outros admins
- ✅ Excluir qualquer usuário
- ✅ Recursos ilimitados
- ✅ Alterar credenciais do mestre
- ✅ Gerenciar admins

---

## 🏆 Sistema de Ranks

| Rank | Pontos | Ícone |
|------|--------|-------|
| Starter | 0-99 | ⭐ |
| Neon | 100-199 | ⚡ |
| Shadow | 200-299 | 🌑 |
| Dominator | 300-399 | 👑 |
| Elite Force | 400-599 | 🔥 |
| Legend | 600-799 | 💎 |
| Infinity | 800+ | ∞ |

### Como Ganhar Pontos
- Criar post: +2 pontos
- Interagir (curtir, comentar, chat): +2 pontos
- Bônus: A cada 5 estrelas = +5 pontos extras

### Como Ganhar Estrelas
- Cada interação: +1 estrela
- Recebidas de admins

---

## 👑 Permissões de Admin

### Admin Padrão
- Criar usuários
- Enviar até 600 pontos/dia
- Enviar até 100 estrelas/dia
- Excluir usuários comuns
- Gerenciar banners
- Gerenciar backgrounds

### Mestre
- Todos os privilégios do admin
- Criar/deletar admins
- Excluir qualquer usuário
- Recursos ilimitados
- Alterar credenciais mestre
- Reset automático às 00:00 BRT

---

## 🔒 Segurança

### Medidas Implementadas
1. **Senhas hasheadas** com bcrypt
2. **Sessões regeneradas** após login
3. **Sanitização** de inputs
4. **Prepared statements** contra SQL Injection
5. **Validação** de uploads de imagem
6. **Limites diários** de posts
7. **Logs** de atividades admin
8. **Proteção** de arquivos sensíveis (.htaccess)

### Recomendações Adicionais
- Mantenha PHP atualizado
- Use HTTPS em produção
- Faça backups regulares do banco
- Monitore os logs de admin
- Altere senha do mestre periodicamente

---

## 🔧 Solução de Problemas

### Erro de Conexão com Banco
```
Verifique:
1. DB_HOST está correto (tente '127.0.0.1' ou 'localhost')
2. Usuário e senha do banco estão corretos
3. O banco seff_database foi criado
4. O usuário tem permissões no banco
```

### Erro de Upload
```
Verifique:
1. Pastas uploads/, avatars/, banners/, backgrounds/ existem
2. Permissões são 755 ou 777
3. Tamanho do arquivo não excede limites do PHP
4. Formato é JPG, PNG, GIF ou WEBP
```

### Sessão Expirando Rápido
```php
// No php.ini ou .htaccess:
session.gc_maxlifetime = 3600  // 1 hora
session.cookie_lifetime = 3600
```

### Reset Diário Não Funciona
```
Verifique:
1. TIMEZONE está como 'America/Sao_Paulo'
2. Cron job configurado (opcional)
3. Usuários acessam o site (reset é verificado no carregamento)
```

---

## 📞 Suporte

Para dúvidas ou problemas:
1. Verifique os logs de erro do PHP
2. Consulte a tabela `admin_logs`
3. Verifique a configuração em `config.php`

---

## 📝 Licença

Sistema desenvolvido exclusivamente para a comunidade SEFF.

---

**Versão**: 1.0.0
**Data**: 2026
**Desenvolvedor**: Sistema SEFF
