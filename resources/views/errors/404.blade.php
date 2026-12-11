@extends('layouts.ledger')

@section('title', 'Not found')

@section('content')
    <main class="mx-auto flex min-h-screen max-w-xl flex-col justify-center gap-4 px-4">
        <p class="text-xs font-medium uppercase tracking-[0.18em] text-muted">QA desk</p>
        <h1 class="font-serif text-4xl">That card is not on this desk</h1>
        <p class="text-sm leading-6 text-muted">It is missing, or it does not carry a bug or bugfix label.</p>
        <a href="{{ route('cards.index', absolute: false) }}" class="text-sm underline underline-offset-4">Back to the desk</a>
    </main>
@endsection
