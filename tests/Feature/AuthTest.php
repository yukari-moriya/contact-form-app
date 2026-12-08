<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function registerData(array $overrides = []): array
    {
        return array_merge([
            'name' => '山田 太郎',
            'email' => 'admin@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ], $overrides);
    }

    public function test_login_page_is_displayed(): void
    {
        $this->get('/login')->assertOk()->assertViewIs('auth.login');
    }

    public function test_register_page_is_displayed(): void
    {
        $this->get('/register')->assertOk()->assertViewIs('auth.register');
    }

    public function test_user_can_register_and_is_redirected_to_admin(): void
    {
        $response = $this->post('/register', $this->registerData());

        $response->assertRedirect('/admin');
        $this->assertAuthenticated();
        $user = User::firstWhere('email', 'admin@example.com');
        $this->assertSame('山田 太郎', $user->name);
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_password_with_eight_characters_is_accepted(): void
    {
        $this->post('/register', $this->registerData(['password' => '12345678', 'password_confirmation' => '12345678']))
            ->assertRedirect('/admin');
    }

    /**
     * @dataProvider invalidRegisterProvider
     */
    public function test_register_rejects_invalid_input(array $overrides, string $field, string $message): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $response = $this->post('/register', $this->registerData($overrides));

        $response->assertSessionHasErrors([$field => $message]);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public static function invalidRegisterProvider(): array
    {
        return [
            'name is empty' => [['name' => ''], 'name', 'お名前を入力してください'],
            'name is not a string' => [['name' => ['山田']], 'name', 'お名前は文字列で入力してください'],
            'email is empty' => [['email' => ''], 'email', 'メールアドレスを入力してください'],
            'email is not an address' => [['email' => 'test'], 'email', 'メールアドレスはメール形式で入力してください'],
            'email is already registered' => [['email' => 'taken@example.com'], 'email', 'そのメールアドレスは既に登録されています'],
            'password is empty' => [['password' => '', 'password_confirmation' => ''], 'password', 'パスワードを入力してください'],
            'password has seven characters' => [['password' => '1234567', 'password_confirmation' => '1234567'], 'password', 'パスワードは8文字以上で入力してください'],
            'password confirmation does not match' => [['password_confirmation' => 'different'], 'password', 'パスワードと一致しません'],
            'password is not a string' => [['password' => ['password1'], 'password_confirmation' => ['password1']], 'password', 'パスワードは文字列で入力してください'],
        ];
    }

    public function test_user_can_login_and_is_redirected_to_admin(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $response->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);

        $response->assertSessionHasErrors(['email' => 'ログイン情報が登録されていません']);
        $this->assertGuest();
    }

    /**
     * @dataProvider invalidLoginProvider
     */
    public function test_login_rejects_invalid_input(array $input, string $field, string $message): void
    {
        $this->post('/login', $input)->assertSessionHasErrors([$field => $message]);
        $this->assertGuest();
    }

    public static function invalidLoginProvider(): array
    {
        return [
            'email is empty' => [['email' => '', 'password' => 'password'], 'email', 'メールアドレスを入力してください'],
            'email is not an address' => [['email' => 'test', 'password' => 'password'], 'email', 'メールアドレスはメール形式で入力してください'],
            'password is empty' => [['email' => 'admin@example.com', 'password' => ''], 'password', 'パスワードを入力してください'],
            'password is not a string' => [['email' => 'admin@example.com', 'password' => ['password']], 'password', 'パスワードは文字列で入力してください'],
        ];
    }

    public function test_login_is_throttled_on_the_sixth_failed_attempt(): void
    {
        $user = User::factory()->create();
        $input = ['email' => $user->email, 'password' => 'wrong-password'];

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', $input)->assertSessionHasErrors(['email' => 'ログイン情報が登録されていません']);
        }

        $response = $this->post('/login', $input);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('ログインの試行回数が多すぎます', session('errors')->first('email'));
    }

    public function test_authenticated_user_is_redirected_from_login_page_to_admin(): void
    {
        $this->actingAs(User::factory()->create())->get('/login')->assertRedirect('/admin');
    }

    public function test_user_can_logout_and_is_redirected_to_login(): void
    {
        $response = $this->actingAs(User::factory()->create())->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }
}
