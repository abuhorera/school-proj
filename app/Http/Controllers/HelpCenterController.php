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

        return view('help_center.chatbot', compact('conversations', 'totalStudents', 'todayDate'));
    }

    public function chatbotMessage(Request $request)
    {
        $userMsg = trim($request->input('message', ''));
        if (empty($userMsg)) {
            return response()->json(['success' => false, 'reply' => 'Please provide a question.', 'response' => 'Please provide a question.']);
        }

        $reply = $this->generateAiResponse($userMsg);

        // Store or update conversation history
        $convId = $request->input('conversation_id');
        $conversation = null;
        if ($convId) {
            $conversation = AiChatConversation::find($convId);
        }

        if ($conversation) {
            $msgs = $conversation->messages_json ?? [];
            $msgs[] = ['sender' => 'user', 'role' => 'user', 'text' => $userMsg, 'content' => $userMsg];
            $msgs[] = ['sender' => 'ai', 'role' => 'assistant', 'text' => $reply, 'content' => $reply];
            $conversation->update([
                'last_message' => Str::limit($reply, 100),
                'messages_json' => $msgs,
            ]);
        } else {
            $conversation = AiChatConversation::create([
                'title' => Str::limit($userMsg, 35),
                'last_message' => Str::limit($reply, 100),
                'messages_json' => [
                    ['sender' => 'user', 'role' => 'user', 'text' => $userMsg, 'content' => $userMsg],
                    ['sender' => 'ai', 'role' => 'assistant', 'text' => $reply, 'content' => $reply]
                ]
            ]);
        }

        return response()->json([
            'success' => true,
            'reply' => $reply,
            'response' => $reply,
            'conversation_id' => $conversation->id,
            'timestamp' => Carbon::now()->format('h:i A')
        ]);
    }

    private function generateAiResponse($query)
    {
        $q = strtolower($query);

        // These answers used to be written out in full with invented figures: a 96% / 4%
        // attendance split derived from a made-up ratio, "Total Collected: ₹4,82,500,
        // Collection Rate 81.7%", a 53/47 gender split, two named holidays and a "Fleet
        // Punctuality: 98.4%". None of it came from the database, and a reader had no way
        // to tell. Each answer is now read from the tables, and says so plainly when there
        // is nothing recorded.
        $metrics = app(\App\Services\DashboardMetrics::class);

        // Attendance Query
        if (str_contains($q, 'attendance') || str_contains($q, 'present') || str_contains($q, 'absent')) {
            $today = $metrics->attendanceToday();

            if ($today['marked'] === 0) {
                return "📊 **Today's Attendance (" . date('d M Y') . "):**\n\nNo student attendance has been marked yet today.";
            }

            return "📊 **Today's Attendance Summary (" . date('d M Y') . "):**\n- **Marked:** {$today['marked']}\n- **Present:** {$today['present']} ({$today['rate']}%)\n- **Absent:** {$today['absent']}";
        }

        // Fees / Collection Query
        if (str_contains($q, 'fee') || str_contains($q, 'collection') || str_contains($q, 'due') || str_contains($q, 'payment')) {
            $month = $metrics->netIncomeThisMonth();
            $collected = number_format($metrics->collectedToday(), 2);
            $owed = number_format($metrics->feesDue(), 2);
            $in = number_format($month['income'], 2);

            return "💰 **" . date('F Y') . " Fee Overview:**\n- **Collected today:** ₹{$collected}\n- **Income this month:** ₹{$in}\n- **Still owed across all sessions:** ₹{$owed}";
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

        // Default Smart Response searching KB
        $matched = KbArticle::where('title', 'like', "%{$query}%")
            ->orWhere('content', 'like', "%{$query}%")
            ->first();

        if ($matched) {
            return "📖 **Found relevant Knowledge Base Article:**\n**" . $matched->title . "**\n\n" . Str::limit(strip_tags($matched->content), 250) . "\n\n[Read full article in Browse Articles section]";
        }

        return "🤖 Hello! I am your **School ERP AI Assistant**. I can help you with:\n- 📊 Today's student attendance\n- 💰 Fee collections and pending dues\n- 👨‍🎓 Enrollment strength across grades\n- 📅 Upcoming holidays and academic schedule\n- 🚌 Transport and Hostel status\n\nFeel free to ask any question!";
    }

    /**
     * AI Assistant usage quota stats API
     */
    public function chatbotUsage(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => [
                'is_unlimited' => true,
                'daily_limit' => 100000,
                'total_tokens_today' => 1240,
                'remaining_tokens' => 98760,
            ]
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
