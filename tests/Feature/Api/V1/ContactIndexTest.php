<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_contacts_with_category_tags_and_meta(): void
    {
        $category = Category::factory()->create(['content' => '商品トラブル']);
        $tag = Tag::factory()->create(['name' => '質問']);
        $contact = Contact::factory()->create(['category_id' => $category->id]);
        $contact->tags()->sync([$tag->id]);

        $response = $this->getJson(route('api.v1.contacts.index'));

        $response->assertOk()
            ->assertJsonPath('data.0.id', $contact->id)
            ->assertJsonPath('data.0.category', ['id' => $category->id, 'content' => '商品トラブル'])
            ->assertJsonPath('data.0.tags', [['id' => $tag->id, 'name' => '質問']])
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 1)
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_contacts_are_newest_first(): void
    {
        $older = Contact::factory()->create(['created_at' => '2026-12-01 10:00:00']);
        $newer = Contact::factory()->create(['created_at' => '2026-12-02 10:00:00']);
        $sameTimeAsNewer = Contact::factory()->create(['created_at' => '2026-12-02 10:00:00']);

        $response = $this->getJson(route('api.v1.contacts.index'));

        $this->assertSame([$sameTimeAsNewer->id, $newer->id, $older->id], $response->json('data.*.id'));
    }

    public function test_20_contacts_fit_on_one_page_by_default(): void
    {
        Contact::factory()->count(20)->create();

        $this->getJson(route('api.v1.contacts.index'))
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.last_page', 1);
    }

    public function test_21st_contact_goes_to_second_page(): void
    {
        Contact::factory()->count(21)->create();

        $this->getJson(route('api.v1.contacts.index', ['page' => 2]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.total', 21);
    }

    public function test_per_page_changes_page_size_and_is_kept_in_links(): void
    {
        Contact::factory()->count(7)->create();

        $response = $this->getJson(route('api.v1.contacts.index', ['per_page' => 5]));

        $response->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.last_page', 2);
        $this->assertStringContainsString('per_page=5', $response->json('links.next'));
    }

    public function test_all_conditions_filter_contacts(): void
    {
        $category = Category::factory()->create();
        $otherCategory = Category::factory()->create();
        $matching = [
            'first_name' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'created_at' => '2026-12-01 10:00:00',
        ];
        $contact = Contact::factory()->create($matching);
        Contact::factory()->create(array_merge($matching, ['first_name' => '佐藤']));
        Contact::factory()->create(array_merge($matching, ['gender' => 2]));
        Contact::factory()->create(array_merge($matching, ['category_id' => $otherCategory->id]));
        Contact::factory()->create(array_merge($matching, ['created_at' => '2026-12-02 10:00:00']));

        $response = $this->getJson(route('api.v1.contacts.index', [
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'date' => '2026-12-01',
        ]));

        $this->assertSame([$contact->id], $response->json('data.*.id'));
    }

    public function test_invalid_conditions_return_422_with_messages(): void
    {
        $response = $this->getJson(route('api.v1.contacts.index', [
            'gender' => 0,
            'category_id' => 999999,
            'date' => '2026/12/01',
            'page' => 0,
            'per_page' => 101,
        ]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'gender' => '性別の値が不正です',
                'category_id' => '選択されたカテゴリーが存在しません',
                'date' => '日付の形式が正しくありません',
                'page' => 'ページ番号は1以上の整数で指定してください',
                'per_page' => '1ページあたりの件数は1〜100の整数で指定してください',
            ]);
    }
}
