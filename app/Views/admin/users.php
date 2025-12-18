<div class="d-flex justify-between align-center mb-20">
    <h2 class="m-0 text-main">Gebruikers Beheer</h2>
    <a href="<?= APP_URL ?>/admin/users/create" class="btn btn-primary">
        <i class="fa-solid fa-user-plus"></i> Nieuwe Gebruiker
    </a>
</div>

<div class="chart-box p-0 overflow-hidden">
    <div class="admin-table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Gebruiker</th>
                    <th>Email</th>
                    <th>Rol</th>
                    <th>Opslag</th>
                    <th class="text-right">Acties</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $user): ?>
                <tr>
                    <td>#<?= $user['id'] ?></td>
                    <td>
                        <div class="admin-user-cell">
                            <img src="<?= APP_URL ?>/assets/uploads/users/<?= $user['avatar_path'] ?? 'default.png' ?>" 
                                 class="rounded-circle img-cover"
                                 style="width:36px; height:36px;"
                                 onerror="this.src='https://ui-avatars.com/api/?name=<?= $user['username'] ?>&background=random'">
                            
                            <div>
                                <div class="font-bold text-main"><?= htmlspecialchars($user['username']) ?></div>
                                <div class="small text-muted"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($user['email']) ?></td>
                    <td>
                        <?php if($user['role'] === 'admin'): ?>
                            <span class="badge badge-admin">Admin</span>
                        <?php else: ?>
                            <span class="badge badge-user">User</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="font-medium"><?= round($user['used_storage'] / 1024 / 1024, 2) ?> MB</span>
                        <div class="small text-muted">van <?= round($user['storage_limit'] / 1024 / 1024) ?> MB</div>
                    </td>
                    <td class="text-right">
                        <a href="<?= APP_URL ?>/admin/users/edit?id=<?= $user['id'] ?>" class="btn btn-secondary btn-sm" title="Bewerken">
                            <i class="fa-solid fa-pen"></i>
                        </a>
                        <?php if($user['id'] != $_SESSION['user_id']): ?>
                            <button class="btn btn-secondary btn-sm text-danger" 
                                    onclick="if(confirm('Weet je zeker dat je deze gebruiker wilt verwijderen?')) location.href='<?= APP_URL ?>/admin/users/delete?id=<?= $user['id'] ?>'"
                                    title="Verwijderen">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>