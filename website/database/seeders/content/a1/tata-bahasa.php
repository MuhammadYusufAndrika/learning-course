<?php

// Topik tata bahasa A1. Kuncinya dipakai lesson di berkas modul.
return [
    'sein' => ['Kata ganti dan sein', <<<'T'
        Kata kerja **sein** berarti "adalah" atau "berada". Bahasa Indonesia sering tidak memakainya, tetapi bahasa Jerman selalu memakainya: *Ich **bin** müde* (Saya lelah).

        | Kata ganti | Arti | sein |
        | ich | saya | **bin** |
        | du | kamu | **bist** |
        | er / sie / es | dia (laki-laki / perempuan / benda) | **ist** |
        | wir | kami, kita | **sind** |
        | ihr | kalian | **seid** |
        | sie / Sie | mereka / Anda | **sind** |

        > **sie** (dia perempuan), **sie** (mereka), dan **Sie** (Anda) dibedakan dari kata kerjanya dan huruf besarnya.
        T, 'Subjek + sein + keterangan', <<<'T'
        Ich bin Budi. | Saya Budi.
        Sie ist Lehrerin. | Dia guru.
        Wir sind in Köln. | Kami di Köln.
        Sind Sie Frau Klein? | Apakah Anda Bu Klein?
        T],
    'praesens' => ['Kata kerja beraturan', <<<'T'
        Bentuk dasar kata kerja Jerman berakhir dengan **-en**. Buang akhiran itu untuk mendapat akar katanya, lalu tambahkan akhiran sesuai subjek.

        | Subjek | Akhiran | wohnen | arbeiten |
        | ich | -e | wohn**e** | arbeit**e** |
        | du | -st | wohn**st** | arbeit**est** |
        | er / sie / es | -t | wohn**t** | arbeit**et** |
        | wir | -en | wohn**en** | arbeit**en** |
        | ihr | -t | wohn**t** | arbeit**et** |
        | sie / Sie | -en | wohn**en** | arbeit**en** |

        > Jika akar kata berakhir **-t** atau **-d**, sisipkan **e** supaya mudah diucapkan: du arbeit**e**st, er arbeit**e**t.
        T, 'Subjek + akar kata + akhiran', <<<'T'
        Ich wohne in Köln. | Saya tinggal di Köln.
        Lernst du Deutsch? | Kamu belajar bahasa Jerman?
        Er arbeitet heute. | Dia bekerja hari ini.
        T],
    'artikel' => ['Artikel der, die, das', <<<'T'
        Setiap kata benda Jerman punya satu dari tiga gender, dan semuanya ditulis dengan huruf besar.

        | Gender | Artikel | Contoh |
        | maskulin | **der** | der Tisch |
        | feminin | **die** | die Lampe |
        | netral | **das** | das Haus |

        Gender benda biasanya tidak bisa ditebak dari artinya. Beberapa akhiran membantu:

        - **-ung, -heit, -keit, -ei** hampir selalu **die**: die Wohnung, die Bäckerei
        - **-e** sering **die**: die Lampe, die Schule
        - **-chen** dan **-lein** selalu **das**: das Mädchen

        > Hafalkan kata bersama artikelnya. Jangan "Tisch", tetapi "der Tisch".
        T, 'der (maskulin), die (feminin), das (netral)', <<<'T'
        Der Tisch ist neu. | Mejanya baru.
        Die Lampe ist schön. | Lampunya bagus.
        Das Haus ist groß. | Rumahnya besar.
        T],
    'ein-kein' => ['ein, eine, dan kein', <<<'T'
        Pakai **ein** atau **eine** untuk benda yang baru disebut pertama kali. Setelah itu pakai **der, die, das**.

        | Gender | Tertentu | Tidak tertentu | Menyangkal |
        | maskulin | der Stift | **ein** Stift | **kein** Stift |
        | feminin | die Tasche | **eine** Tasche | **keine** Tasche |
        | netral | das Buch | **ein** Buch | **kein** Buch |
        | jamak | die Bücher | Bücher | **keine** Bücher |

        Bentuk jamak tidak punya kata "ein": *Das sind Bücher.*
        T, 'ein / eine + benda baru; kein / keine + benda yang disangkal', <<<'T'
        Das ist ein Heft. Das Heft ist neu. | Ini buku tulis. Buku tulisnya baru.
        Das ist keine Tasche. | Itu bukan tas.
        Das sind keine Stifte. | Itu bukan pulpen. | jamak
        T],
    'possessiv' => ['Kata kepunyaan: mein, dein, Ihr', <<<'T'
        Kata kepunyaan berdiri di depan kata benda, dan akhirannya sama seperti **ein**.

        | Pemilik | Kata | der / das | die dan jamak |
        | ich | mein | mein Vater | mein**e** Mutter |
        | du | dein | dein Bruder | dein**e** Eltern |
        | er / es | sein | sein Sohn | sein**e** Tochter |
        | sie (perempuan) | ihr | ihr Kind | ihr**e** Kinder |
        | wir | unser | unser Haus | unser**e** Familie |
        | Sie (Anda) | Ihr | Ihr Name | Ihr**e** Frau |

        > Perhatikan pemiliknya: Tim und **sein** Bruder, Ani und **ihr** Bruder.
        T, 'mein / dein / sein / ihr / unser / Ihr + kata benda', <<<'T'
        Meine Mutter heißt Sri. | Ibu saya bernama Sri.
        Wie heißt dein Bruder? | Siapa nama saudara laki-lakimu?
        Wie ist Ihr Name? | Siapa nama Anda?
        T],
    'plural' => ['Bentuk jamak', <<<'T'
        Semua kata benda jamak memakai artikel **die**. Akhirannya ada beberapa macam, jadi hafalkan bersama katanya.

        | Pola | Tunggal | Jamak |
        | -e, kadang dengan umlaut | der Tisch, der Stuhl | die Tisch**e**, die St**ü**hl**e** |
        | -n atau -en | die Lampe, die Tür | die Lampe**n**, die Tür**en** |
        | -er, sering dengan umlaut | das Kind, das Buch | die Kind**er**, die B**ü**ch**er** |
        | -s | das Auto, das Handy | die Auto**s**, die Handy**s** |
        | tanpa akhiran | das Fenster | die Fenster |

        Kata kerjanya juga ikut jamak: *Die Bücher **sind** neu.*
        T, 'die + bentuk jamak', <<<'T'
        Die Kinder spielen. | Anak-anak bermain.
        Die Stühle sind alt. | Kursi-kursinya tua.
        Ich habe zwei Handys. | Saya punya dua ponsel.
        T],
    'wortstellung' => ['Posisi kata kerja', <<<'T'
        Dalam kalimat berita, kata kerja **selalu di posisi kedua**. Posisi pertama boleh diisi subjek atau keterangan waktu.

        | Posisi 1 | Posisi 2 | Sisanya |
        | Ich | **lerne** | heute Deutsch. |
        | Heute | **lerne** | ich Deutsch. |
        | Am Montag | **lerne** | ich Deutsch. |

        Jika kalimat dimulai dengan waktu, subjek pindah ke belakang kata kerja. "Posisi" berarti satu bagian kalimat, bukan satu kata.

        Dalam pertanyaan:

        - dengan kata tanya, kata kerja tetap kedua: *Wann **kommst** du?*
        - tanpa kata tanya, kata kerja paling depan: ***Kommst** du heute?*
        T, 'Posisi 1 + kata kerja + subjek + sisanya', <<<'T'
        Heute habe ich keine Zeit. | Hari ini saya tidak punya waktu.
        Am Sonntag schlafen wir lange. | Hari Minggu kami tidur lama.
        Arbeitest du morgen? | Kamu bekerja besok?
        T],
    'trennbar' => ['Kata kerja terpisah', <<<'T'
        Beberapa kata kerja punya awalan yang bisa lepas, misalnya **auf**stehen, **ein**kaufen, dan **an**rufen. Dalam kalimat, awalannya pindah ke **akhir**.

        | Bentuk dasar | Kalimat |
        | **auf**stehen | Ich stehe um sechs Uhr **auf**. |
        | **an**fangen | Der Kurs fängt um neun **an**. |
        | **fern**sehen | Wir sehen am Abend **fern**. |

        Awalan yang sering terpisah: ab-, an-, auf-, aus-, ein-, mit-, zu-, fern-.

        > Awalan be-, ver-, er-, dan ent- tidak pernah terpisah: *Ich **be**suche Oma.*
        T, 'Subjek + kata kerja + ... + awalan', <<<'T'
        Ich rufe dich morgen an. | Saya menelepon kamu besok.
        Wann stehst du auf? | Kamu bangun jam berapa?
        Wir kaufen am Samstag ein. | Kami berbelanja hari Sabtu.
        T],
    'vokalwechsel' => ['Kata kerja yang vokalnya berubah', <<<'T'
        Pada sebagian kata kerja, vokalnya berubah, tetapi hanya untuk **du** dan **er / sie / es**.

        | Perubahan | Contoh | du | er / sie / es |
        | a → ä | fahren | f**ä**hrst | f**ä**hrt |
        | a → ä | schlafen | schl**ä**fst | schl**ä**ft |
        | e → i | sprechen | spr**i**chst | spr**i**cht |
        | e → i | essen | **i**sst | **i**sst |
        | e → ie | lesen | l**ie**st | l**ie**st |
        | e → ie | sehen | s**ie**hst | s**ie**ht |

        Bentuk lain tetap beraturan: ich fahre, wir fahren, ihr fahrt.
        T, 'a → ä, e → i, e → ie (hanya du dan er / sie / es)', <<<'T'
        Fährst du nach Berlin? | Kamu pergi ke Berlin?
        Sie spricht drei Sprachen. | Dia berbicara tiga bahasa.
        Ich lese und er liest auch. | Saya membaca dan dia juga membaca.
        T],
    'akkusativ' => ['Akkusativ: objek kalimat', <<<'T'
        Subjek melakukan sesuatu, objek dikenai perbuatan. Objek langsung memakai **Akkusativ**. Kabar baiknya: hanya bentuk **maskulin** yang berubah.

        | Gender | Subjek | Objek |
        | maskulin | der / ein / kein Apfel | **den / einen / keinen** Apfel |
        | feminin | die / eine Suppe | die / eine Suppe |
        | netral | das / ein Brot | das / ein Brot |
        | jamak | die Eier | die Eier |

        Kata kerja yang sering memakai objek Akkusativ: haben, kaufen, essen, trinken, brauchen, nehmen, suchen, dan juga **es gibt**.

        > Setelah **sein** tidak ada objek: *Das ist **ein** Apfel*, tetapi *Ich esse **einen** Apfel*.
        T, 'der → den, ein → einen, kein → keinen', <<<'T'
        Ich trinke einen Kaffee. | Saya minum kopi.
        Wir kaufen den Tisch. | Kami membeli meja itu.
        Er isst ein Brot. | Dia makan roti.
        T],
    'negasi' => ['nicht dan kein', <<<'T'
        Bahasa Jerman punya dua kata untuk "tidak" atau "bukan".

        **kein** menyangkal kata benda yang memakai *ein* atau tanpa artikel.

        - Ich habe **keine** Zeit.
        - Das ist **kein** Stift.

        **nicht** menyangkal yang lain: kata kerja, kata sifat, nama orang, dan kata benda dengan *der, die, das* atau *mein*.

        - Ich komme heute **nicht**.
        - Der Tee ist **nicht** heiß.
        - Das ist **nicht** mein Handy.

        > Letak **nicht**: di depan kata sifat atau keterangan tempat yang disangkal, atau di akhir kalimat jika seluruh kalimat disangkal.
        T, 'kein + kata benda; nicht + yang lain', <<<'T'
        Ich habe keinen Hunger. | Saya tidak lapar.
        Wir arbeiten heute nicht. | Kami tidak bekerja hari ini.
        Das Restaurant ist nicht teuer. | Restorannya tidak mahal.
        T],
    'imperativ' => ['Perintah dan permintaan', <<<'T'
        Ada tiga bentuk, tergantung siapa yang diajak bicara.

        | Kepada | Cara membentuk | gehen | kommen |
        | Sie | bentuk dasar + Sie | **Gehen Sie!** | **Kommen Sie!** |
        | du | bentuk du tanpa -st | **Geh!** | **Komm!** |
        | ihr | bentuk ihr tanpa ihr | **Geht!** | **Kommt!** |

        Kata kerja selalu di awal. Tambahkan **bitte** supaya terdengar ramah.

        > Kata kerja a → ä tidak memakai umlaut pada perintah: du fährst, tetapi **Fahr!** Untuk sein: **Seien Sie!**, **Sei!**, **Seid!**
        T, 'Kata kerja + Sie + ... + bitte!', <<<'T'
        Gehen Sie bitte geradeaus! | Silakan jalan lurus!
        Komm bitte um acht! | Datanglah jam delapan!
        Sprechen Sie bitte langsam! | Tolong bicara pelan-pelan!
        T],
    'dativ-mit' => ['mit dan Dativ', <<<'T'
        Setelah kata depan **mit** (dengan), kata benda selalu memakai **Dativ**.

        | Gender | Dasar | Dativ |
        | maskulin | der Bus | mit **dem** Bus |
        | feminin | die U-Bahn | mit **der** U-Bahn |
        | netral | das Auto | mit **dem** Auto |
        | jamak | die Kinder | mit **den** Kinder**n** |

        Hal yang sama berlaku untuk *ein* dan *mein*: mit **einem** Bus, mit mein**er** Schwester.

        Kata depan lain yang selalu memakai Dativ: aus, bei, nach, seit, von, zu.
        T, 'mit + dem / der / dem / den', <<<'T'
        Ich fahre mit dem Fahrrad. | Saya naik sepeda.
        Sie fährt mit der U-Bahn. | Dia naik kereta bawah tanah.
        Er wohnt mit seinem Bruder. | Dia tinggal bersama saudara laki-lakinya.
        T],
    'modalverben' => ['Kata kerja modal', <<<'T'
        Kata kerja modal menyatakan kemampuan, keinginan, keharusan, atau izin. Kata kerja utama berada di **akhir kalimat** dalam bentuk dasar.

        | Subjek | können (bisa) | wollen (mau) | müssen (harus) | dürfen (boleh) |
        | ich | kann | will | muss | darf |
        | du | kannst | willst | musst | darfst |
        | er / sie / es | kann | will | muss | darf |
        | wir | können | wollen | müssen | dürfen |
        | ihr | könnt | wollt | müsst | dürft |
        | sie / Sie | können | wollen | müssen | dürfen |

        Bentuk **ich** dan **er / sie / es** selalu sama, tanpa akhiran.

        > **nicht dürfen** berarti tidak boleh. **nicht müssen** berarti tidak perlu.
        T, 'Subjek + kata kerja modal + ... + bentuk dasar', <<<'T'
        Ich kann heute nicht kommen. | Saya tidak bisa datang hari ini.
        Willst du Kaffee trinken? | Kamu mau minum kopi?
        Hier dürfen Sie nicht parken. | Di sini Anda tidak boleh parkir.
        T],
    'perfekt' => ['Perfekt: bercerita tentang masa lalu', <<<'T'
        Dalam percakapan, orang Jerman memakai **Perfekt** untuk hal yang sudah terjadi. Bentuknya terdiri dari dua bagian: **haben** atau **sein** di posisi kedua, dan **Partizip II** di akhir.

        | Jenis | Bentuk dasar | Partizip II |
        | beraturan: ge- + akar + -t | machen, lernen | **ge**mach**t**, **ge**lern**t** |
        | tidak beraturan: ge- + ... + -en | lesen, trinken | **ge**les**en**, **ge**trunk**en** |
        | terpisah: -ge- di tengah | einkaufen | ein**ge**kauft |
        | be-, ver-, -ieren: tanpa ge- | besuchen, studieren | besucht, studiert |

        Pakai **sein** untuk perpindahan tempat atau perubahan keadaan, dan untuk *bleiben* serta *sein*: gehen, fahren, kommen, reisen, aufstehen. Selain itu pakai **haben**.

        > *sein* dan *haben* sendiri lebih sering memakai bentuk lampau pendek: ich **war** (saya berada), ich **hatte** (saya punya).
        T, 'Subjek + haben / sein + ... + Partizip II', <<<'T'
        Ich habe gestern gekocht. | Kemarin saya memasak.
        Wir sind ins Kino gegangen. | Kami pergi ke bioskop.
        Hast du gut geschlafen? | Tidurmu nyenyak?
        Ich war gestern krank. | Kemarin saya sakit. | bentuk lampau pendek dari sein
        T],
];
