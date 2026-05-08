// SEFF - JavaScript do Perfil

document.addEventListener('DOMContentLoaded', function() {
    // Follow/Unfollow
    const followBtn = document.getElementById('follow-btn');
    if (followBtn) {
        followBtn.addEventListener('click', function() {
            const userId = this.dataset.user;

            fetch('../api/follow.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'user_id=' + userId
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    this.textContent = data.following ? '✓ Seguindo' : '➕ Seguir';
                    this.classList.toggle('btn-secondary');
                    this.classList.toggle('btn-primary');
                }
            });
        });
    }
});
