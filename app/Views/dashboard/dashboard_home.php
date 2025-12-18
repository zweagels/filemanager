<?php
// app/Views/dashboard/dashboard_home.php

if (!function_exists('formatBytes')) {
    require_once __DIR__ . '/../../Core/Helpers.php';
}
?>

<style>
    .dashboard-container { padding-bottom: 40px; }

    /* Welkom Sectie */
    .welcome-banner {
        background: linear-gradient(135deg, var(--primary-color), var(--primary-hover));
        color: white; padding: 30px; border-radius: 16px; margin-bottom: 30px;
        box-shadow: 0 10px 25px rgba(93, 85, 250, 0.25);
        display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;
    }
    .welcome-text h1 { margin: 0; font-size: 1.8rem; font-weight: 700; }
    .welcome-text p { margin: 5px 0 0 0; opacity: 0.9; font-size: 1rem; }

    .quick-actions { display: flex; gap: 10px; }
    .action-btn {
        background: rgba(255,255,255,0.2); color: white; border: none;
        padding: 10px 20px; border-radius: 8px; cursor: pointer;
        display: flex; align-items: center; gap: 8px; font-weight: 500;
        transition: background 0.2s; text-decoration: none; backdrop-filter: blur(5px);
    }
    .action-btn:hover { background: rgba(255,255,255,0.3); transform: translateY(-2px); }
    .action-btn.white { background: white; color: var(--primary-color); }
    .action-btn.white:hover { background: #f0f0f0; }
    .action-btn.green { 
        background: rgba(45, 206, 137, 0.4); color: #fff; border: 1px solid rgba(255, 255, 255, 0.2);
    }
    .action-btn.green:hover { background: rgba(45, 206, 137, 0.6); }

    /* Toggle Panel */
    #widgetTogglePanel {
        display: none; background: #fff; border: 1px solid var(--border-color);
        border-radius: 12px; padding: 15px 20px; margin-bottom: 25px;
        flex-wrap: wrap; gap: 15px; align-items: center; box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }
    .toggle-label { font-weight: 600; font-size: 0.9rem; margin-right: 10px; color: var(--text-main); }
    .widget-check { display: flex; align-items: center; gap: 8px; font-size: 0.9rem; cursor: pointer; user-select: none; }
    .widget-check input { width: 16px; height: 16px; accent-color: var(--primary-color); }

    /* Widget Grid */
    .widgets-grid {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
        gap: 25px; margin-bottom: 20px; align-items: start;
    }
    .widget-card {
        background: var(--card-bg); border: 1px solid var(--border-color);
        border-radius: 16px; padding: 20px; height: auto;
        display: flex; flex-direction: column; transition: box-shadow 0.2s, transform 0.2s;
        position: relative;
    }
    .widget-header {
        display: flex; justify-content: space-between; align-items: center;
        margin-bottom: 15px; font-weight: 700; color: var(--text-main); font-size: 1.1rem;
    }

    /* Edit Mode */
    .dashboard-container.edit-mode .widget-card {
        border: 2px dashed var(--primary-color); cursor: move;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05); opacity: 0.95;
    }
    
    /* Spacer */
    .widget-card.spacer {
        opacity: 0; pointer-events: none; min-height: 150px; 
        border: none; background: transparent; box-shadow: none;
    }
    .dashboard-container.edit-mode .widget-card.spacer {
        opacity: 1; pointer-events: auto; border: 2px dashed #ccc;
        background: #f8f9fa; display: flex; align-items: center; justify-content: center;
        color: #999; position: relative;
    }
    .dashboard-container.edit-mode .widget-card.spacer::after { content: "Leeg Vak"; font-size: 0.8rem; font-weight: 600; }
    .spacer-delete {
        display: none; position: absolute; top: 10px; right: 10px;
        width: 24px; height: 24px; background: var(--danger-color); color: white;
        border-radius: 50%; align-items: center; justify-content: center;
        cursor: pointer; font-size: 0.8rem;
    }
    .dashboard-container.edit-mode .widget-card.spacer .spacer-delete { display: flex; }

    /* Widget Styles */
    .storage-donut-wrapper { display: flex; align-items: center; gap: 20px; flex-grow: 1; cursor: pointer; }
    .donut {
        width: 100px; height: 100px; border-radius: 50%;
        background: conic-gradient(var(--primary-color) 0% 0%, #e9ecef 0% 100%);
        display: flex; align-items: center; justify-content: center; position: relative; flex-shrink: 0;
    }
    .donut::after { content: ""; position: absolute; width: 80px; height: 80px; background: var(--card-bg); border-radius: 50%; }
    .donut-text { position: absolute; z-index: 1; font-weight: bold; font-size: 1.2rem; color: var(--text-main); }
    .storage-details { flex: 1; }
    
    .pinned-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(80px, 1fr)); gap: 10px; }
    .pinned-item {
        display: flex; flex-direction: column; align-items: center; text-align: center;
        padding: 10px; border-radius: 8px; background: var(--body-bg);
        cursor: pointer; transition: 0.2s; position: relative;
    }
    .pinned-item:hover { background: #f0f0ff; color: var(--primary-color); }
    .pinned-icon { font-size: 1.5rem; margin-bottom: 5px; }
    .pinned-name { font-size: 0.8rem; width: 100%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pin-delete-badge {
        position: absolute; top: -5px; right: -5px; width: 18px; height: 18px;
        background: var(--danger-color); color: white; border-radius: 50%;
        font-size: 0.7rem; display: none; align-items: center; justify-content: center;
    }
    .dashboard-container.edit-mode .pinned-item .pin-delete-badge { display: flex; }

    /* Folder View Styles */
    .folder-shortcuts { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .folder-shortcut {
        background: var(--body-bg); padding: 12px; border-radius: 8px;
        display: flex; align-items: center; gap: 10px; cursor: pointer;
        transition: 0.2s; border: 1px solid transparent; text-decoration: none; color: var(--text-main);
    }
    .folder-shortcut:hover { border-color: var(--primary-color); background: #f8f9ff; }
    .folder-icon { font-size: 1.5rem; color: var(--folder-color); }
    
    /* Folder List Style (NEW) */
    .folder-list-view { display: flex; flex-direction: column; gap: 8px; }
    .folder-list-item {
        padding: 10px; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; gap: 10px;
        text-decoration: none; color: var(--text-main); cursor: pointer;
    }
    .folder-list-item:hover { background: var(--body-bg); }

    .recent-files-list, .shared-list { display: flex; flex-direction: column; gap: 10px; }
    .recent-file-item, .shared-item {
        display: flex; align-items: center; gap: 12px; padding: 10px;
        border-radius: 8px; transition: 0.1s; cursor: pointer; text-decoration: none; color: var(--text-main);
    }
    .shared-item { border: 1px solid var(--border-color); }
    .recent-file-item:hover { background: var(--body-bg); }
    .recent-thumb, .shared-thumb {
        width: 40px; height: 40px; border-radius: 6px; object-fit: cover; background: #eee;
        display: flex; align-items: center; justify-content: center; font-size: 1.2rem; color: #888; flex-shrink: 0;
    }
    .shared-avatar { width: 24px; height: 24px; border-radius: 50%; margin-right: 5px; }

    /* My Files Widget Items */
    .widget-list-item {
        display: flex; align-items: center; padding: 10px; border-bottom: 1px solid var(--border-color);
        cursor: pointer; transition: 0.1s; text-decoration: none; color: var(--text-main);
    }
    .widget-list-item:hover { background: var(--body-bg); }
    .widget-list-icon { font-size: 1.2rem; width: 30px; text-align: center; margin-right: 10px; }

    @media (max-width: 768px) {
        .welcome-banner { flex-direction: column; align-items: flex-start; }
        .quick-actions { width: 100%; justify-content: space-between; }
        .action-btn { flex: 1; justify-content: center; }
        .widgets-grid { grid-template-columns: 1fr; }
        #widgetTogglePanel { flex-direction: column; align-items: flex-start; }
    }
</style>

<div id="dashboardContainer" class="dashboard-container">

    <div class="welcome-banner">
        <div class="welcome-text">
            <h1><?= $greeting ?>, <?= htmlspecialchars($userName) ?>! 👋</h1>
            <p>Welkom terug in je persoonlijke cloud.</p>
        </div>
        <div class="quick-actions">
            <button class="action-btn" id="btnAddSpacer" onclick="addSpacerWidget()" style="display:none; border:1px dashed white;">
                <i class="fa-solid fa-plus-square"></i> Leeg Vak
            </button>
            <button class="action-btn" id="btnEditDashboard" onclick="toggleDashboardEdit()">
                <i class="fa-solid fa-pen-to-square"></i> Wijzig Indeling
            </button>
            <button class="action-btn white" onclick="openUploadModal()">
                <i class="fa-solid fa-cloud-arrow-up"></i> Uploaden
            </button>
        </div>
    </div>

    <div id="widgetTogglePanel">
        <span class="toggle-label"><i class="fa-solid fa-layer-group"></i> Widgets:</span>
        <label class="widget-check">
            <input type="checkbox" onchange="toggleWidget('widget-storage', this.checked)" checked> Opslagruimte
        </label>
        <label class="widget-check">
            <input type="checkbox" onchange="toggleWidget('widget-pinned', this.checked)" checked> Snelle Toegang
        </label>
        <label class="widget-check">
            <input type="checkbox" onchange="toggleWidget('widget-myfiles', this.checked)" checked> Mijn Bestanden
        </label>
        <label class="widget-check">
            <input type="checkbox" onchange="toggleWidget('widget-folders', this.checked)" checked> Recente Mappen
        </label>
        <label class="widget-check">
            <input type="checkbox" onchange="toggleWidget('widget-recent', this.checked)" checked> Recent Geüpload
        </label>
        <label class="widget-check">
            <input type="checkbox" onchange="toggleWidget('widget-shared', this.checked)" checked> Gedeeld met mij
        </label>
    </div>

    <div class="widgets-grid" id="dashboardGrid">
        
        <div class="widget-card" id="widget-storage" draggable="false">
            <div class="widget-header">
                <span>Opslagruimte</span>
                <i class="fa-solid fa-hard-drive text-muted"></i>
            </div>
            <div class="storage-donut-wrapper" onclick="window.location.href='<?= APP_URL ?>/?sort=size_desc'">
                <div class="donut" id="dashDonut">
                    <span class="donut-text" id="dashStoragePercent"><?= $storagePercent ?>%</span>
                </div>
                <div class="storage-details">
                    <div class="font-bold text-main" id="dashStorageUsed"><?= formatBytes($storageUsed) ?> gebruikt</div>
                    <div class="small text-muted">van <?= ($storageLimit == -1) ? '∞' : formatBytes($storageLimit) ?></div>
                    <div class="d-flex justify-between small text-muted mt-5">
                        <span><?= $fileCount ?> bestanden</span>
                        <span><?= $folderCount ?> mappen</span>
                    </div>
                    <div id="dashStorageLegend" class="d-flex gap-10 mt-10" style="font-size:0.7rem;"></div>
                </div>
            </div>
        </div>

        <div class="widget-card" id="widget-pinned" draggable="false">
            <div class="widget-header">
                <span>Snelle Toegang</span>
                <i class="fa-solid fa-thumbtack text-muted"></i>
            </div>
            <div id="pinnedItemsContainer" class="pinned-list"></div>
            <p class="small text-muted mt-10 text-center" id="pinnedEmptyMsg" style="display:none;">
                Klik rechts op een bestand om vast te maken.
            </p>
        </div>

        <div class="widget-card" id="widget-folders" draggable="false">
            <div class="widget-header">
                <span>Recente Mappen</span>
                <div style="display:flex; gap:5px;">
                    <button class="btn-icon" style="width:24px; height:24px; font-size:0.8rem;" onclick="setFolderWidgetView('grid')"><i class="fa-solid fa-grid-2"></i></button>
                    <button class="btn-icon" style="width:24px; height:24px; font-size:0.8rem;" onclick="setFolderWidgetView('list')"><i class="fa-solid fa-list"></i></button>
                </div>
            </div>
            
            <?php if(empty($recentFolders)): ?>
                <div class="empty-state" style="padding: 20px;">
                    <i class="fa-regular fa-folder-open text-muted" style="font-size: 2rem;"></i>
                    <p class="small text-muted mt-10">Nog geen mappen.</p>
                </div>
            <?php else: ?>
                <div id="folderWidgetGrid" class="folder-shortcuts">
                    <?php foreach($recentFolders as $folder): ?>
                        <a href="<?= APP_URL ?>/?folder=<?= $folder['id'] ?>" class="folder-shortcut">
                            <i class="fa-solid fa-folder folder-icon"></i>
                            <div style="overflow: hidden;">
                                <div class="font-medium text-main" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    <?= htmlspecialchars($folder['name']) ?>
                                </div>
                                <div class="small text-muted"><?= time_elapsed_string($folder['created_at']) ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
                <div id="folderWidgetList" class="folder-list-view" style="display:none;">
                    <?php foreach($recentFolders as $folder): ?>
                        <a href="<?= APP_URL ?>/?folder=<?= $folder['id'] ?>" class="folder-list-item">
                            <i class="fa-solid fa-folder folder-icon" style="font-size:1.2rem;"></i>
                            <div style="flex:1;">
                                <div class="font-medium"><?= htmlspecialchars($folder['name']) ?></div>
                                <div class="small text-muted"><?= time_elapsed_string($folder['created_at']) ?></div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="widget-card" id="widget-recent" draggable="false" style="grid-row: span 2;">
            <div class="widget-header">
                <span>Recent Geüpload</span>
                <a href="<?= APP_URL ?>/?sort=date_desc" class="small text-primary" style="text-decoration:none;">Bekijk alles</a>
            </div>
            <?php if(empty($recentFiles)): ?>
                <div class="empty-state" style="padding: 40px;">
                    <i class="fa-solid fa-cloud-arrow-up text-muted" style="font-size: 2.5rem;"></i>
                    <p class="text-muted mt-10">Nog geen bestanden.</p>
                    <button class="btn btn-primary btn-sm mt-10" onclick="openUploadModal()">Upload Nu</button>
                </div>
            <?php else: ?>
                <div class="recent-files-list">
                    <?php foreach($recentFiles as $file): ?>
                        <?php 
                            $isImage = strpos($file['mime_type'], 'image/') === 0;
                            $thumbPath = APP_URL . '/assets/uploads/users/' . Auth::id() . '/thumbs/' . $file['filename'];
                            $origPath = APP_URL . '/assets/uploads/users/' . Auth::id() . '/' . $file['filename'];
                        ?>
                        <div class="recent-file-item" 
                             data-id="<?= $file['id'] ?>" 
                             data-url="<?= $origPath ?>" 
                             onclick="openPreview('<?= $file['id'] ?>', '<?= htmlspecialchars($file['original_name']) ?>', '<?= $file['mime_type'] ?>')">
                            <div class="recent-thumb">
                                <?php if($isImage): ?>
                                    <img src="<?= $thumbPath ?>" alt="" style="width:100%; height:100%; object-fit:cover; border-radius:6px;"
                                         onerror="this.src='<?= $origPath ?>'; this.onerror=null;">
                                <?php else: ?>
                                    <i class="fa-solid <?= getFileIcon($file['extension']) ?>"></i>
                                <?php endif; ?>
                            </div>
                            <div style="flex: 1; overflow: hidden;">
                                <div class="font-medium text-main" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    <?= htmlspecialchars($file['original_name']) ?>
                                </div>
                                <div class="small text-muted">
                                    <?= formatBytes($file['size']) ?>
                                </div>
                            </div>
                            <div class="action-btn-mini" onclick="event.stopPropagation(); window.location.href='<?= APP_URL ?>/file/download?id=<?= $file['id'] ?>'">
                                <i class="fa-solid fa-download"></i>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="widget-card" id="widget-myfiles" draggable="false">
            <div class="widget-header">
                <span>Mijn Bestanden</span>
                <a href="<?= APP_URL ?>/" class="small text-primary" style="text-decoration:none;">Naar Root</a>
            </div>
            
            <?php if(empty($myFilesWidget)): ?>
                <div class="empty-state" style="padding:20px;">
                    <p class="small text-muted">Je hoofdmap is leeg.</p>
                </div>
            <?php else: ?>
                <div style="display:flex; flex-direction:column; gap:5px;">
                    <?php foreach($myFilesWidget as $item): ?>
                        <?php 
                            if($item['type'] === 'folder') {
                                $icon = '<i class="fa-solid fa-folder" style="color:var(--folder-color)"></i>';
                                $link = APP_URL . '/?folder=' . $item['id'];
                                $onclick = "window.location.href='$link'";
                                $dataAttr = "";
                            } else {
                                $iconClass = getFileIcon($item['ext']);
                                $icon = "<i class='fa-solid $iconClass' style='color:var(--text-muted)'></i>";
                                // Paden voor preview
                                $origPath = APP_URL . '/assets/uploads/users/' . Auth::id() . '/' . $item['filename'];
                                $onclick = "openPreview('{$item['id']}', '" . htmlspecialchars($item['name']) . "', '{$item['mime']}')";
                                $dataAttr = "data-id='{$item['id']}' data-url='$origPath'";
                            }
                        ?>
                        <div class="widget-list-item" <?= $dataAttr ?> onclick="<?= $onclick ?>">
                            <div class="widget-list-icon"><?= $icon ?></div>
                            <div style="flex:1; overflow:hidden;">
                                <div class="font-medium" style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis; font-size:0.9rem;">
                                    <?= htmlspecialchars($item['name']) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="widget-card" id="widget-shared" draggable="false">
            <div class="widget-header">
                <span>Gedeeld met mij</span>
                <span class="badge badge-user"><?= count($shared) ?></span>
            </div>
            <?php if(empty($shared)): ?>
                <div class="empty-state" style="padding: 30px;">
                    <i class="fa-solid fa-share-nodes text-muted" style="font-size: 2rem;"></i>
                    <p class="small text-muted mt-10">Nog niets gedeeld.</p>
                </div>
            <?php else: ?>
                <div class="shared-list">
                    <?php foreach($shared as $item): ?>
                        <?php
                            $sharedThumb = '';
                            if ($item['item_type'] === 'file' && isset($item['item_extension'])) {
                                $icon = getFileIcon($item['item_extension']);
                                $sharedThumb = "<i class='fa-solid $icon' style='font-size:1.5rem; color:var(--text-muted);'></i>";
                            } elseif ($item['item_type'] === 'folder') {
                                $sharedThumb = "<i class='fa-solid fa-folder' style='font-size:1.5rem; color:var(--folder-color);'></i>";
                            } else {
                                $sharedThumb = "<i class='fa-solid fa-images' style='font-size:1.5rem; color:var(--primary-color);'></i>";
                            }
                        ?>
                        <div class="shared-item">
                            <div class="shared-thumb d-flex align-center justify-center bg-light">
                                <?= $sharedThumb ?>
                            </div>
                            <div style="flex: 1; overflow: hidden;">
                                <div class="font-medium text-main">
                                    <?= htmlspecialchars($item['item_name'] ?? 'Naamloos') ?>
                                </div>
                                <div class="small text-muted d-flex align-center">
                                    <img src="https://ui-avatars.com/api/?name=<?= $item['owner_name'] ?>&background=random" class="shared-avatar">
                                    <?= htmlspecialchars($item['owner_name']) ?>
                                </div>
                            </div>
                            <a href="<?= APP_URL ?>/share/<?= $item['token'] ?>" target="_blank" class="btn btn-secondary btn-sm">
                                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="mt-20 text-center">
                <a href="<?= APP_URL ?>/shared" class="btn btn-secondary" style="width: 100%; box-sizing: border-box;">Bekijk Alles</a>
            </div>
        </div>

    </div>
</div>

<script>
    // ===============================================
    // DASHBOARD LOGIC
    // ===============================================

    // 1. EDIT MODE & SPACERS
    let isEditMode = false;
    const grid = document.getElementById('dashboardGrid');
    
    function toggleDashboardEdit() {
        const container = document.getElementById('dashboardContainer');
        const btn = document.getElementById('btnEditDashboard');
        const spacerBtn = document.getElementById('btnAddSpacer');
        const togglePanel = document.getElementById('widgetTogglePanel');
        
        isEditMode = !isEditMode;
        
        if (isEditMode) {
            container.classList.add('edit-mode');
            btn.innerHTML = '<i class="fa-solid fa-check"></i> Opslaan';
            btn.classList.add('green'); 
            spacerBtn.style.display = 'flex';
            togglePanel.style.display = 'flex';
            enableDragAndDrop();
        } else {
            container.classList.remove('edit-mode');
            btn.innerHTML = '<i class="fa-solid fa-pen-to-square"></i> Wijzig Indeling';
            btn.classList.remove('green');
            spacerBtn.style.display = 'none';
            togglePanel.style.display = 'none';
            disableDragAndDrop();
            saveDashboardState();
        }
    }

    function toggleWidget(id, show) {
        const widget = document.getElementById(id);
        if(widget) widget.style.display = show ? 'flex' : 'none';
        if(!isEditMode) saveDashboardState();
    }

    // 2. FOLDER VIEW TOGGLE (Grid/List)
    function setFolderWidgetView(mode) {
        const gridView = document.getElementById('folderWidgetGrid');
        const listView = document.getElementById('folderWidgetList');
        if(!gridView || !listView) return;

        if(mode === 'list') {
            gridView.style.display = 'none';
            listView.style.display = 'flex';
        } else {
            gridView.style.display = 'grid';
            listView.style.display = 'none';
        }
        localStorage.setItem('fm_dash_folder_view', mode);
    }

    // 3. SPACERS
    function addSpacerWidget() {
        const id = 'spacer-' + Date.now();
        createSpacerElement(id, true);
    }

    function createSpacerElement(id, append = false) {
        const div = document.createElement('div');
        div.className = 'widget-card spacer';
        div.id = id;
        div.setAttribute('draggable', isEditMode);
        
        const delBtn = document.createElement('div');
        delBtn.className = 'spacer-delete';
        delBtn.innerHTML = '<i class="fa-solid fa-times"></i>';
        delBtn.onclick = function(e) {
            e.stopPropagation();
            div.remove();
        };
        div.appendChild(delBtn);

        if (append) {
            grid.appendChild(div);
            if(isEditMode) enableDragAndDrop();
        }
        return div;
    }

    // 4. DRAG & DROP
    let dragSrcEl = null;
    function handleDragStart(e) {
        this.style.opacity = '0.4'; dragSrcEl = this;
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/html', this.innerHTML);
    }
    function handleDragOver(e) {
        if (e.preventDefault) e.preventDefault();
        e.dataTransfer.dropEffect = 'move'; return false;
    }
    function handleDragEnter(e) { this.classList.add('over'); }
    function handleDragLeave(e) { this.classList.remove('over'); }
    function handleDrop(e) {
        if (e.stopPropagation) e.stopPropagation();
        if (dragSrcEl !== this) { grid.insertBefore(dragSrcEl, this); }
        return false;
    }
    function handleDragEnd(e) {
        this.style.opacity = isEditMode && this.classList.contains('spacer') ? '1' : '';
        if(!isEditMode) this.style.opacity = '';
        let items = grid.querySelectorAll('.widget-card');
        items.forEach(item => item.classList.remove('over'));
    }
    function enableDragAndDrop() {
        let items = grid.querySelectorAll('.widget-card');
        items.forEach(function(item) {
            item.setAttribute('draggable', true);
            item.addEventListener('dragstart', handleDragStart, false);
            item.addEventListener('dragenter', handleDragEnter, false);
            item.addEventListener('dragover', handleDragOver, false);
            item.addEventListener('dragleave', handleDragLeave, false);
            item.addEventListener('drop', handleDrop, false);
            item.addEventListener('dragend', handleDragEnd, false);
        });
    }
    function disableDragAndDrop() {
        let items = grid.querySelectorAll('.widget-card');
        items.forEach(function(item) {
            item.setAttribute('draggable', false);
            const clone = item.cloneNode(true);
            if(clone.classList.contains('spacer')) {
                const btn = clone.querySelector('.spacer-delete');
                if(btn) btn.onclick = (e) => { e.stopPropagation(); clone.remove(); };
            }
            item.parentNode.replaceChild(clone, item);
        });
    }

    // 5. SAVE & LOAD STATE
    function saveDashboardState() {
        const items = grid.querySelectorAll('.widget-card');
        const order = [];
        const hidden = [];

        items.forEach(item => order.push(item.id));
        
        const checkboxes = document.querySelectorAll('.widget-check input');
        checkboxes.forEach(cb => {
            let id = '';
            const txt = cb.parentNode.innerText.trim();
            if(txt.includes('Opslag')) id = 'widget-storage';
            else if(txt.includes('Snelle')) id = 'widget-pinned';
            else if(txt.includes('Bestanden')) id = 'widget-myfiles';
            else if(txt.includes('Mappen')) id = 'widget-folders';
            else if(txt.includes('Geüpload')) id = 'widget-recent';
            else if(txt.includes('Gedeeld')) id = 'widget-shared';
            
            if(id && !cb.checked) hidden.push(id);
        });

        const config = { order: order, hidden: hidden };
        localStorage.setItem('fm_dashboard_config', JSON.stringify(config));
    }

    function loadDashboardState() {
        const config = JSON.parse(localStorage.getItem('fm_dashboard_config'));
        
        if(config && config.hidden) {
            const checkboxes = document.querySelectorAll('.widget-check input');
            checkboxes.forEach(cb => {
                let id = '';
                const txt = cb.parentNode.innerText.trim();
                if(txt.includes('Opslag')) id = 'widget-storage';
                else if(txt.includes('Snelle')) id = 'widget-pinned';
                else if(txt.includes('Bestanden')) id = 'widget-myfiles';
                else if(txt.includes('Mappen')) id = 'widget-folders';
                else if(txt.includes('Geüpload')) id = 'widget-recent';
                else if(txt.includes('Gedeeld')) id = 'widget-shared';
                
                if(id && config.hidden.includes(id)) {
                    cb.checked = false;
                    const w = document.getElementById(id);
                    if(w) w.style.display = 'none';
                }
            });
        }

        if (config && config.order) {
            config.order.forEach(id => {
                if (id.startsWith('spacer-')) {
                    createSpacerElement(id, true);
                } else {
                    const item = document.getElementById(id);
                    if (item) grid.appendChild(item);
                }
            });
        }
        
        // Restore Folder View
        const folderView = localStorage.getItem('fm_dash_folder_view');
        if(folderView) setFolderWidgetView(folderView);
    }

    // 6. PINNED ITEMS & STATS
    async function loadDashboardStats() {
        try {
            const response = await fetch('<?= APP_URL ?>/settings/storage-stats');
            const data = await response.json();
            const donut = document.getElementById('dashDonut');
            if(data.total > 0 && donut) {
                const cImg='var(--color-image)', cVid='var(--color-video)', cDoc='var(--color-word)', cOth='#95a5a6';
                const s1=data.images, s2=s1+data.video, s3=s2+data.docs;
                
                donut.style.background = `conic-gradient(${cImg} 0% ${s1}%, ${cVid} ${s1}% ${s2}%, ${cDoc} ${s2}% ${s3}%, ${cOth} ${s3}% 100%)`;
                document.getElementById('dashStoragePercent').innerText = Math.round(data.total / <?= ($storageLimit == -1 ? 1 : $storageLimit) ?> * 100) + '%';
                
                document.getElementById('dashStorageLegend').innerHTML = `
                    <div title="Foto's"><span style="color:${cImg}">●</span> ${Math.round(data.images)}%</div>
                    <div title="Video"><span style="color:${cVid}">●</span> ${Math.round(data.video)}%</div>
                    <div title="Docs"><span style="color:${cDoc}">●</span> ${Math.round(data.docs)}%</div>
                `;
            }
        } catch(e) {}
    }

    function renderPinnedItems() {
        const container = document.getElementById('pinnedItemsContainer');
        const pinned = JSON.parse(localStorage.getItem('fm_pinned_items') || '[]');
        container.innerHTML = '';
        
        pinned.forEach(item => {
            const div = document.createElement('div');
            div.className = 'pinned-item';
            div.innerHTML = `
                <div class="pin-delete-badge" onclick="event.stopPropagation(); removePinnedItem('${item.id}')"><i class="fa-solid fa-times"></i></div>
                <div class="pinned-icon" style="color:${item.color}"><i class="${item.icon}"></i></div>
                <div class="pinned-name">${item.name}</div>
            `;
            div.onclick = () => window.location.href = item.url;
            div.oncontextmenu = (e) => {
                e.preventDefault();
                if(!isEditMode && confirm('Losmaken?')) removePinnedItem(item.id);
            };
            container.appendChild(div);
        });

        if(pinned.length === 0) document.getElementById('pinnedEmptyMsg').style.display = 'block';
        else document.getElementById('pinnedEmptyMsg').style.display = 'none';
    }

    function removePinnedItem(id) {
        let pinned = JSON.parse(localStorage.getItem('fm_pinned_items') || '[]');
        pinned = pinned.filter(i => i.id != id); 
        localStorage.setItem('fm_pinned_items', JSON.stringify(pinned));
        renderPinnedItems();
    }

    document.addEventListener('DOMContentLoaded', () => {
        loadDashboardStats();
        loadDashboardState();
        renderPinnedItems();
    });
</script>