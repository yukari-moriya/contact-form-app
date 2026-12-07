<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ContactExportTest extends TestCase
{
    use RefreshDatabase;

    private function exportedRows(TestResponse $response): array
    {
        $stream = fopen('php://memory', 'w+');
        fwrite($stream, substr($response->streamedContent(), strlen("\u{FEFF}")));
        rewind($stream);

        $rows = [];
        while (($row = fgetcsv($stream, escape: '')) !== false) {
            $rows[] = $row;
        }
        fclose($stream);

        return $rows;
    }

    private function exportedIds(array $conditions): array
    {
        $response = $this->get(route('contact.export', $conditions))->assertOk();

        return array_map('intval', array_column(array_slice($this->exportedRows($response), 1), 0));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('contact.export'))->assertRedirect(route('login'));
    }

    public function test_admin_downloads_csv_with_bom_and_header(): void
    {
        $this->actingAs(User::factory()->create());
        $this->travelTo(Carbon::parse('2026-12-07 15:30:00'));
        Contact::factory()->create();

        $response = $this->get(route('contact.export'));

        $response->assertOk()
            ->assertDownload('contacts_20261207_153000.csv')
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringStartsWith(
            "\u{FEFF}ID,氏名,性別,メール,電話,住所,建物,カテゴリ,内容,作成日時\r\n",
            $response->streamedContent()
        );
    }

    public function test_without_conditions_exports_all_contacts_newest_first(): void
    {
        $this->actingAs(User::factory()->create());
        $older = Contact::factory()->create(['created_at' => '2026-12-01 10:00:00']);
        $newer = Contact::factory()->create(['created_at' => '2026-12-02 10:00:00']);
        $sameTimeAsNewer = Contact::factory()->create(['created_at' => '2026-12-02 10:00:00']);

        $this->assertSame(
            [$sameTimeAsNewer->id, $newer->id, $older->id],
            $this->exportedIds([])
        );
    }

    public function test_all_conditions_filter_exported_contacts(): void
    {
        $this->actingAs(User::factory()->create());
        $category = Category::factory()->create();
        $otherCategory = Category::factory()->create();
        $matching = [
            'first_name' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'created_at' => '2026-12-01 10:00:00',
        ];
        $target = Contact::factory()->create($matching);
        Contact::factory()->create(array_merge($matching, ['first_name' => '佐藤']));
        Contact::factory()->create(array_merge($matching, ['gender' => 2]));
        Contact::factory()->create(array_merge($matching, ['category_id' => $otherCategory->id]));
        Contact::factory()->create(array_merge($matching, ['created_at' => '2026-12-02 10:00:00']));

        $this->assertSame([$target->id], $this->exportedIds([
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'date' => '2026-12-01',
        ]));
    }

    public function test_page_parameter_is_ignored_and_all_matching_contacts_are_exported(): void
    {
        $this->actingAs(User::factory()->create());
        Contact::factory()->count(8)->create();

        $this->assertCount(8, $this->exportedIds(['page' => 2]));
    }

    public function test_invalid_conditions_redirect_to_admin_index(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('contact.export', ['gender' => 9]))->assertRedirect(route('admin.index'));
    }
}
