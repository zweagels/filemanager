<?php
// app/Views/collections/album_detail.php

// Zorg voor helpers
if (!function_exists('formatBytes')) {
    require_once __DIR__ . '/../../Core/Helpers.php';
}

// Variabelen uit controller
$album = $album ?? [];
$files = $files ?? [];
$currentCollectionId = $album['id'];
$currentCollectionType = 'album';
?>

<input type="hidden" id="pageCollectionId" value="<?= $currentCollectionId ?>">
<input type="hidden" id="pageCollectionType" value="album">

<div class="dashboard-header-bar">
    <div class="header-left-section">
        <div style="display: flex; flex-direction: column; justify-content: center;">
            <div style="display: flex; align-items: center; gap: 8px; font-size: 0.9rem; color: var(--text-muted); margin-bottom: 5px;">
                <a href="<?= APP_URL ?>/" style="color: inherit; text-decoration: none;">Home</a>
                <i class="fa-solid fa-chevron-right" style="font-size: 0.7rem;"></i>
                <a href="<?= APP_URL ?>/albums" style="color: inherit; text-decoration: none;">Mijn Albums</a>
            </div>
            
            <div style="display: flex; align-items: center; gap: 10px;">
                <i class="fa-solid <?= htmlspecialchars($album['icon'] ?? 'fa-images') ?>" style="color: var(--primary-color); font-size: 1.2rem;"></i>
                <span style="font-weight: 700; color: var(--text-main); font-size: 1.2rem;">
                    <?= htmlspecialchars($album['name']) ?>
                </span>
            </div>
        </div>
    </div>
    
    <div class="header-right-section">
        <button class="btn btn-primary" onclick="openFilePicker('<?= $album['id'] ?>', 'album')"> 
            <i class="fa-solid fa-plus"></i> Bestanden Koppelen
        </button>
    </div>
</div>

<div class="content-wrapper">

    <?php if(empty($files)): ?>
        <div style="text-align: center; padding: 80px 20px; color: #888;">
            <div style="background: #f0f2f5; width: 100px; height: 100px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px auto;">
                <i class="fa-regular fa-images" style="font-size: 3rem; opacity: 0.5;"></i>
            </div>
            <h3>Dit album is leeg</h3>
            <p style="margin-bottom: 25px;">Selecteer bestanden uit je bibliotheek om toe te voegen.</p>
            
            <button class="btn btn-primary" onclick="openFilePicker('<?= $album['id'] ?>', 'album')">
                Bestanden Koppelen
            </button>
        </div>
    <?php else: ?>
        
        <div class="list-header" style="display: none;">
            <div class="col-icon"></div>
            <div class="col-name">Naam</div>
            <div class="col-tags"></div>
            <div class="col-size">Grootte</div>
            <div class="col-date">Toegevoegd op</div>
            <div class="col-actions"></div>
        </div>

        <div class="file-grid" id="fileGridContainer">
            <?php foreach ($files as $file): ?>
                <?php
                    $isImage = strpos($file['mime_type'], 'image/') === 0;
                    $filePath = APP_URL . '/assets/uploads/users/' . Auth::id() . '/' . $file['filename'];
                    $thumbPath = APP_URL . '/assets/uploads/users/' . Auth::id() . '/thumbs/' . $file['filename'];
                    
                    // Pivot ID (nodig om te ontkoppelen)
                    $pivotId = $file['item_id']; 
                    
                    // Check of dit de cover is
                    $isCover = ($album['cover_file_id'] == $file['id']);
                ?>
                <div class="file-card" 
                     data-id="<?= $file['id'] ?>" 
                     data-type="file"
                     data-name="<?= htmlspecialchars($file['original_name']) ?>"
                     data-mime="<?= $file['mime_type'] ?>"
                     data-url="<?= $filePath ?>"
                     data-is-cover="<?= $isCover ? 'true' : 'false' ?>">
                    
                    <div class="select-check"><i class="fa-solid fa-check"></i></div>
                    
                    <?php if($isCover): ?>
                        <div style="position: absolute; top: 8px; right: 8px; background: rgba(0,0,0,0.6); color: white; padding: 2px 6px; border-radius: 4px; font-size: 0.7rem; z-index: 5;" title="Album Cover">
                            <i class="fa-solid fa-image"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="file-preview">
                        <?php if ($isImage): ?>
                            <img src="<?= $thumbPath ?>" alt="<?= htmlspecialchars($file['original_name']) ?>" loading="lazy"
                                 onerror="this.src='<?= $filePath ?>'; this.onerror=null;">
                        <?php else: ?>
                            <i class="file-icon-type fa-solid <?= getFileIcon($file['extension']) ?>"></i>
                        <?php endif; ?>
                    </div>
                    
                    <div class="file-name" title="<?= htmlspecialchars($file['original_name']) ?>">
                        <?= htmlspecialchars($file['original_name']) ?>
                    </div>
                    
                    <div class="file-info-detail col-tags"></div>
                    <div class="file-info-detail col-size"><?= formatBytes($file['size']) ?></div>
                    <div class="file-info-detail col-date file-info-date">
                        <?= isset($file['added_at']) ? date('d-m-Y', strtotime($file['added_at'])) : '-' ?>
                    </div>

                    <div class="hover-actions">
                        <div class="action-btn-mini" title="Openen" 
                             onclick="event.stopPropagation(); openPreview('<?= $file['id'] ?>', '<?= htmlspecialchars($file['original_name']) ?>', '<?= $file['mime_type'] ?>')">
                            <i class="fa-solid fa-eye"></i>
                        </div>
                        
                        <div class="action-btn-mini" title="Uit album verwijderen" 
                             onclick="event.stopPropagation(); detachFile('<?= $pivotId ?>')">
                            <i class="fa-solid fa-unlink" style="color: var(--danger-color);"></i>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
    if (typeof ViewManager !== 'undefined') {
        ViewManager.init();
    }

    /**
     * Bestand loskoppelen van album
     */
    async function detachFile(itemId) {
        if (!confirm('Weet je zeker dat je dit bestand uit het album wilt verwijderen?')) return;

        try {
            const response = await fetch('<?= APP_URL ?>/albums/detach', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    item_id: itemId, 
                    csrf_token: '<?= Auth::getCsrfToken() ?>' 
                })
            });
            
            const result = await response.json();

            if (result.success) {
                if (typeof showToast === 'function') showToast('Bestand verwijderd uit album.', 'success');
                setTimeout(() => window.location.reload(), 500);
            } else {
                alert('Fout: ' + (result.error || 'Onbekend'));
            }
        } catch (e) {
            console.error(e);
            alert('Netwerkfout.');
        }
    }

    /**
     * Cover instellen (Wordt aangeroepen vanuit Context Menu)
     */
    async function setAlbumCover(albumId, fileId) {
        try {
            const response = await fetch('<?= APP_URL ?>/albums/set-cover', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    album_id: albumId, 
                    file_id: fileId,
                    csrf_token: '<?= Auth::getCsrfToken() ?>' 
                })
            });
            
            const result = await response.json();

            if (result.success) {
                if (typeof showToast === 'function') showToast('Album cover bijgewerkt!', 'success');
                setTimeout(() => window.location.reload(), 500); // Reload om badge te tonen
            } else {
                alert('Fout: ' + (result.error || 'Onbekend'));
            }
        } catch (e) {
            console.error(e);
            alert('Netwerkfout.');
        }
    }
</script>