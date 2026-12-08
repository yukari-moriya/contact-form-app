<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

class Contact extends Model
{
    use HasFactory;

    public const GENDER_LABELS = [
        1 => '男性',
        2 => '女性',
        3 => 'その他',
    ];

    public const CSV_HEADER = ['ID', '氏名', '性別', 'メール', '電話', '住所', '建物', 'カテゴリ', '内容', '作成日時'];

    private const FORMULA_PREFIXES = ['=', '+', '-', '@'];

    protected $fillable = [
        'category_id',
        'first_name',
        'last_name',
        'gender',
        'email',
        'tel',
        'address',
        'building',
        'detail',
    ];

    protected $casts = [
        'gender' => 'integer',
    ];

    protected $perPage = 20;

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->withTimestamps();
    }

    public function scopeSearch(Builder $query, array $filters): void
    {
        if (isset($filters['keyword'])) {
            foreach (preg_split('/\s+/u', $filters['keyword'], -1, PREG_SPLIT_NO_EMPTY) as $word) {
                $pattern = '%'.addcslashes($word, '%_\\').'%';

                $query->where(function (Builder $query) use ($pattern) {
                    $query->where('first_name', 'like', $pattern)
                        ->orWhere('last_name', 'like', $pattern)
                        ->orWhere('email', 'like', $pattern);
                });
            }
        }

        if (! empty($filters['gender'])) {
            $query->where('gender', $filters['gender']);
        }

        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['date'])) {
            $query->whereDate('created_at', $filters['date']);
        }
    }

    public static function createWithTags(array $attributes, array $tagIds): Contact
    {
        return DB::transaction(function () use ($attributes, $tagIds) {
            $contact = static::create($attributes);
            $contact->tags()->sync($tagIds);

            return $contact;
        });
    }

    public function updateWithTags(array $attributes, array $tagIds): void
    {
        DB::transaction(function () use ($attributes, $tagIds) {
            $this->update($attributes);
            $this->tags()->sync($tagIds);
        });
    }

    public function toCsvRow(): array
    {
        $values = [
            $this->id,
            $this->first_name.' '.$this->last_name,
            self::GENDER_LABELS[$this->gender],
            $this->email,
            $this->tel,
            $this->address,
            $this->building ?? '',
            $this->category->content,
            $this->detail,
            $this->created_at->format('Y-m-d H:i:s'),
        ];

        return array_map(fn ($value) => self::escapeFormula((string) $value), $values);
    }

    /**
     * @param  resource  $stream
     */
    public static function writeCsv(array $filters, $stream): void
    {
        fwrite($stream, "\u{FEFF}");
        self::putCsvLine($stream, self::CSV_HEADER);

        $contacts = static::with('category')->search($filters)->latest()->latest('id')->lazy();

        foreach ($contacts as $contact) {
            self::putCsvLine($stream, $contact->toCsvRow());
        }
    }

    /**
     * @param  resource  $stream
     */
    private static function putCsvLine($stream, array $fields): void
    {
        fputcsv($stream, $fields, escape: '', eol: "\r\n");
    }

    private static function escapeFormula(string $value): string
    {
        return in_array(substr($value, 0, 1), self::FORMULA_PREFIXES, true) ? "'".$value : $value;
    }
}
