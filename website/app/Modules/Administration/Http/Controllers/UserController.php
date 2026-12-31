<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Administration\Actions\ChangeUserStatus;
use App\Modules\Administration\Actions\UpdateUserRoles;
use App\Modules\Administration\Http\Requests\UpdateRolesRequest;
use App\Modules\Administration\Http\Requests\UpdateStatusRequest;
use App\Modules\Administration\Models\AuditLog;
use App\Modules\Ai\Models\AiUsageRecord;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\UserSession;
use App\Modules\Learning\Contracts\Rewards;
use App\Modules\Learning\Models\CourseEnrollment;
use App\Modules\Learning\Services\ProgressReader;
use App\Modules\Subscription\Contracts\AiQuota;
use App\Modules\Subscription\Models\AiQuotaLedger;
use App\Modules\Subscription\Models\Subscription;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->limit(100, '')->toString();
        $status = UserStatus::tryFrom($request->string('status')->toString());
        $role = $request->string('role')->toString();

        $users = User::query()
            ->with('roles')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn (Builder $q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($role !== '', fn (Builder $query) => $query->whereHas('roles', fn (Builder $q) => $q->where('code', $role)))
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (User $user) => $this->summary($user));

        return Inertia::render('admin/users/index', [
            'users' => $users,
            'filters' => ['search' => $search, 'status' => $status->value ?? '', 'role' => $role],
            'roles' => Role::orderBy('id')->get(['code', 'name']),
        ]);
    }

    public function show(Request $request, User $user, AiQuota $quota, ProgressReader $progress, Rewards $rewards): Response
    {
        $user->load('roles');

        return Inertia::render('admin/users/show', [
            'user' => [
                ...$this->summary($user),
                'email_verified' => $user->hasVerifiedEmail(),
                'two_factor' => $user->hasEnabledTwoFactorAuthentication(),
                'locale' => $user->locale,
                'timezone' => $user->timezone,
            ],
            'devices' => $user->mobileSessions()->active()->latest('last_used_at')->limit(20)->get()
                ->map(fn (UserSession $session) => [
                    'id' => $session->public_id,
                    'name' => $session->device_name,
                    'platform' => $session->platform,
                    'last_used_at' => $session->last_used_at?->toIso8601String(),
                ]),
            'roles' => Role::orderBy('id')->get(['code', 'name']),
            'subscriptions' => $request->user()?->can('subscriptions.view')
                ? Subscription::with(['plan', 'user'])->where('user_id', $user->id)->latest('id')->limit(12)->get()->map(fn (Subscription $row) => SubscriptionController::row($row))
                : null,
            'progress' => [...$progress->summary($user), 'xp' => $rewards->xp($user), 'courses' => $this->courses($user, $progress)],
            'usage' => $request->user()?->can('ai.view_usage') ? $this->usage($user) : null,
            'quota' => $quota->summary($user)->toArray(),
            'ledger' => AiQuotaLedger::with('actor')->where('user_id', $user->id)->latest('id')->limit(20)->get()
                ->map(fn (AiQuotaLedger $row) => [
                    'type' => $row->type->value,
                    'seconds' => $row->seconds,
                    'balance' => $row->balance_after,
                    'reason' => $row->reason,
                    'actor' => $row->actor?->name,
                    'created_at' => $row->created_at->toIso8601String(),
                ]),
            'history' => $request->user()?->can('audit.view')
                ? AuditLog::with('actor')->where('subject_type', 'user')->where('subject_id', $user->id)
                    ->latest('id')->limit(20)->get()->map(fn (AuditLog $log) => AuditLogController::row($log))
                : null,
        ]);
    }

    public function updateStatus(UpdateStatusRequest $request, User $user, ChangeUserStatus $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $action->handle($actor, $user, UserStatus::from($request->string('status')->toString()));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Account status updated.')]);

        return back();
    }

    public function updateRoles(UpdateRolesRequest $request, User $user, UpdateUserRoles $action): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var list<string> $roles */
        $roles = $request->validated('roles');
        $action->handle($actor, $user, $roles);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Roles updated.')]);

        return back();
    }

    /** @return list<array{title: string, completed: int, total: int, percent: int}> course yang pernah dibuka */
    private function courses(User $user, ProgressReader $progress): array
    {
        return array_values(CourseEnrollment::with('course')->where('user_id', $user->id)->latest('updated_at')->get()
            ->filter(fn (CourseEnrollment $row) => $row->course !== null)
            ->map(fn (CourseEnrollment $row) => ['title' => (string) $row->course?->title, ...$progress->course($user, $row->course_id)])->all());
    }

    /** @return array{conversations: int, seconds: int, cost: float} sejak akunnya dibuat */
    private function usage(User $user): array
    {
        $used = AiUsageRecord::where('user_id', $user->id)->toBase()
            ->selectRaw('COUNT(DISTINCT ai_session_id) AS conversations, SUM(seconds) AS seconds, SUM(estimated_cost_micros) AS cost')->first();

        return ['conversations' => (int) $used?->conversations, 'seconds' => (int) $used?->seconds, 'cost' => (int) $used?->cost / 1_000_000];
    }

    /** @return array<string, mixed> */
    private function summary(User $user): array
    {
        return [
            'id' => $user->public_id,
            'name' => $user->name,
            'email' => $user->email,
            'status' => $user->status->value,
            'roles' => $user->roles->pluck('code'),
            'created_at' => $user->created_at?->toIso8601String(),
            'last_active_at' => $user->last_active_at?->toIso8601String(),
        ];
    }
}
