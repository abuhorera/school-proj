<?php

namespace Tests\Feature;

use App\Support\SiteContent;
use App\Support\SiteSchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * Admin → School Website content editor: every section of every public page can be
 * edited, hidden and restored, and the change shows on the public site.
 */
class WebsiteContentEditorTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeSchool();
        SiteContent::flush();
    }

    protected function tearDown(): void
    {
        SiteContent::flush();
        parent::tearDown();
    }

    /** Index of a field inside a section, by its content path. */
    private function idx(string $page, string $section, string $path): int
    {
        foreach (SiteSchema::section($page, $section)['fields'] as $i => $f) {
            if (($f['path'] ?? null) === $path) {
                return $i;
            }
        }
        $this->fail("No field $path in $page.$section");
    }

    public function test_every_editor_page_renders_for_admin(): void
    {
        $this->actingAsAdmin();
        $this->get(route('website.index'))->assertOk()->assertSee('Edit content by page');
        $this->get(route('website.pages'))->assertOk();
        foreach (array_keys(SiteSchema::pages()) as $page) {
            $this->get(route('website.content', $page))->assertOk()->assertSee('Save section');
        }
    }

    public function test_every_schema_path_resolves_to_existing_content(): void
    {
        foreach (SiteSchema::pages() as $pk => $page) {
            foreach ($page['sections'] as $sk => $section) {
                foreach ($section['fields'] as $f) {
                    if (($f['type'] ?? '') === 'divider' || str_starts_with($f['path'], 'visibility.')) {
                        continue;
                    }
                    $this->assertTrue(
                        SiteContent::get($f['path']) !== null || in_array($f['type'], ['image', 'file', 'url', 'text'], true),
                        "$pk.$sk → {$f['path']} has no default content"
                    );
                }
            }
        }
    }

    public function test_saving_a_section_updates_the_public_page(): void
    {
        $this->actingAsAdmin();
        $i = $this->idx('home', 'why', 'pages.home.why.title');

        $this->post(route('website.content.save', ['home', 'why']), ['visible' => 1, 'f' => [$i => 'Parents {Love} Us']])
            ->assertRedirect(route('website.content', 'home') . '#sec-why');

        $this->get('/')->assertSee('Parents <span>Love</span> Us', false);
    }

    public function test_titles_are_escaped(): void
    {
        $this->actingAsAdmin();
        $i = $this->idx('home', 'why', 'pages.home.why.title');
        $this->post(route('website.content.save', ['home', 'why']), ['visible' => 1, 'f' => [$i => '<script>alert(1)</script>']]);

        $this->get('/')->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_repeater_rows_are_saved_in_order_and_empty_rows_dropped(): void
    {
        $this->actingAsAdmin();
        $i = $this->idx('home', 'hero', 'hero');
        $this->post(route('website.content.save', ['home', 'hero']), ['visible' => 1, 'f' => [$i => [
            ['title' => 'First {Slide}', 'image' => ['value' => 'https://example.com/a.jpg'], 'btn1_label' => 'Go', 'btn1_link' => 'javascript:alert(1)'],
            ['title' => '', 'eyebrow' => '', 'text' => '', 'image' => ['value' => '']],
            ['title' => 'Second', 'image' => ['value' => 'uploads/site/b.jpg']],
        ]]]);

        $hero = SiteContent::get('hero');
        $this->assertCount(2, $hero);
        $this->assertSame('First {Slide}', $hero[0]['title']);
        $this->assertSame('', $hero[0]['btn1_link'], 'javascript: links are dropped');
        $this->assertSame('Second', $hero[1]['title']);
        $this->get('/')->assertSee('First <span>Slide</span>', false)->assertSee(asset('uploads/site/b.jpg'));
    }

    public function test_section_can_be_hidden_and_restored(): void
    {
        $this->actingAsAdmin();
        $this->get('/')->assertSee('id="why"', false);

        $this->post(route('website.content.save', ['home', 'why']), ['f' => []]); // "visible" unticked
        $this->get('/')->assertDontSee('id="why"', false);

        $this->post(route('website.content.reset', ['home', 'why']));
        $this->get('/')->assertSee('id="why"', false)->assertSee('Trust Us');
    }

    public function test_lines_toggle_and_number_fields(): void
    {
        $this->actingAsAdmin();
        $sec = SiteSchema::section('global', 'ticker');
        $this->post(route('website.content.save', ['global', 'ticker']), ['visible' => 1, 'f' => [
            $this->idx('global', 'ticker', 'ticker') => "One\n\n  Two  \r\nThree",
        ]]);
        $this->assertSame(['One', 'Two', 'Three'], SiteContent::get('ticker'));

        $this->post(route('website.content.save', ['home', 'gallery']), ['visible' => 1, 'f' => [
            $this->idx('home', 'gallery', 'pages.home.gallery.count') => 99,
        ]]);
        $this->assertSame(16, SiteContent::get('pages.home.gallery.count'), 'clamped to max');

        $this->post(route('website.content.save', ['global', 'extras']), ['f' => [
            $this->idx('global', 'extras', 'site.show_whatsapp') => '0',
        ]]);
        $this->get('/')->assertDontSee('class="fa-wa"', false);
    }

    public function test_image_upload_is_stored_and_unsafe_files_rejected(): void
    {
        $this->actingAsAdmin();
        $i = $this->idx('global', 'identity', 'school.logo');

        $this->post(route('website.content.save', ['global', 'identity']), ['f' => [$i => ['value' => '', 'upload' => UploadedFile::fake()->image('logo.png', 120, 120)]]]);
        $logo = SiteContent::get('school.logo');
        $this->assertStringStartsWith('uploads/site/', $logo);
        $this->assertFileExists(public_path($logo));
        $this->get('/')->assertSee(asset($logo));
        @unlink(public_path($logo));

        $this->post(route('website.content.save', ['global', 'identity']), ['f' => [$i => ['value' => '', 'upload' => UploadedFile::fake()->create('evil.svg', 2, 'image/svg+xml')]]])
            ->assertSessionHas('error');
        $this->assertSame('', SiteContent::get('school.logo'));
    }

    public function test_map_embed_accepts_iframe_code_only_from_google(): void
    {
        $this->actingAsAdmin();
        $i = $this->idx('contact', 'map', 'school.map_embed');
        $this->post(route('website.content.save', ['contact', 'map']), ['visible' => 1, 'f' => [$i => '<iframe src="https://www.google.com/maps/embed?pb=abc" width="600"></iframe>']]);
        $this->assertSame('https://www.google.com/maps/embed?pb=abc', SiteContent::get('school.map_embed'));

        $this->post(route('website.content.save', ['contact', 'map']), ['visible' => 1, 'f' => [$i => 'https://evil.example/x']])->assertSessionHas('error');
        $this->assertSame('https://www.google.com/maps/embed?pb=abc', SiteContent::get('school.map_embed'));
    }

    public function test_teacher_can_view_but_not_change_content(): void
    {
        $this->actingAsRole('TEACHER');
        $this->get(route('website.content', 'home'))->assertOk()->assertSee('only school admins can change it');
        $this->post(route('website.content.save', ['home', 'why']), ['f' => []])->assertForbidden();
    }

    public function test_old_cms_links_open_the_editor(): void
    {
        $this->actingAsAdmin();
        $this->get(route('website.slides'))->assertRedirect(route('website.content', 'home') . '#sec-hero');
        $this->get(route('website.disclosure'))->assertRedirect(route('website.content', 'disclosure'));
    }

    public function test_unknown_page_or_section_is_404(): void
    {
        $this->actingAsAdmin();
        $this->get(route('website.content', 'nope'))->assertNotFound();
        $this->post(route('website.content.save', ['home', 'nope']))->assertNotFound();
    }
}
