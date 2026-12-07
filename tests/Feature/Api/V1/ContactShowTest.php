<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_contact_with_category_and_tags(): void
    {
        $category = Category::factory()->create(['content' => '商品トラブル']);
        $tag = Tag::factory()->create(['name' => '質問']);
        $contact = Contact::factory()->create([
            'category_id' => $category->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 2,
            'email' => 'yamada@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => null,
            'detail' => '商品が届きません。',
            'created_at' => '2026-12-07 15:30:00',
            'updated_at' => '2026-12-07 15:30:00',
        ]);
        $contact->tags()->sync([$tag->id]);

        $response = $this->getJson(route('api.v1.contacts.show', $contact));

        $response->assertOk()->assertExactJson([
            'data' => [
                'id' => $contact->id,
                'category' => ['id' => $category->id, 'content' => '商品トラブル'],
                'first_name' => '山田',
                'last_name' => '太郎',
                'gender' => 2,
                'email' => 'yamada@example.com',
                'tel' => '09012345678',
                'address' => '東京都渋谷区千駄ヶ谷1-2-3',
                'building' => null,
                'detail' => '商品が届きません。',
                'tags' => [['id' => $tag->id, 'name' => '質問']],
                'created_at' => '2026-12-07T15:30:00+09:00',
                'updated_at' => '2026-12-07T15:30:00+09:00',
            ],
        ]);
        $this->assertSame(
            ['id', 'category', 'first_name', 'last_name', 'gender', 'email', 'tel', 'address', 'building', 'detail', 'tags', 'created_at', 'updated_at'],
            array_keys($response->json('data'))
        );
    }

    public function test_japanese_is_output_without_escaping(): void
    {
        $contact = Contact::factory()->create(['first_name' => '山田']);

        $response = $this->getJson(route('api.v1.contacts.show', $contact));

        $this->assertStringContainsString('"first_name":"山田"', $response->getContent());
    }

    public function test_unknown_id_returns_404_with_error_message(): void
    {
        $response = $this->getJson(route('api.v1.contacts.show', 999999));

        $response->assertNotFound()
            ->assertExactJson(['error' => 'お問い合わせが見つかりませんでした。']);
        $this->assertStringContainsString('お問い合わせが見つかりませんでした。', $response->getContent());
    }
}
