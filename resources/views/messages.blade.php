@if ($error) <p class="msg bad" role="alert">{{ $error }}</p> @endif
@if ($notice) <p class="msg good" role="status">{{ $notice }}</p> @endif
<div class="offline" wire:offline>No internet. Your work stays on this screen. Try again when the connection is back.</div>
