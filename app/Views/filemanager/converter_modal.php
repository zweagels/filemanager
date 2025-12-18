<?php
// app/Views/filemanager/converter_modal.php
?>

<div class="modal-overlay" id="converterModal" style="z-index: 10020; display: none;">
    <div class="modal-content" style="max-width: 600px; max-height: 90vh; display: flex; flex-direction: column; padding: 0;">
        
        <div class="modal-header" style="padding: 15px 20px; border-bottom: 1px solid var(--border-color);">
            <div class="modal-title" id="converterTitle">Converteren</div>
            <button class="modal-close" onclick="closeModal('converterModal')">&times;</button>
        </div>

        <div style="padding: 20px; overflow-y: auto; flex: 1;">
            
            <div id="convStepOptions">
                <input type="hidden" id="convAction"> 
                
                <div style="background: #f0f4ff; padding: 10px 15px; border-radius: 6px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; border: 1px solid #d0d7de;">
                    <div style="font-size: 1.2rem; color: var(--primary-color);">
                        <i class="fa-solid fa-file-circle-check"></i>
                    </div>
                    <div style="flex: 1; overflow: hidden;">
                        <div class="text-muted small" style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Geselecteerd</div>
                        <div id="convItemName" style="font-weight: 600; color: var(--text-main); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">...</div>
                    </div>
                </div>

                <div id="convImageOptions" style="display:none;">
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 15px;">
                        
                        <div>
                            <div class="form-group">
                                <label class="small font-bold">Doelformaat</label>
                                <select id="convFormat" class="form-control">
                                    <option value="jpg">JPG</option>
                                    <option value="png">PNG</option>
                                    <option value="webp">WEBP</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <div class="d-flex justify-between">
                                    <label class="small font-bold">Kwaliteit</label>
                                    <span id="convQualityVal" class="small text-primary font-bold">90%</span>
                                </div>
                                <input type="range" id="convQuality" class="form-control" min="10" max="100" value="90" style="padding:0; height: 5px;" 
                                       oninput="document.getElementById('convQualityVal').innerText = this.value + '%'">
                            </div>
                        </div>

                        <div>
                            <div class="form-group">
                                <label class="small font-bold">Roteren</label>
                                <div class="d-flex gap-5">
                                    <input type="hidden" id="convRotate" value="0">
                                    <button class="btn btn-secondary flex-1" onclick="setRotation(-90)" id="btnRotMin90" title="-90°" style="padding: 5px;"><i class="fa-solid fa-rotate-left"></i></button>
                                    <button class="btn btn-secondary flex-1 active" onclick="setRotation(0)" id="btnRot0" title="0°" style="padding: 5px;">0°</button>
                                    <button class="btn btn-secondary flex-1" onclick="setRotation(90)" id="btnRot90" title="+90°" style="padding: 5px;"><i class="fa-solid fa-rotate-right"></i></button>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="small font-bold">Resize Breedte (px)</label>
                                <input type="number" id="convResize" class="form-control" placeholder="Origineel">
                            </div>
                        </div>
                    </div>

                    <div class="checkbox-group mb-15">
                        <input type="checkbox" id="convGreyscale">
                        <label for="convGreyscale" class="small">Zwart-wit filter toepassen</label>
                    </div>
                </div>

                <div id="convZipOptions" style="display:none;">
                    <div class="form-group">
                        <label>Naam van archief</label>
                        <div class="d-flex align-center gap-5">
                            <input type="text" id="convZipName" class="form-control" value="archief">
                            <span class="text-muted">.zip</span>
                        </div>
                    </div>
                </div>

                <hr style="border:0; border-top:1px solid #eee; margin: 15px 0;">

                <div class="form-group">
                    <label class="small font-bold">Actie na conversie</label>
                    <select id="convReplace" class="form-control" onchange="toggleReplaceWarning()">
                        <option value="false">Behoud origineel (Kopie maken)</option>
                        <option value="true">Vervang origineel (Oude naar prullenbak)</option>
                    </select>
                    <div id="convReplaceWarning" style="display:none; background: #fff4e5; color: #b95000; padding: 8px; border-radius: 4px; font-size: 0.8rem; margin-top: 5px; border: 1px solid #ffcc80;">
                        <i class="fa-solid fa-triangle-exclamation"></i> Let op: Het origineel wordt verplaatst naar de prullenbak.
                    </div>
                </div>

                <div class="mt-20 d-flex gap-10 justify-end">
                    <button class="btn btn-secondary" onclick="closeModal('converterModal')">Annuleren</button>
                    <button class="btn btn-primary" onclick="startConverter()">
                        <i class="fa-solid fa-play"></i> Starten
                    </button>
                </div>
            </div>

            <div id="convStepProgress" style="display:none; text-align: center; padding: 20px;">
                
                <div class="mb-20">
                    <h3 id="convProgressTitle" class="m-0 mb-5">Bezig met verwerken...</h3>
                    <p class="text-muted small" id="convProgressText">Even geduld a.u.b.</p>
                </div>

                <div style="background:#eee; height:15px; border-radius:10px; overflow:hidden; margin-bottom:20px; position:relative;">
                    <div id="convProgressBar" style="background:var(--primary-color); width:0%; height:100%; transition:width 0.3s;"></div>
                </div>

                <div id="convLog" style="text-align: left; background: #2d3436; color: #dfe6e9; border-radius: 6px; height: 120px; overflow-y: auto; padding: 10px; font-family: monospace; font-size: 0.8rem;">
                    <div style="color: #636e72;">> Klaar voor start...</div>
                </div>

                <div class="mt-20" id="convCloseBtn" style="display:none;">
                    <button class="btn btn-primary w-100" onclick="finishConverter()">Klaar & Sluiten</button>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    function setRotation(deg) {
        document.getElementById('convRotate').value = deg;
        ['btnRotMin90', 'btnRot0', 'btnRot90'].forEach(id => {
            const btn = document.getElementById(id);
            if(btn) {
                btn.classList.remove('btn-primary', 'active');
                btn.classList.add('btn-secondary');
            }
        });
        let activeId = 'btnRot0';
        if (deg === -90) activeId = 'btnRotMin90';
        if (deg === 90) activeId = 'btnRot90';
        const activeBtn = document.getElementById(activeId);
        if(activeBtn) {
            activeBtn.classList.remove('btn-secondary');
            activeBtn.classList.add('btn-primary', 'active');
        }
    }

    function toggleReplaceWarning() {
        const val = document.getElementById('convReplace').value;
        const warning = document.getElementById('convReplaceWarning');
        if(warning) warning.style.display = (val === 'true') ? 'block' : 'none';
    }
</script>