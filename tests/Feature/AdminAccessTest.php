<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_authenticated_user_can_view_admin_page(): void
    {
        Category::factory()->create(['content' => '商品の交換について']);
        Tag::factory()->create(['name' => '要望']);

        $response = $this->actingAs(User::factory()->create())->get('/admin');

        $response->assertOk();
        $response->assertViewIs('admin.index');
        $response->assertSee('商品の交換について');
        $response->assertSee('要望');
    }

    public function test_guest_is_redirected_to_login_from_admin_page(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_guest_is_redirected_to_login_from_contact_page(): void
    {
        $contact = Contact::factory()->create();

        $this->get(route('admin.contacts.show', $contact))->assertRedirect('/login');
    }

    public function test_guest_cannot_delete_contact(): void
    {
        $contact = Contact::factory()->create();

        $this->delete(route('admin.contacts.destroy', $contact))->assertRedirect('/login');
        $this->assertModelExists($contact);
    }
}
