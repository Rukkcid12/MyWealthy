(function () {
    'use strict';

    const labels = {
        eq: 'Sama dengan', neq: 'Tidak sama dengan', lt: 'Kurang dari',
        gt: 'Lebih dari', lte: 'Kurang dari atau sama', gte: 'Lebih dari atau sama',
        starts: 'Berawal dengan', contains: 'Berisi', not_contains: 'Tidak berisi',
        blank: 'Kosong', not_blank: 'Tidak kosong',
    };

    window.gridFilter = function (element) {
        let columns = [];
        let initial = { mode: 'all', filters: [] };
        try {
            columns = JSON.parse(element.dataset.gridColumns || '[]');
            const parsed = JSON.parse(element.dataset.gridState || '{}');
            if (Array.isArray(parsed.filters)) initial = parsed;
        } catch (_) { /* Abaikan query string yang tidak valid. */ }

        return {
            columns,
            applied: initial,
            draft: [],
            mode: initial.mode === 'any' ? 'any' : 'all',
            field: columns[0]?.key || '',
            operator: 'contains',
            value: '',
            modalOpen: false,
            showColumnFilters: initial.filters.length > 0,
            get activeCount() { return this.applied.filters.length; },
            get selectedColumn() { return this.columns.find(column => column.key === this.field) || this.columns[0]; },
            get operators() {
                const type = this.selectedColumn?.type || 'text';
                const common = ['eq', 'neq', 'blank', 'not_blank'];
                return (type === 'text'
                    ? [...common, 'starts', 'contains', 'not_contains']
                    : [...common, 'lt', 'gt', 'lte', 'gte'])
                    .map(key => ({ key, label: labels[key] }));
            },
            get needsValue() { return !['blank', 'not_blank'].includes(this.operator); },
            columnLabel(key) { return this.columns.find(column => column.key === key)?.label || key; },
            operatorLabel(key) { return labels[key] || key; },
            changeField() {
                this.operator = this.selectedColumn?.type === 'text' ? 'contains' : 'eq';
                this.value = '';
            },
            open(field = '') {
                this.draft = this.applied.filters.map(item => ({ ...item }));
                this.mode = this.applied.mode === 'any' ? 'any' : 'all';
                if (field && this.columns.some(column => column.key === field)) this.field = field;
                this.changeField();
                this.modalOpen = true;
            },
            add() {
                const value = String(this.value ?? '').trim();
                if (!this.field || (this.needsValue && !value) || this.draft.length >= 8) return;
                this.draft.push({ field: this.field, operator: this.operator, value });
                this.value = '';
            },
            apply() {
                this.applied = { mode: this.mode, filters: this.draft.map(item => ({ ...item })) };
                this.$refs.gridFilters.value = JSON.stringify(this.applied);
                this.$refs.gridForm.requestSubmit();
            },
            clear() {
                this.draft = [];
                this.mode = 'all';
                this.apply();
            },
        };
    };
})();
