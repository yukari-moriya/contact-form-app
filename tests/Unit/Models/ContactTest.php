<?php

namespace Tests\Unit\Models;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_belongs_to_category(): void
    {
        $category = Category::factory()->create();
        $contact = Contact::factory()->create(['category_id' => $category->id]);

        $contact->load('category');

        $this->assertTrue($contact->category->is($category));
    }

    public function test_contact_syncs_multiple_tags(): void
    {
        $contact = Contact::factory()->create();
        $tags = Tag::factory()->count(3)->create();

        $contact->tags()->sync($tags->pluck('id'));

        $this->assertDatabaseCount('contact_tag', 3);
        foreach ($tags as $tag) {
            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $contact->id,
                'tag_id' => $tag->id,
            ]);
        }

        $contact->load('tags');

        $this->assertEqualsCanonicalizing(
            $tags->pluck('id')->all(),
            $contact->tags->pluck('id')->all()
        );
        $this->assertNotNull($contact->tags->first()->pivot->created_at);
        $this->assertNotNull($contact->tags->first()->pivot->updated_at);
    }

    public function test_sync_removes_tags_that_are_not_given(): void
    {
        $contact = Contact::factory()->create();
        $tags = Tag::factory()->count(3)->create();
        $contact->tags()->sync($tags->pluck('id'));

        $contact->tags()->sync([$tags->first()->id]);

        $this->assertDatabaseCount('contact_tag', 1);
        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tags->first()->id,
        ]);
    }

    public function test_gender_is_cast_to_integer(): void
    {
        $contact = new Contact(['gender' => '2']);

        $this->assertSame(2, $contact->gender);
    }
}
