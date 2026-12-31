<?php

namespace Database\Seeders;

use App\Modules\Conversation\Enums\ConversationMode;
use App\Modules\Conversation\Models\AiScenario;
use App\Modules\Conversation\Models\AiTutor;
use App\Modules\Learning\Models\CefrLevel;
use Illuminate\Database\Seeder;

/** Tutor dan skenario awal. Yang sudah ada tidak disentuh, jadi perubahan admin aman. */
class ConversationSeeder extends Seeder
{
    /** Nama, gender, suara OpenAI, suara Gemini, level, keterangan, persona. */
    private const array TUTORS = [
        ['Anna', 'female', 'nuri', 'Sulafat', ['A1', 'A2'],
            'Ramah dan sabar. Memakai kalimat sederhana, cocok untuk pemula.',
            'You are Anna, a woman in her thirties from Köln. You are friendly, warm, and very patient. You use simple sentences and everyday examples, and you are never in a hurry. You encourage learners who are afraid of making mistakes.'],
        ['Markus', 'male', 'flitz', 'Charon', ['B1', 'B2', 'C1'],
            'Profesional dan lugas. Cocok untuk percakapan formal dan dunia kerja.',
            'You are Markus, a man in his forties from Frankfurt with years of experience in companies. You are professional, clear, and direct, but always friendly. You address the learner with "Sie" and pay attention to polite, formal German.'],
        ['Sophie', 'female', 'juni', 'Aoede', ['A2', 'B1', 'B2'],
            'Santai dan alami. Cocok untuk obrolan sehari-hari.',
            'You are Sophie, a woman in her twenties from Berlin. You are relaxed, curious, and humorous. You address the learner with "du" and use natural everyday German, without slang that a learner could not follow.'],
    ];

    /** Judul, mode, level awal, level akhir, keterangan, peran siswa, peran tutor, kalimat pembuka, tujuan. */
    private const array SCENARIOS = [
        ['Memperkenalkan diri', 'guided', 'A1', 'A2', 'Nama, asal, pekerjaan, dan hobi.',
            null, null, null,
            ['Menyebut nama dan mengejanya', 'Menyebut asal dan tempat tinggal', 'Bercerita tentang pekerjaan atau kuliah', 'Menyebut dua hobi', 'Bertanya satu hal tentang tutor']],
        ['Memesan makanan', 'guided', 'A1', 'B1', 'Memesan di restoran, dari menu sampai membayar.',
            'Tamu di restoran', 'Pelayan yang juga membantu dengan kalimat yang berguna', null,
            ['Meminta meja', 'Memesan makanan dan minuman dengan „Ich hätte gern …“', 'Bertanya tentang satu hidangan', 'Meminta tagihan dan membayar']],
        ['Berbelanja', 'guided', 'A1', 'B1', 'Menanyakan ukuran, warna, dan harga.',
            'Pelanggan di toko pakaian', 'Pegawai toko yang juga membantu dengan kalimat yang berguna', null,
            ['Menyebut barang yang dicari', 'Membahas ukuran dan warna', 'Menanyakan harga', 'Membeli, atau menolak dengan sopan']],
        ['Menanyakan jalan', 'guided', 'A1', 'A2', 'Bertanya dan memahami petunjuk arah di kota.',
            'Pengunjung di sebuah kota di Jerman', 'Orang yang ramah di jalan dan juga membantu dengan kalimat yang berguna', null,
            ['Bertanya jalan ke stasiun dengan sopan', 'Memahami kiri, kanan, dan lurus', 'Mengulang petunjuk dengan kata sendiri', 'Berterima kasih dan berpamitan']],
        ['Di bandara', 'guided', 'A2', 'B1', 'Check-in, bagasi, dan gerbang keberangkatan.',
            'Penumpang pesawat', 'Petugas check-in yang juga membantu dengan kalimat yang berguna', null,
            ['Check-in untuk penerbangan', 'Menjawab pertanyaan tentang bagasi', 'Menanyakan gerbang dan jam naik pesawat', 'Menanggapi penerbangan yang sedikit terlambat']],
        ['Wawancara kerja', 'guided', 'B1', 'C1', 'Latihan menjawab pertanyaan wawancara.',
            'Pelamar kerja', 'Perekrut yang memberi saran singkat di antara pertanyaan', null,
            ['Memperkenalkan diri secara profesional', 'Menjelaskan pengalaman', 'Menjelaskan kelebihan dan satu kekurangan', 'Menjelaskan alasan melamar', 'Mengajukan satu pertanyaan yang baik di akhir']],
        ['Pendaftaran universitas', 'guided', 'B1', 'C1', 'Berkas, syarat, dan tenggat pendaftaran.',
            'Calon mahasiswa', 'Petugas pendaftaran yang juga membantu dengan kalimat yang berguna', null,
            ['Menjelaskan jurusan yang diinginkan', 'Menanyakan berkas yang diperlukan', 'Menanyakan tenggat dan syarat bahasa', 'Membuat janji temu']],
        ['Janji dengan dokter', 'guided', 'A2', 'B2', 'Menjelaskan keluhan dan memahami saran.',
            'Pasien dengan keluhan karangan', 'Dokter yang juga membantu dengan kalimat yang berguna', null,
            ['Menjelaskan keluhan', 'Menyebut sejak kapan keluhannya terasa', 'Menjawab dua pertanyaan dokter', 'Memahami saran dan bertanya satu hal']],
        ['Memesan kopi', 'roleplay', 'A1', 'A2', 'Anda pelanggan, tutor menjadi barista.',
            'Pelanggan di kafe', 'Barista yang ramah', 'Guten Morgen! Was möchten Sie bestellen?',
            ['Memesan minuman', 'Menyebut ukuran yang diinginkan', 'Membayar']],
        ['Check-in di hotel', 'roleplay', 'A2', 'B1', 'Kamar yang Anda pesan ternyata belum siap.',
            'Tamu yang sudah memesan kamar', 'Resepsionis hotel. Kamarnya belum siap, jadi tawarkan jalan keluar', 'Guten Tag und herzlich willkommen! Haben Sie reserviert?',
            ['Mengatakan bahwa Anda sudah memesan', 'Menanggapi masalahnya', 'Menyepakati jalan keluar']],
        ['Melihat apartemen', 'roleplay', 'B1', 'B2', 'Anda mencari tempat tinggal dan bertemu pemiliknya.',
            'Orang yang mencari apartemen', 'Pemilik apartemen yang ingin mengenal calon penyewa', 'Guten Tag, schön, dass Sie da sind. Kommen Sie doch herein.',
            ['Menanyakan sewa, biaya tambahan, dan tanggal pindah', 'Menjawab pertanyaan tentang diri sendiri', 'Menawar satu hal']],
        ['Rapat proyek yang terlambat', 'roleplay', 'B2', 'C2', 'Proyek Anda terlambat dan atasan ingin penjelasan.',
            'Manajer proyek', 'Kepala departemen yang kritis tetapi adil', 'Danke, dass Sie Zeit haben. Das Projekt liegt drei Wochen hinter dem Plan. Wie erklären Sie das?',
            ['Menjelaskan penyebab tanpa menyalahkan orang lain', 'Mengusulkan rencana yang masuk akal', 'Mempertahankan rencana saat dibantah']],
    ];

    public function run(): void
    {
        foreach (self::TUTORS as $i => [$name, $gender, $openai, $gemini, $levels, $description, $persona]) {
            if (! AiTutor::withTrashed()->where('name', $name)->exists()) {
                AiTutor::create([
                    'name' => $name, 'gender' => $gender, 'voices' => ['openai' => $openai, 'gemini' => $gemini],
                    'recommended_levels' => $levels, 'description' => $description, 'persona' => $persona, 'sort_order' => $i + 1,
                ]);
            }
        }

        $levels = CefrLevel::pluck('id', 'code');

        foreach (self::SCENARIOS as $i => [$title, $mode, $from, $to, $description, $userRole, $tutorRole, $opening, $goals]) {
            if (! AiScenario::withTrashed()->where('title', $title)->exists()) {
                AiScenario::create([
                    'title' => $title, 'mode' => ConversationMode::from($mode), 'cefr_min_id' => $levels[$from], 'cefr_max_id' => $levels[$to],
                    'description' => $description, 'user_role' => $userRole, 'tutor_role' => $tutorRole, 'opening_line' => $opening,
                    'goals' => $goals, 'sort_order' => $i + 1,
                ]);
            }
        }
    }
}
