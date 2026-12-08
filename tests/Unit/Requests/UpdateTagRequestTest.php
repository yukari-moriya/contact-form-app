<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\UpdateTagRequest;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UpdateTagRequestTest extends TestCase
{
    use RefreshDatabase;

    private Tag $tag;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tag = Tag::factory()->create(['name' => '質問']);
    }

    private function validate(mixed $name): \Illuminate\Validation\Validator
    {
        $request = UpdateTagRequest::create('/admin/tags/'.$this->tag->id, 'PUT');
        $route = (new Route('PUT', '/admin/tags/{tag}', []))->bind($request);
        $route->setParameter('tag', $this->tag);
        $request->setRouteResolver(fn () => $route);

        return Validator::make(['name' => $name], $request->rules(), $request->messages());
    }

    public function test_name_accepts_current_name(): void
    {
        $this->assertTrue($this->validate('質問')->passes());
    }

    public function test_name_rejects_name_of_another_tag(): void
    {
        Tag::factory()->create(['name' => '要望']);

        $validator = $this->validate('要望');

        $this->assertSame('そのタグ名は既に使用されています', $validator->errors()->first('name'));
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

    public function test_name_rejects_non_string(): void
    {
        $validator = $this->validate(['要望']);

        $this->assertSame('タグ名は文字列で入力してください', $validator->errors()->first('name'));
    }
}
