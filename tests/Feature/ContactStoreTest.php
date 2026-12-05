<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactStoreTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->category = Category::factory()->create();
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 2,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => '千駄ヶ谷マンション305',
            'category_id' => $this->category->id,
            'detail' => '商品が壊れていました。',
        ], $overrides);
    }

    public function test_contact_is_saved_with_tags_and_redirects_to_thanks(): void
    {
        $tags = Tag::factory()->count(2)->create();

        $response = $this->post('/contacts', $this->validData(['tag_ids' => $tags->pluck('id')->all()]));

        $response->assertRedirect('/thanks');
        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseHas('contacts', [
            'category_id' => $this->category->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 2,
            'email' => 'test@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => '千駄ヶ谷マンション305',
            'detail' => '商品が壊れていました。',
        ]);
        $this->assertDatabaseCount('contact_tag', 2);
        foreach ($tags as $tag) {
            $this->assertDatabaseHas('contact_tag', ['tag_id' => $tag->id]);
        }
    }

    public function test_contact_is_saved_without_tags_and_building(): void
    {
        $response = $this->post('/contacts', $this->validData(['building' => '']));

        $response->assertRedirect('/thanks');
        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseHas('contacts', ['email' => 'test@example.com', 'building' => null]);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_nothing_is_saved_when_input_is_invalid(): void
    {
        $response = $this->from('/')->post('/contacts', $this->validData(['detail' => str_repeat('あ', 121)]));

        $response->assertRedirect('/');
        $response->assertSessionHasErrors(['detail' => 'お問い合わせ内容は120文字以内で入力してください']);
        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_nothing_is_saved_when_tag_does_not_exist(): void
    {
        $tag = Tag::factory()->create();

        $response = $this->from('/')->post('/contacts', $this->validData(['tag_ids' => [$tag->id, $tag->id + 1]]));

        $response->assertRedirect('/');
        $response->assertSessionHasErrors(['tag_ids.1' => '選択されたタグが存在しません']);
        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }
}
