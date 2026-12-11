<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDocumentRequest;
use App\Models\Document;
use App\Services\DocumentTextExtractor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(): View
    {
        $documents = Document::query()
            ->latest()
            ->get();

        return view('documents.index', [
            'documents' => $documents,
        ]);
    }

    public function store(StoreDocumentRequest $request, DocumentTextExtractor $extractor): RedirectResponse
    {
        $files = $request->file('documents');
        $customTitle = trim((string) $request->string('title')->toString());
        $uploadedCount = 0;

        foreach ($files as $file) {
            $this->storeDocument($file, count($files) === 1 ? $customTitle : '', $extractor);
            $uploadedCount++;
        }

        return redirect()
            ->to(route('documents.index', absolute: false))
            ->with('status', $uploadedCount === 1 ? 'Document uploaded.' : $uploadedCount.' documents uploaded.');
    }

    private function storeDocument(UploadedFile $file, string $customTitle, DocumentTextExtractor $extractor): void
    {
        $originalName = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension() ?: ($file->guessExtension() ?? 'bin'));
        $storedPath = $file->store('documents', 'local');

        $title = $customTitle !== ''
            ? $customTitle
            : Str::of(pathinfo($originalName, PATHINFO_FILENAME))
                ->replace(['_', '-'], ' ')
                ->squish()
                ->limit(200, '')
                ->toString();

        if ($title === '') {
            $title = 'Untitled document';
        }

        Document::query()->create([
            'title' => $title,
            'original_name' => Str::limit($originalName, 255, ''),
            'stored_path' => $storedPath,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'extension' => Str::limit($extension, 16, ''),
            'size_bytes' => (int) $file->getSize(),
            'extracted_text' => $extractor->extract($file, $extension),
        ]);
    }

    public function file(Document $document): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($document->stored_path), 404);

        $disposition = $document->isPdf() ? 'inline' : 'attachment';
        $safeFilename = preg_replace('/[^A-Za-z0-9._ -]/', '_', $document->original_name) ?: 'document';

        return Storage::disk('local')->response($document->stored_path, $safeFilename, [
            'Content-Type' => $document->mime_type,
            'Content-Disposition' => $disposition.'; filename="'.$safeFilename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function download(Document $document): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($document->stored_path), 404);

        $safeFilename = preg_replace('/[^A-Za-z0-9._ -]/', '_', $document->original_name) ?: 'document';

        return Storage::disk('local')->download($document->stored_path, $safeFilename, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Document $document): RedirectResponse
    {
        if (Storage::disk('local')->exists($document->stored_path)) {
            Storage::disk('local')->delete($document->stored_path);
        }

        $document->delete();

        return redirect()
            ->to(route('documents.index', absolute: false))
            ->with('status', 'Document removed.');
    }
}
