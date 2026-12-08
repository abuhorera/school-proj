<?php

/*
|--------------------------------------------------------------------------
| Module registry — the catalogue an admin grants access to
|--------------------------------------------------------------------------
|
| config/permissions.php answers "may this ROLE touch money?". This file
| answers "which MODULES has the admin opened up for this USER?", so a
| teacher sees only the parts of the ERP the school granted them.
|
| Each module declares:
|   label        — shown on the access screen and in error messages
|   group        — 'management' or 'modules' (mirrors the sidebar sections)
|   icon         — FontAwesome class used on the access screen
|   summary      — one line of help text for the admin
|   controllers  — "Controller@method" patterns (same syntax as permissions.php)
|   routes       — route-name patterns, used for closure / aliased routes
|   actions      — which of view/create/edit/delete are meaningful here
|   teacher_default — granted to a teacher when nothing has been configured.
|                      true/false switches every action at once; an array names
|                      the actions, e.g. ['view'] for read-only access
|
| A request is matched against `controllers` first and `routes` second; the
| first module that matches wins, so order is significant.
|
*/

$crud = ['view', 'create', 'edit', 'delete'];
$readonly = ['view'];

return [

    /*
    | Actions a grant can carry. The middleware maps the HTTP verb and the
    | route name of a request onto one of these.
    */
    'actions' => [
        'view' => ['label' => 'View', 'help' => 'Open the pages and read the data'],
        'create' => ['label' => 'Create', 'help' => 'Add new records'],
        'edit' => ['label' => 'Edit', 'help' => 'Change records, approve, toggle, import'],
        'delete' => ['label' => 'Delete', 'help' => 'Remove records permanently'],
    ],

    /*
    | Sidebar / screen sections.
    */
    'groups' => [
        'management' => 'Management',
        'modules' => 'Modules & Facilities',
    ],

    /*
    | Roles that bypass module checks entirely (they already hold '*' in
    | config/permissions.php). Everyone else is checked against their grants.
    */
    'unrestricted_roles' => ['SUPERADMIN', 'SCHOOL_ADMIN'],

    /*
    | Roles whose access is managed per user on the teacher access screen.
    | Other roles (accountant, cashier) keep working off config/permissions.php
    | and are not module-restricted, so finance staff are unaffected.
    */
    'managed_roles' => ['TEACHER'],

    /*
    | Routes every signed-in user keeps, whatever their grants: the dashboard,
    | their own session, the management hub (its cards are gated one by one),
    | and anything not belonging to a module.
    */
    'always_allowed' => [
        'DashboardController@*',
        'AuthController@*',
        'ManagementController@index',
        'TeacherAccessController@*',
        'AuditLogController@*',
        'SettingsController@*',
        'SystemUpdateController@*',
        'PublicSiteController@*',
        'GatewayWebhookController@*',
    ],

    'registry' => [

        // ───────────────────────── Management (21) ─────────────────────────

        'fees' => [
            'label' => 'Finance & Fees',
            'group' => 'management',
            'icon' => 'fa-wallet',
            'summary' => 'Fee collection, due lists, challans, discounts and fine rules.',
            'controllers' => [
                'FeeController@*', 'ExternalPaymentController@*', 'BankDepositController@*',
                'YearEndController@*', 'WriteOffController@*', 'CreditController@*',
                'RefundController@*', 'ImportController@*', 'DataReviewController@*',
                'ReportController@*',
            ],
            'routes' => ['fees.*'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'accounts' => [
            'label' => 'Accounts & Ledger',
            'group' => 'management',
            'icon' => 'fa-calculator',
            'summary' => 'Income and expense heads, day book, bank accounts, chart of accounts.',
            'controllers' => ['AccountsController@*'],
            'routes' => ['accounts.*', 'management.accounts'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'students' => [
            'label' => 'Student Information',
            'group' => 'management',
            'icon' => 'fa-user-graduate',
            'summary' => 'Admissions, student list, guardians, behaviour, health and exits.',
            'controllers' => ['StudentController@*'],
            'routes' => ['students.*'],
            'actions' => $crud,
            'teacher_default' => true,
        ],

        'academics' => [
            'label' => 'Academics & Timetable',
            'group' => 'management',
            'icon' => 'fa-book-open',
            'summary' => 'Classes, sections, subjects, periods, timetable, promotions, attendance.',
            'controllers' => ['AcademicsController@*', 'AttendanceController@*'],
            'routes' => ['academics.*', 'attendance.*'],
            'actions' => $crud,
            'teacher_default' => true,
        ],

        'website' => [
            'label' => 'School Website',
            'group' => 'management',
            'icon' => 'fa-globe',
            'summary' => 'Public site pages, menus, gallery and enquiry content.',
            'controllers' => ['SchoolWebsiteController@*'],
            'routes' => ['website.*', 'page.*'],
            'actions' => $crud,
            // Teachers may read the public-site content; only admins change it.
            'teacher_default' => ['view'],
        ],

        'front_office' => [
            'label' => 'Front Office',
            'group' => 'management',
            'icon' => 'fa-id-card-clip',
            'summary' => 'Visitor book, postal records, calls, complaints and the gate terminal.',
            'controllers' => ['FrontOfficeController@*', 'ManagementController@frontOffice'],
            'routes' => ['front-office.*', 'management.front-office'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'leads' => [
            'label' => 'Lead Management',
            'group' => 'management',
            'icon' => 'fa-filter-circle-dollar',
            'summary' => 'Admission enquiry pipeline and follow-ups.',
            'controllers' => ['LeadController@*'],
            'routes' => ['leads.*', 'followup.*'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'exams' => [
            'label' => 'Offline Examinations',
            'group' => 'management',
            'icon' => 'fa-file-pen',
            'summary' => 'Exam schedules, marks entry, marksheets, admit cards and report cards.',
            'controllers' => ['ExamController@*'],
            'routes' => ['exams.*'],
            'actions' => $crud,
            'teacher_default' => true,
        ],

        'cbc' => [
            'label' => 'CBC Academics',
            'group' => 'management',
            'icon' => 'fa-diagram-project',
            'summary' => 'Competency based curriculum: pathways, strands, outcomes and evaluations.',
            'controllers' => ['CbcAcademicsController@*', 'ManagementController@hpcCbc'],
            'routes' => ['cbc.*', 'management.hpc-cbc'],
            'actions' => $crud,
            'teacher_default' => true,
        ],

        'online_exams' => [
            'label' => 'Online Examinations',
            'group' => 'management',
            'icon' => 'fa-laptop-code',
            'summary' => 'Question banks, online test papers and result analysis.',
            'controllers' => ['OnlineExamController@*'],
            'routes' => ['online-exams.*'],
            'actions' => $crud,
            'teacher_default' => true,
        ],

        'hr' => [
            'label' => 'Human Resource',
            'group' => 'management',
            'icon' => 'fa-users-gear',
            'summary' => 'Staff directory, departments, leave, attendance and payroll.',
            'controllers' => ['StaffController@*'],
            'routes' => ['staff.*'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'ptm' => [
            'label' => 'PTM Meetings',
            'group' => 'management',
            'icon' => 'fa-handshake',
            'summary' => 'Parent–teacher meeting slots, bookings and feedback.',
            'controllers' => ['PtmController@*', 'ManagementController@ptmLessonPlanner'],
            'routes' => ['ptm.*', 'management.ptm-lessons'],
            'uris' => ['/school/ptm', '/school/ptm/*'],
            'actions' => $crud,
            'teacher_default' => true,
        ],

        'lesson_planner' => [
            'label' => 'Lesson Planner',
            'group' => 'management',
            'icon' => 'fa-clipboard-list',
            'summary' => 'Syllabus breakdown, lesson plans, topics and completion tracking.',
            'controllers' => ['LessonPlannerController@*'],
            'routes' => ['lesson-plans.*', 'lessons.*', 'plan.*'],
            'uris' => ['/school/lesson-plans', '/school/lesson-plans/*'],
            'actions' => $crud,
            'teacher_default' => true,
        ],

        'daily_reports' => [
            'label' => 'Daily Teacher Reports',
            'group' => 'management',
            'icon' => 'fa-book-open',
            'summary' => 'Period-wise daily teaching log, topics covered, homework and admin review.',
            'controllers' => ['DailyReportController@*'],
            'routes' => ['daily-reports.*'],
            'actions' => $crud,
            'teacher_default' => true,
        ],

        'osm' => [
            'label' => 'OSM (On-screen Marking)',
            'group' => 'management',
            'icon' => 'fa-pen-ruler',
            'summary' => 'Answer-sheet scanning, marker allocation and on-screen evaluation.',
            'controllers' => ['OsmController@*'],
            'routes' => ['osm.*', 'marking.*'],
            'uris' => ['/school/osm', '/school/osm/*'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'qr_attendance' => [
            'label' => 'QR Code Attendance',
            'group' => 'management',
            'icon' => 'fa-qrcode',
            'summary' => 'QR session generation, scanning and attendance registers.',
            'controllers' => ['QrAttendanceController@*'],
            'routes' => ['qr-attendance.*'],
            'actions' => $crud,
            'teacher_default' => true,
        ],

        'biometric' => [
            'label' => 'Biometric Devices',
            'group' => 'management',
            'icon' => 'fa-fingerprint',
            'summary' => 'Device registry, enrolment, command queue and sync logs.',
            'controllers' => ['BiometricDeviceController@*', 'ManagementController@attendanceDevices'],
            'routes' => ['biometric.*', 'management.attendance-devices'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'assessment' => [
            'label' => 'Assessment',
            'group' => 'management',
            'icon' => 'fa-chart-simple',
            'summary' => 'Continuous assessment occurrences, marks and skill reports.',
            'controllers' => ['AssessmentController@*'],
            'routes' => ['assessment.*', 'assessments.*'],
            'actions' => $crud,
            'teacher_default' => true,
        ],

        'surveys' => [
            'label' => 'Surveys & Feedback',
            'group' => 'management',
            'icon' => 'fa-square-poll-vertical',
            'summary' => 'Survey builder, responses and parent feedback.',
            'controllers' => ['SurveyController@*'],
            'routes' => ['survey.*', 'surveys.*', 'feedback.*'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'compliance' => [
            'label' => 'Compliance & Governance',
            'group' => 'management',
            'icon' => 'fa-shield-halved',
            'summary' => 'Statutory registers, affiliations, safety drills and privacy requests.',
            'controllers' => [
                'ComplianceController@*', 'PrivacyComplianceController@*',
                'ManagementController@compliance',
            ],
            'routes' => ['compliance.*', 'privacy.*', 'management.compliance'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'hpc' => [
            'label' => 'Holistic Progress Card',
            'group' => 'management',
            'icon' => 'fa-child-reaching',
            'summary' => 'HPC domains, observations, self/peer reflection and printing.',
            'controllers' => ['HpcController@*'],
            'routes' => ['hpc.*', 'stage.*'],
            'actions' => $crud,
            'teacher_default' => true,
        ],

        'classrooms' => [
            'label' => 'Classrooms & Buildings',
            'group' => 'management',
            'icon' => 'fa-school-flag',
            'summary' => 'Blocks, rooms, capacity, clash detection and room bookings.',
            'controllers' => ['ClassroomController@*', 'ManagementController@classrooms'],
            'routes' => ['classrooms.*', 'rooms.*', 'buildings.*', 'bookings.*', 'management.classrooms'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        // ────────────────────── Modules & facilities (19) ──────────────────

        'live_classes' => [
            'label' => 'Live Classes',
            'group' => 'modules',
            'icon' => 'fa-video',
            'summary' => 'Scheduled online classes and joining links.',
            'controllers' => ['ModulesController@liveClasses', 'ModulesController@storeLiveClass'],
            'routes' => ['modules.live-classes*', 'study-center.live-classes'],
            'actions' => ['view', 'create'],
            'teacher_default' => true,
        ],

        'apps_center' => [
            'label' => 'Apps Center',
            'group' => 'modules',
            'icon' => 'fa-mobile-screen',
            'summary' => 'Parent and staff mobile app links and QR codes.',
            'controllers' => ['ModulesController@appsCenter'],
            'routes' => ['modules.apps'],
            'actions' => $readonly,
            'teacher_default' => true,
        ],

        'study_center' => [
            'label' => 'Study Center',
            'group' => 'modules',
            'icon' => 'fa-book-open-reader',
            'summary' => 'Classwork, syllabus, study material, homework and submissions.',
            'controllers' => [
                'ModulesController@studyCenter', 'ModulesController@*Classwork',
                'ModulesController@*Syllabus*', 'ModulesController@*Material',
                'ModulesController@*Homework*', 'ModulesController@studyGuide',
            ],
            'routes' => ['study-center.*', 'classwork.*', 'syllabus.*', 'materials.*', 'homework.*'],
            'actions' => $crud,
            'teacher_default' => true,
        ],

        'certificates' => [
            'label' => 'Certificates',
            'group' => 'modules',
            'icon' => 'fa-certificate',
            'summary' => 'Certificate designs, issuance register, requests and bulk generation.',
            'controllers' => [
                'ModulesController@certificates*',
                'ModulesController@*Certificate*',
                'ModulesController@generateCertificates',
                'ModulesController@printIssuedCertificate',
                'ModulesController@revokeIssuedCertificate',
                'ModulesController@exportIssuedCertificates',
                'ModulesController@handleCertificateRequest',
            ],
            'routes' => ['certificates.*', 'modules.certificates'],
            'uris' => ['/school/generate-document', '/school/certificate-templates'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'id_cards' => [
            'label' => 'ID Cards',
            'group' => 'modules',
            'icon' => 'fa-address-card',
            'summary' => 'Student and staff ID card templates and printing.',
            'controllers' => [
                // idCards* also covers idCardsStudents / idCardsStaff / idCardsDesigns,
                // the per-tab actions that replaced the three closure routes.
                'ModulesController@idCards*', 'ModulesController@generate*IdCards',
                'ModulesController@storeIdCardTemplate', 'ModulesController@setDefaultTemplate',
                'ModulesController@deleteIdCardTemplate',
            ],
            'routes' => ['id-cards.*', 'modules.id-cards', 'labels.*'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'communicate' => [
            'label' => 'Communicate',
            'group' => 'modules',
            'icon' => 'fa-bullhorn',
            'summary' => 'Notices, SMS/WhatsApp/email broadcasts and message templates.',
            'controllers' => ['CommunicateController@*', 'ModulesController@communicate'],
            'routes' => ['school.notices*', 'school.communicate*', 'school.comms*', 'modules.communicate'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'library' => [
            'label' => 'Library',
            'group' => 'modules',
            'icon' => 'fa-book',
            'summary' => 'Book catalogue, members and issue/return register.',
            'controllers' => ['ModulesController@library'],
            'routes' => ['library.*', 'modules.library', 'issues.*'],
            'uris' => ['/school/library', '/school/library/*'],
            'actions' => $crud,
            'teacher_default' => true,
        ],

        'inventory' => [
            'label' => 'Inventory & Store',
            'group' => 'modules',
            'icon' => 'fa-boxes-stacked',
            'summary' => 'Items, stock, purchase orders, GRN, suppliers and store sales.',
            'controllers' => ['InventoryController@*', 'ModulesController@inventory'],
            'routes' => ['school.inventory*', 'modules.inventory'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'transport' => [
            'label' => 'Transport',
            'group' => 'modules',
            'icon' => 'fa-bus',
            'summary' => 'Routes, stops, vehicles, drivers and student allocation.',
            'controllers' => ['TransportController@*', 'ModulesController@transport'],
            'routes' => ['transport.*', 'school.transport*', 'modules.transport'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'hostel' => [
            'label' => 'Hostel',
            'group' => 'modules',
            'icon' => 'fa-bed',
            'summary' => 'Hostels, rooms, allotment and warden records.',
            'controllers' => ['HostelController@*', 'ModulesController@hostel'],
            'routes' => ['hostel.*', 'school.hostel*', 'modules.hostel'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'help_center' => [
            'label' => 'Help Center',
            'group' => 'modules',
            'icon' => 'fa-circle-question',
            'summary' => 'Help articles, support tickets and the assistant.',
            'controllers' => ['HelpCenterController@*', 'ModulesController@helpCenter'],
            'routes' => ['school.help*', 'modules.help*'],
            'actions' => $crud,
            'teacher_default' => true,
        ],

        'assets' => [
            'label' => 'Asset Management',
            'group' => 'modules',
            'icon' => 'fa-warehouse',
            'summary' => 'Asset register, assignments, audits, maintenance and disposal.',
            'controllers' => ['AssetManagementController@*', 'ModulesController@assets'],
            'routes' => ['school.assets*', 'modules.assets'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'engagement' => [
            'label' => 'Engagement',
            'group' => 'modules',
            'icon' => 'fa-cake-candles',
            'summary' => 'Birthday greetings, card designs and engagement campaigns.',
            'controllers' => ['EngagementController@*', 'ModulesController@engagement'],
            'routes' => ['school.engagement*', 'modules.engagement'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'cctv' => [
            'label' => 'CCTV',
            'group' => 'modules',
            'icon' => 'fa-video-slash',
            'summary' => 'Camera registry and live monitoring wall.',
            'controllers' => ['ModulesController@cctv'],
            'routes' => ['cctv.*', 'modules.cctv'],
            'uris' => ['/school/cctv', '/school/cctv/*'],
            'actions' => $readonly,
            'teacher_default' => false,
        ],

        'alumni' => [
            'label' => 'Alumni',
            'group' => 'modules',
            'icon' => 'fa-user-group',
            'summary' => 'Alumni directory, events, RSVPs and contributions.',
            'controllers' => ['AlumniController@*', 'ModulesController@alumni'],
            'routes' => ['alumni.*', 'modules.alumni'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'labs' => [
            'label' => 'Labs',
            'group' => 'modules',
            'icon' => 'fa-flask',
            'summary' => 'Lab inventory, experiments, bookings and incident log.',
            'controllers' => ['LabController@*', 'ModulesController@labs'],
            'routes' => ['labs.*', 'modules.labs', 'incidents.*'],
            'actions' => $crud,
            'teacher_default' => true,
        ],

        'canteen' => [
            'label' => 'Canteen',
            'group' => 'modules',
            'icon' => 'fa-utensils',
            'summary' => 'Outlets, products, POS, wallets, shifts and settlements.',
            'controllers' => ['CanteenController@*'],
            'routes' => [
                'canteen.*', 'pos.*', 'wallets.*', 'shifts.*', 'outlets.*',
                'counters.*', 'settlements.*', 'leavers.*', 'refunds.*',
                'products.*', 'stock.*', 'items.*', 'modules.canteen',
            ],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'courses' => [
            'label' => 'Online Courses',
            'group' => 'modules',
            'icon' => 'fa-graduation-cap',
            'summary' => 'Course catalogue, batches, coupons, orders and refunds.',
            'controllers' => ['CourseController@*', 'ModulesController@courses'],
            'routes' => ['courses.*', 'orders.*', 'coupons.*', 'batches.*', 'modules.courses'],
            'actions' => $crud,
            'teacher_default' => false,
        ],

        'reports' => [
            'label' => 'Reports & Analytics',
            'group' => 'modules',
            'icon' => 'fa-chart-line',
            'summary' => 'Cross-module analytics and exports.',
            'controllers' => ['ModulesController@reports'],
            'routes' => ['modules.reports'],
            'actions' => $readonly,
            'teacher_default' => false,
        ],
    ],

    /*
    | Starter presets offered on the access screen. Each lists the modules it
    | grants and the actions within them; '*' means every action the module
    | supports. Admins can add their own presets, which are stored in the
    | permission_presets table.
    */
    'presets' => [

        'class_teacher' => [
            'name' => 'Class Teacher',
            'description' => 'Owns a section: students, attendance, marks, homework and parent contact.',
            'modules' => [
                'students' => ['view', 'edit'],
                'academics' => ['view'],
                'exams' => ['view', 'create', 'edit'],
                'assessment' => ['view', 'create', 'edit'],
                'hpc' => ['view', 'create', 'edit'],
                'study_center' => '*',
                'lesson_planner' => '*',
                'daily_reports' => ['view', 'create', 'edit'],
                'qr_attendance' => ['view', 'create', 'edit'],
                'ptm' => ['view', 'create', 'edit'],
                'live_classes' => '*',
                'library' => ['view'],
                'help_center' => '*',
                'apps_center' => ['view'],
            ],
        ],

        'subject_teacher' => [
            'name' => 'Subject Teacher',
            'description' => 'Teaches a subject across sections: planning, marks and material only.',
            'modules' => [
                'students' => ['view'],
                'academics' => ['view'],
                'exams' => ['view', 'create', 'edit'],
                'assessment' => ['view', 'create', 'edit'],
                'study_center' => '*',
                'lesson_planner' => '*',
                'daily_reports' => ['view', 'create', 'edit'],
                'live_classes' => '*',
                'help_center' => ['view', 'create'],
                'apps_center' => ['view'],
            ],
        ],

        'exam_coordinator' => [
            'name' => 'Exam Coordinator',
            'description' => 'Runs the exam cycle end to end, including on-screen marking.',
            'modules' => [
                'students' => ['view'],
                'academics' => ['view'],
                'exams' => '*',
                'online_exams' => '*',
                'osm' => '*',
                'assessment' => '*',
                'cbc' => ['view', 'edit'],
                'hpc' => ['view', 'edit'],
                'certificates' => ['view', 'create'],
                'help_center' => ['view'],
            ],
        ],

        'head_of_department' => [
            'name' => 'Head of Department',
            'description' => 'Subject teaching plus oversight of planning, PTM and lab resources.',
            'modules' => [
                'students' => ['view'],
                'academics' => ['view', 'edit'],
                'exams' => '*',
                'assessment' => '*',
                'cbc' => '*',
                'hpc' => '*',
                'lesson_planner' => '*',
                'daily_reports' => '*',
                'study_center' => '*',
                'online_exams' => '*',
                'ptm' => '*',
                'labs' => '*',
                'library' => ['view', 'create', 'edit'],
                'surveys' => ['view'],
                'live_classes' => '*',
                'help_center' => '*',
                'apps_center' => ['view'],
            ],
        ],

        'read_only' => [
            'name' => 'Read Only (Observer)',
            'description' => 'Can look at academic data but change nothing.',
            'modules' => [
                'students' => ['view'],
                'academics' => ['view'],
                'exams' => ['view'],
                'assessment' => ['view'],
                'hpc' => ['view'],
                'cbc' => ['view'],
                'study_center' => ['view'],
                'lesson_planner' => ['view'],
                'daily_reports' => ['view'],
                'apps_center' => ['view'],
            ],
        ],

        'no_access' => [
            'name' => 'No Access',
            'description' => 'Dashboard only. Use when onboarding or offboarding someone.',
            'modules' => [],
        ],
    ],
];
