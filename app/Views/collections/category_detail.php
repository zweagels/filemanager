<?php
// app/Views/collections/category_detail.php

// Zorg voor helpers
if (!function_exists('formatBytes')) {
    require_once __DIR__ . '/../../Core/Helpers.php';
}

// Variabelen uit controller
$category = $category ?? [];
$files = $files ?? [];
$currentCollectionId = $category['id'];
$currentCollectionType = 'category';
?>

<input type="hidden" id="pageCollectionId" value="<?= $currentCollectionId ?>">
<input type="hidden" id="pageCollectionType" value="category">

<div class="dashboard-header-bar">
    <div class="header-left-section">
        <div style="display: flex; flex-direction: column; justify-content: center;">
            <div style="display: flex; align-items: center; gap: 8px; font-size: 0.9rem; color: var(--text-muted); margin-bottom: 5px;">
                <a href="<?= APP_URL ?>/" style="color: inherit; text-decoration: none;">Home</a>
                <i class="fa-solid fa-chevron-right" style="font-size: 0.7rem;"></i>
                <a href="<?= APP_URL ?>/categories" style="color: inherit; text-decoration: none;">Categorieën</a>
            </div>
            
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 15px; height: 15px; border-radius: 50%; background-color: <?= htmlspecialchars($category['color']) ?>;"></div>
                <span style="font-weight: 700; color: var(--text-main); font-size: 1.2rem;">
                    <?= htmlspecialchars($category['name']) ?>
                </span>
            </div>
        </div>
    </div>
    
    <div class="header-right-section">
        <button class="btn btn-primary" onclick="openFilePicker('<?= $category['id'] ?>', 'category')"> 
            <i class="fa-solid fa-plus"></i> Bestanden Koppelen
        </button>
    </div>
</div>

<div class="content-wrapper">

    <?php if(empty($files)): ?>
        <div style="text-align: center; padding: 80px 20px; color: #888;">
            <div style="background: #f0f2f5; width: 100px; height: 100px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px auto;">
                <i class="fa-solid fa-tag" style="font-size: 3rem; opacity: 0.5; color: <?= htmlspecialchars($category['color']) ?>;"></i>
            </div>
            <h3>Deze categorie is leeg</h3>
            <p style="margin-bottom: 25px;">Koppel bestanden om ze hier terug te vinden.</p>
            
            <button class="btn btn-primary" onclick="openFilePicker('<?= $category['id'] ?>', 'category')">
                Bestanden Koppelen
            </button>
        </div>
    <?php else: ?>
        
        <div class="list-header" style="display: none;">
            <div class="col-icon"></div>
            <div class="col-name">Naam</div>
            <div class="col-tags"></div>
            <div class="col-size">Grootte</div>
            <div class="col-date">Datum</div>
            <div class="col-actions"></div>
        </div>

        <div class="file-grid" id="fileGridContainer">
            <?php foreach ($files as $file): ?>
                <?php
                    $isImage = strpos($file['mime_type'], 'image/') === 0;
                    $filePath = APP_URL . '/assets/uploads/users/' . Auth::id() . '/' . $file['filename'];
                    $thumbPath = APP_URL . '/assets/uploads/users/' . Auth::id() . '/thumbs/' . $file['filename'];
                ?>
                <div class="file-card" 
                     data-id="<?= $file['id'] ?>" 
                     data-type="file"
                     data-name="<?= htmlspecialchars($file['original_name']) ?>"
                     data-mime="<?= $file['mime_type'] ?>"
                     data-url="<?= $filePath ?>"
                     data-fav="<?= $file['is_favorite'] ?>">
                    
                    <div class="select-check"><i class="fa-solid fa-check"></i></div>
                    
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
                        <?= date('d-m-Y H:i', strtotime($file['uploaded_at'])) ?>
                    </div>

                    <div class="hover-actions">
                        <div class="action-btn-mini" title="Openen" 
                             onclick="event.stopPropagation(); openPreview('<?= $file['id'] ?>', '<?= htmlspecialchars($file['original_name']) ?>', '<?= $file['mime_type'] ?>')">
                            <i class="fa-solid fa-eye"></i>
                        </div>
                        <div class="action-btn-mini" title="Loskoppelen" 
                             onclick="event.stopPropagation(); detachFile('<?= $file['id'] ?>')">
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
     * Bestand loskoppelen van categorie
     */
    async function detachFile(fileId) {
        if (!confirm('Weet je zeker dat je dit bestand wilt loskoppelen van de categorie?')) return;

        try {
            const response = await fetch('<?= APP_URL ?>/categories/detach', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    file_id: fileId, 
                    csrf_token: '<?= Auth::getCsrfToken() ?>' 
                })
            });
            
            const result = await response.json();

            if (result.success) {
                if (typeof showToast === 'function') showToast('Bestand losgekoppeld.', 'success');
                setTimeout(() => window.location.reload(), 500);
            } else {
                alert('Fout: ' + (result.error || 'Onbekend'));
            }
        } catch (e) {
            console.error(e);
            alert('Netwerkfout.');
        }
    }
</script>