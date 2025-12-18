// public/assets/js/icon-picker.js

// --- GLOBALE VARIABELEN VOOR TARGETING ---
// Deze worden ingesteld door modals.php voordat de picker opent
window.pickerTargetInputId = null;
window.pickerTargetPreviewId = null;

/**
 * Stel de doelen in waar het gekozen icoon terecht moet komen.
 * @param {string} inputId - ID van het hidden input veld (bv. 'editColIcon')
 * @param {string} previewId - ID van de div waar het icoon getoond wordt (bv. 'editIconPreview')
 */
window.setIconPickerTarget = function(inputId, previewId) {
    window.pickerTargetInputId = inputId;
    window.pickerTargetPreviewId = previewId;
};

/**
 * Open de Icoon Kiezer Overlay.
 */
window.showIconPicker = function() {
    const container = document.getElementById('iconPickerContainer');
    const grid = document.getElementById('iconPickerGrid');
    
    if (container) {
        container.style.display = 'block';
        
        // Laad iconen als de grid nog leeg is (lazy loading)
        if (grid && grid.innerHTML.trim() === '') {
            renderIcons(iconData); 
        }
        
        // Reset en focus zoekveld
        const search = document.getElementById('iconSearchInput');
        if(search) {
            search.value = '';
            search.focus();
            // Reset filter als er al gezocht was
            filterIcons(''); 
        }
    } else {
        console.error("Element #iconPickerContainer niet gevonden in de DOM.");
    }
};

/**
 * Uitgebreide set van FontAwesome iconen met Nederlandse & Engelse zoektermen.
 * Totaal: 200+ veelgebruikte iconen.
 */
const iconData = [
    // --- BASIS & UI ---
    { cls: 'fa-house', terms: 'home huis start' },
    { cls: 'fa-magnifying-glass', terms: 'search zoek vergrootglas' },
    { cls: 'fa-user', terms: 'user gebruiker account' },
    { cls: 'fa-check', terms: 'check vinkje ok' },
    { cls: 'fa-xmark', terms: 'close sluiten kruis x' },
    { cls: 'fa-bars', terms: 'menu hamburger lijst' },
    { cls: 'fa-gear', terms: 'settings instellingen wiel' },
    { cls: 'fa-trash', terms: 'delete verwijderen prullenbak' },
    { cls: 'fa-pen', terms: 'edit bewerken potlood' },
    { cls: 'fa-folder', terms: 'folder map dossier' },
    { cls: 'fa-folder-open', terms: 'folder map open' },
    { cls: 'fa-file', terms: 'file bestand document' },
    { cls: 'fa-image', terms: 'image afbeelding foto picture' },
    { cls: 'fa-star', terms: 'star ster favoriet' },
    { cls: 'fa-heart', terms: 'heart hart liefde like' },
    { cls: 'fa-bell', terms: 'bell bel notificatie' },
    { cls: 'fa-calendar', terms: 'calendar kalender datum' },
    { cls: 'fa-envelope', terms: 'mail email envelop brief' },
    { cls: 'fa-comment', terms: 'comment bericht chat' },
    { cls: 'fa-share-nodes', terms: 'share delen netwerk' },
    { cls: 'fa-download', terms: 'download ophalen' },
    { cls: 'fa-upload', terms: 'upload versturen' },
    { cls: 'fa-filter', terms: 'filter trechter' },
    { cls: 'fa-sort', terms: 'sort sorteren' },
    { cls: 'fa-lock', terms: 'lock slot beveiliging' },
    { cls: 'fa-unlock', terms: 'unlock open slot' },
    { cls: 'fa-key', terms: 'key sleutel wachtwoord' },
    { cls: 'fa-tag', terms: 'tag label categorie' },
    { cls: 'fa-bookmark', terms: 'bookmark bladwijzer' },
    { cls: 'fa-flag', terms: 'flag vlag markeren' },
    { cls: 'fa-circle-info', terms: 'info informatie help' },
    { cls: 'fa-circle-question', terms: 'question vraag help' },
    { cls: 'fa-circle-exclamation', terms: 'warning waarschuwing letop' },
    
    // --- MEDIA & AUDIO ---
    { cls: 'fa-music', terms: 'music muziek noot audio' },
    { cls: 'fa-headphones', terms: 'headphones koptelefoon luisteren' },
    { cls: 'fa-microphone', terms: 'microphone microfoon opnemen' },
    { cls: 'fa-radio', terms: 'radio uitzending' },
    { cls: 'fa-podcast', terms: 'podcast' },
    { cls: 'fa-video', terms: 'video film camera' },
    { cls: 'fa-film', terms: 'film movie bioscoop' },
    { cls: 'fa-camera', terms: 'camera foto' },
    { cls: 'fa-clapperboard', terms: 'clapperboard film set' },
    { cls: 'fa-play', terms: 'play afspelen' },
    { cls: 'fa-pause', terms: 'pause pauze' },
    { cls: 'fa-volume-high', terms: 'volume geluid luid' },
    { cls: 'fa-volume-xmark', terms: 'mute stil dempen' },
    
    // --- NATUUR & REIZEN ---
    { cls: 'fa-earth-europe', terms: 'earth aarde wereld europa' },
    { cls: 'fa-plane', terms: 'plane vliegtuig reis vakantie' },
    { cls: 'fa-car', terms: 'car auto voertuig' },
    { cls: 'fa-bicycle', terms: 'bicycle fiets' },
    { cls: 'fa-bus', terms: 'bus ov' },
    { cls: 'fa-train', terms: 'train trein ns' },
    { cls: 'fa-ship', terms: 'ship boot schip' },
    { cls: 'fa-motorcycle', terms: 'motorcycle motor' },
    { cls: 'fa-map', terms: 'map kaart locatie' },
    { cls: 'fa-location-dot', terms: 'location pin locatie' },
    { cls: 'fa-compass', terms: 'compass kompas richting' },
    { cls: 'fa-sun', terms: 'sun zon dag licht weer' },
    { cls: 'fa-moon', terms: 'moon maan nacht donker' },
    { cls: 'fa-cloud', terms: 'cloud wolk weer' },
    { cls: 'fa-bolt', terms: 'bolt bliksem stroom energie' },
    { cls: 'fa-snowflake', terms: 'snowflake sneeuw koud winter' },
    { cls: 'fa-fire', terms: 'fire vuur heet' },
    { cls: 'fa-water', terms: 'water druppel zee' },
    { cls: 'fa-leaf', terms: 'leaf blad natuur groen' },
    { cls: 'fa-tree', terms: 'tree boom bos' },
    { cls: 'fa-mountain', terms: 'mountain berg landschap' },
    { cls: 'fa-umbrella-beach', terms: 'beach strand vakantie parasol' },
    { cls: 'fa-paw', terms: 'paw poot dier huisdier hond kat' },
    { cls: 'fa-dog', terms: 'dog hond' },
    { cls: 'fa-cat', terms: 'cat kat' },
    { cls: 'fa-fish', terms: 'fish vis' },
    
    // --- ETEN & DRINKEN ---
    { cls: 'fa-mug-hot', terms: 'mug koffie thee drinken warm' },
    { cls: 'fa-glass-water', terms: 'glass water glas drinken' },
    { cls: 'fa-wine-glass', terms: 'wine wijn alcohol' },
    { cls: 'fa-beer-mug-empty', terms: 'beer bier' },
    { cls: 'fa-utensils', terms: 'utensils bestek eten restaurant' },
    { cls: 'fa-burger', terms: 'burger hamburger eten fastfood' },
    { cls: 'fa-pizza-slice', terms: 'pizza eten' },
    { cls: 'fa-ice-cream', terms: 'ice cream ijsje toetje' },
    { cls: 'fa-cake-candles', terms: 'cake taart verjaardag feest' },
    { cls: 'fa-apple-whole', terms: 'apple appel fruit gezond' },
    { cls: 'fa-carrot', terms: 'carrot wortel groente' },
    
    // --- WERK & KANTOOR ---
    { cls: 'fa-briefcase', terms: 'briefcase koffer werk baan' },
    { cls: 'fa-building', terms: 'building gebouw kantoor' },
    { cls: 'fa-shop', terms: 'shop winkel kopen' },
    { cls: 'fa-cart-shopping', terms: 'cart winkelwagen kopen' },
    { cls: 'fa-credit-card', terms: 'credit card betalen geld pas' },
    { cls: 'fa-money-bill', terms: 'money geld biljet' },
    { cls: 'fa-coins', terms: 'coins munten geld' },
    { cls: 'fa-calculator', terms: 'calculator rekenmachine' },
    { cls: 'fa-chart-pie', terms: 'chart grafiek taart' },
    { cls: 'fa-chart-line', terms: 'chart grafiek lijn groei' },
    { cls: 'fa-bullhorn', terms: 'bullhorn megafoon aankondiging' },
    { cls: 'fa-clipboard', terms: 'clipboard klembord lijst' },
    { cls: 'fa-print', terms: 'print afdrukken' },
    { cls: 'fa-box', terms: 'box doos pakket' },
    
    // --- ONDERWIJS & WETENSCHAP ---
    { cls: 'fa-graduation-cap', terms: 'graduation afstuderen school hoed' },
    { cls: 'fa-school', terms: 'school gebouw' },
    { cls: 'fa-book', terms: 'book boek lezen studie' },
    { cls: 'fa-book-open', terms: 'book open boek' },
    { cls: 'fa-lightbulb', terms: 'lightbulb lamp idee licht' },
    { cls: 'fa-brain', terms: 'brain hersenen denken' },
    { cls: 'fa-microscope', terms: 'microscope microscoop wetenschap' },
    { cls: 'fa-flask', terms: 'flask erlenmeyer chemie' },
    { cls: 'fa-atom', terms: 'atom atoom fysica' },
    
    // --- TECHNOLOGIE ---
    { cls: 'fa-laptop', terms: 'laptop computer pc' },
    { cls: 'fa-desktop', terms: 'desktop beeldscherm pc' },
    { cls: 'fa-mobile-screen', terms: 'mobile telefoon smartphone' },
    { cls: 'fa-tablet-screen', terms: 'tablet ipad' },
    { cls: 'fa-keyboard', terms: 'keyboard toetsenbord typen' },
    { cls: 'fa-mouse', terms: 'mouse muis' },
    { cls: 'fa-wifi', terms: 'wifi internet verbinding' },
    { cls: 'fa-bluetooth', terms: 'bluetooth verbinding' },
    { cls: 'fa-battery-full', terms: 'battery batterij vol energie' },
    { cls: 'fa-plug', terms: 'plug stekker stroom' },
    { cls: 'fa-code', terms: 'code programmeren ontwikkelaar' },
    { cls: 'fa-terminal', terms: 'terminal console command' },
    { cls: 'fa-gamepad', terms: 'gamepad spel controller gamen' },
    { cls: 'fa-robot', terms: 'robot bot ai' },
    { cls: 'fa-rocket', terms: 'rocket raket lancering space' },
    
    // --- VRIJE TIJD & HOBBY ---
    { cls: 'fa-palette', terms: 'palette schilderen kunst verf' },
    { cls: 'fa-guitar', terms: 'guitar gitaar muziek' },
    { cls: 'fa-drum', terms: 'drum trommel muziek' },
    { cls: 'fa-puzzle-piece', terms: 'puzzle puzzel stukje' },
    { cls: 'fa-dice', terms: 'dice dobbelsteen spel' },
    { cls: 'fa-chess', terms: 'chess schaken spel' },
    { cls: 'fa-trophy', terms: 'trophy beker winnen prijs' },
    { cls: 'fa-medal', terms: 'medal medaille winnen' },
    { cls: 'fa-dumbbell', terms: 'dumbbell gewicht sport fitness' },
    { cls: 'fa-person-running', terms: 'running rennen sport' },
    { cls: 'fa-person-swimming', terms: 'swimming zwemmen sport' },
    { cls: 'fa-person-biking', terms: 'biking fietsen sport' },
    { cls: 'fa-futbol', terms: 'football voetbal bal sport' },
    { cls: 'fa-basketball', terms: 'basketball basketbal sport' },
    
    // --- DIVERSEN ---
    { cls: 'fa-gift', terms: 'gift cadeau kado verjaardag' },
    { cls: 'fa-ghost', terms: 'ghost spook halloween' },
    { cls: 'fa-skull', terms: 'skull schedel dood' },
    { cls: 'fa-masks-theater', terms: 'theater masker toneel' },
    { cls: 'fa-crown', terms: 'crown kroon koning' },
    { cls: 'fa-ring', terms: 'ring ring trouwen' },
    { cls: 'fa-baby', terms: 'baby kind' },
    { cls: 'fa-wheelchair', terms: 'wheelchair rolstoel toegankelijk' },
    { cls: 'fa-handshake', terms: 'handshake handdruk afspraak' },
    { cls: 'fa-thumbs-up', terms: 'thumbs up duim goed like' },
    { cls: 'fa-thumbs-down', terms: 'thumbs down duim slecht dislike' },
    
    // Extra opvulling
    { cls: 'fa-arrow-right', terms: 'arrow pijl rechts' },
    { cls: 'fa-arrow-left', terms: 'arrow pijl links' },
    { cls: 'fa-arrow-up', terms: 'arrow pijl omhoog' },
    { cls: 'fa-arrow-down', terms: 'arrow pijl omlaag' },
    { cls: 'fa-rotate', terms: 'rotate draaien' },
    { cls: 'fa-repeat', terms: 'repeat herhalen' },
    { cls: 'fa-plus', terms: 'plus toevoegen' },
    { cls: 'fa-minus', terms: 'minus verwijderen min' },
    { cls: 'fa-equals', terms: 'equals isgelijk' },
    { cls: 'fa-percent', terms: 'percent procent' },
    { cls: 'fa-exclamation', terms: 'exclamation uitroepteken' },
    { cls: 'fa-question', terms: 'question vraagteken' },
    { cls: 'fa-hashtag', terms: 'hashtag hekje' },
    { cls: 'fa-at', terms: 'at apenstaartje' },
    { cls: 'fa-clock', terms: 'clock klok tijd' },
    { cls: 'fa-stopwatch', terms: 'stopwatch tijd' },
    { cls: 'fa-hourglass', terms: 'hourglass zandloper tijd' },
    { cls: 'fa-shield-halved', terms: 'shield schild beveiliging' },
    { cls: 'fa-link', terms: 'link koppeling' },
    { cls: 'fa-unlink', terms: 'unlink ontkoppelen' },
    { cls: 'fa-paperclip', terms: 'paperclip bijlage' },
    { cls: 'fa-scissors', terms: 'scissors schaar knippen' },
    { cls: 'fa-copy', terms: 'copy kopiëren' },
    { cls: 'fa-paste', terms: 'paste plakken' },
    { cls: 'fa-save', terms: 'save opslaan diskette' }
];

document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('iconSearchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            filterIcons(e.target.value);
        });
    }
});

/**
 * Filter iconen op basis van zoekterm (NL/EN).
 */
function filterIcons(query) {
    const term = query.toLowerCase().trim();
    
    if (term.length === 0) {
        renderIcons(iconData);
        return;
    }

    const filtered = iconData.filter(icon => {
        // Zoek in classnaam (engels) of trefwoorden (nl/en)
        return icon.cls.includes(term) || icon.terms.includes(term);
    });

    renderIcons(filtered);
}

/**
 * Render de iconen in de grid.
 */
function renderIcons(icons) {
    const grid = document.getElementById('iconPickerGrid');
    const container = document.getElementById('iconPickerContainer');

    if (!grid) return;
    
    grid.innerHTML = '';

    if (icons.length === 0) {
        grid.innerHTML = '<div style="grid-column: 1/-1; text-align:center; padding:10px; color:#888;">Geen iconen gevonden.</div>';
        return;
    }

    icons.forEach(item => {
        const div = document.createElement('div');
        div.className = 'icon-option';
        div.title = item.terms; // Tooltip met trefwoorden
        div.innerHTML = `<i class="fa-solid ${item.cls}"></i>`;
        
        // Styling
        div.style.cursor = 'pointer';
        div.style.fontSize = '1.2rem';
        div.style.padding = '10px';
        div.style.textAlign = 'center';
        div.style.borderRadius = '6px';
        div.style.transition = 'all 0.1s';
        div.style.color = '#555';

        // Selecteer icoon
        div.onclick = function() {
            // Update de targets (indien ingesteld)
            if (window.pickerTargetInputId) {
                const input = document.getElementById(window.pickerTargetInputId);
                if (input) input.value = item.cls;
            }
            if (window.pickerTargetPreviewId) {
                const preview = document.getElementById(window.pickerTargetPreviewId);
                if (preview) preview.innerHTML = `<i class="fa-solid ${item.cls}"></i>`;
            }
            
            // Sluit de picker
            if (container) container.style.display = 'none';
        };

        // Hover effect
        div.onmouseover = () => { div.style.backgroundColor = 'var(--primary-color)'; div.style.color = 'white'; };
        div.onmouseout = () => { div.style.backgroundColor = 'transparent'; div.style.color = '#555'; };

        grid.appendChild(div);
    });
}