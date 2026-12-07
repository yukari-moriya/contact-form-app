<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagManagementTest extends TestCase
{
    use RefreshDatabase;

    private Tag $tag;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->tag = Tag::factory()->create(['name' => '質問']);
    }

    public function test_edit_page_shows_current_name(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('admin.tags.edit', $this->tag));

        $response->assertOk();
        $response->assertViewIs('admin.tags.edit');
        $response->assertSee('value="質問"', false);
    }

    public function test_tag_is_created_and_redirects_to_admin(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->post(route('admin.tags.store'), ['name' => '要望']);

        $response->assertRedirect('/admin');
        $this->assertDatabaseHas('tags', ['name' => '要望']);
    }

    public function test_tag_is_updated_and_redirects_to_admin(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->put(route('admin.tags.update', $this->tag), ['name' => '要望']);

        $response->assertRedirect('/admin');
        $this->assertSame('要望', $this->tag->fresh()->name);
    }

    public function test_tag_is_deleted_and_redirects_to_admin(): void
    {
        $contact = Contact::factory()->create();
        $contact->tags()->attach($this->tag);

        $response = $this->actingAs(User::factory()->create())
            ->delete(route('admin.tags.destroy', $this->tag));

        $response->assertRedirect('/admin');
        $this->assertModelMissing($this->tag);
        $this->assertDatabaseMissing('contact_tag', ['tag_id' => $this->tag->id]);
        $this->assertModelExists($contact);
    }

    public function test_tag_is_not_created_when_name_is_duplicated(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->from('/admin')
            ->post(route('admin.tags.store'), ['name' => '質問']);

        $response->assertRedirect('/admin');
        $response->assertSessionHasErrors(['name' => 'そのタグ名は既に使用されています']);
        $this->assertDatabaseCount('tags', 1);
    }

    public function test_tag_is_not_updated_when_name_is_empty(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->from(route('admin.tags.edit', $this->tag))
            ->put(route('admin.tags.update', $this->tag), ['name' => '']);

        $response->assertRedirect(route('admin.tags.edit', $this->tag));
        $response->assertSessionHasErrors(['name' => 'タグ名を入力してください']);
        $this->assertSame('質問', $this->tag->fresh()->name);
    }

    public function test_nonexistent_tag_returns_404(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/tags/9999/edit')->assertNotFound();
    }

    public function test_guest_cannot_view_edit_page(): void
    {
        $this->get(route('admin.tags.edit', $this->tag))->assertRedirect('/login');
    }

    public function test_guest_cannot_create_tag(): void
    {
        $this->post(route('admin.tags.store'), ['name' => '要望'])->assertRedirect('/login');
        $this->assertDatabaseMissing('tags', ['name' => '要望']);
    }

    public function test_guest_cannot_update_tag(): void
    {
        $this->put(route('admin.tags.update', $this->tag), ['name' => '要望'])->assertRedirect('/login');
        $this->assertSame('質問', $this->tag->fresh()->name);
    }

    public function test_guest_cannot_delete_tag(): void
    {
        $this->delete(route('admin.tags.destroy', $this->tag))->assertRedirect('/login');
        $this->assertModelExists($this->tag);
    }
}
