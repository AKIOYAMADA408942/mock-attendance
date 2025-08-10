<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Status;

class StatusTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $users = User::select('id')->get();

        foreach($users as $user)
        {
            Status::create([
                'user_id' => $user->id,
                'user_status' => '退勤済',
            ]);
        }
    }
}
