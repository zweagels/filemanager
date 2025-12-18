<div class="dashboard-header-bar">
    <div class="header-left-section">
        <div style="font-size: 1.2rem; font-weight: 700; color: var(--text-main);">
            <i class="fa-solid fa-tags" style="margin-right: 10px; color: var(--primary-color);"></i> Categorieën
        </div>
    </div>
    
    <div class="header-right-section">
        <button class="btn btn-primary btn-sm" onclick="openModal('createCategoryModal')">
            <i class="fa-solid fa-plus"></i> Nieuwe Categorie
        </button>
    </div>
</div>

<div class="content-wrapper">
    <?php if (!empty($categories)): ?>
        <div class="file-grid">
            <?php foreach ($categories as $cat): ?>
                <div class="file-card" 
                     data-id="<?= $cat['id'] ?>" 
                     data-type="category" 
                     data-name="<?= htmlspecialchars($cat['name']) ?>"
                     onclick="if(!event.target.closest('.action-btn-mini')) window.location.href='<?= APP_URL ?>/categories/<?= $cat['id'] ?>'">
                    
                    <div class="file-preview" style="background-color: transparent; position: relative; display:flex; justify-content:center; align-items:center;">
                        <div style="width: 80px; height: 80px; border-radius: 50%; background-color: <?= $cat['color'] ?? '#5d55fa' ?>; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                            <i class="fa-solid fa-tag" style="font-size: 2rem; color: white;"></i>
                        </div>
                    </div>
                    
                    <div class="file-name" title="<?= htmlspecialchars($cat['name']) ?>" style="margin-top: 15px; font-weight: 600;">
                        <?= htmlspecialchars($cat['name']) ?>
                    </div>
                    <div style="text-align: center; font-size: 0.8rem; color: #999; margin-bottom: 10px;">
                        0 items
                    </div>
                    
                    <div class="hover-actions">
                        <div class="action-btn-mini" title="Openen" onclick="window.location.href='<?= APP_URL ?>/categories/<?= $cat['id'] ?>'">
                            <i class="fa-solid fa-folder-open"></i>
                        </div>
                        <div class="action-btn-mini" title="Bewerken" onclick="event.stopPropagation(); openEditCollectionModal('<?= $cat['id'] ?>', 'category', '<?= htmlspecialchars($cat['name']) ?>', '<?= $cat['color'] ?? '' ?>', '')">
                            <i class="fa-solid fa-pen"></i>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div style="text-align: center; padding: 80px 20px; color: #888;">
            <i class="fa-solid fa-tags" style="font-size: 4rem; margin-bottom: 20px; opacity: 0.5;"></i>
            <h3>Nog geen categorieën</h3>
            <p>Maak categorieën aan om je bestanden te labelen.</p>
            <button class="btn btn-primary" onclick="openModal('createCategoryModal')" style="margin-top: 20px;">
                Categorie Aanmaken
            </button>
        </div>
    <?php endif; ?>
</div>

<div class="modal-overlay" id="createCategoryModal">
    <div class="modal-content" style="max-width: 400px;">
        <div class="modal-header">
            <div class="modal-title">Nieuwe Categorie</div>
            <button class="modal-close" onclick="closeModal('createCategoryModal')">&times;</button>
        </div>
        <form action="<?= APP_URL ?>/categories/create" method="POST">
            <input type="hidden" name="csrf_token" value="<?= Auth::getCsrfToken() ?>">
            
            <div class="form-group">
                <label>Naam</label>
                <input type="text" name="name" class="form-control" required autofocus placeholder="bv. Werk, Privé, Administratie">
            </div>
            
            <div class="form-group">
                <label>Kleur</label>
                <div style="display:flex; gap:10px; align-items:center;">
                    <input type="color" name="color" value="#5d55fa" style="width:50px; height:40px; cursor:pointer; border:none; background:none;">
                    <span style="font-size:0.9rem; color:#888;">Kies een labelkleur</span>
                </div>
            </div>

            <div style="text-align: right; margin-top: 20px;">
                <button type="submit" class="btn btn-primary">Aanmaken</button>
            </div>
        </form>
    </div>
</div>