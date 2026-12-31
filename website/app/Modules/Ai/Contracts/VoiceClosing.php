<?php

namespace App\Modules\Ai\Contracts;

/** Hasil menutup percakapan di sisi penyedia. */
final readonly class VoiceClosing
{
    /**
     * @param  bool  $confirmed  false jika penyedia tidak bisa dihubungi, sehingga session mungkin masih berjalan di sana
     * @param  int|null  $seconds  durasi resmi dari penyedia, jika ada
     */
    public function __construct(public bool $confirmed, public ?int $seconds = null) {}
}
