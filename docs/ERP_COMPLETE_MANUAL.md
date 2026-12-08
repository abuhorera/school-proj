# School ERP — Complete Feature & Navigation Manual

> Yeh manual live codebase ([app.blade.php](file:///c:/Users/horera/Desktop/school/resources/views/layouts/app.blade.php) aur modules views) ke har menu, sub-option, button aur workflow ka exact reference hai.

---

## Top Navigation Bar

### Top Bar & Quick Action (+ Quick Action)
- **Exact Path:** `Top Header Bar → Academic Session Pill / Management Hub Pill / + Quick Action / User Profile`
- **Route URL:** `/school/dashboard`
- **Sub-options / Screens:**
  - Academic Session Switcher Pill
  - Management Hub Pill (/school/management)
  - + Quick Action → Add Student (/school/students/create)
  - + Quick Action → Collect Fees (POS) (/school/collect-fees)
  - + Quick Action → Mark Attendance (/school/students/attendance)
  - + Quick Action → Add Staff (/school/staff/create)
  - + Quick Action → Gate Pass Issue (/school/front-office/gate-passes)
  - Profile Menu → Settings / Profile / Logout
- **Kaise Use Karein (Step-by-Step):**
  1. Top header mein Academic Session switcher se current academic year check karein.
  2. Management Hub pill se ek page par saare modules dekh sakte hain.
  3. + Quick Action button se turant Add Student, Collect Fees (POS), Mark Attendance, Add Staff, ya Gate Pass Issue khol sakte hain.

## Core Sidebar Top

### Dashboard & Principal Morning Briefing
- **Exact Path:** `Sidebar → Dashboard (/school/dashboard)`
- **Route URL:** `/school/dashboard`
- **Sub-options / Screens:**
  - Dashboard (KPI Cards, Financial Trend, Attendance Chart, AI Assistant Widget)
  - Progress Reports (Portal View for Student / Parent)
- **Kaise Use Karein (Step-by-Step):**
  1. Sidebar me sabse upar **Dashboard** par click karein.
  2. Live KPI cards (Students, Staff, Attendance, Collected Today, Fees Due, Month Net, Leaves, Capacity) aur 15-day/7-day charts dekhein.
  3. AI Assistant widget me **Principal Morning Briefing (Live AI) → Generate** par click karke daily live summary banayein.

## Admin Controls (Top of Sidebar)

### Teacher Role & Access (Permissions)
- **Exact Path:** `Sidebar → Teacher Role & Access (/school/teacher-access)`
- **Route URL:** `/school/teacher-access`
- **Sub-options / Screens:**
  - Teacher Module Matrix (View / Create / Edit / Delete per teacher)
  - Role Defaults / Template
  - Permission Presets & Bulk Apply
  - Suspend / Restore Teacher Login
- **Kaise Use Karein (Step-by-Step):**
  1. Sidebar ke upar **Teacher Role & Access** par jayein (sirf Superadmin / School Admin ko dikhta hai).
  2. Teacher ke aage View / Create / Edit / Delete module checkboxes set karke save karein, ya Role Template / Preset apply karein.
  3. Zaroorat parne par teacher login ko Suspend ya Restore bhi kar sakte hain.

### System & AI Settings
- **Exact Path:** `Sidebar → System & AI Settings (/school/settings)`
- **Route URL:** `/school/settings`
- **Sub-options / Screens:**
  - Gemini API Configuration (Enable AI, Model Name, API Key, Base URL)
  - Daily Token Quota Settings
  - Test AI Connection Button
  - AI Usage Logs Overview
- **Kaise Use Karein (Step-by-Step):**
  1. Sidebar me **System & AI Settings** par click karein (Admin only).
  2. Gemini Enable toggle, Model (e.g. `gemini-3.5-flash-lite`), API Key, aur Daily User Token Quota fill karke **Save AI Settings** par click karein.
  3. Live connectivity verify karne ke liye **Test AI Connection** button dabayein.

## Core 21 Management Modules

### 1. Finance & Fees (16 Sub-options)
- **Exact Path:** `Sidebar → Finance & Fees`
- **Route URL:** `/school/collect-fees`
- **Sub-options / Screens:**
  - Fees Dashboard
  - ⚡ Collect Fees (POS)
  - Search Due Fees
  - All Transactions
  - Online Transactions
  - Fee Challans
  - Assign Fees
  - Fees Carry Forward
  - Fee Groups
  - Fees Discount
  - Fee Types
  - Generate Due Slip
  - Due Slip History
  - Fee Data Audit
  - Import Center
  - Late Fine Rules
- **Kaise Use Karein (Step-by-Step):**
  1. Fee lene ke liye **Sidebar → Finance & Fees → Collect Fees (POS)** kholein (ya + Quick Action → Collect Fees (POS)).
  2. Student ko naam, admission no, ya class se select karein, unpaid heads tick karein, discount/fine adjust karein aur payment method (Cash, UPI, Card, Bank) choose karke receipt generate karein.
  3. Baaki options: **Search Due Fees** se pending dues dekhein, **Generate Due Slip** se demand slip nikalein, **Fee Challans** se bank challan banayein, aur **Fee Groups / Fee Types / Assign Fees / Late Fine Rules** se structure configure karein.

### 2. Accounts
- **Exact Path:** `Sidebar → Accounts`
- **Route URL:** `/school/accounts`
- **Sub-options / Screens:**
  - Accounts Dashboard
  - Income
  - Expense
  - Income Heads
  - Expense Heads
  - Bank Accounts
  - Day Book
  - Chart of Accounts
- **Kaise Use Karein (Step-by-Step):**
  1. Sidebar me **Accounts** kholein.
  2. School income/expense record karne ke liye **Income** ya **Expense** me jayein aur pehle **Income Heads / Expense Heads** setup karein.
  3. Rozana ka ledger **Day Book** aur bank balances **Bank Accounts** / **Chart of Accounts** me dekhein.

### 3. Student Information (12 Sub-options)
- **Exact Path:** `Sidebar → Student Information`
- **Route URL:** `/school/students`
- **Sub-options / Screens:**
  - Student Dashboard
  - ⚡ Student Admission
  - Student List
  - Search by Photo
  - Parents & Guardians
  - Student Attendance
  - Behavior Records
  - Student Houses
  - Student Categories
  - TC & Exit
  - Health Records
  - Deleted Students
- **Kaise Use Karein (Step-by-Step):**
  1. Naya admission karne ke liye **Sidebar → Student Information → Student Admission** par jayein (Academic, Personal, Parents, Health tabs bharein aur submit karein).
  2. Students search karne ke liye **Student List** ya **Search by Photo** use karein; parents details **Parents & Guardians** me milengi.
  3. Rozana attendance ke liye **Student Attendance** aur school chhodne wale students ke liye **TC & Exit** / **Deleted Students** use karein.
  4. Bulk import ke liye AI Chatbot me Excel template maang kar upload bhi kar sakte hain.

### 4. Academics (11 Sub-options)
- **Exact Path:** `Sidebar → Academics`
- **Route URL:** `/school/academics`
- **Sub-options / Screens:**
  - Academic Dashboard
  - Academic Sessions
  - Classes
  - Sections
  - Subjects
  - Assign Subjects
  - Assign Electives
  - Assign Class Teacher
  - Manage Periods
  - ⚡ Class Timetable
  - Promote Students
- **Kaise Use Karein (Step-by-Step):**
  1. **Sidebar → Academics** me jaakar **Academic Sessions**, **Classes**, **Sections**, aur **Subjects** setup karein.
  2. **Assign Subjects** / **Assign Electives** se class subjects jodein aur **Assign Class Teacher** se in-charge set karein.
  3. **Manage Periods** me time slots banakar **Class Timetable** schedule karein; saal ke ant me **Promote Students** se agli class me promote karein.

### 5. School Website CMS
- **Exact Path:** `Sidebar → School Website`
- **Route URL:** `/school/website`
- **Sub-options / Screens:**
  - Website Overview
  - All Pages & Sections
  - Global Settings & Menu
  - Home Page / About Us / Academics / Admissions / Facilities / Student Life / Gallery / News / Contact / Disclosure
  - Public Website Preview
- **Kaise Use Karein (Step-by-Step):**
  1. **Sidebar → School Website** me jaakar **Global Settings & Menu** ya kisi bhi page (**Home Page**, **About Us**, **Admissions**, **Contact**, **Disclosure**, etc.) ko edit karein.

### 6. Front Office (8 Sub-options)
- **Exact Path:** `Sidebar → Front Office`
- **Route URL:** `/school/front-office`
- **Sub-options / Screens:**
  - Front Office Dashboard
  - Admission Enquiries
  - Visitor Book
  - Complaints & Grievances
  - Postal Records
  - Gate Passes
  - ⚡ Gate Terminal
  - Campus Workers
- **Kaise Use Karein (Step-by-Step):**
  1. Walk-in enquiries **Admission Enquiries** me, visitors **Visitor Book** me, aur complaints **Complaints & Grievances** me record karein.
  2. Gate pass issue/check-in-out karne ke liye **Gate Passes** ya **⚡ Gate Terminal** use karein; helper staff **Campus Workers** aur dak **Postal Records** me manage hote hain.

### 7. Lead Management (5 Sub-options)
- **Exact Path:** `Sidebar → Lead Management`
- **Route URL:** `/school/leads`
- **Sub-options / Screens:**
  - Lead Dashboard
  - Pipeline Board (Kanban)
  - All Leads Directory
  - Follow-up Tasks
  - Sources & Stages
- **Kaise Use Karein (Step-by-Step):**
  1. Admission pipeline track karne ke liye **Sidebar → Lead Management → Pipeline Board (Kanban)** ya **All Leads Directory** kholein.
  2. **Follow-up Tasks** se calls/reminders manage karein aur **Sources & Stages** se lead stages customize karein.

### 8. Offline Examinations (14 Sub-options)
- **Exact Path:** `Sidebar → Offline Examinations`
- **Route URL:** `/school/exams`
- **Sub-options / Screens:**
  - Exam Dashboard
  - Manage Offline Exams
  - Exam Types
  - Schedule & Marks Setup
  - ⚡ Enter Marks
  - Cocurricular Grades
  - Manage Grades
  - Generate Marksheet
  - Tabulation Sheet
  - Upload Marksheet
  - Manage Uploads
  - Teacher Remarks (AI Remark Drafter enabled)
  - Admit Cards (Hall Tickets)
  - Report Card Settings
- **Kaise Use Karein (Step-by-Step):**
  1. **Manage Offline Exams** me exam banayein aur **Schedule & Marks Setup** me date, max/pass marks set karein.
  2. **⚡ Enter Marks** aur **Cocurricular Grades** bharein; **Teacher Remarks** me AI se anonymized remarks draft karein.
  3. **Admit Cards (Hall Tickets)** se hall tickets print karein aur **Generate Marksheet** / **Tabulation Sheet** se report cards aur broadsheet PDF/print nikalein.

### 9. CBC Academics (6 Sub-options)
- **Exact Path:** `Sidebar → CBC Academics`
- **Route URL:** `/school/cbc`
- **Sub-options / Screens:**
  - CBC Dashboard
  - Strands & Outcomes
  - CBC Assessments
  - Core Competencies
  - Pathways & Tracks
  - CBC Reports
- **Kaise Use Karein (Step-by-Step):**
  1. Competency-based evaluation ke liye **Sidebar → CBC Academics** me Strands, Competencies, Assessments aur CBC Reports manage karein.

### 10. Online Examinations (4 Sub-options)
- **Exact Path:** `Sidebar → Online Examinations`
- **Route URL:** `/school/online-exams`
- **Sub-options / Screens:**
  - Online Exam Dashboard
  - Manage Online Exams
  - Question Bank (AI Question Generator from Topic/PDF/Image)
  - Chapters & Topics
- **Kaise Use Karein (Step-by-Step):**
  1. **Sidebar → Online Examinations → Question Bank** me manual ya **AI Generate Questions** (Topic, Class/Subject ya PDF/Image upload) se MCQs banayein.
  2. Uske baad **Manage Online Exams** me paper publish aur schedule karein.

### 11. Human Resource (12 Sub-options)
- **Exact Path:** `Sidebar → Human Resource`
- **Route URL:** `/school/staff`
- **Sub-options / Screens:**
  - Staff Directory
  - ⚡ Add Staff
  - Staff Attendance
  - Payroll
  - Set Salary
  - Salary Templates
  - Approve Leave
  - Leave Types
  - Departments
  - Designations
  - Manage Staff Loans
  - Staff ID Card (HR shortcut)
- **Kaise Use Karein (Step-by-Step):**
  1. Teacher ya staff add karne ke liye **Sidebar → Human Resource → Add Staff** (ya + Quick Action → Add Staff) use karein.
  2. Attendance **Staff Attendance** me, leaves **Approve Leave** me, salary **Set Salary / Salary Templates / Payroll** me, aur staff ID card **Staff ID Card** (ya **ID Cards → Staff ID Cards**) se manage karein.

### 12. PTM Meetings (6 Sub-options)
- **Exact Path:** `Sidebar → PTM Meetings`
- **Route URL:** `/school/ptm`
- **Sub-options / Screens:**
  - PTM Dashboard
  - PTM Schedule Meetings
  - PTM Guide
  - PTM Attendance & Remarks
  - PTM Follow-ups
  - PTM Reports
- **Kaise Use Karein (Step-by-Step):**
  1. Parent-Teacher Meetings schedule karne, attendance/remarks record karne aur follow-ups ke liye **Sidebar → PTM Meetings** use karein.

### 13. Lesson Planner & Daily Teacher Reports
- **Exact Path:** `Sidebar → Lesson Planner / Daily Teacher Reports`
- **Route URL:** `/school/lesson-plans`
- **Sub-options / Screens:**
  - Lesson Planner Dashboard
  - Lesson Plans (AI Lesson Plan Generator on Create screen)
  - Lesson Planner Guide
  - Lesson Plan Review
  - Lesson Plan Approvals
  - Lesson Plan Coverage
  - Lesson Plan Reports
  - Lesson Planner Settings
  - Daily Teacher Reports
- **Kaise Use Karein (Step-by-Step):**
  1. **Sidebar → Lesson Planner → Lesson Plans** me naya lesson plan banate samay **AI Generate Lesson Plan** button se learning objectives aur activities auto-generate kar sakte hain.
  2. Principal/Coordinator review aur approval **Lesson Plan Review / Approvals** se aur teachers ki daily class dairy **Daily Teacher Reports** me hoti hai.

### 14. OSM Module & Assessment
- **Exact Path:** `Sidebar → OSM Module / Assessment`
- **Route URL:** `/school/osm`
- **Sub-options / Screens:**
  - OSM Dashboard / OSM Sessions / OSM Evaluate / OSM Moderation / OSM Reports / OSM Guide
  - Assessment Dashboard / Assessments / Assessment Guide / Assessment Reports
- **Kaise Use Karein (Step-by-Step):**
  1. On-Screen Marking ke liye **OSM Module** (Sessions → Evaluate → Moderation → Reports) aur classroom tests ke liye **Assessment** module use karein.

### 15. QR Code Attendance & Biometric Devices
- **Exact Path:** `Sidebar → QR Code Attendance / Biometric Devices`
- **Route URL:** `/school/qr-attendance`
- **Sub-options / Screens:**
  - QR Code Attendance: QR Attendance, QR Attendance Setting, QR Attendance Report, QR Scan Audit
  - Biometric Devices: All Devices, Attendance Logs, Face Monitoring, Agent Logs
- **Kaise Use Karein (Step-by-Step):**
  1. ID Card QR scan se attendance mark karne ke liye **Sidebar → QR Code Attendance → QR Attendance** scanner open karein.
  2. Fingerprint/Face biometric machines setup aur punch logs **Sidebar → Biometric Devices** me dekhein.

### 16. Surveys, Compliance, HPC & Classrooms
- **Exact Path:** `Sidebar → Surveys & Feedback / Compliance & Governance / Holistic Progress Card / Classrooms`
- **Route URL:** `/school/hpc`
- **Sub-options / Screens:**
  - Surveys & Feedback: Survey Dashboard, All Surveys (AI Sentiment Summary on Report), My Surveys, Feedback Triage, Survey Guide
  - Compliance & Governance: Overview, School Profile, Compliance Packs, Field Settings, Document Vault, Checklist, Data Records, Validator, Government Reports, Inspections, Calendar
  - Holistic Progress Card (HPC): HPC Dashboard, HPC Activities, Progress Cards (AI Part C Summary), HPC Frameworks, Card Appearance
  - Classrooms: Classroom List, Buildings & Blocks, Room Label Matching, Room Plan, Capacity, Room Timetable, Free Rooms, Room Usage, Room Clashes, Room Bookings, Room Maintenance
- **Kaise Use Karein (Step-by-Step):**
  1. Surveys banane aur **AI Sentiment Summary** dekhne ke liye **Surveys & Feedback → All Surveys → Report** kholein.
  2. NEP Holistic Progress Card **Holistic Progress Card → Progress Cards** me, compliance **Compliance & Governance** me, aur room allocation/clashes **Classrooms** me manage karein.

## MODULES (19) — Sidebar ke 19 Modules section ke andar

### ID Cards (Student ID Cards, Staff ID Cards & Card Designs)
- **Exact Path:** `Sidebar → MODULES (19) → ID Cards → Student ID Cards (ya Staff ID Cards / Card Designs)`
- **Route URL:** `/school/id-cards/students`
- **Sub-options / Screens:**
  - Student ID Cards (/school/id-cards/students)
  - Staff ID Cards (/school/id-cards/staff)
  - Card Designs (/school/id-cards/designs)
- **Kaise Use Karein (Step-by-Step):**
  1. Left sidebar mein neeche **MODULES (19)** section par scroll karein aur **ID Cards** menu open karein.
  2. **ID Cards** ke andar teen sub-options milte hain: **Student ID Cards**, **Staff ID Cards**, aur **Card Designs** — Student card ke liye **Student ID Cards** par click karein.
  3. **Choose a Class** box mein **Class**, **Section**, ya **Search Student** (Name / Roll / Admission No) select karke **Show Students** button dabayein.
  4. **Print Cards** section mein **Card Design** template select karein, **Print As** choose karein (`Sheet of cards (many per page)` ya `One card per page (Card Printer Direct)`), aur zaroorat ho toh **Print Layout & Card Setup** me Card Size (e.g. CR80 Portrait/Landscape, A7/A6/Custom), Paper (A4/A3/Letter), Orientation, Margin, Gap aur Cut marks set karein.
  5. Neeche **Students List** table mein checkboxes tick karein (ya **Select All** use karein) jin students ke ID cards chahiye.
  6. Upar diye gaye action buttons mein se **Print Preview**, **Download PDF**, ya **Download as Images (ZIP)** par click karke ID cards preview aur print karein.

## MODULES (19)

### Certificates (Templates & Document Generation)
- **Exact Path:** `Sidebar → MODULES (19) → Certificates → Certificate Templates / Certificates & Documents`
- **Route URL:** `/school/modules/certificates?tab=generate`
- **Sub-options / Screens:**
  - Certificate Templates (tab=templates)
  - Certificates & Documents (tab=generate)
- **Kaise Use Karein (Step-by-Step):**
  1. Sidebar me **MODULES (19) → Certificates** open karein.
  2. **Certificate Templates** tab me template design/configure karein aur **Certificates & Documents** tab me student aur certificate type (Bonafide, Character, Transfer/TC, Participation, etc.) select karke generate/print karein.

### Live Classes, Apps Center & Study Center
- **Exact Path:** `Sidebar → MODULES (19) → Live Classes / Apps Center / Study Center`
- **Route URL:** `/school/study-center`
- **Sub-options / Screens:**
  - Live Classes: Manage Live Classes, Live Class Settings
  - Apps Center (/school/modules/apps-center)
  - Study Center: Dashboard, Classwork & Logbook, Manage Syllabus, Manage Resources, Homework & Assignments
- **Kaise Use Karein (Step-by-Step):**
  1. Online classes ke liye **MODULES (19) → Live Classes** use karein.
  2. Homework, syllabus, classwork logbook aur study material share karne ke liye **MODULES (19) → Study Center** me jayein.

### Communicate (Notices, Events, Broadcast & Gallery)
- **Exact Path:** `Sidebar → MODULES (19) → Communicate`
- **Route URL:** `/school/communicate/broadcast/create`
- **Sub-options / Screens:**
  - Notice Board
  - Events & Holidays
  - Compose Broadcast (AI Draft Assistant included)
  - Broadcast History
  - Image Gallery
  - Comms Wallet
- **Kaise Use Karein (Step-by-Step):**
  1. **MODULES (19) → Communicate** me **Notice Board** par notices, **Events & Holidays** par calendar holidays, aur **Compose Broadcast** me SMS/WhatsApp/Email messages (AI Draft ke saath) bhej sakte hain.

### Library (Issue / Return & Book Catalog)
- **Exact Path:** `Sidebar → MODULES (19) → Library`
- **Route URL:** `/school/modules/library?tab=dashboard`
- **Sub-options / Screens:**
  - Library Dashboard
  - Issue / Return Book
  - Manage Books
  - Book Categories
- **Kaise Use Karein (Step-by-Step):**
  1. **Sidebar → MODULES (19) → Library** open karein.
  2. **Manage Books** & **Book Categories** me books add karein aur **Issue / Return Book** tab se students/staff ko books issue ya return mark karein.

### Inventory (Stock, POS Sales, Purchase Orders & GRN)
- **Exact Path:** `Sidebar → MODULES (19) → Inventory`
- **Route URL:** `/school/inventory`
- **Sub-options / Screens:**
  - Inventory Dashboard
  - Issue Item
  - Add Stock
  - Item List
  - Item Categories
  - Suppliers
  - Point of Sale
  - Sales History
  - Purchase Orders
  - Goods Receipts
  - Supplier Payments
- **Kaise Use Karein (Step-by-Step):**
  1. **Sidebar → MODULES (19) → Inventory** me **Item Categories / Item List** add karke **Add Stock** ya **Purchase Orders → Goods Receipts** se stock badhayein.
  2. Staff/students ko item dene ke liye **Issue Item** ya uniforms/books sell karne ke liye **Point of Sale** use karein.

### Transport (Vehicles, Routes, Drivers & Live Tracking)
- **Exact Path:** `Sidebar → MODULES (19) → Transport`
- **Route URL:** `/school/transport`
- **Sub-options / Screens:**
  - Transport Dashboard
  - Manage Vehicles
  - Live Operations
  - Manage Routes
  - Live Vehicle Tracking
  - Drivers
- **Kaise Use Karein (Step-by-Step):**
  1. **Sidebar → MODULES (19) → Transport** me **Manage Vehicles**, **Drivers**, aur **Manage Routes** (stops & fare ke saath) setup karein, aur **Live Operations / Live Vehicle Tracking** monitor karein.

### Hostel (Hostels, Rooms & Student Allocation)
- **Exact Path:** `Sidebar → MODULES (19) → Hostel`
- **Route URL:** `/school/hostel`
- **Sub-options / Screens:**
  - Hostel Dashboard
  - Student Allocation
  - Manage Rooms
  - Room Types
  - Manage Hostels
- **Kaise Use Karein (Step-by-Step):**
  1. **Sidebar → MODULES (19) → Hostel** me pehle **Manage Hostels**, **Room Types**, aur **Manage Rooms** add karein, phir **Student Allocation** se bed assign karein.

### Help Center & AI Chatbot (with Excel Import)
- **Exact Path:** `Sidebar → MODULES (19) → Help Center`
- **Route URL:** `/school/help-center/chatbot`
- **Sub-options / Screens:**
  - Manage Categories
  - Browse Articles
  - AI Chatbot (/school/help-center/chatbot + Floating ✨ AI Button bottom-right)
- **Kaise Use Karein (Step-by-Step):**
  1. **Sidebar → MODULES (19) → Help Center → AI Chatbot** (ya har screen ke bottom-right me ✨ AI button) kholein.
  2. Live school data poochhein ya **📎 Attach** button se Student/Staff Excel (.xlsx) upload karke bulk import karein.

### Asset Management, Engagement, CCTV, Alumni & Labs
- **Exact Path:** `Sidebar → MODULES (19) → Asset Management / Engagement / CCTV / Alumni / Labs`
- **Route URL:** `/school/assets`
- **Sub-options / Screens:**
  - Asset Management: Dashboard, Asset Register, Categories, Assignments, Depreciation, Maintenance, Disposals, Audits, Reports
  - Engagement: Creatives, Birthday Manager, Festival Greetings, Auto-send Settings
  - CCTV: Camera Wall, CCTV Cameras, CCTV Access Log
  - Alumni: Dashboard, Alumni Directory, Alumni Events, Event Check-in, Alumni Guide
  - Labs: Lab List, Practical Register, Lab Incidents, Lab Batches, Lab Issue Desk, Lab Reports, Lab Guide
- **Kaise Use Karein (Step-by-Step):**
  1. School assets & depreciation **Asset Management** me, auto birthday/festival creatives **Engagement** me, cameras **CCTV** me, ex-students **Alumni** me, aur science/computer practicals & equipment **Labs** me manage karein.

### Canteen (POS, Campus Wallets, Stock & Settlements)
- **Exact Path:** `Sidebar → MODULES (19) → Canteen`
- **Route URL:** `/school/canteen`
- **Sub-options / Screens:**
  - Canteen Dashboard
  - POS / Counter Sales
  - Campus Wallets / Wallet Transactions / Wallet Top-ups
  - Menu & Products / Canteen Stock & Suppliers / Canteens & Outlets
  - Shifts & Day Sheet / Canteen Refunds / Wallet Leavers / Canteen Reports / Accounts / Settlements / Settings / My Campus Wallet
- **Kaise Use Karein (Step-by-Step):**
  1. **Sidebar → MODULES (19) → Canteen** me products setup karke **POS / Counter Sales** se billing karein aur **Campus Wallets / Wallet Top-ups** se student wallet balance manage karein.

### Online Courses & Reports Analytics
- **Exact Path:** `Sidebar → MODULES (19) → Online Courses / Reports & Analytics`
- **Route URL:** `/school/courses`
- **Sub-options / Screens:**
  - Online Courses: Dashboard, All Courses, Course Marking Queue, My Learning, Course Reports, Course Certificates, Course Orders, Course Coupons, Course Categories, Course Settings, Courses Guide
  - Reports & Analytics (/school/reports)
- **Kaise Use Karein (Step-by-Step):**
  1. Recorded video courses, enrollments, coupons aur certificates **MODULES (19) → Online Courses** me manage karein; school-wide reports **Reports & Analytics** me dekhein.
