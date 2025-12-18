<?php
// app/Views/admin/tools/index.php
?>

<div class="mb-20">
    <h2 class="m-0 text-main">Tools & Onderhoud</h2>
    <p class="text-muted small mt-5">Geavanceerd systeembeheer en opschoning.</p>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success mb-20">
        <i class="fa-solid fa-check-circle"></i> Actie succesvol uitgevoerd.
    </div>
<?php endif; ?>

<div class="settings-tabs">
    <button class="tab-link active" onclick="openTab(event, 'tab-orphans')">
        <i class="fa-solid fa-broom"></i> Systeem Opschonen
    </button>
    <button class="tab-link" onclick="openTab(event, 'tab-links')">
        <i class="fa-solid fa-link"></i> Publieke Links (<?= count($shares) ?>)
    </button>
</div>

<div id="tab-orphans" class="tab-content active">
    <div class="chart-box">
        <h4 class="mt-0 mb-10 text-primary">Weesbestanden (Orphan Files)</h4>
        <p class="text-muted small mb-20">
            Dit zijn bestanden die fysiek op de server staan in de <code>/uploads</code> map, maar niet (meer) in de database voorkomen. 
            Dit gebeurt soms als een upload crasht of een verwijder-actie faalt. Ze nemen onnodig ruimte in.
        </p>

        <?php if (empty($orphans)): ?>
            <div class="text-center p-20 text-muted">
                <i class="fa-solid fa-check-circle text-success" style="font-size: 2rem;"></i><br>
                <p class="mt-10">Systeem is schoon! Geen weesbestanden gevonden.</p>
            </div>
        <?php else: ?>
            <div class="alert alert-danger mb-20">
                <strong>Let op:</strong> Controleer de lijst zorgvuldig voordat je verwijdert. 
                Er is <strong><?= formatBytes($orphanSize) ?></strong> aan verspilde ruimte gevonden.
            </div>

            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Bestandsnaam</th>
                            <th>Locatie</th>
                            <th>Grootte</th>
                            <th>Datum</th>
                            <th class="text-right">Actie</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orphans as $file): ?>
                        <tr>
                            <td class="font-bold text-main"><?= htmlspecialchars($file['filename']) ?></td>
                            <td class="text-muted small"><?= htmlspecialchars($file['display_path']) ?></td>
                            <td><?= formatBytes($file['size']) ?></td>
                            <td><?= date('d-m-Y H:i', $file['modified']) ?></td>
                            <td class="text-right">
                                <form action="<?= APP_URL ?>/admin/tools/delete-orphan" method="POST" onsubmit="return confirm('Definitief verwijderen?');">
                                    <input type="hidden" name="csrf_token" value="<?= Auth::getCsrfToken() ?>">
                                    <input type="hidden" name="path" value="<?= htmlspecialchars($file['path']) ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div id="tab-links" class="tab-content">
    <div class="chart-box p-0 overflow-hidden">
        <div class="p-20 border-bottom">
            <h4 class="m-0 text-primary">Actieve Deellinks</h4>
            <p class="text-muted small mt-5">Beheer alle publieke links die door gebruikers zijn aangemaakt.</p>
        </div>

        <?php if (empty($shares)): ?>
            <div class="text-center p-20 text-muted">
                <p>Er zijn momenteel geen actieve deellinks.</p>
            </div>
        <?php else: ?>
            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Naam Item</th>
                            <th>Gemaakt door</th>
                            <th>Gemaakt op</th>
                            <th>Verloopt</th>
                            <th class="text-right">Actie</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($shares as $share): ?>
                        <tr>
                            <td>
                                <?php if ($share['item_type'] == 'file'): ?>
                                    <i class="fa-regular fa-file text-muted"></i> Bestand
                                <?php elseif ($share['item_type'] == 'folder'): ?>
                                    <i class="fa-solid fa-folder text-warning"></i> Map
                                <?php else: ?>
                                    <i class="fa-solid fa-images text-primary"></i> Album
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?= APP_URL ?>/share/<?= $share['token'] ?>" target="_blank" class="text-primary" style="text-decoration:none;">
                                    <?= htmlspecialchars($share['item_name'] ?? 'Onbekend item') ?> <i class="fa-solid fa-external-link-alt small"></i>
                                </a>
                            </td>
                            <td><?= htmlspecialchars($share['username']) ?></td>
                            <td><?= date('d-m-Y', strtotime($share['created_at'])) ?></td>
                            <td>
                                <?php if ($share['expires_at']): ?>
                                    <?php if (strtotime($share['expires_at']) < time()): ?>
                                        <span class="text-danger">Verlopen</span>
                                    <?php else: ?>
                                        <?= date('d-m-Y', strtotime($share['expires_at'])) ?>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-success">Nooit</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">
                                <form action="<?= APP_URL ?>/admin/tools/delete-share" method="POST" onsubmit="return confirm('Link intrekken? De ontvangers hebben geen toegang meer.');">
                                    <input type="hidden" name="csrf_token" value="<?= Auth::getCsrfToken() ?>">
                                    <input type="hidden" name="id" value="<?= $share['id'] ?>">
                                    <button type="submit" class="btn btn-secondary btn-sm text-danger" title="Link Intrekken">
                                        <i class="fa-solid fa-unlink"></i> Intrekken
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    // Simpele tab switch functie (hergebruikt van settings, maar lokaal voor zekerheid)
    function openTab(evt, tabName) {
        const contents = document.getElementsByClassName("tab-content");
        for (let i = 0; i < contents.length; i++) {
            contents[i].style.display = "none";
            contents[i].classList.remove("active");
        }
        const links = document.getElementsByClassName("tab-link");
        for (let i = 0; i < links.length; i++) {
            links[i].classList.remove("active");
        }
        document.getElementById(tabName).style.display = "block";
        evt.currentTarget.classList.add("active");
    }
</script>