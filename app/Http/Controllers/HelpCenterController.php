<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\KbCategory;
use App\Models\KbArticle;
use App\Models\AiChatConversation;
use App\Models\Student;
use App\Models\FeePayment;
use App\Models\Attendance;
use App\Models\TransportRoute;
use App\Models\HostelRoom;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\Ai\AiUsageTracker;
use App\Services\Ai\ErpAiToolbox;
use App\Services\Ai\ErpFeatureManual;
use App\Services\Ai\ErpReportService;
use App\Services\Ai\GeminiClient;
use App\Services\Ai\IncomeReportService;
use App\Services\Ai\PiiSanitizer;
use App\Services\Ai\SimpleXlsx;
use App\Services\Ai\StaffExcelImportService;
use App\Services\Ai\StudentExcelImportService;

class HelpCenterController extends Controller
{
    // =========================================================================
    // 1. ARTICLES / HELP CENTER HUB
    // =========================================================================
    public function articles(Request $request)
    {
        $query = KbArticle::with('category');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('excerpt', 'like', "%{$s}%")
                  ->orWhere('content', 'like', "%{$s}%")
                  ->orWhere('tags', 'like', "%{$s}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $articles = $query->orderBy('is_pinned', 'desc')->latest()->paginate(10)->withQueryString();
        $categories = KbCategory::withCount('articles')->orderBy('sort_order')->get();
        $totalArticles = KbArticle::count();

        return view('help_center.articles', compact('articles', 'categories', 'totalArticles'));
    }

    public function showArticle($id)
    {
        $article = KbArticle::with('category')->findOrFail($id);
        $article->increment('views_count');

        $relatedArticles = KbArticle::where('category_id', $article->category_id)
            ->where('id', '!=', $article->id)
            ->take(4)
            ->get();

        return view('help_center.article_show', compact('article', 'relatedArticles'));
    }

    public function createArticle()
    {
        $categories = KbCategory::where('is_active', true)->orderBy('name')->get();
        return view('help_center.article_create', compact('categories'));
    }

    public function storeArticle(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'nullable|exists:kb_categories,id',
            'content' => 'required|string',
        ]);

        $slug = Str::slug($request->title) . '-' . rand(100, 999);
        $categoryId = $request->category_id;
        if (!$categoryId) {
            $firstCat = KbCategory::first();
            $categoryId = $firstCat ? $firstCat->id : null;
        }

        $article = KbArticle::create([
            'title' => $request->title,
            'slug' => $slug,
            'category_id' => $categoryId,
            'excerpt' => $request->excerpt ?: Str::limit(strip_tags($request->content), 150),
            'content' => $request->content,
            'status' => $request->status ?: 'Published',
            'visibility' => $request->visibility ?: 'Public',
            'tags' => $request->tags,
            'is_pinned' => $request->has('is_pinned'),
            'is_published' => ($request->status ?? 'Published') === 'Published',
            'views_count' => 0,
            'helpful_count' => 0,
        ]);

        return redirect()->route('school.help-center.articles')->with('success', "Article '{$article->title}' published successfully!");
    }

    public function editArticle($id)
    {
        $article = KbArticle::findOrFail($id);
        $categories = KbCategory::where('is_active', true)->orderBy('name')->get();
        return view('help_center.article_edit', compact('article', 'categories'));
    }

    public function updateArticle(Request $request, $id)
    {
        $article = KbArticle::findOrFail($id);

        $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'nullable|exists:kb_categories,id',
            'content' => 'required|string',
        ]);

        $categoryId = $request->category_id;
        if (!$categoryId) {
            $categoryId = $article->category_id ?: (KbCategory::first()->id ?? null);
        }

        $article->update([
            'title' => $request->title,
            'category_id' => $categoryId,
            'excerpt' => $request->excerpt ?: Str::limit(strip_tags($request->content), 150),
            'content' => $request->content,
            'status' => $request->status ?: $article->status,
            'visibility' => $request->visibility ?: $article->visibility,
            'tags' => $request->tags,
            'is_pinned' => $request->has('is_pinned'),
            'is_published' => ($request->status ?? $article->status) === 'Published',
        ]);

        return redirect()->route('school.help-center.articles')->with('success', "Article '{$article->title}' updated successfully!");
    }

    public function destroyArticle($id)
    {
        $article = KbArticle::findOrFail($id);
        $title = $article->title;
        $article->delete();

        return redirect()->route('school.help-center.articles')->with('success', "Article '{$title}' deleted.");
    }

    // =========================================================================
    // 2. CATEGORIES
    // =========================================================================
    public function categories()
    {
        $categories = KbCategory::withCount('articles')->orderBy('sort_order')->get();
        $schoolCategories = $categories;
        return view('help_center.categories', compact('categories', 'schoolCategories'));
    }

    public function createCategory()
    {
        $parents = KbCategory::whereNull('parent_id')->orderBy('name')->get();
        $parentCategories = $parents;
        return view('help_center.category_create', compact('parents', 'parentCategories'));
    }

    public function storeCategory(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:150',
        ]);

        $cat = KbCategory::create([
            'name' => $request->name,
            'parent_id' => $request->parent_id,
            'icon' => $request->icon ?: 'fa-book',
            'description' => $request->description,
            'visibility' => $request->visibility ?: 'Public',
            'sort_order' => $request->sort_order ?: (KbCategory::count() + 1),
            'is_active' => $request->has('is_active') || $request->is_active == '1',
        ]);

        return redirect()->route('school.help-center.categories')->with('success', "Category '{$cat->name}' created successfully!");
    }

    public function editCategory($id)
    {
        $category = KbCategory::findOrFail($id);
        $parents = KbCategory::whereNull('parent_id')->where('id', '!=', $id)->orderBy('name')->get();
        $parentCategories = $parents;
        return view('help_center.category_edit', compact('category', 'parents', 'parentCategories'));
    }

    public function updateCategory(Request $request, $id)
    {
        $category = KbCategory::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:150',
        ]);

        $category->update([
            'name' => $request->name,
            'parent_id' => $request->parent_id,
            'icon' => $request->icon ?: $category->icon,
            'description' => $request->description,
            'visibility' => $request->visibility ?: $category->visibility,
            'sort_order' => $request->sort_order ?: $category->sort_order,
            'is_active' => $request->has('is_active') || $request->is_active == '1',
        ]);

        return redirect()->route('school.help-center.categories')->with('success', "Category '{$category->name}' updated successfully!");
    }

    public function destroyCategory($id)
    {
        $category = KbCategory::findOrFail($id);
        $name = $category->name;
        $category->delete();

        return redirect()->route('school.help-center.categories')->with('success', "Category '{$name}' deleted.");
    }

    // =========================================================================
    // 3. AI CHATBOT / ASSISTANT
    // =========================================================================
    public function chatbot()
    {
        $conversations = AiChatConversation::latest()->get();
        $totalStudents = Student::count();
        $todayDate = Carbon::today()->format('d M Y');
        $gemini = app(GeminiClient::class);
        $aiEnabled = $gemini->isAvailable();
        $aiModel = $gemini->model();
        $usageSummary = app(AiUsageTracker::class)->summaryFor(auth()->user());

        return view('help_center.chatbot', compact(
            'conversations',
            'totalStudents',
            'todayDate',
            'aiEnabled',
            'aiModel',
            'usageSummary'
        ));
    }

    public function downloadStudentImportTemplate(StudentExcelImportService $importer)
    {
        abort_unless(
            $importer->canImport(auth()->user()),
            403,
            'Only authorized staff with student creation access can download this template.'
        );

        $binary = $importer->buildTemplateWorkbook();

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="student_import_template.xlsx"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function downloadStaffImportTemplate(StaffExcelImportService $importer)
    {
        abort_unless(
            $importer->canImport(auth()->user()),
            403,
            'Only authorized staff with HR creation access can download this template.'
        );

        $binary = $importer->buildTemplateWorkbook();

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="staff_import_template.xlsx"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function downloadIncomeReport(Request $request, IncomeReportService $reportService)
    {
        abort_unless(
            $reportService->canGenerate(auth()->user()),
            403,
            'Only authorized staff with Accounts or Fee visibility can download the Income Report.'
        );

        $from = $request->query('from');
        $to = $request->query('to');
        $period = $reportService->resolvePeriod($from, $to);
        $binary = $reportService->buildWorkbook($from, $to);
        $filename = "income_report_{$period['from']}_to_{$period['to']}.xlsx";

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function downloadErpReport(Request $request, string $type, ErpReportService $reportService)
    {
        abort_unless(
            $reportService->canGenerate(auth()->user(), $type),
            403,
            'Only authorized users can download this report.'
        );

        $built = $reportService->buildWorkbook(auth()->user(), $type, [
            'date_from' => $request->query('from'),
            'to' => $request->query('to'),
            'date_to' => $request->query('to'),
            'class_name' => $request->query('class_name'),
            'exam_name' => $request->query('exam_name'),
            'scope' => $request->query('scope'),
        ]);

        return response($built['binary'], 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$built['filename']}\"",
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function chatbotMessage(Request $request)
    {
        $userMsg = trim((string) $request->input('message', ''));
        $hasFile = $request->hasFile('file');

        if (empty($userMsg) && !$hasFile) {
            return response()->json(['success' => false, 'reply' => 'Please provide a question or upload an Excel file.', 'response' => 'Please provide a question or upload an Excel file.']);
        }

        if ($hasFile) {
            $request->validate([
                'file' => 'file|mimes:xlsx,csv,txt|max:5120',
            ]);
        }

        $user = auth()->user();
        $gemini = app(GeminiClient::class);
        $tracker = app(AiUsageTracker::class);

        if (!$hasFile && $gemini->isAvailable() && !$tracker->hasRemainingQuota($user)) {
            $msg = 'Daily AI token limit reached. Please try again tomorrow or contact your school administrator.';
            return response()->json([
                'success' => false,
                'reply' => $msg,
                'response' => $msg,
                'usage' => $tracker->summaryFor($user),
            ], 429);
        }

        // Load existing conversation before generating so multi-turn context can be passed.
        $convId = $request->input('conversation_id');
        $conversation = $convId ? AiChatConversation::find($convId) : null;

        if ($hasFile) {
            $uploaded = $request->file('file');
            $isStaffUpload = $this->shouldRouteUploadToStaff($uploaded, $userMsg);
            $importResult = $isStaffUpload
                ? app(StaffExcelImportService::class)->importFromFile($uploaded, $user)
                : app(StudentExcelImportService::class)->importFromFile($uploaded, $user);
            $reply = $importResult['reply'];
            $storedUserMsg = '📎 ' . $uploaded->getClientOriginalName() . ($userMsg !== '' ? "\n{$userMsg}" : '');
        } else {
            $reply = $this->generateAiResponse($userMsg, $conversation?->messages_json ?? []);
            $storedUserMsg = $userMsg;
        }

        if ($conversation) {
            $msgs = $conversation->messages_json ?? [];
            $msgs[] = ['sender' => 'user', 'role' => 'user', 'text' => $storedUserMsg, 'content' => $storedUserMsg];
            $msgs[] = ['sender' => 'ai', 'role' => 'assistant', 'text' => $reply, 'content' => $reply];
            $conversation->update([
                'last_message' => Str::limit($reply, 100),
                'messages_json' => $msgs,
            ]);
        } else {
            $conversation = AiChatConversation::create([
                'title' => Str::limit($storedUserMsg, 35),
                'last_message' => Str::limit($reply, 100),
                'messages_json' => [
                    ['sender' => 'user', 'role' => 'user', 'text' => $storedUserMsg, 'content' => $storedUserMsg],
                    ['sender' => 'ai', 'role' => 'assistant', 'text' => $reply, 'content' => $reply]
                ]
            ]);
        }

        return response()->json([
            'success' => true,
            'reply' => $reply,
            'response' => $reply,
            'conversation_id' => $conversation->id,
            'timestamp' => Carbon::now()->format('h:i A'),
            'usage' => $tracker->summaryFor($user),
        ]);
    }

    private function generateAiResponse($query, array $history = [])
    {
        $gemini = app(GeminiClient::class);
        if (!$gemini->isAvailable()) {
            return $this->generateRuleBasedResponse((string) $query);
        }

        $user = auth()->user();
        $tracker = app(AiUsageTracker::class);
        $toolbox = app(ErpAiToolbox::class);
        $startedAt = microtime(true);

        try {
            $contents = [];
            foreach (array_slice($history, -10) as $turn) {
                $content = trim((string) ($turn['content'] ?? $turn['text'] ?? ''));
                if ($content === '') {
                    continue;
                }
                $role = (($turn['role'] ?? $turn['sender'] ?? 'user') === 'user') ? 'user' : 'model';
                $contents[] = [
                    'role' => $role,
                    'parts' => [['text' => PiiSanitizer::scrub($content)]],
                ];
            }

            $contents[] = [
                'role' => 'user',
                'parts' => [['text' => PiiSanitizer::scrub((string) $query)]],
            ];

            $systemInstruction = implode("\n", [
                'You are the School ERP AI Assistant.',
                'Always use the provided tools when asked about live school attendance, fees, student strength, staff leaves, front office/visitors, exams, upcoming events, transport, hostel, inventory/labs, or knowledge base articles.',
                'When asked about a specific student, parent/guardian name, student attendance, fee dues, fee defaulters, payment mode breakdown, specific staff/teacher, pending leave requests, teacher timetable, student exam marks, class result summary, admission enquiries/complaints, or student transport/hostel allocation, ALWAYS call the corresponding lookup tool (such as search_student_profile, list_students, list_staff, list_classes_and_subjects, list_exam_schedules, get_library_status, get_student_fee_dues, search_staff_profile, get_student_exam_marks, etc.).',
                'When the user asks for the names or list of students (e.g., "students ka naam batao", "Class 7 ke students dikhao"), call list_students cleanly and never ask for a specific name first unless they want one student profile. When asked for teacher/staff names, call list_staff.',
                'When the user asks to generate/create/download an Excel file or format to import students, call prepare_student_import_excel and include its exact markdown_link in your reply.',
                'When the user asks to generate/create/download an Excel file or format to import staff or teachers, call prepare_staff_import_excel and include its exact markdown_link in your reply.',
                'When the user asks to generate/build/show an Income Report (for this month or a specific date range), call generate_income_report (or generate_erp_report with report_type=income) and include the head-wise income, fee breakdown, net balance, AND the exact downloadable Excel markdown_link returned by the tool.',
                'When the user asks to generate/create/export ANY other ERP report (fee_defaulters, expenses, fee_collections, student_attendance, exam_results, staff_attendance_leave, payroll, admission_leads, transport_hostel, inventory_canteen), ALWAYS call generate_erp_report with the matching report_type and include the exact summary + downloadable Excel markdown_link.',
                'When asked for a student\'s parent/father/mother/emergency contact number: if search_student_profile returns a [[PHONE_TOKEN_...]] placeholder (School Admin verified), include that exact token verbatim in your reply so the server substitutes it locally; otherwise (non-admin), state that phone numbers are restricted to School Admin and provide the Student Profile link.',
                'When asked "how to" / "kaise" perform ANY task, where a menu or option is located (e.g. Student ID Cards, Certificates, Fee POS, Attendance, TC, Marksheet, Library, Transport), or about software limits/capacity (such as how many teachers can be added), ALWAYS call get_erp_how_to_guide first and ONLY state the exact sidebar_path, submenus, buttons, and steps returned by the tool — NEVER invent menu names or generic paths.',
                'Answer ONLY what the user directly asked, concisely and accurately. Include clickable markdown profile/page links returned by tools when helpful. Do NOT add extra unrequested counts, navigation paths, or unrelated steps unless the user specifically asks for them.',
                'Never invent numbers, names, marks, or facts. If a tool returns zero, empty results, no matching record, or an unauthorized error, state that clearly.',
                'Match the user language (English, Hindi, or Hinglish).',
            ]);

            $toolDownloadLinks = [];
            $result = $gemini->chatWithTools(
                $contents,
                $systemInstruction,
                $toolbox->declarationsFor($user),
                function (string $name, array $args) use ($toolbox, $user, &$toolDownloadLinks) {
                    $res = $toolbox->execute($user, $name, $args);
                    if (is_array($res) && !empty($res['download_url']) && !empty($res['markdown_link'])) {
                        $toolDownloadLinks[$res['download_url']] = $res['markdown_link'];
                    }

                    return $res;
                },
                ['temperature' => 0.2, 'max_output_tokens' => 700]
            );

            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            $tracker->record($user, 'help_center', 'chatbot', $result['model'], $result['usage'], $latencyMs, 'success');

            if ($result['text'] !== '') {
                $replyText = $toolbox->hydrateAdminPhoneTokens($result['text'], $user);
                foreach ($toolDownloadLinks as $url => $mdLink) {
                    if (!str_contains($replyText, $url)) {
                        $replyText .= "\n\n" . $mdLink;
                    }
                }

                return $replyText;
            }
        } catch (\Throwable $e) {
            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            $tracker->record($user, 'help_center', 'chatbot', $gemini->model(), [], $latencyMs, 'error', $e->getMessage());
            Log::warning('Gemini chatbot fallback triggered', ['error' => $e->getMessage()]);
        }

        return $this->generateRuleBasedResponse((string) $query);
    }

    private function generateRuleBasedResponse(string $query): string
    {
        $q = strtolower($query);

        // These answers used to be written out in full with invented figures: a 96% / 4%
        // attendance split derived from a made-up ratio, "Total Collected: ₹4,82,500,
        // Collection Rate 81.7%", a 53/47 gender split, two named holidays and a "Fleet
        // Punctuality: 98.4%". None of it came from the database, and a reader had no way
        // to tell. Each answer is now read from the tables, and says so plainly when there
        // is nothing recorded.
        $metrics = app(\App\Services\DashboardMetrics::class);

        // Income Report Request (head-wise + fees + downloadable Excel)
        if ((str_contains($q, 'income') || str_contains($q, 'revenue') || str_contains($q, 'aamdani'))
            && (str_contains($q, 'report') || str_contains($q, 'excel') || str_contains($q, 'banao') || str_contains($q, 'generate') || str_contains($q, 'summary') || str_contains($q, 'statement'))) {
            $reportService = app(IncomeReportService::class);
            if (!$reportService->canGenerate(auth()->user())) {
                return '🚫 Aapko Income Report generate ya download karne ki permission nahi hai (Accounts ya Fee access zaruri hai).';
            }

            return $reportService->formatAsMarkdown();
        }

        // Unified ERP Report Request (when asking explicitly for a report / excel / sheet)
        if (str_contains($q, 'report') || str_contains($q, 'excel') || str_contains($q, 'xlsx') || str_contains($q, 'broadsheet')) {
            $reportSvc = app(ErpReportService::class);
            $matchedType = match (true) {
                str_contains($q, 'defaulter') || (str_contains($q, 'pending') && str_contains($q, 'fee')) || (str_contains($q, 'due') && str_contains($q, 'fee')) => 'fee_defaulters',
                str_contains($q, 'expense') || str_contains($q, 'kharcha') => 'expenses',
                str_contains($q, 'collection') && str_contains($q, 'fee') => 'fee_collections',
                (str_contains($q, 'staff') || str_contains($q, 'teacher')) && (str_contains($q, 'attendance') || str_contains($q, 'leave')) => 'staff_attendance_leave',
                str_contains($q, 'payroll') || str_contains($q, 'salary') => 'payroll',
                str_contains($q, 'attendance') || str_contains($q, '75%') => 'student_attendance',
                str_contains($q, 'exam') || str_contains($q, 'result') || str_contains($q, 'broadsheet') || str_contains($q, 'mark') => 'exam_results',
                str_contains($q, 'lead') || str_contains($q, 'enquir') || str_contains($q, 'admission') => 'admission_leads',
                str_contains($q, 'transport') || str_contains($q, 'bus') || str_contains($q, 'hostel') => 'transport_hostel',
                str_contains($q, 'inventory') || str_contains($q, 'stock') || str_contains($q, 'canteen') || str_contains($q, 'wallet') => 'inventory_canteen',
                default => null,
            };

            if ($matchedType !== null) {
                return $reportSvc->formatAsMarkdown(auth()->user(), $matchedType);
            }
        }

        // Attendance Query
        if (str_contains($q, 'attendance') || str_contains($q, 'present') || str_contains($q, 'absent') || str_contains($q, 'अनुपस्थित') || str_contains($q, 'उपस्थित')) {
            $today = $metrics->attendanceToday();

            if ($today['marked'] === 0) {
                return "📊 **Today's Attendance (" . date('d M Y') . "):**\n\nNo student attendance has been marked yet today.";
            }

            return "📊 **Today's Attendance Summary (" . date('d M Y') . "):**\n- **Marked:** {$today['marked']}\n- **Present:** {$today['present']} ({$today['rate']}%)\n- **Absent:** {$today['absent']}";
        }

        // Fees / Collection Query
        if (str_contains($q, 'fee') || str_contains($q, 'collection') || str_contains($q, 'due') || str_contains($q, 'payment') || str_contains($q, 'फीस') || str_contains($q, 'बकाया')) {
            $month = $metrics->netIncomeThisMonth();
            $collected = number_format($metrics->collectedToday(), 2);
            $owed = number_format($metrics->feesDue(), 2);
            $in = number_format($month['income'], 2);

            return "💰 **" . date('F Y') . " Fee Overview:**\n- **Collected today:** ₹{$collected}\n- **Income this month:** ₹{$in}\n- **Still owed across all sessions:** ₹{$owed}";
        }

        // Staff/Teacher Excel Import Template Request
        if ((str_contains($q, 'excel') || str_contains($q, 'csv') || str_contains($q, 'sheet') || str_contains($q, 'import') || str_contains($q, 'template')) && (str_contains($q, 'staff') || str_contains($q, 'teacher'))) {
            if (!app(StaffExcelImportService::class)->canImport(auth()->user())) {
                return '🚫 Aapko staff/teacher import template download ya import karne ki permission nahi hai.';
            }

            $url = route('school.help-center.chatbot.staff-template', [], false);
            return "👩‍🏫 **Staff / Teacher Import Excel Template Ready Hai!**\n\n"
                . "[📥 Download Staff/Teacher Import Excel (.xlsx)]({$url})\n\n"
                . "**Required Columns (* zaruri):** `first_name*`, `email*`, `designation*`, `department*`\n"
                . "**Optional Columns:** `last_name`, `employee_id`, `phone`, `qualification`, `joining_date` (`YYYY-MM-DD`), `basic_salary`, `create_login` (`Yes`/`No`)\n\n"
                . "File fill karne ke baad **📎 Attach** button se upload karein — main validate karke database me import kar dunga!";
        }

        // Student Excel Import Template Request
        if ((str_contains($q, 'excel') || str_contains($q, 'csv') || str_contains($q, 'sheet') || str_contains($q, 'import') || str_contains($q, 'template')) && str_contains($q, 'student')) {
            if (!app(StudentExcelImportService::class)->canImport(auth()->user())) {
                return '🚫 Aapko student import template download ya students import karne ki permission nahi hai.';
            }

            $url = route('school.help-center.chatbot.student-template', [], false);
            return "📊 **Student Import Excel Template Ready Hai!**\n\n"
                . "[📥 Download Student Import Excel (.xlsx)]({$url})\n\n"
                . "**Required Columns (* zaruri):** `first_name*`, `class_name*`, `section_name*`, `roll_no*`, `gender*`, `date_of_birth*` (`YYYY-MM-DD`), `father_name*`, `father_phone*`\n"
                . "**Optional Columns:** `last_name`, `admission_no` (blank chhodne par auto-generate hoga), `mother_name`, `parent_email`, `address`\n\n"
                . "File fill karne ke baad niche **📎 Attach Excel** button se upload karke send karein — main validate karke database me import kar dunga!";
        }

        // How-to: Student Admission Query (checked before general student strength count)
        if (str_contains($q, 'admit') || str_contains($q, 'admission') || (str_contains($q, 'how') && str_contains($q, 'student'))) {
            return "🎓 **How to Admit a New Student:**\n"
                . "1. Open **Student Information** → **Student Admission** (or click **+ Quick Action** → **Add Student** in the top bar).\n"
                . "2. **Academic Tab:** Check the auto-generated Admission No, select **Class**, **Section**, **Academic Session**, and optional **Fee Group**.\n"
                . "3. **Personal Tab:** Fill in student name, gender, date of birth, category, house, and upload photo.\n"
                . "4. **Parents Tab:** Enter father/mother/guardian details and contact info.\n"
                . "5. **Health & Other Tabs:** Add any optional notes and submit to complete admission.\n\n"
                . "_Tip: For enquiries before admission, use **Front Office** → **Admission Enquiries**._";
        }

        // Exact ERP Navigation / How-To Manual lookup (ID cards, certificates, module paths, etc.)
        if (str_contains($q, 'id card') || str_contains($q, 'id-card') || str_contains($q, 'idcard')
            || str_contains($q, 'certificate') || str_contains($q, 'kaise') || str_contains($q, 'how to')
            || str_contains($q, 'kahan') || str_contains($q, 'where') || str_contains($q, 'print')) {
            $manualEntry = ErpFeatureManual::lookup($query);
            if (!empty($manualEntry['steps']) || !empty($manualEntry['exact_answer'])) {
                return ErpFeatureManual::formatAsMarkdown($manualEntry);
            }
        }

        // Admin-Only Parent / Guardian Contact Number Lookup
        if ((str_contains($q, 'father') || str_contains($q, 'mother') || str_contains($q, 'parent') || str_contains($q, 'guardian') || str_contains($q, 'pita') || str_contains($q, 'mata'))
            && (str_contains($q, 'contact') || str_contains($q, 'phone') || str_contains($q, 'mobile') || str_contains($q, 'number'))) {
            $user = auth()->user();
            if (!ErpAiToolbox::isSchoolAdmin($user)) {
                return '🔒 Parents ke personal phone/contact numbers sirf Superadmin ya School Admin ko dikhaye jaate hain.';
            }

            $cleanName = trim((string) preg_replace('/\b(ke|ka|ki|of|father|mother|parent|parents|guardian|contact|phone|mobile|number|kya|hai|hain|batao|show|give|tell|me|please)\b/iu', ' ', $query));
            $toolbox = app(ErpAiToolbox::class);
            $res = $toolbox->execute($user, 'search_student_profile', ['query' => $cleanName]);

            if (empty($res['matches'])) {
                return "🔍 Student record nahi mila" . ($cleanName !== '' ? " ('{$cleanName}')" : '') . '. Exact student naam ya admission number likhein.';
            }

            $lines = collect($res['matches'])->take(5)->map(function ($m) use ($toolbox, $user) {
                $father = $m['father_name'] ?: '—';
                $phonePart = !empty($m['father_phone_token'])
                    ? $toolbox->hydrateAdminPhoneTokens($m['father_phone_token'], $user)
                    : 'Not recorded';

                return "- **{$m['full_name']}** ({$m['class']} - {$m['section']} • Adm: `{$m['admission_no']}`)\n  - Father: **{$father}** | Contact: `{$phonePart}` • {$m['markdown_link']}";
            })->implode("\n");

            return "📞 **Parent Contact Details (Admin Only):**\n{$lines}";
        }

        // Student Name List Query (including common typos like "stunedents ka naam batao")
        if ((str_contains($q, 'student') || str_contains($q, 'stunedent') || str_contains($q, 'studnt') || str_contains($q, 'bachch') || str_contains($q, 'विद्यार्थ'))
            && (str_contains($q, 'naam') || str_contains($q, 'name') || str_contains($q, 'list') || str_contains($q, 'kaun') || str_contains($q, 'dikhao') || str_contains($q, 'batao'))) {
            $res = app(ErpAiToolbox::class)->execute(auth()->user(), 'list_students', ['limit' => 20]);
            if (!empty($res['error'])) {
                return '🚫 Aapko students ki list dekhne ki permission nahi hai.';
            }
            if (empty($res['students'])) {
                return "👨‍🎓 **Students List:**\n\nAbhi system mein koi active student registered nahi hai.";
            }

            $lines = collect($res['students'])->map(fn ($s, $i) => ($i + 1) . ". **{$s['full_name']}** ({$s['class']} - {$s['section']} • Adm: `{$s['admission_no']}`)")->implode("\n");
            $extra = !empty($res['has_more'])
                ? "\n\n_Total {$res['total_matching']} active students hain (pehle {$res['showing_count']} dikhaye gaye hain). Kisi specific class ke students dekhne ke liye class ka naam likhein._"
                : '';

            return "👨‍🎓 **Students List ({$res['total_matching']} total):**\n{$lines}{$extra}\n\n{$res['markdown_link']}";
        }

        // Teacher / Staff Name List Query
        if ((str_contains($q, 'staff') || str_contains($q, 'teacher'))
            && (str_contains($q, 'naam') || str_contains($q, 'name') || str_contains($q, 'list') || str_contains($q, 'kaun') || str_contains($q, 'dikhao'))) {
            $res = app(ErpAiToolbox::class)->execute(auth()->user(), 'list_staff', [
                'teachers_only' => str_contains($q, 'teacher') && !str_contains($q, 'staff'),
                'limit' => 20,
            ]);
            if (!empty($res['error'])) {
                return '🚫 Aapko staff directory dekhne ki permission nahi hai.';
            }
            if (empty($res['staff'])) {
                return "👩‍🏫 **Staff / Teachers List:**\n\nAbhi koi active staff member record nahi hai.";
            }

            $lines = collect($res['staff'])->map(fn ($s, $i) => ($i + 1) . ". **{$s['full_name']}** — {$s['designation']} ({$s['employee_id']})")->implode("\n");
            return "👩‍🏫 **Staff / Teachers List ({$res['total_matching']} total):**\n{$lines}\n\n{$res['markdown_link']}";
        }

        // Student Enrollment Query
        if (str_contains($q, 'enroll') || str_contains($q, 'student') || str_contains($q, 'strength')) {
            $total = Student::where('status', 'active')->count();

            if ($total === 0) {
                return "👨‍🎓 **Campus Enrollment Status:**\n\nNo students are enrolled yet.";
            }

            $boys = Student::where('status', 'active')->whereRaw('LOWER(gender) = ?', ['male'])->count();
            $girls = Student::where('status', 'active')->whereRaw('LOWER(gender) = ?', ['female'])->count();
            $session = \App\Models\AcademicSession::currentName();

            return "👨‍🎓 **Campus Enrollment Status:**\n- **Total Active Students:** {$total}\n- **Boys:** {$boys} | **Girls:** {$girls}\n- **Current Session:** {$session}";
        }

        // Holidays Query
        if (str_contains($q, 'holiday') || str_contains($q, 'vacation') || str_contains($q, 'calendar')) {
            $events = $metrics->upcomingEvents(5);

            if ($events->isEmpty()) {
                return "📅 **Upcoming School Holidays:**\n\nNothing is on the calendar yet. Add events under **Communicate** > **Events & Holidays**.";
            }

            $lines = $events->map(fn ($e, $i) => ($i + 1) . '. **' . $e->title . '** — ' . \Carbon\Carbon::parse($e->event_date)->format('d F Y'))->implode("\n");

            return "📅 **Upcoming on the calendar:**\n{$lines}";
        }

        // Transport Query
        if (str_contains($q, 'transport') || str_contains($q, 'bus') || str_contains($q, 'route') || str_contains($q, 'driver')) {
            $routesCount = TransportRoute::count();
            $vehicles = \App\Models\TransportVehicle::count();

            if ($routesCount === 0 && $vehicles === 0) {
                return "🚌 **Transport:**\n\nNo routes or vehicles are set up yet.";
            }

            return "🚌 **Transport Fleet:**\n- **Routes:** {$routesCount}\n- **Vehicles:** {$vehicles}\n\nManage these under **Transport**.";
        }

        // Hostel Query
        if (str_contains($q, 'hostel') || str_contains($q, 'dorm') || str_contains($q, 'room') || str_contains($q, 'bed')) {
            $totalRooms = HostelRoom::count();

            if ($totalRooms === 0) {
                return "🏨 **Hostel:**\n\nNo hostel rooms are configured yet.";
            }

            $allocated = \App\Models\HostelAllocation::count();

            return "🏨 **Hostel Accommodation:**\n- **Configured Rooms:** {$totalRooms}\n- **Current Allocations:** {$allocated}\n\nManage allocations in **Hostel** > **Student Allocation**.";
        }

        // Teacher / Staff capacity
        if ((str_contains($q, 'teacher') || str_contains($q, 'staff')) && (str_contains($q, 'kitne') || str_contains($q, 'how many') || str_contains($q, 'limit') || str_contains($q, 'max') || str_contains($q, 'add'))) {
            return "👩‍🏫 **Teachers / Staff Capacity:**\nIss software me unlimited teachers aur staff members add kar sakte hain — koi user ya license limit nahi hai.";
        }

        // Staff & Leave Query
        if (str_contains($q, 'staff') || str_contains($q, 'teacher') || str_contains($q, 'leave') || str_contains($q, 'छुट्टी') || str_contains($q, 'शिक्षक')) {
            $staffCount = $metrics->totalStaff();
            $leave = $metrics->leaveToday();

            return "👩‍🏫 **Staff & Leave Summary:**\n- **Active Staff:** {$staffCount}\n- **On Approved Leave Today:** {$leave['on_leave']}\n- **Pending Leave Requests:** {$leave['pending']}";
        }

        // Front Office / Visitors / Enquiries Query
        if (str_contains($q, 'visitor') || str_contains($q, 'visiotor') || str_contains($q, 'visit') || str_contains($q, 'enquir') || str_contains($q, 'lead') || str_contains($q, 'complaint')) {
            $visitors = $metrics->visitorsInside();
            $enquiries = \Illuminate\Support\Facades\Schema::hasTable('admission_enquiries') ? DB::table('admission_enquiries')->count() : 0;
            $complaints = \Illuminate\Support\Facades\Schema::hasTable('complaints') ? DB::table('complaints')->where('status', '!=', 'Resolved')->count() : 0;

            return "🏢 **Front Office & Leads:**\n- **Visitors Inside Campus:** {$visitors}\n- **Admission Enquiries:** {$enquiries}\n- **Open Complaints:** {$complaints}";
        }

        // Exams Query
        if (str_contains($q, 'exam') || str_contains($q, 'test') || str_contains($q, 'result')) {
            $exams = \App\Models\Exam::latest()->take(5)->get();
            if ($exams->isEmpty()) {
                return "📝 **Examinations:**\n\nNo exams have been configured yet.";
            }
            $lines = $exams->map(fn ($e, $i) => ($i + 1) . '. **' . $e->name . '** (' . ($e->type ?? 'Exam') . ')')->implode("\n");
            return "📝 **Recent / Configured Exams:**\n{$lines}";
        }

        // Default Smart Response searching KB
        $matched = KbArticle::where('title', 'like', "%{$query}%")
            ->orWhere('content', 'like', "%{$query}%")
            ->first();

        if ($matched) {
            return "📖 **Found relevant Knowledge Base Article:**\n**" . $matched->title . "**\n\n" . Str::limit(strip_tags($matched->content), 250) . "\n\n[Read full article in Browse Articles section]";
        }

        return "🤖 Hello! I am your **School ERP AI Assistant**. I can help you with:\n- 📊 Today's student attendance\n- 💰 Fee collections and pending dues\n- 👨‍🎓 Enrollment strength across grades\n- 📅 Upcoming holidays and academic schedule\n- 🚌 Transport and Hostel status\n\nFeel free to ask any question!";
    }

    private function shouldRouteUploadToStaff(\Illuminate\Http\UploadedFile $file, string $message): bool
    {
        try {
            $rows = SimpleXlsx::readRows($file->getRealPath(), $file->getClientOriginalExtension());
            if (!empty($rows[0]) && StaffExcelImportService::looksLikeStaffHeader($rows[0])) {
                return true;
            }
        } catch (\Throwable $e) {
            // Fall back to prompt intent check
        }

        $q = strtolower($message);
        return (str_contains($q, 'staff') || str_contains($q, 'teacher')) && !str_contains($q, 'student');
    }

    /**
     * AI Assistant usage quota stats API
     */
    public function chatbotUsage(Request $request)
    {
        $gemini = app(GeminiClient::class);
        $summary = app(AiUsageTracker::class)->summaryFor(auth()->user());

        return response()->json([
            'success' => true,
            'data' => $summary + [
                'ai_enabled' => $gemini->isAvailable(),
                'model' => $gemini->model(),
            ],
        ]);
    }

    /**
     * List recent AI chat conversations for history drawers
     */
    public function chatbotConversations()
    {
        $conversations = AiChatConversation::orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(function ($conv) {
                $msgs = is_array($conv->messages_json) ? $conv->messages_json : [];
                return [
                    'id' => $conv->id,
                    'title' => $conv->title ?: 'Untitled Chat',
                    'last_message' => $conv->last_message ?: '',
                    'message_count' => count($msgs),
                    'created_at' => $conv->updated_at
                        ? $conv->updated_at->diffForHumans()
                        : ($conv->created_at ? $conv->created_at->diffForHumans() : 'Recently'),
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'conversations' => $conversations,
        ]);
    }

    /**
     * Retrieve single conversation history API
     */
    public function chatbotConversation($id)
    {
        $conv = AiChatConversation::find($id);
        if (!$conv) {
            return response()->json(['success' => false, 'message' => 'Conversation not found'], 404);
        }

        return response()->json([
            'success' => true,
            'conversation' => [
                'id' => $conv->id,
                'title' => $conv->title,
                'messages' => $conv->messages_json ?? [],
                'created_at' => $conv->created_at ? $conv->created_at->diffForHumans() : 'Recently'
            ]
        ]);
    }
}
