<?php

return [
    'title' => 'Kesehatan, janji, dan cerita',
    'description' => 'Pergi ke dokter, membuat janji, dan bercerita tentang kemarin.',
    'objectives' => ['Menyebut keluhan', 'Membuat janji', 'Bercerita dengan Perfekt', 'Menulis pesan singkat'],
    'lessons' => [
        [
            'title' => 'Di dokter',
            'description' => 'Menyebut bagian tubuh dan keluhan.',
            'objectives' => ['Menyebut bagian tubuh', 'Menjelaskan keluhan sederhana'],
            'minutes' => 20,
            'kind' => 'mixed',
            'contents' => [
                ['dialogue', 'Sakit kepala', <<<'T'
                    Ärztin | Guten Tag, Herr Santoso. Was fehlt Ihnen? | Selamat siang, Pak Santoso. Apa keluhannya?
                    Budi | Mein Kopf tut weh und ich habe Fieber. | Kepala saya sakit dan saya demam.
                    Ärztin | Seit wann haben Sie Fieber? | Sejak kapan demamnya?
                    Budi | Seit gestern. | Sejak kemarin.
                    Ärztin | Nehmen Sie diese Tabletten und bleiben Sie im Bett. Gute Besserung! | Minum tablet ini dan istirahat di tempat tidur. Semoga lekas sembuh!
                    T],
                ['text', 'Mengatakan sakit', <<<'T'
                    Ada dua cara yang sering dipakai.

                    1. **… tut weh** untuk satu bagian tubuh: Mein Kopf **tut weh**.
                    2. **Ich habe …schmerzen** untuk nama keluhan: Ich habe Kopf**schmerzen**.

                    Untuk lebih dari satu bagian tubuh, pakai **tun**: Meine Füße **tun weh**.
                    T],
                ['words', 'Tubuh dan kesehatan', 'Kesehatan', <<<'T'
                    n | der Kopf | Köpfe | kepala | head | Mein Kopf tut weh. | Kepala saya sakit.
                    n | der Bauch | Bäuche | perut | belly | Mein Bauch tut weh. | Perut saya sakit.
                    n | der Hals | Hälse | leher, tenggorokan | throat; neck | Mein Hals tut weh. | Tenggorokan saya sakit.
                    n | der Arm | Arme | lengan | arm | Der Arm tut weh. | Lengannya sakit.
                    n | das Bein | Beine | kaki, tungkai | leg | Meine Beine sind müde. | Kaki saya lelah.
                    n | die Hand | Hände | tangan | hand | Meine Hände sind kalt. | Tangan saya dingin.
                    n | das Auge | Augen | mata | eye | Ihre Augen sind blau. | Matanya biru.
                    n | der Rücken | Rücken | punggung | back | Mein Rücken tut weh. | Punggung saya sakit.
                    n | der Arzt | Ärzte | dokter laki-laki | doctor (male) | Ich gehe zum Arzt. | Saya pergi ke dokter.
                    n | die Ärztin | Ärztinnen | dokter perempuan | doctor (female) | Die Ärztin hilft mir. | Dokter itu membantu saya.
                    n | das Fieber | | demam | fever | Ich habe Fieber. | Saya demam.
                    n | die Tablette | Tabletten | tablet, pil | tablet | Nehmen Sie eine Tablette! | Minumlah satu tablet!
                    adj | krank | | sakit | ill | Tim ist krank. | Tim sakit.
                    adj | gesund | | sehat | healthy | Obst ist gesund. | Buah itu sehat.
                    ph | Gute Besserung | | semoga lekas sembuh | get well soon | Gute Besserung, Tim! | Lekas sembuh, Tim!
                    T],
            ],
            'exercises' => [
                ['Latihan kesehatan', 'vocabulary_quiz', [
                    ['match', 'Pasangkan bagian tubuh dengan artinya.', ['der Kopf' => 'kepala', 'der Bauch' => 'perut', 'die Hand' => 'tangan', 'das Auge' => 'mata', 'der Rücken' => 'punggung']],
                    ['fill', 'Lengkapi: Mein Hals ___ weh. (tun)', ['tut'], 'Satu bagian tubuh: tut weh.'],
                    ['mc', 'Meine Füße ___ weh.', ['tun', 'tut', 'tue', 'haben'], 'Jamak: tun weh.'],
                    ['mc', 'Teman Anda sakit. Apa yang Anda ucapkan?', ['Gute Besserung!', 'Guten Appetit!', 'Gute Nacht!', 'Stimmt so!'], 'Gute Besserung berarti semoga lekas sembuh.'],
                    ['fill', 'Lengkapi: Ich ___ Fieber. (haben)', ['habe'], 'ich habe Fieber'],
                    ['tf', '"Ich habe Bauchschmerzen" berarti perut saya sakit.', true, 'Bauch = perut, Schmerzen = rasa sakit.'],
                    ['translate', 'Terjemahkan ke bahasa Jerman: Kepala saya sakit.', ['Mein Kopf tut weh.', 'Ich habe Kopfschmerzen.']],
                ]],
            ],
        ],
        [
            'title' => 'Membuat janji',
            'description' => 'Menentukan tanggal dan jam bertemu.',
            'objectives' => ['Membuat dan mengubah janji', 'Menyebut tanggal dan bulan', 'Memakai kata tanya'],
            'minutes' => 20,
            'kind' => 'dialogue',
            'contents' => [
                ['dialogue', 'Menelepon klinik', <<<'T'
                    Praxis | Praxis Doktor Meier, guten Morgen. | Klinik Dokter Meier, selamat pagi.
                    Ani | Guten Morgen. Ich brauche einen Termin. | Selamat pagi. Saya perlu membuat janji.
                    Praxis | Geht es am Dienstag um zehn Uhr? | Bisa hari Selasa jam sepuluh?
                    Ani | Da kann ich leider nicht. Geht es am Nachmittag? | Sayangnya saya tidak bisa. Bisa sore?
                    Praxis | Ja, um halb vier. Wie ist Ihr Name? | Bisa, jam setengah empat. Siapa nama Anda?
                    T],
                ['text', 'Bulan dan tanggal', <<<'T'
                    Januar, Februar, März, April, Mai, Juni, Juli, August, September, Oktober, November, Dezember. Semua nama bulan memakai artikel **der**.

                    Tanggal memakai angka urutan. Sampai 19 tambahkan **-ten**, mulai 20 tambahkan **-sten**.

                    | Tulisan | Dibaca |
                    | am 5. Mai | am fünf**ten** Mai |
                    | am 20. Juni | am zwanzig**sten** Juni |

                    > Bentuk khusus: am **ersten** (1.), am **dritten** (3.), am **siebten** (7.).
                    T],
                ['text', 'Kata tanya', <<<'T'
                    | Kata tanya | Arti | Contoh |
                    | wer | siapa | Wer kommt? |
                    | was | apa | Was machst du? |
                    | wann | kapan | Wann hast du Zeit? |
                    | wo | di mana | Wo treffen wir uns? |
                    | wohin | ke mana | Wohin gehst du? |
                    | warum | mengapa | Warum lernst du Deutsch? |
                    T],
                ['words', 'Janji', 'Waktu', <<<'T'
                    n | der Termin | Termine | janji temu | appointment | Ich habe einen Termin. | Saya punya janji temu.
                    n | der Monat | Monate | bulan | month | Der Kurs dauert drei Monate. | Kursusnya tiga bulan.
                    n | die Woche | Wochen | minggu, pekan | week | Bis nächste Woche! | Sampai minggu depan!
                    n | der Tag | Tage | hari | day | Der Tag ist lang. | Harinya panjang.
                    n | der Geburtstag | Geburtstage | hari ulang tahun | birthday | Wann hast du Geburtstag? | Kapan ulang tahunmu?
                    n | der Nachmittag | Nachmittage | sore | afternoon | Am Nachmittag habe ich Zeit. | Sore saya punya waktu.
                    o | wann | | kapan | when | Wann kommst du? | Kamu datang kapan?
                    o | warum | | mengapa | why | Warum lernst du Deutsch? | Mengapa kamu belajar bahasa Jerman?
                    o | wohin | | ke mana | where to | Wohin fährt der Bus? | Busnya ke mana?
                    v | treffen | | bertemu | to meet | Ich treffe heute Lena. | Hari ini saya bertemu Lena.
                    v | absagen | | membatalkan | to cancel | Ich muss den Termin absagen. | Saya harus membatalkan janji itu.
                    T],
            ],
            'exercises' => [
                ['Latihan membuat janji', 'grammar_quiz', [
                    ['mc', '___ hast du Geburtstag? – Am 5. Mai.', ['Wann', 'Wo', 'Wer', 'Warum'], 'wann menanyakan waktu.'],
                    ['mc', '___ fährt der Bus? – Nach Köln.', ['Wohin', 'Woher', 'Wo', 'Was'], 'wohin menanyakan tujuan.'],
                    ['mc', 'Bagaimana membaca "am 3. Juni"?', ['am dritten Juni', 'am dreiten Juni', 'am drei Juni', 'am dreißigsten Juni'], '3. punya bentuk khusus: dritten.'],
                    ['fill', 'Lengkapi: Ich brauche ___ Termin. (ein)', ['einen'], 'der Termin → einen Termin'],
                    ['match', 'Pasangkan pertanyaan dengan jawabannya.', ['Wann kommst du?' => 'Um acht Uhr.', 'Wo wohnst du?' => 'In Bonn.', 'Wer ist das?' => 'Das ist Lena.', 'Was trinkst du?' => 'Einen Tee.']],
                    ['mc', 'Anda tidak bisa hari Selasa. Apa yang Anda katakan?', ['Am Dienstag kann ich leider nicht.', 'Am Dienstag habe ich Geburtstag.', 'Am Dienstag geht es gut.', 'Der Dienstag ist krank.'], 'leider nicht menolak dengan sopan.'],
                    ['order', 'Susun menjadi kalimat. Mulailah dengan "Ich".', ['Ich muss den Termin absagen'], 'Setelah kata kerja modal, absagen tidak terpisah.'],
                ]],
            ],
        ],
        [
            'title' => 'Kemarin',
            'description' => 'Bercerita tentang yang sudah terjadi dengan Perfekt.',
            'objectives' => ['Membentuk Perfekt', 'Memilih haben atau sein'],
            'minutes' => 25,
            'kind' => 'grammar',
            'contents' => [
                ['dialogue', 'Akhir pekanmu bagaimana?', <<<'T'
                    Ani | Was hast du am Wochenende gemacht? | Akhir pekan kemarin kamu melakukan apa?
                    Tim | Ich bin nach Hamburg gefahren und habe Freunde getroffen. Und du? | Aku pergi ke Hamburg dan bertemu teman-teman. Kalau kamu?
                    Ani | Ich habe lange geschlafen und viel gelesen. | Aku tidur lama dan banyak membaca.
                    Tim | Hast du auch Deutsch gelernt? | Kamu belajar bahasa Jerman juga?
                    Ani | Natürlich! | Tentu saja!
                    T],
                ['grammar', 'perfekt'],
                ['words', 'Kosakata', 'Kegiatan', <<<'T'
                    adv | gestern | | kemarin | yesterday | Gestern habe ich gearbeitet. | Kemarin saya bekerja.
                    v | machen | | melakukan, membuat | to do; to make | Was hast du gemacht? | Kamu melakukan apa?
                    v | bleiben | | tetap, tinggal | to stay | Ich bin zu Hause geblieben. | Saya tetap di rumah.
                    v | schreiben | | menulis | to write | Sie hat eine E-Mail geschrieben. | Dia menulis surel.
                    v | reisen | | bepergian | to travel | Wir sind nach Bali gereist. | Kami bepergian ke Bali.
                    v | besuchen | | mengunjungi | to visit | Ich habe meine Oma besucht. | Saya mengunjungi nenek saya.
                    n | der Freund | Freunde | teman laki-laki; pacar | friend (male) | Mein Freund heißt Paul. | Teman saya bernama Paul.
                    n | die Freundin | Freundinnen | teman perempuan; pacar | friend (female) | Lena ist meine Freundin. | Lena teman saya.
                    n | der Urlaub | Urlaube | liburan | holiday | Der Urlaub war schön. | Liburannya menyenangkan.
                    ph | zu Hause | | di rumah | at home | Ich bin zu Hause. | Saya di rumah.
                    adv | natürlich | | tentu saja | of course | Natürlich komme ich! | Tentu saja saya datang!
                    T],
            ],
            'exercises' => [
                ['Latihan Perfekt', 'grammar_quiz', [
                    ['mc', 'Ich ___ gestern Fußball gespielt.', ['habe', 'bin', 'hat', 'ist'], 'Kebanyakan kata kerja memakai haben.'],
                    ['mc', 'Wir ___ nach Berlin gefahren.', ['sind', 'haben', 'seid', 'ist'], 'Perpindahan tempat memakai sein.'],
                    ['fill', 'Lengkapi: Ani hat Deutsch ___. (lernen)', ['gelernt'], 'ge- + lern + -t'],
                    ['fill', 'Lengkapi: Er hat ein Buch ___. (lesen)', ['gelesen'], 'lesen tidak beraturan: gelesen.'],
                    ['match', 'Pasangkan kata kerja dengan bentuk Perfekt-nya.', ['machen' => 'gemacht', 'schreiben' => 'geschrieben', 'trinken' => 'getrunken', 'bleiben' => 'geblieben']],
                    ['order', 'Susun menjadi kalimat. Mulailah dengan "Gestern".', ['Gestern habe ich lange geschlafen'], 'habe di posisi kedua, geschlafen di akhir.'],
                    ['translate', 'Terjemahkan ke bahasa Jerman: Saya sudah makan.', ['Ich habe schon gegessen.', 'Ich habe gegessen.']],
                ]],
            ],
        ],
        [
            'title' => 'Menulis pesan singkat',
            'description' => 'Menggabungkan semua yang sudah dipelajari dalam pesan dan surel pendek.',
            'objectives' => ['Membuka dan menutup pesan', 'Mengundang dan membalas undangan'],
            'minutes' => 20,
            'kind' => 'review',
            'contents' => [
                ['text', 'Undangan', <<<'T'
                    *Liebe Lena,*

                    *am Samstag habe ich Geburtstag. Ich möchte dich einladen. Wir feiern um 18 Uhr bei mir zu Hause. Kannst du kommen? Bring bitte einen Salat mit!*

                    *Viele Grüße*

                    *Ani*
                    T],
                ['text', 'Balasan', <<<'T'
                    *Liebe Ani,*

                    *vielen Dank für die Einladung! Ich komme gern. Leider muss ich bis 18 Uhr arbeiten. Ich komme um halb sieben. Den Salat bringe ich mit.*

                    *Bis Samstag!*

                    *Lena*
                    T],
                ['text', 'Pembuka dan penutup', <<<'T'
                    | Bagian | Akrab | Sopan |
                    | Pembuka | Liebe Lena, / Lieber Tim, | Sehr geehrte Frau Klein, / Sehr geehrter Herr Weber, |
                    | Penutup | Viele Grüße | Mit freundlichen Grüßen |

                    > Setelah koma pada pembuka, kalimat pertama dimulai dengan huruf kecil, kecuali jika kata pertamanya kata benda atau Sie.
                    T],
                ['words', 'Undangan', 'Kegiatan', <<<'T'
                    n | die Einladung | Einladungen | undangan | invitation | Danke für die Einladung! | Terima kasih atas undangannya!
                    v | einladen | | mengundang | to invite | Ich lade dich ein. | Saya mengundangmu.
                    v | feiern | | merayakan | to celebrate | Wir feiern am Samstag. | Kami merayakannya hari Sabtu.
                    v | mitbringen | | membawa serta | to bring along | Ich bringe Kuchen mit. | Saya membawa kue.
                    n | das Geschenk | Geschenke | hadiah | present | Das ist ein Geschenk für dich. | Ini hadiah untukmu.
                    n | die E-Mail | E-Mails | surel | email | Ich schreibe eine E-Mail. | Saya menulis surel.
                    n | der Gruß | Grüße | salam | greeting | Viele Grüße aus Köln! | Salam dari Köln!
                    ph | Herzlichen Glückwunsch | | selamat | congratulations | Herzlichen Glückwunsch zum Geburtstag! | Selamat ulang tahun!
                    prep | für | | untuk | for | Das ist für dich. | Ini untukmu.
                    T],
            ],
            'exercises' => [
                ['Memahami pesan', 'true_false', [
                    ['tf', 'Ani berulang tahun pada hari Sabtu.', true, 'am Samstag habe ich Geburtstag'],
                    ['tf', 'Pestanya di restoran.', false, 'bei mir zu Hause berarti di rumah Ani.'],
                    ['tf', 'Lena datang pukul 18.30.', true, 'halb sieben berarti 18.30.'],
                    ['tf', 'Lena tidak membawa apa-apa.', false, 'Den Salat bringe ich mit: Lena membawa salad.'],
                ], <<<'T'
                    Baca dua pesan ini, lalu tentukan apakah pernyataannya benar.

                    Ani: Liebe Lena, am Samstag habe ich Geburtstag. Ich möchte dich einladen. Wir feiern um 18 Uhr bei mir zu Hause. Kannst du kommen? Bring bitte einen Salat mit!

                    Lena: Liebe Ani, vielen Dank für die Einladung! Ich komme gern. Leider muss ich bis 18 Uhr arbeiten. Ich komme um halb sieben. Den Salat bringe ich mit.
                    T],
                ['Menulis balasan', 'short_answer', [
                    ['short', 'Tim mengundang Anda. Tulis satu kalimat terima kasih atas undangannya.', ['Vielen Dank für die Einladung!', 'Danke für die Einladung!', 'Vielen Dank für deine Einladung!', 'Danke für deine Einladung!'], 'Polanya: Danke für + Akkusativ.'],
                    ['short', 'Katakan bahwa sayangnya Anda tidak bisa datang.', ['Ich kann leider nicht kommen.', 'Leider kann ich nicht kommen.', 'Ich kann leider nicht.'], 'Setelah Leider, kata kerja tetap di posisi kedua.'],
                    ['short', 'Tulis penutup surel kepada Pak Weber yang belum Anda kenal.', ['Mit freundlichen Grüßen'], 'Viele Grüße lebih akrab.'],
                ]],
            ],
        ],
    ],
    'test' => [
        ['mc', 'Ich ___ gestern zu Hause geblieben.', ['bin', 'habe', 'ist', 'hat'], 'bleiben memakai sein.'],
        ['fill', 'Lengkapi: Wir haben Musik ___. (hören)', ['gehört'], 'ge- + hör + -t'],
        ['fill', 'Lengkapi: Hast du schon ___? (essen)', ['gegessen'], 'essen → gegessen'],
        ['mc', '___ lernst du Deutsch? – Ich will in Berlin arbeiten.', ['Warum', 'Wann', 'Wohin', 'Wer'], 'warum menanyakan alasan.'],
        ['fill', 'Lengkapi: Mein Bauch ___ weh. (tun)', ['tut'], 'Satu bagian tubuh: tut weh.'],
        ['order', 'Susun menjadi kalimat. Mulailah dengan "Gestern".', ['Gestern hat Tim Freunde getroffen'], 'hat di posisi kedua, getroffen di akhir.'],
        ['match', 'Pasangkan kata dengan artinya.', ['der Termin' => 'janji temu', 'die Woche' => 'pekan', 'das Geschenk' => 'hadiah', 'die Einladung' => 'undangan']],
        ['mc', 'Penutup surel mana yang cocok untuk atasan?', ['Mit freundlichen Grüßen', 'Tschüss!', 'Gute Besserung!', 'Bis dann, du!'], 'Ini penutup resmi.'],
        ['mc', 'Bagaimana membaca "am 7. Juli"?', ['am siebten Juli', 'am sieben Juli', 'am siebzehn Juli', 'am siebzigsten Juli'], '7. punya bentuk khusus: siebten.'],
        ['tf', '"Gute Besserung" diucapkan kepada orang yang sakit.', true, 'Artinya semoga lekas sembuh.'],
        ['mc', 'Baca: "Lieber Tim, ich bin krank und kann heute nicht kommen. Lena" Mengapa Lena tidak datang?', ['Karena sakit', 'Karena bekerja', 'Karena berlibur', 'Karena berulang tahun'], 'krank berarti sakit.'],
        ['fill', 'Lengkapi: Ich bringe einen Kuchen ___. (mitbringen)', ['mit'], 'mitbringen terbelah: bringe … mit.'],
    ],
];
