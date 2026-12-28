document.querySelectorAll('.admin-workspace :is(.admin-table-region, .table-responsive) > table, .client-portal .table-responsive > table').forEach(table => {
    const headers = table.tHead?.rows[0]?.cells;
    if (!headers?.length) return;

    // Preserve the table semantics when the rows are displayed as grid cards.
    table.setAttribute('role', 'table');
    table.tHead.setAttribute('role', 'rowgroup');
    table.tHead.rows[0].setAttribute('role', 'row');
    for (const header of headers) {
        header.setAttribute('role', 'columnheader');
    }

    for (const body of table.tBodies) {
        body.setAttribute('role', 'rowgroup');
        for (const row of body.rows) {
            row.setAttribute('role', 'row');
            for (const cell of row.cells) {
                cell.setAttribute('role', cell.tagName === 'TH' ? 'rowheader' : 'cell');
                if (cell.colSpan > 1) continue;

                const header = headers[cell.cellIndex];
                if (!header) continue;

                const label = document.createElement('span');
                label.className = 'admin-record-label';
                label.setAttribute('aria-hidden', 'true');
                label.textContent = header.textContent.trim();
                cell.prepend(label);

                if (cell.querySelector('.btn, .admin-cell-actions')) {
                    cell.classList.add('admin-record-actions');
                }
            }
        }
    }

    table.classList.add('admin-records-table');
});
