<?php

namespace Tests\Feature;

use App\Models\PageContent;
use App\Models\SiteImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;
use Tests\TestCase;

class ContentCmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_services_redesign_preserves_legacy_content_and_both_image_slots(): void
    {
        $engineering = ['title' => 'Existing engineering title', 'points' => ['Existing engineering detail']];
        $design = ['title' => 'Existing design title', 'lead' => 'Existing design detail'];
        $offerings = ['items' => [['title' => 'Existing offer', 'body' => 'Existing offer description']]];

        PageContent::putSection('services', 'engineering', $engineering);
        PageContent::putSection('services', 'design', $design);
        PageContent::putSection('services', 'offerings', $offerings);
        SiteImage::query()->create(['slot' => 'services.engineering', 'path' => 'site/services/engineering.jpg']);
        SiteImage::query()->create(['slot' => 'services.design', 'path' => 'site/services/design.jpg']);
        Storage::disk('public')->put('site/services/engineering.jpg', 'engineering fixture');
        Storage::disk('public')->put('site/services/design.jpg', 'design fixture');

        $this->get('/services')->assertOk()
            ->assertSee($engineering['title'])
            ->assertSee($engineering['points'][0])
            ->assertSee($design['title'])
            ->assertSee($design['lead'])
            ->assertSee($offerings['items'][0]['title'])
            ->assertSee($offerings['items'][0]['body'])
            ->assertSee('storage/site/services/engineering.jpg', false)
            ->assertSee('storage/site/services/design.jpg', false);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/content/services')->assertOk()->assertSee($engineering['title']);
        $this->put('/admin/content/services', [
            'sections' => ['hero' => ['title' => 'New design title']],
        ])->assertRedirect();
        $this->assertSame($offerings, PageContent::page('services')['offerings']);

        $this->put('/admin/content/services', [
            'sections' => ['engineering' => ['title' => 'Edited engineering', 'points' => ['Edited detail']]],
        ])->assertRedirect();
        $this->get('/services')->assertOk()->assertSee('Edited engineering')->assertSee('New design title');
    }

    public function test_a_services_slot_can_display_an_image_without_a_legacy_text_record(): void
    {
        SiteImage::query()->create(['slot' => 'services.design', 'path' => 'site/services/design.jpg']);
        Storage::disk('public')->put('site/services/design.jpg', 'design fixture');

        $this->get('/services')->assertOk()->assertSee('storage/site/services/design.jpg', false);
    }

    public function test_site_settings_appear_on_contact_and_footer(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put('/admin/settings', [
                'email' => 'studio@hitecqe.com',
                'phone' => '+94 711 000 111',
                'phone_link' => '+94711000111',
                'address' => 'Colombo 04, Sri Lanka',
                'hours' => 'Mon–Sat, 09:00–17:00 SLST',
                'response_note' => 'Within one business day',
            ])
            ->assertRedirect();

        $this->get('/contact')
            ->assertOk()
            ->assertSee('studio@hitecqe.com')
            ->assertSee('+94 711 000 111')
            ->assertSee('Colombo 04, Sri Lanka')
            ->assertSee('Mon–Sat, 09:00–17:00 SLST');
    }

    public function test_admin_can_configure_and_clear_each_footer_social_link(): void
    {
        $this->get('/')->assertOk()->assertDontSee('class="site-footer__socials"', false);

        $facebook = 'https://www.facebook.com/hitecqe';
        $instagram = 'https://www.instagram.com/hitecqe/';
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.update'), [
                'phone' => '+94 711 000 111',
                'phone_link' => '+94 722 000 222',
                'facebook_url' => $facebook,
                'instagram_url' => $instagram,
            ])->assertRedirect();
        Once::flush();

        $this->get(route('admin.settings.edit'))->assertOk()
            ->assertSee('name="facebook_url" value="'.$facebook.'"', false)
            ->assertSee('name="instagram_url" value="'.$instagram.'"', false);

        $this->get('/')->assertOk()
            ->assertSee('aria-label="Facebook"', false)
            ->assertSee('href="'.$facebook.'"', false)
            ->assertSee('aria-label="Instagram"', false)
            ->assertSee('href="'.$instagram.'"', false)
            ->assertSee('aria-label="WhatsApp"', false)
            ->assertSee('href="https://wa.me/94722000222"', false);

        $this->put(route('admin.settings.update'), [
            'phone_link' => '',
            'facebook_url' => '',
        ])->assertRedirect();
        Once::flush();

        $this->get('/')->assertOk()
            ->assertDontSee('aria-label="Facebook"', false)
            ->assertDontSee('href="'.$facebook.'"', false)
            ->assertDontSee('https://wa.me/', false)
            ->assertSee('href="'.$instagram.'"', false)
            ->assertSee('href="tel:+94711000111"', false);
        $this->get(route('admin.settings.edit'))->assertOk()
            ->assertSee('name="phone_link" value=""', false);

        $this->put(route('admin.settings.update'), ['instagram_url' => ''])->assertRedirect();
        Once::flush();
        $this->get('/')->assertOk()->assertDontSee('class="site-footer__socials"', false);
    }

    public function test_admin_social_links_require_http_or_https_urls(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.update'), [
                'facebook_url' => 'ftp://example.com/facebook',
                'instagram_url' => 'instagram.com/hitecqe',
            ])->assertSessionHasErrors(['facebook_url', 'instagram_url']);
    }

    public function test_home_content_can_be_updated_from_admin(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put('/admin/content/home', [
                'sections' => [
                    'hero' => [
                        'slides' => [
                            [
                                'title' => 'Custom hero title',
                                'accent' => 'accent text.',
                                'lead' => 'Custom hero lead copy.',
                            ],
                        ],
                        'trust' => ['Trust one', 'Trust two', 'Trust three'],
                    ],
                    'stats' => [
                        'items' => [
                            ['value' => 12, 'suffix' => '+', 'label' => 'Custom stat label'],
                        ],
                    ],
                    'advantages' => [
                        'eyebrow' => 'Why us',
                        'title' => 'Custom advantage title',
                        'lead' => 'Custom advantage lead',
                        'cards' => [
                            ['title' => 'Card One', 'body' => 'Card body one'],
                        ],
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('page_contents', [
            'page' => 'home',
            'section' => 'hero',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Custom hero title')
            ->assertSee('accent text.')
            ->assertSee('Custom hero lead copy.')
            ->assertSee('Custom stat label')
            ->assertSee('Custom advantage title')
            ->assertSee('Card One');
    }

    public function test_about_and_services_content_can_be_updated(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put('/admin/content/about', [
                'sections' => [
                    'hero' => [
                        'eyebrow' => 'About us',
                        'title' => 'About title from CMS',
                        'lead' => 'About lead from CMS',
                    ],
                    'story' => [
                        'eyebrow' => 'Story',
                        'title' => 'Story title',
                        'paragraphs' => ['Story paragraph one'],
                    ],
                    'beliefs' => [
                        'eyebrow' => 'Beliefs',
                        'title' => 'Beliefs title',
                        'items' => [
                            ['title' => 'Belief A', 'body' => 'Belief body'],
                        ],
                    ],
                    'focus' => [
                        'eyebrow' => 'Focus',
                        'title' => 'Focus title',
                        'lead' => 'Focus lead',
                        'points' => ['Focus point one'],
                    ],
                    'cta' => [
                        'eyebrow' => 'CTA',
                        'title' => 'About CTA title',
                        'lead' => 'About CTA lead',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->put('/admin/content/services', [
                'sections' => [
                    'hero' => [
                        'badge' => 'Services badge',
                        'title' => 'Services title from CMS',
                        'lead' => 'Services lead from CMS',
                        'primary_cta' => 'Primary CTA',
                        'secondary_cta' => 'Secondary CTA',
                    ],
                    'core' => [
                        'eyebrow' => 'Core',
                        'title' => 'Core title',
                        'lead' => 'Core lead',
                        'cards' => [
                            [
                                'icon' => 'code',
                                'title' => 'Custom Software card',
                                'body' => 'Card body',
                                'tags' => ['Laravel', 'APIs'],
                            ],
                        ],
                    ],
                    'stack' => [
                        'eyebrow' => 'Stack',
                        'title' => 'Stack title',
                        'lead' => 'Stack lead',
                        'groups' => [
                            ['label' => 'Backend', 'items' => ['Laravel', 'MySQL']],
                        ],
                    ],
                    'process' => [
                        'eyebrow' => 'Process',
                        'title' => 'Process title',
                        'lead' => 'Process lead',
                        'steps' => [
                            ['title' => 'Step A', 'body' => 'Step body'],
                        ],
                    ],
                    'why' => [
                        'eyebrow' => 'Why',
                        'title' => 'Why title',
                        'lead' => 'Why lead',
                        'cards' => [
                            ['title' => 'Why card', 'body' => 'Why body'],
                        ],
                    ],
                    'faq' => [
                        'eyebrow' => 'FAQ',
                        'title' => 'FAQ title',
                        'lead' => 'FAQ lead',
                        'items' => [
                            ['question' => 'FAQ question?', 'answer' => 'FAQ answer'],
                        ],
                    ],
                    'cta' => [
                        'eyebrow' => 'CTA',
                        'title' => 'Services CTA title',
                        'lead' => 'Services CTA lead',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->get('/about')
            ->assertOk()
            ->assertSee('About title from CMS')
            ->assertSee('Belief A');

        $this->get('/services')
            ->assertOk()
            ->assertSee('Services title from CMS')
            ->assertSee('Custom Software card')
            ->assertSee('FAQ question?');
    }
}
