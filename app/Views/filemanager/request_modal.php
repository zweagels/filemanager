<div class="modal-overlay" id="requestModal">
    <div class="modal-content">
        <div class="modal-header">
            <div class="modal-title">Bestandsaanvraag Maken</div>
            <button class="modal-close" onclick="closeModal('requestModal')">&times;</button>
        </div>
        
        <div id="reqStepForm">
            <p style="color: #666; font-size: 0.95rem; line-height: 1.5; margin-bottom: 20px;">
                Genereer een publieke link waarmee anderen bestanden direct naar de map 
                <strong id="reqFolderName" style="color:var(--text-main);">...</strong> kunnen uploaden.
            </p>

            <form id="createRequestForm" onsubmit="handleRequestSubmit(event)">
                <input type="hidden" name="folder_id" id="reqFolderId">
                
                <div class="form-group">
                    <label>Titel van de aanvraag (optioneel)</label>
                    <input type="text" name="title" class="form-control" placeholder="bv. Documenten Belastingaangifte">
                </div>

                <div class="form-group">
                    <label>Verloopdatum (optioneel)</label>
                    <input type="date" name="expires" class="form-control">
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;">Link Genereren</button>
            </form>
        </div>

        <div id="reqStepResult" style="display: none; text-align: center;">
            <div style="font-size: 3rem; color: var(--success-color); margin-bottom: 10px;">
                <i class="fa-solid fa-check-circle"></i>
            </div>
            <h3>Link Aangemaakt!</h3>
            <p style="color:#666;">Deel deze link met anderen:</p>
            
            <div style="display: flex; gap: 10px; margin-top: 15px;">
                <input type="text" id="reqGeneratedLink" class="form-control" readonly style="text-align: center; font-weight: bold; color: var(--primary-color);">
                <button class="btn btn-primary" onclick="copyRequestLink()">
                    <i class="fa-regular fa-copy"></i>
                </button>
            </div>
            
            <button class="btn" style="margin-top: 20px; background: #eee;" onclick="closeModal('requestModal')">Sluiten</button>
        </div>

    </div>
</div>