<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class LoginUserTest extends TestCase
{
    use DatabaseMigrations;

    //2 ログイン認証機能(一般ユーザー)

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'test4',
            'email' => 'test4@example.com',
            'password' => Hash::make('password'),
        ]);
        $this->user->email_verified_at = now();
        $this->user->update();
    }

    //メールアドレスが未入力の場合、バリデーションメッセージが表示される
    public function test_login_validate_mail()
    {
        $response = $this->get('/login');
        $response->assertStatus(200);

        $response = $this->post('/login', [
            'email' => '',
            'password' => 'password',
        ]);

        $response->assertStatus(302);
        $response->assertInvalid(['email'=>'メールアドレスを入力してください']);
        $this->get('/login')->assertSeeText('メールアドレスを入力してください');
    }
    
    //パスワードが未入力の場合、バリデーションメッセージが表示される
    public function test_login_validate_password()
    {
        $response = $this->post('/login', [
            'email' => 'test4@example.com',
            'password' => '',
        ]);

        $response->assertStatus(302);
        $response->assertInvalid(['password'=>'パスワードを入力してください']);
        $this->get('/login')->assertSeeText('パスワードを入力してください');
    }

    //登録内容と一致しない場合、バリデーションメッセージが表示される
    public function test_login_information_dont_match()
    {
        $response = $this->post('/login', [
            'email' => 'test4@example.com',
            'password' => 'test1234',
        ]);

        $response->assertStatus(302);
        $response->assertInvalid(['email'=>'ログイン情報が登録されていません']);
        $this->get('/login')->assertSeeText('ログイン情報が登録されていません');
    }
}
