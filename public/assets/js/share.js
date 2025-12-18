// public/assets/js/share.js

let searchTimeout = null;

// =========================================================
// 1. MODAL OPENEN & TABS
// =========================================================

function openShareModal(id, type, name) {
    // Waarden instellen
    document.getElementById('shareId').value = id;
    document.getElementById('shareType').value = type;
    document.getElementById('shareItemName').innerText = name;
    
    // Reset UI
    resetShareModal();

    // Tabbladen logica (Bestand vs Map)
    const tabCollab = document.getElementById('tabLinkCollab');
    const tabRequest = document.getElementById('tabLinkRequest');
    
    if (type === 'file') {
        // Bestanden: Verberg collab/request tabs
        if(tabCollab) tabCollab.style.display = 'none';
        if(tabRequest) tabRequest.style.display = 'none';
        switchShareTab('tab-public');
    } else {
        // Mappen: Toon alles
        if(tabCollab) tabCollab.style.display = 'block'; // Was inline-block, block is beter voor flex
        if(tabRequest) tabRequest.style.display = 'block';
        switchShareTab('tab-public'); 
    }

    // Zoekbalk initialiseren
    const searchInput = document.getElementById('collabSearch');
    if(searchInput) {
        searchInput.oninput = function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => searchCollaborators(this.value), 300);
        };
    }

    openModal('shareModal');
}

function switchShareTab(tabId) {
    // Verberg alle content divs
    document.querySelectorAll('.share-tab-content').forEach(el => el.style.display = 'none');
    
    // Deactiveer alle tab knoppen
    document.querySelectorAll('#shareTabs .tab-link').forEach(el => el.classList.remove('active'));
    
    // Activeer de gekozen content
    const target = document.getElementById(tabId);
    if(target) target.style.display = 'block';
    
    // Activeer de juiste knop
    // We zoeken de knop die deze functie aanroept met dit ID
    const buttons = document.querySelectorAll('#shareTabs .tab-link');
    buttons.forEach(btn => {
        if(btn.getAttribute('onclick').includes(tabId)) {
            btn.classList.add('active');
        }
    });

    // Lazy load voor samenwerken
    if (tabId === 'tab-collab') {
        if(typeof loadCollaborators === 'function') loadCollaborators();
    }
}

function resetShareModal() {
    // Publiek
    document.getElementById('shareStep1').style.display = 'block';
    document.getElementById('shareStep2').style.display = 'none';
    document.getElementById('shareExpires').value = '';
    document.getElementById('shareResultLink').value = '';
    
    // Aanvraag
    const reqForm = document.getElementById('reqStepForm');
    if(reqForm) reqForm.style.display = 'block';
    const reqRes = document.getElementById('reqStepResult');
    if(reqRes) reqRes.style.display = 'none';
    
    document.getElementById('reqTitle').value = '';
    document.getElementById('reqExpires').value = '';
    
    // Zoeken
    const searchRes = document.getElementById('collabSearchResults');
    if(searchRes) {
        searchRes.style.display = 'none';
        searchRes.innerHTML = '';
    }
    document.getElementById('collabSearch').value = '';
}

// =========================================================
// 2. TABBLAD 1: PUBLIEKE LINK (MET KOPIEER FIX)
// =========================================================

async function createShareLink() {
    const id = document.getElementById('shareId').value;
    const type = document.getElementById('shareType').value;
    const expires = document.getElementById('shareExpires').value;
    
    const btn = document.querySelector('#shareStep1 button');
    const originalText = btn.innerText;
    btn.disabled = true;
    btn.innerText = 'Genereren...';

    const csrfToken = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';

    try {
        const response = await fetch(`${APP_URL}/share/create`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
                id: id, 
                type: type, 
                expires: expires,
                csrf_token: csrfToken 
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            document.getElementById('shareStep1').style.display = 'none';
            document.getElementById('shareStep2').style.display = 'block';
            document.getElementById('shareResultLink').value = result.link;
            if(typeof showToast === 'function') showToast('Link aangemaakt!', 'success');
        } else {
            alert('Fout: ' + (result.error || 'Kon link niet maken'));
        }
    } catch (e) {
        console.error(e);
        alert('Netwerkfout.');
    } finally {
        btn.disabled = false;
        btn.innerText = originalText;
    }
}

// ROBUUSTE KOPIEER FUNCTIE (Fallback voor oudere browsers/http)
function copyShareLink() {
    const input = document.getElementById('shareResultLink');
    fallbackCopyTextToClipboard(input);
}

function fallbackCopyTextToClipboard(inputElement) {
    if (!inputElement) return;
    
    // Selecteer tekst
    inputElement.focus();
    inputElement.select();
    inputElement.setSelectionRange(0, 99999); // Mobiel fix

    try {
        // Probeer moderne API eerst
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(inputElement.value).then(() => {
                if(typeof showToast === 'function') showToast('Gekopieerd!', 'success');
            });
        } else {
            // Fallback: execCommand
            const successful = document.execCommand('copy');
            if (successful) {
                if(typeof showToast === 'function') showToast('Gekopieerd!', 'success');
            } else {
                alert('Kon niet automatisch kopiëren. Gebruik Ctrl+C.');
            }
        }
    } catch (err) {
        console.error('Copy failed', err);
        alert('Kon niet kopiëren. Gebruik Ctrl+C.');
    }
}

// =========================================================
// 3. TABBLAD 2: SAMENWERKEN
// =========================================================

async function loadCollaborators() {
    const folderId = document.getElementById('shareId').value;
    const list = document.getElementById('collaboratorsList');
    
    list.innerHTML = '<p class="p-15 text-muted small text-center">Laden...</p>';

    try {
        const response = await fetch(`${APP_URL}/folder/collaborators?id=${folderId}`);
        const users = await response.json();

        if (users.length === 0) {
            list.innerHTML = '<p class="p-15 text-muted small text-center">Nog niemand uitgenodigd.</p>';
            return;
        }

        list.innerHTML = users.map(u => `
            <div class="d-flex justify-between align-center p-10 border-bottom">
                <div class="d-flex align-center gap-10">
                    <div style="width:30px; height:30px; background:#eee; border-radius:50%; overflow:hidden;">
                        <img src="${APP_URL}/assets/uploads/users/${u.avatar_path || 'default.png'}" 
                             style="width:100%; height:100%; object-fit:cover;"
                             onerror="this.src='https://ui-avatars.com/api/?name=${u.username}&background=random'">
                    </div>
                    <div>
                        <div class="font-bold small">${u.username}</div>
                        <div class="text-muted small" style="font-size:0.7rem;">${u.email}</div>
                    </div>
                </div>
                <div class="d-flex align-center gap-5">
                    <select class="form-control" style="padding:2px 5px; height:auto; font-size:0.8rem; width:auto;" 
                            onchange="updatePermission(${u.user_id}, this.value)">
                        <option value="viewer" ${u.permission === 'viewer' ? 'selected' : ''}>Kijken</option>
                        <option value="editor" ${u.permission === 'editor' ? 'selected' : ''}>Bewerken</option>
                    </select>
                    <button class="btn-icon text-danger" onclick="removeCollaborator(${u.user_id})" title="Verwijderen">
                        <i class="fa-solid fa-times"></i>
                    </button>
                </div>
            </div>
        `).join('');

    } catch(e) { 
        list.innerHTML = '<p class="text-danger small p-10">Fout bij laden.</p>'; 
    }
}

async function searchCollaborators(query) {
    const resultsDiv = document.getElementById('collabSearchResults');
    if (!query || query.length < 2) {
        resultsDiv.style.display = 'none';
        return;
    }

    try {
        const response = await fetch(`${APP_URL}/friends/search?q=${encodeURIComponent(query)}`);
        const users = await response.json();

        if (users.length === 0) {
            resultsDiv.innerHTML = '<div class="p-10 text-muted small">Geen resultaten.</div>';
        } else {
            resultsDiv.innerHTML = users.map(u => `
                <div class="p-10 d-flex justify-between align-center hover-bg cursor-pointer" onclick="addCollaborator(${u.id})">
                    <div class="d-flex align-center gap-10">
                        <img src="${APP_URL}/assets/uploads/users/${u.avatar_path || 'default.png'}" 
                             style="width:24px; height:24px; border-radius:50%;"
                             onerror="this.src='https://ui-avatars.com/api/?name=${u.username}&background=random'">
                        <span class="small">${u.username}</span>
                    </div>
                    <i class="fa-solid fa-plus text-primary"></i>
                </div>
            `).join('');
        }
        resultsDiv.style.display = 'block';
    } catch(e) { console.error(e); }
}

async function addCollaborator(userId) {
    const folderId = document.getElementById('shareId').value;
    document.getElementById('collabSearchResults').style.display = 'none';
    document.getElementById('collabSearch').value = '';

    const csrfToken = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';

    try {
        const response = await fetch(`${APP_URL}/folder/collaborate/add`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                folder_id: folderId,
                user_id: userId,
                permission: 'viewer', // Standaard
                csrf_token: csrfToken
            })
        });
        
        const res = await response.json();
        if(res.success) {
            if(typeof showToast === 'function') showToast('Gebruiker toegevoegd!', 'success');
            loadCollaborators();
        } else {
            alert('Fout: ' + (res.error || 'Mislukt'));
        }
    } catch(e) { alert('Netwerkfout.'); }
}

async function updatePermission(userId, perm) {
    const folderId = document.getElementById('shareId').value;
    const csrfToken = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';

    try {
        await fetch(`${APP_URL}/folder/collaborate/update`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                folder_id: folderId,
                user_id: userId,
                permission: perm,
                csrf_token: csrfToken
            })
        });
        if(typeof showToast === 'function') showToast('Rechten aangepast.', 'success');
    } catch(e) { console.error(e); }
}

async function removeCollaborator(userId) {
    if(typeof showConfirm === 'function') {
        if(!await showConfirm("Toegang intrekken?", "De gebruiker verliest toegang tot deze map.")) return;
    } else {
        if(!confirm("Toegang intrekken?")) return;
    }
    
    const folderId = document.getElementById('shareId').value;
    const csrfToken = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';
    
    try {
        await fetch(`${APP_URL}/folder/collaborate/remove`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                folder_id: folderId,
                user_id: userId,
                csrf_token: csrfToken
            })
        });
        loadCollaborators();
        if(typeof showToast === 'function') showToast('Toegang ingetrokken.', 'success');
    } catch(e) { console.error(e); }
}

// =========================================================
// 4. TABBLAD 3: AANVRAAG
// =========================================================

async function createRequestLink() {
    const folderId = document.getElementById('shareId').value;
    const title = document.getElementById('reqTitle').value;
    const expires = document.getElementById('reqExpires').value;
    
    const btn = document.querySelector('#reqStepForm button');
    const originalText = btn.innerText;
    btn.disabled = true;
    btn.innerText = 'Aanmaken...';

    const csrfToken = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';

    try {
        const response = await fetch(`${APP_URL}/request/create`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                folder_id: folderId,
                title: title,
                expires: expires,
                csrf_token: csrfToken
            })
        });

        const result = await response.json();

        if (result.success) {
            document.getElementById('reqStepForm').style.display = 'none';
            document.getElementById('reqStepResult').style.display = 'block';
            document.getElementById('reqResultLink').value = result.link;
            if(typeof showToast === 'function') showToast('Upload link klaar!', 'success');
        } else {
            alert('Fout: ' + (result.error || 'Kon aanvraag niet maken.'));
        }
    } catch (e) {
        console.error(e);
        alert('Netwerkfout.');
    } finally {
        btn.disabled = false;
        btn.innerText = originalText;
    }
}

function copyRequestLink() {
    const input = document.getElementById('reqResultLink');
    fallbackCopyTextToClipboard(input);
}