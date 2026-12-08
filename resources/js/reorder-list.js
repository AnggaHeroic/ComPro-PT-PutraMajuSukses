/**
 * Atur urutan baris tabel admin dengan seret (pointer events: mouse, sentuh, stylus) atau tombol panah.
 * Perubahan hanya ditampung di layar; baru dikirim lewat form biasa saat admin menekan "Selesai".
 *
 * Markup: <form x-ref="form"> berisi <div x-ref="fields"> kosong, dan <tbody x-ref="body"> berisi
 * <tr data-id>. Baris ber-data-group (id kategori) hanya bisa dipindah di dalam grupnya dan
 * dikirim sebagai orders[grup][]; tanpa grup dikirim sebagai order[].
 */
export default (Alpine) => () => ({
    dirty: false,
    saving: false,
    dragRow: null,
    pointerId: null,
    lastY: 0,
    scrollTimer: null,
    snapshot: '',

    init() {
        // Cegah kehilangan urutan yang belum disimpan saat halaman ditinggalkan.
        window.addEventListener('beforeunload', (event) => {
            if (this.dirty && !this.saving) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
    },

    rows() {
        return Array.from(this.$refs.body.querySelectorAll('tr[data-id]'));
    },

    signature() {
        return this.rows().map((row) => row.dataset.id).join();
    },

    /** Mouse: dari mana saja di baris. Sentuh dan stylus: hanya dari pegangan agar halaman tetap bisa digulir. */
    down(event) {
        const row = event.target.closest('tr[data-id]');

        if (!row) return;

        const handle = event.target.closest('[data-drag-handle]');

        if (event.pointerType === 'mouse') {
            if (event.button !== 0) return;
            if (!handle && event.target.closest('a, button, input, select, textarea, label')) return;
        } else if (!handle) {
            return;
        }

        event.preventDefault();

        this.dragRow = row;
        this.pointerId = event.pointerId;
        this.lastY = event.clientY;
        this.snapshot = this.signature();

        row.classList.add('opacity-60', 'shadow-lg', 'relative', 'z-10');
        this.$refs.body.setPointerCapture?.(event.pointerId);

        clearInterval(this.scrollTimer);
        this.scrollTimer = setInterval(() => this.autoScroll(), 16);
    },

    drag(event) {
        if (!this.dragRow || event.pointerId !== this.pointerId) return;

        event.preventDefault();
        this.lastY = event.clientY;

        const target = document.elementFromPoint(event.clientX, event.clientY)?.closest('tr[data-id]');

        if (!target || target === this.dragRow || target.dataset.group !== this.dragRow.dataset.group) return;

        const rect = target.getBoundingClientRect();

        event.clientY > rect.top + rect.height / 2 ? target.after(this.dragRow) : target.before(this.dragRow);
    },

    drop(event) {
        if (!this.dragRow || (event && event.pointerId !== this.pointerId)) return;

        const row = this.dragRow;

        clearInterval(this.scrollTimer);
        this.scrollTimer = null;
        this.dragRow = null;

        row.classList.remove('opacity-60', 'shadow-lg', 'relative', 'z-10');
        this.$refs.body.releasePointerCapture?.(this.pointerId);

        if (this.snapshot !== this.signature()) this.stage();
    },

    /** Gulir otomatis saat baris diseret mendekati tepi layar (menyisakan ruang untuk header). */
    autoScroll() {
        if (!this.dragRow) return;

        const edge = 90;
        const top = 120;

        if (this.lastY < top) {
            window.scrollBy(0, -Math.ceil((top - this.lastY) / 6));
        } else if (this.lastY > window.innerHeight - edge) {
            window.scrollBy(0, Math.ceil((this.lastY - (window.innerHeight - edge)) / 4));
        }
    },

    move(event, delta) {
        const row = event.target.closest('tr[data-id]');
        const siblings = row ? this.rows().filter((item) => item.dataset.group === row.dataset.group) : [];
        const target = row && siblings[siblings.indexOf(row) + delta];

        if (!target) return;

        delta < 0 ? target.before(row) : target.after(row);
        row.scrollIntoView({ block: 'nearest', behavior: 'smooth' });

        this.stage();
    },

    /** Tandai urutan berubah dan perbarui nomor urut per grup. */
    stage() {
        this.dirty = true;

        const counters = {};

        this.rows().forEach((row) => {
            const group = row.dataset.group ?? '';
            counters[group] = (counters[group] ?? 0) + 1;

            row.querySelectorAll('[data-position]').forEach((cell) => {
                cell.textContent = counters[group];
            });
        });
    },

    save() {
        this.saving = true;
        this.$refs.fields.replaceChildren(
            ...this.rows().map((row) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = row.dataset.group ? `orders[${row.dataset.group}][]` : 'order[]';
                input.value = row.dataset.id;

                return input;
            }),
        );
        this.$refs.form.submit();
    },

    /** Tombol Selesai: konfirmasi lalu simpan; tanpa perubahan langsung keluar. */
    async finish(url) {
        if (!this.dirty) {
            window.location.href = url;

            return;
        }

        const ok = await Alpine.store('confirm').ask({
            title: 'Simpan urutan baru?',
            message: 'Urutan baru akan diterapkan ke website.',
            label: 'Ya, simpan',
            hideCancel: true,
        });

        if (ok) this.save();
    },

    /** Batal atau saklar dimatikan: tawarkan simpan atau buang bila ada perubahan. */
    async cancel(url) {
        if (!this.dirty) {
            window.location.href = url;

            return;
        }

        const choice = await Alpine.store('confirm').ask({
            title: 'Keluar dari atur urutan?',
            message: 'Urutan baru belum disimpan. Simpan atau buang perubahan ini?',
            label: 'Ya, simpan',
            secondaryLabel: 'Buang perubahan',
            hideCancel: true,
        });

        if (choice === 'secondary') {
            this.dirty = false;
            window.location.href = url;
        } else if (choice === true) {
            this.save();
        }
    },
});
