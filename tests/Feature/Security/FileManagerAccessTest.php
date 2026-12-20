<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Critical 5: file manager open to customers, validation off, SVG allowed. */
class FileManagerAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_customers_cannot_open_the_file_manager(): void
    {
        $this->get('/laravel-filemanager')->assertRedirect();
        $this->actingAs($this->customer())->get('/laravel-filemanager')->assertRedirect(route('user'));
        $this->actingAs($this->customer())->post('/laravel-filemanager/upload', [])->assertRedirect(route('user'));
        // the package's own (unprotected) route prefix is not registered
        $this->actingAs($this->customer())->get('/filemanager')->assertNotFound();
    }

    public function test_admin_can_open_the_file_manager(): void
    {
        $this->actingAs($this->admin())->get('/laravel-filemanager')->assertOk();
    }

    public function test_upload_validation_is_on_and_svg_and_php_are_refused(): void
    {
        $this->assertFalse(config('lfm.use_package_routes'));
        $this->assertTrue(config('lfm.should_validate_mime'));
        $this->assertTrue(config('lfm.should_validate_size'));
        foreach (config('lfm.folder_categories') as $category) {
            $this->assertNotContains('image/svg+xml', $category['valid_mime']);
            $this->assertNotContains('text/plain', $category['valid_mime']);
            $this->assertLessThanOrEqual(5120, $category['max_size']);
        }
        $this->assertContains('svg', config('lfm.disallowed_extensions'));
        $this->assertContains('php', config('lfm.disallowed_extensions'));
        $this->assertContains('phtml', config('lfm.disallowed_extensions'));
    }

    public function test_admin_upload_of_php_or_svg_is_rejected(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        foreach ([
            UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;'),
            UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            $this->realUpload('shell.php.jpg', "<?php system(\$_GET['c']); ?>"),
            $this->realUpload('fake.jpg', "<?php system(\$_GET['c']); ?>"),
        ] as $file) {
            $this->actingAs($admin)->post('/laravel-filemanager/upload?type=image', ['upload' => [$file]]);
        }

        $stored = collect(Storage::disk('public')->allFiles())->filter(fn ($f) => ! str_contains($f, '/thumbs/'));
        $this->assertCount(0, $stored, 'Unexpected files stored: '.$stored->implode(', '));
    }

    /** An upload whose MIME type is detected from its content, as in a real request. */
    private function realUpload(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, null, null, true);
    }

    public function test_admin_can_upload_a_real_image(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin())->post('/laravel-filemanager/upload?type=image', [
            'upload' => [UploadedFile::fake()->image('photo.jpg', 50, 50)],
        ])->assertOk();

        $this->assertNotEmpty(Storage::disk('public')->allFiles());
    }
}
