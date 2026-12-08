/** Urutan foto galeri: geser lewat tombol atau seret, lalu disimpan lewat form. */
export default (initialIds, urls) => ({
    ids: [...initialIds],
    original: [...initialIds],
    dragging: null,

    get dirty() {
        return this.ids.join() !== this.original.join();
    },

    move(id, delta) {
        const from = this.ids.indexOf(id);
        const to = from + delta;
        if (to < 0 || to >= this.ids.length) return;
        this.ids.splice(to, 0, this.ids.splice(from, 1)[0]);
    },

    openPhoto(id) {
        this.$dispatch('documentation-open', {
            index: this.ids.indexOf(id),
            images: this.ids.map((i) => urls[i]),
        });
    },

    dropOn(target) {
        if (this.dragging === null || this.dragging === target) return;
        this.ids.splice(this.ids.indexOf(target), 0, this.ids.splice(this.ids.indexOf(this.dragging), 1)[0]);
        this.dragging = null;
    },
});
