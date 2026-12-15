@if (session('status') || $errors->any())
    <div
        id="desk-flash"
        class="border px-4 py-3 text-sm {{ $errors->any() ? 'border-warn/40 bg-warn/10 text-warn' : 'border-line bg-panel text-ink' }}"
        role="{{ $errors->any() ? 'alert' : 'status' }}"
    >
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
                @if (session('status'))
                    <p>{{ session('status') }}</p>
                @endif

                @if ($errors->any())
                    <p class="{{ session('status') ? 'mt-2' : '' }} font-medium">Please fix the following:</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <button
                type="button"
                class="shrink-0 border border-current/20 px-2 py-0.5 text-xs opacity-80 transition hover:opacity-100"
                data-dismiss-flash
                aria-label="Dismiss message"
            >
                Dismiss
            </button>
        </div>
    </div>
    <script>
        (() => {
            const root = document.getElementById('desk-flash');
            if (!root) return;
            root.querySelector('[data-dismiss-flash]')?.addEventListener('click', () => root.remove());
        })();
    </script>
@endif
