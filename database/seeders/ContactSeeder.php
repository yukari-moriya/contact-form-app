<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Database\Seeder;

class ContactSeeder extends Seeder
{
    public function run(): void
    {
        $categoryIds = Category::pluck('id');
        $tagIds = Tag::pluck('id');

        Contact::factory()
            ->count(20)
            ->state(fn () => ['category_id' => $categoryIds->random()])
            ->create()
            ->each(fn (Contact $contact) => $contact->tags()->attach(
                $tagIds->random(fake()->numberBetween(1, 3))
            ));
    }
}
