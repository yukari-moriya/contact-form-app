<?php

namespace Tests\Feature\Api\V1;

use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactDestroyTest extends TestCase
{
    use RefreshDatabase;

    public function test_deletes_contact_and_its_tags_and_returns_204(): void
    {
        $contact = Contact::factory()->create();
        $contact->tags()->sync(Tag::factory()->count(2)->create()->pluck('id'));
        $otherContact = Contact::factory()->create();

        $this->deleteJson(route('api.v1.contacts.destroy', $contact))->assertNoContent();

        $this->assertModelMissing($contact);
        $this->assertModelExists($otherContact);
        $this->assertDatabaseMissing('contact_tag', ['contact_id' => $contact->id]);
    }

    public function test_unknown_id_returns_404_with_error_message(): void
    {
        $this->deleteJson(route('api.v1.contacts.destroy', 999999))
            ->assertNotFound()
            ->assertExactJson(['error' => 'お問い合わせが見つかりませんでした。']);
    }
}
