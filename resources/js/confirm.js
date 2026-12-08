/** Dialog konfirmasi global (components/ui/confirm-dialog). */
export default function setupConfirm(Alpine) {
    /**
     * Dialog konfirmasi admin. Dipakai otomatis untuk semua form non-GET di admin
     * (lihat listener di bawah) dan bisa dipanggil langsung:
     *   const ok = await Alpine.store('confirm').ask({ title, message, label, tone });
     */
    Alpine.store('confirm', {
        open: false,
        title: '',
        message: '',
        label: 'Ya, lanjutkan',
        tone: 'primary', // primary | danger
        secondaryLabel: '', // bila diisi, muncul tombol tambahan yang menghasilkan 'secondary'
        hideCancel: false, // sembunyikan tombol Batal; dialog tetap bisa ditutup (Esc, klik di luar, tombol silang)
        step: '', // penanda langkah pada konfirmasi bertahap, mis. 'Langkah 1 dari 2'
        caution: '', // peringatan singkat yang ditampilkan dalam kotak "Perhatian"
        resolver: null,

        ask({ title, message, label, tone, secondaryLabel, hideCancel, step, caution } = {}) {
            this.resolver?.(false);
            this.title = title ?? 'Simpan perubahan?';
            this.message = message ?? 'Perubahan akan langsung diterapkan ke website.';
            this.label = label ?? 'Ya, lanjutkan';
            this.tone = tone ?? 'primary';
            this.secondaryLabel = secondaryLabel ?? '';
            this.hideCancel = hideCancel ?? false;
            this.step = step ?? '';
            this.caution = caution ?? '';
            this.open = true;

            return new Promise((resolve) => {
                this.resolver = resolve;
            });
        },

        answer(value) {
            this.open = false;
            this.resolver?.(value);
            this.resolver = null;
        },
    });

    /**
     * Setiap form non-GET di halaman admin (<body data-admin-confirm>) meminta
     * konfirmasi dulu. Atur teks lewat data-confirm-title / -message / -label,
     * atau lewati dengan data-no-confirm (mis. tombol keluar).
     */
    document.addEventListener(
        'submit',
        async (event) => {
            const form = event.target;

            if (
                !document.body.hasAttribute('data-admin-confirm') ||
                !(form instanceof HTMLFormElement) ||
                'noConfirm' in form.dataset ||
                form.dataset.confirmed === '1'
            ) {
                return;
            }

            const method = (form.querySelector('input[name="_method"]')?.value || form.method).toUpperCase();

            if (method === 'GET') return;

            event.preventDefault();
            event.stopImmediatePropagation();

            const submitter = event.submitter;
            const isDelete = method === 'DELETE';

            const ok = await Alpine.store('confirm').ask({
                title: form.dataset.confirmTitle ?? (isDelete ? 'Hapus data?' : 'Simpan perubahan?'),
                message:
                    form.dataset.confirmMessage ??
                    (isDelete
                        ? 'Data akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.'
                        : 'Perubahan akan langsung diterapkan ke website.'),
                label: form.dataset.confirmLabel ?? (isDelete ? 'Ya, hapus' : 'Ya, simpan'),
                tone: isDelete ? 'danger' : 'primary',
                step: form.dataset.confirmSecondTitle ? 'Konfirmasi 1 dari 2' : '',
                caution: form.dataset.confirmCaution ?? '',
            });

            // Aksi besar (data-confirm-second-title) memerlukan konfirmasi kedua sebelum dikirim.
            const second = ok && form.dataset.confirmSecondTitle
                ? (await new Promise((resolve) => setTimeout(resolve, 200)),
                  await Alpine.store('confirm').ask({
                      title: form.dataset.confirmSecondTitle,
                      message: form.dataset.confirmSecondMessage,
                      label: form.dataset.confirmSecondLabel ?? 'Ya, lanjutkan',
                      tone: form.dataset.confirmSecondTone ?? 'danger',
                      step: 'Konfirmasi 2 dari 2',
                  }))
                : ok;

            if (!second) {
                // Unggahan otomatis (mis. ganti foto) dibatalkan: kosongkan pilihan file.
                form.querySelectorAll('input[type="file"][data-reset-on-cancel]').forEach((input) => {
                    input.value = '';
                });

                return;
            }

            form.dataset.confirmed = '1';

            try {
                form.requestSubmit(submitter ?? undefined);
            } catch {
                form.submit();
            } finally {
                delete form.dataset.confirmed;
            }
        },
        true,
    );
}
