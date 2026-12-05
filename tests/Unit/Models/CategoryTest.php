<?php

namespace Tests\Unit\Models;

use App\Models\Category;
use App\Models\Contact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_has_many_contacts(): void
    {
        $category = Category::factory()->create();
        $contacts = Contact::factory()->count(3)->create(['category_id' => $category->id]);
        Contact::factory()->create();

        $category->load('contacts');

        $this->assertCount(3, $category->contacts);
        $this->assertEqualsCanonicalizing(
            $contacts->pluck('id')->all(),
            $category->contacts->pluck('id')->all()
        );
    }
}
