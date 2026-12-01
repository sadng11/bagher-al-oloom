<?php

namespace Tests\Feature;

use App\Models\Manuscript;
use App\Models\ManuscriptCategory;
use App\Models\ManuscriptFile;
use App\Models\User;
use App\Nova\Manuscript as NovaManuscript;
use App\Nova\ManuscriptCategory as NovaManuscriptCategory;
use App\Nova\ManuscriptFile as NovaManuscriptFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Nova\Events\ServingNova;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Menu\MenuItem;
use Laravel\Nova\Menu\MenuSection;
use Laravel\Nova\Nova;
use Tests\TestCase;
use ZipArchive;

class NovaManuscriptTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsNovaUser(): User
    {
        $user = User::factory()->create();
        Gate::define('viewNova', fn () => true);
        $this->actingAs($user);

        return $user;
    }

    private function bootNova(): NovaRequest
    {
        Nova::flushState();
        ServingNova::dispatch(Request::create('/manage'));

        return NovaRequest::create('/manage');
    }

    private function makeDocxBytes(): string
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'docx_test_');
        $zip = new ZipArchive();
        $zip->open($tmpPath, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"></Types>');
        $zip->addFromString('word/document.xml', '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Test</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();

        $bytes = (string) file_get_contents($tmpPath);
        @unlink($tmpPath);

        return $bytes;
    }

    public function test_nova_registers_manuscript_resources_and_persian_translations(): void
    {
        $this->actingAsNovaUser();
        $request = $this->bootNova();

        $this->assertSame(NovaManuscriptCategory::class, Nova::resourceForModel(ManuscriptCategory::class));
        $this->assertSame(NovaManuscript::class, Nova::resourceForModel(Manuscript::class));
        $this->assertSame(NovaManuscriptFile::class, Nova::resourceForModel(ManuscriptFile::class));

        $menu = collect(Nova::resolveMainMenu($request));
        $section = $menu->first(
            fn ($item) => $item instanceof MenuSection && $item->name === __('Manuscripts & Sources')
        );
        $this->assertInstanceOf(MenuSection::class, $section);

        $paths = collect($section->items)
            ->filter(fn ($item) => $item instanceof MenuItem)
            ->pluck('path')
            ->all();

        $this->assertContains('/resources/manuscripts', $paths);
        $this->assertContains('/resources/manuscript-categories', $paths);
        $this->assertContains('/resources/manuscript-files', $paths);

        $translations = json_decode((string) file_get_contents(lang_path('vendor/nova/fa.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach (['Manuscripts & Sources', 'Manuscripts', 'Manuscript Categories', 'Manuscript Files'] as $key) {
            $this->assertArrayHasKey($key, $translations);
        }
    }

    public function test_chunked_upload_requires_authentication_and_rejects_disallowed_or_spoofed_files(): void
    {
        Storage::fake('manuscripts');
        Storage::fake('manuscripts_private');

        $uploadId = Str::uuid()->toString();
        $chunk = UploadedFile::fake()->createWithContent('chunk.part', 'PKfakezip');

        // Unauthenticated request must fail
        $this->postJson(route('nova.manuscripts.upload_chunk'), [
            'upload_id' => $uploadId,
            'chunk_index' => 0,
            'chunk' => $chunk,
        ])->assertStatus(401);

        $this->actingAsNovaUser();
        $this->bootNova();

        // Disallowed extension (.zip) must be rejected
        $this->postJson(route('nova.manuscripts.upload_chunk'), [
            'upload_id' => $uploadId,
            'chunk_index' => 0,
            'chunk' => $chunk,
        ])->assertOk();

        $this->postJson(route('nova.manuscripts.upload_complete'), [
            'upload_id' => $uploadId,
            'total_chunks' => 1,
            'filename' => 'archive.zip',
        ])->assertUnprocessable()->assertJsonValidationErrors('filename');

        // Spoofed PDF (plain text renamed to .pdf) must be rejected
        $spoofId = Str::uuid()->toString();
        $spoofChunk = UploadedFile::fake()->createWithContent('spoof.part', '<?php echo "hack"; ?>');
        $this->postJson(route('nova.manuscripts.upload_chunk'), [
            'upload_id' => $spoofId,
            'chunk_index' => 0,
            'chunk' => $spoofChunk,
        ])->assertOk();

        $this->postJson(route('nova.manuscripts.upload_complete'), [
            'upload_id' => $spoofId,
            'total_chunks' => 1,
            'filename' => 'evil.pdf',
        ])->assertUnprocessable()->assertJsonValidationErrors('manuscript_files');
    }

    public function test_nova_creates_manuscript_with_chunked_pdf_original_image_and_docx(): void
    {
        Storage::fake('manuscripts');
        Storage::fake('manuscripts_private');

        $this->actingAsNovaUser();
        $this->bootNova();

        // Simulate multi-chunk PDF upload (3 chunks)
        $pdfContent = "%PDF-1.4\n" . str_repeat("0123456789ABCDEF", 200) . "\n%%EOF";
        $chunks = str_split($pdfContent, 1200);
        $uploadId = Str::uuid()->toString();

        foreach ($chunks as $idx => $bytes) {
            $this->post(route('nova.manuscripts.upload_chunk'), [
                'upload_id' => $uploadId,
                'chunk_index' => $idx,
                'chunk' => UploadedFile::fake()->createWithContent("part_{$idx}.part", $bytes),
            ], ['Accept' => 'application/json'])->assertOk();
        }

        $completeRes = $this->postJson(route('nova.manuscripts.upload_complete'), [
            'upload_id' => $uploadId,
            'total_chunks' => count($chunks),
            'filename' => 'کشف الغطاء.pdf',
        ])->assertOk();

        $stagedToken = $completeRes->json('file.staged_token');
        $this->assertNotEmpty($stagedToken);

        // Prepare high-res sample image and capture exact original bytes hash
        $gd = imagecreatetruecolor(1200, 1600);
        $ink = imagecolorallocate($gd, 40, 30, 20);
        imagefilledrectangle($gd, 0, 0, 1200, 1600, $ink);
        ob_start();
        imagejpeg($gd, null, 95);
        $originalImageBytes = (string) ob_get_clean();
        unset($gd);
        $expectedImageHash = hash('sha256', $originalImageBytes);

        $imageUpload = UploadedFile::fake()->createWithContent('page_01.jpg', $originalImageBytes);
        $docxUpload = UploadedFile::fake()->createWithContent('notes.docx', $this->makeDocxBytes());

        $category = ManuscriptCategory::where('slug', 'sheikh-ahmad-ahsai')->firstOrFail();

        $createRes = $this->post('/nova-api/manuscripts', [
            'manuscript_category_id' => $category->id,
            'title' => 'شرح الزیارة الجامعة الکبیرة',
            'author_name' => '',
            'description' => '<p>نسخه خطی نفیس</p>',
            'sort_order' => 1,
            'published' => true,
            'manuscript_files' => [
                0 => [
                    'title' => 'فایل PDF کامل',
                    'staged_token' => $stagedToken,
                    'original_name' => 'کشف الغطاء.pdf',
                    'sort_order' => 0,
                    'published' => true,
                ],
                1 => [
                    'title' => 'برگ اول نسخه',
                    'file' => $imageUpload,
                    'sort_order' => 1,
                    'published' => true,
                ],
                2 => [
                    'title' => 'فهرست مطالب',
                    'file' => $docxUpload,
                    'sort_order' => 2,
                    'published' => true,
                ],
            ],
        ], ['Accept' => 'application/json'])->assertCreated();

        $manuscript = Manuscript::with('files')->findOrFail($createRes->json('id'));
        $this->assertCount(3, $manuscript->files);

        $savedPdf = $manuscript->files->firstWhere('file_type', ManuscriptFile::TYPE_PDF);
        $savedImg = $manuscript->files->firstWhere('file_type', ManuscriptFile::TYPE_IMAGE);
        $savedDoc = $manuscript->files->firstWhere('file_type', ManuscriptFile::TYPE_DOCUMENT);

        $this->assertNotNull($savedPdf);
        $this->assertNotNull($savedImg);
        $this->assertNotNull($savedDoc);

        // Verify original bytes of both PDF and Image are preserved 100% untouched!
        $this->assertSame($pdfContent, Storage::disk('manuscripts')->get($savedPdf->file_path));
        $this->assertSame($expectedImageHash, hash('sha256', Storage::disk('manuscripts')->get($savedImg->file_path)));
        $this->assertNotNull($savedImg->thumbnail_path);
        Storage::disk('manuscripts')->assertExists($savedImg->thumbnail_path);

        // Deleting manuscript removes all stored files from disk
        $pdfPath = $savedPdf->file_path;
        $imgPath = $savedImg->file_path;
        $thumbPath = $savedImg->thumbnail_path;
        $docPath = $savedDoc->file_path;

        $this->deleteJson('/nova-api/manuscripts?resources[]=' . $manuscript->id)->assertOk();
        Storage::disk('manuscripts')->assertMissing($pdfPath);
        Storage::disk('manuscripts')->assertMissing($imgPath);
        Storage::disk('manuscripts')->assertMissing($thumbPath);
        Storage::disk('manuscripts')->assertMissing($docPath);
    }
}
