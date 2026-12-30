<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Project;
use App\Models\SiteImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;
use Mockery;
use PDOException;
use Tests\TestCase;

class ImageHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_uploads_use_independent_brand_and_page_fallbacks(): void
    {
        $disk = Storage::disk('public');
        $disk->put('site/brand/header.png', 'uploaded header');

        foreach ([
            'brand.logo' => 'site/brand/header.png',
            'brand.favicon' => 'site/brand/missing-icon.png',
            'footer_logo' => 'site/footer_logo/missing-footer.png',
            'home.hero' => 'site/home/missing-hero.png',
        ] as $slot => $path) {
            SiteImage::create(compact('slot', 'path'));
        }

        $this->get('/')->assertOk()
            ->assertSee(asset('storage/site/brand/header.png'))
            ->assertSee(asset('images/logo/hitecqe-mark.svg'))
            ->assertSee(asset('images/placeholders/no-image.svg'))
            ->assertDontSee('missing-icon.png')
            ->assertDontSee('missing-footer.png')
            ->assertDontSee('missing-hero.png');
        $this->assertSame(brand_logo_url(), asset('storage/site/brand/header.png'));

        $disk->delete('site/brand/header.png');
        Once::flush();

        $this->get('/')->assertOk()
            ->assertSee(asset('images/logo/hitecqe-mark.svg'))
            ->assertDontSee('storage/site/brand/header.png');
        $this->assertSame(asset('images/logo/hitecqe-mark.svg'), brand_logo_url());
        $this->assertSame('svg', simplexml_load_file(public_path('images/placeholders/no-image.svg'))->getName());
    }

    public function test_a_failed_logo_write_keeps_the_previous_upload(): void
    {
        $disk = Storage::disk('public');
        $original = 'site/brand/previous.png';
        $disk->put($original, 'original');
        $image = SiteImage::create(['slot' => 'brand.logo', 'path' => $original]);
        $failingDisk = Mockery::mock($disk);
        $failingDisk->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::set('public', $failingDisk);

        $this->actingAs(User::factory()->admin()->create())
            ->put('/admin/images/brand.logo', ['image' => UploadedFile::fake()->image('replacement.png')])
            ->assertSessionHas('image_error')
            ->assertSessionMissing('success');

        $this->assertSame($original, $image->refresh()->path);
        $this->assertSame([$original], $disk->allFiles());
    }

    public function test_a_database_failure_removes_the_new_cover_and_preserves_the_old_one(): void
    {
        $disk = Storage::disk('public');
        $original = 'posts/covers/previous.png';
        $disk->put($original, 'original');
        $post = Post::create([
            'title' => 'Previous', 'slug' => 'previous', 'excerpt' => 'Excerpt',
            'body' => 'Body', 'status' => 'draft', 'cover_image' => $original,
        ]);
        Post::updating(static fn () => throw new PDOException('Simulated write failure'));

        $this->actingAs(User::factory()->admin()->create())
            ->put('/admin/posts/'.$post->id, [
                'title' => 'Revised', 'excerpt' => 'Excerpt', 'body' => 'Body', 'status' => 'draft',
                'cover_image' => UploadedFile::fake()->image('replacement.png'),
            ])
            ->assertSessionHasErrors('cover_image')
            ->assertSessionMissing('success');

        $this->assertSame($original, $post->refresh()->cover_image);
        $this->assertSame('Previous', $post->title);
        $this->assertSame([$original], $disk->allFiles());
    }

    public function test_a_failed_cleanup_keeps_the_project_replacement_and_reports_the_failure(): void
    {
        $disk = Storage::disk('public');
        $previous = 'projects/covers/previous.png';
        $disk->put($previous, 'original');
        $project = Project::create([
            'title' => 'Project', 'slug' => 'project', 'description' => 'Example',
            'status' => 'draft', 'cover_image' => $previous,
        ]);
        $failingDisk = Mockery::mock($disk);
        $failingDisk->shouldReceive('delete')->once()->with($previous)->andReturnUsing(function () use ($project, $previous) {
            $this->assertNotSame($previous, $project->fresh()->cover_image);

            return false;
        });
        Storage::set('public', $failingDisk);

        $this->actingAs(User::factory()->admin()->create())
            ->put('/admin/projects/'.$project->id, [
                'title' => 'Project', 'description' => 'Example', 'status' => 'draft',
                'cover_image' => UploadedFile::fake()->image('replacement.png'),
            ])
            ->assertSessionHasErrors('cover_image')
            ->assertSessionMissing('success');

        $project->refresh();
        $this->assertNotSame($previous, $project->cover_image);
        $disk->assertExists([$previous, $project->cover_image]);
    }

    public function test_deleting_image_records_preserves_shared_uploads_and_bundled_paths(): void
    {
        $disk = Storage::disk('public');
        $shared = 'posts/covers/shared.png';
        $bundled = 'images/blog/clarity.jpg';
        $disk->put($shared, 'original');
        $disk->put($bundled, 'sentinel');
        SiteImage::create(['slot' => 'home.hero', 'path' => $shared]);
        SiteImage::create(['slot' => 'home.craft', 'path' => $bundled]);
        $post = Post::create([
            'title' => 'Shared', 'slug' => 'shared', 'excerpt' => 'Excerpt',
            'body' => 'Body', 'status' => 'draft', 'cover_image' => $shared,
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->delete('/admin/images/home.hero')->assertSessionHas('success');
        $this->delete('/admin/images/home.craft')->assertSessionHas('success');
        $disk->assertExists([$shared, $bundled]);

        $this->delete('/admin/posts/'.$post->id)->assertSessionHas('success');
        $disk->assertMissing($shared);
        $disk->assertExists($bundled);
    }
}
