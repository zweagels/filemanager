<div class="modal-overlay" id="filePickerModal" style="z-index: 10020;">
    <div class="modal-content" style="width: 90%; max-width: 900px; height: 85vh; display: flex; flex-direction: column; padding: 0;">
        
        <div class="modal-header" style="padding: 15px 20px; border-bottom: 1px solid var(--border-color);">
            <div class="modal-title" id="filePickerTitle">Bestanden toevoegen</div>
            <button class="modal-close" onclick="closeModal('filePickerModal')">&times;</button>
        </div>

        <div style="padding: 10px 20px; background: #f8f9fa; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
            <div id="pickerBreadcrumbs" style="display: flex; align-items: center; gap: 8px; font-size: 0.9rem; color: var(--text-muted);">
                <span class="breadcrumb-item"><i class="fa-solid fa-house"></i> Home</span>
            </div>
            
            <div class="search-wrapper" style="position: relative;">
                <i class="fa-solid fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #aaa;"></i>
                <input type="text" id="pickerSearch" placeholder="Zoeken..." style="padding: 6px 10px 6px 32px; border: 1px solid #ddd; border-radius: 20px; font-size: 0.9rem; width: 200px;">
            </div>
        </div>

        <div style="flex: 1; overflow-y: auto; padding: 20px; background: var(--body-bg);" id="pickerScrollContainer">
            <div id="pickerLoading" style="text-align: center; padding: 40px; display: none;">
                <i class="fa-solid fa-spinner fa-spin" style="font-size: 2rem; color: var(--primary-color);"></i>
            </div>
            
            <div id="filePickerGrid">
                </div>
            
            <div id="pickerEmptyState" style="text-align: center; padding: 50px; color: #999; display: none;">
                <i class="fa-regular fa-folder-open" style="font-size: 3rem; margin-bottom: 10px;"></i>
                <p>Deze map is leeg</p>
            </div>
        </div>

        <div class="modal-footer" style="padding: 15px 20px; border-top: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; background: white;">
            <div style="font-size: 0.9rem; color: var(--text-muted);">
                <span id="pickerCount">0</span> items geselecteerd
            </div>
            <div style="display: flex; gap: 10px;">
                <button class="btn btn-secondary" onclick="closeModal('filePickerModal')">Annuleren</button>
                <button class="btn btn-primary" id="btnPickerSubmit" onclick="PickerManager.submit()" disabled>
                    <i class="fa-solid fa-link"></i> Toevoegen
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    // Namespace voor Picker Logica om conflicten te voorkomen
    const PickerManager = {
        state: {
            targetId: null,
            targetType: null, // 'album' of 'category'
            currentFolder: null, // null = root
            selectedFiles: new Set(),
            existingFiles: new Set(), // Items die al gekoppeld zijn (greyed out)
            breadcrumbs: [{id: null, name: 'Home'}],
            lastSelectedId: null // Voor Shift+Click range selectie
        },

        init: function() {
            // Event listener voor Ctrl+A (Select All) binnen de modal
            document.addEventListener('keydown', (e) => {
                const modal = document.getElementById('filePickerModal');
                if (modal && modal.style.display === 'flex' && (e.ctrlKey || e.metaKey) && e.key === 'a') {
                    e.preventDefault();
                    this.selectAll();
                }
            });

            // Zoekfilter
            document.getElementById('pickerSearch').addEventListener('input', (e) => {
                this.filterGrid(e.target.value);
            });
        },

        /**
         * Open de Picker Modal
         */
        open: async function(targetId, type) {
            // State resetten
            this.state.targetId = targetId;
            this.state.targetType = type;
            this.state.selectedFiles.clear();
            this.state.existingFiles.clear();
            this.state.currentFolder = null;
            this.state.breadcrumbs = [{id: null, name: 'Home'}];
            this.state.lastSelectedId = null;
            
            // UI Resetten
            const titleEl = document.getElementById('filePickerTitle');
            if (type === 'album') titleEl.innerText = 'Toevoegen aan Album';
            else if (type === 'category') titleEl.innerText = 'Toevoegen aan Categorie';
            else titleEl.innerText = 'Bestanden kiezen';

            document.getElementById('btnPickerSubmit').disabled = true;
            document.getElementById('pickerCount').innerText = '0';
            document.getElementById('filePickerGrid').innerHTML = ''; 
            document.getElementById('pickerSearch').value = '';
            
            openModal('filePickerModal');
            
            // 1. Haal reeds gekoppelde items op
            await this.fetchExistingItems();

            // 2. Laad root folder
            this.loadContent();
        },

        /**
         * Haal lijst op van bestanden die al gekoppeld zijn
         */
        fetchExistingItems: async function() {
            try {
                const response = await fetch(`${APP_URL}/file/collection-ids?type=${this.state.targetType}&id=${this.state.targetId}`);
                if (!response.ok) throw new Error("Netwerkfout bij ophalen ID's");
                
                const ids = await response.json();
                if (Array.isArray(ids)) {
                    this.state.existingFiles = new Set(ids.map(String));
                }
            } catch (e) {
                console.error("Fout bij ophalen bestaande items", e);
            }
        },

        /**
         * Laad inhoud van een map (Folders + Files)
         */
        loadContent: async function() {
            const grid = document.getElementById('filePickerGrid');
            const loader = document.getElementById('pickerLoading');
            const empty = document.getElementById('pickerEmptyState');
            
            grid.style.display = 'none';
            empty.style.display = 'none';
            loader.style.display = 'block';
            
            this.renderBreadcrumbs();

            try {
                const folderParam = this.state.currentFolder ? `?folder=${this.state.currentFolder}` : '';
                const response = await fetch(`${APP_URL}/file/browse${folderParam}`);
                
                if (!response.ok) throw new Error(`Server error: ${response.status}`);
                
                const data = await response.json(); // Verwacht { folders: [], files: [] }
                
                loader.style.display = 'none';
                grid.innerHTML = '';
                
                let hasItems = false;

                // 1. MAPPEN RENDEREN
                if (data.folders && data.folders.length > 0) {
                    hasItems = true;
                    data.folders.forEach(folder => {
                        const el = document.createElement('div');
                        el.className = 'picker-card';
                        el.ondblclick = () => this.navigate(folder.id, folder.name);
                        // Enkele klik op map selecteert hem niet, maar navigeert ook voor mobiel gemak
                        el.onclick = () => this.navigate(folder.id, folder.name); 
                        
                        el.innerHTML = `
                            <div class="file-preview" style="font-size: 3rem; color: var(--folder-color);">
                                <i class="fa-solid fa-folder"></i>
                            </div>
                            <div class="file-name" style="text-align:center; font-size:0.85rem;">${folder.name}</div>
                        `;
                        grid.appendChild(el);
                    });
                }

                // 2. BESTANDEN RENDEREN
                if (data.files && data.files.length > 0) {
                    hasItems = true;
                    data.files.forEach(file => {
                        const isAdded = this.state.existingFiles.has(String(file.id));
                        
                        const el = document.createElement('div');
                        el.className = `picker-card ${isAdded ? 'added' : ''}`;
                        el.dataset.id = file.id;
                        el.dataset.name = file.original_name.toLowerCase(); // Voor zoeken
                        
                        if (!isAdded) {
                            // Geavanceerde click handler
                            el.onclick = (e) => this.handleCardClick(e, file.id);
                        }

                        // Icon/Image logica
                        let preview = '';
                        if (file.mime_type && file.mime_type.startsWith('image/')) {
                            const path = `${APP_URL}/assets/uploads/users/${USER_ID}/${file.filename}`;
                            preview = `<img src="${path}" loading="lazy" style="width:100%; height:100%; object-fit:cover;">`;
                        } else {
                            // Fallback icon via helper class (uit CSS)
                            let iconClass = 'fa-file'; 
                            // Eenvoudige mapping voor JS (uitgebreider in PHP helper)
                            if(file.mime_type.startsWith('video/')) iconClass = 'fa-file-video';
                            else if(file.mime_type.startsWith('audio/')) iconClass = 'fa-file-audio';
                            else if(file.mime_type === 'application/pdf') iconClass = 'fa-file-pdf';
                            
                            preview = `<i class="fa-solid ${iconClass}" style="font-size:2rem; color:#888;"></i>`;
                        }

                        el.innerHTML = `
                            <div class="file-preview">${preview}</div>
                            <div class="file-name" style="text-align:center; font-size:0.85rem;" title="${file.original_name}">
                                ${file.original_name}
                            </div>
                            <div class="select-check" style="display:none; background:var(--primary-color); border:none;">
                                <i class="fa-solid fa-check" style="color:white;"></i>
                            </div>
                        `;
                        grid.appendChild(el);
                    });
                }

                if (hasItems) {
                    grid.style.display = 'grid';
                } else {
                    empty.style.display = 'block';
                }

            } catch (e) {
                console.error(e);
                loader.style.display = 'none';
                grid.innerHTML = '<div style="color:red; text-align:center; grid-column:1/-1;">Fout bij laden data.</div>';
                grid.style.display = 'grid';
            }
        },

        /**
         * Click Handler voor kaarten (Shift, Ctrl, Normaal)
         */
        handleCardClick: function(e, id) {
            const strId = String(id);
            const grid = document.getElementById('filePickerGrid');
            
            if (e.shiftKey && this.state.lastSelectedId) {
                // Range Selectie
                const cards = Array.from(grid.querySelectorAll('.picker-card:not(.added)[data-id]'));
                const startIdx = cards.findIndex(c => c.dataset.id === String(this.state.lastSelectedId));
                const endIdx = cards.findIndex(c => c.dataset.id === strId);

                if (startIdx !== -1 && endIdx !== -1) {
                    const start = Math.min(startIdx, endIdx);
                    const end = Math.max(startIdx, endIdx);
                    
                    // Voeg bereik toe (zonder te wissen)
                    for (let i = start; i <= end; i++) {
                        this.state.selectedFiles.add(cards[i].dataset.id);
                    }
                }
            } else if (e.ctrlKey || e.metaKey) {
                // Toggle enkele
                if (this.state.selectedFiles.has(strId)) {
                    this.state.selectedFiles.delete(strId);
                } else {
                    this.state.selectedFiles.add(strId);
                    this.state.lastSelectedId = strId;
                }
            } else {
                // Normale klik: Toggle deze, maar behoud anderen NIET (of wel? In picker is multi-select standaard wenselijk)
                // UX Keuze: In een picker wil je vaak gewoon klikken om toe te voegen.
                // We gedragen ons als 'Toggle' (mobiel vriendelijk), dus geen reset van de rest.
                if (this.state.selectedFiles.has(strId)) {
                    this.state.selectedFiles.delete(strId);
                } else {
                    this.state.selectedFiles.add(strId);
                    this.state.lastSelectedId = strId;
                }
            }

            this.updateUI();
        },

        /**
         * Selecteer alles (Ctrl+A)
         */
        selectAll: function() {
            const cards = document.querySelectorAll('#filePickerGrid .picker-card:not(.added)[data-id]');
            // Als alles al geselecteerd is -> deselecteer alles
            // Als niet alles geselecteerd is -> selecteer alles
            let allSelected = true;
            cards.forEach(c => {
                if (!this.state.selectedFiles.has(c.dataset.id)) allSelected = false;
            });

            if (allSelected) {
                this.state.selectedFiles.clear();
            } else {
                cards.forEach(c => this.state.selectedFiles.add(c.dataset.id));
            }
            this.updateUI();
        },

        navigate: function(folderId, folderName) {
            this.state.currentFolder = folderId;
            this.state.breadcrumbs.push({id: folderId, name: folderName});
            this.loadContent();
        },

        jumpBreadcrumb: function(index) {
            this.state.breadcrumbs = this.state.breadcrumbs.slice(0, index + 1);
            const target = this.state.breadcrumbs[this.state.breadcrumbs.length - 1];
            this.state.currentFolder = target.id;
            this.loadContent();
        },

        renderBreadcrumbs: function() {
            const container = document.getElementById('pickerBreadcrumbs');
            let html = '';
            
            this.state.breadcrumbs.forEach((crumb, index) => {
                const isLast = index === this.state.breadcrumbs.length - 1;
                if (index > 0) html += ' <i class="fa-solid fa-chevron-right" style="font-size:0.7rem; margin:0 5px;"></i> ';
                
                if (isLast) {
                    html += `<span style="font-weight:600; color:var(--text-main);">${crumb.name}</span>`;
                } else {
                    html += `<span style="cursor:pointer; color:var(--primary-color);" onclick="PickerManager.jumpBreadcrumb(${index})">${crumb.name}</span>`;
                }
            });
            container.innerHTML = html;
        },

        updateUI: function() {
            const cards = document.querySelectorAll('#filePickerGrid .picker-card');
            cards.forEach(card => {
                const id = card.dataset.id;
                if (id && this.state.selectedFiles.has(id)) {
                    card.classList.add('selected');
                    const check = card.querySelector('.select-check');
                    if(check) check.style.display = 'flex';
                } else {
                    card.classList.remove('selected');
                    const check = card.querySelector('.select-check');
                    if(check) check.style.display = 'none';
                }
            });

            const count = this.state.selectedFiles.size;
            document.getElementById('pickerCount').innerText = count;
            const btn = document.getElementById('btnPickerSubmit');
            
            btn.disabled = count === 0;
            btn.innerHTML = `<i class="fa-solid fa-link"></i> Toevoegen (${count})`;
        },

        filterGrid: function(term) {
            term = term.toLowerCase();
            const cards = document.querySelectorAll('#filePickerGrid .picker-card');
            
            cards.forEach(card => {
                const name = card.dataset.name || ''; // Folder heeft geen data-name, dus die blijven zichtbaar of we moeten tekst parsen
                const textName = card.querySelector('.file-name').innerText.toLowerCase();
                
                if (textName.includes(term)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        },

        submit: async function() {
            const btn = document.getElementById('btnPickerSubmit');
            btn.disabled = true;
            btn.innerText = 'Bezig...';

            const files = Array.from(this.state.selectedFiles);
            const endpoint = (this.state.targetType === 'album') 
                ? `${APP_URL}/albums/add-files` 
                : `${APP_URL}/categories/add-files`;

            const payload = {
                files: files,
                csrf_token: CSRF_TOKEN
            };
            
            if (this.state.targetType === 'album') {
                payload.album_id = this.state.targetId;
            } else {
                payload.category_id = this.state.targetId;
            }

            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const result = await response.json();
                
                if (result.success) {
                    closeModal('filePickerModal');
                    if(typeof showToast === 'function') showToast(`${result.added} items toegevoegd!`, 'success');
                    setTimeout(() => window.location.reload(), 500);
                } else {
                    alert('Fout: ' + (result.error || 'Onbekend'));
                    btn.disabled = false;
                }
            } catch (e) {
                console.error(e);
                alert('Netwerkfout.');
                btn.disabled = false;
            }
        }
    };

    // Globale hook om te openen vanuit PHP views
    window.openFilePicker = function(id, type) {
        PickerManager.init();
        PickerManager.open(id, type);
    };
</script>