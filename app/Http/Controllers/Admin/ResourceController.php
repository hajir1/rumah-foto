<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Media;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Generic admin CRUD: list with search, filters, sorting and pagination,
 * plus create/edit forms described by field definitions. Each resource
 * extends this and declares its model, columns, fields and FormRequest, so
 * the React side needs only two pages (admin/resource/index and form).
 */
abstract class ResourceController extends Controller
{
    /** @var class-string<Model> */
    protected string $model;

    /** @var class-string<FormRequest> */
    protected string $request;

    /** Route name prefix, e.g. "admin.services". */
    protected string $routeName;

    protected string $title;

    protected string $singular;

    /** Columns searched by the search box; "relation.column" searches a relation. */
    protected array $searchable = [];

    protected string $defaultSort = 'id';

    protected string $defaultDirection = 'desc';

    protected bool $canCreate = true;

    protected bool $canEdit = true;

    protected bool $canDelete = true;

    /** Folder on the public disk for uploads. */
    protected string $uploadFolder = 'uploads';

    /**
     * Table columns: [key, label, type (text|money|boolean|image|badge|date|datetime|number), sortable].
     *
     * @return list<array{key: string, label: string, type?: string, sortable?: bool}>
     */
    abstract protected function columns(): array;

    /**
     * One table row for a model, keyed by column key.
     *
     * @return array<string, mixed>
     */
    abstract protected function row(Model $model): array;

    /**
     * Form fields: [name, label, type (text|textarea|number|money|email|password|select|checkboxes|toggle|image|images|lines|date|time), options?, help?, required?].
     *
     * @return list<array<string, mixed>>
     */
    protected function fields(): array
    {
        return [];
    }

    /**
     * Select filters shown above the table: name => [label, options (value => label), apply closure].
     *
     * @return array<string, array{label: string, options: array<string, string>, apply: Closure(Builder, string): void}>
     */
    protected function filters(): array
    {
        return [];
    }

    /**
     * Sort keys that are not plain columns: key => column name or closure(Builder, direction).
     *
     * @return array<string, string|Closure>
     */
    protected function sorts(): array
    {
        return [];
    }

    protected function query(): Builder
    {
        return $this->model::query();
    }

    /**
     * Current values for the edit form (defaults to the model attributes for each field).
     *
     * @return array<string, mixed>
     */
    protected function values(?Model $model): array
    {
        $values = [];

        foreach ($this->fields() as $field) {
            $name = $field['name'];
            $value = $model?->getAttribute($name) ?? ($field['default'] ?? null);

            $values[$name] = match ($field['type']) {
                'image' => ['path' => $value, 'url' => Media::url($value)],
                'images' => collect($value ?? [])->map(fn ($path) => ['path' => $path, 'url' => Media::url($path)])->values()->all(),
                'lines' => implode("\n", $value ?? []),
                'password' => '',
                'date' => $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value,
                'time' => $value ? substr((string) $value, 0, 5) : $value,
                'toggle' => (bool) $value,
                'checkboxes' => $value ?? [],
                default => $value,
            };
        }

        return $values;
    }

    public function index(Request $request): Response
    {
        $query = $this->query();
        $search = trim($request->string('search')->toString());

        if ($search !== '' && $this->searchable) {
            $query->where(function (Builder $where) use ($search) {
                foreach ($this->searchable as $column) {
                    if (str_contains($column, '.')) {
                        [$relation, $relationColumn] = explode('.', $column, 2);
                        $where->orWhereHas($relation, fn (Builder $related) => $related->where($relationColumn, 'like', "%{$search}%"));
                    } else {
                        $where->orWhere($column, 'like', "%{$search}%");
                    }
                }
            });
        }

        $activeFilters = [];
        foreach ($this->filters() as $name => $filter) {
            $value = $request->string($name)->toString();
            if ($value !== '' && array_key_exists($value, $filter['options'])) {
                $filter['apply']($query, $value);
                $activeFilters[$name] = $value;
            }
        }

        [$sort, $direction] = $this->applySort($query, $request);
        $perPage = in_array($request->integer('per_page'), [10, 25, 50, 100], true) ? $request->integer('per_page') : 10;

        $rows = $query->paginate($perPage)->withQueryString()->through(fn (Model $model) => ['id' => $model->getKey()] + $this->row($model));

        return Inertia::render('admin/resource/index', [
            'resource' => $this->meta(),
            'columns' => $this->columns(),
            'filters' => collect($this->filters())->map(fn ($filter, $name) => [
                'name' => $name,
                'label' => $filter['label'],
                'options' => collect($filter['options'])->map(fn ($label, $value) => ['value' => (string) $value, 'label' => $label])->values(),
            ])->values(),
            'rows' => $rows,
            'query' => ['search' => $search, 'sort' => $sort, 'direction' => $direction, 'per_page' => $perPage] + $activeFilters,
        ]);
    }

    public function create(): Response
    {
        abort_unless($this->canCreate, 404);

        return Inertia::render('admin/resource/form', [
            'resource' => $this->meta(),
            'fields' => $this->fields(),
            'values' => $this->values(null),
            'recordId' => null,
        ]);
    }

    public function store(): RedirectResponse
    {
        abort_unless($this->canCreate, 404);

        /** @var FormRequest $request */
        $request = app($this->request);
        $model = new $this->model;
        $this->persist($model, $request);

        return to_route("{$this->routeName}.index")->with('success', "{$this->singular} berhasil ditambahkan.");
    }

    public function edit(string $id): Response
    {
        abort_unless($this->canEdit, 404);
        $model = $this->find($id);

        return Inertia::render('admin/resource/form', [
            'resource' => $this->meta(),
            'fields' => $this->fields(),
            'values' => $this->values($model),
            'recordId' => $model->getKey(),
            'recordTitle' => $this->recordTitle($model),
        ]);
    }

    public function update(string $id): RedirectResponse
    {
        abort_unless($this->canEdit, 404);

        /** @var FormRequest $request */
        $request = app($this->request);
        $this->persist($this->find($id), $request);

        return to_route("{$this->routeName}.index")->with('success', "{$this->singular} berhasil disimpan.");
    }

    public function destroy(string $id): RedirectResponse
    {
        abort_unless($this->canDelete, 404);
        $model = $this->find($id);

        if ($reason = $this->cannotDelete($model)) {
            return back()->with('error', $reason);
        }

        $model->delete();

        return back()->with('success', "{$this->singular} dihapus.");
    }

    /** Explains why a record must not be deleted, or null when it can be. */
    protected function cannotDelete(Model $model): ?string
    {
        return null;
    }

    protected function recordTitle(Model $model): string
    {
        return (string) ($model->getAttribute('name') ?? $model->getAttribute('title') ?? $model->getAttribute('question') ?? "#{$model->getKey()}");
    }

    /**
     * Fills the model from the validated data, storing uploads on the public disk.
     */
    protected function persist(Model $model, FormRequest $request): Model
    {
        $data = $request->validated();

        foreach ($this->fields() as $field) {
            $name = $field['name'];

            switch ($field['type']) {
                case 'image':
                    $old = $model->getAttribute($name);
                    if ($request->file($name) instanceof UploadedFile) {
                        $data[$name] = $request->file($name)->store($this->uploadFolder, 'public');
                        $this->deleteUpload($old);
                    } elseif ($request->boolean("{$name}_remove")) {
                        $data[$name] = null;
                        $this->deleteUpload($old);
                    } else {
                        unset($data[$name]);
                    }
                    unset($data["{$name}_remove"]);
                    break;

                case 'images':
                    $current = $model->getAttribute($name) ?? [];
                    $kept = array_values(array_intersect($current, Arr::wrap($data["{$name}_keep"] ?? [])));
                    $uploaded = collect($request->file("{$name}_new") ?? [])
                        ->map(fn (UploadedFile $file) => $file->store($this->uploadFolder, 'public'))->all();
                    foreach (array_diff($current, $kept) as $removed) {
                        $this->deleteUpload($removed);
                    }
                    $data[$name] = array_merge($kept, $uploaded);
                    unset($data["{$name}_keep"], $data["{$name}_new"]);
                    break;

                case 'lines':
                    $data[$name] = collect(preg_split('/\r?\n/', (string) ($data[$name] ?? '')))
                        ->map(fn ($line) => trim($line))->filter()->values()->all();
                    break;

                case 'toggle':
                    $data[$name] = $request->boolean($name);
                    break;

                case 'password':
                    if (blank($data[$name] ?? null)) {
                        unset($data[$name]);
                    }
                    break;

                case 'checkboxes':
                    $data[$name] = array_values($data[$name] ?? []);
                    break;
            }
        }

        if (in_array('slug', $model->getFillable(), true) && blank($data['slug'] ?? $model->getAttribute('slug'))) {
            $data['slug'] = $this->uniqueSlug((string) ($data['name'] ?? Str::random(6)), $model);
        }

        $model->fill($data)->save();

        return $model;
    }

    /**
     * @return array<string, mixed>
     */
    protected function meta(): array
    {
        return [
            'title' => $this->title,
            'singular' => $this->singular,
            'route' => $this->routeName,
            'baseUrl' => route("{$this->routeName}.index", absolute: false),
            'canCreate' => $this->canCreate,
            'canEdit' => $this->canEdit,
            'canDelete' => $this->canDelete,
            'searchPlaceholder' => $this->searchable ? 'Cari '.strtolower($this->singular).'…' : null,
        ];
    }

    protected function find(string $id): Model
    {
        return $this->query()->findOrFail($id);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function applySort(Builder $query, Request $request): array
    {
        $sortable = collect($this->columns())->filter(fn ($column) => $column['sortable'] ?? false)->pluck('key')->all();
        $sort = $request->string('sort')->toString();
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';

        if (! in_array($sort, $sortable, true)) {
            $sort = $this->defaultSort;
            $direction = $request->has('direction') ? $direction : $this->defaultDirection;
        }

        $custom = $this->sorts()[$sort] ?? null;

        match (true) {
            $custom instanceof Closure => $custom($query, $direction),
            is_string($custom) => $query->orderBy($custom, $direction),
            default => $query->orderBy($sort, $direction),
        };

        $query->orderBy($query->getModel()->getQualifiedKeyName(), $direction);

        return [$sort, $direction];
    }

    private function uniqueSlug(string $name, Model $model): string
    {
        $base = Str::slug($name) ?: Str::lower(Str::random(6));
        $slug = $base;

        for ($i = 2; $this->model::query()->where('slug', $slug)->whereKeyNot($model->getKey())
            ->when(method_exists($model, 'trashed'), fn ($query) => $query->withTrashed())->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    private function deleteUpload(?string $path): void
    {
        if ($path && ! str_starts_with($path, '/') && ! str_starts_with($path, 'http')) {
            Storage::disk('public')->delete($path);
        }
    }
}
