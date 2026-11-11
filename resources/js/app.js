import './bootstrap';
import Chart from 'chart.js/auto'; // Import Chart.js
window.Chart = Chart; // Make Chart.js globally accessible
Chart.defaults.font.family = "'Figtree', 'Pyidaungsu', 'Padauk', 'Myanmar Text', sans-serif"; // Myanmar text in charts
import Swal from 'sweetalert2'; // Import SweetAlert2
window.Swal = Swal; // Make SweetAlert2 globally accessible

import JsBarcode from 'jsbarcode'; // Barcode stickers
window.JsBarcode = JsBarcode;
import Sortable from 'sortablejs'; // drag and drop (Settings → Sidebar Menu)
window.Sortable = Sortable;

// Settings → Sidebar Menu editor
window.sidebarMenuEditor = function (rows) {
    return {
        rows,
        dirty: false,
        saving: false,
        init() {
            if (!window.Sortable) return;
            window.Sortable.create(this.$refs.list, {
                handle: '.drag-handle',
                draggable: '.menu-row',
                animation: 150,
                ghostClass: 'opacity-40',
                onEnd: (e) => {
                    if (e.oldDraggableIndex === e.newDraggableIndex) return;
                    // Put the DOM back as it was and let Alpine redraw from the reordered list
                    const list = e.from;
                    e.item.remove();
                    const others = [...list.querySelectorAll(':scope > .menu-row')];
                    list.insertBefore(e.item, others[e.oldDraggableIndex] || null);
                    const [moved] = this.rows.splice(e.oldDraggableIndex, 1);
                    this.rows.splice(e.newDraggableIndex, 0, moved);
                    this.dirty = true;
                },
            });
        },
        move(i, step) {
            const j = i + step;
            if (j < 0 || j >= this.rows.length) return;
            const [moved] = this.rows.splice(i, 1);
            this.rows.splice(j, 0, moved);
            this.dirty = true;
        },
        save() {
            this.saving = true;
            this.$wire.save(this.rows.map(r => ({ key: r.key, visible: r.visible })))
                .finally(() => { this.saving = false; });
        },
    };
};

// Material ripple on contained buttons
document.addEventListener('pointerdown', (e) => {
    const btn = e.target.closest('button.bg-indigo-600, a.bg-indigo-600, button.bg-red-600, a.bg-red-600, button.bg-green-600, a.bg-green-600');
    if (!btn || btn.disabled) return;
    btn.classList.add('ripple-host');
    const r = btn.getBoundingClientRect();
    const size = Math.max(r.width, r.height);
    const dot = document.createElement('span');
    dot.className = 'ripple';
    dot.style.width = dot.style.height = size + 'px';
    dot.style.left = (e.clientX - r.left - size / 2) + 'px';
    dot.style.top = (e.clientY - r.top - size / 2) + 'px';
    btn.appendChild(dot);
    setTimeout(() => dot.remove(), 600);
});
