// public/assets/js/context-menu.js

const menu = document.getElementById('contextMenu');
let currentTarget = null; 

// CONFIGURATIE: Welke bestanden mogen geconverteerd worden?
// Als je hier een extensie toevoegt, wordt de knop 'Converteren' zichtbaar voor dat type.
const CONVERTIBLE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'txt', 'html', 'php', 'css', 'js', 'json'];

// 1. EVENT DELEGATION (Rechtermuisknop)
document.addEventListener('contextmenu', function(e) {
    // Negeer inputs en textareas (standaard browser menu moet daar werken)
    if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;

    // Als het menu niet bestaat in de HTML, stoppen we
    if (!menu) return;

    e.preventDefault(); 
    resetMenuState();

    // Context bepalen (waar klikken we op?)
    const card = e.target.closest('.file-card');
    
    // Klik op achtergrond?
    if (!card) {
        handleBackgroundClick();
        positionMenu(e.clientX, e.clientY);
        return;
    }

    const isFavorites = window.location.href.includes('/favorites');
    const isTrash = window.location.href.includes('/trash');
    const pageTypeInput = document.getElementById('pageCollectionType');
    const isCollectionPage = pageTypeInput && ['album', 'category'].includes(pageTypeInput.value);

    // In Prullenbak geen context menu op items
    if (isTrash) return;

    currentTarget = card;
    const type = card.dataset.type || ''; 
    const isFav = card.dataset.fav === '1';
    
    // Veilig de naam ophalen
    let fileName = '';
    if (card.dataset.name) {
        fileName = card.dataset.name;
    } else if (card.querySelector('.file-name')) {
        fileName = card.querySelector('.file-name').innerText;
    }
    
    // 1. Toon basis acties (Open, Delen, Hernoemen, Verwijderen)
    showSection('common-item');
    showSection('common-divider');

    // 2. Type Specifiek
    if (type === 'file') {
        showSection('file-only-item');
        
        // --- CONVERTER LOGICA (De Slimme Matrix) ---
        if (fileName) {
            const ext = fileName.split('.').pop().toLowerCase();
            
            // Check of dit bestandstype geconverteerd mag worden
            if (CONVERTIBLE_EXTENSIONS.includes(ext)) {
                showItem('ctx-convert'); // Toon Converteren knop
            } else {
                hideItem('ctx-convert'); // Verberg hem
            }
        } else {
            hideItem('ctx-convert');
        }

        // "Toevoegen aan Zip" tonen we altijd bij bestanden
        showItem('ctx-compress');

        // Favoriet icoon updaten (Vol/Leeg sterretje)
        const favIcon = document.querySelector('#ctx-favorite i');
        if(favIcon) {
            favIcon.className = isFav ? 'fa-solid fa-star' : 'fa-regular fa-star';
            favIcon.style.color = isFav ? 'var(--favorite-color)' : '#a0a0a0';
        }
    } 
    else if (type === 'folder') {
        showSection('folder-only-item');
        // Mappen kun je wel zippen, maar niet converteren naar plaatje
        showItem('ctx-compress');
        hideItem('ctx-convert'); 
    }

    // 3. Context Uitzonderingen (Albums/Favorieten hebben beperkte opties)
    if (isCollectionPage || isFavorites) {
        hideItem('ctx-request'); 
        hideItem('ctx-share');   
        hideItem('ctx-rename');  
        hideItem('ctx-pin');     
        
        if (isCollectionPage) {
            showItem('ctx-tags');
            if (type === 'file') showItem('ctx-set-cover'); 
        }
    }
    
    // "Terug" knop negeren (geen menu)
    if (type === 'back') {
        menu.classList.remove('visible');
        return;
    }
    
    // Positie bepalen en menu tonen
    positionMenu(e.clientX, e.clientY);
});

function handleBackgroundClick() {
    currentTarget = null;
    const isFavorites = window.location.href.includes('/favorites');
    const isTrash = window.location.href.includes('/trash');
    
    if (isFavorites || isTrash) {
        menu.classList.remove('visible');
        return;
    }

    const pageTypeInput = document.getElementById('pageCollectionType');
    if (pageTypeInput && ['album', 'category'].includes(pageTypeInput.value)) {
        showItem('ctx-link'); // Alleen "Koppelen" in albums
    } else {
        showSection('general-item'); // Nieuwe map, Uploaden
        showSection('general-divider');
    }
}

// 2. KLIK BUITEN MENU (Sluiten)
document.addEventListener('click', function(e) {
    if (menu && menu.classList.contains('visible')) {
        menu.classList.remove('visible');
    }
});

// 3. ACTIES UITVOEREN
function contextAction(action) {
    if (menu) menu.classList.remove('visible');
    
    let id = null;
    let type = null;
    let name = '';
    
    if (currentTarget) {
        id = currentTarget.dataset.id;
        type = currentTarget.dataset.type;
        name = currentTarget.dataset.name;
    }

    // Selectie checken voor bulk acties
    // Als je rechtsklikt op een bestand dat NIET geselecteerd is, selecteren we hem eerst
    if (typeof SelectionManager !== 'undefined' && id) {
        const selected = SelectionManager.getSelected();
        if (!selected.includes(id)) {
            SelectionManager.selectSingle(id);
        }
    }

    // Algemene Acties
    if (action === 'newFolder') { if(typeof openNewFolderModal === 'function') openNewFolderModal(); }
    else if (action === 'upload') { if(typeof openUploadModal === 'function') openUploadModal(); }
    else if (action === 'paste') { 
        if(typeof showToast === 'function') showToast('Gebruik Ctrl+V om te plakken', 'default');
    }
    else if (action === 'linkFiles') {
        const colId = document.getElementById('pageCollectionId').value;
        const colType = document.getElementById('pageCollectionType').value;
        if(typeof openFilePicker === 'function') openFilePicker(colId, colType);
    }

    // Item Acties
    if (!id) return;

    switch (action) {
        case 'open': if (typeof handleItemOpen === 'function') handleItemOpen(currentTarget); break;
        case 'download': if (type === 'file') window.location.href = `${APP_URL}/file/download?id=${id}`; break;
        case 'rename': if(typeof openRenameModal === 'function') openRenameModal(id, type, name); break;
        case 'delete': if(typeof confirmDelete === 'function') confirmDelete(id, type, name); break;
        case 'share': if(typeof openShareModal === 'function') openShareModal(id, type, name); break;
        case 'request': if(type === 'folder' && typeof openRequestModal === 'function') openRequestModal(id, name); break;
        case 'favorite': 
            const favBtn = currentTarget.querySelector('.fav-toggle-btn');
            if(favBtn && typeof toggleFavorite === 'function') toggleFavorite(favBtn, id); 
            break;
        case 'tags': if(typeof openTagsModal === 'function') openTagsModal(id); break;
        case 'pin': if(typeof pinToDashboard === 'function') pinToDashboard(id, type, name, currentTarget); break;
        case 'setCover':
            const pageId = document.getElementById('pageCollectionId')?.value;
            if(pageId && typeof setAlbumCover === 'function') setAlbumCover(pageId, id);
            break;
        case 'empty': if(type === 'folder' && typeof confirmEmpty === 'function') confirmEmpty(id, name); break;
        
        // --- CONVERTER KOPPELING ---
        case 'convert': 
            if(typeof openConverterModal === 'function') openConverterModal('convert'); 
            else console.error("Converter functie niet gevonden (converter.js geladen?)");
            break;
        case 'compress': 
            if(typeof openConverterModal === 'function') openConverterModal('compress'); 
            else console.error("Converter functie niet gevonden (converter.js geladen?)");
            break;
    }
}

// --- HULPFUNCTIES ---

function resetMenuState() {
    if(!menu) return;
    document.querySelectorAll('.context-menu li, .context-menu .menu-divider').forEach(el => {
        el.style.display = 'none';
    });
}

function showItem(id) {
    const el = document.getElementById(id);
    if(el) el.style.display = 'flex';
}

function hideItem(id) {
    const el = document.getElementById(id);
    if(el) el.style.display = 'none';
}

function showSection(className) {
    document.querySelectorAll('.' + className).forEach(el => {
        el.style.display = 'flex';
        if(el.classList.contains('menu-divider')) el.style.display = 'block';
    });
}

function positionMenu(x, y) {
    if(!menu) return;
    const menuWidth = menu.offsetWidth || 220;
    const menuHeight = menu.offsetHeight || 300;
    const winWidth = window.innerWidth;
    const winHeight = window.innerHeight;

    if (x + menuWidth > winWidth) x -= menuWidth;
    if (y + menuHeight > winHeight) y -= menuHeight;

    menu.style.left = x + 'px';
    menu.style.top = y + 'px';
    menu.classList.add('visible');
}

function pinToDashboard(id, type, name, card) {
    let pinned = JSON.parse(localStorage.getItem('fm_pinned_items') || '[]');
    if (pinned.some(p => p.id === id)) {
        if(typeof showToast === 'function') showToast('Is al vastgemaakt.', 'default');
        return;
    }
    let iconClass = 'fa-file';
    let color = '#555';
    const iconEl = card.querySelector('.file-preview i');
    if(iconEl) {
        iconClass = iconEl.className; 
        color = window.getComputedStyle(iconEl).color;
    }
    let url = '#';
    if(type === 'folder') url = `${APP_URL}/?folder=${id}`;
    else if(type === 'file') url = `${APP_URL}/file/download?id=${id}`;

    pinned.push({ id, name, type, icon: iconClass, color, url });
    localStorage.setItem('fm_pinned_items', JSON.stringify(pinned));
    if(typeof showToast === 'function') showToast('Vastgemaakt aan dashboard!', 'success');
}

async function confirmDelete(id, type, name) {
    const message = `Wil je <strong>"${name}"</strong> naar de prullenbak verplaatsen?`;
    
    // Gebruik moderne showConfirm als die beschikbaar is, anders fallback
    if(typeof showConfirm === 'function') {
        if(!await showConfirm('Verwijderen', message)) return;
    } else {
        if(!confirm("Verwijderen?")) return;
    }
    
    const endpoint = (type === 'folder' || type === 'album' || type === 'category') ? `/${type}/delete` : '/file/delete';
    const csrfToken = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';
    
    try {
        const response = await fetch(APP_URL + endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id, csrf_token: csrfToken })
        });
        const data = await response.json();
        
        if(data.success) {
            if(typeof showToast === 'function') showToast('Item verwijderd', 'success');
            if(currentTarget) currentTarget.remove();
            if(document.querySelectorAll('.file-card').length === 0) window.location.reload();
        } else {
            if(typeof showToast === 'function') showToast('Fout: ' + (data.error || 'Kon niet verwijderen'), 'error');
        }
    } catch(err) {
        console.error(err);
        if(typeof showToast === 'function') showToast('Netwerkfout', 'error');
    }
}

async function confirmEmpty(id, name) {
    let countMsg = '';
    try {
        const res = await fetch(`${APP_URL}/folder/count?id=${id}`);
        const data = await res.json();
        countMsg = ` (<strong>${data.count || '?'} items</strong>)`;
    } catch(e) {}

    const message = `Weet je zeker dat je alle inhoud${countMsg} van map <strong>"${name}"</strong> naar de prullenbak wilt verplaatsen?`;

    if(typeof showConfirm === 'function') {
        if(!await showConfirm('Map Leegmaken', message)) return;
    } else {
        if(!confirm("Leegmaken?")) return;
    }
    
    const csrfToken = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';

    try {
        const response = await fetch(`${APP_URL}/folder/empty`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ folder_id: id, csrf_token: csrfToken })
        });
        const data = await response.json();
        
        if(data.success) {
            if(typeof showToast === 'function') showToast(`${data.count} items verplaatst naar prullenbak.`, 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            if(typeof showToast === 'function') showToast('Kon map niet leegmaken.', 'error');
        }
    } catch(e) {
        if(typeof showToast === 'function') showToast('Netwerkfout', 'error');
    }
}