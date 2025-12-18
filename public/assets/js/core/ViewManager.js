// public/assets/js/core/ViewManager.js

/**
 * ViewManager.js
 * Beheert de weergave (Grid/List/Icons) en onthoudt dit per pagina-context.
 */

const ViewManager = {
    context: 'dashboard', // default
    
    init: function() {
        this.determineContext();
        
        // Als we in de prullenbak zijn, forceren we lijstweergave (dat leest makkelijker met delete-datums)
        // Maar we laten de gebruiker wel wisselen als ze willen (behalve als we knoppen verbergen)
        if (this.context === 'trash') {
            // Check of er al een saved mode is, anders default list
            if (!localStorage.getItem(`fm_view_${this.context}`)) {
                this.setMode('list', false);
            }
        }

        // Laad opgeslagen voorkeur
        const savedMode = localStorage.getItem(`fm_view_${this.context}`) || 'grid';
        this.setMode(savedMode, false);

        // Knoppen listeners koppelen
        this.bindBtn('btnViewGrid', 'grid');
        this.bindBtn('btnViewSmall', 'view-icons-s'); // Kleine iconen
        this.bindBtn('btnViewLarge', 'view-icons-l'); // Grote iconen
        this.bindBtn('btnViewList', 'list');
    },

    determineContext: function() {
        const path = window.location.pathname;
        if (path.includes('/trash')) {
            this.context = 'trash';
        } else if (path.includes('/favorites')) {
            this.context = 'favorites';
        } else if (path.includes('/shared')) {
            this.context = 'shared';
        } else if (path.includes('/albums') && !path.match(/\/albums\/\d+/)) { 
            // Album overzicht
            this.context = 'albums_overview';
        } else if (path.includes('/categories') && !path.match(/\/categories\/\d+/)) {
            // Categorie overzicht
            this.context = 'categories_overview';
        } else {
            this.context = 'dashboard';
        }
    },

    bindBtn: function(id, mode) {
        const btn = document.getElementById(id);
        if(btn) {
            btn.addEventListener('click', () => this.setMode(mode, true));
        }
    },

    setMode: function(mode, save = true) {
        // Containers ophalen
        const fileGrid = document.getElementById('fileGridContainer');
        const folderGrid = document.getElementById('folderGridContainer');
        const listHeader = document.querySelector('.list-header');

        // Lijst van alle mogelijke classes om te resetten
        const classes = ['view-list', 'view-icons-s', 'view-icons-l', 'view-grid'];

        // Helper om classes te zetten
        const updateContainer = (container) => {
            if (!container) return;
            container.classList.remove(...classes);
            
            if (mode === 'list') {
                container.classList.add('view-list');
            } else if (mode === 'view-icons-s') {
                container.classList.add('view-icons-s');
            } else if (mode === 'view-icons-l') {
                container.classList.add('view-icons-l');
            }
            // 'grid' is de default (geen class), dus daar doen we niets voor
        };

        updateContainer(fileGrid);
        updateContainer(folderGrid);

        // Lijst Header tonen/verbergen
        if (listHeader) {
            // Flex of Grid afhankelijk van CSS, maar display block/none is de trigger
            // In components.css hebben we display:grid gezet op .list-header
            // Hier toggelen we display via style attribute of class
            listHeader.style.display = (mode === 'list') ? 'grid' : 'none';
        }

        // Knoppen styling updaten (Active state)
        document.querySelectorAll('.view-toolbar .btn-icon').forEach(btn => btn.classList.remove('active'));
        
        let activeBtnId = 'btnViewGrid';
        if (mode === 'view-icons-s') activeBtnId = 'btnViewSmall';
        if (mode === 'view-icons-l') activeBtnId = 'btnViewLarge';
        if (mode === 'list') activeBtnId = 'btnViewList';

        const activeBtn = document.getElementById(activeBtnId);
        if(activeBtn) activeBtn.classList.add('active');

        // Opslaan in browser geheugen
        if (save) {
            localStorage.setItem(`fm_view_${this.context}`, mode);
        }
    }
};

// Starten zodra de pagina geladen is
document.addEventListener('DOMContentLoaded', () => {
    ViewManager.init();
});