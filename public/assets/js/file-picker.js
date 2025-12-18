/**
 * file-picker.js
 * Vernieuwde logica met mappen-navigatie.
 */

let pickerSelection = new Set(); // Geselecteerde IDs
let currentPickerFolder = null;  // Huidige map in de picker (null = root)
let pickerFilesCache = [];       // Cache voor zoekfunctie
let pickerFoldersCache = [];     // Cache voor zoekfunctie

/**
 * Opent de picker modal.
 * @param {string|number} targetId - ID van Album/Categorie
 * @param {string} type - 'album' of 'category'
 */
function openFilePicker(targetId, type) {
    // 1. Reset State
    pickerSelection.clear();
    currentPickerFolder = null;
    
    document.getElementById('pickerTargetId').value = targetId;
    document.getElementById('pickerTargetType').value = type;
    document.getElementById('pickerSearch').value = '';
    document.getElementById('pickerSelectedCount').innerText = '0 geselecteerd';
    
    // 2. Open Modal
    if(typeof openModal === 'function') openModal('filePickerModal');
    
    // 3. Inhoud laden (Root)
    loadPickerContent(null);
}

/**
 * Haalt inhoud op van een specifieke map.
 */
async function loadPickerContent(folderId) {
    currentPickerFolder = folderId;
    const grid = document.getElementById('filePickerGrid');
    grid.innerHTML = '<div style="text-align:center; padding: 40px; color: #888;"><i class="fa-solid fa-spinner fa-spin" style="font-size: 2rem;"></i><p>Laden...</p></div>';

    try {
        // We gebruiken endpoint /file/list-all (die we in de router koppelen aan listContent)
        let url = `${APP_URL}/file/list-all`;
        if (folderId) url += `?folder_id=${folderId}`;

        const response = await fetch(url); 
        const data = await response.json();
        
        if (data.success) {
            pickerFilesCache = data.files;
            pickerFoldersCache = data.folders;
            renderPickerGrid(data.folders, data.files, data.parent_id);
        } else {
            grid.innerHTML = '<div class="text-center p-20 text-danger">Kon inhoud niet laden.</div>';
        }
    } catch (e) {
        console.error(e);
        grid.innerHTML = '<div class="text-center p-20 text-danger">Netwerkfout.</div>';
    }
}

/**
 * Render de mappen en bestanden in het grid.
 */
function renderPickerGrid(folders, files, parentId) {
    const grid = document.getElementById('filePickerGrid');
    grid.innerHTML = '';

    // 1. TERUG KNOP (Als we niet in root zitten)
    if (currentPickerFolder !== null) {
        const backDiv = document.createElement('div');
        backDiv.className = 'picker-card folder-card back-card';
        backDiv.onclick = () => loadPickerContent(parentId === 'root' ? null : parentId);
        backDiv.innerHTML = `
            <div class="file-preview" style="background:#f1f3f5; color:#888;">
                <i class="fa-solid fa-turn-up fa-flip-horizontal" style="font-size: 1.5rem;"></i>
            </div>
            <div class="file-name small">.. (Terug)</div>
        `;
        grid.appendChild(backDiv);
    }

    // 2. MAPPEN
    if (folders && folders.length > 0) {
        folders.forEach(folder => {
            const div = document.createElement('div');
            div.className = 'picker-card folder-card';
            div.onclick = () => loadPickerContent(folder.id);
            div.innerHTML = `
                <div class="file-preview" style="color: ${folder.color || '#ffd700'};">
                    <i class="fa-solid fa-folder" style="font-size: 2.5rem;"></i>
                </div>
                <div class="file-name small">${folder.name}</div>
            `;
            grid.appendChild(div);
        });
    }

    // 3. BESTANDEN
    if (files && files.length > 0) {
        files.forEach(file => {
            const isSelected = pickerSelection.has(file.id.toString());
            
            const div = document.createElement('div');
            div.className = `picker-card file-card ${isSelected ? 'selected' : ''}`;
            div.onclick = (e) => togglePickerFile(file.id, div);

            // Preview bepalen
            let previewHtml = '';
            if (file.thumb) {
                previewHtml = `<img src="${file.thumb}" style="width:100%; height:100%; object-fit:cover; border-radius:4px;">`;
            } else {
                previewHtml = `<i class="fa-solid ${file.icon_class}" style="font-size: 2rem; color: #888;"></i>`;
            }

            div.innerHTML = `
                <div class="file-preview" style="height: 60px; display:flex; align-items:center; justify-content:center; background:#f0f2f5; margin-bottom:8px; border-radius:4px;">
                    ${previewHtml}
                </div>
                <div class="file-name small" style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                    ${file.name}
                </div>
                <div class="select-check" style="${isSelected ? 'display:flex' : ''}">
                    <i class="fa-solid fa-check"></i>
                </div>
            `;
            grid.appendChild(div);
        });
    }

    if (folders.length === 0 && files.length === 0 && currentPickerFolder === null) {
        grid.innerHTML = '<div class="text-center p-20 text-muted">Geen bestanden gevonden.</div>';
    } else if (folders.length === 0 && files.length === 0) {
        grid.innerHTML += '<div class="text-center p-20 text-muted" style="width:100%; grid-column: 1 / -1;">Deze map is leeg.</div>';
    }
}

/**
 * Filter functie (Zoekbalk)
 */
function filterPickerFiles(query) {
    if (!query) {
        // Herstel originele weergave
        // We hebben parent_id niet lokaal opgeslagen in de cache variabele, 
        // dus we herladen de huidige map voor het gemak
        loadPickerContent(currentPickerFolder); 
        return;
    }

    const term = query.toLowerCase();
    const filteredFolders = pickerFoldersCache.filter(f => f.name.toLowerCase().includes(term));
    const filteredFiles = pickerFilesCache.filter(f => f.name.toLowerCase().includes(term));
    
    // Render de gefilterde set (zonder parent ID navigatie logica tijdens typen)
    renderPickerGrid(filteredFolders, filteredFiles, null);
}

/**
 * Selectie Toggle
 */
function togglePickerFile(id, cardElement) {
    const strId = id.toString();
    const checkIcon = cardElement.querySelector('.select-check');

    if (pickerSelection.has(strId)) {
        pickerSelection.delete(strId);
        cardElement.classList.remove('selected');
        if(checkIcon) checkIcon.style.display = 'none';
    } else {
        pickerSelection.add(strId);
        cardElement.classList.add('selected');
        if(checkIcon) checkIcon.style.display = 'flex';
    }
    
    document.getElementById('pickerSelectedCount').innerText = `${pickerSelection.size} geselecteerd`;
}

/**
 * Opslaan
 */
async function submitFilePicker() {
    const targetId = document.getElementById('pickerTargetId').value;
    const type = document.getElementById('pickerTargetType').value;
    const selectedIds = Array.from(pickerSelection);

    if (selectedIds.length === 0) {
        alert("Selecteer ten minste één bestand.");
        return;
    }

    const btn = document.querySelector('#filePickerModal .btn-primary');
    const oldText = btn.innerText;
    btn.disabled = true;
    btn.innerText = 'Bezig...';

    try {
        const endpoint = (type === 'album') ? `${APP_URL}/albums/add-files` : `${APP_URL}/categories/add-files`;

        const response = await fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                id: targetId,
                files: selectedIds,
                csrf_token: (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : ''
            })
        });

        const result = await response.json();

        if (result.success) {
            if(typeof showToast === 'function') showToast(`${result.count} bestanden gekoppeld!`, 'success');
            if(typeof closeModal === 'function') closeModal('filePickerModal');
            setTimeout(() => window.location.reload(), 500);
        } else {
            alert('Fout: ' + (result.error || 'Kon niet koppelen'));
            btn.disabled = false;
            btn.innerText = oldText;
        }
    } catch (e) {
        console.error(e);
        alert('Netwerkfout.');
        btn.disabled = false;
        btn.innerText = oldText;
    }
}