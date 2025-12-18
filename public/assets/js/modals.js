/**
 * modals.js - Modal functionality for FileManager
 * Location: public/assets/js/modals.js
 */

// ============================================
// NIEUWE MAP MODAL
// ============================================

/**
 * Open de nieuwe map modal
 * Wordt aangeroepen door de knop in de header
 */
function openNewFolderModal() {
    // Haal folder ID uit de URL query string
    const urlParams = new URLSearchParams(window.location.search);
    const currentFolderId = urlParams.get('folder');
    
    // Vul het hidden field
    document.getElementById('newFolderParentId').value = currentFolderId || '';
    
    // Reset form
    document.getElementById('newFolderName').value = '';
    document.getElementById('newFolderOpenDirect').checked = false;
    
    // Reset button state
    const btn = document.getElementById('newFolderSubmitBtn');
    if (btn) {
        btn.disabled = false;
        btn.innerText = 'Aanmaken';
    }
    
    openModal('newFolderModal');
    
    // Focus op input
    setTimeout(() => {
        document.getElementById('newFolderName').focus();
    }, 100);
}

/**
 * Submit nieuwe map via AJAX (FIX voor CSRF probleem)
 */
async function submitNewFolder(e) {
    e.preventDefault();
    
    const name = document.getElementById('newFolderName').value.trim();
    const parentId = document.getElementById('newFolderParentId').value;
    const openDirect = document.getElementById('newFolderOpenDirect').checked;
    const btn = document.getElementById('newFolderSubmitBtn');
    
    if (!name) {
        showToast('Vul een mapnaam in', 'error');
        return;
    }
    
    btn.disabled = true;
    btn.innerText = 'Aanmaken...';
    
    try {
        const response = await fetch(APPURL + 'folder/create', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                name: name,
                parentid: parentId || null,
                csrf_token: CSRFTOKEN
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast('Map aangemaakt!', 'success');
            closeModal('newFolderModal');
            
            if (openDirect && result.id) {
                // Direct naar de nieuwe map navigeren
                window.location.href = APPURL + '?folder=' + result.id;
            } else {
                // Pagina herladen om de nieuwe map te tonen
                setTimeout(() => {
                    window.location.reload();
                }, 300);
            }
        } else {
            showToast('Fout: ' + (result.error || 'Map aanmaken mislukt'), 'error');
            btn.disabled = false;
            btn.innerText = 'Aanmaken';
        }
    } catch (error) {
        console.error(error);
        showToast('Netwerkfout bij aanmaken map', 'error');
        btn.disabled = false;
        btn.innerText = 'Aanmaken';
    }
}

// ============================================
// RENAME MODAL
// ============================================

/**
 * Open de rename modal voor bestanden of mappen
 */
function openRenameModal(id, type, currentName) {
    document.getElementById('renameId').value = id;
    document.getElementById('renameType').value = type;
    document.getElementById('renameInput').value = currentName;
    
    openModal('renameModal');
    
    // Focus en selecteer tekst
    setTimeout(() => {
        const input = document.getElementById('renameInput');
        input.focus();
        
        if (type === 'file' && currentName.includes('.')) {
            // Selecteer alleen naam, niet extensie
            input.setSelectionRange(0, currentName.lastIndexOf('.'));
        } else {
            input.select();
        }
    }, 100);
}

/**
 * Submit rename via AJAX
 */
async function submitRename(e) {
    e.preventDefault();
    
    const id = document.getElementById('renameId').value;
    const type = document.getElementById('renameType').value;
    const newName = document.getElementById('renameInput').value.trim();
    const btn = e.target.querySelector('button[type="submit"]');
    
    if (!newName) {
        showToast('Vul een naam in', 'error');
        return;
    }
    
    btn.disabled = true;
    btn.innerText = 'Opslaan...';
    
    try {
        const endpoint = type === 'folder' ? APPURL + 'folder/rename' : APPURL + 'file/rename';
        
        const response = await fetch(endpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                id: id,
                name: newName,
                csrf_token: CSRFTOKEN
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast('Naam gewijzigd!', 'success');
            closeModal('renameModal');
            setTimeout(() => {
                window.location.reload();
            }, 300);
        } else {
            showToast('Fout: ' + (result.error || 'Hernoemen mislukt'), 'error');
            btn.disabled = false;
            btn.innerText = 'Opslaan';
        }
    } catch (error) {
        console.error(error);
        showToast('Netwerkfout bij hernoemen', 'error');
        btn.disabled = false;
        btn.innerText = 'Opslaan';
    }
}

// ============================================
// EDIT COLLECTION MODAL (Albums/Categorieën)
// ============================================

/**
 * Open de edit modal voor albums of categorieën
 */
function openEditCollectionModal(id, type, name, color = '#5d55fa', icon = 'fa-images') {
    document.getElementById('editColId').value = id;
    document.getElementById('editColType').value = type;
    document.getElementById('editColName').value = name;
    document.getElementById('editColColor').value = color;
    document.getElementById('editCollectionTitle').innerText = type === 'album' ? 'Album Bewerken' : 'Categorie Bewerken';
    
    const iconGroup = document.getElementById('editIconGroup');
    const iconInput = document.getElementById('editColIcon');
    const iconPreview = document.getElementById('editIconPreview');
    
    if (type === 'album') {
        iconGroup.style.display = 'block';
        const safeIcon = (icon && icon !== '') ? icon : 'fa-images';
        iconInput.value = safeIcon;
        iconPreview.innerHTML = '<i class="fa-solid ' + safeIcon + '"></i>';
    } else {
        iconGroup.style.display = 'none';
    }
    
    openModal('editCollectionModal');
}

/**
 * Submit edit collection via AJAX
 */
async function submitEditCollection(e) {
    e.preventDefault();
    
    const id = document.getElementById('editColId').value;
    const type = document.getElementById('editColType').value;
    const name = document.getElementById('editColName').value.trim();
    const color = document.getElementById('editColColor').value;
    const icon = document.getElementById('editColIcon').value;
    const btn = e.target.querySelector('button[type="submit"]');
    
    if (!name) {
        showToast('Naam is verplicht', 'error');
        return;
    }
    
    btn.disabled = true;
    btn.innerText = 'Opslaan...';
    
    try {
        const endpoint = type === 'album' ? APPURL + 'albums/update' : APPURL + 'categories/update';
        
        const payload = {
            id: id,
            name: name,
            color: color,
            csrf_token: CSRFTOKEN
        };
        
        if (type === 'album') {
            payload.icon = icon;
        }
        
        const response = await fetch(endpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        });
        
        if (!response.ok) {
            throw new Error('Server error: ' + response.status);
        }
        
        const result = await response.json();
        
        if (result.success) {
            showToast('Wijzigingen opgeslagen!', 'success');
            closeModal('editCollectionModal');
            setTimeout(() => {
                window.location.reload();
            }, 300);
        } else {
            showToast('Fout: ' + (result.error || 'Opslaan mislukt'), 'error');
            btn.disabled = false;
            btn.innerText = 'Opslaan';
        }
    } catch (e) {
        console.error(e);
        showToast('Netwerkfout', 'error');
        btn.disabled = false;
        btn.innerText = 'Opslaan';
    }
}

// ============================================
// ICON PICKER
// ============================================

/**
 * Toggle de icon picker
 */
function toggleIconPicker(context) {
    document.getElementById('pickerContext').value = context;
    
    if (typeof window.setIconPickerTarget === 'function') {
        if (context === 'edit') {
            window.setIconPickerTarget('editColIcon', 'editIconPreview');
        }
    }
    
    if (typeof window.showIconPicker === 'function') {
        window.showIconPicker();
    } else {
        document.getElementById('iconPickerContainer').style.display = 'block';
    }
}

/**
 * Sluit de icon picker
 */
function closeIconPicker() {
    document.getElementById('iconPickerContainer').style.display = 'none';
}

// ============================================
// CONFIRM MODAL (vervangt native confirm())
// ============================================

let confirmModalCallback = null;

/**
 * Toon een confirm modal (vervangt native confirm())
 * @param {string} title - Titel van de modal
 * @param {string} message - Bericht tekst
 * @param {function} callback - Functie die aangeroepen wordt bij bevestiging
 * @param {string} buttonText - Tekst voor de bevestig knop (default: 'Bevestigen')
 * @param {string} buttonClass - CSS class voor de knop (default: 'btn-danger')
 */
function showConfirmModal(title, message, callback, buttonText = 'Bevestigen', buttonClass = 'btn-danger') {
    document.getElementById('confirmModalTitle').innerText = title;
    document.getElementById('confirmModalText').innerHTML = message;
    
    const btn = document.getElementById('confirmModalBtn');
    btn.innerText = buttonText;
    btn.className = 'btn ' + buttonClass;
    
    confirmModalCallback = callback;
    
    openModal('confirmModal');
}

/**
 * Voer de confirm actie uit
 */
function confirmModalAction() {
    closeModal('confirmModal');
    
    if (typeof confirmModalCallback === 'function') {
        confirmModalCallback();
        confirmModalCallback = null;
    }
}

// ============================================
// KEYBOARD SHORTCUTS VOOR MODALS
// ============================================

document.addEventListener('keydown', function(e) {
    // ESC sluit open modals
    if (e.key === 'Escape') {
        const modals = document.querySelectorAll('.modal-overlay');
        modals.forEach(modal => {
            if (modal.style.display === 'flex' || modal.style.display === 'block') {
                // Check of het niet de upload modal is tijdens upload
                if (modal.id === 'uploadModal' && typeof isUploading !== 'undefined' && isUploading) {
                    return;
                }
                closeModal(modal.id);
            }
        });
        
        // Sluit ook icon picker
        const iconPicker = document.getElementById('iconPickerContainer');
        if (iconPicker && iconPicker.style.display !== 'none') {
            closeIconPicker();
        }
    }
    
    // Enter in confirm modal bevestigt
    if (e.key === 'Enter') {
        const confirmModal = document.getElementById('confirmModal');
        if (confirmModal && confirmModal.style.display === 'flex') {
            e.preventDefault();
            confirmModalAction();
        }
    }
});

// ============================================
// INITIALISATIE
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    // Sluit modals bij klik op overlay
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', function(e) {
            if (e.target === this) {
                // Check of het niet de upload modal is tijdens upload
                if (this.id === 'uploadModal' && typeof isUploading !== 'undefined' && isUploading) {
                    return;
                }
                closeModal(this.id);
            }
        });
    });
});
