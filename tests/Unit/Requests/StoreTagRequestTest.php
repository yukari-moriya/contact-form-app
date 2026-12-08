<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\StoreTagRequest;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreTagRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validate(mixed $name): \Illuminate\Validation\Validator
    {
        $request = new StoreTagRequest;

        return Validator::make(['name' => $name], $request->rules(), $request->messages());
    }

    public function test_name_accepts_50_characters(): void
    {
        $this->assertTrue($this->validate(str_repeat('あ', 50))->passes());
    }

    public function test_name_rejects_51_characters(): void
    {
        $validator = $this->validate(str_repeat('あ', 51));

        $this->assertSame('タグ名は50文字以内で入力してください', $validator->errors()->first('name'));
    }

    public function test_name_rejects_empty(): void
    {
        $validator = $this->validate('');

        $this->assertSame('タグ名を入力してください', $validator->errors()->first('name'));
    }

    public function test_name_rejects_existing_name(): void
    {
        Tag::factory()->create(['name' => '要望']);

        $validator = $this->validate('要望');

        $this->assertSame('そのタグ名は既に使用されています', $validator->errors()->first('name'));
    }

    public function test_name_rejects_non_string(): void
    {
        $validator = $this->validate(['要望']);

        $this->assertSame('タグ名は文字列で入力してください', $validator->errors()->first('name'));
    }
}
