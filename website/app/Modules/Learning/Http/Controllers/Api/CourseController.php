<?php

namespace App\Modules\Learning\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Learning\Actions\EnrollInCourse;
use App\Modules\Learning\Http\Resources\CefrLevelResource;
use App\Modules\Learning\Http\Resources\CourseResource;
use App\Modules\Learning\Http\Resources\ModuleResource;
use App\Modules\Learning\Services\MaterialFinder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CourseController extends Controller
{
    public function __construct(private readonly MaterialFinder $materials) {}

    /** Level CEFR yang aktif, dengan course terbitnya. */
    public function levels(): AnonymousResourceCollection
    {
        return CefrLevelResource::collection($this->materials->levels());
    }

    /** Course terbit, bisa disaring menurut level. */
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var array{level?: string|null} $filters */
        $filters = $request->validate(['level' => ['nullable', 'string', 'max:10']]);

        return CourseResource::collection($this->materials->courses($filters['level'] ?? null)->get());
    }

    /** Detail course beserta module dan lesson. */
    public function show(string $course): CourseResource
    {
        return new CourseResource($this->materials->course($course));
    }

    /** Mendaftar ke course. Aman diulang. */
    public function enroll(Request $request, string $course, EnrollInCourse $action): CourseResource
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->materials->course($course);
        $action->handle($user, $model);

        return new CourseResource($model);
    }

    /** Detail module beserta lesson. */
    public function module(string $module): ModuleResource
    {
        return new ModuleResource($this->materials->module($module));
    }
}
