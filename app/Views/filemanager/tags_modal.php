<div class="modal-overlay" id="tagsModal">
    <div class="modal-content" style="max-width: 500px;">
        
        <div class="modal-header">
            <div class="modal-title">Labels Beheren</div>
            <button class="modal-close" onclick="closeModal('tagsModal')">&times;</button>
        </div>

        <input type="hidden" id="tagFileId">

        <p style="margin-top: 0; color: #666; font-size: 0.9rem;">Klik op een label om deze toe te wijzen:</p>
        
        <div id="tagList" style="display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 25px; min-height: 50px;">
            <p style="color:#ccc; font-style:italic;">Laden...</p>
        </div>

        <hr style="border: 0; border-top: 1px solid #eee; margin-bottom: 20px;">

        <h5 style="margin: 0 0 10px 0;">Nieuw Label Maken</h5>
        <div style="display: flex; gap: 10px;">
            <input type="color" id="newTagColor" value="#5d55fa" style="height: 40px; width: 50px; padding: 0; border: none; background: none; cursor: pointer;">
            <input type="text" id="newTagName" class="form-control" placeholder="Naam (bv. Urgent)" style="flex: 1;">
            <button class="btn btn-primary" onclick="createNewTag()">Maken</button>
        </div>

    </div>
</div>

<style>
    .tag-pill {
        padding: 5px 12px;
        border-radius: 15px;
        font-size: 0.85rem;
        cursor: pointer;
        border: 2px solid transparent;
        font-weight: 500;
        transition: all 0.2s;
        opacity: 0.6; /* Standaard is 'niet geselecteerd' iets doorzichtig */
    }
    
    .tag-pill:hover {
        transform: scale(1.05);
        opacity: 0.8;
    }

    /* Als de tag aan het bestand gekoppeld is */
    .tag-pill.active {
        opacity: 1;
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        border-color: #333; /* Of een andere highlight */
    }
    
    .tag-pill.active::after {
        content: ' ✓';
        font-weight: bold;
    }
</style>