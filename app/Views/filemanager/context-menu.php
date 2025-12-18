<div id="contextMenu" class="context-menu">
    <ul class="context-menu-list">
        
        <li class="menu-item general-item" id="ctx-new-folder" onclick="contextAction('newFolder')">
            <i class="fa-solid fa-folder-plus"></i> Nieuwe Map
        </li>
        <li class="menu-item general-item" id="ctx-upload" onclick="contextAction('upload')">
            <i class="fa-solid fa-cloud-arrow-up"></i> Uploaden
        </li>
        <li class="menu-item general-item" id="ctx-paste" onclick="contextAction('paste')">
            <i class="fa-solid fa-paste"></i> Plakken
        </li>
        
        <li class="menu-item collection-general-item" id="ctx-link" onclick="contextAction('linkFiles')">
            <i class="fa-solid fa-link"></i> Bestanden Koppelen
        </li>

        <div class="menu-divider general-divider"></div>

        <li class="menu-item common-item" onclick="contextAction('open')">
            <i class="fa-solid fa-folder-open"></i> Openen
        </li>
        
        <li class="menu-item file-only-item" id="ctx-download" onclick="contextAction('download')">
            <i class="fa-solid fa-download"></i> Downloaden
        </li>
        <li class="menu-item file-only-item" id="ctx-favorite" onclick="contextAction('favorite')">
            <i class="fa-regular fa-star"></i> Favoriet
        </li>

        <li class="menu-item convert-item" id="ctx-convert" onclick="contextAction('convert')">
            <i class="fa-solid fa-wand-magic-sparkles"></i> Converteren
        </li>
        <li class="menu-item compress-item" id="ctx-compress" onclick="contextAction('compress')">
            <i class="fa-solid fa-file-zipper"></i> Toevoegen aan Zip
        </li>
        
        <li class="menu-item folder-only-item" id="ctx-request" onclick="contextAction('request')">
            <i class="fa-solid fa-envelope"></i> Bestandsaanvraag
        </li>
        <li class="menu-item folder-only-item" id="ctx-pin" onclick="contextAction('pin')">
            <i class="fa-solid fa-thumbtack"></i> Vastmaken
        </li>
        
        <li class="menu-item album-only-item" id="ctx-set-cover" onclick="contextAction('setCover')">
            <i class="fa-solid fa-image"></i> Cover Instellen
        </li>
        <li class="menu-item album-or-category-item" id="ctx-tags" onclick="contextAction('tags')">
            <i class="fa-solid fa-tags"></i> Tags
        </li>
        
        <li class="menu-item common-item" id="ctx-share" onclick="contextAction('share')">
            <i class="fa-solid fa-share-alt"></i> Delen
        </li>
        
        <div class="menu-divider common-divider"></div>
        
        <li class="menu-item common-item" id="ctx-rename" onclick="contextAction('rename')">
            <i class="fa-solid fa-i-cursor"></i> Hernoemen
        </li>
        
        <li class="menu-item folder-only-item" id="ctx-empty" onclick="contextAction('empty')">
            <i class="fa-solid fa-dumpster-fire"></i> Map Leegmaken
        </li>

        <div class="menu-divider common-divider"></div>

        <li class="menu-item menu-item-danger common-item" id="ctx-delete" onclick="contextAction('delete')">
            <i class="fa-solid fa-trash-alt"></i> Verwijderen
        </li>
    </ul>
</div>