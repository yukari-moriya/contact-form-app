<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(User::factory()->create());
    }

    private function createContact(array $attributes = []): Contact
    {
        return Contact::factory()->create(array_merge([
            'first_name' => '高橋',
            'last_name' => '花子',
            'email' => 'hanako@example.com',
        ], $attributes));
    }

    private function searchedIds(array $conditions): array
    {
        $response = $this->get(route('admin.index', $conditions))->assertOk();

        return $response->viewData('contacts')->pluck('id')->all();
    }

    #[DataProvider('matchingKeywordProvider')]
    public function test_keyword_matches_part_of_name_or_email(string $keyword): void
    {
        $target = $this->createContact([
            'first_name' => '佐々木',
            'last_name' => '健太郎',
            'email' => 'kentaro_s@example.com',
        ]);
        $this->createContact();

        $this->assertSame([$target->id], $this->searchedIds(['keyword' => $keyword]));
    }

    public static function matchingKeywordProvider(): array
    {
        return [
            '姓の一部' => ['々木'],
            '名の一部' => ['太郎'],
            'メールの一部' => ['kentaro'],
            '_ を含むメールの一部' => ['ro_s'],
            '半角の空白で区切った姓 名' => ['佐々木 健太郎'],
            '全角の空白で区切った姓 名' => ['佐々木　健太郎'],
            '空白が続く' => ['佐々木  健太郎'],
            '姓とメールの一部' => ['佐々木 kentaro'],
        ];
    }

    #[DataProvider('unmatchedKeywordProvider')]
    public function test_keyword_returns_nothing_when_unmatched(string $keyword): void
    {
        $this->createContact();

        $this->assertSame([], $this->searchedIds(['keyword' => $keyword]));
    }

    public static function unmatchedKeywordProvider(): array
    {
        return [
            'どれにも当たらない語' => ['田中'],
            '% は任意の文字列にならない' => ['h%o'],
            '_ は任意の1文字にならない' => ['ha_ako'],
            '空白なしで続けた姓名' => ['高橋花子'],
            '区切った語の片方が当たらない' => ['高橋 太郎'],
        ];
    }

    #[DataProvider('symbolProvider')]
    public function test_keyword_treats_symbols_literally(string $keyword): void
    {
        $target = $this->createContact(['last_name' => 'A%B_C\\D']);
        $this->createContact();

        $this->assertSame([$target->id], $this->searchedIds(['keyword' => $keyword]));
    }

    public static function symbolProvider(): array
    {
        return [
            'パーセント' => ['%'],
            'アンダースコア' => ['_'],
            'バックスラッシュ' => ['\\'],
        ];
    }

    public function test_gender_filters_contacts(): void
    {
        $this->createContact(['gender' => 1]);
        $female = $this->createContact(['gender' => 2]);
        $this->createContact(['gender' => 3]);

        $this->assertSame([$female->id], $this->searchedIds(['gender' => 2]));
        $this->assertCount(3, $this->searchedIds(['gender' => 0]));
    }

    public function test_category_filters_contacts(): void
    {
        $target = $this->createContact();
        $this->createContact();

        $this->assertSame([$target->id], $this->searchedIds(['category_id' => $target->category_id]));
    }

    public function test_date_filters_contacts_created_on_that_day(): void
    {
        $this->createContact(['created_at' => '2026-11-30 23:59:59']);
        $startOfDay = $this->createContact(['created_at' => '2026-12-01 00:00:00']);
        $endOfDay = $this->createContact(['created_at' => '2026-12-01 23:59:59']);
        $this->createContact(['created_at' => '2026-12-02 00:00:00']);

        $this->assertEqualsCanonicalizing(
            [$startOfDay->id, $endOfDay->id],
            $this->searchedIds(['date' => '2026-12-01'])
        );
    }

    public function test_conditions_are_combined_with_and(): void
    {
        $category = Category::factory()->create();
        $matching = [
            'category_id' => $category->id,
            'gender' => 1,
            'created_at' => '2026-12-01 12:00:00',
        ];
        $target = $this->createContact($matching);
        $this->createContact(array_merge($matching, ['first_name' => '田中', 'email' => 'tanaka@example.com']));
        $this->createContact(array_merge($matching, ['gender' => 2]));
        $this->createContact(array_merge($matching, ['category_id' => Category::factory()->create()->id]));
        $this->createContact(array_merge($matching, ['created_at' => '2026-12-02 12:00:00']));

        $ids = $this->searchedIds([
            'keyword' => '高橋',
            'gender' => 1,
            'category_id' => $category->id,
            'date' => '2026-12-01',
        ]);

        $this->assertSame([$target->id], $ids);
    }

    public function test_empty_search_form_shows_all_contacts(): void
    {
        Contact::factory()->count(3)->create();

        $ids = $this->searchedIds(['keyword' => '', 'gender' => 0, 'category_id' => '', 'date' => '']);

        $this->assertCount(3, $ids);
    }

    public function test_contacts_are_ordered_from_newest(): void
    {
        $oldest = $this->createContact(['created_at' => '2026-12-01 10:00:00']);
        $newest = $this->createContact(['created_at' => '2026-12-03 10:00:00']);
        $sameTimeFirst = $this->createContact(['created_at' => '2026-12-02 10:00:00']);
        $sameTimeSecond = $this->createContact(['created_at' => '2026-12-02 10:00:00']);

        $this->assertSame(
            [$newest->id, $sameTimeSecond->id, $sameTimeFirst->id, $oldest->id],
            $this->searchedIds([])
        );
    }

    public function test_seven_contacts_fit_on_one_page(): void
    {
        Contact::factory()->count(7)->create();

        $contacts = $this->get('/admin')->viewData('contacts');

        $this->assertCount(7, $contacts);
        $this->assertSame(1, $contacts->lastPage());
    }

    public function test_eighth_contact_goes_to_the_second_page(): void
    {
        Contact::factory()->count(8)->create();

        $contacts = $this->get('/admin?page=2')->viewData('contacts');

        $this->assertCount(1, $contacts);
        $this->assertSame(2, $contacts->lastPage());
    }

    public function test_page_links_keep_search_conditions(): void
    {
        Contact::factory()->count(8)->create(['gender' => 1]);

        $this->get('/admin?gender=1')->assertSee('gender=1&amp;page=2', false);
    }

    public function test_invalid_condition_redirects_to_unfiltered_list(): void
    {
        $this->get('/admin?gender=9')->assertRedirect(route('admin.index'));
    }
}
