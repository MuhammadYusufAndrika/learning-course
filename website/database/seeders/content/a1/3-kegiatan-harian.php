<?php

return [
    'title' => 'Kegiatan harian',
    'description' => 'Menyebut waktu dan bercerita tentang rutinitas serta hobi.',
    'objectives' => ['Menyebut jam dan hari', 'Bercerita tentang rutinitas', 'Menyebut hobi'],
    'lessons' => [
        [
            'title' => 'Jam berapa?',
            'description' => 'Menanyakan dan menyebut waktu.',
            'objectives' => ['Menyebut jam resmi dan sehari-hari', 'Memahami halb'],
            'minutes' => 20,
            'kind' => 'mixed',
            'contents' => [
                ['dialogue', 'Terlambat', <<<'T'
                    Budi | Entschuldigung, wie spät ist es? | Permisi, jam berapa sekarang?
                    Frau Klein | Es ist halb neun. | Setengah sembilan.
                    Budi | Oh! Der Kurs beginnt um Viertel vor neun. | Wah! Kursusnya mulai pukul sembilan kurang seperempat.
                    Frau Klein | Dann haben Sie noch fünfzehn Minuten Zeit. | Kalau begitu, Anda masih punya waktu lima belas menit.
                    T],
                ['text', 'Dua cara menyebut waktu', <<<'T'
                    Jadwal kereta dan pengumuman memakai cara resmi. Dalam percakapan orang memakai cara sehari-hari.

                    | Jam | Resmi | Sehari-hari |
                    | 7.00 | sieben Uhr | sieben |
                    | 7.15 | sieben Uhr fünfzehn | Viertel nach sieben |
                    | 7.30 | sieben Uhr dreißig | halb acht |
                    | 7.45 | sieben Uhr fünfundvierzig | Viertel vor acht |
                    | 19.10 | neunzehn Uhr zehn | zehn nach sieben |

                    > **halb acht** berarti 7.30, sama seperti "setengah delapan" dalam bahasa Indonesia.

                    Untuk menyebut pukul berapa sesuatu terjadi, pakai **um**: *Der Kurs beginnt um neun Uhr.*
                    T],
                ['words', 'Waktu', 'Waktu', <<<'T'
                    n | die Uhr | Uhren | jam | clock; o'clock | Es ist acht Uhr. | Sekarang jam delapan.
                    n | die Minute | Minuten | menit | minute | Noch fünf Minuten! | Lima menit lagi!
                    n | die Stunde | Stunden | jam (lamanya) | hour | Der Kurs dauert zwei Stunden. | Kursusnya dua jam.
                    n | die Zeit | Zeiten | waktu | time | Ich habe keine Zeit. | Saya tidak punya waktu.
                    adv | halb | | setengah | half (past) | Es ist halb drei. | Sekarang setengah tiga.
                    adj | spät | | terlambat, larut | late | Es ist schon spät. | Sudah larut.
                    v | beginnen | | mulai | to begin | Der Film beginnt um acht. | Filmnya mulai jam delapan.
                    adv | jetzt | | sekarang | now | Ich lerne jetzt Deutsch. | Saya sekarang belajar bahasa Jerman.
                    ph | Entschuldigung | | maaf, permisi | excuse me | Entschuldigung, wo ist die Tür? | Permisi, pintunya di mana?
                    T],
            ],
            'exercises' => [
                ['Latihan jam', 'vocabulary_quiz', [
                    ['match', 'Pasangkan jam dengan sebutannya.', ['4.30' => 'halb fünf', '5.15' => 'Viertel nach fünf', '4.45' => 'Viertel vor fünf', '5.30' => 'halb sechs']],
                    ['mc', 'Es ist halb drei. Jam berapa?', ['2.30', '3.30', '3.15', '2.45'], 'halb drei berarti setengah jam sebelum pukul tiga.'],
                    ['fill', 'Lengkapi: Der Film beginnt ___ 20 Uhr.', ['um'], 'Untuk jam pakai um.'],
                    ['mc', 'Bagaimana menanyakan jam?', ['Wie spät ist es?', 'Wie alt ist es?', 'Wo ist die Uhr?', 'Was ist das?'], 'Wie spät ist es? berarti "Jam berapa sekarang?"'],
                    ['tf', '"Zehn nach acht" berarti 8.10.', true, 'nach berarti lewat.'],
                    ['fill', 'Tulis dengan cara sehari-hari: 9.45 = Viertel ___ zehn', ['vor'], 'vor berarti kurang.'],
                ]],
            ],
        ],
        [
            'title' => 'Hari dan urutan kata',
            'description' => 'Menyebut hari dan menempatkan kata kerja dengan benar.',
            'objectives' => ['Menyebut nama hari', 'Menempatkan kata kerja di posisi kedua'],
            'minutes' => 20,
            'kind' => 'grammar',
            'contents' => [
                ['words', 'Nama hari', 'Waktu', <<<'T'
                    n | der Montag | Montage | Senin | Monday | Am Montag arbeite ich. | Pada hari Senin saya bekerja.
                    n | der Dienstag | Dienstage | Selasa | Tuesday | Der Kurs ist am Dienstag. | Kursusnya hari Selasa.
                    n | der Mittwoch | Mittwoche | Rabu | Wednesday | Heute ist Mittwoch. | Hari ini Rabu.
                    n | der Donnerstag | Donnerstage | Kamis | Thursday | Am Donnerstag habe ich Zeit. | Hari Kamis saya punya waktu.
                    n | der Freitag | Freitage | Jumat | Friday | Bis Freitag! | Sampai hari Jumat!
                    n | der Samstag | Samstage | Sabtu | Saturday | Am Samstag kochen wir. | Hari Sabtu kami memasak.
                    n | der Sonntag | Sonntage | Minggu | Sunday | Am Sonntag schlafe ich lange. | Hari Minggu saya tidur lama.
                    n | das Wochenende | Wochenenden | akhir pekan | weekend | Schönes Wochenende! | Selamat berakhir pekan!
                    adv | heute | | hari ini | today | Heute koche ich. | Hari ini saya memasak.
                    adv | morgen | | besok | tomorrow | Morgen habe ich keine Zeit. | Besok saya tidak punya waktu.
                    adv | immer | | selalu | always | Er kommt immer spät. | Dia selalu datang terlambat.
                    adv | manchmal | | kadang-kadang | sometimes | Manchmal koche ich. | Kadang-kadang saya memasak.
                    T],
                ['grammar', 'wortstellung'],
                ['text', 'um, am, im', <<<'T'
                    | Kata depan | Dipakai untuk | Contoh |
                    | **um** | jam | um acht Uhr |
                    | **am** | hari dan bagian hari | am Montag, am Abend |
                    | **im** | bulan dan musim | im Mai, im Sommer |

                    Perkecualian: **in der Nacht** (pada malam hari, saat orang tidur).
                    T],
            ],
            'exercises' => [
                ['Menyusun kalimat', 'sentence_arrangement', [
                    ['order', 'Mulailah dengan "Heute".', ['Heute arbeite ich nicht'], 'Setelah Heute langsung kata kerja, baru subjek.'],
                    ['order', 'Mulailah dengan "Am".', ['Am Montag lernt Ani Deutsch'], 'Am Montag dihitung sebagai satu posisi.'],
                    ['order', 'Susun menjadi pertanyaan ya atau tidak.', ['Kommst du am Freitag'], 'Dalam pertanyaan ya atau tidak, kata kerja berada paling depan.'],
                    ['order', 'Susun menjadi kalimat tanya.', ['Wann beginnt der Kurs'], 'Kata tanya, kata kerja, lalu subjek.'],
                ]],
                ['Kata depan waktu', 'fill_blank', [
                    ['fill', '___ Sonntag schlafe ich lange.', ['Am'], 'Hari memakai am.'],
                    ['fill', 'Der Kurs beginnt ___ 9 Uhr.', ['um'], 'Jam memakai um.'],
                    ['fill', '___ Sommer fahren wir nach Italien.', ['Im'], 'Musim memakai im.'],
                    ['fill', '___ Abend koche ich.', ['Am'], 'Bagian hari memakai am, kecuali in der Nacht.'],
                ]],
            ],
        ],
        [
            'title' => 'Rutinitas pagi',
            'description' => 'Kata kerja yang terbelah dua, seperti aufstehen.',
            'objectives' => ['Bercerita tentang rutinitas', 'Memakai kata kerja terpisah'],
            'minutes' => 20,
            'kind' => 'grammar',
            'contents' => [
                ['dialogue', 'Bangun pagi', <<<'T'
                    Lena | Wann stehst du auf? | Kamu bangun jam berapa?
                    Tim | Ich stehe um halb sieben auf. Dann frühstücke ich. | Aku bangun jam setengah tujuh. Lalu sarapan.
                    Lena | Und wann fängt deine Arbeit an? | Kerjamu mulai jam berapa?
                    Tim | Um acht. Am Abend sehe ich fern. | Jam delapan. Malamnya aku menonton TV.
                    T],
                ['grammar', 'trennbar'],
                ['words', 'Rutinitas', 'Kegiatan', <<<'T'
                    v | aufstehen | | bangun (dari tempat tidur) | to get up | Ich stehe um sechs auf. | Saya bangun jam enam.
                    v | frühstücken | | sarapan | to have breakfast | Wir frühstücken zusammen. | Kami sarapan bersama.
                    v | anfangen | | mulai | to start | Der Kurs fängt um neun an. | Kursusnya mulai jam sembilan.
                    v | einkaufen | | berbelanja | to shop | Am Samstag kaufe ich ein. | Hari Sabtu saya berbelanja.
                    v | fernsehen | | menonton TV | to watch TV | Am Abend sehen wir fern. | Malam hari kami menonton TV.
                    v | anrufen | | menelepon | to phone | Ich rufe meine Mutter an. | Saya menelepon ibu saya.
                    v | kochen | | memasak | to cook | Mein Vater kocht gern. | Ayah saya suka memasak.
                    v | schlafen | | tidur | to sleep | Das Kind schläft. | Anak itu tidur.
                    v | duschen | | mandi (pancuran) | to shower | Ich dusche am Morgen. | Saya mandi pagi hari.
                    adv | dann | | lalu, kemudian | then | Dann frühstücke ich. | Lalu saya sarapan.
                    adv | zusammen | | bersama | together | Wir lernen zusammen. | Kami belajar bersama.
                    T],
            ],
            'exercises' => [
                ['Latihan kata kerja terpisah', 'grammar_quiz', [
                    ['mc', 'Kalimat mana yang benar?', ['Ich stehe um sieben Uhr auf.', 'Ich aufstehe um sieben Uhr.', 'Ich stehe auf um sieben Uhr an.', 'Ich um sieben Uhr aufstehe.'], 'Awalan auf pindah ke akhir kalimat.'],
                    ['fill', 'Lengkapi: Ich rufe meine Mutter ___. (anrufen)', ['an'], 'anrufen terbelah: rufe … an.'],
                    ['fill', 'Lengkapi: Am Samstag ___ wir ein. (einkaufen)', ['kaufen'], 'wir kaufen … ein'],
                    ['order', 'Susun menjadi kalimat. Mulailah dengan "Der".', ['Der Kurs fängt um neun an'], 'Awalan an berada di akhir.'],
                    ['match', 'Pasangkan kata kerja dengan artinya.', ['aufstehen' => 'bangun', 'fernsehen' => 'menonton TV', 'einkaufen' => 'berbelanja', 'frühstücken' => 'sarapan']],
                    ['tf', '"frühstücken" termasuk kata kerja terpisah.', false, 'Yang benar: Ich frühstücke um acht.'],
                    ['translate', 'Terjemahkan ke bahasa Jerman: Saya bangun jam enam.', ['Ich stehe um sechs auf.', 'Ich stehe um sechs Uhr auf.', 'Um sechs stehe ich auf.', 'Um sechs Uhr stehe ich auf.', 'Ich stehe um 6 Uhr auf.', 'Um 6 Uhr stehe ich auf.']],
                ]],
            ],
        ],
        [
            'title' => 'Hobi',
            'description' => 'Mengatakan apa yang Anda suka lakukan.',
            'objectives' => ['Bercerita tentang hobi dengan gern', 'Memakai kata kerja yang vokalnya berubah'],
            'minutes' => 20,
            'kind' => 'grammar',
            'contents' => [
                ['dialogue', 'Waktu luang', <<<'T'
                    Ani | Was machst du gern, Tim? | Kamu suka melakukan apa, Tim?
                    Tim | Ich spiele gern Fußball und ich lese gern. Und du? | Aku suka main sepak bola dan membaca. Kalau kamu?
                    Ani | Ich schwimme gern. Meine Schwester fährt gern Rad. | Aku suka berenang. Saudara perempuanku suka bersepeda.
                    Tim | Spielst du auch Gitarre? | Kamu main gitar juga?
                    Ani | Nein, aber ich höre gern Musik. | Tidak, tapi aku suka mendengarkan musik.
                    T],
                ['text', 'gern: suka melakukan', <<<'T'
                    Tambahkan **gern** setelah kata kerja untuk mengatakan Anda suka melakukannya. Untuk hal yang tidak disukai, pakai **nicht gern**.

                    - Ich koche **gern**. (Saya suka memasak.)
                    - Ich tanze **nicht gern**. (Saya tidak suka menari.)
                    T],
                ['grammar', 'vokalwechsel'],
                ['words', 'Hobi', 'Hobi', <<<'T'
                    n | das Hobby | Hobbys | hobi | hobby | Mein Hobby ist Kochen. | Hobi saya memasak.
                    v | spielen | | bermain | to play | Die Kinder spielen Fußball. | Anak-anak bermain sepak bola.
                    v | lesen | | membaca | to read | Lena liest ein Buch. | Lena membaca buku.
                    v | schwimmen | | berenang | to swim | Ani schwimmt gern. | Ani suka berenang.
                    v | hören | | mendengarkan | to hear; to listen | Ich höre Musik. | Saya mendengarkan musik.
                    v | tanzen | | menari | to dance | Wir tanzen gern. | Kami suka menari.
                    v | fahren | | pergi (dengan kendaraan) | to drive; to go | Er fährt nach Berlin. | Dia pergi ke Berlin.
                    v | sprechen | | berbicara | to speak | Sie spricht Deutsch. | Dia berbicara bahasa Jerman.
                    v | sehen | | melihat | to see | Siehst du das Haus? | Kamu lihat rumah itu?
                    n | der Fußball | Fußbälle | sepak bola | football | Fußball ist mein Hobby. | Sepak bola adalah hobi saya.
                    n | die Musik | | musik | music | Die Musik ist schön. | Musiknya indah.
                    adv | gern | | dengan senang hati, suka | gladly | Ich lese gern. | Saya suka membaca.
                    T],
            ],
            'exercises' => [
                ['Latihan hobi', 'grammar_quiz', [
                    ['fill', 'Lengkapi: Lena ___ gern Bücher. (lesen)', ['liest'], 'Pada du dan er/sie/es, e panjang menjadi ie: liest.'],
                    ['fill', 'Lengkapi: Er ___ gern Rad. (fahren)', ['fährt'], 'a menjadi ä: fährt.'],
                    ['fill', 'Lengkapi: ___ du Deutsch? (sprechen)', ['Sprichst'], 'e pendek menjadi i: sprichst.'],
                    ['mc', 'Ihr ___ gut Englisch.', ['sprecht', 'spricht', 'sprichst', 'sprechen'], 'Vokal hanya berubah pada du dan er/sie/es.'],
                    ['order', 'Susun menjadi kalimat. Mulailah dengan "Ich".', ['Ich spiele gern Fußball', 'Ich spiele Fußball gern'], 'gern berdiri setelah kata kerja.'],
                    ['mc', 'Apa arti "Ich tanze nicht gern"?', ['Saya tidak suka menari.', 'Saya tidak bisa menari.', 'Saya suka menari.', 'Saya sedang tidak menari.'], 'nicht gern menyatakan tidak suka.'],
                    ['short', 'Was machst du gern? Jawab dengan satu kalimat bahasa Jerman.', ['Ich lese gern.', 'Ich schwimme gern.', 'Ich koche gern.', 'Ich tanze gern.', 'Ich höre gern Musik.', 'Ich spiele gern Fußball.'], 'Polanya: Ich + kata kerja + gern.'],
                ]],
            ],
        ],
    ],
    'test' => [
        ['mc', 'Es ist halb elf. Jam berapa?', ['10.30', '11.30', '10.45', '11.15'], 'halb elf berarti setengah sebelas.'],
        ['fill', 'Lengkapi: ___ Mittwoch habe ich Zeit.', ['Am'], 'Hari memakai am.'],
        ['fill', 'Lengkapi: Ich stehe um sieben ___. (aufstehen)', ['auf'], 'Awalan berada di akhir kalimat.'],
        ['mc', 'Paul ___ ein Buch.', ['liest', 'lest', 'lese', 'lesen'], 'er liest'],
        ['mc', 'Kalimat mana yang benar?', ['Morgen kommt Ani nicht.', 'Morgen Ani kommt nicht.', 'Ani morgen kommt nicht.', 'Kommt morgen nicht Ani das.'], 'Kata kerja selalu di posisi kedua.'],
        ['order', 'Susun menjadi kalimat. Mulailah dengan "Am".', ['Am Abend sehen wir fern'], 'fernsehen terbelah: sehen … fern.'],
        ['match', 'Pasangkan hari dengan artinya.', ['Dienstag' => 'Selasa', 'Donnerstag' => 'Kamis', 'Samstag' => 'Sabtu', 'Mittwoch' => 'Rabu']],
        ['fill', 'Lengkapi: Du ___ sehr gut Deutsch. (sprechen)', ['sprichst'], 'e menjadi i pada du.'],
        ['mc', 'Der Kurs beginnt ___ 18 Uhr.', ['um', 'am', 'im', 'in'], 'Jam memakai um.'],
        ['tf', '"Viertel vor sechs" berarti 6.15.', false, 'Artinya 5.45. Yang berarti 6.15 adalah Viertel nach sechs.'],
        ['order', 'Susun menjadi pertanyaan ya atau tidak.', ['Spielst du gern Fußball'], 'Kata kerja berada paling depan.'],
        ['mc', 'Apa arti "manchmal"?', ['kadang-kadang', 'selalu', 'besok', 'bersama'], 'manchmal berarti kadang-kadang.'],
    ],
];
