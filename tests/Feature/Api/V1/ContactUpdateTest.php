<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactUpdateTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::factory()->create();
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'first_name' => '佐藤',
            'last_name' => '花子',
            'gender' => 2,
            'email' => 'sato@example.com',
            'tel' => '0312345678',
            'address' => '大阪府大阪市北区1-2-3',
            'building' => null,
            'category_id' => $this->category->id,
            'detail' => '交換したいです。',
        ], $overrides);
    }

    public function test_updates_contact_syncs_tags_and_returns_200(): void
    {
        $contact = Contact::factory()->create(['first_name' => '山田']);
        [$removedTag, $keptTag, $addedTag] = Tag::factory()->count(3)->create()->all();
        $contact->tags()->sync([$removedTag->id, $keptTag->id]);

        $response = $this->putJson(
            route('api.v1.contacts.update', $contact),
            $this->validData(['tag_ids' => [$keptTag->id, $addedTag->id]])
        );

        $response->assertOk()
            ->assertJsonPath('data.id', $contact->id)
            ->assertJsonPath('data.first_name', '佐藤')
            ->assertJsonPath('data.category.id', $this->category->id);
        $this->assertEqualsCanonicalizing([$keptTag->id, $addedTag->id], $response->json('data.tags.*.id'));
        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'first_name' => '佐藤',
            'last_name' => '花子',
            'gender' => 2,
            'email' => 'sato@example.com',
            'tel' => '0312345678',
            'address' => '大阪府大阪市北区1-2-3',
            'building' => null,
            'category_id' => $this->category->id,
            'detail' => '交換したいです。',
        ]);
        $this->assertDatabaseMissing('contact_tag', ['contact_id' => $contact->id, 'tag_id' => $removedTag->id]);
        $this->assertDatabaseCount('contact_tag', 2);
    }

    public function test_omitting_tag_ids_removes_all_tags(): void
    {
        $contact = Contact::factory()->create();
        $contact->tags()->sync(Tag::factory()->count(2)->create()->pluck('id'));

        $this->putJson(route('api.v1.contacts.update', $contact), $this->validData())
            ->assertOk()
            ->assertJsonPath('data.tags', []);
        $this->assertDatabaseMissing('contact_tag', ['contact_id' => $contact->id]);
    }

    public function test_invalid_values_return_422_and_keep_contact(): void
    {
        $contact = Contact::factory()->create(['email' => 'yamada@example.com']);

        $this->putJson(route('api.v1.contacts.update', $contact), $this->validData(['email' => 'test']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'メールアドレスはメール形式で入力してください']);
        $this->assertDatabaseHas('contacts', ['id' => $contact->id, 'email' => 'yamada@example.com']);
    }

    public function test_unknown_id_returns_404_with_error_message(): void
    {
        $this->putJson(route('api.v1.contacts.update', 999999), $this->validData())
            ->assertNotFound()
            ->assertExactJson(['error' => 'お問い合わせが見つかりませんでした。']);
    }
}
