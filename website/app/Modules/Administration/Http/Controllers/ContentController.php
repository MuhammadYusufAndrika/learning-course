<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\MediaFile;
use App\Modules\Administration\Content\ContentDefinition;
use App\Modules\Administration\Content\ContentRegistry;
use App\Modules\Administration\Content\ContentWriter;
use App\Modules\Administration\Content\Field;
use App\Modules\Administration\Content\QuestionForm;
use App\Modules\Learning\Enums\PublishStatus;
use App\Modules\Learning\Models\Vocabulary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Semua jenis materi memakai alur yang sama. Perbedaannya ada di kelas ContentDefinition. */
class ContentController extends Controller
{
    public function __construct(private readonly ContentWriter $writer) {}

    public function index(Request $request, string $type): Response
    {
        $definition = $this->definition($type);
        abort_unless($definition->standsAlone(), 404);

        $search = $request->string('search')->trim()->limit(100, '')->toString();
        $level = $request->string('level')->toString();
        $status = PublishStatus::tryFrom($request->string('status')->toString());

        return Inertia::render('admin/content/index', [
            ...$this->names($type, $definition),
            'rows' => $definition->query($search, $level === '' ? null : $level)
                ->when($status !== null && $definition->hasStatus(), fn (Builder $query) => $query->where('status', $status))
                ->paginate(25)->withQueryString()->through(fn (Model $record) => $this->row($definition, $record)),
            'filters' => ['search' => $search, 'level' => $level, 'status' => $status->value ?? ''],
            'levels' => $definition->hasLevel() ? QuestionForm::levels() : null,
            'hasStatus' => $definition->hasStatus(),
            'canCreate' => Gate::allows($definition->permission()),
        ]);
    }

    public function create(Request $request, string $type): Response
    {
        $definition = $this->definition($type);
        Gate::authorize($definition->permission());

        return $this->form($type, $definition, $this->blank($definition, $request->string('parent')->toString()));
    }

    public function edit(string $type, string $id): Response
    {
        return $this->form($type, $this->definition($type), ContentRegistry::find($type, $id));
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $definition = $this->definition($type);
        Gate::authorize($definition->permission());
        $record = $this->blank($definition, $request->string('parent')->toString());

        $this->writer->save($definition, $record, $this->validated($request, $definition, $record));
        $this->toast(__('Saved.'));

        return redirect()->route('admin.content.edit', [$type, $record->getRouteKey()]);
    }

    public function update(Request $request, string $type, string $id): RedirectResponse
    {
        $definition = $this->definition($type);
        $record = ContentRegistry::find($type, $id);
        $this->authorizeChange($definition, $record);

        if ($request->string('version')->toString() !== $this->version($record)) {
            throw ValidationException::withMessages(['version' => __('Someone else changed this content. Reload the page before saving.')]);
        }

        $this->writer->save($definition, $record, $this->validated($request, $definition, $record));
        $this->toast(__('Saved.'));

        // Kode level adalah alamatnya, jadi alamat bisa berubah setelah disimpan.
        return redirect()->route('admin.content.edit', [$type, $record->getRouteKey()]);
    }

    public function status(Request $request, string $type, string $id): RedirectResponse
    {
        $definition = $this->definition($type);
        abort_unless($definition->hasStatus(), 404);
        $data = $request->validate([
            'status' => ['required', Rule::enum(PublishStatus::class)],
            'with_children' => ['sometimes', 'boolean'],
        ]);

        $this->writer->changeStatus(
            $definition,
            ContentRegistry::find($type, $id),
            PublishStatus::from($data['status']),
            (bool) ($data['with_children'] ?? false),
        );
        $this->toast(__('Status updated.'));

        return back();
    }

    public function order(Request $request, string $type, string $id): RedirectResponse
    {
        $definition = $this->definition($type);
        abort_if($definition->childType() === null, 404);
        Gate::authorize($definition->permission());
        /** @var array{ids: list<string>} $data */
        $data = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['string']]);

        $this->writer->reorder($definition, ContentRegistry::find($type, $id), $data['ids']);

        return back();
    }

    public function destroy(string $type, string $id): RedirectResponse
    {
        $definition = $this->definition($type);
        abort_unless($definition->canDelete(), 404);
        Gate::authorize($definition->permission());
        $record = ContentRegistry::find($type, $id);
        $parent = $this->parentOf($definition, $record);

        $this->writer->delete($definition, $record);
        $this->toast(__('Deleted.'));

        return $parent === null
            ? redirect()->route('admin.content.index', $type)
            : redirect()->route('admin.content.edit', [$parent['type'], $parent['record']->getRouteKey()]);
    }

    /** Pencarian kata untuk isian daftar kosakata. */
    public function words(Request $request): JsonResponse
    {
        $search = $request->string('search')->trim()->limit(100, '')->toString();
        $words = ContentRegistry::get('vocabularies')->query($search, null)->reorder('german')->limit(20)->get();

        return response()->json(['data' => $words->map(fn (Model $word) => [
            'id' => $word->getRouteKey(),
            'label' => $this->wordLabel($word),
        ])]);
    }

    private function form(string $type, ContentDefinition $definition, Model $record): Response
    {
        $fields = $definition->fields($record);
        $values = $record->exists ? $definition->values($record) : [];
        $status = $this->writer->status($record);
        $childType = $definition->childType();
        $child = $childType === null ? null : ContentRegistry::get($childType);
        $words = Vocabulary::whereIn('public_id', Field::collect($fields, $values, 'vocabularies'))->get();

        return Inertia::render('admin/content/edit', [
            ...$this->names($type, $definition),
            'id' => $record->exists ? (string) $record->getRouteKey() : null,
            'title' => $record->exists ? $definition->title($record) : null,
            'version' => $record->exists ? $this->version($record) : null,
            'fields' => array_map(fn (Field $field) => $field->toArray(), $fields),
            'values' => (object) $values,
            'media' => (object) MediaFile::whereIn('public_id', Field::collect($fields, $values, 'media'))->get()
                ->mapWithKeys(fn (MediaFile $file) => [$file->public_id => MediaController::row($file)])->all(),
            'words' => (object) $words->mapWithKeys(fn (Vocabulary $word) => [$word->public_id => $this->wordLabel($word)])->all(),
            'status' => $definition->hasStatus() && $record->exists ? $status?->value : null,
            'missing' => $record->exists && $status !== PublishStatus::Published ? $definition->missing($record) : null,
            'trail' => $this->trail($definition, $record),
            'children' => $child === null || ! $record->exists ? null : [
                ...$this->names((string) $childType, $child),
                'rows' => $this->writer->children($definition, $record)->map(fn (Model $row) => $this->row($child, $row)),
            ],
            'can' => [
                'save' => $this->canChange($definition, $record),
                'publish' => Gate::allows('content.publish'),
                'delete' => $record->exists && $definition->canDelete() && $this->canChange($definition, $record),
            ],
        ]);
    }

    private function definition(string $type): ContentDefinition
    {
        $definition = ContentRegistry::get($type);
        Gate::authorize($definition->viewPermission());

        return $definition;
    }

    /** @return array{type: string, singular: string, plural: string} */
    private function names(string $type, ContentDefinition $definition): array
    {
        return ['type' => $type, 'singular' => __($definition->singular()), 'plural' => __($definition->plural())];
    }

    /** @return array{id: string, title: string, detail: string, status: string|null, updated_at: string|null} */
    private function row(ContentDefinition $definition, Model $record): array
    {
        return [
            'id' => (string) $record->getRouteKey(),
            'title' => $definition->title($record),
            'detail' => $definition->detail($record),
            'status' => $this->writer->status($record)?->value,
            'updated_at' => $record->getAttribute('updated_at')?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ContentDefinition $definition, Model $record): array
    {
        $fields = $definition->fields($record);
        ['rules' => $rules, 'names' => $names] = Field::rules($fields, $request->all());
        $data = Field::clean($fields, $request->validate($rules, [], $names));

        if (($errors = $definition->errors($record, $data)) !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $data;
    }

    private function blank(ContentDefinition $definition, string $parentId): Model
    {
        $model = $definition->model();
        $record = new $model;
        $parent = $definition->parent();

        if ($parent !== null && $parentId !== '') {
            $record->setAttribute($parent['key'], ContentRegistry::find($parent['type'], $parentId)->getKey());
        } else {
            abort_unless($definition->standsAlone(), 404);
        }

        return $record;
    }

    /** @return array{type: string, record: Model}|null */
    private function parentOf(ContentDefinition $definition, Model $record): ?array
    {
        $parent = $definition->parent();

        if ($parent === null) {
            return null;
        }

        $model = ContentRegistry::get($parent['type'])->model();
        $found = $model::query()->whereKey($record->getAttribute($parent['key']))->first();

        return $found === null ? null : ['type' => $parent['type'], 'record' => $found];
    }

    /** @return list<array{type: string, id: string, title: string, status: string|null}> induk dari yang paling atas */
    private function trail(ContentDefinition $definition, Model $record): array
    {
        $trail = [];

        while (($parent = $this->parentOf($definition, $record)) !== null) {
            $definition = ContentRegistry::get($parent['type']);
            $record = $parent['record'];
            array_unshift($trail, [
                'type' => $parent['type'],
                'id' => (string) $record->getRouteKey(),
                'title' => $definition->title($record),
                'status' => $this->writer->status($record)?->value,
            ]);
        }

        return $trail;
    }

    private function version(Model $record): string
    {
        return (string) $record->getAttribute('updated_at')?->toIso8601String();
    }

    private function wordLabel(Model $word): string
    {
        /** @var Vocabulary $word */
        return trim("{$word->article} {$word->german}")." - {$word->translation_id}";
    }

    /** Materi yang sudah terbit langsung dilihat siswa, jadi mengubahnya butuh hak menerbitkan. */
    private function canChange(ContentDefinition $definition, Model $record): bool
    {
        return Gate::allows($definition->permission())
            && ($this->writer->status($record) !== PublishStatus::Published || Gate::allows('content.publish'));
    }

    private function authorizeChange(ContentDefinition $definition, Model $record): void
    {
        abort_unless($this->canChange($definition, $record), 403);
    }

    private function toast(string $message): void
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);
    }
}
