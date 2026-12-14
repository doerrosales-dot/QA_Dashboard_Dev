<?php

namespace Tests\Feature;

use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_navigation_menu_links_bug_ledger_and_documents(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('aria-label="Primary navigation"', false)
            ->assertSee('Bug List')
            ->assertSee('Project List')
            ->assertSee('Documents');

        $this->get('/documents')
            ->assertOk()
            ->assertSee('aria-label="Primary navigation"', false)
            ->assertSee('Upload documents')
            ->assertSee('No documents uploaded yet');
    }

    public function test_user_can_upload_a_text_document_and_see_it_in_the_list(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->createWithContent('release-notes.txt', "Chapter One\n\nAll smoke tests passed.");

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('documents.store', absolute: false), [
                'title' => 'Release Notes',
                'documents' => [$file],
            ])
            ->assertRedirect(route('documents.index', absolute: false));

        $document = Document::query()->firstOrFail();

        $this->assertSame('Release Notes', $document->title);
        $this->assertSame('txt', $document->extension);
        $this->assertStringContainsString('All smoke tests passed.', (string) $document->extracted_text);
        Storage::disk('local')->assertExists($document->stored_path);

        $this->get('/documents')
            ->assertOk()
            ->assertSee('Release Notes')
            ->assertSee('book-reader-modal', false)
            ->assertSee('All smoke tests passed.');
    }

    public function test_user_can_upload_and_stream_a_pdf_inline(): void
    {
        Storage::fake('local');

        $pdf = UploadedFile::fake()->create('qa-plan.pdf', 12, 'application/pdf');

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('documents.store', absolute: false), [
                'documents' => [$pdf],
            ])
            ->assertRedirect(route('documents.index', absolute: false));

        $document = Document::query()->firstOrFail();

        $this->assertSame('qa plan', $document->title);
        $this->assertTrue($document->isPdf());

        $this->get(route('documents.file', ['document' => $document], false))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->get(route('documents.download', ['document' => $document], false))
            ->assertOk();
    }

    public function test_unsupported_file_types_are_rejected(): void
    {
        Storage::fake('local');

        $bad = UploadedFile::fake()->create('script.php', 4, 'application/x-httpd-php');

        $this->from('/documents')
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('documents.store', absolute: false), [
                'documents' => [$bad],
            ])
            ->assertRedirect('/documents')
            ->assertSessionHasErrors('documents.0');

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_user_can_upload_multiple_documents_at_once(): void
    {
        Storage::fake('local');

        $files = [
            UploadedFile::fake()->createWithContent('week-1_notes.txt', 'Week one smoke tests.'),
            UploadedFile::fake()->create('release-plan.pdf', 12, 'application/pdf'),
            UploadedFile::fake()->create('estimates.xlsx', 8),
        ];

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('documents.store', absolute: false), [
                'title' => 'Ignored when several files are sent',
                'documents' => $files,
            ])
            ->assertRedirect(route('documents.index', absolute: false))
            ->assertSessionHas('status', '3 documents uploaded.');

        $this->assertDatabaseCount('documents', 3);
        $this->assertDatabaseHas('documents', ['title' => 'week 1 notes', 'extension' => 'txt']);
        $this->assertDatabaseHas('documents', ['title' => 'release plan', 'extension' => 'pdf']);
        $this->assertDatabaseMissing('documents', ['title' => 'Ignored when several files are sent']);

        foreach (Document::query()->get() as $document) {
            Storage::disk('local')->assertExists($document->stored_path);
        }
    }

    public function test_multiple_upload_rejects_the_whole_batch_when_one_file_is_unsupported(): void
    {
        Storage::fake('local');

        $this->from('/documents')
            ->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post(route('documents.store', absolute: false), [
                'documents' => [
                    UploadedFile::fake()->createWithContent('ok.txt', 'fine'),
                    UploadedFile::fake()->create('script.php', 4, 'application/x-httpd-php'),
                ],
            ])
            ->assertRedirect('/documents')
            ->assertSessionHasErrors('documents.1');

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_user_can_delete_an_uploaded_document(): void
    {
        Storage::fake('local');

        $path = 'documents/sample.txt';
        Storage::disk('local')->put($path, 'hello');

        $document = Document::factory()->create([
            'stored_path' => $path,
        ]);

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->delete(route('documents.destroy', ['document' => $document], false))
            ->assertRedirect(route('documents.index', absolute: false));

        $this->assertDatabaseCount('documents', 0);
        Storage::disk('local')->assertMissing($path);
    }
}
