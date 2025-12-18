<div class="modal-overlay" id="previewModal" style="z-index: 9999;">
    <button onclick="closeModal('previewModal')" style="position: absolute; top: 20px; right: 30px; background: none; border: none; color: white; font-size: 2.5rem; cursor: pointer; z-index: 10001;">&times;</button>

    <button id="previewNavPrev" onclick="navigatePreview('prev')" style="position: absolute; left: 20px; top: 50%; transform: translateY(-50%); background: rgba(0,0,0,0.5); border: none; color: white; font-size: 2rem; cursor: pointer; z-index: 10001; padding: 10px 15px; border-radius: 5px; display: none;">
        <i class="fa-solid fa-chevron-left"></i>
    </button>
    <button id="previewNavNext" onclick="navigatePreview('next')" style="position: absolute; right: 20px; top: 50%; transform: translateY(-50%); background: rgba(0,0,0,0.5); border: none; color: white; font-size: 2rem; cursor: pointer; z-index: 10001; padding: 10px 15px; border-radius: 5px; display: none;">
        <i class="fa-solid fa-chevron-right"></i>
    </button>
    
    <div class="modal-content" style="background: transparent; box-shadow: none; padding: 0; width: 90%; height: 90%; max-width: 1200px; display: flex; align-items: center; justify-content: center;">
        
        <div id="previewContainer" style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;">
            </div>

    </div>
    
    <div style="position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%); background: rgba(0,0,0,0.7); padding: 10px 20px; border-radius: 20px; color: white; font-weight: 500;">
        <span id="previewFilename">Bestand.jpg</span>
    </div>
</div>