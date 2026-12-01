@if (session('status'))
    <div class="v-note-emerald mb-5" role="status">
        {{ session('status') }}
    </div>
@endif
@if (session('error'))
    <div class="v-note-rose mb-5" role="alert">
        {{ session('error') }}
    </div>
@endif
