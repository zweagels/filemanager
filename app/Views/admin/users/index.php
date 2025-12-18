<div class="d-flex justify-between align-center mb-20">
    <div>
        <h2 class="m-0 text-main">Gebruikers Beheer</h2>
        <p class="text-muted small mt-5">Beheer accounts, wijs rollen toe en controleer opslag.</p>
    </div>
    <a href="<?= APP_URL ?>/admin/users/create" class="btn btn-primary">
        <i class="fa-solid fa-user-plus"></i> Nieuwe Gebruiker
    </a>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success mb-20">
        <i class="fa-solid fa-check-circle"></i> Actie succesvol uitgevoerd.
        <?php if(isset($_GET['count'])) echo "(" . htmlspecialchars($_GET['count']) . " items)"; ?>
    </div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger mb-20">
        <i class="fa-solid fa-exclamation-circle"></i> Er is een fout opgetreden. (<?= htmlspecialchars($_GET['error']) ?>)
    </div>
<?php endif; ?>

<form action="<?= APP_URL ?>/admin/users/bulk" method="POST" id="bulkForm">
    <input type="hidden" name="csrf_token" value="<?= Auth::getCsrfToken() ?>">
    <input type="hidden" name="action" id="bulkActionInput">

    <div class="chart-box p-10 mb-20 d-flex align-center gap-10" style="background: #f8f9fa; border:1px solid var(--border-color);">
        <i class="fa-solid fa-level-up-alt fa-rotate-90 text-muted ml-10"></i>
        <span class="text-muted small mr-10">Met geselecteerde:</span>
        
        <button type="button" class="btn btn-secondary btn-sm text-danger" onclick="submitBulk('delete')">
            <i class="fa-solid fa-trash"></i> Verwijderen
        </button>
        <button type="button" class="btn btn-secondary btn-sm" onclick="submitBulk('ban')">
            <i class="fa-solid fa-ban"></i> Blokkeren
        </button>
        <button type="button" class="btn btn-secondary btn-sm text-success" onclick="submitBulk('activate')">
            <i class="fa-solid fa-check"></i> Activeren
        </button>
    </div>

    <div class="chart-box p-0 overflow-hidden">
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width: 40px; text-align: center;">
                            <input type="checkbox" onclick="toggleAllUsers(this)">
                        </th>
                        <th>Gebruiker</th>
                        <th>Rol</th>
                        <th>Opslag</th>
                        <th>Status</th>
                        <th class="text-right">Acties</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($users as $user): ?>
                    <tr>
                        <td style="text-align: center;">
                            <?php if($user['id'] != Auth::id()): ?>
                                <input type="checkbox" name="selected_ids[]" value="<?= $user['id'] ?>" class="user-check">
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="admin-user-cell">
                                <img src="<?= APP_URL ?>/assets/uploads/users/<?= $user['avatar_path'] ?? 'default.png' ?>" 
                                     class="rounded-circle img-cover"
                                     style="width:36px; height:36px;"
                                     onerror="this.src='https://ui-avatars.com/api/?name=<?= $user['username'] ?>&background=random'">
                                
                                <div>
                                    <div class="font-bold text-main"><?= htmlspecialchars($user['username']) ?></div>
                                    <div class="small text-muted"><?= htmlspecialchars($user['email']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php 
                                $badgeClass = ($user['role_name'] === 'admin') ? 'badge-admin' : 'badge-user';
                                // Als het een custom rol is (geen system role), geef hem een neutrale kleur
                                if (!$user['is_system_role'] && $user['role_name'] !== 'editor') $badgeClass = 'badge-success'; 
                                if ($user['role_name'] === 'editor') $badgeClass = 'badge-user'; // Of eigen class
                            ?>
                            <span class="badge <?= $badgeClass ?>" style="background: <?= ($user['role_name'] === 'editor') ? '#f39c12' : '' ?>">
                                <?= ucfirst($user['role_name'] ?? 'Onbekend') ?>
                            </span>
                        </td>
                        <td>
                            <div class="d-flex flex-column">
                                <span class="font-medium"><?= formatBytes($user['used_storage']) ?></span>
                                <span class="small text-muted">van <?= ($user['storage_limit'] == -1) ? '∞' : formatBytes($user['storage_limit']) ?></span>
                            </div>
                        </td>
                        <td>
                            <?php if($user['status'] === 'active'): ?>
                                <span class="text-success small"><i class="fa-solid fa-circle" style="font-size:0.5rem;"></i> Actief</span>
                            <?php else: ?>
                                <span class="text-danger small"><i class="fa-solid fa-ban"></i> Geblokkeerd</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right">
                            <?php if($user['id'] != Auth::id()): ?>
                                <a href="<?= APP_URL ?>/admin/users/impersonate?id=<?= $user['id'] ?>" 
                                   class="btn btn-secondary btn-sm" 
                                   title="Inloggen als deze gebruiker"
                                   onclick="return confirm('Weet je zeker dat je wilt inloggen als <?= htmlspecialchars($user['username']) ?>?');">
                                    <i class="fa-solid fa-mask"></i>
                                </a>
                            <?php endif; ?>

                            <a href="<?= APP_URL ?>/admin/users/edit?id=<?= $user['id'] ?>" class="btn btn-secondary btn-sm" title="Bewerken">
                                <i class="fa-solid fa-pen"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</form>

<script>
    function toggleAllUsers(source) {
        const checkboxes = document.querySelectorAll('.user-check');
        checkboxes.forEach(cb => cb.checked = source.checked);
    }

    function submitBulk(action) {
        const checked = document.querySelectorAll('.user-check:checked').length;
        if (checked === 0) {
            alert("Selecteer eerst één of meer gebruikers.");
            return;
        }

        let msg = `Weet je zeker dat je ${checked} gebruikers wilt ${action === 'delete' ? 'verwijderen' : action}?`;
        if (action === 'delete') msg += "\nAlle bestanden van deze gebruikers worden ook verwijderd!";

        if (confirm(msg)) {
            document.getElementById('bulkActionInput').value = action;
            document.getElementById('bulkForm').submit();
        }
    }
</script>