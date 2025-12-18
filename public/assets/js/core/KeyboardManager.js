/**
 * KeyboardManager.js
 * Handelt sneltoetsen af voor de File Manager.
 */

const KeyboardManager = {
    init: function() {
        document.addEventListener('keydown', (e) => this.handleKeyDown(e));
    },

    handleKeyDown: function(e) {
        // Negeer toetsen als we in een input veld of textarea zitten (bijv. tijdens typen mapnaam)
        if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA' || e.target.isContentEditable) return;

        // --- CTRL + A (Alles Selecteren) ---
        if ((e.ctrlKey || e.metaKey) && e.key === 'a') {
            e.preventDefault(); // Voorkom dat browser tekst selecteert
            if (typeof SelectionManager !== 'undefined') {
                SelectionManager.selectAll();
            }
        }

        // --- ESCAPE (Deselecteren / Sluiten) ---
        if (e.key === 'Escape') {
            // Stap 1: Als er een modal open is, sluit die
            const openModal = document.querySelector('.modal-overlay[style*="display: flex"], .modal-overlay[style*="display: block"]');
            
            if (openModal) {
                if (typeof closeModal === 'function') {
                    closeModal(openModal.id);
                } else {
                    openModal.style.display = 'none';
                }
            } else {
                // Stap 2: Anders selectie wissen
                if (typeof SelectionManager !== 'undefined') {
                    SelectionManager.clearSelection();
                }
            }
        }

        // --- DELETE (Verwijderen) ---
        if (e.key === 'Delete') {
            if (typeof SelectionManager !== 'undefined') {
                const selected = SelectionManager.getSelected();
                if (selected.length > 0) {
                    e.preventDefault();
                    // Roept de nieuwe functie aan die showConfirm() gebruikt
                    SelectionManager.deleteSelected();
                }
            }
        }

        // --- F2 (Hernoemen) ---
        if (e.key === 'F2') {
            if (typeof SelectionManager !== 'undefined') {
                const selected = SelectionManager.getSelected();
                // Alleen hernoemen als er exact 1 item geselecteerd is
                if (selected.length === 1) {
                    e.preventDefault();
                    const id = selected[0];
                    const card = document.querySelector(`.file-card[data-id="${id}"]`);
                    const nameEl = card ? card.querySelector('.file-name') : null;
                    
                    // Roep de inline rename functie aan uit app.js
                    if (card && nameEl && typeof startInlineRename === 'function') {
                        startInlineRename(card, nameEl);
                    }
                }
            }
        }
        
        // --- ENTER (Openen) ---
        if (e.key === 'Enter') {
            if (typeof SelectionManager !== 'undefined') {
                const selected = SelectionManager.getSelected();
                if (selected.length === 1) {
                    e.preventDefault();
                    const id = selected[0];
                    const card = document.querySelector(`.file-card[data-id="${id}"]`);
                    
                    // Roep de open functie aan uit app.js
                    if (card && typeof handleItemOpen === 'function') {
                        handleItemOpen(card);
                    }
                }
            }
        }
    }
};

// Starten zodra de DOM geladen is
document.addEventListener('DOMContentLoaded', () => {
    KeyboardManager.init();
});