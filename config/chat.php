<?php

return [
    'max_message_length' => 500,
    'min_seconds_between_messages' => 3,
    'messages_per_minute' => 20,
    'history_limit' => 50,
    'retention_hours' => 24,
    'bad_words' => [
        // French
        'con', 'connard', 'connasse', 'merde', 'salope', 'pute', 'putain',
        'enculé', 'encule', 'batard', 'bâtard', 'nique', 'niquer',
        'ta gueule', 'ferme ta gueule', 'fils de pute', 'fdp',
        'couille', 'couilles', 'bite', 'chatte', 'branleur', 'pédé', 'pede',

        // English
        'fuck', 'fucker', 'motherfucker', 'shit', 'bitch', 'asshole',
        'dick', 'pussy', 'whore', 'slut', 'bastard', 'cunt', 'nigger', 'nigga',

        // Tunisian / Arabic script
        'قحبة', 'قحبه', 'شرموطة', 'شرموطه', 'عاهرة', 'زب', 'زبي', 'زبور',
        'نيك', 'نيّك', 'منيك', 'منيّك', 'كس', 'طيز', 'صرم', 'صرمي',
        'قلاوي', 'بزاز', 'مبون', 'لوطي', 'خول', 'عرص', 'قواد', 'ديوث',
        'كلب', 'حمار', 'بهيم', 'غبي', 'أحمق', 'احمق', 'وسخ', 'قذر',
        'حقير', 'نذل', 'خسيس', 'مهبول', 'مسطول', 'يلعن', 'لعنة الله',
        'نيك أمك', 'نيك امك', 'زبور أمك', 'قحبة أمك', 'أمك قحبة', 'عصب',
        'عصبة', 'ميبون',

        // Tunisian Arabizi (western letters)
        '9a7ba', 'qa7ba', 'kahba', '9ahba', 'charmouta', 'sharmouta',
        'charmota', 'zob', 'zeb', 'zabour', 'zabbour', 'zabi',
        'nik', 'neek', 'nayek', 'mnayek', 'mnaiek', 'koss', 'kos',
        'tiz', 'sorm', 'sormek', '9lawi', 'klawi', 'bzaz',
        'maboun', '3ars', 'aars', '9awed', 'kawed', 'dayouth',
        'bhim', 'bhem', 'kalb', '7mar', 'hmar', 'ghabi', 'mahboul',
        'nik ommok', 'nik omek', 'zabour ommok', '9a7bet ommok',
        'ommok 9a7ba', 'ya zob', 'ya nik', 'ya 9a7ba', 'asba',
        '3asba', 'miboun'
    ],
];
