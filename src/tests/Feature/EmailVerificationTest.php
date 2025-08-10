<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\WithFaker;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use DatabaseMigrations;

    //16 メール認証機能

    //会員登録後、認証メールが送信される
    public function test_after_registration_verify_email()
    {
        Notification::fake();
        //メールが送られていないことを確認
        Notification::assertNothingSent();

        $response = $this->post('/register',[
            'name' => 'Test1',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $user = User::where('name','Test1')->first();

        //メール認証誘導画面に遷移するか確認
        $response->assertRedirect('email/verify');
        $response = $this->get('email/verify');
        $response->assertStatus(200);

        //認証メールが送信されたことを確認
        Notification::assertSentTo([$user], \Illuminate\Auth\Notifications\VerifyEmail::class);
    }

    //メール認証誘導画面で「認証はこちらから」ボタンを押下するとメール認証サイトに遷移する。
    public function test_clicking_verify_button_redirect_to_email_verification_site()
    {
        $response = $this->post('/register',[
            'name' => 'Test1',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        //メール認証誘導画面に遷移
        $response->assertRedirect('email/verify');
        $response = $this->get('email/verify');
        $response->assertStatus(200);

        //メール認証のサイト(mailtrap)のリンクがあることを確認
        $response->assertSeeInOrder(['<a','href=','https://mailtrap.io/ja','認証はこちらから','</a>'], false);

    }

    //メール認証サイトのメール認証を完了すると、勤怠登録画面に遷移する
    public function test_completing_email_verify_redirect_to_attendance_registration()
    {
        $response = $this->post('/register',[
            'name' => 'Test1',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);
        
        $user = User::where('name','Test1')->first();

        //メール認証誘導画面に遷移
        $response->assertRedirect('email/verify');
        $response = $this->get('email/verify');
        $response->assertStatus(200);
        $this->assertFalse($user->fresh()->hasVerifiedEmail()); //メール認証していないことを確認

        //メール認証の登録(url　email/verify/{id}/{hash}　に遷移する)
        $url = URL::temporarySignedRoute('verification.verify',now()->addMinutes(60),['id' => $user->id, 'hash'=> sha1($user->email)]);
        $response = $this->get($url);
        $response->assertStatus(302);

        $response->assertRedirect('/attendance?verified=1'); //リダイレクト先を確認
        $response = $this->get('/attendance?verified=1'); //勤怠登録画面へ遷移
        $response->assertStatus(200);
        $this->assertTrue($user->fresh()->hasVerifiedEmail()); //メール認証がされているか確認
    }

}
