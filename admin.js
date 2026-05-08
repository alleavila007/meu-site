// SEFF - JavaScript do Painel Admin

document.addEventListener('DOMContentLoaded', function() {
    // Tabs
    window.showTab = function(tabName) {
        document.querySelectorAll('.tab-content').forEach(tab => {
            tab.classList.remove('active');
        });
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('active');
        });

        document.getElementById('tab-' + tabName).classList.add('active');
        event.target.classList.add('active');
    };

    // Modal de pontos
    window.openPointsModal = function(userId, username) {
        document.getElementById('target-user-id').value = userId;
        document.getElementById('target-user').textContent = '@' + username;
        document.getElementById('points-modal').classList.add('active');
    };

    window.closeModal = function() {
        document.getElementById('points-modal').classList.remove('active');
    };

    // Criar usuário
    document.getElementById('create-user-form')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append('action', 'create_user');

        fetch('../api/ajax_handler.php', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert('Erro: ' + data.error);
            }
        });
    });

    // Enviar pontos
    document.getElementById('send-points-form')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append('action', 'send_points');

        fetch('../api/ajax_handler.php', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                closeModal();
                location.reload();
            } else {
                alert('Erro: ' + data.error);
            }
        });
    });

    // Upload banner
    document.getElementById('upload-banner-form')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append('action', 'upload_banner');

        fetch('../api/ajax_handler.php', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert('Erro: ' + data.error);
            }
        });
    });

    // Upload background
    document.getElementById('upload-bg-form')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append('action', 'upload_background');

        fetch('../api/ajax_handler.php', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert('Erro: ' + data.error);
            }
        });
    });

    // Config mestre
    document.getElementById('master-config-form')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append('action', 'update_master');

        fetch('../api/ajax_handler.php', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
            } else {
                alert('Erro: ' + data.error);
            }
        });
    });

    // Visibilidade do banner
    document.getElementById('banner-visibility')?.addEventListener('change', function() {
        const privateUsers = document.getElementById('private-users');
        privateUsers.style.display = this.value === 'private' ? 'block' : 'none';
    });
});

// Funções globais
function deleteUser(userId) {
    if (!confirm('Tem certeza que deseja excluir este usuário?')) return;

    const formData = new FormData();
    formData.append('action', 'delete_user');
    formData.append('user_id', userId);

    fetch('../api/ajax_handler.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            location.reload();
        } else {
            alert('Erro: ' + data.error);
        }
    });
}

function deleteBanner(bannerId) {
    if (!confirm('Excluir este banner?')) return;

    const formData = new FormData();
    formData.append('action', 'delete_banner');
    formData.append('banner_id', bannerId);

    fetch('../api/ajax_handler.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) location.reload();
    });
}

function activateBg(bgId) {
    const formData = new FormData();
    formData.append('action', 'activate_background');
    formData.append('bg_id', bgId);

    fetch('../api/ajax_handler.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) location.reload();
    });
}

function deleteBg(bgId) {
    if (!confirm('Excluir este background?')) return;

    const formData = new FormData();
    formData.append('action', 'delete_background');
    formData.append('bg_id', bgId);

    fetch('../api/ajax_handler.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) location.reload();
    });
}

function demoteAdmin(adminId) {
    if (!confirm('Rebaixar este admin para usuário?')) return;

    const formData = new FormData();
    formData.append('action', 'demote_admin');
    formData.append('admin_id', adminId);

    fetch('../api/ajax_handler.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) location.reload();
    });
}
