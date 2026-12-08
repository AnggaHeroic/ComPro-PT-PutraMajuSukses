{{-- Props: tidak ada. Penanda urutan belum disimpan; dipakai di dalam x-data="reorderList". --}}
<div class="flex items-center gap-2 text-sm" role="status" aria-live="polite">
    <span x-show="dirty && ! saving" x-cloak class="font-medium text-amber-700">Urutan belum disimpan</span>
    <span x-show="saving" x-cloak class="text-gray-500">Menyimpan...</span>
</div>
