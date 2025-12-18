<div class="modal-overlay" id="deleteModal" style="z-index: 10000;">
    <div class="modal-content" style="max-width: 400px; text-align: center;">
        
        <div style="font-size: 3rem; color: var(--danger-color); margin-bottom: 15px;">
            <i class="fa-solid fa-trash-can"></i>
        </div>
        
        <h3 style="margin: 0 0 10px 0;">Weet je het zeker?</h3>
        
        <p id="deleteModalText" style="color: #666; margin-bottom: 25px;">
            Wil je dit item verplaatsen naar de prullenbak?
        </p>

        <div style="display: flex; gap: 10px; justify-content: center;">
            <button class="btn" style="background: #eee; color: #333;" onclick="closeModal('deleteModal')">
                Annuleren
            </button>
            <button class="btn btn-danger" id="confirmDeleteBtn">
                Verwijderen
            </button>
        </div>

    </div>
</div>