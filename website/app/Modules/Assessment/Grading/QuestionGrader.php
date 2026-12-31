<?php

namespace App\Modules\Assessment\Grading;

interface QuestionGrader
{
    /**
     * @param  array<string, mixed>  $key  kunci jawaban dari snapshot
     * @param  array<string, mixed>  $answer  jawaban siswa yang belum tentu lengkap
     */
    public function grade(array $key, array $answer): Grade;
}
