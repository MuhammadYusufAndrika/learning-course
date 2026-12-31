<?php

return [
    'title' => 'Keluarga dan benda',
    'description' => 'Menyebut benda di sekitar dan memperkenalkan keluarga.',
    'objectives' => ['Memakai der, die, das', 'Memakai ein dan kein', 'Bercerita tentang keluarga'],
    'lessons' => [
        [
            'title' => 'der, die, das',
            'description' => 'Setiap kata benda Jerman punya gender. Belajarlah kata selalu bersama artikelnya.',
            'objectives' => ['Mengenal tiga gender kata benda', 'Menyebut benda di rumah'],
            'minutes' => 20,
            'kind' => 'grammar',
            'contents' => [
                ['grammar', 'artikel'],
                ['words', 'Benda di rumah', 'Rumah', <<<'T'
                    n | der Tisch | Tische | meja | table | Der Tisch ist groß. | Mejanya besar.
                    n | der Stuhl | Stühle | kursi | chair | Der Stuhl ist neu. | Kursinya baru.
                    n | die Lampe | Lampen | lampu | lamp | Die Lampe ist schön. | Lampunya bagus.
                    n | die Tür | Türen | pintu | door | Die Tür ist offen. | Pintunya terbuka.
                    n | das Haus | Häuser | rumah | house | Das Haus ist alt. | Rumahnya tua.
                    n | das Bett | Betten | tempat tidur | bed | Das Bett ist klein. | Tempat tidurnya kecil.
                    n | das Fenster | Fenster | jendela | window | Das Fenster ist groß. | Jendelanya besar.
                    n | die Wohnung | Wohnungen | apartemen | flat | Die Wohnung ist teuer. | Apartemennya mahal.
                    n | das Zimmer | Zimmer | kamar, ruangan | room | Das Zimmer ist hell. | Kamarnya terang.
                    n | der Schlüssel | Schlüssel | kunci | key | Wo ist der Schlüssel? | Kuncinya di mana?
                    adj | groß | | besar; tinggi | big; tall | Das Haus ist groß. | Rumahnya besar.
                    adj | klein | | kecil | small | Das Zimmer ist klein. | Kamarnya kecil.
                    adj | schön | | indah, bagus | beautiful | Die Wohnung ist schön. | Apartemennya bagus.
                    T],
            ],
            'exercises' => [
                ['Memilih artikel', 'multiple_choice', [
                    ['mc', '___ Tisch ist groß.', ['Der', 'Die', 'Das'], 'der Tisch'],
                    ['mc', '___ Lampe ist schön.', ['Die', 'Der', 'Das'], 'die Lampe. Banyak kata berakhiran -e adalah feminin.'],
                    ['mc', '___ Haus ist alt.', ['Das', 'Der', 'Die'], 'das Haus'],
                    ['mc', '___ Wohnung ist teuer.', ['Die', 'Das', 'Der'], 'Hampir semua kata berakhiran -ung adalah feminin.'],
                    ['mc', 'Wo ist ___ Schlüssel?', ['der', 'die', 'das'], 'der Schlüssel'],
                    ['mc', '___ Fenster ist offen.', ['Das', 'Die', 'Der'], 'das Fenster'],
                ]],
                ['Arti benda di rumah', 'matching', [
                    ['match', 'Pasangkan kata dengan artinya.', ['der Stuhl' => 'kursi', 'die Tür' => 'pintu', 'das Bett' => 'tempat tidur', 'das Fenster' => 'jendela', 'der Schlüssel' => 'kunci']],
                    ['match', 'Pasangkan kata sifat dengan lawannya.', ['groß' => 'klein', 'alt' => 'neu']],
                ]],
            ],
        ],
        [
            'title' => 'ein dan kein',
            'description' => 'Menyebut benda yang belum dikenal dan menyangkalnya.',
            'objectives' => ['Memakai ein dan eine', 'Menyangkal kata benda dengan kein'],
            'minutes' => 15,
            'kind' => 'grammar',
            'contents' => [
                ['dialogue', 'Apa itu?', <<<'T'
                    Budi | Was ist das? Ist das eine Tasche? | Apa itu? Apakah itu tas?
                    Lena | Nein, das ist keine Tasche. Das ist ein Rucksack. | Bukan, itu bukan tas tangan. Itu ransel.
                    Budi | Und das? Ist das ein Heft? | Kalau itu? Apakah itu buku tulis?
                    Lena | Ja, das ist ein Heft. Das Heft ist neu. | Ya, itu buku tulis. Buku tulisnya baru.
                    T],
                ['grammar', 'ein-kein'],
                ['words', 'Benda di kelas', 'Sekolah', <<<'T'
                    n | das Buch | Bücher | buku | book | Das ist ein Buch. | Itu sebuah buku.
                    n | das Heft | Hefte | buku tulis | exercise book | Das Heft ist neu. | Buku tulisnya baru.
                    n | der Stift | Stifte | alat tulis, pulpen | pen | Ist das ein Stift? | Apakah itu pulpen?
                    n | die Tasche | Taschen | tas | bag | Das ist eine Tasche. | Itu sebuah tas.
                    n | der Rucksack | Rucksäcke | ransel | backpack | Der Rucksack ist klein. | Ranselnya kecil.
                    n | das Handy | Handys | ponsel | mobile phone | Das Handy ist teuer. | Ponselnya mahal.
                    n | die Brille | Brillen | kacamata | glasses | Wo ist die Brille? | Kacamatanya di mana?
                    n | der Computer | Computer | komputer | computer | Der Computer ist alt. | Komputernya tua.
                    o | was | | apa | what | Was ist das? | Apa itu?
                    o | ja | | ya | yes | Ja, das ist ein Buch. | Ya, itu buku.
                    o | nein | | tidak, bukan | no | Nein, das ist kein Buch. | Bukan, itu bukan buku.
                    T],
            ],
            'exercises' => [
                ['Latihan ein dan kein', 'grammar_quiz', [
                    ['fill', 'Lengkapi: Das ist ___ Buch. (ein)', ['ein'], 'das Buch → ein Buch'],
                    ['fill', 'Lengkapi: Das ist ___ Tasche. (ein)', ['eine'], 'die Tasche → eine Tasche'],
                    ['fill', 'Lengkapi: Nein, das ist ___ Brille. (kein)', ['keine'], 'die Brille → keine Brille'],
                    ['mc', 'Ist das ein Stift? – Nein, das ist ___ Stift.', ['kein', 'keine', 'nicht', 'nein'], 'der Stift → kein Stift'],
                    ['mc', 'Das ist ein Handy. ___ Handy ist neu.', ['Das', 'Den', 'Die', 'Der'], 'Benda yang sudah disebut memakai artikel tertentu: das Handy.'],
                    ['order', 'Susun menjadi kalimat.', ['Das ist kein Computer'], 'kein berdiri tepat di depan kata benda.'],
                    ['translate', 'Terjemahkan ke bahasa Jerman: Itu sebuah buku.', ['Das ist ein Buch.']],
                ]],
            ],
        ],
        [
            'title' => 'Keluarga saya',
            'description' => 'Memperkenalkan anggota keluarga dengan mein dan dein.',
            'objectives' => ['Menyebut anggota keluarga', 'Memakai mein, dein, dan Ihr'],
            'minutes' => 20,
            'kind' => 'mixed',
            'contents' => [
                ['dialogue', 'Foto keluarga', <<<'T'
                    Tim | Wer ist das auf dem Foto? | Siapa yang di foto itu?
                    Ani | Das ist meine Mutter. Sie heißt Sri. | Itu ibuku. Namanya Sri.
                    Tim | Und das ist dein Vater? | Kalau itu ayahmu?
                    Ani | Nein, das ist mein Onkel. Mein Vater ist hier. | Bukan, itu pamanku. Ayahku di sini.
                    Tim | Hast du Geschwister? | Kamu punya saudara kandung?
                    Ani | Ja, ich habe einen Bruder und zwei Schwestern. | Ya, aku punya satu saudara laki-laki dan dua saudara perempuan.
                    T],
                ['grammar', 'possessiv'],
                ['words', 'Keluarga', 'Keluarga', <<<'T'
                    n | die Familie | Familien | keluarga | family | Meine Familie ist groß. | Keluarga saya besar.
                    n | die Mutter | Mütter | ibu | mother | Meine Mutter heißt Sri. | Ibu saya bernama Sri.
                    n | der Vater | Väter | ayah | father | Mein Vater ist Lehrer. | Ayah saya guru.
                    n | die Eltern | | orang tua (jamak) | parents | Meine Eltern wohnen in Bandung. | Orang tua saya tinggal di Bandung.
                    n | der Bruder | Brüder | saudara laki-laki | brother | Mein Bruder ist zwölf. | Saudara laki-laki saya berumur dua belas tahun.
                    n | die Schwester | Schwestern | saudara perempuan | sister | Meine Schwester arbeitet in Bonn. | Saudara perempuan saya bekerja di Bonn.
                    n | die Geschwister | | saudara kandung (jamak) | siblings | Hast du Geschwister? | Kamu punya saudara kandung?
                    n | das Kind | Kinder | anak | child | Das Kind ist fünf Jahre alt. | Anak itu berumur lima tahun.
                    n | der Sohn | Söhne | anak laki-laki | son | Mein Sohn heißt Paul. | Anak laki-laki saya bernama Paul.
                    n | die Tochter | Töchter | anak perempuan | daughter | Unsere Tochter lernt Deutsch. | Anak perempuan kami belajar bahasa Jerman.
                    n | der Onkel | Onkel | paman | uncle | Mein Onkel wohnt in Berlin. | Paman saya tinggal di Berlin.
                    n | die Großeltern | | kakek dan nenek (jamak) | grandparents | Meine Großeltern sind alt. | Kakek dan nenek saya sudah tua.
                    v | haben | | mempunyai | to have | Ich habe zwei Schwestern. | Saya punya dua saudara perempuan.
                    adj | verheiratet | | menikah | married | Mein Bruder ist verheiratet. | Saudara laki-laki saya sudah menikah.
                    T],
            ],
            'exercises' => [
                ['Latihan keluarga', 'grammar_quiz', [
                    ['mc', '___ Mutter heißt Sri.', ['Meine', 'Mein', 'Meiner', 'Ich'], 'die Mutter → meine Mutter'],
                    ['mc', 'Ist das ___ Bruder, Tim?', ['dein', 'deine', 'Ihr', 'du'], 'Kepada Tim kita memakai du, jadi dein. der Bruder → dein Bruder.'],
                    ['fill', 'Lengkapi: Ich ___ zwei Kinder. (haben)', ['habe'], 'ich habe'],
                    ['fill', 'Lengkapi: ___ du Geschwister? (haben)', ['Hast'], 'du hast'],
                    ['match', 'Pasangkan anggota keluarga dengan artinya.', ['der Sohn' => 'anak laki-laki', 'die Tochter' => 'anak perempuan', 'der Onkel' => 'paman', 'die Eltern' => 'orang tua']],
                    ['mc', 'Baca: "Lena ist 35 und verheiratet. Ihr Sohn heißt Paul." Mana yang benar?', ['Lena punya anak laki-laki.', 'Lena punya anak perempuan.', 'Lena belum menikah.', 'Paul berumur 35 tahun.'], 'Sohn berarti anak laki-laki.'],
                    ['translate', 'Terjemahkan ke bahasa Jerman: Ayah saya guru.', ['Mein Vater ist Lehrer.']],
                ]],
            ],
        ],
        [
            'title' => 'Satu buku, dua buku',
            'description' => 'Membentuk jamak dan menyebut warna.',
            'objectives' => ['Mengenal akhiran jamak', 'Menyebut warna benda'],
            'minutes' => 15,
            'kind' => 'grammar',
            'contents' => [
                ['grammar', 'plural'],
                ['words', 'Warna', 'Warna', <<<'T'
                    adj | rot | | merah | red | Die Tasche ist rot. | Tasnya merah.
                    adj | blau | | biru | blue | Das Auto ist blau. | Mobilnya biru.
                    adj | grün | | hijau | green | Die Bäume sind grün. | Pohon-pohonnya hijau.
                    adj | gelb | | kuning | yellow | Der Stift ist gelb. | Pulpennya kuning.
                    adj | schwarz | | hitam | black | Meine Schuhe sind schwarz. | Sepatu saya hitam.
                    adj | weiß | | putih | white | Das Hemd ist weiß. | Kemejanya putih.
                    adj | braun | | cokelat | brown | Der Hund ist braun. | Anjingnya cokelat.
                    T],
                ['words', 'Benda lain', 'Pakaian', <<<'T'
                    n | der Schuh | Schuhe | sepatu | shoe | Die Schuhe sind neu. | Sepatunya baru.
                    n | das Hemd | Hemden | kemeja | shirt | Das Hemd ist weiß. | Kemejanya putih.
                    n | die Hose | Hosen | celana | trousers | Die Hose ist blau. | Celananya biru.
                    n | das Kleid | Kleider | gaun | dress | Das Kleid ist rot. | Gaunnya merah.
                    n | die Jacke | Jacken | jaket | jacket | Meine Jacke ist warm. | Jaket saya hangat.
                    T],
            ],
            'exercises' => [
                ['Latihan jamak dan warna', 'grammar_quiz', [
                    ['fill', 'Tulis bentuk jamaknya: das Buch → die ___', ['Bücher'], 'Kata das bersuku satu sering mendapat -er dan umlaut.'],
                    ['fill', 'Tulis bentuk jamaknya: die Lampe → die ___', ['Lampen'], 'Kata berakhiran -e biasanya mendapat -n.'],
                    ['mc', 'Die Schuhe ___ schwarz.', ['sind', 'ist', 'bin', 'seid'], 'Schuhe berbentuk jamak, jadi kata kerjanya sind.'],
                    ['mc', 'Mana bentuk jamak dari "das Handy"?', ['die Handys', 'die Handyen', 'das Handys', 'die Händy'], 'Banyak kata serapan mendapat -s.'],
                    ['match', 'Pasangkan warna dengan artinya.', ['rot' => 'merah', 'gelb' => 'kuning', 'weiß' => 'putih', 'schwarz' => 'hitam', 'grün' => 'hijau']],
                    ['tf', 'Semua kata benda jamak memakai artikel "die".', true, 'der Tisch, die Lampe, dan das Haus semuanya menjadi die pada bentuk jamak.'],
                ]],
            ],
        ],
    ],
    'test' => [
        ['mc', '___ Zimmer ist klein.', ['Das', 'Der', 'Die'], 'das Zimmer'],
        ['mc', '___ Tür ist offen.', ['Die', 'Der', 'Das'], 'die Tür'],
        ['mc', 'Das ist ___ Stuhl.', ['ein', 'eine', 'einer', 'die'], 'der Stuhl → ein Stuhl'],
        ['fill', 'Lengkapi: Nein, das ist ___ Lampe. (kein)', ['keine'], 'die Lampe → keine Lampe'],
        ['fill', 'Lengkapi: Das ist ___ Schwester. (mein)', ['meine'], 'die Schwester → meine Schwester'],
        ['mc', 'Die Kinder ___ müde.', ['sind', 'ist', 'seid', 'bist'], 'Kinder berbentuk jamak.'],
        ['fill', 'Tulis bentuk jamaknya: der Tisch → die ___', ['Tische'], 'Banyak kata der mendapat -e.'],
        ['match', 'Pasangkan kata dengan artinya.', ['die Eltern' => 'orang tua', 'die Geschwister' => 'saudara kandung', 'die Großeltern' => 'kakek dan nenek', 'die Familie' => 'keluarga']],
        ['order', 'Susun menjadi kalimat.', ['Mein Bruder ist verheiratet'], 'Kata kerja berada di posisi kedua.'],
        ['mc', 'Er ___ eine Tochter.', ['hat', 'habt', 'habe', 'haben'], 'er hat'],
        ['tf', '"Wohnung" memakai artikel "die".', true, 'Hampir semua kata berakhiran -ung memakai die.'],
        ['mc', 'Apa warna "blau"?', ['biru', 'hijau', 'hitam', 'cokelat'], 'blau berarti biru.'],
    ],
];
