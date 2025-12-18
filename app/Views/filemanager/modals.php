<?php
// app/Views/filemanager/modals.php
?>

<div class="modal-overlay" id="newFolderModal">
    <div class="modal-content" style="max-width: 400px;">
        <div class="modal-header">
            <div class="modal-title">Nieuwe Map</div>
            <button class="modal-close" onclick="closeModal('newFolderModal')">&times;</button>
        </div>
        
        <form onsubmit="createFolder(event)">
            <input type="hidden" id="newFolderParentId" value="">
            <div class="form-group">
                <label>Naam van de map</label>
                <input type="text" id="newFolderName" class="form-control" placeholder="bv. Documenten" required autofocus>
            </div>
            <div class="d-flex justify-end mt-20">
                <button type="button" class="btn btn-secondary" onclick="closeModal('newFolderModal')" style="margin-right: 10px;">Annuleren</button>
                <button type="submit" class="btn btn-primary">Aanmaken</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="uploadModal" style="z-index: 10010;">
    <div class="modal-content" style="max-width: 600px; display:flex; flex-direction:column; max-height:85vh;">
        <div class="modal-header">
            <div class="modal-title">Bestanden Uploaden</div>
            <button class="modal-close" onclick="resetUploadForm()">&times;</button>
        </div>
        <div id="uploadStepDrop" style="display: block; flex: 1;">
            <div class="upload-area" onclick="document.getElementById('fileInput').click()">
                <div class="upload-icon"><i class="fa-solid fa-cloud-arrow-up"></i></div>
                <p>Sleep bestanden hierheen of <strong>klik om te selecteren</strong></p>
            </div>
            <input type="file" id="fileInput" multiple class="d-none" onchange="handleFileSelect(event)">
        </div>
        <div id="uploadStepQueue" style="display: none; flex-direction: column; flex: 1; overflow: hidden;">
            <div class="mb-10 font-bold text-main" style="padding: 0 5px;"><span id="queueCount">0</span> bestanden in wachtrij</div>
            <div class="upload-queue-list" id="uploadQueueList" style="flex: 1; overflow-y: auto; border: 1px solid var(--border-color); border-radius: 8px; margin-bottom: 15px; background: #f9f9f9; min-height: 150px;"></div>
            <div id="uploadProgressContainer" style="display: none; margin-top: 10px;">
                <div class="d-flex justify-between small mb-5"><span>Totaal voortgang</span><span id="totalPercent">0%</span></div>
                <div style="background:#eee; height:8px; border-radius:4px; overflow:hidden;"><div id="totalProgressBar" style="background:var(--primary-color); width:0%; height:100%; transition:width 0.2s;"></div></div>
            </div>
            <div class="mt-20 d-flex gap-10 justify-end">
                <button class="btn btn-secondary" id="btnCancelUpload" onclick="resetUploadForm()">Annuleren</button>
                <button class="btn btn-primary" id="btnStartUpload" onclick="startUploadQueue()"><i class="fa-solid fa-play"></i> Start Upload</button>
            </div>
        </div>
    </div>
</div>

<div class="modal-overlay" id="renameModal" style="z-index: 10005;">
    <div class="modal-content" style="max-width: 450px;">
        <div class="modal-header">
            <div class="modal-title">Naam Wijzigen</div>
            <button class="modal-close" onclick="closeModal('renameModal')">&times;</button>
        </div>
        <form onsubmit="submitRename(event)">
            <input type="hidden" id="renameId">
            <input type="hidden" id="renameType">
            <div class="form-group">
                <label>Nieuwe naam</label>
                <input type="text" id="renameInput" class="form-control" required>
            </div>
            <div class="d-flex gap-10 justify-end mt-20">
                <button type="button" class="btn btn-secondary" onclick="closeModal('renameModal')">Annuleren</button>
                <button type="submit" class="btn btn-primary">Opslaan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="editCollectionModal" style="z-index: 10005;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <div class="modal-title" id="editCollectionTitle">Bewerken</div>
            <button class="modal-close" onclick="closeModal('editCollectionModal')">&times;</button>
        </div>
        <form onsubmit="submitEditCollection(event)">
            <input type="hidden" id="editColId">
            <input type="hidden" id="editColType">
            <div class="form-group">
                <label>Naam</label>
                <input type="text" id="editColName" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Kleur</label>
                <div class="d-flex gap-10 align-center">
                    <input type="color" id="editColColor" style="width:50px; height:40px; cursor:pointer; border:none; background:none;">
                    <span class="small text-muted">Klik om kleur te kiezen</span>
                </div>
            </div>
            <div class="form-group" id="editIconGroup" style="display:none;">
                <label>Icoon</label>
                <div class="d-flex gap-10 align-center">
                    <div id="editIconPreview" style="font-size: 1.5rem; color: var(--primary-color); width: 40px; text-align: center; background: #f9f9f9; border-radius: 6px; padding: 5px;">
                        <i class="fa-solid fa-images"></i>
                    </div>
                    <input type="hidden" id="editColIcon" value="fa-images">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="toggleIconPicker('edit')">Wijzig</button>
                </div>
            </div>
            <div class="d-flex gap-10 justify-end mt-20">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editCollectionModal')">Annuleren</button>
                <button type="submit" class="btn btn-primary">Opslaan</button>
            </div>
        </form>
    </div>
</div>

<div id="iconPickerContainer" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 10020; background: rgba(0,0,0,0.5); backdrop-filter: blur(2px);">
    <div style="background: white; width: 90%; max-width: 600px; height: 80vh; margin: 5vh auto; border-radius: 12px; display: flex; flex-direction: column; padding: 20px; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
        <div class="d-flex justify-between align-center mb-15">
            <h3 class="m-0">Kies een icoon</h3>
            <button onclick="document.getElementById('iconPickerContainer').style.display='none'" style="border:none; background:none; font-size:1.5rem; cursor:pointer;">&times;</button>
        </div>
        <input type="text" id="iconSearchInput" class="form-control mb-15" placeholder="Zoek icoon...">
        <div id="iconPickerGrid" style="flex: 1; overflow-y: auto; display: grid; grid-template-columns: repeat(auto-fill, minmax(60px, 1fr)); gap: 10px; padding: 5px;"></div>
        <input type="hidden" id="pickerContext"> 
    </div>
</div>

<div class="modal-overlay" id="genericConfirmModal" style="z-index: 20000;">
    <div class="modal-content" style="max-width: 400px; text-align: center;">
        <div style="font-size: 3rem; color: var(--warning-color); margin-bottom: 15px;"><i class="fa-solid fa-circle-question"></i></div>
        <h3 style="margin: 0 0 10px 0;" id="gConfirmTitle">Weet je het zeker?</h3>
        <p id="gConfirmText" style="color: var(--text-muted); margin-bottom: 25px;">...</p>
        <div style="display: flex; gap: 10px; justify-content: center;">
            <button class="btn btn-secondary" onclick="closeModal('genericConfirmModal')">Annuleren</button>
            <button class="btn btn-primary" id="gConfirmBtn">Bevestigen</button>
        </div>
    </div>
</div>

<script>
    // BASIS MODAL FUNCTIES (Essentieel voor newFolder, rename etc.)
    function openNewFolderModal() {
        const urlParams = new URLSearchParams(window.location.search);
        document.getElementById('newFolderParentId').value = urlParams.get('folder') || '';
        document.getElementById('newFolderName').value = '';
        openModal('newFolderModal');
    }
    function openRenameModal(id, type, currentName) {
        document.getElementById('renameId').value = id;
        document.getElementById('renameType').value = type;
        document.getElementById('renameInput').value = currentName;
        openModal('renameModal');
        setTimeout(() => document.getElementById('renameInput').focus(), 100);
    }
    function openEditCollectionModal(id, type, name, color = '#5d55fa', icon = 'fa-images') {
        document.getElementById('editColId').value = id;
        document.getElementById('editColType').value = type;
        document.getElementById('editColName').value = name;
        document.getElementById('editColColor').value = color;
        document.getElementById('editCollectionTitle').innerText = (type === 'album') ? 'Album Bewerken' : 'Categorie Bewerken';
        const iconGroup = document.getElementById('editIconGroup');
        if (type === 'album') {
            iconGroup.style.display = 'block';
            document.getElementById('editColIcon').value = icon || 'fa-images';
            document.getElementById('editIconPreview').innerHTML = `<i class="fa-solid ${icon || 'fa-images'}"></i>`;
        } else {
            iconGroup.style.display = 'none';
        }
        openModal('editCollectionModal');
    }
    
    // AJAX SUBMIT FUNCTIES
    async function submitRename(e) {
        e.preventDefault();
        const id = document.getElementById('renameId').value;
        const type = document.getElementById('renameType').value;
        const newName = document.getElementById('renameInput').value.trim();
        const btn = e.target.querySelector('button[type="submit"]');
        if (!newName) return;
        btn.disabled = true; btn.innerText = 'Opslaan...';
        try {
            const endpoint = (type === 'folder') ? `${APP_URL}/folder/rename` : `${APP_URL}/file/rename`;
            const response = await fetch(endpoint, {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: id, name: newName, csrf_token: CSRF_TOKEN })
            });
            const result = await response.json();
            if (result.success) {
                if(typeof showToast === 'function') showToast('Naam gewijzigd!', 'success');
                closeModal('renameModal');
                setTimeout(() => window.location.reload(), 300);
            } else { alert('Fout: ' + result.error); btn.disabled = false; btn.innerText = 'Opslaan'; }
        } catch (error) { alert('Netwerkfout.'); btn.disabled = false; btn.innerText = 'Opslaan'; }
    }

    async function submitEditCollection(e) {
        e.preventDefault();
        const id = document.getElementById('editColId').value;
        const type = document.getElementById('editColType').value;
        const name = document.getElementById('editColName').value.trim();
        const color = document.getElementById('editColColor').value;
        const icon = document.getElementById('editColIcon').value; 
        const btn = e.target.querySelector('button[type="submit"]');
        if(!name) return;
        btn.disabled = true; btn.innerText = 'Opslaan...';
        try {
            const endpoint = (type === 'album') ? `${APP_URL}/albums/update` : `${APP_URL}/categories/update`;
            const payload = { id: id, name: name, color: color, csrf_token: CSRF_TOKEN };
            if (type === 'album') payload.icon = icon;
            const response = await fetch(endpoint, {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const result = await response.json();
            if(result.success) {
                if(typeof showToast === 'function') showToast('Opgeslagen!', 'success');
                closeModal('editCollectionModal');
                setTimeout(() => window.location.reload(), 300);
            } else { alert('Fout: ' + result.error); btn.disabled = false; btn.innerText = 'Opslaan'; }
        } catch(e) { alert('Netwerkfout.'); btn.disabled = false; btn.innerText = 'Opslaan'; }
    }
    
    function toggleIconPicker(context) {
        if (typeof window.showIconPicker === 'function') window.showIconPicker(); 
        else document.getElementById('iconPickerContainer').style.display = 'block';
    }
</script>