<?php
// app/Views/dashboard/settings_modal.php

require_once __DIR__ . '/../../Modules/Auth/UserModel.php';
$uModel = new UserModel();
$currentPrefs = $uModel->getPreferences(Auth::id());

// Defaults
$defaultHome = $currentPrefs['default_home'] ?? 'files';
$defaultSort = $currentPrefs['default_sort'] ?? 'date_desc';
$defaultView = $currentPrefs['default_view'] ?? 'grid';
$autoplay = $currentPrefs['autoplay_media'] ?? false;
$trashAuto = $currentPrefs['trash_auto_delete'] ?? 'never';
?>

<div class="modal-overlay" id="settingsModal">
    <div class="modal-content" style="max-width: 850px; height: 85vh; display: flex; flex-direction: column; padding: 0;">
        
        <div class="modal-header" style="padding: 20px; border-bottom: 1px solid var(--border-color);">
            <div class="modal-title">Instellingen</div>
            <button class="modal-close" onclick="closeModal('settingsModal')">&times;</button>
        </div>

        <div class="settings-tabs" style="padding: 0 20px; margin-bottom: 0;">
            <button class="tab-link active" onclick="openTab(event, 'tab-profile')">Profiel</button>
            <button class="tab-link" onclick="openTab(event, 'tab-prefs')">Voorkeuren</button>
            <button class="tab-link" onclick="openTab(event, 'tab-security')">Beveiliging</button>
            <button class="tab-link" onclick="openTab(event, 'tab-friends')">Vrienden</button>
            
            <button class="tab-link" onclick="openTab(event, 'tab-manage-tags'); loadManageTags();">Labels</button>
            <button class="tab-link" onclick="openTab(event, 'tab-manage-cats'); loadManageCats();">Categorieën</button>
            <button class="tab-link" onclick="openTab(event, 'tab-manage-albums'); loadManageAlbums();">Albums</button>
        </div>

        <div style="flex: 1; overflow-y: auto; padding: 20px;">

            <div id="tab-profile" class="tab-content active">
                <form action="<?= APP_URL ?>/settings/update" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= Auth::getCsrfToken() ?>">
                    <input type="hidden" name="default_home" value="<?= $defaultHome ?>">
                    <input type="hidden" name="default_sort" value="<?= $defaultSort ?>">
                    <input type="hidden" name="default_view" value="<?= $defaultView ?>">
                    <?php if($autoplay): ?><input type="hidden" name="autoplay_media" value="on"><?php endif; ?>
                    <input type="hidden" name="trash_auto_delete" value="<?= $trashAuto ?>">

                    <h4 class="mt-0 mb-15 text-main">Persoonlijke Gegevens</h4>
                    <div class="d-flex gap-20 mb-15" style="flex-wrap: wrap;">
                        <div class="flex-1">
                            <label class="font-bold mb-5 d-block text-muted small">Voornaam</label>
                            <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($_SESSION['user_firstname'] ?? '') ?>">
                        </div>
                        <div class="flex-1">
                            <label class="font-bold mb-5 d-block text-muted small">Achternaam</label>
                            <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($_SESSION['user_lastname'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-group mb-20">
                        <label class="font-bold mb-5 d-block text-muted small">E-mailadres</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($_SESSION['user_email'] ?? '') ?>">
                    </div>

                    <div class="chart-box p-15 mb-20">
                        <div class="d-flex justify-between align-center mb-10">
                            <span class="font-bold text-main">Opslaggebruik</span>
                            <span class="small text-muted" id="storageTotalText">Laden...</span>
                        </div>
                        <div style="height: 10px; background: #eee; border-radius: 5px; overflow: hidden; display: flex;">
                            <div id="barImages" style="width: 0%; background: var(--color-image); transition: width 1s;" title="Afbeeldingen"></div>
                            <div id="barVideo" style="width: 0%; background: var(--color-video); transition: width 1s;" title="Video"></div>
                            <div id="barDocs" style="width: 0%; background: var(--color-pdf); transition: width 1s;" title="Documenten"></div>
                            <div id="barOther" style="width: 0%; background: #95a5a6; transition: width 1s;" title="Overig"></div>
                        </div>
                        <div class="d-flex gap-15 mt-10 small text-muted" style="flex-wrap: wrap;">
                            <div class="d-flex align-center gap-5"><span style="width:8px;height:8px;border-radius:50%;background:var(--color-image)"></span> Foto's (<span id="txtImages">-</span>)</div>
                            <div class="d-flex align-center gap-5"><span style="width:8px;height:8px;border-radius:50%;background:var(--color-video)"></span> Video (<span id="txtVideo">-</span>)</div>
                            <div class="d-flex align-center gap-5"><span style="width:8px;height:8px;border-radius:50%;background:var(--color-pdf)"></span> Docs (<span id="txtDocs">-</span>)</div>
                            <div class="d-flex align-center gap-5"><span style="width:8px;height:8px;border-radius:50%;background:#95a5a6"></span> Overig (<span id="txtOther">-</span>)</div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Opslaan</button>
                </form>
            </div>

            <div id="tab-prefs" class="tab-content">
                <form action="<?= APP_URL ?>/settings/update" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= Auth::getCsrfToken() ?>">
                    <input type="hidden" name="first_name" value="<?= htmlspecialchars($_SESSION['user_firstname'] ?? '') ?>">
                    <input type="hidden" name="last_name" value="<?= htmlspecialchars($_SESSION['user_lastname'] ?? '') ?>">
                    <input type="hidden" name="email" value="<?= htmlspecialchars($_SESSION['user_email'] ?? '') ?>">

                    <h4 class="mt-0 mb-15 text-main">Weergave & Gedrag</h4>
                    
                    <div class="d-flex gap-20 mb-15" style="flex-wrap: wrap;">
                        <div class="flex-1">
                            <label class="font-bold mb-5 d-block text-muted small">Startpagina</label>
                            <select name="default_home" class="form-control">
                                <option value="files" <?= $defaultHome == 'files' ? 'selected' : '' ?>>Mijn Bestanden</option>
                                <option value="dashboard" <?= $defaultHome == 'dashboard' ? 'selected' : '' ?>>Dashboard</option>
                                <option value="favorites" <?= $defaultHome == 'favorites' ? 'selected' : '' ?>>Favorieten</option>
                            </select>
                        </div>
                        <div class="flex-1">
                            <label class="font-bold mb-5 d-block text-muted small">Standaard Weergave</label>
                            <select name="default_view" class="form-control">
                                <option value="grid" <?= $defaultView == 'grid' ? 'selected' : '' ?>>Raster (Grid)</option>
                                <option value="list" <?= $defaultView == 'list' ? 'selected' : '' ?>>Lijst</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group mb-15">
                        <label class="font-bold mb-5 d-block text-muted small">Standaard Sortering</label>
                        <select name="default_sort" class="form-control">
                            <option value="date_desc" <?= $defaultSort == 'date_desc' ? 'selected' : '' ?>>Nieuwste eerst</option>
                            <option value="date_asc" <?= $defaultSort == 'date_asc' ? 'selected' : '' ?>>Oudste eerst</option>
                            <option value="name_asc" <?= $defaultSort == 'name_asc' ? 'selected' : '' ?>>Naam (A-Z)</option>
                            <option value="size_desc" <?= $defaultSort == 'size_desc' ? 'selected' : '' ?>>Grootte</option>
                        </select>
                    </div>

                    <h4 class="mt-20 mb-15 text-main">Automatisering</h4>
                    <div class="switch-group mb-15 p-15" style="background:#f9f9f9; border-radius:8px; display:flex; justify-content:space-between; align-items:center;">
                        <div><strong>Autoplay Media</strong><br><span class="small text-muted">Video's direct afspelen.</span></div>
                        <label class="switch"><input type="checkbox" name="autoplay_media" <?= $autoplay ? 'checked' : '' ?>><span class="slider"></span></label>
                    </div>
                    <div class="switch-group mb-15 p-15" style="background:#f9f9f9; border-radius:8px; display:flex; justify-content:space-between; align-items:center;">
                        <div><strong>Zichtbaarheid Profiel</strong><br><span class="small text-muted">Vindbaar voor vrienden.</span></div>
                        <label class="switch"><input type="checkbox" name="visibility" checked><span class="slider"></span></label>
                    </div>

                    <div class="form-group mb-20">
                        <label class="font-bold mb-5 d-block text-muted small">Prullenbak automatisch legen</label>
                        <select name="trash_auto_delete" class="form-control">
                            <option value="never" <?= $trashAuto == 'never' ? 'selected' : '' ?>>Nooit (Handmatig)</option>
                            <option value="7_days" <?= $trashAuto == '7_days' ? 'selected' : '' ?>>Na 7 dagen</option>
                            <option value="30_days" <?= $trashAuto == '30_days' ? 'selected' : '' ?>>Na 30 dagen</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Voorkeuren Opslaan</button>
                </form>
            </div>

            <div id="tab-security" class="tab-content">
                <form action="<?= APP_URL ?>/settings/password" method="POST" class="mb-20">
                    <input type="hidden" name="csrf_token" value="<?= Auth::getCsrfToken() ?>">
                    <h4 class="mt-0 mb-15 text-main">Wachtwoord Wijzigen</h4>
                    <div class="form-group mb-15">
                        <label class="font-bold mb-5 d-block text-muted small">Huidig Wachtwoord</label>
                        <input type="password" name="current_password" class="form-control" required autocomplete="current-password">
                    </div>
                    <div class="form-group mb-5">
                        <label class="font-bold mb-5 d-block text-muted small">Nieuw Wachtwoord</label>
                        <input type="password" name="new_password" id="newPassInput" class="form-control" required autocomplete="new-password">
                    </div>
                    <div class="mb-15">
                        <div style="height: 4px; background: #eee; border-radius: 2px; overflow: hidden; display: flex;">
                            <div id="passStrengthBar" style="width: 0%; transition: width 0.3s, background 0.3s;"></div>
                        </div>
                        <div class="d-flex justify-between small text-muted mt-5">
                            <span id="passStrengthText">Sterkte</span><span>Min. 8 tekens</span>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Wijzigen</button>
                </form>
                <hr style="border:0; border-top:1px solid var(--border-color); margin: 30px 0;">
                <div style="border: 1px solid var(--danger-color); border-radius: 8px; padding: 20px; background: rgba(220, 53, 69, 0.05);">
                    <h4 class="mt-0 mb-10 text-danger">Gevarenzone</h4>
                    <p class="text-muted small mb-15">Account en alle bestanden permanent verwijderen.</p>
                    <button class="btn btn-danger" onclick="document.getElementById('deleteAccountForm').style.display='block'; this.style.display='none';">Account Verwijderen</button>
                    
                    <form id="deleteAccountForm" action="<?= APP_URL ?>/settings/delete-account" method="POST" style="display:none; margin-top:15px;" onsubmit="handleAccountDelete(event)">
                        <input type="hidden" name="csrf_token" value="<?= Auth::getCsrfToken() ?>">
                        <div class="form-group mb-10">
                            <label class="font-bold text-danger small">Bevestig met je wachtwoord:</label>
                            <input type="password" name="confirm_password" class="form-control" placeholder="Wachtwoord" required>
                        </div>
                        <div class="d-flex gap-10">
                            <button type="submit" class="btn btn-danger">Definitief Verwijderen</button>
                            <button type="button" class="btn btn-secondary" onclick="document.getElementById('deleteAccountForm').style.display='none'; this.closest('div').previousElementSibling.style.display='inline-flex';">Annuleren</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div id="tab-friends" class="tab-content">
                <h4 class="mt-0 mb-15 text-main">Vrienden Beheer</h4>
                <div class="mb-20">
                    <div class="d-flex gap-10">
                        <input type="text" class="form-control" placeholder="Zoek op gebruikersnaam..." id="friendSearchInput">
                    </div>
                    <div id="friendSearchResults" class="mt-10" style="border:1px solid var(--border-color); border-radius:8px; max-height:200px; overflow-y:auto; display:none;"></div>
                </div>
                <h5 class="mb-10 text-muted">Openstaande verzoeken</h5>
                <div id="pendingRequestsList" class="mb-20"><p class="text-muted small italic">Laden...</p></div>
                <hr style="border:0; border-top:1px solid var(--border-color); margin: 20px 0;">
                <h5 class="mb-10 text-muted">Mijn Vrienden</h5>
                <div id="myFriendsList"><p class="text-muted small italic">Laden...</p></div>
            </div>

            <div id="tab-manage-tags" class="tab-content">
                <h4 class="mt-0 mb-15 text-main">Labels Beheren</h4>
                
                <div class="d-flex gap-10 mb-20 align-center" style="background:#f9f9f9; padding:15px; border-radius:8px;">
                    <input type="color" id="mngTagColor" value="#5d55fa" style="height:38px; width:50px; padding:0; border:none; background:none; cursor:pointer;">
                    <input type="text" id="mngTagName" class="form-control" placeholder="Nieuw label naam..." style="flex:1;">
                    <button class="btn btn-primary" onclick="manageCreateTag()"><i class="fa-solid fa-plus"></i></button>
                </div>

                <div id="manageTagsList" style="display: flex; flex-wrap: wrap; gap: 10px;">
                    <p class="text-muted">Laden...</p>
                </div>
            </div>

            <div id="tab-manage-cats" class="tab-content">
                <h4 class="mt-0 mb-15 text-main">Categorieën Beheren</h4>
                
                <div class="d-flex gap-10 mb-20 align-center" style="background:#f9f9f9; padding:15px; border-radius:8px;">
                    <input type="color" id="mngCatColor" value="#5d55fa" style="height:38px; width:50px; padding:0; border:none; background:none; cursor:pointer;">
                    <input type="text" id="mngCatName" class="form-control" placeholder="Nieuwe categorie naam..." style="flex:1;">
                    <button class="btn btn-primary" onclick="manageCreateCat()"><i class="fa-solid fa-plus"></i></button>
                </div>

                <div id="manageCatsList" class="d-flex flex-column gap-10">
                    <p class="text-muted">Laden...</p>
                </div>
            </div>

            <div id="tab-manage-albums" class="tab-content">
                <h4 class="mt-0 mb-15 text-main">Albums Beheren</h4>
                
                <div class="d-flex gap-10 mb-20 align-center" style="background:#f9f9f9; padding:15px; border-radius:8px;">
                    <input type="text" id="mngAlbumName" class="form-control" placeholder="Nieuw album naam..." style="flex:1;">
                    <button class="btn btn-primary" onclick="manageCreateAlbum()"><i class="fa-solid fa-plus"></i></button>
                </div>

                <div id="manageAlbumsList" class="d-flex flex-column gap-10">
                    <p class="text-muted">Laden...</p>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    // --- BESTAANDE LOGICA (Opslag & Wachtwoord) ---
    document.getElementById('newPassInput')?.addEventListener('input', function(e) {
        const val = e.target.value;
        const bar = document.getElementById('passStrengthBar');
        const text = document.getElementById('passStrengthText');
        
        let strength = 0;
        if(val.length > 5) strength += 20;
        if(val.length > 8) strength += 20;
        if(/[A-Z]/.test(val)) strength += 20;
        if(/[0-9]/.test(val)) strength += 20;
        if(/[^A-Za-z0-9]/.test(val)) strength += 20;

        bar.style.width = strength + '%';
        if(strength < 40) { bar.style.background = 'var(--danger-color)'; text.innerText = 'Zwak'; }
        else if(strength < 80) { bar.style.background = 'var(--warning-color)'; text.innerText = 'Matig'; }
        else { bar.style.background = 'var(--success-color)'; text.innerText = 'Sterk'; }
    });

    // --- NIEUW: Account Verwijderen Confirm ---
    async function handleAccountDelete(e) {
        e.preventDefault(); // Stop formulier
        if(await showConfirm('Account Verwijderen', 'Weet je zeker dat je je account en al je bestanden wilt verwijderen? Dit kan niet ongedaan gemaakt worden.')) {
            e.target.submit(); // Ga door als gebruiker bevestigt
        }
    }

    async function loadStorageStats() {
        try {
            const response = await fetch('<?= APP_URL ?>/settings/storage-stats');
            const data = await response.json();
            document.getElementById('barImages').style.width = data.images + '%';
            document.getElementById('barVideo').style.width = data.video + '%';
            document.getElementById('barDocs').style.width = data.docs + '%';
            document.getElementById('barOther').style.width = data.other + '%';
            document.getElementById('txtImages').innerText = data.images_size;
            document.getElementById('txtVideo').innerText = data.video_size;
            document.getElementById('txtDocs').innerText = data.docs_size;
            document.getElementById('txtOther').innerText = data.other_size;
            document.getElementById('storageTotalText').innerText = data.total_formatted + ' in gebruik';
        } catch(e) {}
    }
    loadStorageStats();

    // --- UPDATED: LABELS BEHEER (Nu met showToast en showConfirm) ---
    async function loadManageTags() {
        const container = document.getElementById('manageTagsList');
        container.innerHTML = '<p class="text-muted">Laden...</p>';
        try {
            const res = await fetch('<?= APP_URL ?>/tags/list');
            const tags = await res.json();
            
            if(tags.length === 0) {
                container.innerHTML = '<p class="text-muted">Nog geen labels.</p>';
                return;
            }
            
            let html = '';
            tags.forEach(t => {
                html += `
                    <div style="background:${t.color}; color:white; padding:5px 12px; border-radius:15px; display:flex; align-items:center; gap:8px;">
                        <span>${t.name}</span>
                        <i class="fa-solid fa-times cursor-pointer" onclick="manageDeleteTag(${t.id})" title="Verwijderen" style="font-size:0.8rem; opacity:0.8;"></i>
                    </div>`;
            });
            container.innerHTML = html;
        } catch(e) { container.innerHTML = '<p class="text-danger">Fout bij laden.</p>'; }
    }

    async function manageCreateTag() {
        const name = document.getElementById('mngTagName').value;
        const color = document.getElementById('mngTagColor').value;
        if(!name) return;
        
        try {
            await fetch('<?= APP_URL ?>/tags/create', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({name: name, color: color, csrf_token: '<?= Auth::getCsrfToken() ?>'})
            });
            showToast('Label aangemaakt', 'success');
            document.getElementById('mngTagName').value = '';
            loadManageTags();
        } catch(e) { showToast('Fout bij aanmaken', 'error'); }
    }

    async function manageDeleteTag(id) {
        if(!await showConfirm("Label verwijderen?", "Weet je het zeker?")) return;
        
        try {
            await fetch('<?= APP_URL ?>/tags/delete', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id, csrf_token: '<?= Auth::getCsrfToken() ?>'})
            });
            showToast('Label verwijderd', 'success');
            loadManageTags();
        } catch(e) { showToast('Kon label niet verwijderen', 'error'); }
    }

    // --- UPDATED: CATEGORIEËN BEHEER ---
    async function loadManageCats() {
        const container = document.getElementById('manageCatsList');
        try {
            const res = await fetch('<?= APP_URL ?>/categories/list');
            if(!res.ok) throw new Error("Fout");
            const cats = await res.json();
            
            let html = '';
            cats.forEach(c => {
                html += `
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:10px; border:1px solid #eee; border-radius:8px;">
                        <div style="display:flex; align-items:center; gap:10px;">
                            <div style="width:20px; height:20px; border-radius:50%; background:${c.color};"></div>
                            <strong>${c.name}</strong>
                        </div>
                        <div class="d-flex gap-10">
                            <button class="btn-icon" style="width:30px; height:30px;" onclick="openEditCollectionModal(${c.id}, 'category', '${c.name}', '${c.color}', '')"><i class="fa-solid fa-pen"></i></button>
                            <button class="btn-icon text-danger" style="width:30px; height:30px;" onclick="manageDeleteCat(${c.id})"><i class="fa-solid fa-trash"></i></button>
                        </div>
                    </div>`;
            });
            container.innerHTML = html || '<p class="text-muted">Geen categorieën.</p>';
        } catch(e) { container.innerHTML = '<p class="text-danger">Fout bij laden.</p>'; }
    }

    async function manageCreateCat() {
        const name = document.getElementById('mngCatName').value;
        const color = document.getElementById('mngCatColor').value;
        if(!name) return;

        try {
            await fetch('<?= APP_URL ?>/categories/create', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({name: name, color: color, csrf_token: '<?= Auth::getCsrfToken() ?>'})
            });
            showToast('Categorie aangemaakt', 'success');
            document.getElementById('mngCatName').value = '';
            loadManageCats();
        } catch(e) { showToast('Fout bij aanmaken', 'error'); }
    }

    async function manageDeleteCat(id) {
        if(!await showConfirm("Categorie verwijderen?", "Gekoppelde bestanden blijven bestaan, maar worden losgekoppeld.")) return;
        
        try {
            await fetch('<?= APP_URL ?>/categories/delete', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id, csrf_token: '<?= Auth::getCsrfToken() ?>'})
            });
            showToast('Categorie verwijderd', 'success');
            loadManageCats();
        } catch(e) { showToast('Kon categorie niet verwijderen', 'error'); }
    }

    // --- UPDATED: ALBUMS BEHEER ---
    async function loadManageAlbums() {
        const container = document.getElementById('manageAlbumsList');
        try {
            const res = await fetch('<?= APP_URL ?>/albums/list');
            const albums = await res.json();
            
            let html = '';
            albums.forEach(a => {
                html += `
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:10px; border:1px solid #eee; border-radius:8px;">
                        <div style="display:flex; align-items:center; gap:10px;">
                            <i class="fa-solid ${a.icon || 'fa-images'} text-primary"></i>
                            <strong>${a.name}</strong>
                            <span class="small text-muted">(${a.file_count} items)</span>
                        </div>
                        <div class="d-flex gap-10">
                            <button class="btn-icon" style="width:30px; height:30px;" onclick="openEditCollectionModal(${a.id}, 'album', '${a.name}', '', '${a.icon}')"><i class="fa-solid fa-pen"></i></button>
                            <button class="btn-icon text-danger" style="width:30px; height:30px;" onclick="manageDeleteAlbum(${a.id})"><i class="fa-solid fa-trash"></i></button>
                        </div>
                    </div>`;
            });
            container.innerHTML = html || '<p class="text-muted">Geen albums.</p>';
        } catch(e) { container.innerHTML = '<p class="text-danger">Fout bij laden.</p>'; }
    }

    async function manageCreateAlbum() {
        const name = document.getElementById('mngAlbumName').value;
        if(!name) return;

        try {
            await fetch('<?= APP_URL ?>/albums/create', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({name: name, csrf_token: '<?= Auth::getCsrfToken() ?>'})
            });
            showToast('Album aangemaakt', 'success');
            document.getElementById('mngAlbumName').value = '';
            loadManageAlbums();
        } catch(e) { showToast('Fout bij aanmaken', 'error'); }
    }

    async function manageDeleteAlbum(id) {
        if(!await showConfirm("Album verwijderen?", "Bestanden in dit album blijven bestaan.")) return;
        
        try {
            await fetch('<?= APP_URL ?>/albums/delete', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id: id, csrf_token: '<?= Auth::getCsrfToken() ?>'})
            });
            showToast('Album verwijderd', 'success');
            loadManageAlbums();
        } catch(e) { showToast('Kon album niet verwijderen', 'error'); }
    }
</script>