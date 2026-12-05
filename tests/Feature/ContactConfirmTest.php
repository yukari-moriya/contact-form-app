<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactConfirmTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private Tag $tag;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->category = Category::factory()->create(['content' => '商品トラブル']);
        $this->tag = Tag::factory()->create(['name' => '不具合報告']);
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
            'detail' => '商品が壊れていました。',
            'tag_ids' => [$this->tag->id],
        ], $overrides);
    }

    public function test_confirm_page_shows_the_input(): void
    {
        $response = $this->post('/contacts/confirm', $this->validData());

        $response->assertOk();
        $response->assertViewIs('contact.confirm');
        $response->assertViewHas('validated', fn ($validated) => $validated['email'] === 'test@example.com');
        $response->assertViewHas('category', fn ($category) => $category->is($this->category));
        $response->assertViewHas('tags', fn ($tags) => $tags->contains($this->tag));
        $response->assertSee('山田 太郎');
        $response->assertSee('男性');
        $response->assertSee('test@example.com');
        $response->assertSee('09012345678');
        $response->assertSee('東京都渋谷区千駄ヶ谷1-2-3');
        $response->assertSee('千駄ヶ谷マンション305');
        $response->assertSee('商品トラブル');
        $response->assertSee('不具合報告');
        $response->assertSee('商品が壊れていました。');
    }

    public function test_confirm_page_is_displayed_without_building_and_tags(): void
    {
        $data = $this->validData(['building' => '']);
        unset($data['tag_ids']);

        $response = $this->post('/contacts/confirm', $data);

        $response->assertOk();
        $response->assertViewIs('contact.confirm');
        $response->assertViewHas('tags', fn ($tags) => $tags->isEmpty());
    }

    public function test_confirm_does_not_save_anything(): void
    {
        $this->post('/contacts/confirm', $this->validData());

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_confirm_redirects_with_errors_when_input_is_empty(): void
    {
        $response = $this->from('/')->post('/contacts/confirm', []);

        $response->assertRedirect('/');
        $response->assertSessionHasErrors([
            'first_name' => '姓を入力してください',
            'last_name' => '名を入力してください',
            'gender' => '性別を選択してください',
            'email' => 'メールアドレスを入力してください',
            'tel' => '電話番号を入力してください',
            'address' => '住所を入力してください',
            'category_id' => 'お問い合わせの種類を選択してください',
            'detail' => 'お問い合わせ内容を入力してください',
        ]);
    }

    public function test_confirm_redirects_with_errors_and_keeps_input_when_values_are_invalid(): void
    {
        $response = $this->from('/')->post('/contacts/confirm', $this->validData([
            'email' => 'test',
            'tel' => '090-1234-5678',
            'detail' => str_repeat('あ', 121),
        ]));

        $response->assertRedirect('/');
        $response->assertSessionHasErrors([
            'email' => 'メールアドレスはメール形式で入力してください',
            'tel' => '電話番号はハイフンなしの10〜11桁で入力してください',
            'detail' => 'お問い合わせ内容は120文字以内で入力してください',
        ]);
        $response->assertSessionHasInput('first_name', '山田');
        $response->assertSessionHasInput('email', 'test');
    }
}
