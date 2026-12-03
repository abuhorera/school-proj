<?php

namespace App\Http\Controllers;

use App\Models\AdmissionEnquiry;
use App\Models\Event;
use App\Models\Notice;
use App\Support\SiteContent;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Public-facing IDPS Bachhol website. Content: App\Support\SiteContent (config/idps.php + admin edits);
 * news / events come from the ERP notices & events tables when present.
 * Enquiry and contact forms are saved as admission enquiries (source "Website")
 * so the front office sees them in the ERP.
 */
class PublicSiteController extends Controller
{
    private const SCHOOL_ID = 1;

    public function home()
    {
        return view('site.home', [
            'news'   => array_slice($this->newsItems(), 0, 3),
            'events' => array_slice($this->eventItems(), 0, 3),
        ]);
    }

    public function about()       { return view('site.about'); }
    public function academics()   { return view('site.academics'); }
    public function admissions()  { return view('site.admissions'); }
    public function facilities()  { return view('site.facilities'); }
    public function studentLife() { return view('site.student-life'); }
    public function gallery()     { return view('site.gallery'); }
    public function disclosure()  { return view('site.disclosure'); }
    public function contact()     { return view('site.contact'); }

    public function news()
    {
        return view('site.news', [
            'news'          => $this->newsItems(),
            'events'        => $this->eventItems(),
            'announcements' => $this->announcementItems(),
            'holidays'      => SiteContent::get('holidays', []),
            'examNotices'   => SiteContent::get('exam_notices', []),
        ]);
    }

    public function enquire(Request $request)
    {
        $data = $request->validate([
            'form'         => 'required|in:admission,contact',
            'student_name' => 'required_if:form,admission|nullable|string|max:120',
            'parent_name'  => 'required|string|max:120',
            'phone'        => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'email'        => 'nullable|email|max:150',
            'class'        => 'nullable|string|max:40',
            'subject'      => 'nullable|string|max:150',
            'message'      => 'required_if:form,contact|nullable|string|max:2000',
            'anchor'       => 'nullable|alpha_dash|max:40',
            'website'      => 'nullable|size:0', // honeypot: bots fill it, people never see it
        ], [
            'student_name.required_if' => 'Please enter the student\'s name.',
            'phone.regex'              => 'Please enter a valid phone number.',
            'message.required_if'      => 'Please write your message.',
            'website.size'             => 'Your message could not be sent.',
        ]);

        $isAdmission = $data['form'] === 'admission';
        $remarks = trim(implode("\n", array_filter([
            $isAdmission ? 'Parent/Guardian: ' . $data['parent_name'] : null,
            !empty($data['subject']) ? 'Subject: ' . $data['subject'] : null,
            $data['message'] ?? null,
        ])));

        try {
            $row = [
                'school_id'          => self::SCHOOL_ID,
                'name'               => $isAdmission ? $data['student_name'] : $data['parent_name'],
                'phone'              => $data['phone'],
                'email'              => $data['email'] ?? null,
                'class_applying_for' => $data['class'] ?? null,
                'source'             => $isAdmission ? 'Website' : 'Website Contact',
                'status'             => 'New',
                'remarks'            => $remarks ?: null,
            ];
            if (Schema::hasColumn('admission_enquiries', 'parent_name')) {
                $row['parent_name'] = $data['parent_name'];
            }
            if (Schema::hasColumn('admission_enquiries', 'enquiry_date')) {
                $row['enquiry_date'] = now()->toDateString();
            }
            AdmissionEnquiry::create($row);
        } catch (\Throwable $e) {
            Log::error('Public site enquiry could not be saved', ['error' => $e->getMessage()]);
            return back()->withInput()->with('site_error', 'Sorry, we could not send your message right now. Please call the school office.');
        }

        $msg = $isAdmission
            ? 'Thank you! Your admission enquiry has been received. Our office will contact you soon.'
            : 'Thank you for reaching out! We will get back to you shortly.';

        $back = url()->previous();
        if (parse_url($back, PHP_URL_HOST) !== $request->getHost()) {
            $back = route($isAdmission ? 'site.admissions' : 'site.contact');
        }
        $anchor = $data['anchor'] ?? ($isAdmission ? 'apply' : 'contact-form');

        return redirect()->to(strtok($back, '#') . '#' . $anchor)
            ->with('site_success', $msg)->with('site_form', $data['form']);
    }

    /** News cards: active notices from the ERP, else config samples. */
    private function newsItems(): array
    {
        $items = [];
        try {
            if (Schema::hasTable('notices')) {
                $fallbackImages = array_column(SiteContent::get('news', []), 'image');
                foreach (Notice::where('school_id', self::SCHOOL_ID)->where('is_active', true)
                    ->whereIn('target_role', ['all', 'parents', 'students'])
                    ->orderByDesc('published_date')->limit(9)->get() as $i => $n) {
                    $items[] = [
                        'type'  => 'news',
                        'date'  => (string) $n->published_date,
                        'title' => $n->title,
                        'text'  => \Illuminate\Support\Str::limit(strip_tags((string) $n->description), 160),
                        'image' => $fallbackImages[$i % max(count($fallbackImages), 1)] ?? null,
                    ];
                }
            }
        } catch (\Throwable $e) {
            $items = [];
        }

        return $items ?: SiteContent::get('news', []);
    }

    /** Upcoming events from the ERP, else config samples. */
    private function eventItems(): array
    {
        $items = [];
        try {
            if (Schema::hasTable('events')) {
                foreach (Event::where('school_id', self::SCHOOL_ID)
                    ->whereDate('event_date', '>=', Carbon::today())
                    ->orderBy('event_date')->limit(8)->get() as $e) {
                    $items[] = [
                        'date'     => (string) $e->event_date,
                        'title'    => $e->title,
                        'location' => $e->location ?: 'School Campus',
                        'time'     => '',
                    ];
                }
            }
        } catch (\Throwable $e) {
            $items = [];
        }

        return $items ?: SiteContent::get('events', []);
    }

    private function announcementItems(): array
    {
        return SiteContent::get('announcements', []);
    }
}
