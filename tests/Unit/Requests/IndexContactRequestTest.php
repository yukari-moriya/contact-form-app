<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\IndexContactRequest;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class IndexContactRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validate(array $data): \Illuminate\Validation\Validator
    {
        $request = new IndexContactRequest;

        return Validator::make($data, $request->rules(), $request->messages());
    }

    public function test_all_conditions_pass(): void
    {
        $validator = $this->validate([
            'keyword' => '山田',
            'gender' => '1',
            'category_id' => Category::factory()->create()->id,
            'date' => '2026-12-01',
        ]);

        $this->assertTrue($validator->passes());
    }

    public function test_conditions_are_optional(): void
    {
        $this->assertTrue($this->validate([])->passes());
        $this->assertTrue($this->validate([
            'keyword' => null,
            'gender' => null,
            'category_id' => null,
            'date' => null,
        ])->passes());
    }

    #[DataProvider('validGenderProvider')]
    public function test_gender_accepts_0_to_3(string $gender): void
    {
        $this->assertTrue($this->validate(['gender' => $gender])->passes());
    }

    public static function validGenderProvider(): array
    {
        return [['0'], ['1'], ['2'], ['3']];
    }

    #[DataProvider('invalidGenderProvider')]
    public function test_gender_rejects_other_values(string $gender): void
    {
        $validator = $this->validate(['gender' => $gender]);

        $this->assertSame('性別の値が不正です', $validator->errors()->first('gender'));
    }

    public static function invalidGenderProvider(): array
    {
        return [
            '4' => ['4'],
            '数字以外' => ['abc'],
        ];
    }

    public function test_category_id_rejects_nonexistent_id(): void
    {
        $category = Category::factory()->create();

        $validator = $this->validate(['category_id' => $category->id + 1]);

        $this->assertSame('選択されたカテゴリーが存在しません', $validator->errors()->first('category_id'));
    }

    public function test_date_accepts_year_month_day_format(): void
    {
        $this->assertTrue($this->validate(['date' => '2026-11-19'])->passes());
    }

    #[DataProvider('invalidDateProvider')]
    public function test_date_rejects_other_formats(string $date): void
    {
        $validator = $this->validate(['date' => $date]);

        $this->assertSame('日付の形式が正しくありません', $validator->errors()->first('date'));
    }

    public static function invalidDateProvider(): array
    {
        return [
            'スラッシュ区切り' => ['2026/11/19'],
            '区切りなし' => ['20261119'],
            '英語表記' => ['19 November 2026'],
            '時刻つき' => ['2026-11-19 12:00'],
            '存在しない日付' => ['2026-11-31'],
            '日付でない文字' => ['abc'],
        ];
    }

    public function test_keyword_accepts_255_characters_and_rejects_256(): void
    {
        $this->assertTrue($this->validate(['keyword' => str_repeat('あ', 255)])->passes());

        $validator = $this->validate(['keyword' => str_repeat('あ', 256)]);

        $this->assertSame('キーワードは255文字以内で入力してください', $validator->errors()->first('keyword'));
    }

    public function test_keyword_rejects_non_string(): void
    {
        $validator = $this->validate(['keyword' => ['山田']]);

        $this->assertSame('キーワードは文字列で入力してください', $validator->errors()->first('keyword'));
    }
}
