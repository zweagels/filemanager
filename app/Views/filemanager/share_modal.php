<?php
// app/Views/filemanager/share_modal.php
?>

<div class="modal-overlay" id="shareModal">
    <div class="modal-content" style="max-width: 550px; padding: 0; overflow: hidden; display: flex; flex-direction: column; max-height: 90vh;">
        
        <div class="modal-header" style="padding: 20px; border-bottom: 1px solid var(--border-color);">
            <div class="modal-title">Delen & Toegang</div>
            <button class="modal-close" onclick="closeModal('shareModal')">&times;</button>
        </div>

        <div class="settings-tabs" id="shareTabs" style="padding: 0 20px; margin-bottom: 0;">
            <button class="tab-link active" onclick="switchShareTab('tab-public')">
                <i class="fa-solid fa-link"></i> Publieke Link
            </button>
            <button class="tab-link" id="tabLinkCollab" onclick="switchShareTab('tab-collab')">
                <i class="fa-solid fa-users"></i> Samenwerken
            </button>
            <button class="tab-link" id="tabLinkRequest" onclick="switchShareTab('tab-request')">
                <i class="fa-solid fa-cloud-arrow-down"></i> Aanvraag
            </button>
        </div>
        
        <div style="padding: 20px; overflow-y: auto; flex: 1;">
            
            <input type="hidden" id="shareId">
            <input type="hidden" id="shareType">
            <p class="mb-15 text-muted small">Item: <strong id="shareItemName" class="text-main">...</strong></p>

            <div id="tab-public" class="share-tab-content" style="display:block;">
                <div id="shareStep1">
                    <p class="text-muted small">Maak een unieke link voor externe toegang.</p>
                    
                    <div class="form-group">
                        <label>Verloopdatum (Optioneel)</label>
                        <input type="date" id="shareExpires" class="form-control">
                    </div>

                    <button class="btn btn-primary w-100" onclick="createShareLink()">Link Genereren</button>
                </div>

                <div id="shareStep2" style="display:none; text-align:center;">
                    <div style="font-size:3rem; color:var(--success-color); margin-bottom:15px;">
                        <i class="fa-solid fa-check-circle"></i>
                    </div>
                    <h3 class="mt-0">Link Aangemaakt!</h3>
                    
                    <div class="d-flex gap-10 mt-20">
                        <input type="text" id="shareResultLink" class="form-control text-center font-bold text-primary" readonly>
                        <button class="btn btn-primary" onclick="copyShareLink()">
                            <i class="fa-regular fa-copy"></i>
                        </button>
                    </div>
                    <div class="mt-15">
                        <button class="btn btn-secondary btn-sm" onclick="resetShareModal()">Nog een maken</button>
                    </div>
                </div>
            </div>

            <div id="tab-collab" class="share-tab-content" style="display:none;">
                <p class="text-muted small mb-15">Nodig interne gebruikers uit om deze map te beheren.</p>
                
                <div class="d-flex gap-10 mb-15">
                    <div style="position: relative; flex: 1;">
                        <input type="text" id="collabSearch" class="form-control" placeholder="Zoek gebruiker..." autocomplete="off">
                        <div id="collabSearchResults" style="position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid var(--border-color); border-radius: 8px; z-index: 100; display: none; max-height: 200px; overflow-y: auto;"></div>
                    </div>
                </div>

                <div class="chart-box p-0">
                    <div id="collaboratorsList" style="max-height: 200px; overflow-y: auto;">
                        <p class="p-15 text-muted small text-center">Laden...</p>
                    </div>
                </div>
            </div>

            <div id="tab-request" class="share-tab-content" style="display:none;">
                
                <div id="reqStepForm">
                    <p class="text-muted small mb-15">
                        Laat anderen bestanden uploaden naar deze map via een veilige link.
                    </p>

                    <div class="form-group">
                        <label>Titel van de aanvraag</label>
                        <input type="text" id="reqTitle" class="form-control" placeholder="bv. Foto's Bruiloft">
                    </div>

                    <div class="form-group">
                        <label>Verloopdatum</label>
                        <input type="date" id="reqExpires" class="form-control">
                    </div>

                    <button class="btn btn-primary w-100" onclick="createRequestLink()">Link Genereren</button>
                </div>

                <div id="reqStepResult" style="display: none; text-align: center;">
                    <div style="font-size:3rem; color:var(--success-color); margin-bottom:15px;">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                    </div>
                    <h3 class="mt-0">Upload Link Klaar!</h3>
                    
                    <div class="d-flex gap-10 mt-20">
                        <input type="text" id="reqResultLink" class="form-control text-center font-bold text-primary" readonly>
                        <button class="btn btn-primary" onclick="copyRequestLink()">
                            <i class="fa-regular fa-copy"></i>
                        </button>
                    </div>
                    <div class="mt-15">
                        <button class="btn btn-secondary btn-sm" onclick="resetShareModal()">Nog een maken</button>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    function switchShareTab(tabId) {
        // Hide all contents
        document.querySelectorAll('.share-tab-content').forEach(el => el.style.display = 'none');
        // Deactivate all tabs
        document.querySelectorAll('#shareTabs .tab-link').forEach(el => el.classList.remove('active'));
        
        // Activate target
        document.getElementById(tabId).style.display = 'block';
        
        // Find button that triggers this tab (simpel loopje)
        const buttons = document.querySelectorAll('#shareTabs .tab-link');
        if (tabId === 'tab-public') buttons[0].classList.add('active');
        if (tabId === 'tab-collab') buttons[1].classList.add('active');
        if (tabId === 'tab-request') buttons[2].classList.add('active');

        // Lazy load logic
        if (tabId === 'tab-collab') {
            if(typeof loadCollaborators === 'function') loadCollaborators();
        }
    }
</script>