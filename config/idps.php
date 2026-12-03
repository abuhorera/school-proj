<?php

/*
|--------------------------------------------------------------------------
| IDPS Bachhol — Public Website Content
|--------------------------------------------------------------------------
|
| Every fact the public website shows lives here so the school can edit it
| in one place. Values wrapped in [square brackets] are PLACEHOLDERS that
| must be replaced with the school's real, verified details before launch.
| Nothing here should be published as fact until the school confirms it.
|
| Images: the defaults are free stock photos (images.unsplash.com) used only
| as layout placeholders. Replace them with the school's own photos, e.g.
| put files in public/site/images and use 'site/images/your-file.jpg'.
|
| News, events and announcements: active rows from the ERP's `notices` and
| `events` tables are shown first; the sample items below fill in when the
| tables are empty.
*/

$img = fn (string $id, int $w = 1200) => "https://images.unsplash.com/photo-{$id}?auto=format&fit=crop&w={$w}&q=70";

return [

    'school' => [
        'short_name'   => 'IDPS Bachhol',
        'full_name'    => '[Full School Name], Bachhol',
        'tagline'      => 'Learning with Values, Growing with Confidence',
        'established'  => '[Year]',
        'board'        => '[Board / Affiliation]',
        'classes'      => 'Nursery to Class VIII',
        'address'      => '[Street / Landmark], Bachhol, [District], [State] – [PIN]',
        'phone'        => '[+91 00000 00000]',
        'phone_alt'    => '[+91 00000 00000]',
        'email'        => '[info@school-domain]',
        'admission_email' => '[admissions@school-domain]',
        'hours'        => 'Mon – Sat · 8:00 AM – 2:00 PM',
        'office_hours' => 'Mon – Sat · 8:00 AM – 3:00 PM',
        // Google Maps embed. Replace the query with the school's exact address or a share-embed URL.
        'map_embed'    => 'https://www.google.com/maps?q=Bachhol&output=embed',
        'session'      => '2027-28',
        // Optional uploaded logo / favicon (leave empty to use the built-in crest).
        'logo'         => '',
        'favicon'      => '',
        'social' => [
            'facebook'  => '#',
            'instagram' => '#',
            'youtube'   => '#',
            'whatsapp'  => '#',
        ],
    ],

    // Short announcement ticker under the header.
    'ticker' => [
        'Admissions open for Session 2027-28 — Nursery to Class VIII',
        'Visit the campus: Monday to Saturday, 9:00 AM – 1:00 PM',
        'Online enquiry form is now available on the Admissions page',
    ],

    'hero' => [
        [
            'eyebrow' => 'Admissions Open · 2027-28',
            'title'   => 'Where Every Child {Learns, Grows} & Shines',
            'text'    => 'A caring, joyful school in Bachhol nurturing young minds from Nursery to Class VIII.',
            'image'   => $img('1503676260728-1c00da094a0b', 1920),
            'btn1_label' => 'Apply Now', 'btn1_link' => '/site/admissions#apply',
            'btn2_label' => 'Explore School', 'btn2_link' => '/site/about-us',
        ],
        [
            'eyebrow' => 'Activity-Based Learning',
            'title'   => 'Curious Minds, {Confident} Learners',
            'text'    => 'Hands-on activities, smart teaching aids and personal attention for every student.',
            'image'   => $img('1588072432836-e10032774350', 1920),
            'btn1_label' => 'Our Academics', 'btn1_link' => '/site/academics',
            'btn2_label' => 'Book a Visit', 'btn2_link' => '/site/contact-us#enquiry',
        ],
        [
            'eyebrow' => 'Beyond the Classroom',
            'title'   => 'Sports, Arts & {Values} for Life',
            'text'    => 'Games, music, dance, celebrations and competitions that build character and teamwork.',
            'image'   => $img('1607453998774-d533f65dac99', 1920),
            'btn1_label' => 'Student Life', 'btn1_link' => '/site/student-life',
            'btn2_label' => 'View Gallery', 'btn2_link' => '/site/gallery',
        ],
    ],

    // Headline counters. Replace with real, verified numbers (or remove an item).
    'stats' => [
        ['value' => '[0]', 'suffix' => '+', 'label' => 'Students Enrolled', 'icon' => 'fa-children'],
        ['value' => '[0]', 'suffix' => '+', 'label' => 'Qualified Teachers', 'icon' => 'fa-chalkboard-user'],
        ['value' => '[0]', 'suffix' => '',  'label' => 'Classrooms',         'icon' => 'fa-school'],
        ['value' => '[0]', 'suffix' => '+', 'label' => 'Years of Service',   'icon' => 'fa-award'],
    ],

    'images' => [
        'about'       => $img('1580582932707-520aed937b7b'),
        'about2'      => $img('1509062522246-3755977927d7', 800),
        'principal'   => $img('1544717305-2782549b5136', 600),
        'chairman'    => $img('1513258496099-48168024aec0', 600),
        'admission'   => $img('1427504494785-3a9ca7044f45', 1600),
        'page_hero'   => $img('1524178232363-1fb2b075b655', 1920),
        'contact'     => $img('1522202176988-66273c2fd55f', 1200),
    ],

    'why_choose' => [
        ['icon' => 'fa-user-graduate',  'title' => 'Caring, Qualified Teachers', 'text' => 'Trained educators who know every child by name and guide them with patience.'],
        ['icon' => 'fa-shapes',         'title' => 'Activity-Based Learning',    'text' => 'Concepts taught through play, projects, experiments and real-life examples.'],
        ['icon' => 'fa-users-viewfinder','title' => 'Personal Attention',       'text' => 'Balanced class sizes so each student is seen, heard and supported.'],
        ['icon' => 'fa-shield-heart',   'title' => 'Safe & Secure Campus',       'text' => 'Supervised premises, CCTV-monitored areas and a child-protection first approach.'],
        ['icon' => 'fa-computer',       'title' => 'Computer Education',         'text' => 'Early digital literacy with age-appropriate computer classes.'],
        ['icon' => 'fa-hand-holding-heart','title' => 'Values & Discipline',     'text' => 'Respect, honesty and responsibility woven into everyday school life.'],
    ],

    'academics' => [
        'pre-primary' => [
            'title' => 'Pre-Primary', 'classes' => 'Nursery · LKG · UKG', 'age' => '3 – 6 years', 'icon' => 'fa-puzzle-piece', 'color' => 'pink',
            'text'  => 'A warm, play-way environment where little learners build language, numbers, motor skills and social confidence through stories, rhymes, art and play.',
            'points' => ['Play-way & Montessori-inspired methods', 'Phonics, rhymes and storytelling', 'Fine & gross motor skill activities', 'Colours, shapes, numbers and early writing'],
        ],
        'primary' => [
            'title' => 'Primary', 'classes' => 'Class I – V', 'age' => '6 – 11 years', 'icon' => 'fa-book-open-reader', 'color' => 'blue',
            'text'  => 'Strong foundations in reading, writing, mathematics and environmental studies, with activities that make children curious and confident.',
            'points' => ['English, Hindi, Mathematics, EVS', 'Computer basics and general knowledge', 'Art, craft, music and physical education', 'Reading programme and spoken English'],
        ],
        'upper-primary' => [
            'title' => 'Upper Primary', 'classes' => 'Class VI – VIII', 'age' => '11 – 14 years', 'icon' => 'fa-flask', 'color' => 'green',
            'text'  => 'Deeper subject learning in science, mathematics, languages and social science, building analytical thinking and study habits.',
            'points' => ['Science, Mathematics, Social Science', 'English, Hindi and third language', 'Computer applications and projects', 'Life skills, sports and co-curricular clubs'],
        ],
    ],

    'methodology' => [
        ['icon' => 'fa-hands',            'title' => 'Learning by Doing',  'text' => 'Experiments, models, role-play and projects bring lessons to life.'],
        ['icon' => 'fa-display',          'title' => 'Smart Teaching Aids','text' => 'Audio-visual aids and digital content support classroom teaching.'],
        ['icon' => 'fa-people-group',     'title' => 'Collaborative Work', 'text' => 'Group tasks develop communication, teamwork and leadership.'],
        ['icon' => 'fa-lightbulb',        'title' => 'Inquiry & Thinking', 'text' => 'Questions are encouraged; students learn to reason and explore.'],
        ['icon' => 'fa-chart-line',       'title' => 'Continuous Feedback','text' => 'Regular observation and remedial support for every learner.'],
        ['icon' => 'fa-seedling',         'title' => 'Holistic Growth',    'text' => 'Equal care for academic, physical, emotional and social development.'],
    ],

    'assessment' => [
        ['title' => 'Continuous Assessment', 'text' => 'Class work, homework, oral tests, projects and activities are observed throughout the year.'],
        ['title' => 'Periodic Tests',        'text' => 'Short unit tests after each block of chapters help track progress and plan revision.'],
        ['title' => 'Term Examinations',     'text' => 'Half-yearly and annual examinations as per the school academic calendar.'],
        ['title' => 'Report Cards & PTMs',   'text' => 'Detailed report cards shared with parents at regular Parent-Teacher Meetings.'],
    ],

    'facilities' => [
        ['slug' => 'classrooms', 'icon' => 'fa-chalkboard',      'title' => 'Classrooms',                 'image' => $img('1577896851231-70ef18881754', 900), 'text' => 'Bright, airy and well-ventilated classrooms with comfortable furniture and teaching aids.', 'points' => ['Spacious & well-ventilated rooms', 'Age-appropriate furniture', 'Display boards & learning corners', 'Audio-visual teaching aids']],
        ['slug' => 'computer',   'icon' => 'fa-laptop-code',     'title' => 'Computer Education',         'image' => $img('1531545514256-b1400bc00f31', 900), 'text' => 'A computer lab where students learn digital skills, typing, safe internet use and basic coding.', 'points' => ['Individual hands-on practice', 'Typing, paint & office tools', 'Safe internet habits', 'Basic coding for older classes']],
        ['slug' => 'library',    'icon' => 'fa-book',            'title' => 'Library',                    'image' => $img('1481627834876-b7833e8f5570', 900), 'text' => 'Story books, reference books and magazines that build a lifelong love for reading.', 'points' => ['Story books & picture books', 'Reference books & encyclopedias', 'Weekly library period', 'Reading & storytelling sessions']],
        ['slug' => 'science',    'icon' => 'fa-microscope',      'title' => 'Science Learning',           'image' => $img('1532094349884-543bc11b234d', 900), 'text' => 'Science models, apparatus and demonstrations for hands-on understanding of concepts.', 'points' => ['Demonstration apparatus & models', 'Simple experiments in class', 'Science exhibitions & projects', 'Nature walks & observation']],
        ['slug' => 'sports',     'icon' => 'fa-futbol',          'title' => 'Sports & Physical Education','image' => $img('1461896836934-ffe607ba8211', 900), 'text' => 'Playground, indoor games, yoga and PT to keep children active, fit and team-spirited.', 'points' => ['Open playground', 'Indoor games', 'Yoga & PT sessions', 'Annual sports day']],
        ['slug' => 'transport',  'icon' => 'fa-bus',             'title' => 'Transport',                  'image' => $img('1570125909232-eb263c188f7e', 900), 'text' => 'School transport on selected routes with trained drivers and attendants. Contact the office for routes.', 'points' => ['Selected routes around Bachhol', 'Trained drivers & attendants', 'Fixed pickup & drop points', 'Contact office for routes & fees']],
        ['slug' => 'safety',     'icon' => 'fa-shield-halved',   'title' => 'Safety & Security',          'image' => $img('1497486751825-1233686d5d80', 900), 'text' => 'Supervised entry and exit, CCTV in key areas, first-aid support and visitor registration.', 'points' => ['Supervised entry & exit', 'CCTV in key areas', 'Visitor registration', 'First-aid support']],
        ['slug' => 'hygiene',    'icon' => 'fa-faucet-drip',     'title' => 'Drinking Water & Hygiene',   'image' => $img('1588072432836-e10032774350', 900), 'text' => 'Purified drinking water and clean, separate washrooms for boys and girls, cleaned daily.', 'points' => ['Purified drinking water', 'Separate washrooms for boys & girls', 'Daily cleaning', 'Hand-wash stations']],
    ],

    'student_life' => [
        ['icon' => 'fa-palette',       'title' => 'Co-Curricular Activities', 'image' => $img('1516627145497-ae6968895b74', 900), 'text' => 'Art & craft, music, dance, drawing, recitation, quiz and club activities every week.', 'slug' => 'co-curricular', 'tags' => ['Art & Craft', 'Music', 'Dance', 'Drawing', 'Recitation', 'Quiz Club']],
        ['icon' => 'fa-medal',         'title' => 'Sports Activities',        'image' => $img('1544367567-0f2fcb009e0b', 900), 'text' => 'Athletics, kho-kho, kabaddi, cricket, yoga and an annual sports day.', 'slug' => 'sports', 'tags' => ['Athletics', 'Kho-Kho', 'Kabaddi', 'Cricket', 'Yoga', 'Sports Day']],
        ['icon' => 'fa-masks-theater', 'title' => 'Cultural Events',          'image' => $img('1511632765486-a01980e01a18', 900), 'text' => 'Annual function, stage performances, skits and cultural programmes.', 'slug' => 'cultural', 'tags' => ['Annual Function', 'Skits', 'Folk Dance', 'Group Songs', 'Fancy Dress']],
        ['icon' => 'fa-cake-candles',  'title' => 'Celebrations',             'image' => $img('1497486751825-1233686d5d80', 900), 'text' => 'Independence Day, Republic Day, festivals, Children\'s Day and special days celebrated together.', 'slug' => 'celebrations', 'tags' => ['Independence Day', 'Republic Day', 'Diwali', 'Holi', "Children's Day", "Teachers' Day"]],
        ['icon' => 'fa-trophy',        'title' => 'Competitions',             'image' => $img('1567057419565-4349c49d8a04', 900), 'text' => 'Inter-house competitions in debate, drawing, spelling, quiz, sports and more.', 'slug' => 'competitions', 'tags' => ['Debate', 'Spelling Bee', 'Drawing', 'GK Quiz', 'Handwriting', 'Inter-House Sports']],
        ['icon' => 'fa-star',          'title' => 'Student Achievements',     'image' => $img('1607453998774-d533f65dac99', 900), 'text' => 'We celebrate every milestone — in class, on the field and on stage.', 'slug' => 'achievements', 'tags' => ['Academics', 'Sports', 'Arts', 'Leadership']],
    ],

    // Replace with real achievements. Leave empty [] to hide the list.
    'achievements' => [
        ['title' => '[Achievement title]', 'meta' => '[Student name · Class · Year]', 'icon' => 'fa-trophy'],
        ['title' => '[Achievement title]', 'meta' => '[Student name · Class · Year]', 'icon' => 'fa-medal'],
        ['title' => '[Achievement title]', 'meta' => '[Student name · Class · Year]', 'icon' => 'fa-award'],
    ],

    'gallery' => [
        ['cat' => 'campus',    'title' => 'School Campus',      'image' => $img('1580582932707-520aed937b7b', 900)],
        ['cat' => 'classroom', 'title' => 'Classroom Learning', 'image' => $img('1509062522246-3755977927d7', 900)],
        ['cat' => 'events',    'title' => 'Annual Function',    'image' => $img('1511632765486-a01980e01a18', 900)],
        ['cat' => 'sports',    'title' => 'Sports Day',         'image' => $img('1461896836934-ffe607ba8211', 900)],
        ['cat' => 'classroom', 'title' => 'Activity Time',      'image' => $img('1503454537195-1dcabb73ffb9', 900)],
        ['cat' => 'campus',    'title' => 'Library Corner',     'image' => $img('1521587760476-6c12a4b040da', 900)],
        ['cat' => 'events',    'title' => 'Celebrations',       'image' => $img('1497486751825-1233686d5d80', 900)],
        ['cat' => 'sports',    'title' => 'Outdoor Games',      'image' => $img('1544367567-0f2fcb009e0b', 900)],
        ['cat' => 'classroom', 'title' => 'Art & Craft',        'image' => $img('1516627145497-ae6968895b74', 900)],
        ['cat' => 'campus',    'title' => 'Computer Lab',       'image' => $img('1531545514256-b1400bc00f31', 900)],
        ['cat' => 'events',    'title' => 'Prize Distribution', 'image' => $img('1542810634-71277d95dcbb', 900)],
        ['cat' => 'classroom', 'title' => 'Science Activity',   'image' => $img('1532094349884-543bc11b234d', 900)],
    ],

    // YouTube video IDs for the video gallery. Replace with the school's own videos.
    'videos' => [
        ['title' => '[School video title]', 'youtube' => '', 'thumb' => $img('1588075592446-265fd1e6e76f', 900)],
        ['title' => '[School video title]', 'youtube' => '', 'thumb' => $img('1546410531-bb4caa6b424d', 900)],
        ['title' => '[School video title]', 'youtube' => '', 'thumb' => $img('1596495578065-6e0763fa1178', 900)],
    ],

    // SAMPLE testimonials — replace with genuine parent feedback (with consent) before launch.
    'testimonials' => [
        ['name' => '[Parent Name]', 'role' => 'Parent of a Class III student', 'text' => '[Replace with a genuine parent testimonial. Example tone: the teachers are caring and my child looks forward to school every day.]'],
        ['name' => '[Parent Name]', 'role' => 'Parent of a UKG student',       'text' => '[Replace with a genuine parent testimonial about the learning environment and personal attention.]'],
        ['name' => '[Parent Name]', 'role' => 'Parent of a Class VI student',  'text' => '[Replace with a genuine parent testimonial about activities, sports or values.]'],
    ],

    // Sample items used only when the ERP notices/events tables are empty.
    'news' => [
        ['type' => 'news',         'date' => '2026-11-14', 'title' => 'Children\'s Day Celebration', 'text' => 'Students enjoyed games, performances and a special assembly prepared by teachers.', 'image' => $img('1546410531-bb4caa6b424d', 900)],
        ['type' => 'news',         'date' => '2026-11-05', 'title' => 'Inter-House Drawing Competition', 'text' => 'Young artists showcased their creativity on the theme "My Green Village".', 'image' => $img('1516627145497-ae6968895b74', 900)],
        ['type' => 'news',         'date' => '2026-10-20', 'title' => 'Science Activity Week', 'text' => 'Upper primary students presented working models and simple experiments.', 'image' => $img('1532094349884-543bc11b234d', 900)],
    ],
    'events' => [
        ['date' => '2026-12-20', 'title' => 'Annual Sports Day',        'location' => 'School Playground', 'time' => '9:00 AM'],
        ['date' => '2027-01-26', 'title' => 'Republic Day Celebration', 'location' => 'School Campus',     'time' => '8:30 AM'],
        ['date' => '2027-02-15', 'title' => 'Annual Function',          'location' => 'School Auditorium', 'time' => '10:00 AM'],
    ],
    'announcements' => [
        ['date' => '2026-11-25', 'title' => 'Admissions open for Session 2027-28. Collect forms from the school office or apply online.'],
        ['date' => '2026-11-20', 'title' => 'Winter uniform is compulsory from 1st December.'],
        ['date' => '2026-11-15', 'title' => 'Parent-Teacher Meeting on the second Saturday of the month.'],
    ],
    'holidays' => [
        ['date' => '2026-12-25', 'title' => 'Christmas'],
        ['date' => '2027-01-01', 'title' => 'New Year\'s Day'],
        ['date' => '2027-01-26', 'title' => 'Republic Day'],
        ['date' => '2027-03-04', 'title' => 'Holi (tentative — as per government notification)'],
    ],
    'exam_notices' => [
        ['date' => '2026-12-01', 'title' => 'Half-yearly examination date sheet — to be announced by the school office.'],
        ['date' => '2026-11-28', 'title' => 'Syllabus for periodic test II shared with students in class diaries.'],
    ],

    'admission' => [
        'steps' => [
            ['icon' => 'fa-file-pen',       'title' => 'Enquiry',            'text' => 'Fill the online enquiry form or visit the school office.'],
            ['icon' => 'fa-school-flag',    'title' => 'Campus Visit',       'text' => 'Meet our staff, see the campus and collect the prospectus.'],
            ['icon' => 'fa-clipboard-list', 'title' => 'Registration',       'text' => 'Submit the admission form along with required documents.'],
            ['icon' => 'fa-comments',       'title' => 'Interaction',        'text' => 'A friendly interaction / assessment as per the class applied.'],
            ['icon' => 'fa-circle-check',   'title' => 'Confirmation',       'text' => 'Pay the fee and receive confirmation of admission.'],
        ],
        // Age as on 31st March of the admission year. Confirm with current government / board norms.
        'eligibility' => [
            ['class' => 'Nursery',     'age' => '3+ years'],
            ['class' => 'LKG',         'age' => '4+ years'],
            ['class' => 'UKG',         'age' => '5+ years'],
            ['class' => 'Class I',     'age' => '6+ years'],
            ['class' => 'Class II – VIII', 'age' => 'As per age & previous class passed (Transfer Certificate required)'],
        ],
        'documents' => [
            'Birth certificate of the child',
            'Aadhaar card of the child (if available)',
            'Aadhaar card / ID proof of parents',
            'Recent passport-size photographs (child & parents)',
            'Address proof',
            'Transfer Certificate (Class II onwards)',
            'Report card of the previous class',
            'Caste / category certificate (if applicable)',
        ],
        // Fee structure — replace with the school's approved fee schedule.
        'fees' => [
            ['class' => 'Nursery – UKG',  'admission' => '[₹ —]', 'monthly' => '[₹ —]', 'annual' => '[₹ —]'],
            ['class' => 'Class I – V',    'admission' => '[₹ —]', 'monthly' => '[₹ —]', 'annual' => '[₹ —]'],
            ['class' => 'Class VI – VIII','admission' => '[₹ —]', 'monthly' => '[₹ —]', 'annual' => '[₹ —]'],
        ],
        'fee_note' => 'Transport charges are extra and depend on the route. Please contact the school office for the latest approved fee structure.',
    ],

    'about' => [
        'intro' => 'IDPS Bachhol is a co-educational school offering education from Nursery to Class VIII. We believe every child is unique and deserves a safe, joyful and inspiring place to learn. Our dedicated teachers combine strong academics with activities, sports and values so that children grow into confident, responsible and kind individuals.',
        'history' => [
            ['year' => '[Year]', 'title' => 'Foundation',          'text' => '[How and why the school was founded — replace with the school\'s real history.]'],
            ['year' => '[Year]', 'title' => 'Growth',              'text' => '[Key expansion — new classes, building or facilities.]'],
            ['year' => '[Year]', 'title' => 'Recognition',         'text' => '[Recognition / affiliation milestone.]'],
            ['year' => 'Today',  'title' => 'Moving Forward',      'text' => 'Continuing to grow with modern teaching methods while staying rooted in values.'],
        ],
        'vision'  => 'To be a centre of quality education in our region where every child discovers their potential and grows into a confident, compassionate and responsible citizen.',
        'mission' => [
            'Provide a safe, inclusive and joyful learning environment.',
            'Build strong foundations in language, mathematics and science.',
            'Encourage curiosity, creativity and critical thinking.',
            'Nurture moral values, discipline and respect for all.',
            'Partner with parents for every child\'s holistic development.',
        ],
        'values' => [
            ['icon' => 'fa-heart',          'title' => 'Respect',        'text' => 'For every person, culture and opinion.'],
            ['icon' => 'fa-scale-balanced', 'title' => 'Integrity',      'text' => 'Honesty in words and actions.'],
            ['icon' => 'fa-fire',           'title' => 'Excellence',     'text' => 'Doing our best, every day.'],
            ['icon' => 'fa-hands-holding-child', 'title' => 'Care',      'text' => 'Kindness and empathy for all.'],
            ['icon' => 'fa-person-running', 'title' => 'Discipline',     'text' => 'Responsibility and self-control.'],
            ['icon' => 'fa-earth-asia',     'title' => 'Responsibility', 'text' => 'Towards society and nature.'],
        ],
        'principal' => [
            'name' => '[Principal Name]',
            'title' => 'Principal',
            'message' => '[Replace with the Principal\'s message.] At IDPS Bachhol, our aim is to make learning meaningful and joyful. We focus on building strong concepts, good habits and positive values in every child. Together with parents, we strive to give our students the confidence to dream big and the skills to achieve their goals.',
        ],
        'chairman' => [
            'name' => '[Chairman Name]',
            'title' => 'Chairman',
            'message' => '[Replace with the Chairman\'s message.] Our school was founded with the belief that quality education should be accessible to every child in our community. We are committed to providing the facilities, teachers and environment our children deserve.',
        ],
        // Faculty — replace with real staff (photo optional).
        'faculty' => [
            ['name' => '[Teacher Name]', 'role' => 'Pre-Primary Coordinator', 'qual' => '[Qualification]'],
            ['name' => '[Teacher Name]', 'role' => 'Primary Teacher – English', 'qual' => '[Qualification]'],
            ['name' => '[Teacher Name]', 'role' => 'Mathematics Teacher', 'qual' => '[Qualification]'],
            ['name' => '[Teacher Name]', 'role' => 'Science Teacher', 'qual' => '[Qualification]'],
            ['name' => '[Teacher Name]', 'role' => 'Computer Teacher', 'qual' => '[Qualification]'],
            ['name' => '[Teacher Name]', 'role' => 'Physical Education', 'qual' => '[Qualification]'],
            ['name' => '[Teacher Name]', 'role' => 'Hindi Teacher', 'qual' => '[Qualification]'],
            ['name' => '[Teacher Name]', 'role' => 'Art & Music', 'qual' => '[Qualification]'],
        ],
    ],

    // Mandatory disclosure — fill in only from official documents. Put PDFs in public/site/docs.
    'disclosure' => [
        'general' => [
            ['label' => 'Name of the School',            'value' => '[Full School Name]'],
            ['label' => 'Affiliation / Recognition No.', 'value' => '[Number]'],
            ['label' => 'School Code',                   'value' => '[Code]'],
            ['label' => 'UDISE+ Code',                   'value' => '[11-digit UDISE+ code]'],
            ['label' => 'Recognised by',                 'value' => '[Authority]'],
            ['label' => 'Year of Recognition',           'value' => '[Year]'],
            ['label' => 'Managing Trust / Society',      'value' => '[Name of Trust / Society]'],
            ['label' => 'Complete Address',              'value' => '[Address with PIN]'],
            ['label' => 'Principal',                     'value' => '[Name & Qualification]'],
            ['label' => 'School Email / Phone',          'value' => '[Email] · [Phone]'],
        ],
        'udise' => [
            ['label' => 'UDISE+ Code',     'value' => '[Code]'],
            ['label' => 'School Category', 'value' => '[e.g. Primary with Upper Primary]'],
            ['label' => 'Management',      'value' => '[e.g. Private Unaided (Recognised)]'],
            ['label' => 'Medium',          'value' => '[Medium of instruction]'],
            ['label' => 'Area',            'value' => '[Rural / Urban]'],
            ['label' => 'Block / District','value' => '[Block], [District]'],
        ],
        'infrastructure' => [
            ['label' => 'Total campus area (sq. m)',     'value' => '[—]'],
            ['label' => 'Number of classrooms',          'value' => '[—]'],
            ['label' => 'Computer lab',                  'value' => '[Yes / No · no. of systems]'],
            ['label' => 'Library (no. of books)',        'value' => '[—]'],
            ['label' => 'Playground',                    'value' => '[Yes / No]'],
            ['label' => 'Separate toilets (boys / girls)','value' => '[— / —]'],
            ['label' => 'CWSN-friendly toilet & ramps',  'value' => '[Yes / No]'],
            ['label' => 'Drinking water facility',       'value' => '[Yes / No]'],
            ['label' => 'CCTV cameras',                  'value' => '[Yes / No]'],
        ],
        'teachers' => [
            ['label' => 'Principal',                   'value' => '[—]'],
            ['label' => 'Total number of teachers',    'value' => '[—]'],
            ['label' => 'Pre-primary teachers',        'value' => '[—]'],
            ['label' => 'Primary teachers (I – V)',    'value' => '[—]'],
            ['label' => 'Upper primary teachers (VI – VIII)', 'value' => '[—]'],
            ['label' => 'Teacher–student ratio',       'value' => '[—]'],
            ['label' => 'Special educator / counsellor','value' => '[—]'],
        ],
        // 'file' => 'site/docs/recognition.pdf' — leave empty to show "Will be uploaded".
        'documents' => [
            ['title' => 'Recognition / Affiliation Certificate', 'group' => 'Recognition', 'file' => ''],
            ['title' => 'Society / Trust Registration Certificate', 'group' => 'Certificates', 'file' => ''],
            ['title' => 'No Objection Certificate (NOC)', 'group' => 'Certificates', 'file' => ''],
            ['title' => 'Building Safety Certificate', 'group' => 'Certificates', 'file' => ''],
            ['title' => 'Fire Safety Certificate', 'group' => 'Certificates', 'file' => ''],
            ['title' => 'Water, Health & Sanitation Certificate', 'group' => 'Certificates', 'file' => ''],
            ['title' => 'Fee Structure', 'group' => 'Other', 'file' => ''],
            ['title' => 'Annual Academic Calendar', 'group' => 'Other', 'file' => ''],
            ['title' => 'School Management Committee (SMC) List', 'group' => 'Other', 'file' => ''],
            ['title' => 'Parent-Teacher Association (PTA) Members', 'group' => 'Other', 'file' => ''],
            ['title' => 'Self Declaration / Undertaking', 'group' => 'Other', 'file' => ''],
        ],
    ],

    /*
    |----------------------------------------------------------------------
    | Page copy (headings, buttons, notes). In titles, wrap words in {braces}
    | to show them in the gold highlight colour, e.g. "Reasons Parents {Trust Us}".
    |----------------------------------------------------------------------
    */
    'site' => [
        'meta_description' => 'IDPS Bachhol — a caring co-educational school from Nursery to Class VIII. Admissions open.',
        'ticker_label'     => 'Updates',
        'header_cta_label' => 'Apply Now',
        'header_cta_link'  => '/site/admissions#apply',
        'show_erp_login'   => true,
        'erp_login_label'  => 'ERP Login',
        'footer_about'     => 'A caring school community nurturing curious, confident and kind learners.',
        'footer_links_title' => 'Quick Links',
        'footer_info_title'  => 'Information',
        'footer_contact_title' => 'Get in Touch',
        'copyright'        => 'All rights reserved.',
        'show_preloader'   => true,
        'show_whatsapp'    => true,
        'show_call'        => true,
        'whatsapp_label'   => 'Chat on WhatsApp',
        'call_label'       => 'Call the School',
    ],

    'nav' => [
        'home' => 'Home', 'about' => 'About Us', 'academics' => 'Academics', 'admissions' => 'Admissions',
        'facilities' => 'Facilities', 'student-life' => 'Student Life', 'gallery' => 'Gallery',
        'news' => 'News & Events', 'disclosure' => 'Disclosure', 'contact' => 'Contact',
    ],

    'contact_cta' => [
        'eyebrow' => 'Get in Touch',
        'title'   => 'Have questions? We\'d love to meet you and your child.',
        'text'    => 'Visit our campus, talk to our teachers and see how your child can learn and grow with us.',
        'btn1_label' => 'Contact Us', 'btn1_link' => '/site/contact-us',
        'btn2_label' => 'Admission Enquiry', 'btn2_link' => '/site/admissions#apply',
        'visit_label' => 'Bachhol Campus',
    ],

    'pages' => [
        'home' => [
            'welcome' => [
                'eyebrow' => 'Welcome to IDPS',
                'quote'   => 'Every child who walks through our gates is a story waiting to unfold. At IDPS Bachhol, we help that story begin with curiosity, confidence and good values.',
                'show_signature' => true,
            ],
            'about' => [
                'eyebrow' => 'About School',
                'title'   => 'A Place Where Learning {Feels Like Home}',
                'badge_title' => 'Nursery to Class VIII',
                'badge_text'  => 'Co-educational School',
                'features' => [
                    ['icon' => 'fa-book-open',      'label' => 'Strong Academic Foundation'],
                    ['icon' => 'fa-heart',          'label' => 'Values-Based Education'],
                    ['icon' => 'fa-person-running', 'label' => 'Sports & Activities'],
                    ['icon' => 'fa-shield-halved',  'label' => 'Safe Campus'],
                ],
                'btn_label'  => 'Discover More', 'btn_link' => '/site/about-us',
                'link_label' => 'Principal\'s Message', 'link_url' => '/site/about-us#principal',
            ],
            'why'        => ['eyebrow' => 'Why Choose Us', 'title' => 'Reasons Parents {Trust Us}', 'text' => 'We combine caring teachers, joyful learning and a safe environment so every child can thrive.'],
            'academics'  => ['eyebrow' => 'Academics Overview', 'title' => 'Learning at {Every Stage}', 'text' => 'Age-appropriate programmes that build strong foundations from the very first day of school.', 'link_label' => 'Learn more'],
            'facilities' => ['eyebrow' => 'Facilities', 'title' => 'Everything Your Child {Needs}'],
            'admission_cta' => [
                'badge' => 'Admissions Open 2027-28',
                'title' => 'Give Your Child the {Best Start} in Life',
                'text'  => 'Admissions are now open from Nursery to Class VIII. Seats are limited — enquire today and book a campus visit.',
                'btn1_label' => 'Apply Online', 'btn1_link' => '/site/admissions#apply',
                'btn2_label' => 'Admission Process', 'btn2_link' => '/site/admissions#procedure',
                'card_title' => 'Why enrol with us?',
                'points' => ['Simple, transparent admission process', 'Caring teachers & personal attention', 'Activity-based, joyful learning', 'Safe campus & transport facility', 'Sports, arts and cultural activities'],
            ],
            'news'         => ['eyebrow' => 'Latest News & Events', 'title' => 'What\'s Happening at {IDPS}', 'btn_label' => 'View All', 'events_title' => 'Upcoming Events', 'count' => 2],
            'testimonials' => ['eyebrow' => 'Testimonials', 'title' => 'What {Parents} Say'],
            'gallery'      => ['eyebrow' => 'Photo Gallery', 'title' => 'Moments We {Cherish}', 'count' => 8, 'btn_label' => 'View Full Gallery'],
        ],
        'about' => [
            'hero'      => ['title' => 'About Us', 'text' => 'Get to know our school, our journey, our purpose and the people who make IDPS Bachhol a second home for every child.', 'image' => $img('1580582932707-520aed937b7b', 1920)],
            'intro'     => ['eyebrow' => 'School Introduction', 'title' => 'Nurturing Young Minds with {Care}', 'badge_title' => 'Est. [Year]', 'badge_text' => 'Serving Bachhol',
                            'image' => $img('1509062522246-3755977927d7', 900), 'image2' => $img('1503454537195-1dcabb73ffb9', 900),
                            'points' => ['Nursery to Class VIII', 'Co-educational', '[Board / Affiliation]', 'Activity-based learning', 'Experienced teachers', 'Safe & caring campus'],
                            'btn_label' => 'Admissions 2027-28', 'btn_link' => '/site/admissions'],
            'history'   => ['eyebrow' => 'Our History', 'title' => 'Our {Journey} So Far', 'text' => 'From humble beginnings to a growing school community — milestones that shaped who we are.'],
            'vision'    => ['eyebrow' => 'Vision & Mission', 'title' => 'What {Guides} Us', 'vision_title' => 'Our Vision', 'mission_title' => 'Our Mission'],
            'values'    => ['eyebrow' => 'Core Values', 'title' => 'Values We {Live By}'],
            'principal' => ['eyebrow' => 'Principal\'s Message', 'heading' => 'Learning That {Lasts} a Lifetime'],
            'chairman'  => ['eyebrow' => 'Chairman\'s Message', 'heading' => 'Building a {Brighter} Tomorrow'],
            'faculty'   => ['eyebrow' => 'Our Faculty', 'title' => 'Meet Our {Teachers}', 'text' => 'Dedicated, trained and caring educators who guide every child with patience and passion.'],
        ],
        'academics' => [
            'hero'        => ['title' => 'Academics', 'text' => 'Age-appropriate, activity-based learning from Nursery to Class VIII that builds strong concepts and confident learners.', 'image' => $img('1509062522246-3755977927d7', 1920)],
            'levels'      => ['eyebrow' => 'Our Programmes', 'title' => 'Three Stages of {Learning}', 'btn_prefix' => 'Enquire for',
                              'image_pre-primary' => $img('1503454537195-1dcabb73ffb9', 1100), 'image_primary' => $img('1509062522246-3755977927d7', 1100), 'image_upper-primary' => $img('1532094349884-543bc11b234d', 1100)],
            'methodology' => ['eyebrow' => 'Teaching Methodology', 'title' => 'How We {Teach}', 'text' => 'Children learn best when they are curious, involved and supported. Our classrooms are built around that idea.'],
            'curriculum'  => ['eyebrow' => 'Curriculum', 'title' => 'A Balanced {Curriculum}', 'text' => 'Our curriculum follows [Board / Affiliation] guidelines, enriched with activities, projects and life skills.'],
            'assessment'  => ['eyebrow' => 'Assessment & Examination', 'title' => 'Tracking {Progress}, Not Just Marks', 'text' => 'A stress-free, continuous assessment approach that helps every child improve steadily.',
                              'note' => 'Pre-primary children are assessed through observation, activities and portfolios — there are no formal written examinations at this stage.'],
        ],
        'admissions' => [
            'hero'        => ['title' => 'Admissions', 'text' => 'Join the IDPS family! Admissions are open for Session 2027-28 from Nursery to Class VIII.', 'image' => $img('1427504494785-3a9ca7044f45', 1920)],
            'open'        => ['badge' => 'Admission Open 2027-28', 'title' => 'Begin Your Child\'s {Journey} With Us', 'stamp' => 'ADMISSIONS OPEN 2027-28',
                              'text' => 'We welcome applications for Nursery to Class VIII. Our admission process is simple, transparent and parent-friendly. Visit us, meet our teachers and see the campus for yourself.',
                              'image' => $img('1503454537195-1dcabb73ffb9', 1100), 'btn1_label' => 'Apply Online', 'btn2_label' => 'Call Admissions'],
            'procedure'   => ['eyebrow' => 'Admission Procedure', 'title' => 'Five Simple {Steps}'],
            'eligibility' => ['eyebrow' => 'Eligibility & Age Criteria', 'title' => 'Who Can {Apply}', 'note' => 'Age is calculated as on 31st March of the admission year and follows applicable government / board norms. Please confirm with the school office.'],
            'documents'   => ['eyebrow' => 'Required Documents', 'title' => 'Keep These {Ready}'],
            'fees'        => ['eyebrow' => 'Fee Structure', 'title' => 'Transparent {Fees}', 'text' => 'Fee structure for Session 2027-28.',
                              'col_class' => 'Class', 'col_admission' => 'Admission Fee (one-time)', 'col_monthly' => 'Tuition Fee (monthly)', 'col_annual' => 'Annual Charges'],
            'apply'       => ['eyebrow' => 'Online Enquiry / Apply Now', 'title' => 'Start Your {Application}', 'text' => 'Fill in this short form and our admissions team will call you to guide you through the next steps and schedule a campus visit.',
                              'points' => ['Takes less than 2 minutes', 'Our team responds on working days', 'No payment required to enquire'],
                              'form_title' => 'Admission Enquiry Form', 'helpdesk_title' => 'Admission Helpdesk'],
            'faq'         => ['eyebrow' => 'FAQs', 'title' => 'Frequently Asked {Questions}'],
        ],
        'facilities' => [
            'hero'     => ['title' => 'Facilities', 'text' => 'A safe, clean and stimulating campus designed to help every child learn, play and grow.', 'image' => $img('1577896851231-70ef18881754', 1920)],
            'overview' => ['eyebrow' => 'Our Campus', 'title' => 'Facilities at a {Glance}', 'item_label' => 'Facility'],
        ],
        'student_life' => [
            'hero'         => ['title' => 'Student Life', 'text' => 'Learning goes far beyond textbooks — discover the activities, events and celebrations that make school days memorable.', 'image' => $img('1511632765486-a01980e01a18', 1920)],
            'overview'     => ['eyebrow' => 'Beyond the Classroom', 'title' => 'A Joyful {School Life}', 'text' => 'Every child has a talent. Our activities help them find it, build it and shine.'],
            'achievements' => ['eyebrow' => 'Student Achievements', 'title' => 'Our {Stars} Shine Bright', 'text' => 'We celebrate every milestone — in the classroom, on the field and on stage.', 'btn_label' => 'See Our Gallery', 'btn_link' => '/site/gallery'],
        ],
        'gallery' => [
            'hero'   => ['title' => 'Gallery', 'text' => 'Glimpses of everyday learning, celebrations, sports and special moments at IDPS Bachhol.', 'image' => $img('1511632765486-a01980e01a18', 1920)],
            'photos' => ['eyebrow' => 'Photo Gallery', 'title' => 'Campus, Classroom, Events & {Sports}', 'all_label' => 'All Photos'],
            'videos' => ['eyebrow' => 'Video Gallery', 'title' => 'Watch Us in {Action}', 'soon_label' => 'Video coming soon'],
        ],
        'news' => [
            'hero'          => ['title' => 'News & Events', 'text' => 'Stay updated with the latest happenings, upcoming events, announcements, holidays and examination notices.', 'image' => $img('1497486751825-1233686d5d80', 1920)],
            'news'          => ['eyebrow' => 'School News', 'title' => 'Latest from {Campus}'],
            'events'        => ['eyebrow' => 'Upcoming Events', 'title' => 'Mark Your {Calendar}', 'empty' => 'No upcoming events right now. Please check back soon.'],
            'announcements' => ['eyebrow' => 'Announcements', 'title' => 'Notice {Board}', 'board_title' => 'Latest Notices'],
            'holidays'      => ['eyebrow' => 'Holidays', 'title' => 'Holiday {List}', 'board_title' => 'Upcoming Holidays', 'note' => 'Holidays are subject to change as per government notifications. The school will inform parents of any changes.'],
            'exams'         => ['eyebrow' => 'Examination Notices', 'title' => 'Exam {Updates}', 'board_title' => 'Examination Notices'],
        ],
        'disclosure' => [
            'hero'   => ['title' => 'Mandatory Disclosure', 'text' => 'Public information about the school\'s recognition, certificates, infrastructure and staff, shared in the interest of transparency.', 'image' => $img('1524178232363-1fb2b075b655', 1920)],
            'titles' => ['recognition' => 'Recognition Details', 'certificates' => 'School Certificates', 'udise' => 'UDISE+ Details', 'infrastructure' => 'Infrastructure Details', 'teachers' => 'Teacher Details', 'other' => 'Other Applicable Documents'],
            'note'   => 'Certified copies of documents are available for inspection at the school office during working hours.',
        ],
        'contact' => [
            'hero'    => ['title' => 'Contact Us', 'text' => 'We\'re here to help. Reach out with any question, or visit us to see the campus in person.', 'image' => $img('1522202176988-66273c2fd55f', 1920)],
            'info'    => ['address_title' => 'Address', 'phone_title' => 'Phone', 'email_title' => 'Email', 'hours_title' => 'Office Hours', 'closed_note' => 'Sunday closed'],
            'form'    => ['eyebrow' => 'Contact Form', 'title' => 'Send Us a {Message}', 'text' => 'Have a question about academics, transport, fees or anything else? Write to us and we\'ll get back to you.', 'image' => $img('1580582932707-520aed937b7b', 1200), 'form_title' => 'Get in Touch'],
            'map'     => ['eyebrow' => 'Google Map', 'title' => 'Find Us in {Bachhol}'],
            'enquiry' => ['eyebrow' => 'Admission Enquiry', 'title' => 'Looking for {Admission}?', 'text' => 'Admissions are open for Session 2027-28. Share a few details and our admissions team will call you back.',
                          'points' => ['Nursery to Class VIII', 'Campus visits Monday – Saturday', 'Guidance on documents & fees'], 'btn_label' => 'Admission Details', 'btn_link' => '/site/admissions', 'form_title' => 'Admission Enquiry'],
        ],
    ],

    'curriculum' => [
        ['area' => 'Languages',      'pre' => 'English & Hindi — rhymes, stories, phonics, letter recognition', 'pri' => 'English, Hindi — reading, writing, grammar, spoken English', 'up' => 'English, Hindi, third language — literature, grammar, composition'],
        ['area' => 'Mathematics',    'pre' => 'Numbers, counting, shapes, patterns, sorting', 'pri' => 'Number operations, measurement, geometry, data handling', 'up' => 'Algebra, geometry, ratio, mensuration, data handling'],
        ['area' => 'Science / EVS',  'pre' => 'Me & my surroundings, plants, animals, seasons', 'pri' => 'Environmental Studies — family, food, water, nature', 'up' => 'Science — physics, chemistry & biology concepts with activities'],
        ['area' => 'Social Science', 'pre' => '—', 'pri' => 'Part of EVS — community, our country, festivals', 'up' => 'History, Geography, Civics'],
        ['area' => 'Computer',       'pre' => 'Introduction through play', 'pri' => 'Parts of a computer, paint, typing basics', 'up' => 'Office tools, internet safety, basic coding'],
        ['area' => 'Arts & PE',      'pre' => 'Colouring, clay, music & movement', 'pri' => 'Art & craft, music, dance, games, yoga', 'up' => 'Art, music, sports, yoga, club activities'],
        ['area' => 'Values & Life Skills', 'pre' => 'Good habits, sharing, manners', 'pri' => 'Moral science, GK, cleanliness', 'up' => 'Life skills, GK, value education'],
    ],

    'faqs' => [
        ['q' => 'When do admissions begin?', 'a' => 'Admissions for the new session usually begin in the last quarter of the previous academic year and continue until seats are filled. Please contact the school office for current availability.'],
        ['q' => 'Is there an entrance test?', 'a' => 'There is no formal test for pre-primary. For Class I onwards, a simple, friendly interaction or assessment helps us understand the child\'s level.'],
        ['q' => 'Is school transport available?', 'a' => 'Yes, transport is available on selected routes. Charges depend on the route — please ask the office for details.'],
        ['q' => 'Can I visit the campus before applying?', 'a' => 'Absolutely. Parents are welcome to visit Monday to Saturday during office hours. You can book a visit using the enquiry form below.'],
        ['q' => 'How can I pay the fee?', 'a' => 'Fee payment options are shared at the time of admission by the school office.'],
    ],

    // Section on/off switches, e.g. 'home' => ['why' => false]. Anything not listed is shown.
    'visibility' => [],

    'classes_list' => ['Nursery', 'LKG', 'UKG', 'Class I', 'Class II', 'Class III', 'Class IV', 'Class V', 'Class VI', 'Class VII', 'Class VIII'],
];
