<?php
// app/Views/filemanager/trash_page.php
?>

<div class="dashboard-header-bar">
    <div class="header-left-section">
        <div style="font-size: 1.2rem; font-weight: 700; color: var(--text-main);">
            <i class="fa-solid fa-trash-can" style="margin-right: 10px; color: var(--danger-color);"></i> Prullenbak
        </div>
    </div>
    
    <div class="header-right-section">
        <?php if (!empty($items)): ?>
            <button class="btn btn-danger btn-sm" onclick="deleteAllTrash()">
                <i class="fa-solid fa-fire"></i> Prullenbak Legen
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="content-wrapper">
    <div id="selectionToolbar" class="trash-toolbar">
        <span class="selection-count" id="selectionCountText">0 geselecteerd</span>
        <button class="toolbar-btn" onclick="SelectionManager.restoreSelected()" title="Herstellen">
            <i class="fa-solid fa-trash-arrow-up"></i> Herstellen
        </button>
        <button class="toolbar-btn" onclick="SelectionManager.deleteSelected()" title="Definitief Verwijderen">
            <i class="fa-solid fa-ban"></i> Definitief
        </button>
        <button class="toolbar-btn" onclick="SelectionManager.clearSelection()" title="Annuleren">
            <i class="fa-solid fa-times"></i>
        </button>
    </div>

    <?php if (!empty($items)): ?>
        <div class="file-grid" id="fileGridContainer">
            <?php foreach ($items as $item): ?>
                <?php
                    $isFolder = ($item['type'] === 'folder');
                    $filePath = ''; 
                    $isImage = false;
                    
                    if (!$isFolder && !empty($item['filename'])) {
                        $isImage = ($item['mime_type'] && strpos($item['mime_type'], 'image/') === 0);
                        $filePath = APP_URL . '/assets/uploads/users/' . Auth::id() . '/' . $item['filename'];
                    }
                ?>
                <div class="file-card" 
                     data-id="<?= $item['id'] ?>" 
                     data-type="<?= $item['type'] ?>"
                     data-name="<?= htmlspecialchars($item['name']) ?>"
                     style="opacity: 0.7;"> 
                     
                    <div class="select-check"><i class="fa-solid fa-check"></i></div>
                    
                    <div class="file-preview">
                        <?php if ($isFolder): ?>
                            <i class="fa-solid fa-folder" style="color: #999;"></i>
                        <?php elseif ($isImage): ?>
                            <img src="<?= $filePath ?>" loading="lazy" style="filter: grayscale(100%); width:100%; height:100%; object-fit:cover;" 
                                 onerror="this.parentNode.innerHTML='<i class=\'fa-regular fa-image\'></i>'"> 
                        <?php else: ?>
                            <i class="fa-solid <?= $item['icon_class'] ?? 'fa-file' ?>" style="color: #999;"></i>
                        <?php endif; ?>
                    </div>
                    
                    <div class="file-name" title="<?= htmlspecialchars($item['name']) ?>">
                        <?= htmlspecialchars($item['name']) ?>
                    </div>
                    <div style="text-align: center; font-size: 0.75rem; color: var(--danger-color); margin-top: 5px;">
                        Verwijderd: <?= $item['date_label'] ?>
                    </div>

                    <div class="hover-actions">
                        <div class="action-btn-mini" title="Herstellen" onclick="event.stopPropagation(); performTrashAction('restore', ['<?= $item['id'] ?>'], '<?= $item['type'] ?>')">
                            <i class="fa-solid fa-trash-arrow-up" style="color: var(--success-color);"></i>
                        </div>
                        <div class="action-btn-mini" title="Definitief Verwijderen" onclick="event.stopPropagation(); showTrashConfirmation('delete', ['<?= $item['id'] ?>'], '<?= $item['type'] ?>', '<?= htmlspecialchars(addslashes($item['name'])) ?>')">
                            <i class="fa-solid fa-ban" style="color: var(--danger-color);"></i>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div style="text-align: center; padding: 80px 20px; color: #888;">
            <i class="fa-regular fa-trash-can" style="font-size: 4rem; margin-bottom: 20px; opacity: 0.3;"></i>
            <h3>Prullenbak is leeg</h3>
            <p>Verwijderde bestanden komen hier terecht.</p>
            <a href="<?= APP_URL ?>/" class="btn btn-secondary" style="margin-top: 20px;">Terug naar Bestanden</a>
        </div>
    <?php endif; ?>
</div>

<script>
    // Init ViewManager indien aanwezig
    if (typeof ViewManager !== 'undefined') ViewManager.init();

    // Functie: Alles legen
    async function deleteAllTrash() {
        if(!await showConfirm("Prullenbak Legen", "Weet je zeker dat je de hele prullenbak wilt legen? Dit kan niet ongedaan gemaakt worden.")) return;
        
        const cards = document.querySelectorAll('.file-card');
        const fileIds = [];
        const folderIds = [];
        
        cards.forEach(card => {
            if(card.dataset.type === 'folder') folderIds.push(card.dataset.id);
            else fileIds.push(card.dataset.id);
        });

        // Parallelle verzoeken
        let promises = [];
        const csrfToken = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';
        
        if(fileIds.length > 0) {
            promises.push(fetch('<?= APP_URL ?>/file/permanentdelete', {
                method: 'POST', 
                headers: {'Content-Type':'application/json'},
                body: JSON.stringify({ ids: fileIds, csrf_token: csrfToken })
            }));
        }
        
        if(folderIds.length > 0) {
            promises.push(fetch('<?= APP_URL ?>/folder/permanentdelete', {
                method: 'POST', 
                headers: {'Content-Type':'application/json'},
                body: JSON.stringify({ ids: folderIds, csrf_token: csrfToken })
            }));
        }

        try {
            await Promise.all(promises);
            if(typeof showToast === 'function') showToast('Prullenbak geleegd', 'success');
            setTimeout(() => window.location.reload(), 500);
        } catch(err) {
            console.error(err);
            if(typeof showToast === 'function') showToast("Er ging iets mis bij het legen.", "error");
        }
    }

    // Modal tonen voor enkele delete
    async function showTrashConfirmation(action, ids, type = null, displayName = '') {
        const msg = `Definitief verwijderen: ${displayName || 'selectie'}?`;
        if(await showConfirm('Definitief Verwijderen', msg)) {
             performTrashAction(action, ids, type);
        }
    }

    // Actie uitvoeren (Enkel item)
    async function performTrashAction(action, ids, type = null) {
        if (!ids.length) return;
        
        let endpoint = '';
        if (type === 'folder') {
            endpoint = (action === 'delete') ? '/folder/permanentdelete' : '/folder/restore';
        } else {
            endpoint = (action === 'delete') ? '/file/permanentdelete' : '/file/restore';
        }

        const csrfToken = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';

        try {
            const response = await fetch(`${APP_URL}${endpoint}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ids: ids, csrf_token: csrfToken })
            });
            const result = await response.json();

            if (result.success) {
                if(typeof showToast === 'function') showToast(action === 'delete' ? 'Verwijderd' : 'Hersteld', 'success');
                // UI update zonder reload
                ids.forEach(id => {
                    const el = document.querySelector(`.file-card[data-id="${id}"]`);
                    if(el) el.remove();
                });
                if(document.querySelectorAll('.file-card').length === 0) window.location.reload();
            } else {
                if(typeof showToast === 'function') showToast('Fout: ' + (result.error || 'Mislukt'), 'error');
            }
        } catch (e) { 
            console.error(e); 
            if(typeof showToast === 'function') showToast('Netwerkfout.', 'error');
        }
    }
</script>