<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registreren - <?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>

<div class="auth-container">
    <h2>Account Aanmaken</h2>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <form action="<?= APP_URL ?>/register" method="POST">
        <input type="hidden" name="csrf_token" value="<?= Auth::getCsrfToken() ?>">
        
        <div class="form-group">
            <label>Gebruikersnaam</label>
            <input type="text" name="username" class="form-control" required placeholder="Gebruikersnaam">
        </div>

        <div style="display: flex; gap: 10px;">
            <div class="form-group" style="flex:1">
                <label>Voornaam</label>
                <input type="text" name="first_name" class="form-control" required placeholder="Voornaam">
            </div>
            <div class="form-group" style="flex:1">
                <label>Achternaam</label>
                <input type="text" name="last_name" class="form-control" required placeholder="Achternaam">
            </div>
        </div>

        <div class="form-group">
            <label>E-mailadres</label>
            <input type="email" name="email" class="form-control" required placeholder="naam@voorbeeld.nl">
        </div>

        <div class="form-group">
            <label>Wachtwoord</label>
            <input type="password" name="password" class="form-control" required placeholder="Kies een sterk wachtwoord">
        </div>

        <button type="submit" class="btn btn-primary">Registreren</button>
    </form>

    <div class="auth-links">
        Al een account? <a href="<?= APP_URL ?>/login">Log hier in</a>
    </div>
</div>

</body>
</html>