<?php

namespace App\Modules\Administration\Content;

use App\Models\MediaFile;
use App\Modules\Learning\Models\Vocabulary;
use BackedEnum;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Satu isian form materi. Bentuk form di browser dan aturan validasi berasal dari definisi yang sama,
 * supaya keduanya tidak bisa berbeda.
 *
 * @phpstan-type Option array{value: string|int, label: string}
 */
final class Field
{
    private bool $required = false;

    private ?string $help = null;

    private mixed $default = null;

    private int $min = 0;

    private int $max = 255;

    /** @var array{field: string, values: list<string>}|null */
    private ?array $when = null;

    /** @var list<Option> */
    private array $options = [];

    /** @var list<self> */
    private array $fields = [];

    private ?string $kind = null;

    private function __construct(
        private readonly string $type,
        public readonly string $name,
        private readonly string $label,
    ) {}

    public static function text(string $name, string $label, int $max = 255): self
    {
        return self::sized('text', $name, $label, $max);
    }

    public static function textarea(string $name, string $label, int $max = 5000): self
    {
        return self::sized('textarea', $name, $label, $max);
    }

    /** Tulisan dengan tanda sederhana, lihat App\Support\RichText. */
    public static function richText(string $name, string $label): self
    {
        return self::sized('rich_text', $name, $label, 30000);
    }

    public static function number(string $name, string $label, int $min, int $max): self
    {
        $field = self::sized('number', $name, $label, $max);
        $field->min = $min;

        return $field;
    }

    public static function checkbox(string $name, string $label, bool $default = false): self
    {
        return (new self('checkbox', $name, $label))->default($default);
    }

    /** @param list<Option>|list<BackedEnum> $options */
    public static function select(string $name, string $label, array $options): self
    {
        $field = new self('select', $name, $label);
        $field->options = array_map(fn (array|BackedEnum $option) => $option instanceof BackedEnum
            ? ['value' => $option->value, 'label' => __(Str::headline((string) $option->value))]
            : $option, $options);

        return $field;
    }

    /** Daftar teks, satu baris untuk tiap butir. */
    public static function lines(string $name, string $label, int $max = 20): self
    {
        return self::sized('lines', $name, $label, $max);
    }

    /** @param string $kind awalan MIME, misalnya `image/`; kosong berarti semua jenis */
    public static function media(string $name, string $label, string $kind): self
    {
        $field = new self('media', $name, $label);
        $field->kind = $kind;

        return $field;
    }

    public static function vocabularies(string $name, string $label): self
    {
        return self::sized('vocabularies', $name, $label, 100);
    }

    /** @param list<self> $fields */
    public static function repeater(string $name, string $label, array $fields, int $min = 0, int $max = 100): self
    {
        $field = self::sized('repeater', $name, $label, $max);
        $field->fields = $fields;
        $field->min = $min;

        return $field;
    }

    /** Penanda baris yang sudah tersimpan. Tidak ditampilkan. */
    public static function id(): self
    {
        return self::sized('hidden', 'id', 'ID', 26);
    }

    public function required(): self
    {
        $this->required = true;

        return $this;
    }

    public function help(string $text): self
    {
        $this->help = $text;

        return $this;
    }

    public function default(mixed $value): self
    {
        $this->default = $value instanceof BackedEnum ? $value->value : $value;

        return $this;
    }

    /** Hanya berlaku jika isian lain di tingkat yang sama bernilai salah satu dari ini. */
    public function when(string $field, BackedEnum|string ...$values): self
    {
        $this->when = [
            'field' => $field,
            'values' => array_values(array_map(fn ($value) => (string) ($value instanceof BackedEnum ? $value->value : $value), $values)),
        ];

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'name' => $this->name,
            'label' => __($this->label),
            'help' => $this->help === null ? null : __($this->help),
            'required' => $this->required,
            'default' => $this->emptyValue(),
            'min' => $this->min,
            'max' => $this->max,
            'when' => $this->when,
            'options' => $this->options,
            'fields' => array_map(fn (self $field) => $field->toArray(), $this->fields),
            'kind' => $this->kind,
        ];
    }

    /**
     * Aturan dan nama isian untuk data yang dikirim, termasuk tiap baris repeater.
     *
     * @param  list<self>  $fields
     * @param  array<array-key, mixed>  $data
     * @return array{rules: array<string, list<mixed>>, names: array<string, string>}
     */
    public static function rules(array $fields, array $data, string $prefix = ''): array
    {
        $rules = $names = [];

        foreach ($fields as $field) {
            if (! $field->appliesTo($data)) {
                continue;
            }

            $key = $prefix.$field->name;
            $names[$key] = __($field->label);
            $rules[$key] = [$field->required ? 'required' : 'nullable', ...$field->typeRules()];

            if ($field->type === 'lines') {
                $rules["$key.*"] = ['required', 'string', 'max:500'];
                $names["$key.*"] = __($field->label);
            }

            $items = $data[$field->name] ?? [];

            if ($field->type === 'repeater' && is_array($items)) {
                foreach ($items as $i => $item) {
                    $rules["$key.$i"] = ['array'];
                    $nested = self::rules($field->fields, is_array($item) ? $item : [], "$key.$i.");
                    $rules += $nested['rules'];
                    $names += $nested['names'];
                }
            }
        }

        return ['rules' => $rules, 'names' => $names];
    }

    /**
     * Data lengkap menurut definisi. Isian yang tidak berlaku dikosongkan, yang tidak dikenal dibuang.
     *
     * @param  list<self>  $fields
     * @param  array<array-key, mixed>  $data
     * @return array<string, mixed>
     */
    public static function clean(array $fields, array $data): array
    {
        $clean = [];

        foreach ($fields as $field) {
            $value = $field->appliesTo($data) ? ($data[$field->name] ?? null) : null;

            $clean[$field->name] = match ($field->type) {
                'checkbox' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
                'number' => $value === null ? null : (int) $value,
                'lines', 'vocabularies' => array_values(is_array($value) ? $value : []),
                'repeater' => array_values(array_map(
                    fn (mixed $item) => self::clean($field->fields, is_array($item) ? $item : []),
                    is_array($value) ? $value : [],
                )),
                default => $value,
            };
        }

        return $clean;
    }

    /**
     * Mengisi yang tidak disebut dengan nilai awal form, untuk data yang tidak datang dari form.
     *
     * @param  list<self>  $fields
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    public static function withDefaults(array $fields, array $data): array
    {
        foreach ($fields as $field) {
            $value = $data[$field->name] ?? $field->emptyValue();

            $data[$field->name] = match (true) {
                $value === '' => null,
                $field->type === 'repeater' && is_array($value) => array_map(
                    fn (mixed $item) => self::withDefaults($field->fields, is_array($item) ? $item : []), $value,
                ),
                default => $value,
            };
        }

        return $data;
    }

    /**
     * Semua nilai satu jenis isian, termasuk di dalam repeater. Dipakai untuk mengambil label file dan kosakata.
     *
     * @param  list<self>  $fields
     * @param  array<array-key, mixed>  $values
     * @return list<string>
     */
    public static function collect(array $fields, array $values, string $type): array
    {
        $found = [];

        foreach ($fields as $field) {
            $value = $values[$field->name] ?? null;

            if ($field->type === $type) {
                $found = [...$found, ...array_values(array_filter((array) $value))];
            } elseif ($field->type === 'repeater' && is_array($value)) {
                foreach ($value as $item) {
                    $found = [...$found, ...self::collect($field->fields, is_array($item) ? $item : [], $type)];
                }
            }
        }

        return $found;
    }

    private static function sized(string $type, string $name, string $label, int $max): self
    {
        $field = new self($type, $name, $label);
        $field->max = $max;

        return $field;
    }

    /** @param array<array-key, mixed> $data */
    private function appliesTo(array $data): bool
    {
        return $this->when === null || in_array($data[$this->when['field']] ?? null, $this->when['values'], true);
    }

    private function emptyValue(): mixed
    {
        return $this->default ?? match ($this->type) {
            'checkbox' => false,
            'lines', 'vocabularies', 'repeater' => [],
            'media', 'hidden' => null,
            default => '',
        };
    }

    /** @return list<mixed> */
    private function typeRules(): array
    {
        return match ($this->type) {
            'number' => ['integer', "min:{$this->min}", "max:{$this->max}"],
            'checkbox' => ['boolean'],
            'select' => [Rule::in(array_column($this->options, 'value'))],
            'lines' => ['array', "max:{$this->max}"],
            'repeater' => ['array', "min:{$this->min}", "max:{$this->max}"],
            'media' => ['string', function (string $attribute, mixed $value, Closure $fail): void {
                if (! MediaFile::where('public_id', $value)->where('mime', 'like', $this->kind.'%')->exists()) {
                    $fail(__('This file is no longer available.'));
                }
            }],
            'vocabularies' => ['array', "max:{$this->max}", function (string $attribute, mixed $value, Closure $fail): void {
                $ids = array_unique(array_filter((array) $value, is_string(...)));

                if (Vocabulary::whereIn('public_id', $ids)->count() !== count((array) $value)) {
                    $fail(__('Some words are no longer available.'));
                }
            }],
            default => ['string', "max:{$this->max}"],
        };
    }
}
