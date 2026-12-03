<?php

namespace App\Http\Controllers;

use App\Models\AdmissionEnquiry;
use App\Models\School;
use App\Support\SiteContent;
use App\Support\SiteContentEditor;
use App\Support\SiteSchema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Admin side of the public website: an overview, and a content editor for every
 * section of every page (driven by App\Support\SiteSchema). Saving is limited to
 * roles holding `website.manage` (see config/permissions.php).
 */
class SchoolWebsiteController extends Controller
{
    public function index()
    {
        $school = School::first();
        $pages = SiteSchema::pages();

        $enquiries = ['total' => 0, 'new' => 0, 'contact' => 0, 'latest' => collect()];
        if (Schema::hasTable('admission_enquiries')) {
            $q = fn () => AdmissionEnquiry::where('source', 'like', 'Website%');
            $enquiries = [
                'total' => $q()->count(),
                'new' => $q()->where('status', 'New')->count(),
                'contact' => $q()->where('source', 'Website Contact')->count(),
                'latest' => $q()->latest()->limit(6)->get(),
            ];
        }

        $sectionCount = collect($pages)->sum(fn ($p) => count($p['sections']));
        $hidden = collect($pages)->flatMap(fn ($p, $key) => collect($p['sections'])
            ->filter(fn ($s) => !empty($s['visibility']) && !SiteContent::get('visibility.' . $s['visibility'], true))
            ->map(fn ($s, $sk) => ['page' => $key, 'pageLabel' => $p['label'], 'section' => $sk, 'label' => $s['label']]))->values();

        return view('website.index', [
            'school' => $school,
            'pages' => $pages,
            'enquiries' => $enquiries,
            'sectionCount' => $sectionCount,
            'hidden' => $hidden,
            'lastUpdated' => SiteContent::lastUpdated(),
        ]);
    }

    /** All pages and their sections. */
    public function pages()
    {
        return view('website.pages', ['school' => School::first(), 'pages' => SiteSchema::pages()]);
    }

    public function content(string $page)
    {
        $schema = SiteSchema::page($page);
        abort_unless($schema, 404);

        $values = [];
        foreach ($schema['sections'] as $key => $section) {
            $values[$key] = SiteContentEditor::values($section);
        }

        return view('website.content', [
            'school' => School::first(),
            'pageKey' => $page,
            'page' => $schema,
            'pages' => SiteSchema::pages(),
            'values' => $values,
        ]);
    }

    public function save(Request $request, string $page, string $section)
    {
        $schema = SiteSchema::section($page, $section);
        abort_unless($schema, 404);

        $input = array_replace_recursive($request->input('f', []), $request->file('f', []));
        $visible = !empty($schema['visibility']) ? $request->boolean('visible') : null;

        $editor = new SiteContentEditor();
        $editor->save($schema, $input, $visible, $request->user()?->id);

        $redirect = redirect()->to(route('website.content', $page) . '#sec-' . $section)
            ->with('success', '“' . $schema['label'] . '” saved. The website is updated.');
        if ($editor->warnings) {
            $redirect->with('error', implode(' ', $editor->warnings));
        }

        return $redirect;
    }

    public function reset(Request $request, string $page, string $section)
    {
        $schema = SiteSchema::section($page, $section);
        abort_unless($schema, 404);

        (new SiteContentEditor())->reset($schema, $request->user()?->id);

        return redirect()->to(route('website.content', $page) . '#sec-' . $section)
            ->with('success', '“' . $schema['label'] . '” restored to its default content.');
    }

    // Older menu entries now open the matching part of the editor.
    public function slides()       { return redirect()->to(route('website.content', 'home') . '#sec-hero'); }
    public function facilities()   { return redirect()->to(route('website.content', 'facilities') . '#sec-items'); }
    public function testimonials() { return redirect()->to(route('website.content', 'home') . '#sec-testimonials'); }
    public function disclosure()   { return redirect()->route('website.content', 'disclosure'); }
}
