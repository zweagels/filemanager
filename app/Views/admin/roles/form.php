<?php
$isEdit = isset($role);
$action = $isEdit ? APP_URL . '/admin/roles/update' : APP_URL . '/admin/roles/store';
$currentPerms = $role['permissions'] ?? [];
?>

<div class="mb-20">
    <a href="<?= APP_URL ?>/admin/roles" class="text-muted d-flex align-center gap-5" style="text-decoration:none;">
        <i class="fa-solid fa-arrow-left"></i> Terug naar overzicht
    </a>
</div>

<h2 class="mt-0 mb-20"><?= $isEdit ? 'Rol Bewerken: ' . htmlspecialchars($role['name']) : 'Nieuwe Rol Aanmaken' ?></h2>

<form action="<?= $action ?>" method="POST">
    <input type="hidden" name="csrf_token" value="<?= Auth::getCsrfToken() ?>">
    <?php if($isEdit): ?><input type="hidden" name="id" value="<?= $role['id'] ?>"><?php endif; ?>

    <div class="d-flex gap-20" style="flex-wrap: wrap;">
        
        <div class="flex-1" style="min-width: 300px;">
            <div class="chart-box">
                <h4 class="mt-0 mb-15">Basis Instellingen</h4>
                
                <div class="form-group mb-15">
                    <label class="font-bold mb-5 d-block">Naam</label>
                    <input type="text" name="name" class="form-control" 
                           value="<?= $isEdit ? htmlspecialchars($role['name']) : '' ?>" 
                           <?= ($isEdit && $role['is_system_role']) ? 'readonly style="background:#eee;"' : 'required' ?>>
                    <?php if($isEdit && $role['is_system_role']): ?>
                        <small class="text-muted">Systeemnaam kan niet gewijzigd worden.</small>
                    <?php endif; ?>
                </div>

                <div class="form-group mb-15">
                    <label class="font-bold mb-5 d-block">Beschrijving</label>
                    <textarea name="description" class="form-control" rows="3"><?= $isEdit ? htmlspecialchars($role['description']) : '' ?></textarea>
                </div>

                <div class="form-group mb-15">
                    <label class="font-bold mb-5 d-block">Opslag Limiet (MB)</label>
                    <input type="number" name="storage_limit" class="form-control" 
                           value="<?= $isEdit ? $role['storage_limit_mb'] : '512' ?>" required>
                    <small class="text-muted">-1 voor onbeperkt</small>
                </div>
            </div>
        </div>

        <div class="flex-1" style="min-width: 300px;">
            <div class="chart-box">
                <h4 class="mt-0 mb-15">Rechten & Permissies</h4>
                
                <?php foreach ($permissionsGrouped as $group => $perms): ?>
                    <div class="mb-20">
                        <h5 class="mb-10 text-primary border-bottom pb-5"><?= $group ?></h5>
                        <div class="d-flex flex-column gap-5">
                            <?php foreach ($perms as $p): ?>
                                <label class="d-flex align-center gap-10 cursor-pointer p-5 hover-bg">
                                    <input type="checkbox" name="permissions[]" value="<?= $p['permission_key'] ?>" 
                                           style="width:16px; height:16px;"
                                           <?= in_array($p['permission_key'], $currentPerms) ? 'checked' : '' ?>>
                                    <span>
                                        <strong><?= $p['permission_key'] ?></strong><br>
                                        <span class="small text-muted"><?= htmlspecialchars($p['description']) ?></span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                
            </div>
        </div>
    </div>

    <div class="mt-20">
        <button type="submit" class="btn btn-primary btn-lg">
            <i class="fa-solid fa-save"></i> Opslaan
        </button>
    </div>
</form>

<style>
    .hover-bg:hover { background: #f9f9f9; border-radius: 4px; }
    .border-bottom { border-bottom: 1px solid #eee; }
</style>