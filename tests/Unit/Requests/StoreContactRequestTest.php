<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\StoreContactRequest;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StoreContactRequestTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private Tag $tag;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::factory()->create();
        $this->tag = Tag::factory()->create();
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => '千駄ヶ谷マンション305',
            'category_id' => $this->category->id,
            'detail' => '商品について質問があります。',
            'tag_ids' => [$this->tag->id],
        ], $overrides);
    }

    private function validate(array $data): \Illuminate\Validation\Validator
    {
        $request = new StoreContactRequest;

        return Validator::make($data, $request->rules(), $request->messages());
    }

    private function emailOfLength(int $length): string
    {
        $domainLength = $length - 65;
        $labels = [];

        while ($domainLength > 0) {
            $labelLength = min(50, $domainLength);
            $labels[] = str_repeat('b', $labelLength);
            $domainLength -= $labelLength + 1;
        }

        return str_repeat('a', 64).'@'.implode('.', $labels);
    }

    public function test_valid_data_passes(): void
    {
        $this->assertTrue($this->validate($this->validData())->passes());
    }

    public function test_building_and_tag_ids_are_optional(): void
    {
        $data = $this->validData();
        unset($data['building'], $data['tag_ids']);

        $this->assertTrue($this->validate($data)->passes());
    }

    public function test_multiple_tags_pass(): void
    {
        $tags = Tag::factory()->count(2)->create();

        $validator = $this->validate($this->validData(['tag_ids' => $tags->pluck('id')->all()]));

        $this->assertTrue($validator->passes());
    }

    public function test_empty_input_reports_required_errors(): void
    {
        $errors = $this->validate([])->errors();

        $this->assertEqualsCanonicalizing(
            ['first_name', 'last_name', 'gender', 'email', 'tel', 'address', 'category_id', 'detail'],
            $errors->keys()
        );
        $this->assertSame('姓を入力してください', $errors->first('first_name'));
        $this->assertSame('性別を選択してください', $errors->first('gender'));
    }

    #[DataProvider('validTelProvider')]
    public function test_tel_accepts_10_and_11_digits(string $tel): void
    {
        $this->assertTrue($this->validate($this->validData(['tel' => $tel]))->passes());
    }

    public static function validTelProvider(): array
    {
        return [
            '10桁' => ['0312345678'],
            '11桁' => ['09012345678'],
        ];
    }

    #[DataProvider('invalidTelProvider')]
    public function test_tel_rejects_invalid_format(string $tel): void
    {
        $validator = $this->validate($this->validData(['tel' => $tel]));

        $this->assertTrue($validator->fails());
        $this->assertSame('電話番号はハイフンなしの10〜11桁で入力してください', $validator->errors()->first('tel'));
    }

    public static function invalidTelProvider(): array
    {
        return [
            '9桁' => ['090123456'],
            '12桁' => ['090123456789'],
            'ハイフンあり' => ['090-1234-5678'],
            '数字以外' => ['090abcd5678'],
        ];
    }

    public function test_detail_accepts_120_characters(): void
    {
        $this->assertTrue($this->validate($this->validData(['detail' => str_repeat('あ', 120)]))->passes());
    }

    public function test_detail_rejects_121_characters(): void
    {
        $validator = $this->validate($this->validData(['detail' => str_repeat('あ', 121)]));

        $this->assertSame('お問い合わせ内容は120文字以内で入力してください', $validator->errors()->first('detail'));
    }

    public function test_detail_rejects_empty(): void
    {
        $validator = $this->validate($this->validData(['detail' => '']));

        $this->assertSame('お問い合わせ内容を入力してください', $validator->errors()->first('detail'));
    }

    #[DataProvider('textFieldProvider')]
    public function test_text_fields_accept_255_characters_and_reject_256(string $field): void
    {
        $this->assertTrue($this->validate($this->validData([$field => str_repeat('あ', 255)]))->passes());
        $this->assertTrue($this->validate($this->validData([$field => str_repeat('あ', 256)]))->errors()->has($field));
    }

    public static function textFieldProvider(): array
    {
        return [
            '姓' => ['first_name'],
            '名' => ['last_name'],
            '住所' => ['address'],
            '建物名' => ['building'],
        ];
    }

    public function test_email_accepts_255_characters_and_rejects_256(): void
    {
        $this->assertTrue($this->validate($this->validData(['email' => $this->emailOfLength(255)]))->passes());
        $this->assertTrue($this->validate($this->validData(['email' => $this->emailOfLength(256)]))->errors()->has('email'));
    }

    public function test_email_rejects_invalid_format(): void
    {
        $validator = $this->validate($this->validData(['email' => 'test']));

        $this->assertSame('メールアドレスはメール形式で入力してください', $validator->errors()->first('email'));
    }

    #[DataProvider('validGenderProvider')]
    public function test_gender_accepts_1_2_3(int $gender): void
    {
        $this->assertTrue($this->validate($this->validData(['gender' => $gender]))->passes());
    }

    public static function validGenderProvider(): array
    {
        return [[1], [2], [3]];
    }

    #[DataProvider('invalidGenderProvider')]
    public function test_gender_rejects_other_values(int|string $gender): void
    {
        $validator = $this->validate($this->validData(['gender' => $gender]));

        $this->assertSame('性別の値が不正です', $validator->errors()->first('gender'));
    }

    public static function invalidGenderProvider(): array
    {
        return [
            '0' => [0],
            '4' => [4],
            '数字以外' => ['abc'],
        ];
    }

    public function test_category_id_rejects_nonexistent_id(): void
    {
        $validator = $this->validate($this->validData(['category_id' => $this->category->id + 1]));

        $this->assertSame('選択されたカテゴリーが存在しません', $validator->errors()->first('category_id'));
    }

    public function test_tag_ids_rejects_nonexistent_id(): void
    {
        $validator = $this->validate($this->validData(['tag_ids' => [$this->tag->id, $this->tag->id + 1]]));

        $this->assertSame('選択されたタグが存在しません', $validator->errors()->first('tag_ids.1'));
    }

    #[DataProvider('stringFieldProvider')]
    public function test_non_string_values_are_rejected_with_japanese_messages(string $field, string $message): void
    {
        foreach ([12345, ['山田']] as $value) {
            $validator = $this->validate($this->validData([$field => $value]));

            $this->assertSame($message, $validator->errors()->first($field));
        }
    }

    public static function stringFieldProvider(): array
    {
        return [
            '姓' => ['first_name', '姓は文字列で入力してください'],
            '名' => ['last_name', '名は文字列で入力してください'],
            'メールアドレス' => ['email', 'メールアドレスは文字列で入力してください'],
            '電話番号' => ['tel', '電話番号は文字列で入力してください'],
            '住所' => ['address', '住所は文字列で入力してください'],
            '建物名' => ['building', '建物名は文字列で入力してください'],
            'お問い合わせ内容' => ['detail', 'お問い合わせ内容は文字列で入力してください'],
        ];
    }
}
