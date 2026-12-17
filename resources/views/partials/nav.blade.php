@php
    $fromProjects = request()->routeIs('projects.*')
        || (request()->routeIs('cards.show') && request()->query('from') === 'projects');
    $fromBugs = request()->routeIs('cards.*') && ! $fromProjects;
@endphp
<nav class="border-t border-line bg-panel/60" aria-label="Primary navigation">
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <div class="flex flex-wrap items-center gap-x-1 gap-y-0 sm:gap-x-2">
            <a
                href="{{ route('cards.index', absolute: false) }}"
                @if ($fromBugs) aria-current="page" @endif
                class="-mb-px shrink-0 border-b-2 px-2 py-3 text-sm font-medium whitespace-nowrap transition sm:px-3 {{ $fromBugs ? 'border-ink text-ink' : 'border-transparent text-muted hover:text-ink' }}"
            >
                Bug List
            </a>
            <a
                href="{{ route('projects.index', absolute: false) }}"
                @if ($fromProjects) aria-current="page" @endif
                class="-mb-px shrink-0 border-b-2 px-2 py-3 text-sm font-medium whitespace-nowrap transition sm:px-3 {{ $fromProjects ? 'border-ink text-ink' : 'border-transparent text-muted hover:text-ink' }}"
            >
                Project List
            </a>
            <a
                href="{{ route('documents.index', absolute: false) }}"
                @if (request()->routeIs('documents.*')) aria-current="page" @endif
                class="-mb-px shrink-0 border-b-2 px-2 py-3 text-sm font-medium whitespace-nowrap transition sm:px-3 {{ request()->routeIs('documents.*') ? 'border-ink text-ink' : 'border-transparent text-muted hover:text-ink' }}"
            >
                Documents
            </a>
            <a
                href="{{ route('qa-pilot.index', absolute: false) }}"
                @if (request()->routeIs('qa-pilot.*')) aria-current="page" @endif
                class="-mb-px shrink-0 border-b-2 px-2 py-3 text-sm font-medium whitespace-nowrap transition sm:px-3 {{ request()->routeIs('qa-pilot.*') ? 'border-ink text-ink' : 'border-transparent text-muted hover:text-ink' }}"
            >
                QA System Pilot
            </a>
            <a
                href="{{ route('diagnostics.index', absolute: false) }}"
                @if (request()->routeIs('diagnostics.*')) aria-current="page" @endif
                class="-mb-px shrink-0 border-b-2 px-2 py-3 text-sm font-medium whitespace-nowrap transition sm:px-3 {{ request()->routeIs('diagnostics.*') ? 'border-ink text-ink' : 'border-transparent text-muted hover:text-ink' }}"
            >
                Error Diagnostics
            </a>
            <a
                href="{{ route('triages.index', absolute: false) }}"
                @if (request()->routeIs('triages.*')) aria-current="page" @endif
                class="-mb-px shrink-0 border-b-2 px-2 py-3 text-sm font-medium whitespace-nowrap transition sm:px-3 {{ request()->routeIs('triages.*') ? 'border-ink text-ink' : 'border-transparent text-muted hover:text-ink' }}"
            >
                Saved Triages
            </a>
            <a
                href="{{ route('bug-reports.index', absolute: false) }}"
                @if (request()->routeIs('bug-reports.*')) aria-current="page" @endif
                class="-mb-px shrink-0 border-b-2 px-2 py-3 text-sm font-medium whitespace-nowrap transition sm:px-3 {{ request()->routeIs('bug-reports.*') ? 'border-ink text-ink' : 'border-transparent text-muted hover:text-ink' }}"
            >
                Bug Reports
            </a>
            @if (\App\Support\DeskActor::canManageUsers())
                <a
                    href="{{ route('admin.users.index', absolute: false) }}"
                    @if (request()->routeIs('admin.users.*')) aria-current="page" @endif
                    class="-mb-px shrink-0 border-b-2 px-2 py-3 text-sm font-medium whitespace-nowrap transition sm:px-3 {{ request()->routeIs('admin.users.*') ? 'border-ink text-ink' : 'border-transparent text-muted hover:text-ink' }}"
                >
                    Admin
                </a>
            @endif
        </div>
    </div>
</nav>
