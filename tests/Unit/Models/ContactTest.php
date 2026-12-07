<?php

namespace Tests\Unit\Models;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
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

    public function test_update_with_tags_updates_attributes_and_replaces_tags(): void
    {
        $contact = Contact::factory()->create(['first_name' => '山田']);
        $tags = Tag::factory()->count(3)->create();
        $contact->tags()->sync([$tags[0]->id, $tags[1]->id]);

        $contact->updateWithTags(['first_name' => '佐藤'], [$tags[1]->id, $tags[2]->id]);

        $this->assertDatabaseHas('contacts', ['id' => $contact->id, 'first_name' => '佐藤']);
        $contact->load('tags');
        $this->assertEqualsCanonicalizing(
            [$tags[1]->id, $tags[2]->id],
            $contact->tags->pluck('id')->all()
        );
    }

    public function test_update_with_tags_removes_all_tags_when_given_none(): void
    {
        $contact = Contact::factory()->create();
        $contact->tags()->sync(Tag::factory()->count(2)->create()->pluck('id'));

        $contact->updateWithTags(['first_name' => '佐藤'], []);

        $this->assertDatabaseMissing('contact_tag', ['contact_id' => $contact->id]);
    }

    public function test_per_page_is_20(): void
    {
        $this->assertSame(20, (new Contact)->getPerPage());
    }

    public function test_gender_is_cast_to_integer(): void
    {
        $contact = new Contact(['gender' => '2']);

        $this->assertSame(2, $contact->gender);
    }

    public function test_to_csv_row_returns_values_in_header_order(): void
    {
        $category = Category::factory()->create(['content' => '商品トラブル']);
        $contact = Contact::factory()->create([
            'category_id' => $category->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 2,
            'email' => 'taro@example.com',
            'tel' => '09012345678',
            'address' => '東京都渋谷区1-2-3',
            'building' => '渋谷ビル101',
            'detail' => '届いた商品が壊れていました',
            'created_at' => '2026-12-01 09:05:03',
        ])->load('category');

        $this->assertSame([
            (string) $contact->id,
            '山田 太郎',
            '女性',
            'taro@example.com',
            '09012345678',
            '東京都渋谷区1-2-3',
            '渋谷ビル101',
            '商品トラブル',
            '届いた商品が壊れていました',
            '2026-12-01 09:05:03',
        ], $contact->toCsvRow());
    }

    #[DataProvider('genderLabelProvider')]
    public function test_to_csv_row_converts_gender_to_label(int $gender, string $label): void
    {
        $contact = Contact::factory()->create(['gender' => $gender])->load('category');

        $this->assertSame($label, $contact->toCsvRow()[2]);
    }

    public static function genderLabelProvider(): array
    {
        return [
            '男性' => [1, '男性'],
            '女性' => [2, '女性'],
            'その他' => [3, 'その他'],
        ];
    }

    public function test_to_csv_row_leaves_building_empty_when_null(): void
    {
        $contact = Contact::factory()->create(['building' => null])->load('category');

        $this->assertSame('', $contact->toCsvRow()[6]);
    }

    #[DataProvider('formulaPrefixProvider')]
    public function test_to_csv_row_prefixes_values_starting_like_formulas(string $prefix): void
    {
        $contact = Contact::factory()->create([
            'first_name' => $prefix.'山田',
            'last_name' => '太郎',
            'address' => $prefix.'東京都',
            'detail' => $prefix.'SUM(A1:A2)',
        ])->load('category');

        $row = $contact->toCsvRow();

        $this->assertSame("'".$prefix.'山田 太郎', $row[1]);
        $this->assertSame("'".$prefix.'東京都', $row[5]);
        $this->assertSame("'".$prefix.'SUM(A1:A2)', $row[8]);
    }

    public static function formulaPrefixProvider(): array
    {
        return [
            '=' => ['='],
            '+' => ['+'],
            '-' => ['-'],
            '@' => ['@'],
        ];
    }

    public function test_to_csv_row_keeps_formula_characters_after_the_first(): void
    {
        $contact = Contact::factory()->create(['detail' => '1+1=2 です'])->load('category');

        $this->assertSame('1+1=2 です', $contact->toCsvRow()[8]);
    }

    public function test_write_csv_starts_with_bom_and_header_and_uses_crlf(): void
    {
        Contact::factory()->create();

        $csv = $this->writtenCsv([]);

        $this->assertStringStartsWith("\u{FEFF}ID,氏名,性別,メール,電話,住所,建物,カテゴリ,内容,作成日時\r\n", $csv);
        $this->assertStringEndsWith("\r\n", $csv);
    }

    public function test_write_csv_writes_all_contacts_newest_first(): void
    {
        $older = Contact::factory()->create(['created_at' => '2026-12-01 10:00:00']);
        $newer = Contact::factory()->create(['created_at' => '2026-12-02 10:00:00']);
        $sameTimeAsNewer = Contact::factory()->create(['created_at' => '2026-12-02 10:00:00']);

        $rows = $this->writtenRows([]);

        $this->assertSame(Contact::CSV_HEADER, $rows[0]);
        $this->assertSame(
            [(string) $sameTimeAsNewer->id, (string) $newer->id, (string) $older->id],
            array_column(array_slice($rows, 1), 0)
        );
    }

    public function test_write_csv_writes_only_contacts_matching_filters(): void
    {
        $male = Contact::factory()->create(['gender' => 1]);
        Contact::factory()->create(['gender' => 2]);

        $rows = $this->writtenRows(['gender' => 1]);

        $this->assertSame([(string) $male->id], array_column(array_slice($rows, 1), 0));
    }

    public function test_write_csv_quotes_commas_double_quotes_and_line_breaks(): void
    {
        Contact::factory()->create(['detail' => "サイズは\"M\",\nです"]);

        $this->assertStringContainsString("\"サイズは\"\"M\"\",\nです\"", $this->writtenCsv([]));
        $this->assertSame("サイズは\"M\",\nです", $this->writtenRows([])[1][8]);
    }

    private function writtenCsv(array $filters): string
    {
        $stream = fopen('php://memory', 'w+');
        Contact::writeCsv($filters, $stream);
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }

    private function writtenRows(array $filters): array
    {
        $stream = fopen('php://memory', 'w+');
        fwrite($stream, substr($this->writtenCsv($filters), strlen("\u{FEFF}")));
        rewind($stream);

        $rows = [];
        while (($row = fgetcsv($stream, escape: '')) !== false) {
            $rows[] = $row;
        }
        fclose($stream);

        return $rows;
    }
}
