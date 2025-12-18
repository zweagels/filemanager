<div class="d-flex justify-between align-center mb-20">
    <div>
        <h2 class="m-0 text-main">Rollen & Rechten</h2>
        <p class="text-muted small mt-5">Bepaal wie wat mag doen in het systeem.</p>
    </div>
    <a href="<?= APP_URL ?>/admin/roles/create" class="btn btn-primary">
        <i class="fa-solid fa-plus"></i> Nieuwe Rol
    </a>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success mb-20">
        <i class="fa-solid fa-check-circle"></i> Actie succesvol uitgevoerd.
    </div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger mb-20">
        <i class="fa-solid fa-exclamation-circle"></i> Er ging iets mis. (Systeemrollen kunnen niet verwijderd worden).
    </div>
<?php endif; ?>

<div class="chart-box p-0 overflow-hidden">
    <div class="admin-table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Naam</th>
                    <th>Beschrijving</th>
                    <th>Gebruikers</th>
                    <th>Opslag Limiet</th>
                    <th class="text-right">Acties</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($roles as $role): ?>
                <tr>
                    <td>
                        <div class="d-flex align-center gap-10">
                            <strong><?= htmlspecialchars(ucfirst($role['name'])) ?></strong>
                            <?php if ($role['is_system_role']): ?>
                                <i class="fa-solid fa-lock text-muted small" title="Systeemrol"></i>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="text-muted"><?= htmlspecialchars($role['description'] ?? '-') ?></td>
                    <td>
                        <span class="badge badge-user" style="background:#eee; color:#333;">
                            <?= $role['user_count'] ?> users
                        </span>
                    </td>
                    <td>
                        <?php if ($role['storage_limit'] == -1): ?>
                            <span class="text-success font-bold">Onbeperkt</span>
                        <?php else: ?>
                            <?= round($role['storage_limit'] / 1024 / 1024) ?> MB
                        <?php endif; ?>
                    </td>
                    <td class="text-right">
                        <a href="<?= APP_URL ?>/admin/roles/edit?id=<?= $role['id'] ?>" class="btn btn-secondary btn-sm">
                            <i class="fa-solid fa-pen"></i>
                        </a>
                        
                        <?php if (!$role['is_system_role']): ?>
                            <button class="btn btn-secondary btn-sm text-danger" 
                                    onclick="if(confirm('Weet je zeker dat je deze rol wilt verwijderen?')) location.href='<?= APP_URL ?>/admin/roles/delete?id=<?= $role['id'] ?>'">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        <?php else: ?>
                            <button class="btn btn-secondary btn-sm" disabled style="opacity:0.3;">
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