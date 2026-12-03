<?php

namespace App\Support;

/**
 * What the admin "Website Content" editor shows: every page of the public site,
 * its sections in page order, and the editable fields of each section.
 *
 * A field's `path` is a dotted path into the content store (App\Support\SiteContent);
 * the first segment is the stored group. Types:
 *   text, title ({braces} highlight), textarea, url, icon, number, date, toggle,
 *   select (options), lines (one item per line → list), image, file (PDF), repeater (fields).
 * A section's `visibility` key (e.g. "home.why") adds a Show/Hide switch.
 */
class SiteSchema
{
    public static function pages(): array
    {
        return [
            'global'       => ['label' => 'Global Settings', 'icon' => 'fa-sliders', 'route' => 'site.home', 'desc' => 'School identity, contact details, header, menu, ticker, footer and shared blocks.', 'sections' => self::global()],
            'home'         => ['label' => 'Home', 'icon' => 'fa-house', 'route' => 'site.home', 'desc' => 'Hero slider, counters and every homepage section.', 'sections' => self::home()],
            'about'        => ['label' => 'About Us', 'icon' => 'fa-school', 'route' => 'site.about', 'desc' => 'Introduction, history, vision, values, messages and faculty.', 'sections' => self::about()],
            'academics'    => ['label' => 'Academics', 'icon' => 'fa-book-open-reader', 'route' => 'site.academics', 'desc' => 'Programmes, teaching methodology, curriculum and assessment.', 'sections' => self::academics()],
            'admissions'   => ['label' => 'Admissions', 'icon' => 'fa-user-plus', 'route' => 'site.admissions', 'desc' => 'Admission open, procedure, eligibility, documents, fees, form and FAQs.', 'sections' => self::admissions()],
            'facilities'   => ['label' => 'Facilities', 'icon' => 'fa-building', 'route' => 'site.facilities', 'desc' => 'All campus facilities with photos and highlights.', 'sections' => self::facilities()],
            'student_life' => ['label' => 'Student Life', 'icon' => 'fa-children', 'route' => 'site.student-life', 'desc' => 'Activities, sports, events, celebrations and achievements.', 'sections' => self::studentLife()],
            'gallery'      => ['label' => 'Gallery', 'icon' => 'fa-images', 'route' => 'site.gallery', 'desc' => 'Photo gallery with categories and the video gallery.', 'sections' => self::gallery()],
            'news'         => ['label' => 'News & Events', 'icon' => 'fa-newspaper', 'route' => 'site.news', 'desc' => 'News, events, announcements, holidays and exam notices.', 'sections' => self::news()],
            'disclosure'   => ['label' => 'Mandatory Disclosure', 'icon' => 'fa-certificate', 'route' => 'site.disclosure', 'desc' => 'Recognition, certificates, UDISE+, infrastructure, teachers and documents.', 'sections' => self::disclosure()],
            'contact'      => ['label' => 'Contact Us', 'icon' => 'fa-envelope', 'route' => 'site.contact', 'desc' => 'Contact cards, contact form, map and admission enquiry.', 'sections' => self::contact()],
        ];
    }

    public static function page(string $key): ?array
    {
        return self::pages()[$key] ?? null;
    }

    public static function section(string $page, string $section): ?array
    {
        return self::page($page)['sections'][$section] ?? null;
    }

    // ── Field builders ───────────────────────────────────────────────────────

    private static function f(string $type, string $path, string $label, array $extra = []): array
    {
        return ['type' => $type, 'path' => $path, 'label' => $label] + $extra;
    }

    /** Eyebrow / title / text trio used by most section headings. */
    private static function heading(string $base, bool $text = true): array
    {
        $out = [
            self::f('text', "$base.eyebrow", 'Small heading (eyebrow)', ['width' => 'half']),
            self::f('title', "$base.title", 'Section title', ['width' => 'half']),
        ];
        if ($text) {
            $out[] = self::f('textarea', "$base.text", 'Intro text', ['rows' => 2]);
        }

        return $out;
    }

    private static function hero(string $page): array
    {
        return [
            'label' => 'Page Banner', 'icon' => 'fa-panorama', 'anchor' => '',
            'fields' => [
                self::f('text', "pages.$page.hero.title", 'Page title', ['width' => 'half']),
                self::f('image', "pages.$page.hero.image", 'Background image', ['width' => 'half']),
                self::f('textarea', "pages.$page.hero.text", 'Subtitle', ['rows' => 2]),
            ],
        ];
    }

    private static function sub(string $type, string $key, string $label, array $extra = []): array
    {
        return ['type' => $type, 'key' => $key, 'label' => $label] + $extra;
    }

    private static function labelValueRepeater(string $path, string $label): array
    {
        return self::f('repeater', $path, $label, ['item_label' => 'label', 'add_label' => 'Add row', 'fields' => [
            self::sub('text', 'label', 'Label', ['width' => 'half']),
            self::sub('text', 'value', 'Value', ['width' => 'half']),
        ]]);
    }

    private static function colorOptions(): array
    {
        return ['pink' => 'Pink', 'blue' => 'Blue', 'green' => 'Green', 'gold' => 'Gold'];
    }

    // ── Pages ────────────────────────────────────────────────────────────────

    private static function global(): array
    {
        $navFields = [];
        foreach (['home' => 'Home', 'about' => 'About Us', 'academics' => 'Academics', 'admissions' => 'Admissions', 'facilities' => 'Facilities', 'student-life' => 'Student Life', 'gallery' => 'Gallery', 'news' => 'News & Events', 'disclosure' => 'Disclosure', 'contact' => 'Contact'] as $k => $l) {
            $navFields[] = self::f('text', "nav.$k", "Menu label: $l", ['width' => 'third']);
            if ($k !== 'home') {
                $navFields[] = self::f('toggle', "visibility.nav.$k", "Show “{$l}” in menu", ['width' => 'third', 'default' => true]);
            }
        }

        return [
            'identity' => ['label' => 'School Identity', 'icon' => 'fa-id-badge', 'fields' => [
                self::f('text', 'school.short_name', 'Short name (logo text)', ['width' => 'half']),
                self::f('text', 'school.full_name', 'Full official name', ['width' => 'half']),
                self::f('text', 'school.tagline', 'Tagline / motto', ['width' => 'half']),
                self::f('text', 'school.classes', 'Classes offered (e.g. Nursery to Class VIII)', ['width' => 'half']),
                self::f('text', 'school.established', 'Year established', ['width' => 'third']),
                self::f('text', 'school.board', 'Board / affiliation', ['width' => 'third']),
                self::f('text', 'school.session', 'Admission session (e.g. 2027-28)', ['width' => 'third']),
                self::f('image', 'school.logo', 'Logo (leave empty for the built-in crest)', ['width' => 'half']),
                self::f('image', 'school.favicon', 'Browser tab icon (favicon)', ['width' => 'half']),
            ]],
            'contact' => ['label' => 'Contact Details', 'icon' => 'fa-address-book', 'help' => 'Used in the top bar, footer, contact page, call/WhatsApp buttons and enquiry blocks.', 'fields' => [
                self::f('textarea', 'school.address', 'Full address', ['rows' => 2]),
                self::f('text', 'school.phone', 'Main phone', ['width' => 'half']),
                self::f('text', 'school.phone_alt', 'Second phone', ['width' => 'half']),
                self::f('text', 'school.email', 'General email', ['width' => 'half']),
                self::f('text', 'school.admission_email', 'Admissions email', ['width' => 'half']),
                self::f('text', 'school.hours', 'School timings (top bar)', ['width' => 'half']),
                self::f('text', 'school.office_hours', 'Office hours', ['width' => 'half']),
                self::f('textarea', 'school.map_embed', 'Google Maps embed link', ['rows' => 2, 'help' => 'In Google Maps: Share → Embed a map → copy HTML, and paste it here (the link is extracted automatically).']),
            ]],
            'social' => ['label' => 'Social Media', 'icon' => 'fa-share-nodes', 'help' => 'Leave a field empty to hide that icon.', 'fields' => [
                self::f('url', 'school.social.facebook', 'Facebook page', ['width' => 'half']),
                self::f('url', 'school.social.instagram', 'Instagram', ['width' => 'half']),
                self::f('url', 'school.social.youtube', 'YouTube channel', ['width' => 'half']),
                self::f('url', 'school.social.twitter', 'X (Twitter)', ['width' => 'half']),
                self::f('url', 'school.social.linkedin', 'LinkedIn', ['width' => 'half']),
                self::f('url', 'school.social.whatsapp', 'WhatsApp link (https://wa.me/91XXXXXXXXXX)', ['width' => 'half']),
            ]],
            'header' => ['label' => 'Header & Navigation Menu', 'icon' => 'fa-bars', 'fields' => array_merge([
                self::f('text', 'site.header_cta_label', 'Header button text (empty = hide)', ['width' => 'half']),
                self::f('url', 'site.header_cta_link', 'Header button link', ['width' => 'half']),
                self::f('toggle', 'site.show_erp_login', 'Show ERP login link in top bar', ['width' => 'half']),
                self::f('text', 'site.erp_login_label', 'ERP login link text', ['width' => 'half']),
            ], $navFields)],
            'ticker' => ['label' => 'Announcement Ticker', 'icon' => 'fa-bullhorn', 'visibility' => 'global.ticker', 'help' => 'The scrolling strip below the header on every page.', 'fields' => [
                self::f('text', 'site.ticker_label', 'Label', ['width' => 'half']),
                self::f('lines', 'ticker', 'Messages (one per line)', ['rows' => 4]),
            ]],
            'contact_cta' => ['label' => 'Contact Banner (shared)', 'icon' => 'fa-handshake', 'visibility' => 'global.contact_cta', 'help' => 'The yellow “Get in Touch” banner near the bottom of most pages.', 'fields' => [
                self::f('text', 'contact_cta.eyebrow', 'Small heading', ['width' => 'half']),
                self::f('title', 'contact_cta.title', 'Title', ['width' => 'half']),
                self::f('textarea', 'contact_cta.text', 'Text', ['rows' => 2]),
                self::f('text', 'contact_cta.btn1_label', 'Button 1 text', ['width' => 'half']),
                self::f('url', 'contact_cta.btn1_link', 'Button 1 link', ['width' => 'half']),
                self::f('text', 'contact_cta.btn2_label', 'Button 2 text', ['width' => 'half']),
                self::f('url', 'contact_cta.btn2_link', 'Button 2 link', ['width' => 'half']),
                self::f('text', 'contact_cta.visit_label', '“Visit us” label', ['width' => 'half']),
            ]],
            'footer' => ['label' => 'Footer', 'icon' => 'fa-shoe-prints', 'fields' => [
                self::f('textarea', 'site.footer_about', 'About text (after the tagline)', ['rows' => 2]),
                self::f('text', 'site.footer_links_title', 'Column 2 title', ['width' => 'third']),
                self::f('text', 'site.footer_info_title', 'Column 3 title', ['width' => 'third']),
                self::f('text', 'site.footer_contact_title', 'Column 4 title', ['width' => 'third']),
                self::f('text', 'site.copyright', 'Copyright text', ['width' => 'half']),
            ]],
            'extras' => ['label' => 'Floating Buttons & Loader', 'icon' => 'fa-wand-magic-sparkles', 'fields' => [
                self::f('toggle', 'site.show_whatsapp', 'Show floating WhatsApp button', ['width' => 'half']),
                self::f('text', 'site.whatsapp_label', 'WhatsApp tooltip', ['width' => 'half']),
                self::f('toggle', 'site.show_call', 'Show floating Call button', ['width' => 'half']),
                self::f('text', 'site.call_label', 'Call tooltip', ['width' => 'half']),
                self::f('toggle', 'site.show_preloader', 'Show loading animation', ['width' => 'half']),
            ]],
            'seo' => ['label' => 'SEO & Defaults', 'icon' => 'fa-magnifying-glass', 'fields' => [
                self::f('textarea', 'site.meta_description', 'Search engine description', ['rows' => 2, 'max' => 300]),
                self::f('image', 'images.page_hero', 'Default page banner image', ['width' => 'half']),
                self::f('lines', 'classes_list', 'Classes in the enquiry form dropdown (one per line)', ['rows' => 6]),
            ]],
        ];
    }

    private static function home(): array
    {
        return [
            'hero' => ['label' => 'Hero Slider', 'icon' => 'fa-images', 'visibility' => 'home.hero', 'anchor' => '', 'fields' => [
                self::f('repeater', 'hero', 'Slides', ['item_label' => 'title', 'add_label' => 'Add slide', 'fields' => [
                    self::sub('text', 'eyebrow', 'Badge text', ['width' => 'half']),
                    self::sub('image', 'image', 'Background image', ['width' => 'half']),
                    self::sub('title', 'title', 'Headline'),
                    self::sub('textarea', 'text', 'Text', ['rows' => 2]),
                    self::sub('text', 'btn1_label', 'Button 1 text', ['width' => 'quarter']),
                    self::sub('url', 'btn1_link', 'Button 1 link', ['width' => 'quarter']),
                    self::sub('text', 'btn2_label', 'Button 2 text', ['width' => 'quarter']),
                    self::sub('url', 'btn2_link', 'Button 2 link', ['width' => 'quarter']),
                ]]),
            ]],
            'stats' => ['label' => 'Counters Strip', 'icon' => 'fa-chart-simple', 'visibility' => 'home.stats', 'anchor' => '', 'help' => 'Numbers animate; use only real, verified figures.', 'fields' => [
                self::f('repeater', 'stats', 'Counters', ['item_label' => 'label', 'add_label' => 'Add counter', 'max_items' => 4, 'fields' => [
                    self::sub('text', 'value', 'Number', ['width' => 'quarter']),
                    self::sub('text', 'suffix', 'Suffix (e.g. +)', ['width' => 'quarter']),
                    self::sub('text', 'label', 'Label', ['width' => 'quarter']),
                    self::sub('icon', 'icon', 'Icon', ['width' => 'quarter']),
                ]]),
            ]],
            'welcome' => ['label' => 'Welcome to IDPS', 'icon' => 'fa-hand', 'visibility' => 'home.welcome', 'anchor' => 'welcome', 'help' => 'The signature uses the Principal’s name and photo from About Us → Principal’s Message.', 'fields' => [
                self::f('text', 'pages.home.welcome.eyebrow', 'Small heading', ['width' => 'half']),
                self::f('toggle', 'pages.home.welcome.show_signature', 'Show Principal’s signature', ['width' => 'half']),
                self::f('textarea', 'pages.home.welcome.quote', 'Welcome quote', ['rows' => 3]),
            ]],
            'about' => ['label' => 'About School', 'icon' => 'fa-school', 'visibility' => 'home.about', 'anchor' => 'about', 'fields' => [
                self::f('text', 'pages.home.about.eyebrow', 'Small heading', ['width' => 'half']),
                self::f('title', 'pages.home.about.title', 'Title', ['width' => 'half']),
                self::f('textarea', 'about.intro', 'About text (also used on About Us page)', ['rows' => 4]),
                self::f('image', 'images.about', 'Main photo', ['width' => 'half']),
                self::f('image', 'images.about2', 'Small photo', ['width' => 'half']),
                self::f('text', 'pages.home.about.badge_title', 'Badge title', ['width' => 'half']),
                self::f('text', 'pages.home.about.badge_text', 'Badge text', ['width' => 'half']),
                self::f('repeater', 'pages.home.about.features', 'Feature highlights', ['item_label' => 'label', 'add_label' => 'Add highlight', 'fields' => [
                    self::sub('icon', 'icon', 'Icon', ['width' => 'half']),
                    self::sub('text', 'label', 'Text', ['width' => 'half']),
                ]]),
                self::f('text', 'pages.home.about.btn_label', 'Button text', ['width' => 'quarter']),
                self::f('url', 'pages.home.about.btn_link', 'Button link', ['width' => 'quarter']),
                self::f('text', 'pages.home.about.link_label', 'Second link text', ['width' => 'quarter']),
                self::f('url', 'pages.home.about.link_url', 'Second link URL', ['width' => 'quarter']),
            ]],
            'why' => ['label' => 'Why Choose Us', 'icon' => 'fa-thumbs-up', 'visibility' => 'home.why', 'anchor' => 'why', 'fields' => array_merge(self::heading('pages.home.why'), [
                self::f('repeater', 'why_choose', 'Reasons', ['item_label' => 'title', 'add_label' => 'Add reason', 'fields' => [
                    self::sub('icon', 'icon', 'Icon', ['width' => 'third']),
                    self::sub('text', 'title', 'Title', ['width' => 'two-thirds']),
                    self::sub('textarea', 'text', 'Description', ['rows' => 2]),
                ]]),
            ])],
            'academics' => ['label' => 'Academics Overview', 'icon' => 'fa-graduation-cap', 'visibility' => 'home.academics', 'anchor' => 'academics', 'help' => 'The three programme cards come from Academics → Our Programmes.', 'fields' => array_merge(self::heading('pages.home.academics'), [
                self::f('text', 'pages.home.academics.link_label', 'Card link text', ['width' => 'half']),
            ])],
            'facilities' => ['label' => 'Facilities Preview', 'icon' => 'fa-building', 'visibility' => 'home.facilities', 'anchor' => 'facilities', 'help' => 'The slider shows the facilities from the Facilities page.', 'fields' => self::heading('pages.home.facilities', false)],
            'admission_cta' => ['label' => 'Admission Banner', 'icon' => 'fa-bullhorn', 'visibility' => 'home.admission_cta', 'anchor' => '', 'fields' => [
                self::f('text', 'pages.home.admission_cta.badge', 'Badge', ['width' => 'half']),
                self::f('image', 'images.admission', 'Background image', ['width' => 'half']),
                self::f('title', 'pages.home.admission_cta.title', 'Title'),
                self::f('textarea', 'pages.home.admission_cta.text', 'Text', ['rows' => 2]),
                self::f('text', 'pages.home.admission_cta.btn1_label', 'Button 1 text', ['width' => 'quarter']),
                self::f('url', 'pages.home.admission_cta.btn1_link', 'Button 1 link', ['width' => 'quarter']),
                self::f('text', 'pages.home.admission_cta.btn2_label', 'Button 2 text', ['width' => 'quarter']),
                self::f('url', 'pages.home.admission_cta.btn2_link', 'Button 2 link', ['width' => 'quarter']),
                self::f('text', 'pages.home.admission_cta.card_title', 'Side card title', ['width' => 'half']),
                self::f('lines', 'pages.home.admission_cta.points', 'Side card points (one per line)', ['rows' => 5]),
            ]],
            'news' => ['label' => 'Latest News & Events', 'icon' => 'fa-newspaper', 'visibility' => 'home.news', 'anchor' => 'news', 'help' => 'News and events themselves are managed on the News & Events page (or the ERP notices / events).', 'fields' => array_merge(self::heading('pages.home.news', false), [
                self::f('text', 'pages.home.news.btn_label', '“View all” button', ['width' => 'third']),
                self::f('text', 'pages.home.news.events_title', 'Events column title', ['width' => 'third']),
                self::f('number', 'pages.home.news.count', 'News cards to show', ['width' => 'third', 'min' => 1, 'max' => 6]),
            ])],
            'testimonials' => ['label' => 'Testimonials', 'icon' => 'fa-quote-left', 'visibility' => 'home.testimonials', 'anchor' => 'testimonials', 'help' => 'Publish only genuine feedback, with the parent’s consent.', 'fields' => array_merge(self::heading('pages.home.testimonials', false), [
                self::f('repeater', 'testimonials', 'Testimonials', ['item_label' => 'name', 'add_label' => 'Add testimonial', 'fields' => [
                    self::sub('text', 'name', 'Name', ['width' => 'third']),
                    self::sub('text', 'role', 'Role (e.g. Parent of a Class III student)', ['width' => 'third']),
                    self::sub('number', 'rating', 'Stars (1–5)', ['width' => 'third', 'min' => 1, 'max' => 5]),
                    self::sub('textarea', 'text', 'Testimonial', ['rows' => 3]),
                    self::sub('image', 'photo', 'Photo (optional)', ['width' => 'half']),
                ]]),
            ])],
            'gallery' => ['label' => 'Photo Gallery Preview', 'icon' => 'fa-camera', 'visibility' => 'home.gallery', 'anchor' => 'gallery', 'help' => 'Shows the first photos from the Gallery page.', 'fields' => array_merge(self::heading('pages.home.gallery', false), [
                self::f('number', 'pages.home.gallery.count', 'Photos to show', ['width' => 'half', 'min' => 1, 'max' => 16]),
                self::f('text', 'pages.home.gallery.btn_label', 'Button text', ['width' => 'half']),
            ])],
        ];
    }

    private static function about(): array
    {
        $message = fn (string $who, string $label) => ['label' => $label, 'icon' => 'fa-user-tie', 'visibility' => "about.$who", 'anchor' => $who, 'fields' => [
            self::f('text', "pages.about.$who.eyebrow", 'Small heading', ['width' => 'half']),
            self::f('title', "pages.about.$who.heading", 'Title', ['width' => 'half']),
            self::f('text', "about.$who.name", 'Name', ['width' => 'third']),
            self::f('text', "about.$who.title", 'Designation', ['width' => 'third']),
            self::f('image', "images.$who", 'Photo', ['width' => 'third']),
            self::f('textarea', "about.$who.message", 'Message (blank line = new paragraph)', ['rows' => 7]),
        ]];

        return [
            'hero' => self::hero('about'),
            'intro' => ['label' => 'School Introduction', 'icon' => 'fa-school', 'visibility' => 'about.intro', 'anchor' => 'introduction', 'fields' => [
                self::f('text', 'pages.about.intro.eyebrow', 'Small heading', ['width' => 'half']),
                self::f('title', 'pages.about.intro.title', 'Title', ['width' => 'half']),
                self::f('textarea', 'about.intro', 'Introduction text (also on Home)', ['rows' => 4]),
                self::f('image', 'pages.about.intro.image', 'Main photo', ['width' => 'half']),
                self::f('image', 'pages.about.intro.image2', 'Small photo', ['width' => 'half']),
                self::f('text', 'pages.about.intro.badge_title', 'Badge title', ['width' => 'half']),
                self::f('text', 'pages.about.intro.badge_text', 'Badge text', ['width' => 'half']),
                self::f('lines', 'pages.about.intro.points', 'Key points (one per line)', ['rows' => 6]),
                self::f('text', 'pages.about.intro.btn_label', 'Button text', ['width' => 'half']),
                self::f('url', 'pages.about.intro.btn_link', 'Button link', ['width' => 'half']),
            ]],
            'history' => ['label' => 'Our History', 'icon' => 'fa-timeline', 'visibility' => 'about.history', 'anchor' => 'history', 'fields' => array_merge(self::heading('pages.about.history'), [
                self::f('repeater', 'about.history', 'Timeline milestones', ['item_label' => 'title', 'add_label' => 'Add milestone', 'fields' => [
                    self::sub('text', 'year', 'Year', ['width' => 'third']),
                    self::sub('text', 'title', 'Title', ['width' => 'two-thirds']),
                    self::sub('textarea', 'text', 'Description', ['rows' => 2]),
                ]]),
            ])],
            'vision' => ['label' => 'Vision & Mission', 'icon' => 'fa-eye', 'visibility' => 'about.vision', 'anchor' => 'vision', 'fields' => [
                self::f('text', 'pages.about.vision.eyebrow', 'Small heading', ['width' => 'half']),
                self::f('title', 'pages.about.vision.title', 'Title', ['width' => 'half']),
                self::f('text', 'pages.about.vision.vision_title', 'Vision card title', ['width' => 'half']),
                self::f('text', 'pages.about.vision.mission_title', 'Mission card title', ['width' => 'half']),
                self::f('textarea', 'about.vision', 'Vision statement', ['rows' => 3]),
                self::f('lines', 'about.mission', 'Mission points (one per line)', ['rows' => 5]),
            ]],
            'values' => ['label' => 'Core Values', 'icon' => 'fa-heart', 'visibility' => 'about.values', 'anchor' => 'values', 'fields' => array_merge(self::heading('pages.about.values', false), [
                self::f('repeater', 'about.values', 'Values', ['item_label' => 'title', 'add_label' => 'Add value', 'fields' => [
                    self::sub('icon', 'icon', 'Icon', ['width' => 'third']),
                    self::sub('text', 'title', 'Value', ['width' => 'third']),
                    self::sub('text', 'text', 'Short description', ['width' => 'third']),
                ]]),
            ])],
            'principal' => $message('principal', 'Principal’s Message'),
            'chairman' => $message('chairman', 'Chairman’s Message'),
            'faculty' => ['label' => 'Our Faculty', 'icon' => 'fa-chalkboard-user', 'visibility' => 'about.faculty', 'anchor' => 'faculty', 'fields' => array_merge(self::heading('pages.about.faculty'), [
                self::f('repeater', 'about.faculty', 'Teachers', ['item_label' => 'name', 'add_label' => 'Add teacher', 'fields' => [
                    self::sub('text', 'name', 'Name', ['width' => 'half']),
                    self::sub('text', 'role', 'Role / subject', ['width' => 'half']),
                    self::sub('text', 'qual', 'Qualification', ['width' => 'half']),
                    self::sub('image', 'photo', 'Photo (optional)', ['width' => 'half']),
                ]]),
            ])],
        ];
    }

    private static function academics(): array
    {
        $levels = [
            self::f('text', 'pages.academics.levels.eyebrow', 'Small heading', ['width' => 'third']),
            self::f('title', 'pages.academics.levels.title', 'Title', ['width' => 'third']),
            self::f('text', 'pages.academics.levels.btn_prefix', 'Button prefix (e.g. “Enquire for”)', ['width' => 'third']),
        ];
        foreach (['pre-primary' => 'Pre-Primary', 'primary' => 'Primary', 'upper-primary' => 'Upper Primary'] as $slug => $name) {
            $levels[] = ['type' => 'divider', 'label' => "$name Education"];
            $levels[] = self::f('text', "academics.$slug.title", 'Name', ['width' => 'third']);
            $levels[] = self::f('text', "academics.$slug.classes", 'Classes', ['width' => 'third']);
            $levels[] = self::f('text', "academics.$slug.age", 'Age group', ['width' => 'third']);
            $levels[] = self::f('icon', "academics.$slug.icon", 'Icon', ['width' => 'quarter']);
            $levels[] = self::f('select', "academics.$slug.color", 'Colour', ['width' => 'quarter', 'options' => self::colorOptions()]);
            $levels[] = self::f('image', "pages.academics.levels.image_$slug", 'Photo', ['width' => 'half']);
            $levels[] = self::f('textarea', "academics.$slug.text", 'Description', ['rows' => 3]);
            $levels[] = self::f('lines', "academics.$slug.points", 'Highlights (one per line)', ['rows' => 4]);
        }

        return [
            'hero' => self::hero('academics'),
            'levels' => ['label' => 'Our Programmes (Pre-Primary, Primary, Upper Primary)', 'icon' => 'fa-layer-group', 'visibility' => 'academics.levels', 'anchor' => 'levels', 'help' => 'Also used for the Academics cards on the Home page.', 'fields' => $levels],
            'methodology' => ['label' => 'Teaching Methodology', 'icon' => 'fa-lightbulb', 'visibility' => 'academics.methodology', 'anchor' => 'methodology', 'fields' => array_merge(self::heading('pages.academics.methodology'), [
                self::f('repeater', 'methodology', 'Methods', ['item_label' => 'title', 'add_label' => 'Add method', 'fields' => [
                    self::sub('icon', 'icon', 'Icon', ['width' => 'third']),
                    self::sub('text', 'title', 'Title', ['width' => 'two-thirds']),
                    self::sub('textarea', 'text', 'Description', ['rows' => 2]),
                ]]),
            ])],
            'curriculum' => ['label' => 'Curriculum', 'icon' => 'fa-table', 'visibility' => 'academics.curriculum', 'anchor' => 'curriculum', 'fields' => array_merge(self::heading('pages.academics.curriculum'), [
                self::f('repeater', 'curriculum', 'Curriculum table rows', ['item_label' => 'area', 'add_label' => 'Add learning area', 'fields' => [
                    self::sub('text', 'area', 'Learning area'),
                    self::sub('textarea', 'pre', 'Pre-Primary', ['rows' => 2, 'width' => 'third']),
                    self::sub('textarea', 'pri', 'Primary (I – V)', ['rows' => 2, 'width' => 'third']),
                    self::sub('textarea', 'up', 'Upper Primary (VI – VIII)', ['rows' => 2, 'width' => 'third']),
                ]]),
            ])],
            'assessment' => ['label' => 'Assessment & Examination', 'icon' => 'fa-clipboard-check', 'visibility' => 'academics.assessment', 'anchor' => 'assessment', 'fields' => array_merge(self::heading('pages.academics.assessment'), [
                self::f('repeater', 'assessment', 'Assessment steps', ['item_label' => 'title', 'add_label' => 'Add step', 'fields' => [
                    self::sub('text', 'title', 'Title'),
                    self::sub('textarea', 'text', 'Description', ['rows' => 2]),
                ]]),
                self::f('textarea', 'pages.academics.assessment.note', 'Note below the steps', ['rows' => 2]),
            ])],
        ];
    }

    private static function admissions(): array
    {
        return [
            'hero' => self::hero('admissions'),
            'open' => ['label' => 'Admission Open', 'icon' => 'fa-door-open', 'visibility' => 'admissions.open', 'anchor' => 'open', 'help' => 'Session, classes, hours and phone come from Global Settings.', 'fields' => [
                self::f('text', 'pages.admissions.open.badge', 'Badge', ['width' => 'half']),
                self::f('text', 'pages.admissions.open.stamp', 'Rotating stamp text', ['width' => 'half']),
                self::f('title', 'pages.admissions.open.title', 'Title'),
                self::f('textarea', 'pages.admissions.open.text', 'Text', ['rows' => 3]),
                self::f('image', 'pages.admissions.open.image', 'Photo', ['width' => 'half']),
                self::f('text', 'pages.admissions.open.btn1_label', 'Apply button text', ['width' => 'quarter']),
                self::f('text', 'pages.admissions.open.btn2_label', 'Call button text', ['width' => 'quarter']),
            ]],
            'procedure' => ['label' => 'Admission Procedure', 'icon' => 'fa-list-ol', 'visibility' => 'admissions.procedure', 'anchor' => 'procedure', 'fields' => array_merge(self::heading('pages.admissions.procedure', false), [
                self::f('repeater', 'admission.steps', 'Steps', ['item_label' => 'title', 'add_label' => 'Add step', 'max_items' => 6, 'fields' => [
                    self::sub('icon', 'icon', 'Icon', ['width' => 'third']),
                    self::sub('text', 'title', 'Title', ['width' => 'two-thirds']),
                    self::sub('textarea', 'text', 'Description', ['rows' => 2]),
                ]]),
            ])],
            'eligibility' => ['label' => 'Eligibility & Age Criteria', 'icon' => 'fa-cake-candles', 'visibility' => 'admissions.eligibility', 'anchor' => 'eligibility', 'fields' => [
                self::f('text', 'pages.admissions.eligibility.eyebrow', 'Small heading', ['width' => 'half']),
                self::f('title', 'pages.admissions.eligibility.title', 'Title', ['width' => 'half']),
                self::f('repeater', 'admission.eligibility', 'Age table', ['item_label' => 'class', 'add_label' => 'Add class', 'fields' => [
                    self::sub('text', 'class', 'Class', ['width' => 'half']),
                    self::sub('text', 'age', 'Minimum age', ['width' => 'half']),
                ]]),
                self::f('textarea', 'pages.admissions.eligibility.note', 'Note', ['rows' => 2]),
            ]],
            'documents' => ['label' => 'Required Documents', 'icon' => 'fa-file-lines', 'visibility' => 'admissions.documents', 'anchor' => 'documents', 'fields' => [
                self::f('text', 'pages.admissions.documents.eyebrow', 'Small heading', ['width' => 'half']),
                self::f('title', 'pages.admissions.documents.title', 'Title', ['width' => 'half']),
                self::f('lines', 'admission.documents', 'Documents (one per line)', ['rows' => 8]),
            ]],
            'fees' => ['label' => 'Fee Structure', 'icon' => 'fa-indian-rupee-sign', 'visibility' => 'admissions.fees', 'anchor' => 'fees', 'fields' => array_merge(self::heading('pages.admissions.fees'), [
                self::f('text', 'pages.admissions.fees.col_class', 'Column 1 heading', ['width' => 'quarter']),
                self::f('text', 'pages.admissions.fees.col_admission', 'Column 2 heading', ['width' => 'quarter']),
                self::f('text', 'pages.admissions.fees.col_monthly', 'Column 3 heading', ['width' => 'quarter']),
                self::f('text', 'pages.admissions.fees.col_annual', 'Column 4 heading', ['width' => 'quarter']),
                self::f('repeater', 'admission.fees', 'Fee rows', ['item_label' => 'class', 'add_label' => 'Add fee row', 'fields' => [
                    self::sub('text', 'class', 'Class group', ['width' => 'quarter']),
                    self::sub('text', 'admission', 'Admission fee', ['width' => 'quarter']),
                    self::sub('text', 'monthly', 'Monthly tuition', ['width' => 'quarter']),
                    self::sub('text', 'annual', 'Annual charges', ['width' => 'quarter']),
                ]]),
                self::f('textarea', 'admission.fee_note', 'Note below the table', ['rows' => 2]),
            ])],
            'apply' => ['label' => 'Online Enquiry / Apply Now', 'icon' => 'fa-paper-plane', 'visibility' => 'admissions.apply', 'anchor' => 'apply', 'help' => 'Submissions appear in Front Office → Admission Enquiries (source “Website”).', 'fields' => array_merge(self::heading('pages.admissions.apply'), [
                self::f('lines', 'pages.admissions.apply.points', 'Points (one per line)', ['rows' => 3]),
                self::f('text', 'pages.admissions.apply.form_title', 'Form title', ['width' => 'half']),
                self::f('text', 'pages.admissions.apply.helpdesk_title', 'Helpdesk card title', ['width' => 'half']),
            ])],
            'faq' => ['label' => 'FAQs', 'icon' => 'fa-circle-question', 'visibility' => 'admissions.faq', 'anchor' => 'faq', 'fields' => array_merge(self::heading('pages.admissions.faq', false), [
                self::f('repeater', 'faqs', 'Questions', ['item_label' => 'q', 'add_label' => 'Add question', 'fields' => [
                    self::sub('text', 'q', 'Question'),
                    self::sub('textarea', 'a', 'Answer', ['rows' => 3]),
                ]]),
            ])],
        ];
    }

    private static function facilities(): array
    {
        return [
            'hero' => self::hero('facilities'),
            'overview' => ['label' => 'Facilities at a Glance', 'icon' => 'fa-grip', 'visibility' => 'facilities.overview', 'anchor' => '', 'fields' => array_merge(self::heading('pages.facilities.overview', false), [
                self::f('text', 'pages.facilities.overview.item_label', 'Label before each number (e.g. “Facility”)', ['width' => 'half']),
            ])],
            'items' => ['label' => 'Facilities', 'icon' => 'fa-building', 'anchor' => '', 'help' => 'Each facility gets its own section on the Facilities page, a card in the Home slider and a menu entry.', 'fields' => [
                self::f('repeater', 'facilities', 'Facilities', ['item_label' => 'title', 'add_label' => 'Add facility', 'fields' => [
                    self::sub('text', 'title', 'Name', ['width' => 'third']),
                    self::sub('text', 'slug', 'Link name (auto)', ['width' => 'third', 'slug_from' => 'title']),
                    self::sub('icon', 'icon', 'Icon', ['width' => 'third']),
                    self::sub('textarea', 'text', 'Description', ['rows' => 3, 'width' => 'half']),
                    self::sub('image', 'image', 'Photo', ['width' => 'half']),
                    self::sub('lines', 'points', 'Highlights (one per line)', ['rows' => 4]),
                ]]),
            ]],
        ];
    }

    private static function studentLife(): array
    {
        return [
            'hero' => self::hero('student_life'),
            'overview' => ['label' => 'Overview', 'icon' => 'fa-grip', 'visibility' => 'student_life.overview', 'anchor' => '', 'fields' => self::heading('pages.student_life.overview')],
            'activities' => ['label' => 'Activities (Co-Curricular, Sports, Cultural, Celebrations, Competitions…)', 'icon' => 'fa-palette', 'anchor' => '', 'help' => 'Each activity becomes a section and a menu entry. The one with link name “achievements” links to the achievements band.', 'fields' => [
                self::f('repeater', 'student_life', 'Activities', ['item_label' => 'title', 'add_label' => 'Add activity', 'fields' => [
                    self::sub('text', 'title', 'Title', ['width' => 'third']),
                    self::sub('text', 'slug', 'Link name (auto)', ['width' => 'third', 'slug_from' => 'title']),
                    self::sub('icon', 'icon', 'Icon', ['width' => 'third']),
                    self::sub('textarea', 'text', 'Description', ['rows' => 2]),
                    self::sub('image', 'image', 'Main photo', ['width' => 'half']),
                    self::sub('image', 'image2', 'Second photo (optional)', ['width' => 'half']),
                    self::sub('lines', 'tags', 'Tags (one per line)', ['rows' => 3]),
                ]]),
            ]],
            'achievements' => ['label' => 'Student Achievements', 'icon' => 'fa-trophy', 'visibility' => 'student_life.achievements', 'anchor' => 'achievements', 'fields' => array_merge(self::heading('pages.student_life.achievements'), [
                self::f('text', 'pages.student_life.achievements.btn_label', 'Button text', ['width' => 'half']),
                self::f('url', 'pages.student_life.achievements.btn_link', 'Button link', ['width' => 'half']),
                self::f('repeater', 'achievements', 'Achievements', ['item_label' => 'title', 'add_label' => 'Add achievement', 'fields' => [
                    self::sub('text', 'title', 'Achievement', ['width' => 'half']),
                    self::sub('text', 'meta', 'Student · Class · Year', ['width' => 'half']),
                    self::sub('icon', 'icon', 'Icon', ['width' => 'half']),
                    self::sub('image', 'photo', 'Photo (optional, replaces icon)', ['width' => 'half']),
                ]]),
            ])],
        ];
    }

    private static function gallery(): array
    {
        return [
            'hero' => self::hero('gallery'),
            'photos' => ['label' => 'Photo Gallery', 'icon' => 'fa-images', 'visibility' => 'gallery.photos', 'anchor' => 'photos', 'help' => 'Filter buttons are created from the categories you use. The first photos also appear on the Home page.', 'fields' => array_merge(self::heading('pages.gallery.photos', false), [
                self::f('text', 'pages.gallery.photos.all_label', '“All” filter label', ['width' => 'half']),
                self::f('repeater', 'gallery', 'Photos', ['item_label' => 'title', 'add_label' => 'Add photo', 'layout' => 'grid', 'fields' => [
                    self::sub('image', 'image', 'Photo'),
                    self::sub('text', 'title', 'Caption', ['width' => 'half']),
                    self::sub('select', 'cat', 'Category', ['width' => 'half', 'options' => ['campus' => 'Campus', 'classroom' => 'Classroom', 'events' => 'Events', 'sports' => 'Sports'], 'allow_custom' => true]),
                ]]),
            ])],
            'videos' => ['label' => 'Video Gallery', 'icon' => 'fa-circle-play', 'visibility' => 'gallery.videos', 'anchor' => 'videos', 'fields' => array_merge(self::heading('pages.gallery.videos', false), [
                self::f('text', 'pages.gallery.videos.soon_label', 'Label when no video link', ['width' => 'half']),
                self::f('repeater', 'videos', 'Videos', ['item_label' => 'title', 'add_label' => 'Add video', 'fields' => [
                    self::sub('text', 'title', 'Title', ['width' => 'half']),
                    self::sub('url', 'youtube', 'YouTube link or video ID', ['width' => 'half']),
                    self::sub('image', 'thumb', 'Thumbnail (optional — YouTube’s is used if empty)'),
                ]]),
            ])],
        ];
    }

    private static function news(): array
    {
        $dated = fn (string $path, string $label, string $add) => self::f('repeater', $path, $label, ['item_label' => 'title', 'add_label' => $add, 'fields' => [
            self::sub('date', 'date', 'Date', ['width' => 'third']),
            self::sub('text', 'title', 'Text', ['width' => 'two-thirds']),
        ]]);

        return [
            'hero' => self::hero('news'),
            'news' => ['label' => 'School News', 'icon' => 'fa-newspaper', 'visibility' => 'news.news', 'anchor' => 'news', 'help' => 'When the ERP has active notices (Communicate → Notices), those are shown instead of these items.', 'fields' => array_merge(self::heading('pages.news.news', false), [
                self::f('repeater', 'news', 'News items', ['item_label' => 'title', 'add_label' => 'Add news', 'fields' => [
                    self::sub('date', 'date', 'Date', ['width' => 'third']),
                    self::sub('text', 'title', 'Headline', ['width' => 'two-thirds']),
                    self::sub('textarea', 'text', 'Summary', ['rows' => 2, 'width' => 'half']),
                    self::sub('image', 'image', 'Photo', ['width' => 'half']),
                ]]),
            ])],
            'events' => ['label' => 'Upcoming Events', 'icon' => 'fa-calendar-days', 'visibility' => 'news.events', 'anchor' => 'events', 'help' => 'Upcoming ERP events, when there are any, are shown instead of these items.', 'fields' => array_merge(self::heading('pages.news.events', false), [
                self::f('text', 'pages.news.events.empty', 'Message when there are no events'),
                self::f('repeater', 'events', 'Events', ['item_label' => 'title', 'add_label' => 'Add event', 'fields' => [
                    self::sub('date', 'date', 'Date', ['width' => 'quarter']),
                    self::sub('text', 'title', 'Event', ['width' => 'quarter']),
                    self::sub('text', 'location', 'Venue', ['width' => 'quarter']),
                    self::sub('text', 'time', 'Time', ['width' => 'quarter']),
                ]]),
            ])],
            'announcements' => ['label' => 'Announcements', 'icon' => 'fa-bullhorn', 'visibility' => 'news.announcements', 'anchor' => 'announcements', 'fields' => array_merge(self::heading('pages.news.announcements', false), [
                self::f('text', 'pages.news.announcements.board_title', 'Notice board title', ['width' => 'half']),
                $dated('announcements', 'Announcements', 'Add announcement'),
            ])],
            'holidays' => ['label' => 'Holidays', 'icon' => 'fa-umbrella-beach', 'visibility' => 'news.holidays', 'anchor' => 'holidays', 'fields' => array_merge(self::heading('pages.news.holidays', false), [
                self::f('text', 'pages.news.holidays.board_title', 'List title', ['width' => 'half']),
                $dated('holidays', 'Holidays', 'Add holiday'),
                self::f('textarea', 'pages.news.holidays.note', 'Note', ['rows' => 2]),
            ])],
            'exams' => ['label' => 'Examination Notices', 'icon' => 'fa-file-pen', 'visibility' => 'news.exams', 'anchor' => 'exams', 'fields' => array_merge(self::heading('pages.news.exams', false), [
                self::f('text', 'pages.news.exams.board_title', 'List title', ['width' => 'half']),
                $dated('exam_notices', 'Exam notices', 'Add notice'),
            ])],
        ];
    }

    private static function disclosure(): array
    {
        $block = fn (string $id, string $icon, array $fields) => ['label' => self::defaultTitle($id), 'icon' => $icon, 'visibility' => "disclosure.$id", 'anchor' => $id, 'fields' => array_merge(
            [self::f('text', "pages.disclosure.titles.$id", 'Block title')], $fields)];

        return [
            'hero' => self::hero('disclosure'),
            'recognition' => $block('recognition', 'fa-building-columns', [self::labelValueRepeater('disclosure.general', 'Recognition details')]),
            'certificates' => $block('certificates', 'fa-certificate', [
                self::f('repeater', 'disclosure.documents', 'Documents (all groups)', ['item_label' => 'title', 'add_label' => 'Add document', 'help' => 'Group “Recognition” or “Certificates” shows here; “Other” shows under Other Applicable Documents.', 'fields' => [
                    self::sub('text', 'title', 'Document name', ['width' => 'third']),
                    self::sub('select', 'group', 'Group', ['width' => 'third', 'options' => ['Recognition' => 'Recognition', 'Certificates' => 'Certificates', 'Other' => 'Other']]),
                    self::sub('file', 'file', 'PDF file', ['width' => 'third']),
                ]]),
            ]),
            'udise' => $block('udise', 'fa-id-card', [self::labelValueRepeater('disclosure.udise', 'UDISE+ details')]),
            'infrastructure' => $block('infrastructure', 'fa-school', [self::labelValueRepeater('disclosure.infrastructure', 'Infrastructure details')]),
            'teachers' => $block('teachers', 'fa-chalkboard-user', [self::labelValueRepeater('disclosure.teachers', 'Teacher details')]),
            'other' => $block('other', 'fa-folder-open', [
                self::f('textarea', 'pages.disclosure.note', 'Note below the documents', ['rows' => 2, 'help' => 'Add the documents themselves in School Certificates with group “Other”.']),
            ]),
        ];
    }

    private static function contact(): array
    {
        return [
            'hero' => self::hero('contact'),
            'info' => ['label' => 'Address, Phone & Email Cards', 'icon' => 'fa-address-card', 'visibility' => 'contact.info', 'anchor' => 'info', 'help' => 'The address, phones, emails and hours come from Global Settings → Contact Details.', 'fields' => [
                self::f('text', 'pages.contact.info.address_title', 'Address card title', ['width' => 'quarter']),
                self::f('text', 'pages.contact.info.phone_title', 'Phone card title', ['width' => 'quarter']),
                self::f('text', 'pages.contact.info.email_title', 'Email card title', ['width' => 'quarter']),
                self::f('text', 'pages.contact.info.hours_title', 'Hours card title', ['width' => 'quarter']),
                self::f('text', 'pages.contact.info.closed_note', 'Closed-day note', ['width' => 'half']),
            ]],
            'form' => ['label' => 'Contact Form', 'icon' => 'fa-message', 'visibility' => 'contact.form', 'anchor' => 'contact-form', 'help' => 'Messages appear in Front Office → Admission Enquiries (source “Website Contact”).', 'fields' => array_merge(self::heading('pages.contact.form'), [
                self::f('image', 'pages.contact.form.image', 'Photo', ['width' => 'half']),
                self::f('text', 'pages.contact.form.form_title', 'Form title', ['width' => 'half']),
            ])],
            'map' => ['label' => 'Google Map', 'icon' => 'fa-map-location-dot', 'visibility' => 'contact.map', 'anchor' => 'map', 'fields' => array_merge(self::heading('pages.contact.map', false), [
                self::f('textarea', 'school.map_embed', 'Google Maps embed link', ['rows' => 2, 'help' => 'Share → Embed a map → copy HTML, paste here.']),
            ])],
            'enquiry' => ['label' => 'Admission Enquiry', 'icon' => 'fa-user-plus', 'visibility' => 'contact.enquiry', 'anchor' => 'enquiry', 'fields' => array_merge(self::heading('pages.contact.enquiry'), [
                self::f('lines', 'pages.contact.enquiry.points', 'Points (one per line)', ['rows' => 3]),
                self::f('text', 'pages.contact.enquiry.btn_label', 'Button text', ['width' => 'third']),
                self::f('url', 'pages.contact.enquiry.btn_link', 'Button link', ['width' => 'third']),
                self::f('text', 'pages.contact.enquiry.form_title', 'Form title', ['width' => 'third']),
            ])],
        ];
    }

    private static function defaultTitle(string $id): string
    {
        return config('idps.pages.disclosure.titles.' . $id, ucfirst($id));
    }
}
