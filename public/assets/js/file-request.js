// public/assets/js/file-request.js

// 1. Openen
function openRequestModal(folderId, folderName) {
    // Vul de gegevens in
    document.getElementById('reqFolderId').value = folderId;
    document.getElementById('reqFolderName').innerText = folderName;
    
    // Reset naar stap 1
    document.getElementById('reqStepForm').style.display = 'block';
    document.getElementById('reqStepResult').style.display = 'none';
    document.querySelector('#createRequestForm').reset();

    openModal('requestModal');
}

// 2. Versturen (Link genereren)
async function handleRequestSubmit(e) {
    e.preventDefault();
    
    const form = e.target;
    const btn = form.querySelector('button[type="submit"]');
    const originalText = btn.innerText;
    
    // Loading state
    btn.innerText = 'Bezig...';
    btn.disabled = true;

    // FIX: CSRF Token toevoegen aan data
    const csrfToken = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';

    try {
        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());
        
        // Voeg token toe
        data.csrf_token = csrfToken;

        const response = await fetch(`${APP_URL}/request/create`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.success) {
            // Toon resultaat
            document.getElementById('reqStepForm').style.display = 'none';
            document.getElementById('reqStepResult').style.display = 'block';
            document.getElementById('reqGeneratedLink').value = result.link;
            
            if(typeof showToast === 'function') showToast('Aanvraag link aangemaakt!', 'success');
        } else {
            alert('Fout: ' + (result.error || 'Kon aanvraag niet maken.'));
        }

    } catch (error) {
        console.error(error);
        alert('Er ging iets mis (Netwerkfout).');
    } finally {
        btn.innerText = originalText;
        btn.disabled = false;
    }
}

// 3. Kopiëren naar klembord
function copyRequestLink() {
    const input = document.getElementById('reqGeneratedLink');
    input.select();
    input.setSelectionRange(0, 99999); // Voor mobiel
    
    navigator.clipboard.writeText(input.value).then(() => {
        if(typeof showToast === 'function') showToast('Link gekopieerd!', 'success');
        else alert('Link gekopieerd!');
    });
}