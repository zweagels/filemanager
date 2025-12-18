<div class="modal-overlay" id="filePickerModal" style="z-index: 9999;">
    <div class="modal-content" style="max-width: 900px; max-height: 90vh; display: flex; flex-direction: column;">
        
        <div class="modal-header">
            <div class="modal-title" id="filePickerTitle">Bestanden Koppelen</div>
            <button class="modal-close" onclick="closeModal('filePickerModal')">&times;</button>
        </div>
        
        <div style="padding: 15px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
            <div class="search-box" style="flex: 1; max-width: 300px;">
                <i class="fa-solid fa-search"></i>
                <input type="text" placeholder="Zoek bestanden..." id="filePickerSearchInput">
            </div>
            <button id="filePickerSelectBtn" class="btn btn-primary" disabled>
                <i class="fa-solid fa-link"></i> Selecteer (<span id="filePickerCount">0</span>)
            </button>
        </div>

        <div id="filePickerGrid" style="flex: 1; overflow-y: auto; padding: 15px; display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px;">
            <div style="text-align: center; padding: 50px; grid-column: 1 / -1; color: #888;">
                <i class="fa-solid fa-spinner fa-spin"></i> Bestanden laden...
            </div>
        </div>

        <input type="hidden" id="collectionId" value="<?= $currentCollectionId ?? '' ?>">
        <input type="hidden" id="collectionType" value="<?= $currentCollectionType ?? '' ?>">
        <input type="hidden" id="csrfTokenModal" value="<?= Auth::getCsrfToken() ?>">

    </div>
</div>

<script>
    let selectedFiles = new Set();
    let pickerFiles = [];
    const collectionId = document.getElementById('collectionId').value;
    const collectionType = document.getElementById('collectionType').value;
    const csrfToken = document.getElementById('csrfTokenModal').value;

    function openFilePicker() {
        if (!collectionId || !collectionType) {
            alert("Fout: Geen collectie ID of Type gedefinieerd.");
            return;
        }
        
        document.getElementById('filePickerTitle').innerText = 
            `Bestanden koppelen aan ${collectionType === 'album' ? 'Album' : 'Categorie'} (ID: ${collectionId})`;

        loadAvailableFiles(); 
        openModal('filePickerModal');

        const searchInput = document.getElementById('filePickerSearchInput');
        if (searchInput && !searchInput._listenerAdded) {
            searchInput.addEventListener('input', filterFiles);
            searchInput._listenerAdded = true;
        }

        const selectBtn = document.getElementById('filePickerSelectBtn');
        if (selectBtn && !selectBtn._listenerAdded) {
            selectBtn.addEventListener('click', attachSelectedFiles);
            selectBtn._listenerAdded = true;
        }
    }

    // Bestandslading via AJAX
    async function loadAvailableFiles() {
        const grid = document.getElementById('filePickerGrid');
        grid.innerHTML = '<div style="text-align: center; padding: 50px; grid-column: 1 / -1; color: #888;"><i class="fa-solid fa-spinner fa-spin"></i> Bestanden laden...</div>';
        
        selectedFiles.clear();
        updateSelectionUI();

        try {
            const response = await fetch(`${APP_URL}/api/files/all`); 
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            // FIX: Controleer of de response leeg is (geen JSON)
            const text = await response.text();
            if (!text) {
                pickerFiles = [];
            } else {
                pickerFiles = JSON.parse(text);
            }
            
        } catch (e) {
            console.error("Fout bij het laden van bestanden:", e);
             grid.innerHTML = '<div style="text-align: center; padding: 50px; grid-column: 1 / -1; color: var(--danger-color);">❌ Fout bij het laden van bestanden. (API of Netwerk)</div>';
             pickerFiles = [];
             return;
        }

        renderFiles(pickerFiles);
    }
    
    // Bestanden filteren
    function filterFiles() {
        const query = document.getElementById('filePickerSearchInput').value.toLowerCase();
        const filtered = pickerFiles.filter(file => file.original_name.toLowerCase().includes(query));
        renderFiles(filtered);
    }

    // Bestanden renderen
    function renderFiles(files) {
        const grid = document.getElementById('filePickerGrid');
        if (files.length === 0) {
            grid.innerHTML = '<div style="text-align: center; padding: 50px; grid-column: 1 / -1; color: #888;">Geen bestanden beschikbaar om te koppelen.</div>';
            return;
        }
        
        let html = '';
        files.forEach(file => {
            const isImage = file.mime_type.startsWith('image/');
            const isSelected = selectedFiles.has(file.id.toString());
            const iconClass = getFileIcon(file.extension); 
            const filePath = `${APP_URL}/assets/uploads/users/${USER_ID}/${file.filename}`;
            
            html += `
                <div class="file-card picker-card ${isSelected ? 'selected' : ''}" 
                     data-id="${file.id}" 
                     data-type="file"
                     onclick="toggleFileSelection(this, '${file.id}')">
                    
                    <div class="select-check">
                        <i class="fa-solid fa-check"></i>
                    </div>
                    
                    <div class="file-preview" style="height: 60px; display: flex; align-items: center; justify-content: center; overflow: hidden; background: var(--input-bg);">
                        ${isImage ? `<img src="${filePath}" alt="${file.original_name}" style="width: 100%; height: 100%; object-fit: cover;">` : `<i class="file-icon-type fa-solid ${iconClass}" style="font-size: 1.8rem; color: var(--text-muted);"></i>`}
                    </div>
                    
                    <div class="file-name" style="font-size: 0.7rem; padding: 5px; text-align: center; overflow: hidden; white-space: nowrap; text-overflow: ellipsis;">
                        ${file.original_name}
                    </div>
                </div>
            `;
        });
        grid.innerHTML = html;
    }
    
    // Bestand selecteren/deselecteren (Logica ongewijzigd)
    function toggleFileSelection(element, fileId) {
        if (collectionType === 'category') {
             if (selectedFiles.has(fileId)) {
                 selectedFiles.delete(fileId);
                 element.classList.remove('selected');
             } else {
                 document.querySelectorAll('#filePickerGrid .picker-card.selected').forEach(card => {
                     card.classList.remove('selected');
                 });
                 selectedFiles.clear();
                 element.classList.add('selected');
                 selectedFiles.add(fileId);
             }
        } else {
            if (selectedFiles.has(fileId)) {
                selectedFiles.delete(fileId);
                element.classList.remove('selected');
            } else {
                selectedFiles.add(fileId);
                element.classList.add('selected');
            }
        }
        updateSelectionUI();
    }

    // UI van selectieknop bijwerken (Logica ongewijzigd)
    function updateSelectionUI() {
        const count = selectedFiles.size;
        const selectBtn = document.getElementById('filePickerSelectBtn');
        document.getElementById('filePickerCount').innerText = count;

        if (count > 0) {
            selectBtn.disabled = false;
        } else {
            selectBtn.disabled = true;
        }
    }

    // Koppel de geselecteerde bestanden (Logica ongewijzigd)
    async function attachSelectedFiles() {
        const url = (collectionType === 'album') ? `${APP_URL}/albums/attach` : `${APP_URL}/categories/attach`;
        const payload = {
            collection_id: collectionId,
            csrf_token: csrfToken
        };
        
        if (collectionType === 'album') {
            payload.file_ids = Array.from(selectedFiles);
        } else {
            if(selectedFiles.size === 0) return;
            payload.file_id = Array.from(selectedFiles)[0];
        }

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const result = await response.json();
            
            if (result.success) {
                alert(`Succes: ${selectedFiles.size} bestand(en) gekoppeld aan ${collectionType}.`);
                closeModal('filePickerModal');
                window.location.reload();
            } else {
                alert('Fout bij het koppelen van bestanden: ' + (result.error || 'Onbekende fout'));
            }
        } catch (e) {
            alert('Netwerkfout bij koppelen.');
        }
    }
</script>