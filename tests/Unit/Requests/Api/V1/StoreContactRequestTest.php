<?php

namespace Tests\Unit\Requests\Api\V1;

use App\Http\Requests\Api\V1\StoreContactRequest;
use App\Http\Requests\Api\V1\UpdateContactRequest;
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

    public function test_empty_input_reports_required_messages(): void
    {
        $errors = $this->validate([])->errors();

        $this->assertSame([
            'first_name' => '姓を入力してください',
            'last_name' => '名を入力してください',
            'gender' => '性別を選択してください',
            'email' => 'メールアドレスを入力してください',
            'tel' => '電話番号を入力してください',
            'address' => '住所を入力してください',
            'category_id' => 'お問い合わせの種類を選択してください',
            'detail' => 'お問い合わせ内容を入力してください',
        ], array_map(fn (array $messages) => $messages[0], $errors->toArray()));
    }

    #[DataProvider('invalidValueProvider')]
    public function test_invalid_values_are_rejected(string $field, mixed $value, string $message): void
    {
        $validator = $this->validate($this->validData([$field => $value]));

        $this->assertSame($message, $validator->errors()->first($field));
    }

    public static function invalidValueProvider(): array
    {
        return [
            'メール形式でない' => ['email', 'test', 'メールアドレスはメール形式で入力してください'],
            '電話番号にハイフン' => ['tel', '090-1234-5678', '電話番号はハイフンなしの10〜11桁で入力してください'],
            '電話番号が9桁' => ['tel', '090123456', '電話番号はハイフンなしの10〜11桁で入力してください'],
            '性別が4' => ['gender', 4, '性別の値が不正です'],
            '内容が121文字' => ['detail', str_repeat('あ', 121), 'お問い合わせ内容は120文字以内で入力してください'],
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

    public function test_update_request_has_same_rules_and_messages(): void
    {
        $store = new StoreContactRequest;
        $update = new UpdateContactRequest;

        $this->assertSame($store->rules(), $update->rules());
        $this->assertSame($store->messages(), $update->messages());
    }
}
