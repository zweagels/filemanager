<?php
// app/Views/admin/user_form.php
?>

<div style="margin-bottom: 20px;">
    <a href="<?= APP_URL ?>/admin/users" style="text-decoration: none; color: #666; display: flex; align-items: center; gap: 5px;">
        <i class="fa-solid fa-arrow-left"></i> Terug naar overzicht
    </a>
</div>

<h2 style="margin-top: 0; margin-bottom: 20px;"><?= $pageTitle ?? 'Gebruiker' ?></h2>

<div class="chart-box" style="max-width: 600px;">
    <?php
    // Bepaal actie: Create of Update
    $action = isset($user) ? APP_URL . '/admin/users/update' : APP_URL . '/admin/users/create';
    $isEdit = isset($user);
    ?>

    <form action="<?= $action ?>" method="POST">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= $user['id'] ?>">
        <?php endif; ?>
        
        <input type="hidden" name="csrf_token" value="<?= Auth::getCsrfToken() ?>">

        <div class="form-group">
            <label>Gebruikersnaam</label>
            <input type="text" name="username" class="form-control" value="<?= $isEdit ? htmlspecialchars($user['username']) : '' ?>" required>
        </div>

        <div class="form-group">
            <label>E-mailadres</label>
            <input type="email" name="email" class="form-control" value="<?= $isEdit ? htmlspecialchars($user['email']) : '' ?>" required>
        </div>

        <div class="form-group">
            <label>Rol</label>
            <select name="role" class="form-control">
                <option value="user" <?= ($isEdit && $user['role'] === 'user') ? 'selected' : '' ?>>User (Standaard)</option>
                <option value="admin" <?= ($isEdit && $user['role'] === 'admin') ? 'selected' : '' ?>>Administrator</option>
            </select>
        </div>

        <div class="form-group">
            <label>Opslag Limiet (MB)</label>
            <input type="number" name="storage_limit" class="form-control" value="<?= $isEdit ? round($user['storage_limit'] / 1048576) : '500' ?>" required>
            <small style="color: #888;">Standaard is 500 MB.</small>
        </div>

        <div class="form-group">
            <label>Wachtwoord <?= $isEdit ? '(Laat leeg om te behouden)' : '(Verplicht)' ?></label>
            <input type="password" name="password" class="form-control" <?= $isEdit ? '' : 'required' ?> placeholder="Minimaal 6 tekens">
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">
            <?= $isEdit ? 'Wijzigingen Opslaan' : 'Gebruiker Aanmaken' ?>
        </button>
    </form>
</div>