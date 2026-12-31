<?php

return [
    'title' => 'Perkenalan',
    'description' => 'Menyapa orang, menyebut nama, asal, dan nomor telepon.',
    'objectives' => ['Menyapa dan berpamitan', 'Memperkenalkan diri', 'Menyebut angka dan mengeja nama'],
    'lessons' => [
        [
            'title' => 'Salam dan sapaan',
            'description' => 'Sapaan bahasa Jerman bergantung pada waktu dan pada siapa yang Anda ajak bicara.',
            'objectives' => ['Menyapa sesuai waktu', 'Menanyakan kabar', 'Memilih du atau Sie'],
            'minutes' => 15,
            'kind' => 'dialogue',
            'contents' => [
                ['dialogue', 'Di tempat kursus', <<<'T'
                    Frau Klein | Guten Morgen! | Selamat pagi!
                    Ani | Guten Morgen, Frau Klein. Wie geht es Ihnen? | Selamat pagi, Bu Klein. Apa kabar?
                    Frau Klein | Danke, gut. Und Ihnen? | Baik, terima kasih. Dan Anda?
                    Ani | Auch gut, danke. | Baik juga, terima kasih.
                    T],
                ['dialogue', 'Bertemu teman', <<<'T'
                    Tim | Hallo, Ani! Wie geht's? | Halo, Ani! Apa kabar?
                    Ani | Hallo, Tim! Gut, und dir? | Halo, Tim! Baik, kalau kamu?
                    Tim | Es geht. Ich bin müde. | Lumayan. Aku lelah.
                    Ani | Tschüss, bis morgen! | Dah, sampai besok!
                    T],
                ['text', 'du atau Sie?', <<<'T'
                    Bahasa Jerman punya dua kata untuk lawan bicara.

                    - **du** untuk keluarga, teman, anak-anak, dan sesama pelajar
                    - **Sie** untuk orang dewasa yang belum akrab, guru, dan rekan kerja

                    > **Sie** selalu ditulis dengan huruf besar. Jika ragu, pakai **Sie**.

                    Karena itu ada dua cara menanyakan kabar: **Wie geht es Ihnen?** (sopan) dan **Wie geht es dir?** atau **Wie geht's?** (akrab).
                    T],
                ['words', 'Sapaan', 'Sapaan', <<<'T'
                    ph | Hallo | | halo | hello | Hallo, ich bin Ani. | Halo, saya Ani.
                    ph | Guten Morgen | | selamat pagi | good morning | Guten Morgen, Herr Weber! | Selamat pagi, Pak Weber!
                    ph | Guten Tag | | selamat siang | good day | Guten Tag, Frau Klein! | Selamat siang, Bu Klein!
                    ph | Guten Abend | | selamat malam (saat bertemu) | good evening | Guten Abend, Herr Weber! | Selamat malam, Pak Weber!
                    ph | Gute Nacht | | selamat tidur | good night | Gute Nacht, Mama! | Selamat tidur, Ma!
                    ph | Tschüss | | dah | bye | Tschüss, bis morgen! | Dah, sampai besok!
                    ph | Auf Wiedersehen | | sampai jumpa | goodbye | Auf Wiedersehen, Frau Klein! | Sampai jumpa, Bu Klein!
                    ph | danke | | terima kasih | thank you | Danke, gut. | Baik, terima kasih.
                    ph | bitte | | silakan; sama-sama | please; you're welcome | Danke! – Bitte! | Terima kasih! – Sama-sama!
                    ph | bis morgen | | sampai besok | see you tomorrow | Tschüss, bis morgen! | Dah, sampai besok!
                    n | der Herr | Herren | Bapak, Tuan | Mr; gentleman | Das ist Herr Weber. | Ini Pak Weber.
                    n | die Frau | Frauen | Ibu, Nyonya; perempuan | Mrs; woman | Das ist Frau Klein. | Ini Bu Klein.
                    T],
            ],
            'exercises' => [
                ['Memilih sapaan', 'vocabulary_quiz', [
                    ['mc', 'Pukul 8 pagi Anda bertemu Bu Klein. Apa yang Anda ucapkan?', ['Guten Morgen, Frau Klein!', 'Gute Nacht, Frau Klein!', 'Guten Abend, Frau Klein!', 'Tschüss, Frau Klein!'], 'Guten Morgen dipakai pada pagi hari.'],
                    ['mc', 'Bagaimana Anda menanyakan kabar kepada guru dengan sopan?', ['Wie geht es Ihnen?', "Wie geht's dir?", 'Wer sind Sie?', 'Wie heißt du?'], 'Ihnen adalah bentuk sopan. Dir dipakai untuk teman.'],
                    ['match', 'Pasangkan sapaan dengan artinya.', ['Guten Tag' => 'selamat siang', 'Gute Nacht' => 'selamat tidur', 'Auf Wiedersehen' => 'sampai jumpa', 'danke' => 'terima kasih']],
                    ['tf', 'Gute Nacht dipakai saat bertemu tamu pada malam hari.', false, 'Gute Nacht diucapkan sebelum tidur. Saat bertemu pada malam hari, pakai Guten Abend.'],
                    ['mc', 'Kepada siapa Anda memakai "du"?', ['kepada teman', 'kepada dokter', 'kepada polisi', 'kepada orang tua murid yang baru dikenal'], 'Du untuk orang yang akrab, Sie untuk yang lain.'],
                    ['fill', 'Lengkapi: Guten ___, Herr Weber! (pukul 20.00)', ['Abend'], 'Pada malam hari orang Jerman menyapa dengan Guten Abend.'],
                ]],
            ],
        ],
        [
            'title' => 'Siapa nama Anda?',
            'description' => 'Menyebut nama dan memakai kata kerja sein.',
            'objectives' => ['Menyebut dan menanyakan nama', 'Mengubah kata kerja sein'],
            'minutes' => 20,
            'kind' => 'grammar',
            'contents' => [
                ['dialogue', 'Hari pertama', <<<'T'
                    Lena | Hallo! Ich heiße Lena. Und wie heißt du? | Halo! Namaku Lena. Kalau kamu, siapa namamu?
                    Budi | Ich bin Budi. | Aku Budi.
                    Lena | Wer ist das? | Itu siapa?
                    Budi | Das ist Ani. Sie ist auch neu hier. | Itu Ani. Dia juga baru di sini.
                    T],
                ['grammar', 'sein'],
                ['sentences', 'Menanyakan nama', <<<'T'
                    Wie heißen Sie? | Siapa nama Anda? | sopan
                    Wie heißt du? | Siapa namamu? | akrab
                    Mein Name ist Budi Santoso. | Nama saya Budi Santoso.
                    Freut mich! | Senang berkenalan!
                    T],
                ['words', 'Kosakata', 'Perkenalan', <<<'T'
                    v | heißen | | bernama | to be called | Ich heiße Lena. | Nama saya Lena.
                    v | sein | | adalah; berada | to be | Ich bin müde. | Saya lelah.
                    n | der Name | Namen | nama | name | Mein Name ist Budi. | Nama saya Budi.
                    n | der Vorname | Vornamen | nama depan | first name | Mein Vorname ist Lena. | Nama depan saya Lena.
                    n | der Nachname | Nachnamen | nama keluarga | surname | Wie ist Ihr Nachname? | Apa nama keluarga Anda?
                    o | wer | | siapa | who | Wer ist das? | Itu siapa?
                    o | wie | | bagaimana | how | Wie heißen Sie? | Siapa nama Anda?
                    adj | neu | | baru | new | Ich bin neu hier. | Saya baru di sini.
                    adj | müde | | lelah, mengantuk | tired | Tim ist müde. | Tim lelah.
                    adv | auch | | juga | also | Ich heiße auch Anna. | Nama saya juga Anna.
                    adv | hier | | di sini | here | Frau Klein ist hier. | Bu Klein ada di sini.
                    T],
            ],
            'exercises' => [
                ['Latihan sein dan heißen', 'grammar_quiz', [
                    ['fill', 'Lengkapi: Ich ___ Budi. (sein)', ['bin'], 'ich bin'],
                    ['fill', 'Lengkapi: Wie ___ du? (heißen)', ['heißt'], 'du heißt. Akar katanya sudah berakhir ß, jadi hanya ditambah t.'],
                    ['mc', 'Das ___ Frau Klein.', ['ist', 'bin', 'sind', 'seid'], 'Das ist dipakai untuk menunjukkan satu orang atau benda.'],
                    ['mc', 'Wir ___ neu hier.', ['sind', 'seid', 'ist', 'bist'], 'wir sind'],
                    ['match', 'Pasangkan kata ganti dengan bentuk sein.', ['ich' => 'bin', 'du' => 'bist', 'er' => 'ist', 'ihr' => 'seid']],
                    ['order', 'Susun menjadi kalimat tanya.', ['Wie heißen Sie'], 'Kata tanya di depan, lalu kata kerja, lalu subjek.'],
                    ['translate', 'Terjemahkan ke bahasa Jerman: Nama saya Ani.', ['Ich heiße Ani.', 'Mein Name ist Ani.', 'Ich bin Ani.']],
                ]],
            ],
        ],
        [
            'title' => 'Asal dan tempat tinggal',
            'description' => 'Menyebut negara, kota, bahasa, dan pekerjaan.',
            'objectives' => ['Menyebut asal dan tempat tinggal', 'Mengubah kata kerja beraturan'],
            'minutes' => 20,
            'kind' => 'grammar',
            'contents' => [
                ['dialogue', 'Dari mana asalmu?', <<<'T'
                    Tim | Woher kommst du, Ani? | Kamu berasal dari mana, Ani?
                    Ani | Ich komme aus Indonesien, aus Bandung. | Aku dari Indonesia, dari Bandung.
                    Tim | Und wo wohnst du jetzt? | Sekarang kamu tinggal di mana?
                    Ani | Ich wohne in Köln. Ich lerne Deutsch und arbeite im Café. | Aku tinggal di Köln. Aku belajar bahasa Jerman dan bekerja di kafe.
                    T],
                ['grammar', 'praesens'],
                ['text', 'Woher, wo, dan aus', <<<'T'
                    | Tanya | Jawab |
                    | **Woher** kommen Sie? | Ich komme **aus** Indonesien. |
                    | **Wo** wohnen Sie? | Ich wohne **in** Köln. |

                    Kebanyakan nama negara tidak memakai artikel. Beberapa memakainya, misalnya *die Schweiz* (Swiss): *Ich komme aus der Schweiz.*
                    T],
                ['words', 'Kosakata', 'Perkenalan', <<<'T'
                    v | kommen | | datang; berasal | to come | Ich komme aus Indonesien. | Saya dari Indonesia.
                    v | wohnen | | tinggal | to live | Wir wohnen in Köln. | Kami tinggal di Köln.
                    v | lernen | | belajar | to learn | Ani lernt Deutsch. | Ani belajar bahasa Jerman.
                    v | arbeiten | | bekerja | to work | Er arbeitet im Café. | Dia bekerja di kafe.
                    o | woher | | dari mana | where from | Woher kommst du? | Kamu dari mana?
                    o | wo | | di mana | where | Wo wohnen Sie? | Anda tinggal di mana?
                    n | das Land | Länder | negara | country | Indonesien ist ein Land in Asien. | Indonesia adalah negara di Asia.
                    n | die Stadt | Städte | kota | city | Köln ist eine Stadt. | Köln adalah sebuah kota.
                    n | die Sprache | Sprachen | bahasa | language | Deutsch ist eine Sprache. | Bahasa Jerman adalah sebuah bahasa.
                    n | der Beruf | Berufe | pekerjaan | profession | Was sind Sie von Beruf? | Apa pekerjaan Anda?
                    n | der Lehrer | Lehrer | guru laki-laki | teacher (male) | Er ist Lehrer. | Dia guru.
                    n | die Lehrerin | Lehrerinnen | guru perempuan | teacher (female) | Frau Klein ist Lehrerin. | Bu Klein adalah guru.
                    T],
            ],
            'exercises' => [
                ['Latihan kata kerja beraturan', 'grammar_quiz', [
                    ['fill', 'Lengkapi: Ich ___ aus Indonesien. (kommen)', ['komme'], 'Untuk ich, akhirannya -e.'],
                    ['fill', 'Lengkapi: Er ___ in Köln. (wohnen)', ['wohnt'], 'Untuk er, sie, es, akhirannya -t.'],
                    ['mc', 'Ani ___ im Café.', ['arbeitet', 'arbeitt', 'arbeite', 'arbeiten'], 'Akar kata yang berakhir -t mendapat tambahan e sebelum akhiran: arbeitet.'],
                    ['mc', '___ wohnst du? – In Berlin.', ['Wo', 'Woher', 'Wer', 'Wie'], 'Wo menanyakan tempat, woher menanyakan asal.'],
                    ['order', 'Susun menjadi kalimat.', ['Wir lernen in Köln Deutsch', 'Wir lernen Deutsch in Köln', 'In Köln lernen wir Deutsch', 'Deutsch lernen wir in Köln'], 'Kata kerja selalu di posisi kedua.'],
                    ['match', 'Pasangkan pertanyaan dengan jawabannya.', ['Woher kommen Sie?' => 'Aus Spanien.', 'Wo wohnen Sie?' => 'In Hamburg.', 'Wie heißen Sie?' => 'Lena Weber.', 'Was sind Sie von Beruf?' => 'Lehrerin.']],
                    ['translate', 'Terjemahkan ke bahasa Jerman: Saya tinggal di Jakarta.', ['Ich wohne in Jakarta.', 'Ich lebe in Jakarta.']],
                ]],
            ],
        ],
        [
            'title' => 'Angka dan alfabet',
            'description' => 'Menyebut angka sampai 100, umur, dan nomor telepon.',
            'objectives' => ['Menghitung sampai 100', 'Menyebut umur dan nomor telepon', 'Mengenal ä, ö, ü, dan ß'],
            'minutes' => 20,
            'kind' => 'vocabulary',
            'contents' => [
                ['words', 'Angka 0 sampai 12', 'Angka', <<<'T'
                    num | null | | nol | zero
                    num | eins | | satu | one
                    num | zwei | | dua | two
                    num | drei | | tiga | three
                    num | vier | | empat | four
                    num | fünf | | lima | five
                    num | sechs | | enam | six
                    num | sieben | | tujuh | seven
                    num | acht | | delapan | eight
                    num | neun | | sembilan | nine
                    num | zehn | | sepuluh | ten
                    num | elf | | sebelas | eleven
                    num | zwölf | | dua belas | twelve
                    num | hundert | | seratus | hundred
                    T],
                ['text', 'Angka di atas 12', <<<'T'
                    Angka belasan dibentuk dengan **-zehn**: dreizehn (13), vierzehn (14), fünfzehn (15), **sechzehn** (16), **siebzehn** (17), achtzehn (18), neunzehn (19).

                    | 20 sampai 50 | 60 sampai 90 |
                    | 20 zwanzig | 60 sechzig |
                    | 30 dreißig | 70 siebzig |
                    | 40 vierzig | 80 achtzig |
                    | 50 fünfzig | 90 neunzig |

                    > Satuan disebut lebih dulu, lalu puluhan: 21 = **einundzwanzig** (satu dan dua puluh), 45 = **fünfundvierzig**.
                    T],
                ['text', 'Huruf khusus', <<<'T'
                    Bahasa Jerman memakai 26 huruf Latin ditambah empat huruf khusus.

                    | Huruf | Bunyi | Contoh |
                    | ä | seperti e pada *bebek* | Mädchen |
                    | ö | ucapkan e sambil membulatkan bibir | schön |
                    | ü | ucapkan i sambil membulatkan bibir | fünf |
                    | ß | s tajam | heißen |

                    Tanpa papan ketik Jerman, huruf ini boleh ditulis ae, oe, ue, dan ss.
                    T],
                ['dialogue', 'Umur dan telepon', <<<'T'
                    Lena | Wie alt bist du, Budi? | Umurmu berapa, Budi?
                    Budi | Ich bin dreiundzwanzig. | Dua puluh tiga.
                    Lena | Und wie ist deine Telefonnummer? | Berapa nomor teleponmu?
                    Budi | 0176 45 32 98. | 0176 45 32 98.
                    T],
                ['words', 'Kosakata', 'Perkenalan', <<<'T'
                    n | die Zahl | Zahlen | angka | number | Die Zahl ist hundert. | Angkanya seratus.
                    n | die Telefonnummer | Telefonnummern | nomor telepon | phone number | Wie ist Ihre Telefonnummer? | Berapa nomor telepon Anda?
                    n | das Jahr | Jahre | tahun | year | Ich bin zwanzig Jahre alt. | Saya berumur dua puluh tahun.
                    adj | alt | | tua; berumur | old | Wie alt sind Sie? | Berapa umur Anda?
                    v | buchstabieren | | mengeja | to spell | Buchstabieren Sie bitte! | Tolong dieja!
                    T],
            ],
            'exercises' => [
                ['Latihan angka', 'vocabulary_quiz', [
                    ['mc', 'Bagaimana menyebut 34?', ['vierunddreißig', 'dreiundvierzig', 'dreißigvier', 'vierzigdrei'], 'Satuan dulu, baru puluhan: vier-und-dreißig.'],
                    ['match', 'Pasangkan angka dengan sebutannya.', ['7' => 'sieben', '12' => 'zwölf', '16' => 'sechzehn', '60' => 'sechzig']],
                    ['fill', 'Tulis dengan huruf: 21', ['einundzwanzig'], 'ein + und + zwanzig'],
                    ['fill', 'Lengkapi: Wie ___ bist du? – Ich bin 19.', ['alt'], 'Wie alt menanyakan umur.'],
                    ['tf', 'Bahasa Jerman menyebut puluhan lebih dulu, baru satuan.', false, 'Satuan lebih dulu: 45 = fünfundvierzig.'],
                    ['mc', 'Angka mana yang ditulis "siebzehn"?', ['17', '70', '7', '77'], 'sieben kehilangan -en di siebzehn (17) dan siebzig (70).'],
                ]],
            ],
        ],
    ],
    'test' => [
        ['mc', 'Pilih balasan yang tepat: "Wie geht es Ihnen?"', ['Danke, gut. Und Ihnen?', 'Ich heiße Ani.', 'Aus Indonesien.', 'Auf Wiedersehen!']],
        ['mc', 'Ihr ___ neu hier.', ['seid', 'sind', 'bist', 'ist'], 'ihr seid'],
        ['mc', '___ kommen Sie? – Aus Italien.', ['Woher', 'Wo', 'Wer', 'Was'], 'Woher menanyakan asal.'],
        ['fill', 'Lengkapi: Lena ___ Deutsch. (lernen)', ['lernt'], 'Lena sama dengan sie: akhirannya -t.'],
        ['fill', 'Lengkapi: Ich ___ Tim Weber. (heißen)', ['heiße'], 'ich heiße'],
        ['mc', 'Apa arti "neunundfünfzig"?', ['59', '95', '49', '54'], 'neun (9) dan fünfzig (50).'],
        ['order', 'Susun menjadi kalimat tanya.', ['Wo wohnst du jetzt'], 'Kata tanya, kata kerja, lalu subjek.'],
        ['order', 'Susun menjadi kalimat.', ['Mein Name ist Ani', 'Ani ist mein Name'], 'Kata kerja berada di posisi kedua.'],
        ['match', 'Pasangkan kata kerja dengan artinya.', ['wohnen' => 'tinggal', 'lernen' => 'belajar', 'arbeiten' => 'bekerja', 'buchstabieren' => 'mengeja']],
        ['tf', 'Kepada dokter yang baru dikenal, orang Jerman memakai "Sie".', true, 'Sie adalah bentuk sopan.'],
        ['mc', 'Sapaan mana yang cocok pukul 19.00?', ['Guten Abend!', 'Guten Morgen!', 'Gute Nacht!', 'Bis morgen!'], 'Guten Abend dipakai saat bertemu pada malam hari.'],
        ['fill', 'Lengkapi: Du ___ aus Bandung. (kommen)', ['kommst'], 'du: akhiran -st'],
    ],
];
