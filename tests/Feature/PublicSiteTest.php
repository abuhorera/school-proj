<?php

namespace Tests\Feature;

use App\Models\AdmissionEnquiry;
use App\Models\Notice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsFeeFixtures;
use Tests\TestCase;

/**
 * The public IDPS Bachhol website (/site): every page renders without login, and the
 * enquiry/contact forms land in the ERP's admission enquiries with source "Website".
 */
class PublicSiteTest extends TestCase
{
    use RefreshDatabase, BuildsFeeFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeSchool();
    }

    public static function pages(): array
    {
        return [
            'home' => ['site.home', 'Welcome to IDPS'],
            'about' => ['site.about', 'Vision &amp; Mission'],
            'academics' => ['site.academics', 'Teaching Methodology'],
            'admissions' => ['site.admissions', 'Admission Procedure'],
            'facilities' => ['site.facilities', 'Drinking Water &amp; Hygiene'],
            'student life' => ['site.student-life', 'Student Achievements'],
            'gallery' => ['site.gallery', 'Video Gallery'],
            'news' => ['site.news', 'Examination Notices'],
            'disclosure' => ['site.disclosure', 'UDISE+ Details'],
            'contact' => ['site.contact', 'Google Map'],
        ];
    }

    /** @dataProvider pages */
    public function test_page_renders_for_guests(string $route, string $expect): void
    {
        $this->get(route($route))->assertOk()->assertSee($expect, false);
    }

    public function test_admission_enquiry_is_saved_as_website_lead(): void
    {
        $this->from(route('site.admissions'))->post(route('site.enquire'), [
            'form' => 'admission',
            'student_name' => 'Test Child',
            'parent_name' => 'Test Parent',
            'phone' => '9876543210',
            'class' => 'UKG',
            'message' => 'Need transport',
            'anchor' => 'apply',
        ])->assertRedirect(route('site.admissions') . '#apply')->assertSessionHas('site_success');

        $row = AdmissionEnquiry::first();
        $this->assertSame('Test Child', $row->name);
        $this->assertSame('Website', $row->source);
        $this->assertSame('UKG', $row->class_applying_for);
        $this->assertStringContainsString('Test Parent', $row->remarks);
    }

    public function test_contact_message_is_saved_with_contact_source(): void
    {
        $this->from(route('site.contact'))->post(route('site.enquire'), [
            'form' => 'contact', 'parent_name' => 'Visitor', 'phone' => '+91 98765 43210', 'message' => 'Hello',
        ])->assertRedirect()->assertSessionHas('site_success');

        $this->assertSame('Website Contact', AdmissionEnquiry::first()->source);
    }

    public function test_invalid_and_bot_submissions_are_rejected(): void
    {
        $this->from(route('site.admissions'))->post(route('site.enquire'), ['form' => 'admission', 'parent_name' => 'X', 'phone' => 'abc'])
            ->assertSessionHasErrors(['student_name', 'phone']);

        $this->post(route('site.enquire'), ['form' => 'contact', 'parent_name' => 'Bot', 'phone' => '9876543210', 'message' => 'spam', 'website' => 'http://spam'])
            ->assertSessionHasErrors('website');

        $this->assertSame(0, AdmissionEnquiry::count());
    }

    public function test_active_notices_from_erp_replace_sample_news(): void
    {
        Notice::create(['school_id' => 1, 'title' => 'Real ERP Notice', 'description' => 'From the office', 'target_role' => 'all', 'published_date' => now()->toDateString(), 'is_active' => true]);

        $this->get(route('site.news'))->assertSee('Real ERP Notice')->assertDontSee('Inter-House Drawing Competition');
    }
}
