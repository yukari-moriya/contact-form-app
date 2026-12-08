<?php

namespace Tests\Unit\Requests\Api\V1;

use App\Http\Requests\Api\V1\IndexContactRequest;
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
            'page' => '2',
            'per_page' => '10',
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
            'page' => null,
            'per_page' => null,
        ])->passes());
    }

    #[DataProvider('validGenderProvider')]
    public function test_gender_accepts_1_to_3(string $gender): void
    {
        $this->assertTrue($this->validate(['gender' => $gender])->passes());
    }

    public static function validGenderProvider(): array
    {
        return [['1'], ['2'], ['3']];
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
            '0' => ['0'],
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

    #[DataProvider('validPerPageProvider')]
    public function test_per_page_accepts_1_to_100(string $perPage): void
    {
        $this->assertTrue($this->validate(['per_page' => $perPage])->passes());
    }

    public static function validPerPageProvider(): array
    {
        return [['1'], ['100']];
    }

    #[DataProvider('invalidPerPageProvider')]
    public function test_per_page_rejects_other_values(string $perPage): void
    {
        $validator = $this->validate(['per_page' => $perPage]);

        $this->assertSame('1ページあたりの件数は1〜100の整数で指定してください', $validator->errors()->first('per_page'));
    }

    public static function invalidPerPageProvider(): array
    {
        return [
            '0' => ['0'],
            '101' => ['101'],
            '数字以外' => ['abc'],
        ];
    }

    public function test_page_accepts_1(): void
    {
        $this->assertTrue($this->validate(['page' => '1'])->passes());
    }

    #[DataProvider('invalidPageProvider')]
    public function test_page_rejects_other_values(string $page): void
    {
        $validator = $this->validate(['page' => $page]);

        $this->assertSame('ページ番号は1以上の整数で指定してください', $validator->errors()->first('page'));
    }

    public static function invalidPageProvider(): array
    {
        return [
            '0' => ['0'],
            '数字以外' => ['abc'],
        ];
    }

    public function test_keyword_rejects_non_string(): void
    {
        $validator = $this->validate(['keyword' => ['山田']]);

        $this->assertSame('キーワードは文字列で入力してください', $validator->errors()->first('keyword'));
    }
}
