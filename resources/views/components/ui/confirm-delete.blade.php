{{-- Props: action (URL DELETE), title dan message (isi dialog konfirmasi). Dialognya x-ui.confirm-dialog di layout. --}}
@props(['action', 'title', 'message'])

<form method="POST" action="{{ $action }}" data-confirm-title="{{ $title }}" data-confirm-message="{!! e($message, false) !!}" data-confirm-label="Ya, hapus">
    @csrf
    @method('DELETE')
    <x-ui.button variant="danger" size="xs">Hapus</x-ui.button>
</form>
