<h2 class="mt-0 mb-20 text-main">Admin Dashboard</h2>

<div class="d-flex gap-20 mb-20" style="flex-wrap: wrap;">
    <div class="stat-card flex-1">
        <div class="stat-icon blue">
            <i class="fa-solid fa-users"></i>
        </div>
        <div class="stat-details">
            <h3><?= $stats['users'] ?></h3>
            <p>Gebruikers</p>
        </div>
    </div>

    <div class="stat-card flex-1">
        <div class="stat-icon green">
            <i class="fa-solid fa-file"></i>
        </div>
        <div class="stat-details">
            <h3><?= $stats['files'] ?></h3>
            <p>Bestanden</p>
        </div>
    </div>

    <div class="stat-card flex-1">
        <div class="stat-icon purple">
            <i class="fa-solid fa-share-nodes"></i>
        </div>
        <div class="stat-details">
            <h3><?= $stats['shares'] ?></h3>
            <p>Gedeeld</p>
        </div>
    </div>

    <div class="stat-card flex-1">
        <div class="stat-icon orange">
            <i class="fa-solid fa-hard-drive"></i>
        </div>
        <div class="stat-details">
            <h3><?= round($stats['storage'] / 1024 / 1024, 1) ?> MB</h3>
            <p>Opslag Gebruikt</p>
        </div>
    </div>
</div>

<div class="d-flex gap-20" style="flex-wrap: wrap;">
    
    <div class="chart-box flex-1" style="min-width: 300px;">
        <h4 class="mt-0 mb-20 text-main">Uploads (Laatste 7 dagen)</h4>
        
        <?php
            // Bereken max waarde voor de schaal (om percentage hoogte te bepalen)
            $maxVal = 1;
            foreach ($chartUploads as $day) {
                if ($day['count'] > $maxVal) $maxVal = $day['count'];
            }
        ?>

        <div class="admin-chart-wrapper">
            <?php if (empty($chartUploads)): ?>
                <div class="w-100 h-100 d-flex align-center justify-center text-muted">
                    Geen data beschikbaar
                </div>
            <?php else: ?>
                <?php foreach ($chartUploads as $day): ?>
                    <?php 
                        $height = ($day['count'] / $maxVal) * 100;
                        // Zorg voor minstens 4px hoogte zodat lege balken zichtbaar blijven als streepje
                        if ($height < 2) $height = 2; 
                    ?>
                    <div class="chart-column">
                        <div class="chart-bar" style="height: <?= $height ?>%;" data-value="<?= $day['count'] ?>"></div>
                        <div class="chart-label"><?= date('d-m', strtotime($day['date'])) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="chart-box" style="width: 300px; min-width: 300px;">
        <h4 class="mt-0 mb-20 text-main">Bestandstypes</h4>
        
        <div class="type-list">
            <?php if (empty($chartTypes)): ?>
                <div class="text-muted text-center p-20">Geen bestanden</div>
            <?php else: ?>
                <?php 
                    // Kleuren mapping voor de bolletjes
                    $colors = ['#5d55fa', '#2ecc71', '#e74c3c', '#f1c40f', '#9b59b6', '#34495e'];
                    $i = 0;
                ?>
                <?php foreach ($chartTypes as $type): ?>
                    <div class="type-item">
                        <div class="type-color" style="background: <?= $colors[$i % count($colors)] ?>;"></div>
                        <div class="type-name"><?= strtoupper($type['type']) ?></div>
                        <div class="type-count"><?= $type['count'] ?></div>
                    </div>
                    <?php $i++; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="chart-box p-0 overflow-hidden mt-20">
    <div class="p-20 d-flex justify-between align-center" style="border-bottom: 1px solid var(--border-color);">
        <h4 class="m-0 text-main">Nieuwste Gebruikers</h4>
        <a href="<?= APP_URL ?>/admin/users" class="btn btn-secondary btn-sm">Alles Bekijken</a>
    </div>
    
    <div class="admin-table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Naam</th>
                    <th>Email</th>
                    <th>Datum</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentUsers as $user): ?>
                <tr>
                    <td>#<?= $user['id'] ?></td>
                    <td>
                        <div class="d-flex align-center gap-10">
                            <img src="<?= APP_URL ?>/assets/uploads/users/<?= $user['avatar_path'] ?? 'default.png' ?>" 
                                 class="rounded-circle img-cover" 
                                 style="width:30px; height:30px;"
                                 onerror="this.src='https://ui-avatars.com/api/?name=<?= $user['username'] ?>&background=random'">
                            <strong><?= htmlspecialchars($user['username']) ?></strong>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($user['email']) ?></td>
                    <td><?= date('d-m-Y H:i', strtotime($user['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>