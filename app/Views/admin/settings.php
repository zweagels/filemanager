<?php
// app/Views/admin/settings.php
?>

<div class="mb-20">
    <h2 class="m-0 text-main">Systeem Instellingen</h2>
    <p class="text-muted small mt-5">Beheer de globale configuratie van de applicatie.</p>
</div>

<?php if(isset($_GET['saved'])): ?>
    <div class="alert alert-success mb-20">
        <i class="fa-solid fa-check-circle"></i> Instellingen succesvol opgeslagen!
    </div>
<?php endif; ?>

<form action="<?= APP_URL ?>/admin/settings/save" method="POST" id="settingsForm">
    <input type="hidden" name="csrf_token" value="<?= Auth::getCsrfToken() ?>">

    <div class="d-flex gap-20" style="flex-wrap: wrap;">
        
        <div class="flex-1" style="min-width: 300px;">
            <div class="chart-box">
                <h4 class="mt-0 mb-15 text-primary">Algemeen</h4>
                
                <div class="form-group mb-20">
                    <label class="font-bold mb-5 d-block">Naam van de Site</label>
                    <input type="text" name="site_name" class="form-control" 
                           value="<?= htmlspecialchars($settings['site_name'] ?? 'Mijn FileManager') ?>" placeholder="Mijn Cloud">
                </div>

                <div class="switch-group mb-15 p-15" style="background:#f9f9f9; border-radius:8px; display:flex; justify-content:space-between; align-items:center;">
                    <div>
                        <strong>Registratie Toestaan</strong><br>
                        <span class="small text-muted">Nieuwe gebruikers kunnen zichzelf registreren.</span>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="allow_registration" <?= ($settings['allow_registration'] ?? '1') == '1' ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="switch-group mb-15 p-15" style="background:#fff0f0; border:1px solid #ffcccc; border-radius:8px; display:flex; justify-content:space-between; align-items:center;">
                    <div>
                        <strong class="text-danger">Onderhoudsmodus</strong><br>
                        <span class="small text-muted">Alleen admins kunnen inloggen.</span>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="maintenance_mode" <?= ($settings['maintenance_mode'] ?? '0') == '1' ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                </div>
            </div>
        </div>

        <div class="flex-1" style="min-width: 300px;">
            <div class="chart-box">
                <h4 class="mt-0 mb-15 text-primary">Uploads & Bestanden</h4>
                
                <div class="form-group mb-25">
                    <label class="font-bold mb-10 d-flex justify-between">
                        <span>Max Upload Grootte</span>
                        <span class="text-primary"><span id="sizeDisplay"><?= $settings['max_upload_size'] ?? '512' ?></span> MB</span>
                    </label>
                    
                    <div class="d-flex align-center gap-10">
                        <input type="range" class="form-range flex-1" min="1" max="2048" step="1" 
                               value="<?= $settings['max_upload_size'] ?? '512' ?>" 
                               oninput="updateSizeInput(this.value)">
                        
                        <input type="number" name="max_upload_size" id="sizeInput" class="form-control" style="width: 80px;"
                               value="<?= $settings['max_upload_size'] ?? '512' ?>" 
                               oninput="updateSizeSlider(this.value)">
                    </div>
                    <small class="text-muted">Max. toegestane bestandsgrootte per bestand.</small>
                </div>

                <div class="form-group mb-15">
                    <label class="font-bold mb-5 d-block">Toegestane Extensies</label>
                    
                    <div class="tags-input-container" onclick="document.getElementById('tagInput').focus()">
                        <div id="tagsList" class="d-flex flex-wrap gap-5">
                            </div>
                        <input type="text" id="tagInput" class="tag-input-field" placeholder="Typ extensie + Enter..." autocomplete="off">
                    </div>
                    
                    <input type="hidden" name="allowed_extensions" id="hiddenExtensions" value="<?= htmlspecialchars($settings['allowed_extensions'] ?? '') ?>">
                    
                    <div class="mt-5 small text-muted">
                        Druk op <strong>Enter</strong> of <strong>Komma</strong> om toe te voegen. Klik op <strong>&times;</strong> om te verwijderen.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-20">
        <button type="submit" class="btn btn-primary btn-lg">
            <i class="fa-solid fa-save"></i> Instellingen Opslaan
        </button>
    </div>
</form>

<style>
    /* Tags Input Styling */
    .tags-input-container {
        border: 1px solid var(--border-color);
        background: var(--body-bg);
        border-radius: 8px;
        padding: 5px;
        min-height: 46px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 5px;
        cursor: text;
    }
    .tags-input-container:focus-within {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(93, 85, 250, 0.1);
        background: white;
    }
    .tag-item {
        background: #e0e7ff;
        color: var(--primary-color);
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .tag-close {
        cursor: pointer;
        font-size: 1rem;
        line-height: 1;
        opacity: 0.6;
    }
    .tag-close:hover { opacity: 1; color: var(--danger-color); }
    .tag-input-field {
        border: none;
        outline: none;
        background: transparent;
        padding: 5px;
        flex: 1;
        min-width: 120px;
        font-size: 0.9rem;
    }

    /* Range Slider Styling */
    .form-range {
        -webkit-appearance: none;
        width: 100%;
        height: 6px;
        background: #ddd;
        border-radius: 5px;
        outline: none;
    }
    .form-range::-webkit-slider-thumb {
        -webkit-appearance: none;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: var(--primary-color);
        cursor: pointer;
        border: 2px solid white;
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    }
</style>

<script>
    // --- 1. SLIDER LOGICA ---
    function updateSizeInput(val) {
        document.getElementById('sizeInput').value = val;
        document.getElementById('sizeDisplay').innerText = val;
    }
    function updateSizeSlider(val) {
        document.querySelector('.form-range').value = val;
        document.getElementById('sizeDisplay').innerText = val;
    }

    // --- 2. TAGS INPUT LOGICA ---
    const tagInput = document.getElementById('tagInput');
    const tagsList = document.getElementById('tagsList');
    const hiddenInput = document.getElementById('hiddenExtensions');
    
    // Initialiseer tags vanuit de database waarde
    let tags = hiddenInput.value.split(',').map(t => t.trim()).filter(t => t !== '');
    renderTags();

    tagInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' || e.key === ',') {
            e.preventDefault();
            addTag(this.value);
            this.value = '';
        }
        if (e.key === 'Backspace' && this.value === '' && tags.length > 0) {
            removeTag(tags.length - 1);
        }
    });

    function addTag(text) {
        // Schoonmaken (geen punten, lowercase)
        text = text.replace(/[^a-zA-Z0-9]/g, '').toLowerCase().trim();
        if (text && !tags.includes(text)) {
            tags.push(text);
            renderTags();
            updateHiddenInput();
        }
    }

    function removeTag(index) {
        tags.splice(index, 1);
        renderTags();
        updateHiddenInput();
    }

    function renderTags() {
        tagsList.innerHTML = '';
        tags.forEach((tag, index) => {
            const el = document.createElement('div');
            el.className = 'tag-item';
            el.innerHTML = `
                <span>${tag}</span>
                <span class="tag-close" onclick="removeTag(${index})">&times;</span>
            `;
            tagsList.appendChild(el);
        });
    }

    function updateHiddenInput() {
        hiddenInput.value = tags.join(',');
    }
</script>