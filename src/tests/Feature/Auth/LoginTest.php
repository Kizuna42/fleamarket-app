<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password123')
        ]);
    }

    public function test_メールアドレスが未入力の場合バリデーションメッセージが表示される()
    {
        $response = $this->post('/login', [
            'password' => 'password123'
        ]);

        $response->assertSessionHasErrors(['email']);
        $response->assertStatus(302);
    }

    public function test_パスワードが未入力の場合バリデーションメッセージが表示される()
    {
        $response = $this->post('/login', [
            'email' => 'test@example.com'
        ]);

        $response->assertSessionHasErrors(['password']);
        $response->assertStatus(302);
    }

    public function test_入力情報が間違っている場合バリデーションメッセージが表示される()
    {
        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'wrongpassword'
        ]);

        $response->assertSessionHasErrors();
        $response->assertStatus(302);
    }

    public function test_正しい情報が入力された場合ログイン処理が実行される()
    {
        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password123'
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/');
    }

    public function test_失敗が続いた場合は一定時間ログインを制限する(): void
    {
        $credentials = ['email' => $this->user->email, 'password' => 'password123'];
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['password' => 'wrongpassword'] + $credentials)
                ->assertSessionHasErrors('email');
        }
        $this->post('/login', $credentials)->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/login', $credentials)->assertRedirect('/');
        $this->assertAuthenticatedAs($this->user);
    }
}
