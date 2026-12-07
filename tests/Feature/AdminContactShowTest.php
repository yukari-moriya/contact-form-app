<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminContactShowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create());
    }

    public function test_contact_is_displayed_with_category_and_tags(): void
    {
        $category = Category::factory()->create(['content' => '商品の交換について']);
        $contact = Contact::factory()->for($category)->create([
            'first_name' => '佐々木',
            'last_name' => '健太郎',
            'gender' => 2,
            'email' => 'kentaro@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => '千駄ヶ谷マンション305',
            'detail' => '交換の手順を教えてください。',
        ]);
        $contact->tags()->attach(Tag::factory()->create(['name' => '要望']));

        $response = $this->get(route('admin.contacts.show', $contact));

        $response->assertOk();
        $response->assertViewIs('admin.show');
        $response->assertViewHas('contact', fn (Contact $viewContact) => $viewContact->is($contact));
        $response->assertSeeTextInOrder([
            '佐々木 健太郎',
            '女性',
            'kentaro@example.com',
            '09012345678',
            '東京都渋谷区千駄ヶ谷1-2-3',
            '千駄ヶ谷マンション305',
            '商品の交換について',
            '要望',
            '交換の手順を教えてください。',
        ]);
    }

    public function test_nonexistent_contact_returns_404(): void
    {
        $this->get('/admin/contacts/9999')->assertNotFound();
    }
}
