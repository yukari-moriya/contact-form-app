<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminContactDestroyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create());
    }

    public function test_contact_is_deleted_and_redirects_to_admin(): void
    {
        $contact = Contact::factory()->create();
        $otherContact = Contact::factory()->create();
        $tag = Tag::factory()->create();
        $contact->tags()->attach($tag);

        $response = $this->delete(route('admin.contacts.destroy', $contact));

        $response->assertRedirect('/admin');
        $this->assertModelMissing($contact);
        $this->assertDatabaseMissing('contact_tag', ['contact_id' => $contact->id]);
        $this->assertModelExists($otherContact);
        $this->assertModelExists($tag);
    }

    public function test_deleting_nonexistent_contact_returns_404(): void
    {
        $this->delete('/admin/contacts/9999')->assertNotFound();
    }
}
