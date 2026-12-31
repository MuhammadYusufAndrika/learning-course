<?php

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Concerns\PasswordValidationRules;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Identity\Actions\DeleteAccount;
use App\Modules\Identity\Actions\RegisterUser;
use App\Modules\Identity\Enums\LearningGoal;
use App\Modules\Identity\Http\Resources\UserResource;
use App\Modules\Identity\Services\DeviceRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    use PasswordValidationRules;

    /** Yang perlu diketahui aplikasi sebelum pengguna masuk. */
    public function config(): JsonResponse
    {
        return response()->json(['data' => [
            /** Jika true, pendaftaran harus menyertakan `accept_terms`. */
            'requires_consent' => (bool) RegisterUser::requiresConsent(),
            /** @var string|null */
            'terms_url' => config('identity.terms_url'),
            /** @var string|null */
            'privacy_url' => config('identity.privacy_url'),
            /** Kontak lembaga kursus pemilik aplikasi. */
            'institute' => [
                'website' => config()->string('institute.contact.website'),
                'phone' => config()->string('institute.contact.phone'),
            ],
        ]]);
    }

    /** Mengubah nama, bahasa, zona waktu, atau target belajar. Kirim hanya yang berubah. */
    public function update(Request $request): UserResource
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'locale' => ['sometimes', 'string', 'in:id,en'],
            'timezone' => ['sometimes', 'string', 'timezone'],
            'learning_goal' => ['sometimes', 'nullable', Rule::enum(LearningGoal::class)],
            'daily_goal_minutes' => ['sometimes', 'integer', 'min:5', 'max:240'],
        ]);
        $user = $this->user($request);

        DB::transaction(function () use ($user, $data): void {
            $user->update(Arr::only($data, ['name', 'locale', 'timezone']));
            $user->profile()->updateOrCreate([], Arr::only($data, ['learning_goal', 'daily_goal_minutes']));
        });

        return new UserResource($user->unsetRelation('profile'));
    }

    /**
     * Menghapus akun dan mengeluarkan semua perangkat. Data pribadi dihapus permanen setelah masa tunggu.
     * Langganan Google Play tidak ikut berhenti dan harus dibatalkan pengguna di Google Play.
     */
    public function destroy(Request $request, DeleteAccount $delete): Response
    {
        $request->validate(['password' => $this->currentPasswordRules()]);
        $delete->handle($this->user($request));

        return response()->noContent();
    }

    /** Mendaftarkan perangkat ini untuk push. `token` adalah Firebase Installation ID; kirim lagi setiap kali aplikasi dibuka. */
    public function pushToken(Request $request, DeviceRegistry $devices): Response
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:512']]);
        $user = $this->user($request);
        $session = $user->mobileSessions()->active()->where('access_token_id', $user->currentAccessToken()->getKey())->firstOrFail();
        $devices->register($session, $data['token']);

        return response()->noContent();
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
