// Slide-in menu and phone-friendly tables. Styles: public/css/mobile.css
(function () {
    'use strict';

    function initSidebar() {
        const sidebar = document.getElementById('appSidebar');
        const toggle = document.getElementById('sidebarToggle');
        const backdrop = document.getElementById('sidebarBackdrop');
        if (!sidebar || !toggle || !backdrop) return;

        function setOpen(open) {
            document.body.classList.toggle('sidebar-open', open);
            toggle.setAttribute('aria-expanded', String(open));
        }
        function close() {
            if (!document.body.classList.contains('sidebar-open')) return;
            setOpen(false);
            toggle.focus();
        }

        toggle.addEventListener('click', () => setOpen(!document.body.classList.contains('sidebar-open')));
        backdrop.addEventListener('click', close);
        document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
        // Back to desktop width: drop the open state so the page can scroll again
        window.matchMedia('(min-width: 992px)').addEventListener('change', e => { if (e.matches) setOpen(false); });
    }

    // Copy each column heading onto its cells, so the CSS can show rows as cards on phones
    function labelRows(table, labels) {
        table.querySelectorAll(':scope > tbody > tr').forEach(row => {
            Array.from(row.children).forEach((cell, i) => {
                if (cell.colSpan > 1 || !labels[i] || cell.dataset.label) return;
                cell.dataset.label = labels[i];
            });
        });
    }

    function initTables() {
        document.querySelectorAll('main table').forEach(table => {
            const headRows = table.querySelectorAll(':scope > thead > tr');
            if (headRows.length !== 1 || table.classList.contains('no-stack')) return;

            const heads = Array.from(headRows[0].children);
            if (heads.some(th => th.colSpan > 1)) return;

            heads.forEach(th => {
                if (th.querySelector('input[type="checkbox"]')) {
                    th.classList.add('select-all-cell');
                    table.classList.add('has-select-all');
                }
            });

            const labels = heads.map(th => th.classList.contains('select-all-cell') ? 'Select' : th.textContent.replace(/\s+/g, ' ').trim());
            table.classList.add('stack-table');
            labelRows(table, labels);

            // Rows added later by a page script get labels too
            Array.from(table.tBodies).forEach(body =>
                new MutationObserver(() => labelRows(table, labels)).observe(body, { childList: true }));
        });
    }

    // For pages that replace their tables without reloading
    window.novaInitTables = initTables;

    document.addEventListener('DOMContentLoaded', () => { initSidebar(); initTables(); });
})();
