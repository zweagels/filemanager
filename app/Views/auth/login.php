<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inloggen - <?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>

<div class="auth-container">
    <h2>Inloggen</h2>

    <?php if (isset($_GET['registered'])): ?>
        <div class="alert alert-success">Account aangemaakt! Je kunt nu inloggen.</div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <form action="<?= APP_URL ?>/login" method="POST">
        <input type="hidden" name="csrf_token" value="<?= Auth::getCsrfToken() ?>">
        
        <div class="form-group">
            <label>E-mailadres</label>
            <input type="email" name="email" class="form-control" required placeholder="naam@voorbeeld.nl">
        </div>

        <div class="form-group">
            <label>Wachtwoord</label>
            <input type="password" name="password" class="form-control" required placeholder="Je wachtwoord">
        </div>

        <button type="submit" class="btn btn-primary">Inloggen</button>
    </form>

    <div class="auth-links">
        Nog geen account? <a href="<?= APP_URL ?>/register">Registreer hier</a>
    </div>
</div>

</body>
</html>