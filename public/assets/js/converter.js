// public/assets/js/converter.js

let converterInterval = null;
let isProcessing = false;

// =========================================================
// 1. SLIMME MATRIX (CONFIGURATIE)
// =========================================================

const conversionMatrix = {
    // Afbeeldingen
    'jpg':  ['png', 'webp', 'gif'],
    'jpeg': ['png', 'webp', 'gif'],
    'png':  ['jpg', 'webp', 'gif'],
    'webp': ['jpg', 'png', 'gif'],
    'gif':  ['jpg', 'png', 'webp'],
    'bmp':  ['jpg', 'png', 'webp'],
    
    // Documenten
    'txt':  ['pdf'],
    'html': ['pdf', 'txt'],
    'php':  ['pdf', 'txt'],
    'css':  ['pdf', 'txt'],
    'js':   ['pdf', 'txt']
};

const formatLabels = {
    'jpg': 'JPG (Foto)',
    'png': 'PNG (Transparant)',
    'webp': 'WEBP (Web geoptimaliseerd)',
    'gif': 'GIF',
    'pdf': 'PDF Document',
    'txt': 'Tekstbestand'
};

// =========================================================
// 2. MODAL OPENEN & LOGICA
// =========================================================

function openConverterModal(action) { 
    
    if (typeof SelectionManager === 'undefined') return;
    const selected = SelectionManager.getSelected();
    
    if (selected.length === 0) {
        if(typeof showToast === 'function') showToast('Selecteer eerst bestanden.', 'error');
        return;
    }

    // UI Resetten
    resetConverterUI();
    document.getElementById('convAction').value = action;

    // A. COMPRESS (ZIP)
    if (action === 'compress') {
        setupZipUI(selected);
        openModal('converterModal');
    } 
    // B. CONVERT (Afbeeldingen/Docs)
    else {
        // We checken het eerste bestand om de opties te bepalen.
        const firstId = selected[0];
        const card = document.querySelector(`.file-card[data-id="${firstId}"]`);
        
        if (!card) return;

        // Naam ophalen uit data-attribuut of DOM
        let fileName = card.dataset.name;
        if (!fileName && card.querySelector('.file-name')) {
            fileName = card.querySelector('.file-name').innerText.trim();
        }

        const ext = fileName.split('.').pop().toLowerCase();

        // Check Matrix
        if (!conversionMatrix[ext]) {
            alert(`Conversie voor .${ext} bestanden wordt niet ondersteund.`);
            return;
        }

        setupConvertUI(selected, ext);
        openModal('converterModal');
    }
}

function resetConverterUI() {
    document.getElementById('convStepOptions').style.display = 'block';
    document.getElementById('convStepProgress').style.display = 'none';
    document.getElementById('convCloseBtn').style.display = 'none';
    document.getElementById('convLog').innerHTML = '<div class="text-muted">> Klaar voor start...</div>';
    document.getElementById('convProgressBar').style.width = '0%';
    
    // Reset opties
    document.getElementById('convRotate').value = 0;
    if(typeof setRotation === 'function') setRotation(0);
    document.getElementById('convReplace').value = 'false';
    if(typeof toggleReplaceWarning === 'function') toggleReplaceWarning();
    
    document.getElementById('convQuality').value = 90;
    document.getElementById('convQualityVal').innerText = '90%';
    document.getElementById('convResize').value = '';
    document.getElementById('convGreyscale').checked = false;
}

function setupZipUI(selected) {
    document.getElementById('converterTitle').innerText = 'Bestanden Inpakken';
    document.getElementById('convItemName').innerText = `${selected.length} bestand(en)`;
    
    document.getElementById('convImageOptions').style.display = 'none';
    document.getElementById('convZipOptions').style.display = 'block';
}

function setupConvertUI(selected, ext) {
    document.getElementById('converterTitle').innerText = 'Bestanden Converteren';
    
    const firstId = selected[0];
    const card = document.querySelector(`.file-card[data-id="${firstId}"]`);
    let fileName = card.dataset.name || card.querySelector('.file-name').innerText;

    document.getElementById('convItemName').innerText = fileName + (selected.length > 1 ? ` (+${selected.length-1} andere)` : '');

    // Vul Dropdown
    const options = conversionMatrix[ext];
    const select = document.getElementById('convFormat');
    select.innerHTML = '';
    
    options.forEach(fmt => {
        const option = document.createElement('option');
        option.value = fmt;
        option.innerText = formatLabels[fmt] || fmt.toUpperCase();
        select.appendChild(option);
    });

    // Toon/Verberg specifieke opties
    const isImage = ['jpg','jpeg','png','webp','gif','bmp'].includes(ext);
    
    document.getElementById('convImageOptions').style.display = 'block';
    document.getElementById('convZipOptions').style.display = 'none';

    // Verberg specifieke image-tools als het geen image is
    const qualityGroup = document.getElementById('convQuality').closest('.form-group');
    const resizeGroup = document.getElementById('convResize').closest('.form-group');
    const rotateGroup = document.getElementById('convRotate').closest('.form-group');
    const greyGroup = document.getElementById('convGreyscale').closest('.checkbox-group');

    if (isImage) {
        qualityGroup.style.display = 'block';
        resizeGroup.style.display = 'block';
        rotateGroup.style.display = 'block';
        greyGroup.style.display = 'flex';
    } else {
        qualityGroup.style.display = 'none';
        resizeGroup.style.display = 'none';
        rotateGroup.style.display = 'none';
        greyGroup.style.display = 'none';
    }
}

// =========================================================
// 3. START & WORKER
// =========================================================

async function startConverter() {
    const action = document.getElementById('convAction').value;
    const selected = SelectionManager.getSelected();
    const csrfToken = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';

    // Switch naar Progress
    document.getElementById('convStepOptions').style.display = 'none';
    document.getElementById('convStepProgress').style.display = 'block';
    addToLog('Opdracht verzenden...', 'info-update');

    try {
        let endpoint = '';
        let payload = {};

        if (action === 'compress') {
            endpoint = `${APP_URL}/converter/zip`;
            payload = {
                ids: selected,
                name: document.getElementById('convZipName').value,
                csrf_token: csrfToken
            };
        } else {
            endpoint = `${APP_URL}/converter/init`;
            payload = {
                ids: selected,
                format: document.getElementById('convFormat').value,
                options: {
                    quality: document.getElementById('convQuality').value,
                    resize_width: document.getElementById('convResize').value,
                    greyscale: document.getElementById('convGreyscale').checked,
                    rotate: document.getElementById('convRotate').value,
                    replace_original: (document.getElementById('convReplace').value === 'true')
                },
                csrf_token: csrfToken
            };
        }

        const response = await fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        const result = await response.json();

        if (result.success) {
            addToLog('Wachtrij gestart. Bezig met verwerken...');
            isProcessing = true;
            processQueue(); 
            converterInterval = setInterval(updateProgress, 1000); 
        } else {
            addToLog('Fout: ' + (result.error || 'Kon niet starten'), 'error');
            isProcessing = false;
        }

    } catch (e) {
        console.error(e);
        addToLog('Netwerkfout bij starten.', 'error');
    }
}

async function processQueue() {
    if (!isProcessing) return;

    try {
        const response = await fetch(`${APP_URL}/converter/process`);
        const result = await response.json();

        if (result.success) {
            if (result.status === 'idle') {
                isProcessing = false;
                clearInterval(converterInterval);
                updateProgress(); 
                finishConverterUI();
            } else {
                setTimeout(processQueue, 500); 
            }
        } else {
            addToLog(`Taak ${result.job_id || '?'} mislukt: ${result.error || ''}`, 'error');
            setTimeout(processQueue, 500);
        }
    } catch (e) {
        console.error('Worker error', e);
        setTimeout(processQueue, 2000); 
    }
}

async function updateProgress() {
    try {
        const response = await fetch(`${APP_URL}/converter/status`);
        const stats = await response.json();

        const total = parseInt(stats.total);
        const done = parseInt(stats.completed) + parseInt(stats.failed);
        const percent = total > 0 ? Math.round((done / total) * 100) : 0;

        document.getElementById('convProgressBar').style.width = percent + '%';
        document.getElementById('convProgressText').innerText = `${done} van ${total} voltooid`;

    } catch (e) { console.error('Status poll error', e); }
}

function addToLog(msg, type = 'normal') {
    const log = document.getElementById('convLog');
    const div = document.createElement('div');
    div.innerText = `> ${msg}`;
    if (type === 'error') div.style.color = '#ff6b6b';
    if (type === 'success') div.style.color = '#55efc4';
    log.appendChild(div);
    log.scrollTop = log.scrollHeight;
}

function finishConverterUI() {
    document.getElementById('convProgressTitle').innerText = 'Klaar!';
    document.getElementById('convProgressBar').style.background = 'var(--success-color)';
    document.getElementById('convCloseBtn').style.display = 'block';
    addToLog('Alle taken voltooid.', 'success');
    if(typeof showToast === 'function') showToast('Voltooid!', 'success');
}

function finishConverter() {
    closeModal('converterModal');
    setTimeout(() => window.location.reload(), 500);
}

// Global
window.openConverterModal = openConverterModal;