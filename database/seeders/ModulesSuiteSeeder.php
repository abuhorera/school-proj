<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Database\Seeders\Concerns\SeedsOnce;

class ModulesSuiteSeeder extends Seeder
{
    use SeedsOnce;

    public function run(): void
    {
        // 1. Library Seeding
        $catSciId = $this->onceId('book_categories', 'code', [
            'name' => 'Science & Mathematics',
            'code' => 'SCI-MATH',
            'description' => 'Textbooks and reference material for STEM',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        $catLitId = $this->onceId('book_categories', 'code', [
            'name' => 'Literature & Languages',
            'code' => 'LIT-LANG',
            'description' => 'English, Hindi, and Regional literature classics',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $book1 = $this->onceId('library_books', 'book_no', [
            'title' => 'Concepts of Physics (Vol 1 & 2)',
            'book_no' => 'BK-1001',
            'isbn_no' => '978-8177091878',
            'author' => 'Dr. H.C. Verma',
            'publisher' => 'Bharati Bhawan',
            'category_id' => $catSciId,
            'rack_no' => 'Rack A-2',
            'quantity' => 10,
            'available_quantity' => 8,
            'price' => 450.00,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $book2 = $this->onceId('library_books', 'book_no', [
            'title' => 'To Kill a Mockingbird',
            'book_no' => 'BK-1002',
            'isbn_no' => '978-0446310789',
            'author' => 'Harper Lee',
            'publisher' => 'Grand Central Publishing',
            'category_id' => $catLitId,
            'rack_no' => 'Rack L-4',
            'quantity' => 5,
            'available_quantity' => 4,
            'price' => 320.00,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $this->onceEach('book_issues', ['book_id', 'member_id'], [
            [
                'book_id' => $book1,
                'member_type' => 'Student',
                'member_id' => 1,
                'member_name' => 'Aarav Sharma',
                'issue_date' => now()->subDays(5)->toDateString(),
                'due_date' => now()->addDays(9)->toDateString(),
                'return_date' => null,
                'status' => 'Issued',
                'notes' => 'Issued for board exam preparation',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'book_id' => $book2,
                'member_type' => 'Staff',
                'member_id' => 1,
                'member_name' => 'Mrs. Sunita Rao',
                'issue_date' => now()->subDays(12)->toDateString(),
                'due_date' => now()->subDays(2)->toDateString(),
                'return_date' => now()->toDateString(),
                'status' => 'Returned',
                'notes' => 'Returned on time without damage',
                'created_at' => now(),
                'updated_at' => now()
            ]
        ]);

        // 2. Inventory Seeding
        $invCat1 = $this->onceId('inventory_categories', 'name', [
            'name' => 'School Uniforms & Kits',
            'description' => 'Blazers, shirts, skirts, ties, sportswear',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        $invCat2 = $this->onceId('inventory_categories', 'name', [
            'name' => 'Stationery & Notebooks',
            'description' => 'Graph books, ruled notebooks, school diaries',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $supp1 = $this->onceId('inventory_suppliers', 'name', [
            'name' => 'Apex Educational Apparels',
            'phone' => '+91 98765 43210',
            'email' => 'sales@apexapparels.com',
            'address' => 'Industrial Area Phase 2, New Delhi',
            'contact_person' => 'Rajesh Gupta',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $this->onceEach('inventory_items', 'name', [
            [
                'name' => 'School Blazer (Navy Blue, Size 34)',
                'category_id' => $invCat1,
                'unit' => 'pcs',
                'unit_price' => 1250.00,
                'stock_quantity' => 45,
                'reorder_level' => 10,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'School Diary & Planner 2026-27',
                'category_id' => $invCat2,
                'unit' => 'pcs',
                'unit_price' => 150.00,
                'stock_quantity' => 120,
                'reorder_level' => 25,
                'created_at' => now(),
                'updated_at' => now()
            ]
        ]);

        // 3. Transport Seeding
        $vehId1 = $this->onceId('transport_vehicles', 'vehicle_no', [
            'vehicle_no' => 'DL-01-AB-1234',
            'vehicle_model' => 'Tata Starbus 40-Seater',
            'seating_capacity' => 40,
            'driver_name' => 'Ramesh Kumar',
            'driver_phone' => '+91 98111 22334',
            'driver_license' => 'DL-COMM-2019-9876',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $vehId2 = $this->onceId('transport_vehicles', 'vehicle_no', [
            'vehicle_no' => 'DL-01-CD-5678',
            'vehicle_model' => 'Eicher Skyline Pro 32-Seater',
            'seating_capacity' => 32,
            'driver_name' => 'Mohinder Singh',
            'driver_phone' => '+91 98222 33445',
            'driver_license' => 'DL-COMM-2021-4321',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $this->onceEach('transport_routes', 'route_title', [
            [
                'route_title' => 'Route 1: City Center to Campus via Main Market',
                'vehicle_id' => $vehId1,
                'fare' => 1800.00,
                'start_point' => 'Clock Tower Circle',
                'end_point' => 'School Main Gate',
                'stops_json' => json_encode(['Clock Tower', 'Green Park Metro', 'Civic Hospital', 'Civil Lines', 'Campus Gate']),
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'route_title' => 'Route 2: South Extension to Campus via Ring Road',
                'vehicle_id' => $vehId2,
                'fare' => 2200.00,
                'start_point' => 'South Extension Market',
                'end_point' => 'School Main Gate',
                'stops_json' => json_encode(['South Ext Part 1', 'Defence Colony Flyover', 'Lajpat Nagar', 'Campus Gate']),
                'created_at' => now(),
                'updated_at' => now()
            ]
        ]);

        // 4. Hostel Seeding
        $hostelBlock = $this->onceId('hostel_blocks', 'name', [
            'name' => 'Tagore Boys Senior Hostel',
            'type' => 'Boys',
            'warden_name' => 'Dr. K.P. Verma',
            'warden_phone' => '+91 97111 44556',
            'address' => 'North Residential Enclave, Campus Wing C',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $hostelId = DB::table('hostels')->value('id') ?? DB::table('hostels')->insertGetId([
            'name' => 'Tagore Boys Senior Hostel',
            'type' => 'Boys',
            'address' => 'North Residential Enclave, Campus Wing C',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        $roomTypeId = DB::table('hostel_room_types')->value('id') ?? DB::table('hostel_room_types')->insertGetId([
            'name' => 'Non AC Twin Sharing',
            'fare' => 4500.00,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $hostelRoom = $this->onceId('hostel_rooms', 'room_number', [
            'hostel_id' => $hostelId,
            'block_id' => $hostelBlock,
            'room_type_id' => $roomTypeId,
            'room_number' => 'TB-201',
            'capacity' => 2,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $this->onceEach('hostel_allocations', 'student_id', [
            'hostel_room_id' => $hostelRoom,
            'room_id' => $hostelRoom,
            'student_id' => 1,
            'allocated_at' => now(),
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        // 5. CCTV Cameras Seeding
        $this->onceEach('cctv_cameras', 'camera_name', [
            ['camera_name' => 'CAM-01 (Main Entry Gate)', 'location' => 'Main Gate Barrier', 'ip_address' => '192.168.1.101', 'status' => 'Online', 'resolution' => '4K UltraHD', 'created_at' => now(), 'updated_at' => now()],
            ['camera_name' => 'CAM-02 (Central Corridor)', 'location' => 'Academic Block 1st Floor', 'ip_address' => '192.168.1.102', 'status' => 'Online', 'resolution' => '1080p Full HD', 'created_at' => now(), 'updated_at' => now()],
            ['camera_name' => 'CAM-03 (Senior Science Lab)', 'location' => 'Science Block Room 104', 'ip_address' => '192.168.1.103', 'status' => 'Online', 'resolution' => '1080p Full HD', 'created_at' => now(), 'updated_at' => now()],
            ['camera_name' => 'CAM-04 (Sports Ground & Pavilion)', 'location' => 'Athletic Track East Stand', 'ip_address' => '192.168.1.104', 'status' => 'Online', 'resolution' => '4K PTZ Camera', 'created_at' => now(), 'updated_at' => now()]
        ]);

        // 6. Alumni Seeding
        $this->onceEach('alumni_members', 'email', [
            ['name' => 'Priya Nair', 'batch_year' => '2019', 'current_job' => 'Senior Software Engineer', 'company' => 'Google Bangalore', 'email' => 'priya.nair@alumni.org', 'phone' => '+91 99887 66554', 'city' => 'Bengaluru', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Rohan Sen', 'batch_year' => '2018', 'current_job' => 'Data Scientist', 'company' => 'Microsoft AI Lab', 'email' => 'rohan.sen@alumni.org', 'phone' => '+91 98776 55443', 'city' => 'Hyderabad', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Ananya Bose', 'batch_year' => '2021', 'current_job' => 'Medical Researcher', 'company' => 'AIIMS New Delhi', 'email' => 'ananya.bose@alumni.org', 'phone' => '+91 97665 44332', 'city' => 'New Delhi', 'created_at' => now(), 'updated_at' => now()]
        ]);

        $this->onceEach('alumni_events', 'title', [
            ['title' => 'Decennial Grand Reunion 2026', 'type' => 'batch_reunion', 'starts_at' => now()->addDays(45)->setTime(17, 0), 'venue' => 'School Main Auditorium', 'description' => 'Annual gathering for alumni batches of 2015-2025 with keynote and awards.', 'capacity' => 180, 'status' => 'published', 'public_token' => Str::random(32), 'created_at' => now(), 'updated_at' => now()]
        ]);

        // 7. Labs Seeding
        $lab1 = $this->onceId('lab_records', 'name', [
            'name' => 'Advanced Robotics & AI Studio',
            'lab_type' => 'Computer',
            'incharge_name' => 'Er. Vikram Mehta',
            'capacity' => 35,
            'equipment_count' => 32,
            'status' => 'Operational',
            'created_at' => now(),
            'updated_at' => now()
        ]);
        $lab2 = $this->onceId('lab_records', 'name', [
            'name' => 'Chemistry & Material Science Lab',
            'lab_type' => 'Chemistry',
            'incharge_name' => 'Dr. Meenakshi Soni',
            'capacity' => 40,
            'equipment_count' => 50,
            'status' => 'Operational',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $this->onceEach('lab_sessions', 'topic', [
            ['lab_id' => $lab1, 'class_name' => 'Class 10-A', 'subject_name' => 'Robotics & Coding', 'topic' => 'Arduino Sensor Interfacing & PWM Motors', 'experiment' => 'Arduino Sensor Interfacing & PWM Motors', 'session_date' => now()->toDateString(), 'batch_name' => 'Batch 1 (Roll 1-20)', 'created_at' => now(), 'updated_at' => now()],
            ['lab_id' => $lab2, 'class_name' => 'Class 12-Science', 'subject_name' => 'Chemistry Practical', 'topic' => 'Titration & Salt Analysis (Oxalic Acid vs KMnO4)', 'experiment' => 'Titration & Salt Analysis (Oxalic Acid vs KMnO4)', 'session_date' => now()->subDay()->toDateString(), 'batch_name' => 'Batch A', 'created_at' => now(), 'updated_at' => now()]
        ]);

        // 8. Canteen Products & Wallets
        $this->onceEach('canteen_products', 'name', [
            ['name' => 'Grilled Cheese Vegetable Sandwich', 'category' => 'Snacks', 'price' => 45.00, 'cost_price' => 25.00, 'stock_qty' => 50, 'is_available' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Fresh Pressed Orange Juice (300ml)', 'category' => 'Beverages', 'price' => 40.00, 'cost_price' => 22.00, 'stock_qty' => 35, 'is_available' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Wholesome Thali (Roti, Dal, Rice, Sabzi)', 'category' => 'Meals', 'price' => 85.00, 'cost_price' => 50.00, 'stock_qty' => 60, 'is_available' => true, 'created_at' => now(), 'updated_at' => now()]
        ]);

        $walletId = $this->onceId('canteen_wallets', 'wallet_no', [
            'wallet_no' => 'CW-000001',
            'holder_type' => 'student',
            'holder_id' => 1,
            'user_type' => 'Student',
            'user_id' => 1,
            'user_name' => 'Aarav Sharma (10-A)',
            'balance' => 650.00,
            'daily_limit' => 200.00,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $this->onceEach('canteen_transactions', 'txn_no', [
            ['txn_no' => 'TXN-SEED-0001', 'wallet_id' => $walletId, 'type' => 'topup', 'direction' => 'credit', 'method' => 'upi', 'amount' => 500.00, 'balance_before' => 235.00, 'balance_after' => 735.00, 'description' => 'Online Parent UPI Wallet Top-up', 'reference_no' => 'TXN-982347', 'created_at' => now()->subDays(2), 'updated_at' => now()->subDays(2)],
            ['txn_no' => 'TXN-SEED-0002', 'wallet_id' => $walletId, 'type' => 'purchase', 'direction' => 'debit', 'method' => 'wallet', 'amount' => 85.00, 'balance_before' => 735.00, 'balance_after' => 650.00, 'description' => 'POS Purchase: 1x Wholesome Thali', 'reference_no' => 'POS-INV-1092', 'created_at' => now()->subHours(4), 'updated_at' => now()->subHours(4)]
        ]);

        // 9. Online Courses LMS
        $this->onceEach('online_courses', 'slug', [
            ['title' => 'Python Programming & Problem Solving for High School', 'slug' => 'python-programming-highschool', 'category' => 'Computer Science', 'instructor_name' => 'Er. Vikram Mehta', 'description' => 'Learn programming fundamentals, loops, functions, lists, and build small games.', 'price' => 0.00, 'lessons_count' => 12, 'duration_hours' => 18, 'is_published' => true, 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'CBSE Class 10 Board Mathematics Crash Course', 'slug' => 'cbse-10-maths-crash-course', 'category' => 'Mathematics', 'instructor_name' => 'Mrs. Sunita Rao', 'description' => 'Comprehensive revision of Real Numbers, Trigonometry, and Surface Areas.', 'price' => 499.00, 'lessons_count' => 15, 'duration_hours' => 24, 'is_published' => true, 'created_at' => now(), 'updated_at' => now()]
        ]);

        // 10. Assets Seeding
        $this->onceEach('asset_items', 'asset_code', [
            ['name' => 'Interactive Digital Smartboard 75-inch 4K', 'asset_code' => 'AST-IT-001', 'category' => 'IT & Electronics', 'purchase_date' => now()->subMonths(6)->toDateString(), 'cost_price' => 145000.00, 'current_value' => 125000.00, 'location' => 'Room 101 - Multimedia Classroom', 'condition' => 'Good', 'assigned_to' => 'Academic Dept', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'High-Performance Physics Spectrometer Kit', 'asset_code' => 'AST-LAB-042', 'category' => 'Lab Equipment', 'purchase_date' => now()->subMonths(14)->toDateString(), 'cost_price' => 38000.00, 'current_value' => 32000.00, 'location' => 'Science Block Room 102', 'condition' => 'Good', 'assigned_to' => 'Dr. H. Verma', 'created_at' => now(), 'updated_at' => now()]
        ]);

        // 11. Live Classes Seeding
        $this->onceEach('live_class_sessions', 'meeting_id', [
            ['title' => 'Physics Doubt Clearing Session: Optics & Reflection', 'platform' => 'Zoom', 'meeting_id' => '892 4819 1928', 'join_url' => 'https://zoom.us/j/89248191928', 'host_name' => 'Dr. H. Verma', 'class_name' => 'Class 10-A', 'subject_name' => 'Physics', 'start_time' => now()->addHours(2), 'end_time' => now()->addHours(3), 'status' => 'Scheduled', 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'English Debate & Speech Workshop', 'platform' => 'Google Meet', 'meeting_id' => 'abc-defg-hij', 'join_url' => 'https://meet.google.com/abc-defg-hij', 'host_name' => 'Mrs. Ananya Sen', 'class_name' => 'Class 9-B', 'subject_name' => 'English', 'start_time' => now()->addDay()->setHour(11)->setMinute(0), 'end_time' => now()->addDay()->setHour(12)->setMinute(30), 'status' => 'Scheduled', 'created_at' => now(), 'updated_at' => now()]
        ]);

        // 12. Knowledge Base Seeding
        $kbCat = $this->onceId('kb_categories', 'name', [
            'name' => 'Admissions & Fee Payments',
            'icon' => 'fa-credit-card',
            'order_index' => 1,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $this->onceEach('kb_articles', 'slug', [
            [
                'category_id' => $kbCat,
                'title' => 'How to Pay Term Dues via Online Parent Portal (UPI/Cards)',
                'slug' => 'how-to-pay-term-dues-online',
                'content' => 'Parents can navigate to the Fees tab, click Pay Now, select UPI or NetBanking, and immediately download the GST-compliant digital receipt.',
                'views_count' => 142,
                'is_published' => true,
                'created_at' => now(),
                'updated_at' => now()
            ]
        ]);

        // 13. Certificate & ID Card Templates
        $schoolId = DB::table('schools')->orderBy('id')->value('id') ?? 1;
        $this->onceEach('certificate_templates', 'name', [
            [
                'school_id' => $schoolId,
                'name' => 'Official School Transfer Certificate (TC)',
                'certificate_type' => 'Transfer Certificate',
                'target_type' => 'student',
                'category' => 'tc',
                'layout' => 'Portrait',
                'page_size' => 'A4',
                'accent_color' => '#14532d',
                'border_style' => 'indian_tc',
                'header_text' => '{school_name}',
                'body_content' => \App\Support\CertificateRenderer::indianTcDefaultBody(),
                'footer_text' => 'Certified that the above particulars are in accordance with the School Admission & Withdrawal Register.',
                'signatory_left_label' => 'Prepared by / Office Asstt.',
                'signatory_right_label' => 'Principal Signature',
                'is_default' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'school_id' => $schoolId,
                'name' => 'Institutional Classic Transfer Certificate (TC)',
                'certificate_type' => 'Transfer Certificate',
                'target_type' => 'student',
                'category' => 'tc',
                'layout' => 'Portrait',
                'page_size' => 'A4',
                'accent_color' => '#1e293b',
                'border_style' => 'indian_tc_classic',
                'header_text' => '{school_name}',
                'body_content' => \App\Support\CertificateRenderer::indianTcDefaultBody(),
                'footer_text' => 'Certified that the above particulars are in accordance with the School Admission & Withdrawal Register.',
                'signatory_left_label' => 'Prepared by / Office Asstt.',
                'signatory_right_label' => 'Principal Signature',
                'is_default' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'school_id' => $schoolId,
                'name' => 'Student Bonafide Certificate',
                'certificate_type' => 'Bonafide Certificate',
                'target_type' => 'student',
                'category' => 'bonafide',
                'layout' => 'Portrait',
                'page_size' => 'A4',
                'accent_color' => '#0f766e',
                'border_style' => 'modern',
                'header_text' => '{school_name}',
                'body_content' => '<p>This is to certify that <strong>{student_name}</strong>, son/daughter of <strong>{father_name}</strong>, bearing Admission No. <strong>{admission_no}</strong>, is a bonafide regular student of <strong>{class_section}</strong> in this school for the academic session <strong>{academic_session}</strong>.</p><p>As per school records, their Date of Birth is <strong>{dob}</strong>. {remarks}</p>',
                'footer_text' => 'Issued on request for official verification purposes.',
                'signatory_left_label' => 'Office Superintendent',
                'signatory_right_label' => 'Principal',
                'is_default' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'school_id' => $schoolId,
                'name' => 'Character & Conduct Certificate',
                'certificate_type' => 'Character Certificate',
                'target_type' => 'student',
                'category' => 'character',
                'layout' => 'Portrait',
                'page_size' => 'A4',
                'accent_color' => '#7c2d12',
                'border_style' => 'ornate',
                'header_text' => '{school_name}',
                'body_content' => '<p>This is to certify that <strong>{student_name}</strong> (Admission No: <strong>{admission_no}</strong>), ward of <strong>{father_name}</strong>, studying in <strong>{class_section}</strong> during session <strong>{academic_session}</strong>, bears a <strong>{conduct}</strong> moral character and has maintained disciplined conduct throughout.</p><p>{remarks}</p>',
                'footer_text' => 'We wish them every success in future endeavours.',
                'signatory_left_label' => 'Checked By',
                'signatory_right_label' => 'Principal',
                'is_default' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'school_id' => $schoolId,
                'name' => 'Merit & Co-Curricular Achievement Certificate',
                'certificate_type' => 'Merit Award Certificate',
                'target_type' => 'student',
                'category' => 'merit',
                'layout' => 'Landscape',
                'page_size' => 'A4',
                'accent_color' => '#b45309',
                'border_style' => 'ornate',
                'header_text' => '{school_name}',
                'body_content' => '<p>Proudly presented to <strong>{student_name}</strong> of <strong>{class_section}</strong> (Admission No: <strong>{admission_no}</strong>) in recognition of securing <strong>{award_position}</strong> in <strong>{event_name}</strong> during the academic year <strong>{academic_session}</strong>.</p>',
                'footer_text' => 'Congratulations on your outstanding achievement!',
                'signatory_left_label' => 'Activity Coordinator',
                'signatory_right_label' => 'Principal',
                'is_default' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'school_id' => $schoolId,
                'name' => 'Staff Experience & Service Certificate',
                'certificate_type' => 'Experience Certificate',
                'target_type' => 'staff',
                'category' => 'experience',
                'layout' => 'Portrait',
                'page_size' => 'A4',
                'accent_color' => '#1e293b',
                'border_style' => 'modern',
                'header_text' => '{school_name}',
                'body_content' => '<p>This is to certify that <strong>{staff_name}</strong> (Employee ID: <strong>{employee_id}</strong>) has served in our institution as <strong>{designation}</strong> in the <strong>{department}</strong> department from <strong>{joining_date}</strong>.</p><p>During their tenure, their conduct and professional performance were <strong>{conduct}</strong>. {remarks}</p>',
                'footer_text' => 'Issued upon official request.',
                'signatory_left_label' => 'HR / Admin',
                'signatory_right_label' => 'Principal / Director',
                'is_default' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->onceEach('id_card_templates', 'title', [
            ['title' => 'Standard Student Smart RFID Card 2026-27', 'card_type' => 'Student', 'layout' => 'Vertical', 'bg_color' => '#1e3c72', 'fields_json' => json_encode(['Photo', 'Student Name', 'Admission No', 'Class & Section', 'Blood Group', 'Emergency Contact', 'Barcode']), 'created_at' => now(), 'updated_at' => now()]
        ]);
    }
}
