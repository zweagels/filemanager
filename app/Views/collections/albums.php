<?php
// app/Views/collections/albums.php

// Helpers voor paden
if (!function_exists('formatBytes')) {
    require_once __DIR__ . '/../../Core/Helpers.php';
}
?>

<div class="dashboard-header-bar">
    <div class="header-left-section">
        <div style="font-size: 1.2rem; font-weight: 700; color: var(--text-main);">
            <i class="fa-regular fa-images" style="margin-right: 10px; color: var(--primary-color);"></i> Mijn Albums
        </div>
    </div>
    
    <div class="header-right-section">
        <button class="btn btn-primary btn-sm" onclick="openModal('createAlbumModal')">
            <i class="fa-solid fa-plus"></i> Nieuw Album
        </button>
    </div>
</div>

<div class="content-wrapper">
    <?php if (!empty($albums)): ?>
        <div class="file-grid">
            <?php foreach ($albums as $album): ?>
                <?php
                    // --- COVER LOGICA FIX ---
                    $coverUrl = '';
                    $hasCover = false;
                    
                    // We checken op 'cover_filename' omdat het Model dit zo teruggeeft
                    if (!empty($album['cover_filename'])) {
                        $userId = Auth::id();
                        $filename = $album['cover_filename'];
                        
                        // Paden definieren
                        $thumbPath = 'assets/uploads/users/' . $userId . '/thumbs/' . $filename;
                        $origPath = 'assets/uploads/users/' . $userId . '/' . $filename;
                        
                        // Fysieke check (relative to public folder index.php)
                        // We gebruiken __DIR__ om terug te gaan naar public root
                        $publicRoot = __DIR__ . '/../../../public/';
                        
                        if (file_exists($publicRoot . $thumbPath)) {
                            $coverUrl = APP_URL . '/' . $thumbPath;
                            $hasCover = true;
                        } elseif (file_exists($publicRoot . $origPath)) {
                            $coverUrl = APP_URL . '/' . $origPath;
                            $hasCover = true;
                        }
                    }
                ?>
                <div class="file-card" 
                     data-id="<?= $album['id'] ?>" 
                     data-type="album" 
                     data-name="<?= htmlspecialchars($album['name']) ?>"
                     data-color="<?= $album['color'] ?? '' ?>"
                     data-icon="<?= $album['icon'] ?? '' ?>"
                     onclick="if(!event.target.closest('.action-btn-mini')) window.location.href='<?= APP_URL ?>/albums/<?= $album['id'] ?>'">
                    
                    <div class="file-preview" style="background-color: <?= $hasCover ? 'transparent' : ($album['color'] ?? '#f0f2f5') ?>; position: relative; overflow: hidden; padding:0;">
                        <?php if ($hasCover): ?>
                            <img src="<?= $coverUrl ?>" style="width: 100%; height: 100%; object-fit: cover; border-radius: 8px;" loading="lazy" alt="Cover">
                        <?php else: ?>
                            <i class="fa-solid <?= $album['icon'] ?? 'fa-images' ?>" style="font-size: 3rem; color: rgba(0,0,0,0.2);"></i>
                        <?php endif; ?>
                    </div>
                    
                    <div class="file-name" title="<?= htmlspecialchars($album['name']) ?>">
                        <?= htmlspecialchars($album['name']) ?>
                    </div>
                    
                    <div style="text-align: center; font-size: 0.75rem; color: #999; margin-top: 5px;">
                        <?= $album['file_count'] ?? 0 ?> bestanden
                    </div>
                    
                    <div class="hover-actions">
                        <div class="action-btn-mini" title="Openen" onclick="window.location.href='<?= APP_URL ?>/albums/<?= $album['id'] ?>'">
                            <i class="fa-solid fa-folder-open"></i>
                        </div>
                        <div class="action-btn-mini" title="Bewerken" onclick="event.stopPropagation(); openEditCollectionModal('<?= $album['id'] ?>', 'album', '<?= htmlspecialchars($album['name']) ?>', '<?= $album['color'] ?? '' ?>', '<?= $album['icon'] ?? '' ?>')">
                            <i class="fa-solid fa-pen"></i>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div style="text-align: center; padding: 80px 20px; color: #888;">
            <i class="fa-regular fa-images" style="font-size: 4rem; margin-bottom: 20px; opacity: 0.5;"></i>
            <h3>Nog geen albums</h3>
            <p>Maak een album aan om je foto's te organiseren.</p>
            <button class="btn btn-primary" onclick="openModal('createAlbumModal')" style="margin-top: 20px;">
                Album Aanmaken
            </button>
        </div>
    <?php endif; ?>
</div>

<div class="modal-overlay" id="createAlbumModal">
    <div class="modal-content" style="max-width: 400px;">
        <div class="modal-header">
            <div class="modal-title">Nieuw Album</div>
            <button class="modal-close" onclick="closeModal('createAlbumModal')">&times;</button>
        </div>
        <form action="<?= APP_URL ?>/albums/create" method="POST">
            <input type="hidden" name="csrf_token" value="<?= Auth::getCsrfToken() ?>">
            <div class="form-group">
                <label>Naam</label>
                <input type="text" name="name" class="form-control" required autofocus placeholder="bv. Vakantie 2024">
            </div>
            
            <div class="form-group">
                <label>Icoon (Optioneel)</label>
                <div class="d-flex gap-10 align-center">
                    <input type="hidden" name="icon" id="newAlbumIcon" value="fa-images">
                    <div id="newAlbumIconPreview" style="font-size: 1.5rem; color: var(--primary-color); width: 40px; text-align: center;">
                        <i class="fa-solid fa-images"></i>
                    </div>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="window.setIconPickerTarget('newAlbumIcon', 'newAlbumIconPreview'); window.showIconPicker();">
                        Kies Icoon
                    </button>
                </div>
            </div>

            <div style="text-align: right; margin-top: 20px;">
                <button type="submit" class="btn btn-primary">Aanmaken</button>
            </div>
        </form>
    </div>
</div>