<?php
$isEdit = isset($user);
$action = $isEdit ? APP_URL . '/admin/users/update' : APP_URL . '/admin/users/create';
?>

<div class="mb-20">
    <a href="<?= APP_URL ?>/admin/users" class="text-muted d-flex align-center gap-5" style="text-decoration:none;">
        <i class="fa-solid fa-arrow-left"></i> Terug naar overzicht
    </a>
</div>

<h2 class="mt-0 mb-20"><?= $isEdit ? 'Gebruiker Bewerken: ' . htmlspecialchars($user['username']) : 'Nieuwe Gebruiker' ?></h2>

<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger mb-20"><?= htmlspecialchars(urldecode($_GET['error'])) ?></div>
<?php endif; ?>

<form action="<?= $action ?>" method="POST">
    <input type="hidden" name="csrf_token" value="<?= Auth::getCsrfToken() ?>">
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $user['id'] ?>"><?php endif; ?>

    <div class="d-flex gap-20" style="flex-wrap: wrap;">
        
        <div class="flex-1" style="min-width: 300px;">
            <div class="chart-box">
                <h4 class="mt-0 mb-15">Account Gegevens</h4>
                
                <div class="form-group mb-15">
                    <label class="font-bold mb-5 d-block">Gebruikersnaam</label>
                    <input type="text" name="username" class="form-control" value="<?= $isEdit ? htmlspecialchars($user['username']) : '' ?>" required>
                </div>

                <div class="form-group mb-15">
                    <label class="font-bold mb-5 d-block">E-mailadres</label>
                    <input type="email" name="email" class="form-control" value="<?= $isEdit ? htmlspecialchars($user['email']) : '' ?>" required>
                </div>

                <div class="d-flex gap-10">
                    <div class="flex-1 form-group mb-15">
                        <label class="font-bold mb-5 d-block">Voornaam</label>
                        <input type="text" name="first_name" class="form-control" value="<?= $isEdit ? htmlspecialchars($user['first_name']) : '' ?>">
                    </div>
                    <div class="flex-1 form-group mb-15">
                        <label class="font-bold mb-5 d-block">Achternaam</label>
                        <input type="text" name="last_name" class="form-control" value="<?= $isEdit ? htmlspecialchars($user['last_name']) : '' ?>">
                    </div>
                </div>

                <div class="form-group mb-15">
                    <label class="font-bold mb-5 d-block">Wachtwoord <?= $isEdit ? '(Laat leeg om te behouden)' : '(Verplicht)' ?></label>
                    <input type="password" name="password" class="form-control" <?= $isEdit ? '' : 'required' ?> placeholder="Minimaal 6 tekens">
                </div>
            </div>
        </div>

        <div class="flex-1" style="min-width: 300px;">
            <div class="chart-box">
                <h4 class="mt-0 mb-15">Rechten & Limieten</h4>
                
                <div class="form-group mb-15">
                    <label class="font-bold mb-5 d-block">Rol</label>
                    <select name="role_id" class="form-control" required>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= $role['id'] ?>" 
                                <?= ($isEdit && $user['role_id'] == $role['id']) ? 'selected' : '' ?>>
                                <?= ucfirst($role['name']) ?> 
                                (Standaard: <?= ($role['storage_limit'] == -1) ? '∞' : round($role['storage_limit']/1024/1024).'MB' ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">De rol bepaalt welke permissies de gebruiker heeft.</small>
                </div>

                <div class="form-group mb-15">
                    <label class="font-bold mb-5 d-block">Opslag Limiet (MB)</label>
                    <input type="number" name="storage_limit" class="form-control" 
                           value="<?= $isEdit ? $user['storage_limit_mb'] : '512' ?>" required>
                    <small class="text-muted">Vul -1 in om de limiet van de Rol te volgen (of onbeperkt).</small>
                </div>

                <div class="form-group mb-15">
                    <label class="font-bold mb-5 d-block">Status</label>
                    <select name="status" class="form-control">
                        <option value="active" <?= ($isEdit && $user['status'] === 'active') ? 'selected' : '' ?>>Actief (Toegang toegestaan)</option>
                        <option value="banned" <?= ($isEdit && $user['status'] === 'banned') ? 'selected' : '' ?>>Geblokkeerd (Geen toegang)</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-20">
        <button type="submit" class="btn btn-primary btn-lg">
            <i class="fa-solid fa-save"></i> Opslaan
        </button>
    </div>
</form>