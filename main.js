// SEFF - JavaScript Principal

document.addEventListener('DOMContentLoaded', function() {
    // Partículas de fundo
    createParticles();

    // Filtros do feed
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');

            const filter = this.dataset.filter;
            document.querySelectorAll('.post-card').forEach(post => {
                if (filter === 'all' || post.dataset.type === filter) {
                    post.style.display = 'block';
                } else {
                    post.style.display = 'none';
                }
            });
        });
    });

    // Like em posts
    document.querySelectorAll('.like-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const postId = this.dataset.post;
            const countSpan = this.querySelector('.count');

            fetch('api/like.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'post_id=' + postId
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    countSpan.textContent = data.likes;
                    this.classList.toggle('liked');
                }
            });
        });
    });

    // Comentários
    document.querySelectorAll('.comment-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const postId = this.dataset.post;
            const input = this.querySelector('input');
            const content = input.value.trim();

            if (!content) return;

            fetch('api/comment.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'post_id=' + postId + '&content=' + encodeURIComponent(content)
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    input.value = '';
                    loadComments(postId);
                }
            });
        });
    });
});

// Criar partículas
function createParticles() {
    const container = document.getElementById('particles-container');
    if (!container) return;

    for (let i = 0; i < 30; i++) {
        const particle = document.createElement('div');
        particle.className = 'particle';
        particle.style.left = Math.random() * 100 + '%';
        particle.style.animationDuration = (Math.random() * 5 + 5) + 's';
        particle.style.animationDelay = Math.random() * 5 + 's';
        particle.style.opacity = Math.random() * 0.5 + 0.2;
        container.appendChild(particle);
    }
}

// Toggle comentários
function toggleComments(postId) {
    const section = document.getElementById('comments-' + postId);
    if (section.style.display === 'none') {
        section.style.display = 'block';
        loadComments(postId);
    } else {
        section.style.display = 'none';
    }
}

// Carregar comentários
function loadComments(postId) {
    fetch('api/comments.php?post_id=' + postId)
    .then(r => r.json())
    .then(data => {
        const list = document.querySelector('#comments-' + postId + ' .comments-list');
        list.innerHTML = '';

        data.comments.forEach(c => {
            const div = document.createElement('div');
            div.className = 'comment-item';
            div.innerHTML = `
                <img src="${c.avatar}" alt="" class="comment-avatar">
                <div class="comment-body">
                    <a href="profile/view.php?id=${c.user_id}" class="comment-author">${c.username}</a>
                    <p class="comment-text">${c.content}</p>
                    <span class="comment-time">${c.created_at}</span>
                </div>
            `;
            list.appendChild(div);
        });
    });
}

// Atualizar online users
function updateOnlineUsers() {
    fetch('api/online.php')
    .then(r => r.json())
    .then(data => {
        const container = document.getElementById('online-users');
        if (container) {
            container.innerHTML = '';
            data.users.forEach(u => {
                const div = document.createElement('div');
                div.className = 'online-user';
                div.innerHTML = `
                    <img src="${u.avatar}" alt="">
                    <span>${u.username}</span>
                `;
                container.appendChild(div);
            });
        }
    });
}

// Atualizar a cada 30 segundos
setInterval(updateOnlineUsers, 30000);
if (document.getElementById('online-users')) {
    updateOnlineUsers();
}
