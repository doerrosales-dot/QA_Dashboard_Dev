@extends('layouts.ledger')

@section('title', 'Documents')

@section('content')
    <header class="border-b border-line">
        <div class="mx-auto flex max-w-6xl flex-col gap-5 px-4 py-5 sm:px-6 md:flex-row md:items-end md:justify-between">
            <div class="flex max-w-xl items-start gap-4">
                <a href="{{ route('cards.index', absolute: false) }}" class="shrink-0" aria-label="QA Dashboard home">
                    <img
                        src="{{ asset('images/bug-ledger-mark.svg') }}"
                        alt=""
                        width="56"
                        height="56"
                        class="h-14 w-14"
                    >
                </a>
                <div>
                    <p class="text-xs font-medium uppercase tracking-[0.18em] text-muted">QA desk</p>
                    <a href="{{ route('cards.index', absolute: false) }}" class="mt-1 block font-serif text-4xl leading-none tracking-tight text-ink">QA Dashboard</a>
                    <p class="mt-3 text-sm leading-6 text-muted">
                        QA test plans, specifications, and reference documents.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <p class="text-sm text-muted">
                    {{ $documents->count() }} {{ $documents->count() === 1 ? 'document' : 'documents' }}
                </p>
                <form method="POST" action="{{ route('logout', absolute: false) }}">
                    @csrf
                    <button
                        type="submit"
                        class="border border-line bg-panel px-3 py-1.5 text-sm text-muted transition hover:border-ink/30 hover:text-ink"
                    >
                        Sign out
                    </button>
                </form>
            </div>
        </div>
        @include('partials.nav')
    </header>

    <main class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-6 sm:px-6">
        @if (session('status'))
            <div class="border border-line bg-panel px-4 py-3 text-sm text-ink" role="status">
                {{ session('status') }}
            </div>
        @endif

        <section class="border border-line bg-panel px-4 py-5 sm:px-6" aria-labelledby="upload-heading">
            <div class="flex flex-col gap-1">
                <p class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Library</p>
                <h1 id="upload-heading" class="font-serif text-2xl text-ink">Upload documents</h1>
                <p class="text-sm text-muted">PDF, Word (DOC/DOCX), Markdown, text, RTF, ODT, CSV, Excel, or PowerPoint up to 20 MB each. Select up to 20 files at once.</p>
            </div>

            <form
                method="POST"
                action="{{ route('documents.store', absolute: false) }}"
                enctype="multipart/form-data"
                class="mt-5 grid gap-4 md:grid-cols-2 md:items-start"
            >
                @csrf

                <div class="flex flex-col gap-1">
                    <label for="doc-title" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Title (optional)</label>
                    <input
                        id="doc-title"
                        name="title"
                        type="text"
                        value="{{ old('title') }}"
                        maxlength="200"
                        placeholder="Defaults to file name"
                        class="w-full border border-line bg-paper px-3 py-2 text-sm text-ink placeholder:text-muted focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink disabled:opacity-50"
                    >
                    <p id="doc-title-hint" class="text-xs text-muted">Used only when one file is selected.</p>
                    @error('title')
                        <p class="text-xs text-warn">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-1">
                    <label for="doc-files" class="text-xs font-medium uppercase tracking-[0.16em] text-muted">Document files</label>
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <input
                            id="doc-files"
                            name="documents[]"
                            type="file"
                            multiple
                            required
                            accept=".pdf,.doc,.docx,.txt,.md,.rtf,.odt,.csv,.xls,.xlsx,.ppt,.pptx"
                            class="min-w-0 w-full flex-1 border border-line bg-paper px-3 py-1.5 text-sm text-ink file:mr-3 file:border-0 file:bg-ink file:px-3 file:py-1 file:text-xs file:font-medium file:text-paper hover:file:opacity-90"
                        >
                        <button
                            type="submit"
                            class="shrink-0 border border-ink bg-ink px-4 py-2 text-sm font-medium text-paper transition hover:opacity-90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                        >
                            Upload
                        </button>
                    </div>
                    <p id="doc-files-summary" class="text-xs text-muted" aria-live="polite">No files selected.</p>
                    @error('documents')
                        <p class="text-xs text-warn">{{ $message }}</p>
                    @enderror
                    @error('documents.*')
                        <p class="text-xs text-warn">{{ $message }}</p>
                    @enderror
                </div>
            </form>
        </section>

        <section class="flex flex-col gap-3" aria-labelledby="documents-list-heading">
            <div class="flex items-center justify-between">
                <h2 id="documents-list-heading" class="text-sm text-muted">
                    Uploaded documents ({{ $documents->count() }})
                </h2>
            </div>

            <ul class="divide-y divide-line border border-line bg-panel">
                @forelse ($documents as $document)
                    <li class="flex flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-block border border-line bg-paper px-2 py-0.5 text-xs font-medium uppercase tracking-[0.14em] text-muted">
                                    {{ strtoupper($document->extension) }}
                                </span>
                                <span class="text-xs text-muted">{{ $document->humanSize() }}</span>
                                <span class="text-xs text-muted">·</span>
                                <span class="text-xs text-muted">{{ \App\Support\ChinaTime::format($document->created_at) }}</span>
                            </div>

                            <button
                                type="button"
                                data-open-reader="{{ $document->id }}"
                                class="mt-2 block text-left font-serif text-xl text-ink underline-offset-4 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink"
                            >
                                {{ $document->title }}
                            </button>
                            <p class="mt-1 truncate text-xs text-muted">{{ $document->original_name }}</p>
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            <button
                                type="button"
                                data-open-reader="{{ $document->id }}"
                                class="border border-ink bg-ink px-3 py-1.5 text-sm font-medium text-paper transition hover:opacity-90"
                            >
                                Read
                            </button>
                            <a
                                href="{{ route('documents.download', ['document' => $document], false) }}"
                                class="border border-line bg-paper px-3 py-1.5 text-sm text-ink transition hover:border-ink/40"
                            >
                                Download
                            </a>
                            <form
                                method="POST"
                                action="{{ route('documents.destroy', ['document' => $document], false) }}"
                                onsubmit="return confirm('Remove this document?')"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="border border-line bg-panel px-3 py-1.5 text-sm text-muted transition hover:border-warn hover:text-warn"
                                >
                                    Delete
                                </button>
                            </form>
                        </div>
                    </li>
                @empty
                    <li class="flex flex-col items-start gap-2 px-5 py-12">
                        <p class="font-serif text-2xl text-ink">No documents uploaded yet</p>
                        <p class="max-w-md text-sm leading-6 text-muted">Upload a PDF, Word file, or text document above to start building your reading shelf.</p>
                    </li>
                @endforelse
            </ul>
        </section>
    </main>

    {{-- Digital Book / Reading App Modal --}}
    <div
        id="book-reader-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-black/70 p-2 backdrop-blur-xs sm:p-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="reader-title"
    >
        <div
            id="reader-shell"
            class="flex h-[calc(100dvh-1rem)] w-[calc(100vw-1rem)] max-w-none flex-col overflow-hidden rounded-sm border border-[#cbbfae] bg-[#fbf8f3] text-[#221e1a] shadow-[0_30px_90px_rgba(0,0,0,0.45)] transition-colors sm:h-[calc(100dvh-3rem)] sm:w-[calc(100vw-3rem)] 2xl:w-[min(1600px,calc(100vw-4rem))]"
        >
            {{-- Reader Toolbar --}}
            <div
                id="reader-toolbar"
                class="flex flex-wrap items-center justify-between gap-3 border-b border-black/10 px-4 py-3 sm:px-6"
            >
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <span
                            id="reader-ext"
                            class="border border-current/20 px-1.5 py-0.5 text-[11px] font-medium uppercase tracking-[0.16em] opacity-70"
                        ></span>
                        <span id="reader-meta" class="truncate text-xs opacity-70"></span>
                    </div>
                    <h2 id="reader-title" class="mt-0.5 truncate font-serif text-xl leading-snug"></h2>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div id="reader-text-controls" class="flex items-center gap-1.5">
                        <button
                            type="button"
                            id="reader-font-dec"
                            class="border border-current/20 px-2 py-1 text-xs font-medium hover:bg-black/5"
                            aria-label="Decrease font size"
                            title="Smaller text"
                        >A-</button>
                        <button
                            type="button"
                            id="reader-font-inc"
                            class="border border-current/20 px-2 py-1 text-xs font-medium hover:bg-black/5"
                            aria-label="Increase font size"
                            title="Larger text"
                        >A+</button>

                        <div class="mx-1 h-4 w-px bg-current/15"></div>

                        <button
                            type="button"
                            data-reader-theme="paper"
                            class="border border-current/20 px-2 py-1 text-xs hover:bg-black/5"
                        >Paper</button>
                        <button
                            type="button"
                            data-reader-theme="sepia"
                            class="border border-current/20 px-2 py-1 text-xs hover:bg-black/5"
                        >Sepia</button>
                        <button
                            type="button"
                            data-reader-theme="night"
                            class="border border-current/20 px-2 py-1 text-xs hover:bg-black/5"
                        >Night</button>
                    </div>

                    <a
                        id="reader-download"
                        href="#"
                        class="border border-current/25 px-3 py-1 text-xs font-medium hover:bg-black/5"
                    >Download</a>

                    <button
                        type="button"
                        id="reader-close"
                        class="border border-current/25 px-3 py-1 text-xs font-medium hover:bg-black/5"
                    >Close</button>
                </div>
            </div>

            {{-- Reading Progress Bar --}}
            <div id="reader-progress-track" class="h-0.5 w-full bg-black/10">
                <div id="reader-progress-bar" class="h-full w-0 bg-[#9a3412] transition-all duration-150"></div>
            </div>

            {{-- Book Body --}}
            <div id="reader-scroll" class="relative flex-1 overflow-y-auto">
                {{-- PDF Frame --}}
                <iframe
                    id="reader-pdf-frame"
                    title="PDF document reader"
                    class="hidden h-full w-full border-0 bg-[#2a2622]"
                ></iframe>

                {{-- Book Page View (Word / Text / Markdown) --}}
                <article
                    id="reader-book-page"
                    class="mx-auto hidden max-w-3xl px-6 py-10 font-serif leading-relaxed sm:px-12 sm:py-14"
                    style="font-size: 18px;"
                >
                    <header class="mb-8 border-b border-current/15 pb-6 text-center">
                        <p id="reader-book-kicker" class="font-sans text-[11px] font-medium uppercase tracking-[0.22em] opacity-60"></p>
                        <h3 id="reader-book-heading" class="mt-2 font-serif text-3xl leading-tight"></h3>
                    </header>
                    <div id="reader-book-content" class="space-y-5"></div>
                </article>

                {{-- Fallback for binary files without inline text --}}
                <div
                    id="reader-fallback"
                    class="mx-auto hidden max-w-md flex-col items-center justify-center px-6 py-20 text-center"
                >
                    <p class="font-serif text-2xl">Preview unavailable for this file type</p>
                    <p class="mt-3 font-sans text-sm leading-6 opacity-75">
                        This format cannot be rendered directly in the book reader. Download the file to open it in its native application.
                    </p>
                    <a
                        id="reader-fallback-download"
                        href="#"
                        class="mt-6 inline-block border border-current px-4 py-2 font-sans text-sm font-medium hover:bg-black/5"
                    >Download file</a>
                </div>
            </div>

            {{-- Footer Status --}}
            <div class="flex items-center justify-between border-t border-black/10 px-4 py-2 font-sans text-xs opacity-70 sm:px-6">
                <span id="reader-footer-left">Digital Reader</span>
                <span id="reader-footer-right">Press Esc to close</span>
            </div>
        </div>
    </div>

    @php
        $readerPayload = $documents->map(fn ($doc) => [
            'id' => $doc->id,
            'title' => $doc->title,
            'original_name' => $doc->original_name,
            'extension' => strtoupper($doc->extension),
            'size' => $doc->humanSize(),
            'uploaded_at' => \App\Support\ChinaTime::format($doc->created_at),
            'is_pdf' => $doc->isPdf(),
            'file_url' => route('documents.file', ['document' => $doc], false),
            'download_url' => route('documents.download', ['document' => $doc], false),
            'text' => $doc->extracted_text,
        ])->keyBy('id');
    @endphp

    <script id="documents-reader-data" type="application/json">@json($readerPayload)</script>

    <script>
        (() => {
            const dataEl = document.getElementById('documents-reader-data');
            const docs = dataEl ? JSON.parse(dataEl.textContent || '{}') : {};

            const modal = document.getElementById('book-reader-modal');
            const shell = document.getElementById('reader-shell');
            const titleEl = document.getElementById('reader-title');
            const extEl = document.getElementById('reader-ext');
            const metaEl = document.getElementById('reader-meta');
            const downloadEl = document.getElementById('reader-download');
            const closeBtn = document.getElementById('reader-close');
            const textControls = document.getElementById('reader-text-controls');
            const progressTrack = document.getElementById('reader-progress-track');
            const progressBar = document.getElementById('reader-progress-bar');
            const scrollEl = document.getElementById('reader-scroll');
            const pdfFrame = document.getElementById('reader-pdf-frame');
            const bookPage = document.getElementById('reader-book-page');
            const bookKicker = document.getElementById('reader-book-kicker');
            const bookHeading = document.getElementById('reader-book-heading');
            const bookContent = document.getElementById('reader-book-content');
            const fallbackEl = document.getElementById('reader-fallback');
            const fallbackDownload = document.getElementById('reader-fallback-download');
            const footerLeft = document.getElementById('reader-footer-left');

            let fontSize = 18;

            const themes = {
                paper: { bg: '#fbf8f3', text: '#221e1a', border: '#cbbfae' },
                sepia: { bg: '#f4ecd8', text: '#3b2f23', border: '#d8c9a8' },
                night: { bg: '#191715', text: '#e9e2d6', border: '#3c352e' },
            };

            function applyTheme(name) {
                const t = themes[name] || themes.paper;
                shell.style.backgroundColor = t.bg;
                shell.style.color = t.text;
                shell.style.borderColor = t.border;
            }

            function updateProgress() {
                const maxScroll = scrollEl.scrollHeight - scrollEl.clientHeight;
                if (maxScroll <= 0) {
                    progressBar.style.width = '100%';
                    return;
                }
                const pct = Math.min(100, Math.max(0, (scrollEl.scrollTop / maxScroll) * 100));
                progressBar.style.width = pct.toFixed(1) + '%';
            }

            function openReader(id) {
                const doc = docs[String(id)];
                if (!doc) return;

                titleEl.textContent = doc.title;
                extEl.textContent = doc.extension;
                metaEl.textContent = `${doc.size} · ${doc.uploaded_at || ''}`;
                downloadEl.href = doc.download_url;
                fallbackDownload.href = doc.download_url;

                pdfFrame.classList.add('hidden');
                pdfFrame.src = 'about:blank';
                bookPage.classList.add('hidden');
                fallbackEl.classList.add('hidden');
                fallbackEl.classList.remove('flex');
                bookContent.textContent = '';
                scrollEl.scrollTop = 0;

                if (doc.is_pdf) {
                    textControls.classList.add('hidden');
                    progressTrack.classList.add('hidden');
                    pdfFrame.src = doc.file_url;
                    pdfFrame.classList.remove('hidden');
                    footerLeft.textContent = 'PDF Reader';
                } else if (doc.text && doc.text.trim() !== '') {
                    textControls.classList.remove('hidden');
                    progressTrack.classList.remove('hidden');
                    bookKicker.textContent = `${doc.extension} · ${doc.original_name}`;
                    bookHeading.textContent = doc.title;

                    const paragraphs = doc.text.split(/\n{2,}/);
                    paragraphs.forEach((para) => {
                        const p = document.createElement('p');
                        p.className = 'whitespace-pre-line';
                        p.textContent = para.trim();
                        bookContent.appendChild(p);
                    });

                    bookPage.style.fontSize = fontSize + 'px';
                    bookPage.classList.remove('hidden');
                    footerLeft.textContent = `${paragraphs.length} ${paragraphs.length === 1 ? 'section' : 'sections'}`;
                    requestAnimationFrame(updateProgress);
                } else {
                    textControls.classList.add('hidden');
                    progressTrack.classList.add('hidden');
                    fallbackEl.classList.remove('hidden');
                    fallbackEl.classList.add('flex');
                    footerLeft.textContent = doc.original_name;
                }

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.style.overflow = 'hidden';
                closeBtn.focus();
            }

            function closeReader() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                pdfFrame.src = 'about:blank';
                document.body.style.overflow = '';
            }

            document.querySelectorAll('[data-open-reader]').forEach((btn) => {
                btn.addEventListener('click', () => openReader(btn.getAttribute('data-open-reader')));
            });

            closeBtn.addEventListener('click', closeReader);

            modal.addEventListener('click', (event) => {
                if (event.target === modal) {
                    closeReader();
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                    closeReader();
                }
            });

            document.getElementById('reader-font-dec').addEventListener('click', () => {
                fontSize = Math.max(14, fontSize - 2);
                bookPage.style.fontSize = fontSize + 'px';
                updateProgress();
            });

            document.getElementById('reader-font-inc').addEventListener('click', () => {
                fontSize = Math.min(28, fontSize + 2);
                bookPage.style.fontSize = fontSize + 'px';
                updateProgress();
            });

            document.querySelectorAll('[data-reader-theme]').forEach((btn) => {
                btn.addEventListener('click', () => applyTheme(btn.getAttribute('data-reader-theme')));
            });

            scrollEl.addEventListener('scroll', updateProgress);
        })();

        (() => {
            const fileInput = document.getElementById('doc-files');
            const summary = document.getElementById('doc-files-summary');
            const titleInput = document.getElementById('doc-title');
            const titleHint = document.getElementById('doc-title-hint');

            if (!fileInput) return;

            fileInput.addEventListener('change', () => {
                const count = fileInput.files.length;
                const multiple = count > 1;

                if (count === 0) {
                    summary.textContent = 'No files selected.';
                } else if (count === 1) {
                    summary.textContent = `1 file selected: ${fileInput.files[0].name}`;
                } else {
                    summary.textContent = `${count} files selected.`;
                }

                titleInput.disabled = multiple;
                titleHint.textContent = multiple
                    ? 'Titles come from each file name when uploading several files.'
                    : 'Used only when one file is selected.';
            });
        })();
    </script>
@endsection
