// public/assets/js/preview.js

const PreviewManager = {
    currentIndex: -1,
    fileList: [], // Lijst van ID's die nu op het scherm staan

    // Wordt aangeroepen als je dubbelklikt of 'Openen' kiest
    open: function(id, name, mime) {
        // 1. Bouw de lijst op basis van wat er nu in de grid staat
        this.buildFileList();
        
        // 2. Zoek de index van het aangeklikte bestand
        // We converteren ID's naar strings voor veilige vergelijking
        this.currentIndex = this.fileList.findIndex(item => String(item.id) === String(id));
        
        if (this.currentIndex === -1) {
            // Fallback: Als niet in lijst, voeg toe als enkel item
            this.fileList = [{ id: id, name: name, mime: mime }];
            this.currentIndex = 0;
        }

        // 3. Open de modal
        this.show(this.fileList[this.currentIndex]);
        
        const modal = document.getElementById('previewModal');
        if(modal) modal.style.display = 'block'; 
    },

    // Toon specifiek item
    show: function(item) {
        const img = document.getElementById('previewImage');
        const fallback = document.getElementById('previewFallback');
        const title = document.getElementById('previewTitle');
        const dlBtn = document.getElementById('previewDownloadLink');
        const filename = document.getElementById('previewFilename');
        const icon = document.getElementById('previewIcon');
        
        // Update UI Text
        if(title) title.innerText = `${item.name} (${this.currentIndex + 1}/${this.fileList.length})`;
        if(dlBtn) dlBtn.href = `${APP_URL}/file/download?id=${item.id}`;
        if(filename) filename.innerText = item.name;

        // Is het een afbeelding?
        if (item.mime && item.mime.startsWith('image/')) {
            if(img) {
                img.style.display = 'block';
                // Timestamp toevoegen tegen caching bij rotatie
                img.src = `${APP_URL}/file/download?id=${item.id}&preview=1&t=${new Date().getTime()}`;
            }
            if(fallback) fallback.style.display = 'none';
        } else {
            // Geen afbeelding -> Fallback view
            if(img) img.style.display = 'none';
            if(fallback) fallback.style.display = 'block';
            if(icon) {
                // Simpele icon logic
                icon.className = 'fa-solid fa-file';
                if(item.mime.includes('pdf')) icon.className = 'fa-solid fa-file-pdf';
                if(item.mime.includes('zip')) icon.className = 'fa-solid fa-file-zipper';
            }
        }
    },

    // Volgende / Vorige
    change: function(direction) {
        if (this.fileList.length === 0) return;

        this.currentIndex += direction;

        // Loop rond (Carousel effect)
        if (this.currentIndex >= this.fileList.length) {
            this.currentIndex = 0;
        } else if (this.currentIndex < 0) {
            this.currentIndex = this.fileList.length - 1;
        }

        this.show(this.fileList[this.currentIndex]);
    },

    // Scan de pagina voor bestanden om de 'playlist' te maken
    buildFileList: function() {
        this.fileList = [];
        // We selecteren alleen items van type 'file'
        const cards = document.querySelectorAll('.file-card[data-type="file"]');
        
        cards.forEach(card => {
            this.fileList.push({
                id: card.dataset.id,
                name: card.dataset.name,
                mime: card.dataset.mime || '' 
            });
        });
    }
};

// Global Exposure voor onclick events
window.PreviewManager = PreviewManager;

// Keyboard support (Pijltjestoetsen)
document.addEventListener('keydown', function(e) {
    const modal = document.getElementById('previewModal');
    if (modal && modal.style.display === 'block') {
        if (e.key === 'ArrowRight') PreviewManager.change(1);
        if (e.key === 'ArrowLeft') PreviewManager.change(-1);
        if (e.key === 'Escape') closeModal('previewModal');
    }
});