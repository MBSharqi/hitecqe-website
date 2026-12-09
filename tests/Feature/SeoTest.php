<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Project;
use App\Models\SiteSetting;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    private const ORIGIN = 'https://agency.example.test';

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => self::ORIGIN, 'app.asset_url' => null]);
    }

    public function test_sitemap_lists_indexable_static_pages_posts_and_projects_as_valid_xml(): void
    {
        $post = $this->createPost(['slug' => 'published-post']);
        $project = $this->createProject(['slug' => 'published-project']);
        $this->createPost(['slug' => 'draft-post', 'status' => 'draft']);
        $this->createPost(['slug' => 'scheduled-post', 'published_at' => now()->addDay()]);
        $this->createProject(['slug' => 'draft-project', 'status' => 'draft']);

        $response = $this->get('/sitemap.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = new DOMDocument;
        $this->assertTrue($xml->loadXML($response->getContent(), LIBXML_NONET));
        $xpath = new DOMXPath($xml);
        $xpath->registerNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        $urls = [];
        foreach ($xpath->query('/s:urlset/s:url') as $element) {
            $urls[$xpath->evaluate('string(s:loc)', $element)] = $xpath->evaluate('string(s:lastmod)', $element);
        }

        $this->assertSame([
            self::ORIGIN.'/' => '',
            self::ORIGIN.'/about' => '',
            self::ORIGIN.'/services' => '',
            self::ORIGIN.'/portfolio' => '',
            self::ORIGIN.'/blog' => '',
            self::ORIGIN.'/contact' => '',
            self::ORIGIN.'/blog/published-post' => $post->updated_at->toAtomString(),
            self::ORIGIN.'/portfolio/published-project' => $project->updated_at->toAtomString(),
        ], $urls);
    }

    public function test_robots_uses_an_absolute_sitemap_url_and_disallows_admin(): void
    {
        $this->get('/robots.txt')->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Allow: /', false)
            ->assertSee('Disallow: /admin', false)
            ->assertSee('Sitemap: '.self::ORIGIN.'/sitemap.xml', false);
    }

    public function test_static_pages_have_unique_metadata_on_the_configured_origin(): void
    {
        $titles = $descriptions = [];

        foreach (['/', '/about', '/services', '/portfolio', '/blog', '/contact'] as $path) {
            $response = $this->get('https://alternate.example.test'.$path.'?utm_source=example')->assertOk();
            $xpath = $this->html($response->getContent());
            $titles[] = $xpath->evaluate('string(//title)');
            $descriptions[] = $xpath->evaluate('string(//meta[@name="description"]/@content)');
            $this->assertSame(self::ORIGIN.$path, $xpath->evaluate('string(//link[@rel="canonical"]/@href)'));
            $this->assertSame(self::ORIGIN.$path, $xpath->evaluate('string(//meta[@property="og:url"]/@content)'));
        }

        $this->assertCount(6, array_unique(array_filter($titles)));
        $this->assertCount(6, array_unique(array_filter($descriptions)));
        $this->get('/blog?page=2&utm_source=example')->assertOk()
            ->assertSee('<link rel="canonical" href="'.self::ORIGIN.'/blog?page=2">', false);
    }

    public function test_entries_have_editorial_metadata_and_only_published_projects_have_detail_pages(): void
    {
        $post = $this->createPost();
        Storage::fake('public')->put('projects/covers/project.png', 'cover');
        $project = $this->createProject(['cover_image' => 'projects/covers/project.png']);
        $this->createProject(['slug' => 'draft-project', 'status' => 'draft']);

        $this->get('/blog/'.$post->slug)->assertOk()
            ->assertSee('content="article"', false)
            ->assertSee('content="A short &amp; readable post excerpt."', false)
            ->assertSee('content="'.self::ORIGIN.'/images/logo/hitecqe-mark.png"', false);
        $this->assertFileExists(public_path('images/logo/hitecqe-mark.png'));

        $this->get('/portfolio')->assertOk()
            ->assertSee('href="'.route('portfolio.show', $project->slug).'"', false);
        $this->get('/portfolio/'.$project->slug)->assertOk()
            ->assertSee('<title>Published project | Hitecqe Solutions</title>', false)
            ->assertSee('content="A searchable project description."', false)
            ->assertSee('content="'.self::ORIGIN.'/storage/projects/covers/project.png"', false)
            ->assertSee('content="'.self::ORIGIN.'/portfolio/'.$project->slug.'"', false);
        $this->get('/portfolio/draft-project')->assertNotFound()
            ->assertSee('content="noindex, follow"', false)
            ->assertDontSee('rel="canonical"', false);
    }

    public function test_home_renders_valid_organization_json_ld_using_public_settings(): void
    {
        SiteSetting::current()->update([
            'email' => 'contact@example.test',
            'facebook_url' => 'https://www.facebook.com/example',
        ]);

        $response = $this->get('/')->assertOk();
        $xpath = $this->html($response->getContent());
        $schema = json_decode($xpath->evaluate('string(//script[@type="application/ld+json"])'), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('Organization', $schema['@type']);
        $this->assertSame('Hitecqe Solutions', $schema['name']);
        $this->assertSame(self::ORIGIN.'/', $schema['url']);
        $this->assertSame(self::ORIGIN.'/images/logo/hitecqe-mark.png', $schema['logo']);
        $this->assertSame('contact@example.test', $schema['email']);
        $this->assertSame(['https://www.facebook.com/example'], $schema['sameAs']);
        $this->get('/about')->assertOk()->assertDontSee('application/ld+json');
    }

    private function createPost(array $attributes = []): Post
    {
        return Post::query()->create($attributes + [
            'title' => 'A published post',
            'slug' => 'example-post',
            'excerpt' => 'A short & <b>readable</b> post excerpt.',
            'body' => 'Post body.',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
    }

    private function createProject(array $attributes = []): Project
    {
        return Project::query()->create($attributes + [
            'title' => 'Published project',
            'slug' => 'example-project',
            'description' => 'A searchable project description.',
            'status' => 'published',
        ]);
    }

    private function html(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($document);
    }
}
