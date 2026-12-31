<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\MediaFile;
use App\Modules\Administration\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\File;

class MediaController extends Controller
{
    /** Jenis file yang diterima, menurut isi file dan bukan namanya. */
    private const array TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'audio/mpeg' => 'mp3',
        'audio/mp4' => 'm4a',
        'audio/x-m4a' => 'm4a',
        'video/mp4' => 'mp4',
        'application/pdf' => 'pdf',
    ];

    public function index(Request $request): JsonResponse
    {
        $kind = $request->string('kind')->toString();
        $search = $request->string('search')->trim()->limit(100, '')->toString();

        $files = MediaFile::query()
            ->when($kind !== '', fn ($query) => $query->where('mime', 'like', addcslashes($kind, '%_\\').'%'))
            ->when($search !== '', fn ($query) => $query->where('alt_text', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->latest('id')->limit(30)->get();

        return response()->json(['data' => $files->map(fn (MediaFile $file) => self::row($file))]);
    }

    public function store(Request $request, AuditLogger $audit): JsonResponse
    {
        $request->validate([
            'file' => ['required', File::default()->max('50mb'), 'mimetypes:'.implode(',', array_keys(self::TYPES))],
            'alt_text' => ['required', 'string', 'max:255'],
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $mime = (string) $file->getMimeType();
        $disk = (string) config('filesystems.default');
        $checksum = (string) hash_file('sha256', $file->getRealPath());

        // File yang sama tidak disimpan dua kali.
        $media = MediaFile::where('checksum', $checksum)->where('mime', $mime)->first();

        if ($media === null) {
            $path = 'media/'.now()->format('Y/m').'/'.Str::ulid().'.'.self::TYPES[$mime];
            Storage::disk($disk)->putFileAs(dirname($path), $file, basename($path));

            $media = DB::transaction(function () use ($request, $audit, $file, $mime, $disk, $path, $checksum): MediaFile {
                $media = MediaFile::create([
                    'disk' => $disk,
                    'path' => $path,
                    'mime' => $mime,
                    'size_bytes' => $file->getSize(),
                    'checksum' => $checksum,
                    'alt_text' => $request->string('alt_text')->toString(),
                    'uploaded_by' => $request->user()?->getAuthIdentifier(),
                ]);
                $audit->record('media.uploaded', $media, [], ['mime' => $mime, 'alt_text' => $media->alt_text]);

                return $media;
            });
        }

        return response()->json(['data' => self::row($media)], 201);
    }

    /** @return array{id: string, url: string, mime: string, alt: string|null, size: int} */
    public static function row(MediaFile $file): array
    {
        return [...$file->toSummary(), 'size' => (int) $file->size_bytes];
    }
}
