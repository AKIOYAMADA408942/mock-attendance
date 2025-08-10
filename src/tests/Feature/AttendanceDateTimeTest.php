<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\WithFaker;
use App\Models\User;
use App\Models\Status;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use Tests\TestCase;

class AttendanceDateTimeTest extends TestCase
{
    use DatabaseMigrations;

    // 4　日時取得機能

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'test4',
            'email' => 'test4@example.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);
        $this->user->email_verified_at = now();
        $this->user->update();

        $this->status = Status::create([
            'user_id' => $this->user->id,
            'user_status' => '勤務外',
        ]);
    }

    //現在の日時情報がUIと同じ形式で出力されている
    public function test_correct_date_time()
    {
        $time = Carbon::now()->format('H:i');
        $date = Carbon::now()->isoFormat('Y年M月D日(dd)');
        $response = $this->actingAs($this->user)->get('/attendance');
        $response->assertStatus(200);

        $response->assertSeeText($date);
        $response->assertSeeText($time);
    }
}
