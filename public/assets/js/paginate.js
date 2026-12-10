/**
 * RepairTrack Lightweight Table Pagination
 * Automatically paginates any table with `data-paginate="10"` (default 10 rows/page).
 * Supports both regular tables and grouped tables (with `.rt-group-row` dividers)
 * and respects external filtering via `data-filtered-out="1"`.
 */
(function () {
    function initPagination(table) {
        const savedSize = window.RTSettings ? parseInt(window.RTSettings.get().pageSize || '8', 10) : 8;
        const defaultSize = savedSize || parseInt(table.dataset.paginate || '8', 10);
        const tbody = table.querySelector('tbody');
        if (!tbody) return;

        let pageSize = defaultSize;
        let currentPage = 1;

        window.addEventListener('rt:settings-changed', e => {
            if (e.detail && e.detail.pageSize) {
                pageSize = parseInt(e.detail.pageSize, 10) || defaultSize;
                currentPage = 1;
                render();
            }
        });

        // Create pagination bar container right after the table wrapper
        const wrap = table.closest('.rt-table-wrap') || table.parentElement;
        const bar = document.createElement('div');
        bar.className = 'rt-pagination-bar';
        wrap.insertAdjacentElement('afterend', bar);

        function getEligibleRows() {
            return Array.from(tbody.querySelectorAll('tr')).filter(tr => {
                if (tr.classList.contains('rt-group-row')) return false;
                if (tr.classList.contains('rt-empty-row')) return false;
                return tr.dataset.filteredOut !== '1';
            });
        }

        function render() {
            const rows = getEligibleRows();
            const total = rows.length;
            const totalPages = Math.max(1, Math.ceil(total / pageSize));
            if (currentPage > totalPages) currentPage = totalPages;
            if (currentPage < 1) currentPage = 1;

            const startIdx = (currentPage - 1) * pageSize;
            const endIdx = startIdx + pageSize;

            // Hide all non-group data rows first, then show current page slice
            const allDataRows = Array.from(tbody.querySelectorAll('tr:not(.rt-group-row):not(.rt-empty-row)'));
            allDataRows.forEach(tr => { tr.style.display = 'none'; });

            const visibleGroups = new Set();
            rows.slice(startIdx, endIdx).forEach(tr => {
                tr.style.display = '';
                if (tr.dataset.status) {
                    visibleGroups.add(tr.dataset.status);
                }
            });

            // Sync group divider rows (for Status Board grouped table)
            tbody.querySelectorAll('tr.rt-group-row').forEach(grp => {
                grp.style.display = visibleGroups.has(grp.dataset.statusGroup) ? '' : 'none';
            });

            // Hide bar if empty
            if (total === 0) {
                bar.style.display = 'none';
                return;
            }
            bar.style.display = 'flex';

            const showFrom = startIdx + 1;
            const showTo = Math.min(endIdx, total);

            // Build clean controls
            let buttonsHtml = '';
            buttonsHtml += `<button type="button" class="rt-page-btn" data-page="${currentPage - 1}" ${currentPage === 1 ? 'disabled' : ''}>Prev</button>`;

            const maxButtons = 5;
            let pStart = Math.max(1, currentPage - 2);
            let pEnd = Math.min(totalPages, pStart + maxButtons - 1);
            if (pEnd - pStart < maxButtons - 1) {
                pStart = Math.max(1, pEnd - maxButtons + 1);
            }
            for (let p = pStart; p <= pEnd; p++) {
                buttonsHtml += `<button type="button" class="rt-page-btn ${p === currentPage ? 'active' : ''}" data-page="${p}">${p}</button>`;
            }

            buttonsHtml += `<button type="button" class="rt-page-btn" data-page="${currentPage + 1}" ${currentPage === totalPages ? 'disabled' : ''}>Next</button>`;

            bar.innerHTML = `
                <div class="d-flex align-items-center gap-2">
                    <span>Showing <strong>${showFrom}–${showTo}</strong> of <strong>${total}</strong></span>
                    <select class="form-select form-select-sm rt-page-size" style="width:auto;padding-top:0.2rem;padding-bottom:0.2rem;font-size:0.78rem;">
                        <option value="10" ${pageSize === 10 ? 'selected' : ''}>10 / page</option>
                        <option value="25" ${pageSize === 25 ? 'selected' : ''}>25 / page</option>
                        <option value="50" ${pageSize === 50 ? 'selected' : ''}>50 / page</option>
                    </select>
                </div>
                <div class="rt-page-controls">${buttonsHtml}</div>
            `;

            bar.querySelectorAll('.rt-page-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    const target = parseInt(btn.dataset.page, 10);
                    if (!isNaN(target)) {
                        currentPage = target;
                        render();
                    }
                });
            });

            const sizeSel = bar.querySelector('.rt-page-size');
            if (sizeSel) {
                sizeSel.addEventListener('change', () => {
                    pageSize = parseInt(sizeSel.value, 10) || defaultSize;
                    currentPage = 1;
                    render();
                });
            }
        }

        // Expose hook for external search/filter scripts
        table._rtRepaginate = function (resetToFirst = true) {
            if (resetToFirst) currentPage = 1;
            render();
        };

        render();
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('table[data-paginate]').forEach(initPagination);
    });
})();
