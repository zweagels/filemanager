/**
 * TouchManager.js
 * Zorgt voor 'Long Press' support op touch devices om het context menu te openen.
 */

const TouchManager = {
    touchTimer: null,
    longPressDuration: 500, // ms (halve seconde)
    touchStartPos: { x: 0, y: 0 },

    init: function() {
        const container = document.getElementById('fileGridContainer');
        if (!container) return;

        container.addEventListener('touchstart', (e) => this.handleTouchStart(e), { passive: false });
        container.addEventListener('touchend', (e) => this.handleTouchEnd(e));
        container.addEventListener('touchmove', (e) => this.handleTouchMove(e));
        
        console.log("TouchManager geïnitialiseerd.");
    },

    handleTouchStart: function(e) {
        // Alleen bij 1 vinger
        if (e.touches.length !== 1) return;

        const touch = e.touches[0];
        this.touchStartPos = { x: touch.clientX, y: touch.clientY };

        // Start de timer
        this.touchTimer = setTimeout(() => {
            // Timer afgelopen? Dan is het een long press!
            this.triggerContextMenu(e.target, touch.clientX, touch.clientY);
        }, this.longPressDuration);
    },

    handleTouchMove: function(e) {
        // Als je beweegt (scrollt), is het geen long press meer
        const touch = e.touches[0];
        const moveThreshold = 10; // pixels speling

        if (Math.abs(touch.clientX - this.touchStartPos.x) > moveThreshold ||
            Math.abs(touch.clientY - this.touchStartPos.y) > moveThreshold) {
            clearTimeout(this.touchTimer);
        }
    },

    handleTouchEnd: function(e) {
        // Vinger los? Timer stoppen
        clearTimeout(this.touchTimer);
    },

    triggerContextMenu: function(target, x, y) {
        // Zoek het bestandselement
        const card = target.closest('.file-card');
        if (!card) return;

        // Simuleer een 'contextmenu' event op de positie van de vinger
        const event = new MouseEvent('contextmenu', {
            bubbles: true,
            cancelable: true,
            view: window,
            clientX: x,
            clientY: y,
            button: 2 // Rechtermuisknop code
        });
        
        // Tril-feedback (Haptic) als het apparaat het ondersteunt
        if (navigator.vibrate) navigator.vibrate(50);

        card.dispatchEvent(event);
    }
};

document.addEventListener('DOMContentLoaded', () => {
    TouchManager.init();
});