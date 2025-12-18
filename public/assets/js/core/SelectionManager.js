// public/assets/js/core/SelectionManager.js

const SelectionManager = {
    selectedIds: new Set(),
    lastSelectedId: null,
    container: null,
    toolbar: null,
    countText: null,
    checkbox: null,

    init: function() {
        this.container = document.getElementById('fileGridContainer');
        this.toolbar = document.getElementById('selectionToolbar');
        this.countText = document.getElementById('selectionCountText');
        this.checkbox = document.getElementById('selectAllCheckbox');

        if (!this.container) return;

        // Click handler voor selectie
        this.container.addEventListener('click', (e) => this.handleClick(e));
        
        // Klik buiten items om te deselecteren
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.file-card') && 
                !e.target.closest('#selectionToolbar') && 
                !e.target.closest('.list-header') && 
                !e.target.closest('.context-menu') &&
                !e.target.closest('.modal-overlay')) { 
                this.clearSelection();
            }
        });

        // Checkbox in header (indien aanwezig)
        if (this.checkbox) {
            this.checkbox.addEventListener('change', (e) => {
                if (e.target.checked) this.selectAll();
                else this.clearSelection();
            });
        }

        this.updateToolbar();
    },

    handleClick: function(e) {
        // Genegeerde elementen (actie knoppen, links, etc)
        if (e.target.closest('.action-btn-mini') || 
            e.target.closest('.file-preview') || // Op preview klikken opent bestand vaak direct
            e.target.tagName === 'INPUT' ||
            e.target.tagName === 'A') return;

        const card = e.target.closest('.file-card');
        if (!card) return;

        // 'Terug' knop is niet selecteerbaar
        if (card.dataset.type === 'back') return;

        const id = card.dataset.id;
        
        // Shift Click (Range Selectie)
        if (e.shiftKey && this.lastSelectedId) {
            this.selectRange(this.lastSelectedId, id);
        } 
        // Ctrl/Meta Click of Klik op Checkbox (Toggle)
        else if (e.ctrlKey || e.metaKey || e.target.closest('.select-check')) {
            this.toggleSelection(id);
        } 
        // Normale Click (Select Single)
        else {
            // Bij drag-drop willen we selectie behouden, maar bij gewone klik resetten
            // Omdat dragstart eerder vuurt, is dit veilig voor enkele selectie
            this.selectSingle(id);
        }

        this.lastSelectedId = id;
        this.updateToolbar();
    },

    toggleSelection: function(id) {
        if (this.selectedIds.has(id)) {
            this.selectedIds.delete(id);
            this.markCardSelected(id, false);
        } else {
            this.selectedIds.add(id);
            this.markCardSelected(id, true);
        }
        this.updateToolbar();
    },

    selectSingle: function(id) {
        this.clearSelection();
        this.selectedIds.add(id);
        this.markCardSelected(id, true);
        this.updateToolbar();
    },

    selectAll: function() {
        const cards = this.container.querySelectorAll('.file-card:not([data-type="back"])');
        cards.forEach(card => {
            const id = card.dataset.id;
            this.selectedIds.add(id);
            this.markCardSelected(id, true);
        });
        this.updateToolbar();
    },

    clearSelection: function() {
        this.selectedIds.forEach(id => this.markCardSelected(id, false));
        this.selectedIds.clear();
        this.updateToolbar();
    },

    selectRange: function(startId, endId) {
        const cards = Array.from(this.container.querySelectorAll('.file-card:not([data-type="back"])'));
        const startIndex = cards.findIndex(c => c.dataset.id === startId);
        const endIndex = cards.findIndex(c => c.dataset.id === endId);

        if (startIndex === -1 || endIndex === -1) return;

        const start = Math.min(startIndex, endIndex);
        const end = Math.max(startIndex, endIndex);

        for (let i = start; i <= end; i++) {
            const id = cards[i].dataset.id;
            this.selectedIds.add(id);
            this.markCardSelected(id, true);
        }
        this.updateToolbar();
    },

    markCardSelected: function(id, isSelected) {
        const card = document.querySelector(`.file-card[data-id="${id}"]`);
        if (card) {
            if (isSelected) card.classList.add('selected');
            else card.classList.remove('selected');
        }
    },

    updateToolbar: function() {
        if (!this.toolbar) return;
        
        const count = this.selectedIds.size;
        if (count > 0) {
            this.toolbar.classList.add('visible');
            if (this.countText) this.countText.innerText = `${count} geselecteerd`;
        } else {
            this.toolbar.classList.remove('visible');
        }

        if (this.checkbox) {
            const total = this.container.querySelectorAll('.file-card:not([data-type="back"])').length;
            this.checkbox.checked = (total > 0 && count === total);
            this.checkbox.indeterminate = (count > 0 && count < total);
        }
    },

    getSelected: function() {
        return Array.from(this.selectedIds);
    },

    _splitSelectionByType: function() {
        const files = [];
        const folders = [];
        
        this.selectedIds.forEach(id => {
            const card = document.querySelector(`.file-card[data-id="${id}"]`);
            if (card) {
                if (card.dataset.type === 'folder') folders.push(id);
                else files.push(id);
            }
        });
        return { files, folders };
    },

    // --- BULK ACTIES ---

    deleteSelected: async function() {
        const count = this.selectedIds.size;
        if (count === 0) return;

        // Context check: Prullenbak = Permanent, Anders = Soft
        const isTrash = window.location.href.includes('/trash');
        const actionText = isTrash ? 'Definitief Verwijderen' : 'Verwijderen';
        const warning = isTrash 
            ? `Weet je zeker dat je ${count} item(s) <strong>definitief</strong> wilt verwijderen?` 
            : `Weet je zeker dat je ${count} item(s) naar de prullenbak wilt verplaatsen?`;

        if (!await showConfirm(actionText, warning)) return;

        const { files, folders } = this._splitSelectionByType();
        const csrfToken = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';
        const promises = [];

        if (isTrash) {
            // Permanent Delete via Bulk API
            if (files.length > 0) {
                promises.push(fetch(`${APP_URL}/file/permanentdelete`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ ids: files, csrf_token: csrfToken })
                }));
            }
            if (folders.length > 0) {
                promises.push(fetch(`${APP_URL}/folder/permanentdelete`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ ids: folders, csrf_token: csrfToken })
                }));
            }
        } else {
            // Soft Delete (Loop door items, omdat bulk soft delete endpoint mogelijk verschilt)
            // We gebruiken hier de single delete endpoints in een loop voor veiligheid
            [...files, ...folders].forEach(id => {
                const type = files.includes(id) ? 'file' : 'folder';
                const endpoint = (type === 'folder') ? '/folder/delete' : '/file/delete';
                
                promises.push(fetch(`${APP_URL}${endpoint}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id, csrf_token: csrfToken })
                }));
            });
        }

        // Uitvoeren
        if(typeof showToast === 'function') showToast('Bezig met verwerken...', 'default');

        try {
            await Promise.all(promises);
            if(typeof showToast === 'function') showToast(`${count} item(s) verwerkt.`, 'success');
            
            // UI Update
            this.selectedIds.forEach(id => {
                const el = document.querySelector(`.file-card[data-id="${id}"]`);
                if(el) el.remove();
            });
            this.clearSelection();
            
            // Reload als alles weg is of om state te syncen
            setTimeout(() => window.location.reload(), 500);

        } catch (e) {
            console.error(e);
            if(typeof showToast === 'function') showToast('Er ging iets mis.', 'error');
        }
    },

    restoreSelected: async function() {
        const count = this.selectedIds.size;
        if (count === 0) return;

        const { files, folders } = this._splitSelectionByType();
        const csrfToken = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';
        const promises = [];

        if (files.length > 0) {
            promises.push(fetch(`${APP_URL}/file/restore`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ids: files, csrf_token: csrfToken })
            }));
        }

        if (folders.length > 0) {
            promises.push(fetch(`${APP_URL}/folder/restore`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ids: folders, csrf_token: csrfToken })
            }));
        }
        
        try {
            const responses = await Promise.all(promises);
            const results = await Promise.all(responses.map(res => res.json()));
            
            let successCount = 0;
            results.forEach(r => { if(r.success) successCount += (r.count || 1); });

            if(typeof showToast === 'function') showToast(`${count} item(s) hersteld.`, 'success');
            
            setTimeout(() => window.location.reload(), 500);
        } catch (e) {
            console.error(e);
            if(typeof showToast === 'function') showToast('Netwerkfout bij herstellen.', 'error');
        }
    }
};