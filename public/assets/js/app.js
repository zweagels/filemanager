// public/assets/js/app.js

document.addEventListener('DOMContentLoaded', function() {
    // 1. Dark Mode Init
    if (localStorage.getItem('fm_dark_mode') === 'true') {
        document.body.classList.add('dark-mode');
        const toggle = document.getElementById('darkModeToggle');
        if (toggle) toggle.checked = true;
    }
    
    // 2. Global Search Init
    initGlobalSearch();

    // 3. Paste Event (Ctrl+V)
    document.addEventListener('paste', handlePaste);

    // 4. Centrale Event Listeners (Grid Click/DblClick/Touch)
    initCentralizedListeners();

    // 5. Sortering Onthouden
    initSortPersistence();
});

// =========================================================
// 0. SESSIE BEVEILIGING & FETCH WRAPPER
// =========================================================
const originalFetch = window.fetch;
window.fetch = async function(...args) {
    try {
        const response = await originalFetch(...args);
        // Als de server een redirect stuurt naar login (sessie verlopen)
        if (response.redirected && response.url.includes('/login')) {
            window.location.reload(); 
            return new Promise(() => {}); 
        }
        return response;
    } catch (error) {
        throw error;
    }
};

// =========================================================
// 1. MAPPEN & NAVIGATIE
// =========================================================

/**
 * Maakt een nieuwe map aan via AJAX (voorkomt CSRF fouten).
 */
async function createFolder(e) {
    e.preventDefault(); // Voorkom form submit refresh

    const nameInput = document.getElementById('newFolderName');
    const parentInput = document.getElementById('newFolderParentId');
    const btn = e.target.querySelector('button[type="submit"]');
    
    const name = nameInput.value.trim();
    const parentId = parentInput.value;
    const csrfToken = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';

    if (!name) return;

    // UI Feedback
    const oldText = btn.innerText;
    btn.innerText = 'Bezig...';
    btn.disabled = true;

    try {
        const response = await fetch(`${APP_URL}/folder/create`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                name: name, 
                parent_id: parentId,
                csrf_token: csrfToken 
            })
        });

        const result = await response.json();

        if (result.success) {
            showToast('Map aangemaakt!', 'success');
            closeModal('newFolderModal');
            setTimeout(() => window.location.reload(), 300);
        } else {
            alert('Fout: ' + (result.error || 'Kon map niet maken.'));
            btn.innerText = oldText;
            btn.disabled = false;
        }
    } catch (error) {
        console.error(error);
        alert('Netwerkfout.');
        btn.innerText = oldText;
        btn.disabled = false;
    }
}

// =========================================================
// 2. SORTERING & NAVIGATIE
// =========================================================
function initSortPersistence() {
    const sortSelect = document.getElementById('sortSelect');
    if (!sortSelect) return;

    sortSelect.addEventListener('change', function() {
        localStorage.setItem('fm_sort_pref', this.value);
    });

    const urlParams = new URLSearchParams(window.location.search);
    if (!urlParams.has('sort')) {
        const savedSort = localStorage.getItem('fm_sort_pref');
        if (savedSort && savedSort !== 'date_desc') { 
            urlParams.set('sort', savedSort);
            window.location.search = urlParams.toString();
        }
    }
}

// =========================================================
// 3. CENTRALE EVENT LISTENERS
// =========================================================
function initCentralizedListeners() {
    const grid = document.getElementById('fileGridContainer');
    if (!grid) return;

    // --- INLINE RENAME (Klik op naam bij geselecteerd item) ---
    grid.addEventListener('click', function(e) {
        const nameEl = e.target.closest('.file-name');
        const card = e.target.closest('.file-card');
        
        if (nameEl && card && card.classList.contains('selected')) {
            e.stopPropagation(); 
            startInlineRename(card, nameEl);
        }
    });

    // --- DUBBELKLIK & TOUCH HANDLER ---
    let lastTap = 0;
    grid.addEventListener('click', function(e) {
        const card = e.target.closest('.file-card');
        if (!card) return;
        
        // Negeer specifieke elementen
        if (e.target.closest('.action-btn-mini') || e.target.closest('.select-check') || e.target.tagName === 'INPUT') return;

        const currentTime = new Date().getTime();
        const tapLength = currentTime - lastTap;
        
        // < 500ms = Dubbelklik
        if (tapLength < 500 && tapLength > 0) {
            e.preventDefault();
            handleItemOpen(card);
        }
        lastTap = currentTime;
    });
}

function handleItemOpen(card) {
    const type = card.dataset.type;
    const id = card.dataset.id;
    
    // Voor "Terug" knop
    if (type === 'back') {
        const url = card.dataset.url;
        if(url) window.location.href = url;
        return;
    }
    
    if (type === 'folder') window.location.href = `${APP_URL}/?folder=${id}`;
    else if (type === 'album') window.location.href = `${APP_URL}/albums/${id}`;
    else if (type === 'category') window.location.href = `${APP_URL}/categories/${id}`;
    else if (type === 'file') {
        const name = card.dataset.name;
        const mime = card.dataset.mime;
        // Preview functie (zit in preview.js)
        if (typeof openPreview === 'function') openPreview(id, name, mime);
    }
}

function startInlineRename(card, nameEl) {
    if (nameEl.querySelector('input')) return;

    const currentName = nameEl.innerText.trim();
    const id = card.dataset.id;
    const type = card.dataset.type; 

    const input = document.createElement('input');
    input.type = 'text';
    input.value = currentName;
    input.className = 'form-control';
    input.style.padding = '2px 5px';
    input.style.fontSize = '0.9rem';
    input.style.textAlign = 'center';
    input.style.width = '100%';
    
    nameEl.innerHTML = '';
    nameEl.appendChild(input);
    input.focus();
    
    // Selecteer tekst zonder extensie
    if (currentName.includes('.')) {
        input.setSelectionRange(0, currentName.lastIndexOf('.'));
    } else {
        input.select();
    }

    const save = async () => {
        const newName = input.value.trim();
        if (newName && newName !== currentName) {
            const endpoint = (type === 'folder') ? '/folder/rename' : '/file/rename';
            const token = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';

            try {
                const response = await fetch(`${APP_URL}${endpoint}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        id: id, 
                        name: newName, 
                        csrf_token: token 
                    })
                });
                const res = await response.json();
                if (res.success) {
                    nameEl.innerText = newName;
                    card.dataset.name = newName; 
                    showToast('Naam gewijzigd', 'success');
                } else {
                    alert('Fout: ' + (res.error || 'Kon niet hernoemen'));
                    nameEl.innerText = currentName;
                }
            } catch (e) {
                console.error(e);
                alert('Netwerkfout');
                nameEl.innerText = currentName;
            }
        } else {
            nameEl.innerText = currentName;
        }
    };

    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            input.blur(); 
        } else if (e.key === 'Escape') {
            nameEl.innerText = currentName; 
        }
    });

    input.addEventListener('blur', save);
    input.addEventListener('click', e => e.stopPropagation());
    input.addEventListener('dblclick', e => e.stopPropagation());
}

// =========================================================
// 4. UPLOAD QUEUE SYSTEEM
// =========================================================

let uploadQueue = [];
let isUploading = false;
let totalUploadSize = 0;
let uploadedSize = 0;

function openUploadModal() {
    resetUploadForm();
    openModal('uploadModal');
}

function handleFileSelect(event) {
    // 1. Bestanden ophalen (Input of Drop)
    const files = event.target.files || (event.dataTransfer ? event.dataTransfer.files : null);
    if (!files || files.length === 0) return;

    // 2. UI Elementen ophalen
    const dropArea = document.getElementById('uploadStepDrop');
    const queueArea = document.getElementById('uploadStepQueue');
    const list = document.getElementById('uploadQueueList');

    // 3. Weergave omschakelen (FIX: Verwijder d-none en forceer display)
    if (dropArea) dropArea.style.display = 'none';
    
    if (queueArea) {
        queueArea.classList.remove('d-none'); // BELANGRIJKE FIX
        queueArea.style.display = 'flex'; 
    }

    // 4. Queue vullen
    for (const file of files) {
        addToQueue(file);
    }

    if(event.target.value) event.target.value = ''; // Reset input
    renderQueue();
}

function addToQueue(file) {
    const uid = Math.random().toString(36).substring(7);
    uploadQueue.push({
        uid: uid,
        file: file,
        status: 'pending',
        progress: 0
    });
    totalUploadSize += file.size;
}

function renderQueue() {
    const list = document.getElementById('uploadQueueList');
    const countSpan = document.getElementById('queueCount');
    
    if (list) {
        list.innerHTML = uploadQueue.map(item => createQueueItemHTML(item)).join('');
    }
    if (countSpan) {
        countSpan.innerText = uploadQueue.length;
    }
}

function createQueueItemHTML(item) {
    let statusIcon = '<i class="fa-regular fa-clock status-pending"></i>';
    if(item.status === 'uploading') statusIcon = '<i class="fa-solid fa-spinner fa-spin status-uploading"></i>';
    if(item.status === 'success') statusIcon = '<i class="fa-solid fa-check status-success"></i>';
    if(item.status === 'error') statusIcon = '<i class="fa-solid fa-circle-exclamation status-error"></i>';

    return `
        <div class="upload-queue-item" id="queue-item-${item.uid}">
            <div class="queue-icon">
                <i class="fa-regular fa-file"></i>
            </div>
            <div class="queue-name" title="${item.file.name}">
                ${item.file.name}
                <div class="queue-size">${formatBytes(item.file.size)}</div>
            </div>
            <div style="width: 100px; text-align:right;">
                <div class="queue-status" id="status-${item.uid}">${statusIcon}</div>
            </div>
            <div class="queue-progress-bg" style="position:absolute; bottom:0; left:0; width:100%; height:3px; border-radius:0;">
                <div class="queue-progress-bar" id="progress-${item.uid}" style="width: ${item.progress}%;"></div>
            </div>
        </div>
    `;
}

async function startUploadQueue() {
    if (isUploading) return;
    isUploading = true;

    // UI Updates
    const btnStart = document.getElementById('btnStartUpload');
    const btnCancel = document.getElementById('btnCancelUpload');
    const progContainer = document.getElementById('uploadProgressContainer');

    if(btnStart) btnStart.style.display = 'none';
    if(btnCancel) btnCancel.innerText = 'Sluiten (Achtergrond)';
    if(progContainer) progContainer.style.display = 'block';

    // Parameters ophalen
    const urlParams = new URLSearchParams(window.location.search);
    const folderId = urlParams.get('folder') || '';
    const csrfToken = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';

    // Loop door queue
    for (let i = 0; i < uploadQueue.length; i++) {
        const item = uploadQueue[i];
        if (item.status !== 'pending') continue;

        item.status = 'uploading';
        updateQueueItemUI(item);

        try {
            await uploadSingleFile(item, folderId, csrfToken);
            item.status = 'success';
            item.progress = 100;
            uploadedSize += item.file.size;
        } catch (e) {
            console.error("Upload error:", e);
            item.status = 'error';
        }
        
        updateQueueItemUI(item);
        updateTotalProgress();
    }

    isUploading = false;
    
    // Afronding
    const errors = uploadQueue.filter(i => i.status === 'error').length;
    if (errors === 0) {
        showToast('Alle bestanden geüpload!', 'success');
        setTimeout(() => window.location.reload(), 500);
    } else {
        alert(`Klaar, maar ${errors} bestand(en) mislukt.`);
    }
}

function uploadSingleFile(item, folderId, csrfToken) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        const formData = new FormData();
        
        formData.append('files[]', item.file);
        formData.append('folder_id', folderId);
        formData.append('csrf_token', csrfToken); // FIX: Token meesturen
        formData.append('ajax_upload', '1');

        xhr.open('POST', `${APP_URL}/file/upload`, true);

        xhr.upload.addEventListener('progress', (e) => {
            if (e.lengthComputable) {
                const percent = Math.round((e.loaded / e.total) * 100);
                item.progress = percent;
                const bar = document.getElementById(`progress-${item.uid}`);
                if(bar) bar.style.width = percent + '%';
            }
        });

        xhr.onload = function() {
            if (xhr.status === 200) {
                try {
                    if(xhr.responseURL && xhr.responseURL.includes('login')) {
                        window.location.reload();
                        return reject('Sessie verlopen');
                    }
                    
                    const res = JSON.parse(xhr.responseText);
                    if(res.success) resolve(res);
                    else reject(res.error || 'Server error');
                } catch(e) {
                    resolve(); // Fallback voor legacy returns
                }
            } else {
                reject(xhr.statusText);
            }
        };

        xhr.onerror = () => reject('Netwerkfout');
        xhr.send(formData);
    });
}

function updateQueueItemUI(item) {
    const statusEl = document.getElementById(`status-${item.uid}`);
    const barEl = document.getElementById(`progress-${item.uid}`);
    
    if(!statusEl) return;

    if(item.status === 'uploading') statusEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin status-uploading"></i>';
    if(item.status === 'success') statusEl.innerHTML = '<i class="fa-solid fa-check status-success"></i>';
    if(item.status === 'error') statusEl.innerHTML = '<i class="fa-solid fa-circle-exclamation status-error"></i>';
    
    if(barEl) barEl.style.width = item.progress + '%';
}

function updateTotalProgress() {
    const completed = uploadQueue.filter(i => i.status === 'success' || i.status === 'error').length;
    const total = uploadQueue.length;
    const percent = total > 0 ? Math.round((completed / total) * 100) : 0;
    
    const bar = document.getElementById('totalProgressBar');
    const text = document.getElementById('totalPercent');
    if(bar) bar.style.width = percent + '%';
    if(text) text.innerText = percent + '%';
}

function resetUploadForm() {
    uploadQueue = [];
    isUploading = false;
    totalUploadSize = 0;
    uploadedSize = 0;
    
    const dropArea = document.getElementById('uploadStepDrop');
    const queueArea = document.getElementById('uploadStepQueue');
    const btnStart = document.getElementById('btnStartUpload');
    const btnCancel = document.getElementById('btnCancelUpload');
    const progContainer = document.getElementById('uploadProgressContainer');
    const totalBar = document.getElementById('totalProgressBar');
    const list = document.getElementById('uploadQueueList');

    // Reset weergave naar beginstand (FIX: d-none weer toevoegen)
    if(dropArea) dropArea.style.display = 'block';
    
    if(queueArea) {
        queueArea.classList.add('d-none'); // BELANGRIJKE FIX
        queueArea.style.display = 'none';
    }

    if(list) list.innerHTML = '';
    
    if(btnStart) btnStart.style.display = 'block';
    if(btnCancel) btnCancel.innerText = 'Annuleren';
    if(progContainer) progContainer.style.display = 'none';
    if(totalBar) totalBar.style.width = '0%';
    
    closeModal('uploadModal');
}

// =========================================================
// 5. UI INTERACTIES & HELPERS
// =========================================================

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.querySelector('.sidebar-overlay');
    if (sidebar) sidebar.classList.toggle('open');
    if (overlay) overlay.classList.toggle('show');
}

function toggleUserDropdown(event) {
    event.stopPropagation();
    const dropdown = document.getElementById('userDropdown');
    if(dropdown) dropdown.classList.toggle('show');
}

window.addEventListener('click', function(event) {
    const dropdown = document.getElementById('userDropdown');
    const avatarBtn = document.querySelector('.user-avatar-btn');
    if (dropdown && dropdown.classList.contains('show')) {
        if (!avatarBtn.contains(event.target) && !dropdown.contains(event.target)) {
            dropdown.classList.remove('show');
        }
    }
    
    const searchResults = document.getElementById('globalSearchResults');
    if (searchResults && searchResults.style.display === 'block') {
        if (!event.target.closest('.search-bar')) {
            searchResults.style.display = 'none';
        }
    }
    
    if (event.target.classList.contains('modal-overlay')) {
        if (event.target.id === 'uploadModal' && isUploading) return;
        event.target.style.display = 'none';
    }
});

function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'flex';
        const input = modal.querySelector('input[type="text"]');
        if(input) input.focus();
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) modal.style.display = 'none';
}

function openTab(evt, tabName) {
    const tabcontents = document.getElementsByClassName("tab-content");
    for (let i = 0; i < tabcontents.length; i++) {
        tabcontents[i].style.display = "none";
        tabcontents[i].classList.remove("active");
    }
    const tablinks = document.getElementsByClassName("tab-link");
    for (let i = 0; i < tablinks.length; i++) {
        tablinks[i].classList.remove("active");
    }
    const target = document.getElementById(tabName);
    if(target) {
        target.style.display = "block";
        target.classList.add("active");
        if (tabName === 'tab-friends' && typeof loadFriendLists === 'function') loadFriendLists();
    }
    if(evt && evt.currentTarget) evt.currentTarget.classList.add("active");
}

function toggleDarkMode() {
    const isDark = document.body.classList.toggle("dark-mode");
    localStorage.setItem('fm_dark_mode', isDark);
}

async function toggleFavorite(element, fileId) {
    const icon = element.querySelector('i');
    const isNowFavorite = icon.classList.contains('fa-regular'); 
    
    if (isNowFavorite) {
        icon.classList.remove('fa-regular');
        icon.classList.add('fa-solid');
        element.style.color = 'var(--favorite-color)';
    } else {
        icon.classList.remove('fa-solid');
        icon.classList.add('fa-regular');
        const isInList = document.querySelector('.view-list');
        element.style.color = isInList ? 'var(--text-muted)' : '#fff';
    }

    try {
        const token = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';
        await fetch(`${APP_URL}/file/favorite`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: fileId, csrf_token: token })
        });
        
        showToast(isNowFavorite ? 'Toegevoegd aan favorieten' : 'Verwijderd uit favorieten', 'default');
        
        if (!isNowFavorite && window.location.pathname.includes('/favorites')) {
            const card = element.closest('.file-card');
            if(card) card.remove();
        }
    } catch(e) {
        console.error(e);
        showToast('Fout bij opslaan favoriet', 'error');
    }
}

// --- NIEUW: Universele Confirm Functie ---
function showConfirm(title, message) {
    return new Promise((resolve) => {
        const modal = document.getElementById('genericConfirmModal');
        if (!modal) {
            resolve(confirm(`${title}\n\n${message}`)); // Fallback
            return;
        }

        const titleEl = document.getElementById('gConfirmTitle');
        const textEl = document.getElementById('gConfirmText');
        const btnConfirm = document.getElementById('gConfirmBtn');
        const btnCancel = modal.querySelector('.btn-secondary');

        if(titleEl) titleEl.innerText = title;
        if(textEl) textEl.innerHTML = message;

        // Clone knoppen om oude listeners te verwijderen
        const newBtnConfirm = btnConfirm.cloneNode(true);
        btnConfirm.parentNode.replaceChild(newBtnConfirm, btnConfirm);
        
        const newBtnCancel = btnCancel.cloneNode(true);
        btnCancel.parentNode.replaceChild(newBtnCancel, btnCancel);

        // Handlers
        newBtnConfirm.onclick = () => {
            closeModal('genericConfirmModal');
            resolve(true);
        };
        newBtnCancel.onclick = () => {
            closeModal('genericConfirmModal');
            resolve(false);
        };

        openModal('genericConfirmModal');
    });
}

// --- AANGEPAST: Paste Handler gebruikt nu showConfirm ---
async function handlePaste(e) {
    if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;

    const items = (e.clipboardData || e.originalEvent.clipboardData).items;
    let blob = null;

    for (const item of items) {
        if (item.type.indexOf('image') === 0) {
            blob = item.getAsFile();
            break;
        }
    }

    if (!blob) return;
    e.preventDefault();
    
    // De nieuwe confirm check
    if(!await showConfirm("Afbeelding plakken?", "Wil je de afbeelding van je klembord uploaden?")) return;

    const reader = new FileReader();
    reader.onload = async function(event) {
        const base64Data = event.target.result;
        const urlParams = new URLSearchParams(window.location.search);
        const folderId = urlParams.get('folder') || null;
        const token = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';

        showToast('Afbeelding uploaden...', 'default');

        try {
            const response = await fetch(`${APP_URL}/file/paste`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    image: base64Data, 
                    folder_id: folderId, 
                    csrf_token: token 
                })
            });
            const result = await response.json();
            if(result.success) {
                showToast('Geüpload!', 'success');
                setTimeout(() => window.location.reload(), 500);
            } else {
                showToast('Fout: ' + (result.error || 'Onbekend'), 'error');
            }
        } catch(err) { showToast('Netwerkfout.', 'error'); }
    };
    reader.readAsDataURL(blob);
}

function showToast(message, type = 'default') {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    let iconClass = 'fa-info-circle';
    if (type === 'success') iconClass = 'fa-check-circle';
    if (type === 'error') iconClass = 'fa-exclamation-circle';

    toast.innerHTML = `
        <i class="fa-solid ${iconClass}"></i>
        <span>${message}</span>
        <div class="toast-progress">
            <div class="toast-progress-bar"></div>
        </div>
    `;
    
    toast.onclick = () => toast.remove();
    container.appendChild(toast);

    setTimeout(() => {
        if (document.body.contains(toast)) {
            toast.style.animation = 'fadeOut 0.3s forwards';
            setTimeout(() => toast.remove(), 300);
        }
    }, 3500);
}

function initGlobalSearch() {
    const input = document.getElementById('globalSearchInput');
    if (!input) return;

    let resultsContainer = document.getElementById('globalSearchResults');
    if (!resultsContainer) {
        resultsContainer = document.createElement('div');
        resultsContainer.id = 'globalSearchResults';
        resultsContainer.style.cssText = 'position:absolute; top:100%; left:0; right:0; background:var(--card-bg); border:1px solid var(--border-color); border-radius:8px; box-shadow:0 5px 15px rgba(0,0,0,0.1); z-index:1000; display:none; max-height:300px; overflow-y:auto;';
        input.parentNode.appendChild(resultsContainer);
    }

    let debounceTimer;
    input.addEventListener('input', function(e) {
        const query = e.target.value.trim();
        clearTimeout(debounceTimer);
        
        if (query.length < 2) {
            resultsContainer.style.display = 'none';
            return;
        }
        debounceTimer = setTimeout(() => performGlobalSearch(query, resultsContainer), 300);
    });
}

async function performGlobalSearch(query, container) {
    container.style.display = 'block';
    container.innerHTML = '<div style="padding:15px; color:#888;">Zoeken...</div>';

    try {
        const response = await fetch(`${APP_URL}/file/search?q=${encodeURIComponent(query)}`);
        const results = await response.json();

        if (results.length === 0) {
            container.innerHTML = '<div style="padding:15px; color:#888;">Geen resultaten.</div>';
            return;
        }

        let html = '';
        results.forEach(item => {
            const iconClass = item.type === 'folder' ? 'fa-folder' : 'fa-file'; 
            const color = item.type === 'folder' ? 'var(--folder-color)' : 'var(--text-muted)';
            const link = item.type === 'folder' 
                ? `${APP_URL}/?folder=${item.id}` 
                : `${APP_URL}/file/download?id=${item.id}`;

            html += `
                <a href="${link}" style="display:flex; align-items:center; gap:10px; padding:10px; text-decoration:none; color:var(--text-main); border-bottom:1px solid var(--border-color);">
                    <div style="font-size:1.2rem;"><i class="fa-solid ${iconClass}" style="color: ${color}"></i></div>
                    <div>
                        <div style="font-weight:500;">${item.name}</div>
                        <div style="font-size:0.8rem; color:var(--text-muted);">${item.type === 'folder' ? 'Map' : 'Bestand'}</div>
                    </div>
                </a>`;
        });
        container.innerHTML = html;
    } catch (e) {
        container.innerHTML = '<div style="padding:15px; color:red;">Fout bij zoeken.</div>';
    }
}

function formatBytes(bytes, decimals = 2) {
    if (!+bytes) return '0 Bytes';
    const k = 1024;
    const dm = decimals < 0 ? 0 : decimals;
    const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return `${parseFloat((bytes / Math.pow(k, i)).toFixed(dm))} ${sizes[i]}`;
}