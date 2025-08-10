<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\Admin;
use Illuminate\Support\Facades\Hash;

class LoginAdminTest extends TestCase
{
    use DatabaseMigrations;

    //3 ログイン認証機能(管理者)

    //ユーザー登録が共通
      protected function setUp(): void
    {
        parent::setUp();

        $this->user = Admin::create([
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
        ]);
    }

   //メールアドレスが未入力の場合、バリデーションメッセージが表示される
    public function test_login_validate_mail()
    {
        $response = $this->get('/admin/login');
        $response->assertStatus(200);

        $response = $this->post('/admin/login', [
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
        $response = $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => '',
        ]);

        $response->assertStatus(302);
        $response->assertInvalid(['password'=>'パスワードを入力してください']);
        $this->get('/login')->assertSeeText('パスワードを入力してください');
    }

    //登録内容と一致しない場合、バリデーションメッセージが表示される
    public function test_login_information_dont_match()
    {
        $response = $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'test1234',
        ]);

        $response->assertStatus(302);
        $response->assertInvalid(['email'=>'ログイン情報が登録されていません']);
        $this->get('/login')->assertSeeText('ログイン情報が登録されていません');
    }
}
