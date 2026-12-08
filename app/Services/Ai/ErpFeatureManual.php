<?php

namespace App\Services\Ai;

/**
 * Single source of truth for the School ERP Navigation & Feature Manual.
 *
 * Every sidebar section, menu title, submenu label, button name, and route
 * matches resources/views/layouts/app.blade.php and the live Blade views so
 * neither admins nor the AI assistant ever guess non-existent menus.
 */
class ErpFeatureManual
{
    /**
     * Exact special-rule guides (such as capacity policy) checked before fuzzy matching.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function policyGuides(): array
    {
        return [
            'staff_teacher_capacity' => [
                'id' => 'staff_teacher_capacity',
                'title' => 'Teachers / Staff Capacity',
                'sidebar_section' => 'General / Licensing Policy',
                'sidebar_path' => 'N/A (Software Capacity Policy)',
                'submenus' => [],
                'answer' => 'Iss software me unlimited teachers aur staff members add kar sakte hain — koi user ya license limit nahi hai.',
                'steps' => [
                    'Iss software me unlimited teachers aur staff members add kar sakte hain — koi user ya license limit nahi hai.',
                ],
                'tags' => ['unlimited teachers', 'teacher limit', 'staff capacity', 'kitne teachers', 'how many teachers', 'max teachers'],
            ],
            'student_admission' => [
                'id' => 'student_admission',
                'title' => 'How to Admit a New Student',
                'sidebar_section' => 'Core 21 Management Modules',
                'sidebar_path' => 'Sidebar → Student Information → Student Admission (ya Top Bar → + Quick Action → Add Student)',
                'url' => '/school/students/create',
                'submenus' => [
                    '⚡ Student Admission (/school/students/create)',
                    'Student List (/school/students)',
                    'Parents & Guardians (/school/students/parents)',
                ],
                'steps' => [
                    'Sidebar me **Student Information → Student Admission** kholein (ya Top Bar me **+ Quick Action → Add Student** par click karein).',
                    '**Academic Tab:** Auto-generated Admission No verify karein, **Class**, **Section**, **Academic Session**, aur optional **Fee Group** select karein.',
                    '**Personal Tab:** Student name, gender, date of birth, category, house bharein aur photo upload karein.',
                    '**Parents Tab:** Father/Mother/Guardian details aur contact numbers enter karein.',
                    '**Health & Other Tabs:** Optional notes bharkar submit karein — student enroll ho jayega. Bulk Excel import ke liye AI Chatbot me attach button bhi use kar sakte hain.',
                ],
                'tags' => ['student admission', 'admit student', 'admission', 'new student', 'enroll student'],
            ],
        ];
    }

    /**
     * Complete catalog of all ERP sidebar modules, sub-options, routes, and workflows.
     *
     * @return list<array<string, mixed>>
     */
    public static function modules(): array
    {
        return [
            [
                'id' => 'top_bar_quick_actions',
                'title' => 'Top Bar & Quick Action (+ Quick Action)',
                'sidebar_section' => 'Top Navigation Bar',
                'sidebar_path' => 'Top Header Bar → Academic Session Pill / Management Hub Pill / + Quick Action / User Profile',
                'url' => '/school/dashboard',
                'submenus' => [
                    'Academic Session Switcher Pill',
                    'Management Hub Pill (/school/management)',
                    '+ Quick Action → Add Student (/school/students/create)',
                    '+ Quick Action → Collect Fees (POS) (/school/collect-fees)',
                    '+ Quick Action → Mark Attendance (/school/students/attendance)',
                    '+ Quick Action → Add Staff (/school/staff/create)',
                    '+ Quick Action → Gate Pass Issue (/school/front-office/gate-passes)',
                    'Profile Menu → Settings / Profile / Logout',
                ],
                'steps' => [
                    'Top header mein Academic Session switcher se current academic year check karein.',
                    'Management Hub pill se ek page par saare modules dekh sakte hain.',
                    '+ Quick Action button se turant Add Student, Collect Fees (POS), Mark Attendance, Add Staff, ya Gate Pass Issue khol sakte hain.',
                ],
                'tags' => ['quick action', 'top bar', 'management hub', 'session switch', 'header'],
            ],
            [
                'id' => 'dashboard_morning_briefing',
                'title' => 'Dashboard & Principal Morning Briefing',
                'sidebar_section' => 'Core Sidebar Top',
                'sidebar_path' => 'Sidebar → Dashboard (/school/dashboard)',
                'url' => '/school/dashboard',
                'submenus' => [
                    'Dashboard (KPI Cards, Financial Trend, Attendance Chart, AI Assistant Widget)',
                    'Progress Reports (Portal View for Student / Parent)',
                ],
                'steps' => [
                    'Sidebar me sabse upar **Dashboard** par click karein.',
                    'Live KPI cards (Students, Staff, Attendance, Collected Today, Fees Due, Month Net, Leaves, Capacity) aur 15-day/7-day charts dekhein.',
                    'AI Assistant widget me **Principal Morning Briefing (Live AI) → Generate** par click karke daily live summary banayein.',
                ],
                'tags' => ['dashboard', 'morning briefing', 'kpi', 'analytics', 'home'],
            ],
            [
                'id' => 'teacher_access',
                'title' => 'Teacher Role & Access (Permissions)',
                'sidebar_section' => 'Admin Controls (Top of Sidebar)',
                'sidebar_path' => 'Sidebar → Teacher Role & Access (/school/teacher-access)',
                'url' => '/school/teacher-access',
                'submenus' => [
                    'Teacher Module Matrix (View / Create / Edit / Delete per teacher)',
                    'Role Defaults / Template',
                    'Permission Presets & Bulk Apply',
                    'Suspend / Restore Teacher Login',
                ],
                'steps' => [
                    'Sidebar ke upar **Teacher Role & Access** par jayein (sirf Superadmin / School Admin ko dikhta hai).',
                    'Teacher ke aage View / Create / Edit / Delete module checkboxes set karke save karein, ya Role Template / Preset apply karein.',
                    'Zaroorat parne par teacher login ko Suspend ya Restore bhi kar sakte hain.',
                ],
                'tags' => ['teacher access', 'permissions', 'role access', 'teacher permission', 'rbac', 'suspend teacher', 'preset'],
            ],
            [
                'id' => 'system_ai_settings',
                'title' => 'System & AI Settings',
                'sidebar_section' => 'Admin Controls (Top of Sidebar)',
                'sidebar_path' => 'Sidebar → System & AI Settings (/school/settings)',
                'url' => '/school/settings',
                'submenus' => [
                    'Gemini API Configuration (Enable AI, Model Name, API Key, Base URL)',
                    'Daily Token Quota Settings',
                    'Test AI Connection Button',
                    'AI Usage Logs Overview',
                ],
                'steps' => [
                    'Sidebar me **System & AI Settings** par click karein (Admin only).',
                    'Gemini Enable toggle, Model (e.g. `gemini-3.5-flash-lite`), API Key, aur Daily User Token Quota fill karke **Save AI Settings** par click karein.',
                    'Live connectivity verify karne ke liye **Test AI Connection** button dabayein.',
                ],
                'tags' => ['ai settings', 'system settings', 'gemini', 'api key', 'quota', 'test connection'],
            ],
            [
                'id' => 'finance_fees',
                'title' => '1. Finance & Fees (16 Sub-options)',
                'sidebar_section' => 'Core 21 Management Modules',
                'sidebar_path' => 'Sidebar → Finance & Fees',
                'url' => '/school/collect-fees',
                'submenus' => [
                    'Fees Dashboard',
                    '⚡ Collect Fees (POS)',
                    'Search Due Fees',
                    'All Transactions',
                    'Online Transactions',
                    'Fee Challans',
                    'Assign Fees',
                    'Fees Carry Forward',
                    'Fee Groups',
                    'Fees Discount',
                    'Fee Types',
                    'Generate Due Slip',
                    'Due Slip History',
                    'Fee Data Audit',
                    'Import Center',
                    'Late Fine Rules',
                ],
                'steps' => [
                    'Fee lene ke liye **Sidebar → Finance & Fees → Collect Fees (POS)** kholein (ya + Quick Action → Collect Fees (POS)).',
                    'Student ko naam, admission no, ya class se select karein, unpaid heads tick karein, discount/fine adjust karein aur payment method (Cash, UPI, Card, Bank) choose karke receipt generate karein.',
                    'Baaki options: **Search Due Fees** se pending dues dekhein, **Generate Due Slip** se demand slip nikalein, **Fee Challans** se bank challan banayein, aur **Fee Groups / Fee Types / Assign Fees / Late Fine Rules** se structure configure karein.',
                ],
                'tags' => ['fee', 'fees', 'collect fee', 'pos', 'receipt', 'due fees', 'challan', 'discount', 'fine', 'carry forward', 'transactions', 'due slip'],
            ],
            [
                'id' => 'accounts',
                'title' => '2. Accounts',
                'sidebar_section' => 'Core 21 Management Modules',
                'sidebar_path' => 'Sidebar → Accounts',
                'url' => '/school/accounts',
                'submenus' => [
                    'Accounts Dashboard',
                    'Income',
                    'Expense',
                    'Income Heads',
                    'Expense Heads',
                    'Bank Accounts',
                    'Day Book',
                    'Chart of Accounts',
                ],
                'steps' => [
                    'Sidebar me **Accounts** kholein.',
                    'School income/expense record karne ke liye **Income** ya **Expense** me jayein aur pehle **Income Heads / Expense Heads** setup karein.',
                    'Rozana ka ledger **Day Book** aur bank balances **Bank Accounts** / **Chart of Accounts** me dekhein.',
                ],
                'tags' => ['accounts', 'income', 'expense', 'day book', 'bank account', 'ledger', 'chart of accounts'],
            ],
            [
                'id' => 'student_information',
                'title' => '3. Student Information (12 Sub-options)',
                'sidebar_section' => 'Core 21 Management Modules',
                'sidebar_path' => 'Sidebar → Student Information',
                'url' => '/school/students',
                'submenus' => [
                    'Student Dashboard',
                    '⚡ Student Admission',
                    'Student List',
                    'Search by Photo',
                    'Parents & Guardians',
                    'Student Attendance',
                    'Behavior Records',
                    'Student Houses',
                    'Student Categories',
                    'TC & Exit',
                    'Health Records',
                    'Deleted Students',
                ],
                'steps' => [
                    'Naya admission karne ke liye **Sidebar → Student Information → Student Admission** par jayein (Academic, Personal, Parents, Health tabs bharein aur submit karein).',
                    'Students search karne ke liye **Student List** ya **Search by Photo** use karein; parents details **Parents & Guardians** me milengi.',
                    'Rozana attendance ke liye **Student Attendance** aur school chhodne wale students ke liye **TC & Exit** / **Deleted Students** use karein.',
                    'Bulk import ke liye AI Chatbot me Excel template maang kar upload bhi kar sakte hain.',
                ],
                'tags' => ['student', 'admission', 'admit', 'student list', 'attendance', 'parents', 'guardian', 'behavior', 'house', 'category', 'tc', 'exit', 'health', 'photo search'],
            ],
            [
                'id' => 'academics',
                'title' => '4. Academics (11 Sub-options)',
                'sidebar_section' => 'Core 21 Management Modules',
                'sidebar_path' => 'Sidebar → Academics',
                'url' => '/school/academics',
                'submenus' => [
                    'Academic Dashboard',
                    'Academic Sessions',
                    'Classes',
                    'Sections',
                    'Subjects',
                    'Assign Subjects',
                    'Assign Electives',
                    'Assign Class Teacher',
                    'Manage Periods',
                    '⚡ Class Timetable',
                    'Promote Students',
                ],
                'steps' => [
                    '**Sidebar → Academics** me jaakar **Academic Sessions**, **Classes**, **Sections**, aur **Subjects** setup karein.',
                    '**Assign Subjects** / **Assign Electives** se class subjects jodein aur **Assign Class Teacher** se in-charge set karein.',
                    '**Manage Periods** me time slots banakar **Class Timetable** schedule karein; saal ke ant me **Promote Students** se agli class me promote karein.',
                ],
                'tags' => ['academics', 'session', 'class', 'section', 'subject', 'elective', 'class teacher', 'timetable', 'period', 'promote'],
            ],
            [
                'id' => 'school_website',
                'title' => '5. School Website CMS',
                'sidebar_section' => 'Core 21 Management Modules',
                'sidebar_path' => 'Sidebar → School Website',
                'url' => '/school/website',
                'submenus' => [
                    'Website Overview',
                    'All Pages & Sections',
                    'Global Settings & Menu',
                    'Home Page / About Us / Academics / Admissions / Facilities / Student Life / Gallery / News / Contact / Disclosure',
                    'Public Website Preview',
                ],
                'steps' => [
                    '**Sidebar → School Website** me jaakar **Global Settings & Menu** ya kisi bhi page (**Home Page**, **About Us**, **Admissions**, **Contact**, **Disclosure**, etc.) ko edit karein.',
                ],
                'tags' => ['website', 'cms', 'home page', 'public site', 'disclosure', 'landing page'],
            ],
            [
                'id' => 'front_office',
                'title' => '6. Front Office (8 Sub-options)',
                'sidebar_section' => 'Core 21 Management Modules',
                'sidebar_path' => 'Sidebar → Front Office',
                'url' => '/school/front-office',
                'submenus' => [
                    'Front Office Dashboard',
                    'Admission Enquiries',
                    'Visitor Book',
                    'Complaints & Grievances',
                    'Postal Records',
                    'Gate Passes',
                    '⚡ Gate Terminal',
                    'Campus Workers',
                ],
                'steps' => [
                    'Walk-in enquiries **Admission Enquiries** me, visitors **Visitor Book** me, aur complaints **Complaints & Grievances** me record karein.',
                    'Gate pass issue/check-in-out karne ke liye **Gate Passes** ya **⚡ Gate Terminal** use karein; helper staff **Campus Workers** aur dak **Postal Records** me manage hote hain.',
                ],
                'tags' => ['front office', 'enquiry', 'enquiries', 'visitor', 'complaint', 'postal', 'gate pass', 'gate terminal', 'campus worker'],
            ],
            [
                'id' => 'lead_management',
                'title' => '7. Lead Management (5 Sub-options)',
                'sidebar_section' => 'Core 21 Management Modules',
                'sidebar_path' => 'Sidebar → Lead Management',
                'url' => '/school/leads',
                'submenus' => [
                    'Lead Dashboard',
                    'Pipeline Board (Kanban)',
                    'All Leads Directory',
                    'Follow-up Tasks',
                    'Sources & Stages',
                ],
                'steps' => [
                    'Admission pipeline track karne ke liye **Sidebar → Lead Management → Pipeline Board (Kanban)** ya **All Leads Directory** kholein.',
                    '**Follow-up Tasks** se calls/reminders manage karein aur **Sources & Stages** se lead stages customize karein.',
                ],
                'tags' => ['lead', 'leads', 'kanban', 'crm', 'follow up', 'pipeline'],
            ],
            [
                'id' => 'offline_examinations',
                'title' => '8. Offline Examinations (14 Sub-options)',
                'sidebar_section' => 'Core 21 Management Modules',
                'sidebar_path' => 'Sidebar → Offline Examinations',
                'url' => '/school/exams',
                'submenus' => [
                    'Exam Dashboard',
                    'Manage Offline Exams',
                    'Exam Types',
                    'Schedule & Marks Setup',
                    '⚡ Enter Marks',
                    'Cocurricular Grades',
                    'Manage Grades',
                    'Generate Marksheet',
                    'Tabulation Sheet',
                    'Upload Marksheet',
                    'Manage Uploads',
                    'Teacher Remarks (AI Remark Drafter enabled)',
                    'Admit Cards (Hall Tickets)',
                    'Report Card Settings',
                ],
                'steps' => [
                    '**Manage Offline Exams** me exam banayein aur **Schedule & Marks Setup** me date, max/pass marks set karein.',
                    '**⚡ Enter Marks** aur **Cocurricular Grades** bharein; **Teacher Remarks** me AI se anonymized remarks draft karein.',
                    '**Admit Cards (Hall Tickets)** se hall tickets print karein aur **Generate Marksheet** / **Tabulation Sheet** se report cards aur broadsheet PDF/print nikalein.',
                ],
                'tags' => ['exam', 'exams', 'marksheet', 'report card', 'admit card', 'hall ticket', 'enter marks', 'tabulation', 'broadsheet', 'remarks', 'grade'],
            ],
            [
                'id' => 'cbc_academics',
                'title' => '9. CBC Academics (6 Sub-options)',
                'sidebar_section' => 'Core 21 Management Modules',
                'sidebar_path' => 'Sidebar → CBC Academics',
                'url' => '/school/cbc',
                'submenus' => [
                    'CBC Dashboard',
                    'Strands & Outcomes',
                    'CBC Assessments',
                    'Core Competencies',
                    'Pathways & Tracks',
                    'CBC Reports',
                ],
                'steps' => [
                    'Competency-based evaluation ke liye **Sidebar → CBC Academics** me Strands, Competencies, Assessments aur CBC Reports manage karein.',
                ],
                'tags' => ['cbc', 'strands', 'competencies', 'pathways'],
            ],
            [
                'id' => 'online_examinations',
                'title' => '10. Online Examinations (4 Sub-options)',
                'sidebar_section' => 'Core 21 Management Modules',
                'sidebar_path' => 'Sidebar → Online Examinations',
                'url' => '/school/online-exams',
                'submenus' => [
                    'Online Exam Dashboard',
                    'Manage Online Exams',
                    'Question Bank (AI Question Generator from Topic/PDF/Image)',
                    'Chapters & Topics',
                ],
                'steps' => [
                    '**Sidebar → Online Examinations → Question Bank** me manual ya **AI Generate Questions** (Topic, Class/Subject ya PDF/Image upload) se MCQs banayein.',
                    'Uske baad **Manage Online Exams** me paper publish aur schedule karein.',
                ],
                'tags' => ['online exam', 'question bank', 'mcq', 'chapters', 'topics', 'ai questions'],
            ],
            [
                'id' => 'human_resource',
                'title' => '11. Human Resource (12 Sub-options)',
                'sidebar_section' => 'Core 21 Management Modules',
                'sidebar_path' => 'Sidebar → Human Resource',
                'url' => '/school/staff',
                'submenus' => [
                    'Staff Directory',
                    '⚡ Add Staff',
                    'Staff Attendance',
                    'Payroll',
                    'Set Salary',
                    'Salary Templates',
                    'Approve Leave',
                    'Leave Types',
                    'Departments',
                    'Designations',
                    'Manage Staff Loans',
                    'Staff ID Card (HR shortcut)',
                ],
                'steps' => [
                    'Teacher ya staff add karne ke liye **Sidebar → Human Resource → Add Staff** (ya + Quick Action → Add Staff) use karein.',
                    'Attendance **Staff Attendance** me, leaves **Approve Leave** me, salary **Set Salary / Salary Templates / Payroll** me, aur staff ID card **Staff ID Card** (ya **ID Cards → Staff ID Cards**) se manage karein.',
                ],
                'tags' => ['hr', 'human resource', 'staff', 'add staff', 'add teacher', 'payroll', 'salary', 'approve leave', 'leave', 'department', 'designation', 'loan'],
            ],
            [
                'id' => 'ptm_meetings',
                'title' => '12. PTM Meetings (6 Sub-options)',
                'sidebar_section' => 'Core 21 Management Modules',
                'sidebar_path' => 'Sidebar → PTM Meetings',
                'url' => '/school/ptm',
                'submenus' => ['PTM Dashboard', 'PTM Schedule Meetings', 'PTM Guide', 'PTM Attendance & Remarks', 'PTM Follow-ups', 'PTM Reports'],
                'steps' => ['Parent-Teacher Meetings schedule karne, attendance/remarks record karne aur follow-ups ke liye **Sidebar → PTM Meetings** use karein.'],
                'tags' => ['ptm', 'parent teacher meeting', 'meeting'],
            ],
            [
                'id' => 'lesson_planner',
                'title' => '13. Lesson Planner & Daily Teacher Reports',
                'sidebar_section' => 'Core 21 Management Modules',
                'sidebar_path' => 'Sidebar → Lesson Planner / Daily Teacher Reports',
                'url' => '/school/lesson-plans',
                'submenus' => [
                    'Lesson Planner Dashboard',
                    'Lesson Plans (AI Lesson Plan Generator on Create screen)',
                    'Lesson Planner Guide',
                    'Lesson Plan Review',
                    'Lesson Plan Approvals',
                    'Lesson Plan Coverage',
                    'Lesson Plan Reports',
                    'Lesson Planner Settings',
                    'Daily Teacher Reports',
                ],
                'steps' => [
                    '**Sidebar → Lesson Planner → Lesson Plans** me naya lesson plan banate samay **AI Generate Lesson Plan** button se learning objectives aur activities auto-generate kar sakte hain.',
                    'Principal/Coordinator review aur approval **Lesson Plan Review / Approvals** se aur teachers ki daily class dairy **Daily Teacher Reports** me hoti hai.',
                ],
                'tags' => ['lesson plan', 'lesson planner', 'daily report', 'teacher daily report', 'syllabus coverage'],
            ],
            [
                'id' => 'osm_assessment',
                'title' => '14. OSM Module & Assessment',
                'sidebar_section' => 'Core 21 Management Modules',
                'sidebar_path' => 'Sidebar → OSM Module / Assessment',
                'url' => '/school/osm',
                'submenus' => [
                    'OSM Dashboard / OSM Sessions / OSM Evaluate / OSM Moderation / OSM Reports / OSM Guide',
                    'Assessment Dashboard / Assessments / Assessment Guide / Assessment Reports',
                ],
                'steps' => [
                    'On-Screen Marking ke liye **OSM Module** (Sessions → Evaluate → Moderation → Reports) aur classroom tests ke liye **Assessment** module use karein.',
                ],
                'tags' => ['osm', 'on screen marking', 'assessment', 'moderation'],
            ],
            [
                'id' => 'qr_biometric_attendance',
                'title' => '15. QR Code Attendance & Biometric Devices',
                'sidebar_section' => 'Core 21 Management Modules',
                'sidebar_path' => 'Sidebar → QR Code Attendance / Biometric Devices',
                'url' => '/school/qr-attendance',
                'submenus' => [
                    'QR Code Attendance: QR Attendance, QR Attendance Setting, QR Attendance Report, QR Scan Audit',
                    'Biometric Devices: All Devices, Attendance Logs, Face Monitoring, Agent Logs',
                ],
                'steps' => [
                    'ID Card QR scan se attendance mark karne ke liye **Sidebar → QR Code Attendance → QR Attendance** scanner open karein.',
                    'Fingerprint/Face biometric machines setup aur punch logs **Sidebar → Biometric Devices** me dekhein.',
                ],
                'tags' => ['qr attendance', 'qr code', 'biometric', 'face monitoring', 'punch log', 'scanner'],
            ],
            [
                'id' => 'surveys_compliance_hpc_classrooms',
                'title' => '16. Surveys, Compliance, HPC & Classrooms',
                'sidebar_section' => 'Core 21 Management Modules',
                'sidebar_path' => 'Sidebar → Surveys & Feedback / Compliance & Governance / Holistic Progress Card / Classrooms',
                'url' => '/school/hpc',
                'submenus' => [
                    'Surveys & Feedback: Survey Dashboard, All Surveys (AI Sentiment Summary on Report), My Surveys, Feedback Triage, Survey Guide',
                    'Compliance & Governance: Overview, School Profile, Compliance Packs, Field Settings, Document Vault, Checklist, Data Records, Validator, Government Reports, Inspections, Calendar',
                    'Holistic Progress Card (HPC): HPC Dashboard, HPC Activities, Progress Cards (AI Part C Summary), HPC Frameworks, Card Appearance',
                    'Classrooms: Classroom List, Buildings & Blocks, Room Label Matching, Room Plan, Capacity, Room Timetable, Free Rooms, Room Usage, Room Clashes, Room Bookings, Room Maintenance',
                ],
                'steps' => [
                    'Surveys banane aur **AI Sentiment Summary** dekhne ke liye **Surveys & Feedback → All Surveys → Report** kholein.',
                    'NEP Holistic Progress Card **Holistic Progress Card → Progress Cards** me, compliance **Compliance & Governance** me, aur room allocation/clashes **Classrooms** me manage karein.',
                ],
                'tags' => ['survey', 'feedback', 'compliance', 'hpc', 'holistic progress', 'classroom', 'free rooms', 'room clash'],
            ],
            // ── MODULES (19) SECTION ────────────────────────────────────────────
            [
                'id' => 'id_cards',
                'title' => 'ID Cards (Student ID Cards, Staff ID Cards & Card Designs)',
                'sidebar_section' => 'MODULES (19) — Sidebar ke 19 Modules section ke andar',
                'sidebar_path' => 'Sidebar → MODULES (19) → ID Cards → Student ID Cards (ya Staff ID Cards / Card Designs)',
                'url' => '/school/id-cards/students',
                'submenus' => [
                    'Student ID Cards (/school/id-cards/students)',
                    'Staff ID Cards (/school/id-cards/staff)',
                    'Card Designs (/school/id-cards/designs)',
                ],
                'steps' => [
                    'Left sidebar mein neeche **MODULES (19)** section par scroll karein aur **ID Cards** menu open karein.',
                    '**ID Cards** ke andar teen sub-options milte hain: **Student ID Cards**, **Staff ID Cards**, aur **Card Designs** — Student card ke liye **Student ID Cards** par click karein.',
                    '**Choose a Class** box mein **Class**, **Section**, ya **Search Student** (Name / Roll / Admission No) select karke **Show Students** button dabayein.',
                    '**Print Cards** section mein **Card Design** template select karein, **Print As** choose karein (`Sheet of cards (many per page)` ya `One card per page (Card Printer Direct)`), aur zaroorat ho toh **Print Layout & Card Setup** me Card Size (e.g. CR80 Portrait/Landscape, A7/A6/Custom), Paper (A4/A3/Letter), Orientation, Margin, Gap aur Cut marks set karein.',
                    'Neeche **Students List** table mein checkboxes tick karein (ya **Select All** use karein) jin students ke ID cards chahiye.',
                    'Upar diye gaye action buttons mein se **Print Preview**, **Download PDF**, ya **Download as Images (ZIP)** par click karke ID cards preview aur print karein.',
                ],
                'tags' => ['id card', 'id cards', 'student id card', 'student id cards', 'staff id card', 'card design', 'print id', 'cr80', '19 modules', 'badge'],
            ],
            [
                'id' => 'certificates',
                'title' => 'Certificates (Templates & Document Generation)',
                'sidebar_section' => 'MODULES (19)',
                'sidebar_path' => 'Sidebar → MODULES (19) → Certificates → Certificate Templates / Certificates & Documents',
                'url' => '/school/modules/certificates?tab=generate',
                'submenus' => [
                    'Certificate Templates (tab=templates)',
                    'Certificates & Documents (tab=generate)',
                ],
                'steps' => [
                    'Sidebar me **MODULES (19) → Certificates** open karein.',
                    '**Certificate Templates** tab me template design/configure karein aur **Certificates & Documents** tab me student aur certificate type (Bonafide, Character, Transfer/TC, Participation, etc.) select karke generate/print karein.',
                ],
                'tags' => ['certificate', 'certificates', 'bonafide', 'character certificate', 'document'],
            ],
            [
                'id' => 'live_classes_apps_study',
                'title' => 'Live Classes, Apps Center & Study Center',
                'sidebar_section' => 'MODULES (19)',
                'sidebar_path' => 'Sidebar → MODULES (19) → Live Classes / Apps Center / Study Center',
                'url' => '/school/study-center',
                'submenus' => [
                    'Live Classes: Manage Live Classes, Live Class Settings',
                    'Apps Center (/school/modules/apps-center)',
                    'Study Center: Dashboard, Classwork & Logbook, Manage Syllabus, Manage Resources, Homework & Assignments',
                ],
                'steps' => [
                    'Online classes ke liye **MODULES (19) → Live Classes** use karein.',
                    'Homework, syllabus, classwork logbook aur study material share karne ke liye **MODULES (19) → Study Center** me jayein.',
                ],
                'tags' => ['live class', 'apps center', 'study center', 'homework', 'syllabus', 'classwork', 'study material'],
            ],
            [
                'id' => 'communicate',
                'title' => 'Communicate (Notices, Events, Broadcast & Gallery)',
                'sidebar_section' => 'MODULES (19)',
                'sidebar_path' => 'Sidebar → MODULES (19) → Communicate',
                'url' => '/school/communicate/broadcast/create',
                'submenus' => [
                    'Notice Board',
                    'Events & Holidays',
                    'Compose Broadcast (AI Draft Assistant included)',
                    'Broadcast History',
                    'Image Gallery',
                    'Comms Wallet',
                ],
                'steps' => [
                    '**MODULES (19) → Communicate** me **Notice Board** par notices, **Events & Holidays** par calendar holidays, aur **Compose Broadcast** me SMS/WhatsApp/Email messages (AI Draft ke saath) bhej sakte hain.',
                ],
                'tags' => ['communicate', 'notice', 'event', 'holiday', 'broadcast', 'sms', 'whatsapp', 'gallery', 'comms wallet'],
            ],
            [
                'id' => 'library',
                'title' => 'Library (Issue / Return & Book Catalog)',
                'sidebar_section' => 'MODULES (19)',
                'sidebar_path' => 'Sidebar → MODULES (19) → Library',
                'url' => '/school/modules/library?tab=dashboard',
                'submenus' => [
                    'Library Dashboard',
                    'Issue / Return Book',
                    'Manage Books',
                    'Book Categories',
                ],
                'steps' => [
                    '**Sidebar → MODULES (19) → Library** open karein.',
                    '**Manage Books** & **Book Categories** me books add karein aur **Issue / Return Book** tab se students/staff ko books issue ya return mark karein.',
                ],
                'tags' => ['library', 'book', 'books', 'issue book', 'return book'],
            ],
            [
                'id' => 'inventory',
                'title' => 'Inventory (Stock, POS Sales, Purchase Orders & GRN)',
                'sidebar_section' => 'MODULES (19)',
                'sidebar_path' => 'Sidebar → MODULES (19) → Inventory',
                'url' => '/school/inventory',
                'submenus' => [
                    'Inventory Dashboard',
                    'Issue Item',
                    'Add Stock',
                    'Item List',
                    'Item Categories',
                    'Suppliers',
                    'Point of Sale',
                    'Sales History',
                    'Purchase Orders',
                    'Goods Receipts',
                    'Supplier Payments',
                ],
                'steps' => [
                    '**Sidebar → MODULES (19) → Inventory** me **Item Categories / Item List** add karke **Add Stock** ya **Purchase Orders → Goods Receipts** se stock badhayein.',
                    'Staff/students ko item dene ke liye **Issue Item** ya uniforms/books sell karne ke liye **Point of Sale** use karein.',
                ],
                'tags' => ['inventory', 'stock', 'issue item', 'supplier', 'purchase order', 'grn', 'pos sale'],
            ],
            [
                'id' => 'transport',
                'title' => 'Transport (Vehicles, Routes, Drivers & Live Tracking)',
                'sidebar_section' => 'MODULES (19)',
                'sidebar_path' => 'Sidebar → MODULES (19) → Transport',
                'url' => '/school/transport',
                'submenus' => [
                    'Transport Dashboard',
                    'Manage Vehicles',
                    'Live Operations',
                    'Manage Routes',
                    'Live Vehicle Tracking',
                    'Drivers',
                ],
                'steps' => [
                    '**Sidebar → MODULES (19) → Transport** me **Manage Vehicles**, **Drivers**, aur **Manage Routes** (stops & fare ke saath) setup karein, aur **Live Operations / Live Vehicle Tracking** monitor karein.',
                ],
                'tags' => ['transport', 'bus', 'vehicle', 'route', 'driver', 'tracking'],
            ],
            [
                'id' => 'hostel',
                'title' => 'Hostel (Hostels, Rooms & Student Allocation)',
                'sidebar_section' => 'MODULES (19)',
                'sidebar_path' => 'Sidebar → MODULES (19) → Hostel',
                'url' => '/school/hostel',
                'submenus' => [
                    'Hostel Dashboard',
                    'Student Allocation',
                    'Manage Rooms',
                    'Room Types',
                    'Manage Hostels',
                ],
                'steps' => [
                    '**Sidebar → MODULES (19) → Hostel** me pehle **Manage Hostels**, **Room Types**, aur **Manage Rooms** add karein, phir **Student Allocation** se bed assign karein.',
                ],
                'tags' => ['hostel', 'dormitory', 'room allocation', 'bed', 'warden'],
            ],
            [
                'id' => 'help_center_chatbot',
                'title' => 'Help Center & AI Chatbot (with Excel Import)',
                'sidebar_section' => 'MODULES (19)',
                'sidebar_path' => 'Sidebar → MODULES (19) → Help Center',
                'url' => '/school/help-center/chatbot',
                'submenus' => [
                    'Manage Categories',
                    'Browse Articles',
                    'AI Chatbot (/school/help-center/chatbot + Floating ✨ AI Button bottom-right)',
                ],
                'steps' => [
                    '**Sidebar → MODULES (19) → Help Center → AI Chatbot** (ya har screen ke bottom-right me ✨ AI button) kholein.',
                    'Live school data poochhein ya **📎 Attach** button se Student/Staff Excel (.xlsx) upload karke bulk import karein.',
                ],
                'tags' => ['help center', 'chatbot', 'ai assistant', 'kb', 'knowledge base', 'excel upload', 'import'],
            ],
            [
                'id' => 'assets_engagement_cctv_alumni_labs',
                'title' => 'Asset Management, Engagement, CCTV, Alumni & Labs',
                'sidebar_section' => 'MODULES (19)',
                'sidebar_path' => 'Sidebar → MODULES (19) → Asset Management / Engagement / CCTV / Alumni / Labs',
                'url' => '/school/assets',
                'submenus' => [
                    'Asset Management: Dashboard, Asset Register, Categories, Assignments, Depreciation, Maintenance, Disposals, Audits, Reports',
                    'Engagement: Creatives, Birthday Manager, Festival Greetings, Auto-send Settings',
                    'CCTV: Camera Wall, CCTV Cameras, CCTV Access Log',
                    'Alumni: Dashboard, Alumni Directory, Alumni Events, Event Check-in, Alumni Guide',
                    'Labs: Lab List, Practical Register, Lab Incidents, Lab Batches, Lab Issue Desk, Lab Reports, Lab Guide',
                ],
                'steps' => [
                    'School assets & depreciation **Asset Management** me, auto birthday/festival creatives **Engagement** me, cameras **CCTV** me, ex-students **Alumni** me, aur science/computer practicals & equipment **Labs** me manage karein.',
                ],
                'tags' => ['asset', 'depreciation', 'engagement', 'birthday', 'festival', 'cctv', 'camera', 'alumni', 'lab', 'labs', 'practical'],
            ],
            [
                'id' => 'canteen',
                'title' => 'Canteen (POS, Campus Wallets, Stock & Settlements)',
                'sidebar_section' => 'MODULES (19)',
                'sidebar_path' => 'Sidebar → MODULES (19) → Canteen',
                'url' => '/school/canteen',
                'submenus' => [
                    'Canteen Dashboard',
                    'POS / Counter Sales',
                    'Campus Wallets / Wallet Transactions / Wallet Top-ups',
                    'Menu & Products / Canteen Stock & Suppliers / Canteens & Outlets',
                    'Shifts & Day Sheet / Canteen Refunds / Wallet Leavers / Canteen Reports / Accounts / Settlements / Settings / My Campus Wallet',
                ],
                'steps' => [
                    '**Sidebar → MODULES (19) → Canteen** me products setup karke **POS / Counter Sales** se billing karein aur **Campus Wallets / Wallet Top-ups** se student wallet balance manage karein.',
                ],
                'tags' => ['canteen', 'wallet', 'topup', 'counter sales', 'cafeteria'],
            ],
            [
                'id' => 'online_courses_reports',
                'title' => 'Online Courses & Reports Analytics',
                'sidebar_section' => 'MODULES (19)',
                'sidebar_path' => 'Sidebar → MODULES (19) → Online Courses / Reports & Analytics',
                'url' => '/school/courses',
                'submenus' => [
                    'Online Courses: Dashboard, All Courses, Course Marking Queue, My Learning, Course Reports, Course Certificates, Course Orders, Course Coupons, Course Categories, Course Settings, Courses Guide',
                    'Reports & Analytics (/school/reports)',
                ],
                'steps' => [
                    'Recorded video courses, enrollments, coupons aur certificates **MODULES (19) → Online Courses** me manage karein; school-wide reports **Reports & Analytics** me dekhein.',
                ],
                'tags' => ['course', 'courses', 'lms', 'coupon', 'reports analytics', 'certificate course'],
            ],
        ];
    }

    /**
     * Find exact or top matching ERP manual sections for any how-to / navigation query.
     *
     * @return array<string, mixed>
     */
    public static function lookup(string $query): array
    {
        $raw = trim($query);
        $q = strtolower($raw);

        if ($q === '') {
            return [
                'available_sections' => array_map(fn ($m) => [
                    'id' => $m['id'],
                    'title' => $m['title'],
                    'sidebar_path' => $m['sidebar_path'],
                ], self::modules()),
            ];
        }

        // Exact policy match first (e.g. teacher/staff unlimited capacity)
        if ((str_contains($q, 'teacher') || str_contains($q, 'staff') || str_contains($q, 'शिक्षक'))
            && (str_contains($q, 'kitne') || str_contains($q, 'how many') || str_contains($q, 'limit') || str_contains($q, 'max') || str_contains($q, 'capacity'))
            && !str_contains($q, 'leave') && !str_contains($q, 'छुट्टी') && !str_contains($q, 'id card')) {
            return self::policyGuides()['staff_teacher_capacity'];
        }

        // Exact shortcut matches for common intents that previously collided
        if (str_contains($q, 'id card') || str_contains($q, 'id-card') || str_contains($q, 'idcard') || str_contains($q, 'identity card') || str_contains($q, 'आईडी कार्ड')) {
            $idModule = collect(self::modules())->firstWhere('id', 'id_cards');
            if ($idModule) {
                return $idModule;
            }
        }

        if ((str_contains($q, 'admit') || str_contains($q, 'admission')) && !str_contains($q, 'enquir')) {
            return self::policyGuides()['student_admission'];
        }

        $tokens = array_values(array_filter(
            preg_split('/[\s,?.!\/\-_:]+/u', $q) ?: [],
            fn ($t) => mb_strlen($t) >= 2 && !in_array($t, ['how', 'kaise', 'kar', 'sakte', 'hai', 'hain', 'kahan', 'the', 'for', 'and', 'mein', 'me', 'se', 'ke', 'ka', 'ki', 'ko', 'print', 'open', 'kholo', 'nikale'], true)
        ));

        $scored = [];
        foreach (self::modules() as $mod) {
            $score = 0;
            $title = strtolower($mod['title']);
            $idNorm = str_replace('_', ' ', strtolower($mod['id']));

            if (str_contains($q, $idNorm) || str_contains($idNorm, $q)) {
                $score += 20;
            }

            foreach ($mod['tags'] as $tag) {
                $tLow = strtolower($tag);
                if (str_contains($q, $tLow)) {
                    $score += 12 + str_word_count($tLow) * 3;
                }
            }

            $haystack = strtolower($mod['title'] . ' ' . $mod['sidebar_path'] . ' ' . implode(' ', $mod['submenus']) . ' ' . implode(' ', $mod['tags']));
            foreach ($tokens as $tok) {
                if (str_contains($haystack, $tok)) {
                    $score += 4;
                }
                if (str_contains($title, $tok)) {
                    $score += 3;
                }
            }

            if ($score > 0) {
                $mod['_score'] = $score;
                $scored[] = $mod;
            }
        }

        usort($scored, fn ($a, $b) => $b['_score'] <=> $a['_score']);

        if (!empty($scored)) {
            $best = $scored[0];
            unset($best['_score']);
            if (count($scored) > 1) {
                $best['related_modules'] = array_map(fn ($m) => [
                    'title' => $m['title'],
                    'sidebar_path' => $m['sidebar_path'],
                    'url' => $m['url'],
                ], array_slice($scored, 1, 2));
            }
            return $best;
        }

        return [
            'message' => 'Exact single topic match not found; sharing full sidebar module directory.',
            'available_sections' => array_map(fn ($m) => [
                'id' => $m['id'],
                'title' => $m['title'],
                'sidebar_path' => $m['sidebar_path'],
                'submenus' => $m['submenus'],
            ], self::modules()),
        ];
    }

    /**
     * Format a manual entry into a concise, accurate user-facing Markdown response.
     */
    public static function formatAsMarkdown(array $entry): string
    {
        if (!empty($entry['answer'])) {
            return "👩‍🏫 **{$entry['title']}:**\n" . $entry['answer'];
        }

        if (empty($entry['steps'])) {
            return 'School ERP Manual sections available hain — specific module ya feature ka naam poochhein.';
        }

        $out = "📘 **{$entry['title']}**\n"
            . "**Navigation Path:** `{$entry['sidebar_path']}`";

        if (!empty($entry['url'])) {
            $out .= " — [Open Screen]({$entry['url']})";
        }

        $out .= "\n\n**Steps:**\n";
        foreach ($entry['steps'] as $idx => $step) {
            $out .= ($idx + 1) . ". {$step}\n";
        }

        if (!empty($entry['submenus'])) {
            $out .= "\n**Available Sub-options:** " . implode(' • ', array_slice($entry['submenus'], 0, 8));
        }

        return trim($out);
    }

    /**
     * Generate the full human-readable Markdown manual for docs/ERP_COMPLETE_MANUAL.md.
     */
    public static function toMarkdownDocument(): string
    {
        $lines = [
            '# School ERP — Complete Feature & Navigation Manual',
            '',
            '> Yeh manual live codebase ([app.blade.php](file:///c:/Users/horera/Desktop/school/resources/views/layouts/app.blade.php) aur modules views) ke har menu, sub-option, button aur workflow ka exact reference hai.',
            '',
            '---',
            '',
        ];

        $currentGroup = '';
        foreach (self::modules() as $mod) {
            if ($mod['sidebar_section'] !== $currentGroup) {
                $currentGroup = $mod['sidebar_section'];
                $lines[] = "## {$currentGroup}";
                $lines[] = '';
            }

            $lines[] = "### {$mod['title']}";
            $lines[] = "- **Exact Path:** `{$mod['sidebar_path']}`";
            if (!empty($mod['url'])) {
                $lines[] = "- **Route URL:** `{$mod['url']}`";
            }
            if (!empty($mod['submenus'])) {
                $lines[] = '- **Sub-options / Screens:**';
                foreach ($mod['submenus'] as $sub) {
                    $lines[] = "  - {$sub}";
                }
            }
            $lines[] = '- **Kaise Use Karein (Step-by-Step):**';
            foreach ($mod['steps'] as $i => $step) {
                $lines[] = '  ' . ($i + 1) . ". {$step}";
            }
            $lines[] = '';
        }

        return implode("\n", $lines);
    }
}
