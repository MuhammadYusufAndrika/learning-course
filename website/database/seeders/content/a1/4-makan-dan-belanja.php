<?php

return [
    'title' => 'Makan dan belanja',
    'description' => 'Memesan makanan, berbelanja, dan menanyakan harga.',
    'objectives' => ['Memakai Akkusativ', 'Memesan di restoran', 'Menanyakan harga'],
    'lessons' => [
        [
            'title' => 'Makanan dan minuman',
            'description' => 'Mengatakan apa yang Anda makan, minum, dan butuhkan.',
            'objectives' => ['Menyebut makanan dan minuman', 'Memakai einen pada objek maskulin'],
            'minutes' => 20,
            'kind' => 'grammar',
            'contents' => [
                ['words', 'Makanan dan minuman', 'Makanan', <<<'T'
                    n | das Brot | Brote | roti | bread | Ich esse Brot mit Käse. | Saya makan roti dengan keju.
                    n | der Käse | | keju | cheese | Der Käse ist aus Holland. | Kejunya dari Belanda.
                    n | das Ei | Eier | telur | egg | Ich esse ein Ei. | Saya makan sebutir telur.
                    n | der Apfel | Äpfel | apel | apple | Der Apfel ist rot. | Apelnya merah.
                    n | das Gemüse | | sayur | vegetables | Wir essen viel Gemüse. | Kami makan banyak sayur.
                    n | das Fleisch | | daging | meat | Sie isst kein Fleisch. | Dia tidak makan daging.
                    n | der Reis | | nasi, beras | rice | Mein Vater kocht Reis. | Ayah saya memasak nasi.
                    n | das Wasser | | air | water | Ein Wasser, bitte. | Air putih satu.
                    n | der Kaffee | | kopi | coffee | Ich trinke einen Kaffee. | Saya minum kopi.
                    n | der Tee | | teh | tea | Der Tee ist heiß. | Tehnya panas.
                    n | die Milch | | susu | milk | Die Milch ist kalt. | Susunya dingin.
                    v | essen | | makan | to eat | Was isst du gern? | Kamu suka makan apa?
                    v | trinken | | minum | to drink | Er trinkt Wasser. | Dia minum air.
                    v | brauchen | | membutuhkan | to need | Wir brauchen Eier. | Kita butuh telur.
                    T],
                ['grammar', 'akkusativ'],
                ['dialogue', 'Daftar belanja', <<<'T'
                    Lena | Was brauchen wir noch? | Kita masih butuh apa?
                    Budi | Wir brauchen einen Käse, eine Milch und ein Brot. | Kita butuh keju, susu, dan roti.
                    Lena | Haben wir noch Eier? | Kita masih punya telur?
                    Budi | Nein, wir haben keine Eier. | Tidak, kita tidak punya telur.
                    T],
            ],
            'exercises' => [
                ['Latihan Akkusativ', 'grammar_quiz', [
                    ['fill', 'Lengkapi: Ich trinke ___ Kaffee. (ein)', ['einen'], 'der Kaffee sebagai objek → einen Kaffee'],
                    ['fill', 'Lengkapi: Er isst ___ Ei. (ein)', ['ein'], 'das Ei tidak berubah: ein Ei'],
                    ['mc', 'Wir brauchen ___ Tisch.', ['einen', 'ein', 'eine', 'einer'], 'der Tisch → einen Tisch'],
                    ['mc', 'Ich kaufe ___ Lampe.', ['eine', 'einen', 'ein', 'einer'], 'die Lampe tidak berubah: eine Lampe'],
                    ['fill', 'Lengkapi: Ich habe ___ Bruder. (kein)', ['keinen'], 'kein berubah seperti ein: keinen Bruder'],
                    ['mc', 'Paul ___ gern Reis.', ['isst', 'esst', 'esse', 'essen'], 'essen: du isst, er isst'],
                    ['match', 'Pasangkan makanan dengan artinya.', ['das Brot' => 'roti', 'das Fleisch' => 'daging', 'das Gemüse' => 'sayur', 'der Käse' => 'keju']],
                ]],
            ],
        ],
        [
            'title' => 'Di restoran',
            'description' => 'Memesan dengan sopan dan membayar.',
            'objectives' => ['Memesan dengan ich möchte', 'Meminta tagihan'],
            'minutes' => 15,
            'kind' => 'dialogue',
            'contents' => [
                ['dialogue', 'Memesan makanan', <<<'T'
                    Kellner | Guten Tag! Was möchten Sie trinken? | Selamat siang! Anda ingin minum apa?
                    Ani | Ich möchte einen Apfelsaft, bitte. | Saya mau jus apel.
                    Kellner | Und was möchten Sie essen? | Makannya apa?
                    Ani | Ich nehme die Suppe und einen Salat. | Saya pesan sup dan salad.
                    Kellner | Gern. | Baik.
                    T],
                ['dialogue', 'Membayar', <<<'T'
                    Ani | Entschuldigung, ich möchte bitte zahlen. | Permisi, saya mau bayar.
                    Kellner | Zusammen oder getrennt? | Digabung atau terpisah?
                    Ani | Zusammen, bitte. | Digabung saja.
                    Kellner | Das macht achtzehn Euro fünfzig. | Semuanya delapan belas euro lima puluh.
                    Ani | Zwanzig, bitte. Stimmt so. | Dua puluh. Kembaliannya untuk Anda.
                    T],
                ['text', 'möchten: ingin', <<<'T'
                    **Ich möchte** terdengar lebih sopan daripada *ich will*. Kata kerja kedua berada di akhir kalimat dalam bentuk dasar.

                    | Tunggal | Jamak |
                    | ich möchte | wir möchten |
                    | du möchtest | ihr möchtet |
                    | er/sie/es möchte | sie/Sie möchten |

                    - Ich **möchte** einen Tee.
                    - Ich **möchte** bitte **zahlen**.

                    > Di Jerman tamu biasanya memberi tip sekitar 5 sampai 10 persen. **Stimmt so** berarti kembaliannya boleh disimpan.
                    T],
                ['words', 'Restoran', 'Makanan', <<<'T'
                    n | das Restaurant | Restaurants | restoran | restaurant | Das Restaurant ist voll. | Restorannya penuh.
                    n | der Kellner | Kellner | pelayan laki-laki | waiter | Der Kellner kommt. | Pelayannya datang.
                    n | die Speisekarte | Speisekarten | daftar menu | menu | Die Speisekarte, bitte. | Minta daftar menunya.
                    n | die Rechnung | Rechnungen | tagihan | bill | Die Rechnung, bitte! | Minta tagihannya!
                    n | die Suppe | Suppen | sup | soup | Die Suppe ist heiß. | Supnya panas.
                    n | der Salat | Salate | salad | salad | Ich nehme einen Salat. | Saya pesan salad.
                    n | der Saft | Säfte | jus | juice | Der Saft ist kalt. | Jusnya dingin.
                    v | nehmen | | mengambil; memesan | to take | Ich nehme die Suppe. | Saya pesan sup.
                    v | bestellen | | memesan | to order | Wir bestellen zwei Tee. | Kami memesan dua teh.
                    v | zahlen | | membayar | to pay | Ich möchte zahlen. | Saya mau bayar.
                    adj | getrennt | | terpisah | separate | Wir zahlen getrennt. | Kami bayar terpisah.
                    T],
            ],
            'exercises' => [
                ['Latihan di restoran', 'vocabulary_quiz', [
                    ['mc', 'Anda ingin membayar. Apa yang Anda katakan?', ['Ich möchte bitte zahlen.', 'Ich möchte bitte bestellen.', 'Ich habe Hunger.', 'Die Speisekarte, bitte.'], 'zahlen berarti membayar.'],
                    ['mc', 'Pelayan bertanya "Zusammen oder getrennt?" Apa maksudnya?', ['Tagihan digabung atau dipisah', 'Makan di sini atau dibungkus', 'Duduk di dalam atau di luar', 'Minuman panas atau dingin'], 'getrennt berarti terpisah.'],
                    ['fill', 'Lengkapi: Ich möchte ___ Saft, bitte. (ein)', ['einen'], 'der Saft → einen Saft'],
                    ['fill', 'Lengkapi: Was ___ Sie trinken? (möchten)', ['möchten'], 'Sie möchten'],
                    ['order', 'Susun menjadi kalimat. Mulailah dengan "Ich".', ['Ich möchte einen Kaffee bestellen'], 'Kata kerja kedua berada di akhir.'],
                    ['match', 'Pasangkan kata dengan artinya.', ['die Rechnung' => 'tagihan', 'die Speisekarte' => 'daftar menu', 'die Suppe' => 'sup', 'der Kellner' => 'pelayan']],
                ]],
            ],
        ],
        [
            'title' => 'Berbelanja',
            'description' => 'Menanyakan harga dan jumlah.',
            'objectives' => ['Menanyakan harga', 'Menyebut harga dan jumlah'],
            'minutes' => 15,
            'kind' => 'mixed',
            'contents' => [
                ['dialogue', 'Di pasar', <<<'T'
                    Verkäuferin | Guten Tag, was darf es sein? | Selamat siang, mau beli apa?
                    Budi | Ich hätte gern ein Kilo Äpfel. Was kosten die Äpfel? | Saya mau satu kilo apel. Berapa harga apelnya?
                    Verkäuferin | Das Kilo kostet zwei Euro neunzig. Sonst noch etwas? | Sekilonya dua euro sembilan puluh. Ada lagi?
                    Budi | Ja, noch zehn Eier. Das ist alles. | Ya, telur sepuluh butir. Itu saja.
                    Verkäuferin | Das macht zusammen sechs Euro vierzig. | Semuanya enam euro empat puluh.
                    T],
                ['text', 'Menyebut harga', <<<'T'
                    | Tulisan | Dibaca |
                    | 0,80 € | achtzig Cent |
                    | 2,90 € | zwei Euro neunzig |
                    | 15,00 € | fünfzehn Euro |

                    - Satu benda: Was **kostet** das Brot?
                    - Beberapa benda: Was **kosten** die Äpfel?

                    > Bahasa Jerman memakai koma untuk desimal: 2,90 €.
                    T],
                ['words', 'Belanja', 'Belanja', <<<'T'
                    v | kaufen | | membeli | to buy | Ich kaufe einen Rucksack. | Saya membeli ransel.
                    v | kosten | | berharga | to cost | Was kostet das? | Berapa harganya?
                    n | der Supermarkt | Supermärkte | supermarket | supermarket | Der Supermarkt ist offen. | Supermarketnya buka.
                    n | der Markt | Märkte | pasar | market | Am Samstag ist Markt. | Hari Sabtu ada pasar.
                    n | das Geld | | uang | money | Ich habe kein Geld. | Saya tidak punya uang.
                    n | der Preis | Preise | harga | price | Der Preis ist gut. | Harganya bagus.
                    n | das Kilo | | kilo | kilo | Ein Kilo Reis, bitte. | Beras satu kilo.
                    n | die Flasche | Flaschen | botol | bottle | Ich kaufe eine Flasche Wasser. | Saya membeli sebotol air.
                    adj | teuer | | mahal | expensive | Das Handy ist teuer. | Ponsel itu mahal.
                    adj | billig | | murah | cheap | Der Rucksack ist billig. | Ranselnya murah.
                    o | wie viel | | berapa banyak | how much | Wie viel kostet das? | Berapa harganya?
                    adj | geöffnet | | buka | open | Der Markt ist bis zwei geöffnet. | Pasarnya buka sampai jam dua.
                    T],
            ],
            'exercises' => [
                ['Latihan belanja', 'vocabulary_quiz', [
                    ['mc', 'Was ___ die Äpfel?', ['kosten', 'kostet', 'koste', 'kostest'], 'die Äpfel berbentuk jamak, jadi kosten.'],
                    ['mc', 'Bagaimana membaca 3,50 €?', ['drei Euro fünfzig', 'fünfzig drei Euro', 'dreißig Euro fünf', 'drei fünfzig Cent'], 'Euro dulu, lalu sen.'],
                    ['fill', 'Lengkapi: Eine ___ Wasser, bitte. (botol)', ['Flasche'], 'die Flasche'],
                    ['match', 'Pasangkan kata dengan artinya.', ['teuer' => 'mahal', 'billig' => 'murah', 'das Geld' => 'uang', 'der Preis' => 'harga']],
                    ['mc', 'Penjual bertanya "Sonst noch etwas?" Anda sudah selesai. Apa jawabannya?', ['Nein, das ist alles.', 'Ja, ein Kilo Äpfel.', 'Es ist halb zwei.', 'Ich heiße Budi.'], 'Das ist alles berarti "Itu saja".'],
                    ['tf', 'Di Jerman 2,90 € dibaca "zwei Euro neunzig".', true, 'Kata Cent tidak perlu disebut.'],
                    ['translate', 'Terjemahkan ke bahasa Jerman: Berapa harga roti itu?', ['Was kostet das Brot?', 'Wie viel kostet das Brot?']],
                ]],
            ],
        ],
        [
            'title' => 'nicht atau kein?',
            'description' => 'Dua cara menyangkal dalam bahasa Jerman.',
            'objectives' => ['Memilih nicht atau kein', 'Menempatkan nicht'],
            'minutes' => 15,
            'kind' => 'grammar',
            'contents' => [
                ['grammar', 'negasi'],
                ['dialogue', 'Tidak lapar', <<<'T'
                    Tim | Möchtest du ein Stück Kuchen? | Kamu mau sepotong kue?
                    Ani | Nein danke, ich habe keinen Hunger. | Tidak, terima kasih, aku tidak lapar.
                    Tim | Trinkst du einen Kaffee? | Mau minum kopi?
                    Ani | Ich trinke nicht gern Kaffee. Hast du Tee? | Aku tidak suka kopi. Ada teh?
                    T],
                ['words', 'Kosakata', 'Makanan', <<<'T'
                    n | der Hunger | | rasa lapar | hunger | Ich habe Hunger. | Saya lapar.
                    n | der Durst | | rasa haus | thirst | Hast du Durst? | Kamu haus?
                    n | der Kuchen | Kuchen | kue | cake | Der Kuchen schmeckt gut. | Kuenya enak.
                    n | das Stück | Stücke | potong, buah | piece | Ein Stück Kuchen, bitte. | Minta sepotong kue.
                    v | schmecken | | terasa (enak) | to taste | Die Suppe schmeckt gut. | Supnya enak.
                    adj | lecker | | lezat | delicious | Das Brot ist lecker. | Rotinya lezat.
                    adj | süß | | manis | sweet | Der Tee ist süß. | Tehnya manis.
                    adj | kalt | | dingin | cold | Das Wasser ist kalt. | Airnya dingin.
                    adj | heiß | | panas | hot | Der Kaffee ist heiß. | Kopinya panas.
                    adv | nicht | | tidak, bukan | not | Ich komme nicht. | Saya tidak datang.
                    T],
            ],
            'exercises' => [
                ['Latihan nicht dan kein', 'multiple_choice', [
                    ['mc', 'Ich habe ___ Zeit.', ['keine', 'nicht', 'kein', 'keinen'], 'die Zeit adalah kata benda tanpa artikel, jadi keine.'],
                    ['mc', 'Der Kaffee ist ___ heiß.', ['nicht', 'kein', 'keine', 'nein'], 'heiß adalah kata sifat, jadi nicht.'],
                    ['mc', 'Ani isst ___ Fleisch.', ['kein', 'nicht', 'keinen', 'keine'], 'das Fleisch → kein Fleisch'],
                    ['mc', 'Wir kommen heute ___.', ['nicht', 'kein', 'keine', 'nein'], 'Yang disangkal adalah kata kerjanya.'],
                    ['mc', 'Das ist ___ mein Buch.', ['nicht', 'kein', 'keine', 'nein'], 'Kata benda yang sudah memakai mein disangkal dengan nicht.'],
                    ['mc', 'Ich habe ___ Hunger.', ['keinen', 'kein', 'nicht', 'keine'], 'der Hunger sebagai objek → keinen Hunger'],
                ]],
            ],
        ],
    ],
    'test' => [
        ['fill', 'Lengkapi: Ich möchte ___ Apfel. (ein)', ['einen'], 'der Apfel → einen Apfel'],
        ['mc', 'Sie kauft ___ Brot.', ['ein', 'einen', 'eine', 'einer'], 'das Brot tidak berubah.'],
        ['mc', 'Wir haben ___ Milch.', ['keine', 'kein', 'keinen', 'nicht'], 'die Milch → keine Milch'],
        ['mc', 'Das Brot ist ___ teuer.', ['nicht', 'kein', 'keine', 'nein'], 'Kata sifat disangkal dengan nicht.'],
        ['fill', 'Lengkapi: Was ___ das Kilo Äpfel? (kosten)', ['kostet'], 'das Kilo berbentuk tunggal.'],
        ['fill', 'Lengkapi: Du ___ gern Suppe. (essen)', ['isst'], 'du isst'],
        ['order', 'Susun menjadi kalimat. Mulailah dengan "Ich".', ['Ich möchte bitte zahlen', 'Ich möchte zahlen bitte'], 'Kata kerja kedua berada di akhir.'],
        ['match', 'Pasangkan makanan dengan artinya.', ['der Reis' => 'nasi', 'das Ei' => 'telur', 'der Kuchen' => 'kue', 'der Saft' => 'jus']],
        ['mc', 'Bagaimana memesan dengan sopan?', ['Ich möchte einen Tee, bitte.', 'Ich habe einen Tee.', 'Der Tee kostet.', 'Du bist Tee.'], 'Ich möchte adalah cara sopan.'],
        ['tf', '"Stimmt so" berarti pelayan boleh menyimpan kembaliannya.', true, 'Ini cara biasa memberi tip.'],
        ['mc', 'Ich brauche ___ Rucksack.', ['den', 'der', 'das', 'dem'], 'der Rucksack sebagai objek → den Rucksack'],
        ['match', 'Pasangkan kata dengan lawannya.', ['teuer' => 'billig', 'heiß' => 'kalt', 'groß' => 'klein']],
    ],
];
