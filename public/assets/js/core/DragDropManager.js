// public/assets/js/core/DragDropManager.js

const DragDropManager = {
    overlay: null,
    dragCounter: 0, 
    draggedId: null, 
    
    init: function() {
        this.overlay = document.getElementById('drag-overlay');
        
        // 1. Global Dropzone (Upload vanaf Desktop)
        this.initGlobalDropzone();

        // 2. Internal Drag & Drop (Verplaatsen in Mappen)
        this.initInternalDrag();
    },

    // =========================================================
    // 1. GLOBAL DROPZONE (UPLOAD)
    // =========================================================
    initGlobalDropzone: function() {
        if (!this.overlay) return;

        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            document.body.addEventListener(eventName, (e) => e.preventDefault(), false);
        });

        document.body.addEventListener('dragenter', (e) => {
            if (e.dataTransfer.types.includes('Files')) {
                this.dragCounter++;
                this.overlay.classList.add('active');
            }
        });

        document.body.addEventListener('dragleave', (e) => {
            if (e.dataTransfer.types.includes('Files')) {
                this.dragCounter--;
                if (this.dragCounter === 0) {
                    this.overlay.classList.remove('active');
                }
            }
        });

        document.body.addEventListener('drop', (e) => {
            this.dragCounter = 0;
            this.overlay.classList.remove('active');
            
            if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                if (typeof handleFileSelect === 'function') {
                    handleFileSelect({ 
                        target: { files: e.dataTransfer.files }, 
                        dataTransfer: e.dataTransfer           
                    });
                    
                    if(typeof openModal === 'function') openModal('uploadModal');
                }
            }
        });
    },

    // =========================================================
    // 2. INTERNAL DRAG (MOVE FILES TO FOLDER)
    // =========================================================
    initInternalDrag: function() {
        const grid = document.getElementById('fileGridContainer');
        if (!grid) return;

        grid.addEventListener('dragstart', (e) => this.handleDragStart(e));
        grid.addEventListener('dragover', (e) => this.handleDragOver(e));
        grid.addEventListener('dragleave', (e) => this.handleDragLeave(e));
        grid.addEventListener('drop', (e) => this.handleDrop(e));
    },

    handleDragStart: function(e) {
        const card = e.target.closest('.file-card');
        if (!card) {
            e.preventDefault();
            return;
        }
        
        // "Terug" knop mag niet gesleept worden
        if (card.dataset.type === 'back') {
            e.preventDefault();
            return;
        }

        this.draggedId = card.dataset.id;
        
        card.style.opacity = '0.4';
        
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', this.draggedId);
        
        if (typeof SelectionManager !== 'undefined') {
            const selected = SelectionManager.getSelected();
            if (!selected.includes(this.draggedId)) {
                SelectionManager.selectSingle(this.draggedId);
            }
        }
    },

    handleDragOver: function(e) {
        e.preventDefault(); 
        
        const targetCard = e.target.closest('.file-card');
        
        // We mogen droppen op Mappen OF op de 'Terug' knop
        if (targetCard && (targetCard.dataset.type === 'folder' || targetCard.dataset.type === 'back')) {
            
            // Voorkom droppen op jezelf
            if (targetCard.dataset.id === this.draggedId && targetCard.dataset.type !== 'back') return;

            e.dataTransfer.dropEffect = 'move';
            targetCard.style.boxShadow = '0 0 0 3px var(--primary-color)';
            targetCard.style.backgroundColor = '#f0f4ff';
        } else {
            e.dataTransfer.dropEffect = 'none';
        }
    },

    handleDragLeave: function(e) {
        const targetCard = e.target.closest('.file-card');
        if (targetCard && (targetCard.dataset.type === 'folder' || targetCard.dataset.type === 'back')) {
            targetCard.style.boxShadow = '';
            targetCard.style.backgroundColor = '';
        }
    },

    handleDrop: function(e) {
        e.preventDefault();
        
        const draggedCard = document.querySelector(`.file-card[data-id="${this.draggedId}"]`);
        if (draggedCard) draggedCard.style.opacity = '1';

        const targetCard = e.target.closest('.file-card');
        
        if (targetCard) {
            targetCard.style.boxShadow = '';
            targetCard.style.backgroundColor = '';
        }

        // Validatie: Is het doel een map of back button?
        if (!targetCard || (targetCard.dataset.type !== 'folder' && targetCard.dataset.type !== 'back')) return;
        
        let targetFolderId = targetCard.dataset.id;
        
        // Als we op "Terug" droppen en ID is leeg, dan is de parent de Root (NULL)
        if (targetCard.dataset.type === 'back' && !targetFolderId) {
            targetFolderId = null; 
        }
        
        let filesToMove = [];
        
        if (typeof SelectionManager !== 'undefined') {
            filesToMove = SelectionManager.getSelected();
        }
        
        if (filesToMove.length === 0 && this.draggedId) {
            filesToMove = [this.draggedId];
        }

        this.moveFiles(filesToMove, targetFolderId);
    },

    /**
     * API Aanroep om bestanden te verplaatsen
     */
    moveFiles: async function(fileIds, targetId) {
        if (fileIds.length === 0) return;

        if (fileIds.includes(targetId)) {
            alert("Je kunt een map niet in zichzelf verplaatsen.");
            return;
        }

        const csrfToken = (typeof CSRF_TOKEN !== 'undefined') ? CSRF_TOKEN : '';

        try {
            const response = await fetch(`${APP_URL}/file/move`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    files: fileIds, 
                    target: targetId,
                    csrf_token: csrfToken 
                })
            });

            const result = await response.json();

            if (result.success) {
                if (typeof showToast === 'function') {
                    showToast(`${fileIds.length} item(s) verplaatst.`, 'success');
                }
                setTimeout(() => window.location.reload(), 500);
            } else {
                alert('Fout bij verplaatsen: ' + (result.error || 'Onbekend'));
            }
        } catch (error) {
            console.error(error);
            alert('Netwerkfout bij verplaatsen.');
        }
    }
};

document.addEventListener('DOMContentLoaded', () => {
    DragDropManager.init();
});