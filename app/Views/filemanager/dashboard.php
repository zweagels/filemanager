<?php
// app/Views/filemanager/dashboard.php

if (!function_exists('formatBytes')) {
    require_once __DIR__ . '/../../Core/Helpers.php';
}

$viewMode = $_COOKIE['fm_view_mode'] ?? 'grid'; 
?>

<div class="dashboard-header-bar">
    <div class="header-left-section">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb" style="display:flex; list-style:none; padding:0; margin:0; gap:5px; align-items:center;">
                <?php foreach ($breadcrumbs as $index => $crumb): ?>
                    <li class="breadcrumb-item" style="color: var(--text-muted); font-size: 0.9rem;">
                        <?php if ($index === count($breadcrumbs) - 1): ?>
                            <span style="font-weight: 700; color: var(--text-main);"><?= htmlspecialchars($crumb['name'] ?? 'Huidige') ?></span>
                        <?php else: ?>
                            <a href="<?= htmlspecialchars($crumb['url'] ?? '#') ?>" style="text-decoration: none; color: inherit;"><?= htmlspecialchars($crumb['name'] ?? 'Map') ?></a>
                            <span style="margin-left:5px; opacity:0.5;">/</span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </nav>
    </div>
    
    <div class="header-right-section view-toolbar">
        <select id="sortSelect" class="form-control-sm" onchange="window.location.search = '?sort=' + this.value + '&folder=<?= $currentFolderId ?? '' ?>'">
            <option value="date_desc" <?= $sort == 'date_desc' ? 'selected' : '' ?>>Nieuwste eerst</option>
            <option value="date_asc" <?= $sort == 'date_asc' ? 'selected' : '' ?>>Oudste eerst</option>
            <option value="name_asc" <?= $sort == 'name_asc' ? 'selected' : '' ?>>Naam (A-Z)</option>
            <option value="name_desc" <?= $sort == 'name_desc' ? 'selected' : '' ?>>Naam (Z-A)</option>
            <option value="size_asc" <?= $sort == 'size_asc' ? 'selected' : '' ?>>Kleinste eerst</option>
            <option value="size_desc" <?= $sort == 'size_desc' ? 'selected' : '' ?>>Grootste eerst</option>
        </select>

        <div class="btn-group">
            <button class="btn-icon" id="btnViewGrid" title="Raster"><i class="fa-solid fa-border-all"></i></button>
            <button class="btn-icon" id="btnViewList" title="Lijst"><i class="fa-solid fa-list"></i></button>
        </div>
    </div>
</div>

<div class="content-wrapper">
    
    <div class="list-header" style="display: none;">
        <div class="col-icon"></div>
        <div class="col-name">Naam</div>
        <div class="col-size">Grootte</div>
        <div class="col-date">Datum</div>
        <div class="col-actions"></div>
    </div>

    <div class="file-grid" id="fileGridContainer">
        
        <?php if ($currentFolder): ?>
            <?php 
                $parentUrl = $currentFolder['parent_id'] ? APP_URL . '/?folder=' . $currentFolder['parent_id'] : APP_URL . '/';
                $parentIdData = $currentFolder['parent_id'] ?? ''; 
            ?>
            <div class="file-card" 
                 data-type="back" 
                 data-id="<?= $parentIdData ?>" 
                 data-url="<?= $parentUrl ?>"
                 style="background-color: rgba(0,0,0,0.02); border-style: dashed;">
                
                <div class="file-preview" style="background:none; color:var(--text-muted); pointer-events: none;">
                    <i class="fa-solid fa-turn-up fa-flip-horizontal"></i>
                </div>
                <div class="file-name" style="font-style: italic; color: var(--text-muted); pointer-events: none;">
                    ... (Terug)
                </div>
                <div class="file-info-detail col-size"></div>
                <div class="file-info-detail col-date"></div>
            </div>
        <?php endif; ?>

        <?php foreach ($items as $item): ?>
            <?php if ($item['type'] === 'folder'): ?>
                <div class="file-card" 
                     data-id="<?= $item['id'] ?>" 
                     data-type="folder" 
                     data-name="<?= htmlspecialchars($item['name'] ?? 'Naamloos') ?>">
                    
                    <div class="select-check"><i class="fa-solid fa-check"></i></div>
                    
                    <div class="file-preview">
                        <i class="fa-solid fa-folder"></i>
                    </div>
                    
                    <div class="file-name" title="<?= htmlspecialchars($item['name'] ?? '') ?>">
                        <?= htmlspecialchars($item['name'] ?? 'Naamloos') ?>
                    </div>
                    
                    <div class="file-info-detail col-size"><?= $item['size_label'] ?></div>
                    <div class="file-info-detail col-date">
                        <?= date('d-m-Y', strtotime($item['created_at'])) ?>
                    </div>

                    <div class="hover-actions">
                        <div class="action-btn-mini" title="Openen" onclick="window.location.href='<?= APP_URL ?>/?folder=<?= $item['id'] ?>'">
                            <i class="fa-solid fa-folder-open"></i>
                        </div>
                        <div class="action-btn-mini" title="Naam wijzigen" onclick="event.stopPropagation(); openRenameModal('<?= $item['id'] ?>', 'folder', '<?= htmlspecialchars($item['name'] ?? '', ENT_QUOTES) ?>')">
                            <i class="fa-solid fa-pen"></i>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

        <?php foreach ($items as $item): ?>
            <?php if ($item['type'] === 'file'): ?>
                <?php
                    $isImage = strpos($item['mime_type'], 'image/') === 0;
                    $filePath = APP_URL . '/assets/uploads/users/' . $_SESSION['user_id'] . '/' . $item['filename'];
                    $thumbPath = APP_URL . '/assets/uploads/users/' . $_SESSION['user_id'] . '/thumbs/' . $item['filename'];
                ?>
                <div class="file-card" 
                     data-id="<?= $item['id'] ?>" 
                     data-type="file"
                     data-name="<?= htmlspecialchars($item['name'] ?? 'Naamloos') ?>"
                     data-mime="<?= $item['mime_type'] ?>"
                     data-url="<?= $filePath ?>"
                     data-fav="<?= $item['is_favorite'] ?>">
                    
                    <div class="select-check"><i class="fa-solid fa-check"></i></div>
                    
                    <div class="file-preview">
                        <?php if ($isImage): ?>
                            <img src="<?= $thumbPath ?>" alt="<?= htmlspecialchars($item['name'] ?? '') ?>" loading="lazy"
                                 onerror="this.src='<?= $filePath ?>'; this.onerror=null;">
                        <?php else: ?>
                            <i class="file-icon-type fa-solid <?= $item['icon_class'] ?>"></i>
                        <?php endif; ?>
                    </div>
                    
                    <div class="file-name" title="<?= htmlspecialchars($item['name'] ?? '') ?>">
                        <?= htmlspecialchars($item['name'] ?? 'Naamloos') ?>
                    </div>
                    
                    <div class="file-info-detail col-size"><?= $item['size_label'] ?></div>
                    <div class="file-info-detail col-date">
                        <?= date('d-m-Y', strtotime($item['date_label'])) ?>
                    </div>

                    <div class="hover-actions">
                        <div class="action-btn-mini" title="Openen" onclick="event.stopPropagation(); openPreview('<?= $item['id'] ?>', '<?= htmlspecialchars($item['name'] ?? '', ENT_QUOTES) ?>', '<?= $item['mime_type'] ?>')">
                            <i class="fa-solid fa-eye"></i>
                        </div>
                        <div class="action-btn-mini" title="Downloaden" onclick="event.stopPropagation(); window.location.href='<?= APP_URL ?>/file/download?id=<?= $item['id'] ?>'">
                            <i class="fa-solid fa-download"></i>
                        </div>
                        <div class="action-btn-mini fav-toggle-btn" title="Favoriet" onclick="event.stopPropagation(); toggleFavorite(this, '<?= $item['id'] ?>')" style="color: <?= $item['is_favorite'] ? 'var(--favorite-color)' : '#555' ?>;">
                            <i class="<?= $item['is_favorite'] ? 'fa-solid' : 'fa-regular' ?> fa-star"></i>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

    </div>
    
    <?php if ($totalPages > 1): ?>
    <div class="pagination-container text-center mt-20">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=<?= $i ?>&limit=<?= $limit ?>&folder=<?= $currentFolderId ?? '' ?>&sort=<?= $sort ?>" 
               class="btn btn-sm <?= ($i == $page) ? 'btn-primary' : 'btn-secondary' ?>">
               <?= $i ?>
            </a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>

    <?php if (empty($items) && !$currentFolder): ?>
        <div class="empty-state">
            <div class="empty-state-icon">
                <i class="fa-solid fa-cloud-arrow-up"></i>
            </div>
            <h3 class="empty-state-title">Nog geen bestanden</h3>
            <p class="empty-state-text">Upload je eerste bestand of maak een nieuwe map aan om te beginnen.</p>
            <button class="btn btn-primary" onclick="openUploadModal()">Bestanden Uploaden</button>
        </div>
    <?php endif; ?>
</div>