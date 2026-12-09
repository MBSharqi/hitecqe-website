<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPostValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_and_update_enforce_the_mysql_excerpt_limit(): void
    {
        $validExcerpt = str_repeat('a', 255);
        $overLimit = $validExcerpt.'b';
        $data = ['title' => 'Excerpt boundary', 'body' => 'Post body.', 'status' => 'draft'];

        $this->actingAs(User::factory()->admin()->create());
        $this->post(route('admin.posts.store'), $data + ['excerpt' => $overLimit])
            ->assertSessionHasErrors('excerpt');
        $this->assertDatabaseCount('posts', 0);

        $this->post(route('admin.posts.store'), $data + ['excerpt' => $validExcerpt])
            ->assertRedirect(route('admin.posts.index'));
        $post = Post::query()->sole();
        $this->assertSame($validExcerpt, $post->excerpt);

        $this->put(route('admin.posts.update', $post), $data + ['excerpt' => $overLimit])
            ->assertSessionHasErrors('excerpt');
        $this->assertSame($validExcerpt, $post->fresh()->excerpt);

        $updatedExcerpt = str_repeat('z', 255);
        $this->put(route('admin.posts.update', $post), $data + ['excerpt' => $updatedExcerpt])
            ->assertRedirect(route('admin.posts.index'));
        $this->assertSame($updatedExcerpt, $post->fresh()->excerpt);
    }
}
