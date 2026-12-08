<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactStoreTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private Collection $tags;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::factory()->create();
        $this->tags = Tag::factory()->count(2)->create();
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => '千駄ヶ谷マンション305',
            'category_id' => $this->category->id,
            'detail' => '商品が届きません。',
            'tag_ids' => $this->tags->pluck('id')->all(),
        ], $overrides);
    }

    public function test_creates_contact_with_tags_and_returns_201(): void
    {
        $response = $this->postJson(route('api.v1.contacts.store'), $this->validData());

        $response->assertCreated()
            ->assertJsonPath('data.first_name', '山田')
            ->assertJsonPath('data.category.id', $this->category->id)
            ->assertJsonCount(2, 'data.tags');
        $contact = Contact::sole();
        $this->assertSame($contact->id, $response->json('data.id'));
        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => '千駄ヶ谷マンション305',
            'category_id' => $this->category->id,
            'detail' => '商品が届きません。',
        ]);
        foreach ($this->tags as $tag) {
            $this->assertDatabaseHas('contact_tag', ['contact_id' => $contact->id, 'tag_id' => $tag->id]);
        }
    }

    public function test_building_and_tag_ids_are_optional(): void
    {
        $data = $this->validData();
        unset($data['building'], $data['tag_ids']);

        $this->postJson(route('api.v1.contacts.store'), $data)
            ->assertCreated()
            ->assertJsonPath('data.building', null)
            ->assertJsonPath('data.tags', []);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_empty_body_returns_422_with_required_messages(): void
    {
        $this->postJson(route('api.v1.contacts.store'), [])
            ->assertUnprocessable()
            ->assertJsonPath('message', '姓を入力してください (and 7 more errors)')
            ->assertJsonValidationErrors([
                'first_name' => '姓を入力してください',
                'last_name' => '名を入力してください',
                'gender' => '性別を選択してください',
                'email' => 'メールアドレスを入力してください',
                'tel' => '電話番号を入力してください',
                'address' => '住所を入力してください',
                'category_id' => 'お問い合わせの種類を選択してください',
                'detail' => 'お問い合わせ内容を入力してください',
            ]);
        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_invalid_values_return_422_with_api_messages(): void
    {
        $response = $this->postJson(route('api.v1.contacts.store'), $this->validData([
            'tel' => '090-1234-5678',
            'gender' => 4,
            'category_id' => $this->category->id + 1,
            'tag_ids' => [$this->tags->max('id') + 1],
        ]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'tel' => '電話番号はハイフンなしの10〜11桁で入力してください',
                'gender' => '性別の値が不正です',
                'category_id' => '選択されたカテゴリーが存在しません',
                'tag_ids.0' => '選択されたタグが存在しません',
            ]);
        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_returns_422_json_without_accept_header(): void
    {
        $response = $this->post(route('api.v1.contacts.store'), []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['first_name' => '姓を入力してください']);
        $this->assertStringContainsString('姓を入力してください', $response->getContent());
    }

    public function test_non_string_values_return_422_with_japanese_messages(): void
    {
        $response = $this->postJson(route('api.v1.contacts.store'), $this->validData([
            'first_name' => 123,
            'tel' => 9012345678,
        ]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'first_name' => '姓は文字列で入力してください',
                'tel' => '電話番号は文字列で入力してください',
            ]);
        $this->assertDatabaseCount('contacts', 0);
    }
}
