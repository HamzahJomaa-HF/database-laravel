<?php

/*
|--------------------------------------------------------------------------
| Venues by parent venue
|--------------------------------------------------------------------------
|
| 'groups'  parent venue => venues offered in the activity form.
| 'aliases' other spellings found in existing activities => the venue they
|           stand for. Not offered in the form, but they get its parent too.
|
| Matching ignores upper/lower case, extra spaces and the kind of dash.
| After changing this file run: php artisan venues:sync-parents
|
*/

return [

    'groups' => [
        'HF Beirut Office' => [
            'HF Beirut Office - Brown Meeting Room',
            'HF Beirut Office - Red Meeting Room',
            'HF Beirut Office - Black Meeting Room',
            'HF Beirut Office - Enmaeya Meeting Room',
            'HF Beirut Office - Enmaeya Studio',
        ],
        'NSA' => [
            'National State Academy - Assembly Hall',
            'National State Academy - Conference Room',
            'National State Academy - Meeting Room',
        ],
        'RHHS' => [
            'Rafic Hariri High School',
            'Rafic Hariri High School - Campus',
            'Rafic Hariri High School - Theater',
            'Rafic Hariri High School - Library',
            'Rafic Hariri High School - Houssam Hariri Basketball Court',
        ],
        'HBHS' => [
            'Hajj Bahaa Hariri High School - Campus',
            'Hajj Bahaa Hariri High School - Theater',
        ],
        'Hajj Bahaa El Dine Hariri Development Complex' => [
            'Cisco Academy for Digital Skills & Artificial Intelligence',
            'HF Vocational & Technical Training Center',
        ],
        'HF Local Community Centers' => [
            'HF Local Community Center - Old Saida',
            'HF Local Community Center - Taamir Ein El Hilweh',
            'HF Local Community Center - Helalieh',
        ],
        'Khan El Franj' => [
            'Khan El Franj',
        ],
        'Outreach & Leadership Academy' => [
            'Outreach & Leadership Academy',
        ],
        'Hariri Social & Medical Center' => [
            'Hariri Social & Medical Center',
        ],
        'Online / Virtual' => [
            'Online',
        ],
        'Schools' => [
            'ثانوية ثريا فارس أبو علفا الرسمية – مرجان',
            'Girls High School',
            'المدرسة العمانية النموذجية الرسمية',
            'ثانوية د. نزيه البزري',
            'Islah 1 and Omanyi Schools',
            'الإصلاح المتوسطة المختلطة الرسمية الأولى',
            'ثانوية رفيق الحريري',
            'ثانوية نزيه البزري وثانوية ثريا فارس (مرجان)',
            'في مدارس الشبكة المدرسية',
            'في مدراس مدينة صيدا',
            'متوسطة الشهيد معروف سعد الرسمية',
            'مدارس الشبكة المدرسية في صيدا والجوار',
            'مدارس صيدا والجوار',
            'مدرسة صيدا الإبتدائية الرسمية(الرشدية)',
            'مدرسة عين الحلوة المختلطة الرسمية',
            'مدرسة متوسطة حارة صيدا',
            'دار اليتيم العربي',
            'مركز ايواء دار اليتيم العربي',
            'النادي المعني',
            'STI',
            'معهد صيدا الفني',
            'Garden City',
        ],
        'Universities' => [
            'Beirut Arab University',
            'Beirut Arab University - Debbieh',
            'LAU',
            'USEK',
        ],
        'Municipality of Saida' => [
            'Municipality of Saida',
            'Saida Municipality – Misbah Al-Bizri Hall',
            'Saida Urban Observatory - Municipality of Saida',
        ],
        'Other Municipalities' => [
            'بلدية عبرا  الضيّعة ( القديمة )',
        ],
        'Hospitals & Multi-site Medical Locations' => [
            'Various Hospitals and Locations',
        ],
        'Beirut Digital District (BDD)' => [
            'BDD - Beirut Digital District',
            'BDD 1280',
        ],
        'External Event & Meeting Venues' => [
            'Chill Lounge - Beirut Souks',
            'Gefinor Rotana Hotel - Beirut',
            'بيت الوسط، بيروت',
        ],
        'Public Spaces & Neighborhoods' => [
            'بيروت - ساحة الشهداء',
            'كفر جرّة - مشروع رستم',
            'محيط قلعة صيدا البحرية',
            'مدينة الرئيس الشهيد رفيق الحريري الرياضية',
        ],
        'Government & Public Institutions' => [
            'Chamber of Commerce',
            'MEHE',
            'Ministry of Culture',
        ],
        'Community Organizations & Centers' => [
            'بستان الكبير - مركز سنابل البشرى',
            'جمعيّة أهلنا - الهلاليّة',
            'مركز د. مروان السّبع أعين / حي الزهور',
        ],
        'Religious & Charitable Venues' => [
            'صندوق الزكاة',
            'مسجد الحاج بهاء الدين الحريري',
        ],
        'Beirut' => [
            'Beirut, Lebanon',
        ],
        'Outside Saida' => [
            'Portemilio Hotel & Resort - Jounieh',
        ],
    ],

    'aliases' => [
        'HF Local Community Center - Taamir' => 'HF Local Community Center - Taamir Ein El Hilweh',
        'ثانوية البزري' => 'ثانوية د. نزيه البزري',
        'ثانوية نزيه البزري' => 'ثانوية د. نزيه البزري',
        'Bizri high school' => 'ثانوية د. نزيه البزري',
        'Morjan School - Saida' => 'ثانوية ثريا فارس أبو علفا الرسمية – مرجان',
        'ثانوية ثريا الفارس (مرجان)' => 'ثانوية ثريا فارس أبو علفا الرسمية – مرجان',
        'ثانوية مرجان' => 'ثانوية ثريا فارس أبو علفا الرسمية – مرجان',
        'Saida Municipality' => 'Municipality of Saida',
        'بلدية صيدا' => 'Municipality of Saida',
        'جامعة بيروت العربية- الدبية' => 'Beirut Arab University - Debbieh',
        'BDD' => 'BDD - Beirut Digital District',
    ],

];
