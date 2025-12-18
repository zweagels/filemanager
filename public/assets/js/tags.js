// public/assets/js/tags.js

// 1. Openen en data ophalen
async function openTagsModal(fileId) {
    document.getElementById('tagFileId').value = fileId;
    openModal('tagsModal');
    
    const container = document.getElementById('tagList');
    container.innerHTML = '<p style="color:#888;">Labels ophalen...</p>';

    try {
        // We doen 2 verzoeken tegelijk:
        // 1. Alle beschikbare tags ophalen
        // 2. De tags ophalen die DIT bestand al heeft
        const [allTagsRes, fileTagsRes] = await Promise.all([
            fetch(`${APP_URL}/tags/list`),
            fetch(`${APP_URL}/tags/file?file_id=${fileId}`)
        ]);

        const allTags = await allTagsRes.json();
        const fileTags = await fileTagsRes.json();

        renderTags(allTags, fileTags);

    } catch (error) {
        console.error(error);
        container.innerHTML = '<p style="color:red;">Fout bij laden.</p>';
    }
}

// 2. Tags tekenen
function renderTags(allTags, fileTags) {
    const container = document.getElementById('tagList');
    container.innerHTML = '';

    if (allTags.length === 0) {
        container.innerHTML = '<p style="color:#ccc; font-style:italic;">Nog geen labels. Maak er hieronder een aan.</p>';
        return;
    }

    // Maak een lijstje van ID's die het bestand al heeft
    const activeTagIds = fileTags.map(t => t.id);

    allTags.forEach(tag => {
        const span = document.createElement('span');
        span.className = 'tag-pill';
        span.innerText = tag.name;
        span.style.backgroundColor = tag.color;
        // Zorg voor leesbare tekst (wit of zwart) op basis van helderheid zou mooi zijn, nu simpel wit/zwart
        span.style.color = 'white'; 
        
        // Check of bestand deze tag al heeft
        if (activeTagIds.includes(tag.id)) {
            span.classList.add('active');
        }

        // Klik actie (Toggle)
        span.onclick = () => toggleTag(tag.id, span);

        container.appendChild(span);
    });
}

// 3. Koppelen / Ontkoppelen
async function toggleTag(tagId, element) {
    const fileId = document.getElementById('tagFileId').value;
    const isActive = element.classList.contains('active');

    // UI Update (direct, voelt sneller)
    element.classList.toggle('active');

    const endpoint = isActive ? '/tags/detach' : '/tags/attach';
    
    await fetch(`${APP_URL}${endpoint}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ file_id: fileId, tag_id: tagId })
    });
}

// 4. Nieuwe tag maken
async function createNewTag() {
    const nameInput = document.getElementById('newTagName');
    const colorInput = document.getElementById('newTagColor');
    const name = nameInput.value.trim();

    if (!name) return;

    const response = await fetch(`${APP_URL}/tags/create`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ name: name, color: colorInput.value })
    });

    const result = await response.json();
    if (result.success) {
        nameInput.value = ''; // Reset veld
        // Herlaad de lijst zodat de nieuwe tag zichtbaar is
        const fileId = document.getElementById('tagFileId').value;
        openTagsModal(fileId);
    }
}