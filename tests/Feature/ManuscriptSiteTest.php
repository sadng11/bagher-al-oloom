<?php

namespace Tests\Feature;

use App\Models\Manuscript;
use App\Models\ManuscriptCategory;
use App\Models\ManuscriptFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ManuscriptSiteTest extends TestCase
{
    use RefreshDatabase;

    private function putPublishedPdf(string $filename = 'sample.pdf'): string
    {
        $path = 'pdfs/' . $filename;
        Storage::disk('manuscripts')->put($path, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");

        return $path;
    }

    private function putPublishedImage(string $filename = 'page1.jpg'): array
    {
        $gd = imagecreatetruecolor(800, 1000);
        $bg = imagecolorallocate($gd, 240, 235, 220);
        imagefilledrectangle($gd, 0, 0, 800, 1000, $bg);
        ob_start();
        imagejpeg($gd, null, 92);
        $bytes = (string) ob_get_clean();
        unset($gd);

        $path = 'images/' . $filename;
        $thumbPath = 'thumbs/' . pathinfo($filename, PATHINFO_FILENAME) . '_thumb.jpg';
        Storage::disk('manuscripts')->put($path, $bytes);
        Storage::disk('manuscripts')->put($thumbPath, $bytes);

        return [$path, $thumbPath, strlen($bytes)];
    }

    public function test_header_displays_manuscripts_navigation_link(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('اسناد، منابع و کتب خطی')
            ->assertSee(route('manuscripts.index'));

        $href = route('manuscripts.index');
        $count = preg_match_all('/<a\b[^>]*\bhref="' . preg_quote($href, '/') . '"[^>]*>/', $response->getContent());
        $this->assertGreaterThanOrEqual(2, $count);
    }

    public function test_index_displays_five_canonical_categories_with_published_counts(): void
    {
        $categories = ManuscriptCategory::ordered()->get();
        $this->assertCount(5, $categories);

        $firstScholar = $categories->first();
        $scholarsGroup = $categories->firstWhere('slug', ManuscriptCategory::SCHOLARS_SLUG);

        Manuscript::create([
            'manuscript_category_id' => $firstScholar->id,
            'title' => 'نسخه خطی منتشرشده',
            'published' => true,
        ]);
        Manuscript::create([
            'manuscript_category_id' => $firstScholar->id,
            'title' => 'نسخه خطی منتشرنشده',
            'published' => false,
        ]);

        $response = $this->get(route('manuscripts.index'));
        $response->assertOk()
            ->assertViewIs('site.manuscripts.index')
            ->assertSee('علمای اصلی')
            ->assertSee('علما و محققین')
            ->assertSee($firstScholar->title)
            ->assertSee($scholarsGroup->title)
            ->assertSee('1 عنوان ثبت‌شده');
    }

    public function test_category_listing_supports_search_sorting_and_hides_unpublished(): void
    {
        Storage::fake('manuscripts');
        Storage::fake('manuscripts_private');

        $category = ManuscriptCategory::where('slug', ManuscriptCategory::SCHOLARS_SLUG)->firstOrFail();

        $m1 = Manuscript::create([
            'manuscript_category_id' => $category->id,
            'title' => 'رساله اول در حکمت',
            'author_name' => 'محقق یکم',
            'views' => 15,
            'downloads' => 3,
            'published' => true,
        ]);
        ManuscriptFile::create([
            'manuscript_id' => $m1->id,
            'file_type' => ManuscriptFile::TYPE_PDF,
            'file_path' => $this->putPublishedPdf('m1.pdf'),
            'original_name' => 'm1.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'file_size' => 2048,
            'published' => true,
        ]);

        $m2 = Manuscript::create([
            'manuscript_category_id' => $category->id,
            'title' => 'مجموعه اسناد تاریخی',
            'author_name' => 'محقق دوم',
            'views' => 240,
            'downloads' => 50,
            'published' => true,
        ]);

        Manuscript::create([
            'manuscript_category_id' => $category->id,
            'title' => 'سند محرمانه منتشرنشده',
            'published' => false,
        ]);

        $this->get(route('manuscripts.category', ['category' => $category->slug]))
            ->assertOk()
            ->assertSee('رساله اول در حکمت')
            ->assertSee('محقق یکم')
            ->assertSee('مجموعه اسناد تاریخی')
            ->assertSee('PDF')
            ->assertDontSee('سند محرمانه منتشرنشده');

        $this->get(route('manuscripts.category', ['category' => $category->slug, 'q' => 'تاریخی']))
            ->assertOk()
            ->assertSee('مجموعه اسناد تاریخی')
            ->assertDontSee('رساله اول در حکمت');

        $this->get(route('manuscripts.category', ['category' => $category->slug, 'sort' => '-views']))
            ->assertOk()
            ->assertSeeInOrder(['مجموعه اسناد تاریخی', 'رساله اول در حکمت']);
    }

    public function test_show_page_and_file_serving_support_litespeed_and_protect_unpublished_files(): void
    {
        Storage::fake('manuscripts');
        Storage::fake('manuscripts_private');

        $category = ManuscriptCategory::ordered()->firstOrFail();

        $manuscript = Manuscript::create([
            'manuscript_category_id' => $category->id,
            'title' => 'کتاب خطی جامع',
            'description' => '<p>توضیحات نسخه خطی</p>',
            'views' => 5,
            'downloads' => 1,
            'published' => true,
        ]);

        $pdfPath = $this->putPublishedPdf('book.pdf');
        $pdfFile = ManuscriptFile::create([
            'manuscript_id' => $manuscript->id,
            'file_type' => ManuscriptFile::TYPE_PDF,
            'title' => 'جلد اول',
            'file_path' => $pdfPath,
            'original_name' => 'book.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'file_size' => 102400,
            'published' => true,
        ]);

        [$imgPath, $thumbPath, $imgSize] = $this->putPublishedImage('leaf1.jpg');
        $imageFile = ManuscriptFile::create([
            'manuscript_id' => $manuscript->id,
            'file_type' => ManuscriptFile::TYPE_IMAGE,
            'title' => 'برگ اول',
            'file_path' => $imgPath,
            'thumbnail_path' => $thumbPath,
            'original_name' => 'leaf1.jpg',
            'mime_type' => 'image/jpeg',
            'extension' => 'jpg',
            'file_size' => $imgSize,
            'published' => true,
        ]);

        $hiddenFile = ManuscriptFile::create([
            'manuscript_id' => $manuscript->id,
            'file_type' => ManuscriptFile::TYPE_PDF,
            'title' => 'فایل منتشرنشده',
            'file_path' => $this->putPublishedPdf('hidden.pdf'),
            'original_name' => 'hidden.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'file_size' => 512,
            'published' => false,
        ]);

        // Observer should have moved unpublished file to private disk
        Storage::disk('manuscripts')->assertMissing($hiddenFile->file_path);
        Storage::disk('manuscripts_private')->assertExists($hiddenFile->file_path);

        // Show page renders published PDF download card (no auto-downloading preview/iframe) and hides unpublished file
        $showRes = $this->get(route('manuscripts.show', ['manuscript' => $manuscript->id]));
        $showRes->assertOk()
            ->assertSee('کتاب خطی جامع')
            ->assertSee('جلد اول')
            ->assertSee('برگ اول')
            ->assertSee($pdfFile->download_url)
            ->assertDontSee('<iframe', false)
            ->assertDontSee('data-manuscript-pdf-viewer', false)
            ->assertSee($imageFile->thumbnail_url)
            ->assertDontSee('فایل منتشرنشده');

        $this->assertSame(6, $manuscript->fresh()->views);
        // Same session reload does not double increment views
        $this->get(route('manuscripts.show', ['manuscript' => $manuscript->id]))->assertOk();
        $this->assertSame(6, $manuscript->fresh()->views);

        // Unpublished file must return 404
        $this->get($hiddenFile->serve_url)->assertNotFound();
        $this->get($hiddenFile->download_url)->assertNotFound();

        // PHP fallback mode serves inline without .pdf filename (prevents auto-download hijack) and supports Accept-Ranges
        config(['manuscripts.serve_mode' => 'php']);
        $phpServe = $this->get($pdfFile->serve_url);
        $phpServe->assertOk();
        $this->assertSame('inline', $phpServe->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $phpServe->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('bytes', (string) $phpServe->headers->get('Accept-Ranges'));

        // LiteSpeed mode serves via X-LiteSpeed-Location internal redirect without PHP streaming bytes
        config(['manuscripts.serve_mode' => 'litespeed']);
        $lsServe = $this->get($pdfFile->serve_url);
        $lsServe->assertOk();
        $this->assertSame('/storage/manuscripts/' . $pdfPath, $lsServe->headers->get('X-LiteSpeed-Location'));
        $this->assertSame('', $lsServe->getContent());

        // Download route increments downloads counter
        $lsDownload = $this->get($pdfFile->download_url);
        $lsDownload->assertOk();
        $this->assertStringStartsWith('attachment;', (string) $lsDownload->headers->get('Content-Disposition'));
        $this->assertSame(2, $manuscript->fresh()->downloads);

        // Unpublishing parent manuscript moves files to private disk and blocks access
        $manuscript->update(['published' => false]);
        Storage::disk('manuscripts')->assertMissing($pdfPath);
        Storage::disk('manuscripts_private')->assertExists($pdfPath);
        $this->get(route('manuscripts.show', ['manuscript' => $manuscript->id]))->assertNotFound();
        $this->get($pdfFile->serve_url)->assertNotFound();

        // Re-publishing restores files to public disk
        $manuscript->update(['published' => true]);
        Storage::disk('manuscripts')->assertExists($pdfPath);
        Storage::disk('manuscripts_private')->assertMissing($pdfPath);
    }
}
