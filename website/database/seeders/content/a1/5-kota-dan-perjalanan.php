<?php

return [
    'title' => 'Kota dan perjalanan',
    'description' => 'Menanyakan jalan, naik kendaraan umum, dan menyebut kemampuan.',
    'objectives' => ['Menanyakan jalan', 'Memakai mit dengan Dativ', 'Memakai kata kerja modal'],
    'lessons' => [
        [
            'title' => 'Di kota',
            'description' => 'Menyebut tempat-tempat di kota.',
            'objectives' => ['Menyebut tempat umum', 'Memakai es gibt'],
            'minutes' => 15,
            'kind' => 'vocabulary',
            'contents' => [
                ['words', 'Tempat di kota', 'Kota', <<<'T'
                    n | der Bahnhof | Bahnhöfe | stasiun | railway station | Der Bahnhof ist groß. | Stasiunnya besar.
                    n | die Apotheke | Apotheken | apotek | pharmacy | Wo ist die Apotheke? | Apoteknya di mana?
                    n | die Bank | Banken | bank | bank | Die Bank ist geschlossen. | Banknya tutup.
                    n | die Post | | kantor pos | post office | Die Post ist hier. | Kantor posnya di sini.
                    n | das Krankenhaus | Krankenhäuser | rumah sakit | hospital | Das Krankenhaus ist neu. | Rumah sakitnya baru.
                    n | die Schule | Schulen | sekolah | school | Die Kinder gehen zur Schule. | Anak-anak pergi ke sekolah.
                    n | der Park | Parks | taman | park | Der Park ist schön. | Tamannya indah.
                    n | die Straße | Straßen | jalan | street | Die Straße ist lang. | Jalannya panjang.
                    n | der Platz | Plätze | alun-alun; tempat | square; place | Der Platz ist klein. | Alun-alunnya kecil.
                    n | die Bäckerei | Bäckereien | toko roti | bakery | Die Bäckerei öffnet um sechs. | Toko rotinya buka jam enam.
                    adv | dort | | di sana | there | Dort ist der Park. | Tamannya di sana.
                    adj | geschlossen | | tutup | closed | Heute ist geschlossen. | Hari ini tutup.
                    T],
                ['text', 'es gibt: ada', <<<'T'
                    **Es gibt** berarti "ada". Benda setelahnya memakai Akkusativ, dan bentuknya sama untuk satu atau banyak benda.

                    - Hier **gibt es** einen Park. (Di sini ada taman.)
                    - In Köln **gibt es** viele Cafés. (Di Köln ada banyak kafe.)
                    - **Gibt es** hier eine Apotheke? (Apakah ada apotek di sini?)
                    T],
                ['dialogue', 'Mencari bank', <<<'T'
                    Ani | Entschuldigung, gibt es hier eine Bank? | Permisi, di sini ada bank?
                    Mann | Ja, dort am Bahnhof gibt es eine Bank. | Ya, di sana dekat stasiun ada bank.
                    Ani | Ist sie jetzt geöffnet? | Sekarang buka?
                    Mann | Nein, heute ist Sonntag. Sie ist geschlossen. | Tidak, hari ini Minggu. Banknya tutup.
                    T],
            ],
            'exercises' => [
                ['Latihan tempat di kota', 'vocabulary_quiz', [
                    ['match', 'Pasangkan tempat dengan artinya.', ['der Bahnhof' => 'stasiun', 'die Bäckerei' => 'toko roti', 'das Krankenhaus' => 'rumah sakit', 'die Post' => 'kantor pos', 'die Schule' => 'sekolah']],
                    ['mc', 'Anda ingin membeli obat. Ke mana Anda pergi?', ['zur Apotheke', 'zur Bank', 'zur Post', 'zur Schule'], 'Apotheke berarti apotek.'],
                    ['fill', 'Lengkapi: Hier ___ es einen Park.', ['gibt'], 'es gibt selalu berbentuk sama.'],
                    ['fill', 'Lengkapi: Es gibt hier ___ Supermarkt. (ein)', ['einen'], 'Setelah es gibt pakai Akkusativ: der → einen.'],
                    ['mc', 'Lawan kata "geöffnet" adalah …', ['geschlossen', 'getrennt', 'groß', 'dort'], 'geöffnet berarti buka, geschlossen berarti tutup.'],
                    ['order', 'Susun menjadi pertanyaan ya atau tidak.', ['Gibt es hier eine Apotheke'], 'Kata kerja berada paling depan.'],
                ]],
            ],
        ],
        [
            'title' => 'Menanyakan jalan',
            'description' => 'Bertanya arah dan memahami petunjuk.',
            'objectives' => ['Menanyakan jalan', 'Memahami perintah sopan'],
            'minutes' => 20,
            'kind' => 'dialogue',
            'contents' => [
                ['dialogue', 'Ke stasiun', <<<'T'
                    Budi | Entschuldigung, wie komme ich zum Bahnhof? | Permisi, bagaimana cara ke stasiun?
                    Frau | Gehen Sie geradeaus bis zur Ampel. Dann gehen Sie links. | Jalan lurus sampai lampu lalu lintas. Lalu belok kiri.
                    Budi | Ist es weit? | Jauh?
                    Frau | Nein, nur fünf Minuten zu Fuß. | Tidak, hanya lima menit jalan kaki.
                    Budi | Vielen Dank! | Terima kasih banyak!
                    T],
                ['grammar', 'imperativ'],
                ['text', 'zum atau zur?', <<<'T'
                    Untuk tujuan, pakai **zu**. Kata ini menyatu dengan artikelnya.

                    | Artikel | Bentuk | Contoh |
                    | der, das | **zum** | zum Bahnhof, zum Krankenhaus |
                    | die | **zur** | zur Apotheke |
                    T],
                ['words', 'Arah', 'Kota', <<<'T'
                    adv | links | | kiri | left | Gehen Sie links! | Belok kiri!
                    adv | rechts | | kanan | right | Die Bank ist rechts. | Banknya di sebelah kanan.
                    adv | geradeaus | | lurus | straight ahead | Gehen Sie geradeaus! | Jalan lurus!
                    adj | weit | | jauh | far | Der Park ist nicht weit. | Tamannya tidak jauh.
                    n | die Ampel | Ampeln | lampu lalu lintas | traffic light | Die Ampel ist rot. | Lampunya merah.
                    v | gehen | | berjalan, pergi | to go; to walk | Wir gehen zum Park. | Kami pergi ke taman.
                    v | suchen | | mencari | to look for | Ich suche die Post. | Saya mencari kantor pos.
                    v | finden | | menemukan; berpendapat | to find | Ich finde den Weg nicht. | Saya tidak menemukan jalannya.
                    n | der Weg | Wege | jalan, arah | way | Der Weg ist lang. | Jalannya panjang.
                    ph | zu Fuß | | jalan kaki | on foot | Ich gehe zu Fuß. | Saya jalan kaki.
                    ph | Vielen Dank | | terima kasih banyak | many thanks | Vielen Dank, Frau Klein! | Terima kasih banyak, Bu Klein!
                    T],
            ],
            'exercises' => [
                ['Latihan arah', 'grammar_quiz', [
                    ['mc', 'Entschuldigung, wie komme ich ___ Bahnhof?', ['zum', 'zur', 'zu', 'nach'], 'der Bahnhof → zum Bahnhof'],
                    ['mc', 'Wie komme ich ___ Apotheke?', ['zur', 'zum', 'in', 'nach'], 'die Apotheke → zur Apotheke'],
                    ['fill', 'Lengkapi perintah sopan: ___ Sie geradeaus! (gehen)', ['Gehen'], 'Bentuk sopan: kata kerja bentuk dasar + Sie.'],
                    ['match', 'Pasangkan arah dengan artinya.', ['links' => 'kiri', 'rechts' => 'kanan', 'geradeaus' => 'lurus', 'weit' => 'jauh']],
                    ['mc', 'Baca: "Gehen Sie geradeaus und dann rechts." Ke mana Anda berjalan?', ['Lurus, lalu ke kanan', 'Lurus, lalu ke kiri', 'Ke kanan, lalu lurus', 'Ke kiri, lalu ke kanan'], 'geradeaus = lurus, rechts = kanan'],
                    ['mc', 'Bagaimana Anda meminta teman datang?', ['Komm bitte!', 'Kommen bitte!', 'Kommst bitte!', 'Kommt Sie bitte!'], 'Bentuk du: kommst tanpa -st.'],
                ]],
            ],
        ],
        [
            'title' => 'Bus, kereta, dan sepeda',
            'description' => 'Bercerita dengan apa Anda bepergian dan membeli tiket.',
            'objectives' => ['Menyebut kendaraan', 'Memakai Dativ setelah mit'],
            'minutes' => 20,
            'kind' => 'grammar',
            'contents' => [
                ['words', 'Transportasi', 'Transportasi', <<<'T'
                    n | der Bus | Busse | bus | bus | Der Bus kommt um acht. | Busnya datang jam delapan.
                    n | der Zug | Züge | kereta | train | Der Zug fährt nach Berlin. | Keretanya ke Berlin.
                    n | die U-Bahn | U-Bahnen | kereta bawah tanah | underground | Die U-Bahn ist schnell. | Kereta bawah tanah cepat.
                    n | das Fahrrad | Fahrräder | sepeda | bicycle | Mein Fahrrad ist alt. | Sepeda saya tua.
                    n | das Auto | Autos | mobil | car | Wir haben kein Auto. | Kami tidak punya mobil.
                    n | das Flugzeug | Flugzeuge | pesawat | aeroplane | Das Flugzeug ist groß. | Pesawatnya besar.
                    n | die Fahrkarte | Fahrkarten | tiket | ticket | Ich brauche eine Fahrkarte. | Saya butuh tiket.
                    n | die Haltestelle | Haltestellen | halte | stop | Wo ist die Haltestelle? | Haltenya di mana?
                    adj | schnell | | cepat | fast | Der Zug ist schnell. | Keretanya cepat.
                    adj | pünktlich | | tepat waktu | punctual | Der Bus ist pünktlich. | Busnya tepat waktu.
                    prep | mit | | dengan | with; by | Ich fahre mit dem Bus. | Saya naik bus.
                    prep | nach | | ke (kota, negara) | to | Wir fahren nach Hamburg. | Kami pergi ke Hamburg.
                    T],
                ['grammar', 'dativ-mit'],
                ['dialogue', 'Membeli tiket', <<<'T'
                    Ani | Eine Fahrkarte nach Hamburg, bitte. | Tiket ke Hamburg satu.
                    Mann | Einfach oder hin und zurück? | Sekali jalan atau pulang pergi?
                    Ani | Hin und zurück. Wann fährt der Zug? | Pulang pergi. Keretanya berangkat jam berapa?
                    Mann | Um zehn Uhr zwölf von Gleis drei. | Pukul 10.12 dari jalur tiga.
                    T],
            ],
            'exercises' => [
                ['Latihan mit dan Dativ', 'grammar_quiz', [
                    ['fill', 'Lengkapi: Ich fahre mit ___ Bus. (der)', ['dem'], 'der menjadi dem pada Dativ.'],
                    ['fill', 'Lengkapi: Wir fahren mit ___ U-Bahn. (die)', ['der'], 'die menjadi der pada Dativ.'],
                    ['mc', 'Er fährt mit ___ Fahrrad.', ['dem', 'der', 'das', 'den'], 'das menjadi dem pada Dativ.'],
                    ['mc', 'Der Zug fährt ___ Berlin.', ['nach', 'zum', 'mit', 'an'], 'Untuk kota dan negara tanpa artikel pakai nach.'],
                    ['match', 'Pasangkan kata dengan artinya.', ['die Fahrkarte' => 'tiket', 'die Haltestelle' => 'halte', 'der Zug' => 'kereta', 'das Flugzeug' => 'pesawat']],
                    ['order', 'Susun menjadi kalimat. Mulailah dengan "Ich".', ['Ich fahre mit dem Auto nach Köln', 'Ich fahre nach Köln mit dem Auto'], 'Biasanya cara bepergian disebut sebelum tujuan.'],
                    ['tf', '"Hin und zurück" berarti tiket sekali jalan.', false, 'Artinya pulang pergi. Sekali jalan adalah einfach.'],
                ]],
            ],
        ],
        [
            'title' => 'Bisa, mau, harus',
            'description' => 'Kata kerja modal können, wollen, müssen, dan dürfen.',
            'objectives' => ['Menyatakan kemampuan, keinginan, dan keharusan', 'Menempatkan dua kata kerja'],
            'minutes' => 20,
            'kind' => 'grammar',
            'contents' => [
                ['grammar', 'modalverben'],
                ['dialogue', 'Rencana akhir pekan', <<<'T'
                    Lena | Kannst du am Samstag kommen? | Kamu bisa datang hari Sabtu?
                    Tim | Nein, ich muss leider arbeiten. | Tidak, sayangnya aku harus bekerja.
                    Lena | Und am Sonntag? Wir wollen schwimmen gehen. | Kalau Minggu? Kami mau berenang.
                    Tim | Super, da kann ich! | Bagus, hari itu aku bisa!
                    T],
                ['words', 'Kosakata', 'Kegiatan', <<<'T'
                    v | können | | bisa | can | Ich kann schwimmen. | Saya bisa berenang.
                    v | müssen | | harus | must | Wir müssen lernen. | Kami harus belajar.
                    v | wollen | | mau | to want | Er will Arzt werden. | Dia mau menjadi dokter.
                    v | dürfen | | boleh | may | Darf ich hier sitzen? | Boleh saya duduk di sini?
                    v | helfen | | membantu | to help | Können Sie mir helfen? | Bisakah Anda membantu saya?
                    v | bezahlen | | membayar (sesuatu) | to pay for | Ich muss die Rechnung bezahlen. | Saya harus membayar tagihannya.
                    v | parken | | parkir | to park | Hier darf man nicht parken. | Di sini tidak boleh parkir.
                    v | rauchen | | merokok | to smoke | Man darf hier nicht rauchen. | Di sini tidak boleh merokok.
                    adv | leider | | sayangnya | unfortunately | Ich kann leider nicht kommen. | Sayangnya saya tidak bisa datang.
                    pron | man | | orang (umum) | one; you | Hier kann man gut essen. | Di sini orang bisa makan enak.
                    T],
            ],
            'exercises' => [
                ['Latihan kata kerja modal', 'grammar_quiz', [
                    ['fill', 'Lengkapi: Ich ___ gut schwimmen. (können)', ['kann'], 'ich kann, tanpa akhiran.'],
                    ['fill', 'Lengkapi: Er ___ heute arbeiten. (müssen)', ['muss'], 'er muss, tanpa akhiran.'],
                    ['mc', 'Hier ist Rauchen verboten. Man ___ hier nicht rauchen.', ['darf', 'muss', 'will', 'kannst'], 'nicht dürfen berarti tidak boleh.'],
                    ['mc', 'Kalimat mana yang benar?', ['Ich will Deutsch lernen.', 'Ich will lernen Deutsch.', 'Ich will Deutsch lerne.', 'Ich Deutsch lernen will.'], 'Kata kerja kedua berada di akhir dalam bentuk dasar.'],
                    ['order', 'Susun menjadi pertanyaan ya atau tidak.', ['Können Sie mir bitte helfen', 'Können Sie bitte mir helfen'], 'Kata kerja modal di depan, helfen di akhir.'],
                    ['match', 'Pasangkan kata kerja dengan artinya.', ['können' => 'bisa', 'müssen' => 'harus', 'wollen' => 'mau', 'dürfen' => 'boleh']],
                    ['translate', 'Terjemahkan ke bahasa Jerman: Saya harus belajar.', ['Ich muss lernen.']],
                ]],
            ],
        ],
    ],
    'test' => [
        ['mc', 'Wir fahren mit ___ Zug.', ['dem', 'der', 'den', 'das'], 'der Zug → mit dem Zug'],
        ['mc', 'Lena geht ___ Post.', ['zur', 'zum', 'nach', 'mit'], 'die Post → zur Post'],
        ['fill', 'Lengkapi: Es gibt hier ___ Bank. (ein)', ['eine'], 'die Bank → eine Bank'],
        ['fill', 'Lengkapi: Ich ___ morgen nicht kommen. (können)', ['kann'], 'ich kann'],
        ['mc', 'Bagaimana perintah sopan yang benar?', ['Fahren Sie langsam!', 'Sie fahren langsam!', 'Fährst langsam!', 'Fahren langsam Sie!'], 'Kata kerja di depan, lalu Sie.'],
        ['order', 'Susun menjadi kalimat. Mulailah dengan "Wir".', ['Wir müssen heute einkaufen'], 'einkaufen berada di akhir dan tidak terpisah setelah kata kerja modal.'],
        ['match', 'Pasangkan kata dengan artinya.', ['pünktlich' => 'tepat waktu', 'geschlossen' => 'tutup', 'leider' => 'sayangnya', 'schnell' => 'cepat']],
        ['tf', '"Rechts" berarti kiri.', false, 'rechts berarti kanan, links berarti kiri.'],
        ['mc', '___ ich hier sitzen? – Ja, bitte.', ['Darf', 'Habe', 'Bin', 'Gibt'], 'dürfen dipakai untuk meminta izin.'],
        ['mc', 'Der Bus fährt ___ Hamburg.', ['nach', 'zur', 'an', 'aus dem'], 'Kota memakai nach.'],
        ['fill', 'Lengkapi: Ich gehe ___ Fuß.', ['zu'], 'zu Fuß berarti jalan kaki.'],
        ['mc', 'Apa arti "die Haltestelle"?', ['halte', 'stasiun kereta besar', 'tiket', 'lampu lalu lintas'], 'Haltestelle adalah tempat bus atau trem berhenti.'],
    ],
];
