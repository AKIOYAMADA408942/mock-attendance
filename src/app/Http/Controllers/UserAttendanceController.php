<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Status;
use App\Models\Rest;
use App\Models\Attendance;
use App\Models\AttendanceApplication;
use App\Models\RestApplication;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\AttendanceRequest;


class UserAttendanceController extends Controller
{
    public function registerAttendanceView()
    {
        $user_id = Auth::id();
        $status = Status::where('user_id',$user_id)->first();
        $date = Carbon::now();
        
        $today = $date->toDateString();
        $has_today_attendance = Attendance::where('user_id',$user_id)->where('date',$today)->exists();

        if($status->user_status === '退勤済' && !$has_today_attendance)
        {
            $status->user_status = '勤務外';
            $status->update();
        }

        return view('user.attendance', compact('date','status'));
    }

    public function startWork()
    {
        $attendance = Attendance::create([
            'user_id' => Auth::id(),
            'date' => Carbon::now()->toDateString(),
            'work_start' => Carbon::now()->format('H:i'),
        ]);

        $status = Status::where('user_id',Auth::id())->first();
        $status->user_status = '出勤中';
        $status->attendance_id = $attendance->id;
        $status->update();

        return redirect('/attendance');
    }

    public function startRest()
    {
        $status = Status::where('user_id',Auth::id())->first();

        $rest = Rest::create([
            'user_id' => Auth::id(),
            'attendance_id' => $status->attendance_id,
            'resting_start' => Carbon::now()->format('H:i'),
        ]);

        $status->user_status = '休憩中';
        $status->rest_id = $rest->id;
        $status->update();

        return redirect('attendance');
    }

    public function endRest()
    {
        $status = Status::where('user_id',Auth::id())->first();
        $attendance = Attendance::find($status->attendance_id);
        $rest = Rest::find($status->rest_id);

        //休憩時刻の打刻
        $rest->resting_end = Carbon::now()->format('H:i');
        $rest->update();

        //休憩時間計算
        $rest_end = new Carbon($rest->resting_end);
        $rest_start = new Carbon($rest->resting_start);
        $rest_add_time = $rest_start->diff($rest_end)->format('%H:%I');

        //休憩時間をテーブルに保存
        if(!$attendance->resting_time)
        {
            $attendance->resting_time = $rest_add_time;
            $attendance->update();
        } else {
            $rest_time = new Carbon($attendance->resting_time);
            $rest_add_time = new Carbon($rest_add_time);
            $attendance->resting_time = $rest_time->addHours($rest_add_time->format('H'))->addMinutes($rest_add_time->format('i'))->format('H:i:s');
            $attendance->update();
        }

        // statusの変更
        $status->user_status = '出勤中';
        $status->rest_id = null;
        $status->update();

        return redirect('/attendance');
    }

    public function endWork()
    {
        $status = Status::where('user_id',Auth::id())->first();
        $attendance = Attendance::find($status->attendance_id);

        $attendance->work_end = Carbon::now()->format('H:i');
        $attendance->update();

        $status->attendance_id = null;
        $status->user_status = '退勤済';
        $status->update();

        return redirect('/attendance');
    }

    public function index(Request $request)
    {
        if(empty($request->search_date)) {
            $search_date = Carbon::now();
        } else {
            $search_date = new Carbon($request->search_date);
        }

        $search_month = [
            'next_month' => $search_date->copy()->addMonthsNoOverflow(1)->format('Y-m'),
            'search_month' => $search_date->copy()->format('Y-m'),
            'month' => $search_date->copy()->format('Y/m'),
            'last_month' => $search_date->copy()->subMonthsNoOverflow(1)->format('Y-m'),
        ];
        
        $days_in_month = $search_date->daysInMonth;
        $date = $search_date->copy()->startOfMonth();

        for($i=1; $i<=$days_in_month; $i++)
        {
            $search_day = $date->copy()->isoFormat('Y-M-D');
            $attendance = Attendance::where('user_id',Auth::id())->where('date',$search_day)->first();

            if($attendance !== null)
            {
                //勤務時間の計算
                $work_end = new Carbon($attendance->work_end);
                $work_start = new Carbon($attendance->work_start);
                $work_time = new Carbon($work_start->diff($work_end)->format('%H:%I'));
                $resting_time = new Carbon($attendance->resting_time);
                if($attendance->resting_time === null){
                    $work_time = $work_time->format('H:i');
                }else{
                    $work_time = $work_time->diff($resting_time)->format('%H:%I');
                }


                $attendances[] = [
                    'date_iso_format' => $date->copy()->isoFormat('MM/DD(ddd)'),
                    'work_start' => $attendance->work_start === null? null : $work_start->toTimeString('minute'),
                    'work_end' => $attendance->work_end === null? null : $work_end->toTimeString('minute'),
                    'resting_time' => $attendance->resting_time === null? null : $resting_time->toTimeString('minute'),
                    'work_time' => $attendance->work_end === null || $attendance->work_start === null? null : $work_time,
                    'id' => $attendance->id,
                    'date' => $date->copy()->format('Y-m-d'),
                ];
            } else {
                $attendances[] =[
                    'date_iso_format' => $date->copy()->isoFormat('MM/DD(ddd)'),
                    'work_start' => '',
                    'work_end' => '',
                    'resting_time' => '',
                    'work_time' => '',
                    'id' => '0',
                    'date' => $date->copy()->format('Y-m-d'),
                ];
            }
            $date->addDay();
        }
        return view('user.index-attendance',compact('attendances','search_month'));
    }
    
    public function show(Request $request)
    {
        $date = new Carbon($request->date);
        $id = $request->route('id');
        
        //申請がある場合
        $application = AttendanceApplication::where('attendance_id', $id)->exists();
        
        if($application)
        {
            $attendance = AttendanceApplication::where('attendance_id', $id)->first();

            $attendance = [
                'year' => $date->copy()->format('Y年'),
                'date' => $date->copy()->isoFormat('M月D日'),
                'work_start' => Carbon::parse($attendance->new_work_start)->toTimeString('minute'),
                'work_end' => Carbon::parse($attendance->new_work_end)->toTimeString('minute'),
                'remark' => $attendance->remark,
                'approval' => $attendance->approval_date,
                'application' => $attendance->application_date,
                'id' => $attendance->id,
            ];

            $count = 1;
            $rest_records = RestApplication::where('attendance_application_id',$attendance['id'])->get();
            $rests = null;
            
            if(RestApplication::where('attendance_application_id', $attendance['id'])->exists()){
                foreach($rest_records as $rest_record){
                    $rests[] = [
                        'id' => $rest_record->id,
                        'count' => $count,
                        'resting_start' => Carbon::parse($rest_record->new_resting_start)->toTimeString('minute'),
                        'resting_end' => Carbon::parse($rest_record->new_resting_end)->toTimeString('minute'),
                    ];
                    ++$count;
                }
            }
            return view('user.approval-attendance',compact('attendance','rests', 'count'));
        }

        // 申請がない場合
        if($id === '0'){
            $attendance = [
                'year' => $date->copy()->format('Y年'),
                'date' => $date->copy()->isoFormat('M月D日'),
                'work_start' => null,
                'work_end' => null,
                'id' => 0,
            ];
            $rests = null;
            $count = null;
        } else {
            $attendance = Attendance::find($id);
            $work_start = $attendance->work_start === null? null : Carbon::parse($attendance->work_start)->toTimeString('minute');
            $work_end = $attendance->work_end === null? null : Carbon::parse($attendance->work_end)->toTimeString('minute');

            $attendance = [
                'year' => $date->copy()->format('Y年'),
                'date' => $date->copy()->isoFormat('M月D日'),
                'work_start' => $work_start,
                'work_end' => $work_end,
                'id' => $attendance->id,
            ];

            $rest_records = Rest::where('attendance_id',$id)->get();

            $count = 1;
            $rests = null;
            if(Rest::where('attendance_id', $id)->exists()){
                foreach($rest_records as $rest_record){
                    $rests[] = [
                        'id' => $rest_record->id,
                        'count' => $count,
                        'resting_start' => Carbon::parse($rest_record->resting_start)->toTimeString('minute'),
                        'resting_end' => $rest_record->resting_end === null ? null : Carbon::parse($rest_record->resting_end)->toTimeString('minute'),
                    ];
                    ++$count;
                }
            }
        }

        return view('user.show-attendance',compact('attendance','rests','count'));
    }

    public function submitAttendance(AttendanceRequest $request,$id)
    {
        $rests = $request->input('rests');
        if($id === '0')
        {
            $new_attendance = Attendance::create([
                'user_id' => Auth::id(),
                'date' => $request->date,
            ]);
        }

        $attendance = AttendanceApplication::create([
            'user_id' => Auth::id(),
            'attendance_id' => $request->attendance_id === '0'? $new_attendance->id : $request->attendance_id,
            'new_work_date' => $request->date,
            'new_work_start' => $request->work_start,
            'new_work_end' => $request->work_end,
            'new_resting_time' => '',
            'remark' => $request->remark,
            'application_date' => Carbon::now()->format('Y-m-d'),
        ]);

        //申請休憩テーブルの新規もしくは修正保存
        $new_rest = $request->input('new_rest');
        if($new_rest['resting_start'] !== null && $new_rest['resting_end'] !== null){
            $rest_record = RestApplication::create([
                'attendance_application_id' => $attendance->id,
                'new_resting_start' => $new_rest['resting_start'],
                'new_resting_end' => $new_rest['resting_end'],
            ]);
            //休憩時間の計算
            $rest_end = new Carbon($new_rest['resting_start']);
            $rest_start = new Carbon($new_rest['resting_end']);
            $rest_add_time = $rest_start->diff($rest_end);
            $resting_time = $rest_add_time->format('%H:%I');
        }

        $rests = $request->input('rests');
        if(isset($rests)){
            foreach($rests as $rest)
            {
                $rest_record = RestApplication::create([
                    'attendance_application_id' => $attendance->id,
                    'rest_id' => $rest['id'],
                    'new_resting_start' => $rest['resting_start'],
                    'new_resting_end' => $rest['resting_end'],
                ]);
            
                 //休憩時間の計算
                $rest_end = new Carbon($rest['resting_start']);
                $rest_start = new Carbon($rest['resting_end']);
                $rest_add_time = $rest_start->diff($rest_end)->format('%H:%I');


                if(empty($resting_time)){
                    $resting_time = $rest_add_time->format('%H:%I');
                } else {
                    $resting_time = new Carbon($resting_time);
                    $rest_add_time = new Carbon($rest_add_time);
                    $resting_time = $resting_time->addHours($rest_add_time->format('H'))->addMinutes($rest_add_time->format('i'))->format('H:i:s');
                }
            }
        }
        if(isset($resting_time)){
            $attendance->new_resting_time = $resting_time;
            $attendance->update();
        }

        return redirect('/stamp_correction_request/list');
    }

    public function listApplication(Request $request)
    {
        if(!empty($request->query('status')))
        {
            $attendances = AttendanceApplication::where('user_id', Auth::id())->where('approval_date','!=', null)->get();
        } else {
            $attendances = AttendanceApplication::where('user_id', Auth::id())->where('application_date','!=', null)->where('approval_date', null)->get();
        }

        return view('user.submit-attendance',compact('attendances'));
    }
}
