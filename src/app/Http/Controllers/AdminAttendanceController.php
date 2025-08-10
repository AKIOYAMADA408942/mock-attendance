<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Attendance;
use App\Models\Rest;
use App\Models\AttendanceApplication;
use App\Models\RestApplication;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Http\Requests\AttendanceRequest;

class AdminAttendanceController extends Controller
{
    public function indexAttendance(Request $request)
    {
        if(empty($request->search_date)) {
            $search_date = Carbon::now();
        } else {
            $search_date = new Carbon($request->search_date);
        }

        $search_day = [
            'yesterday' => $search_date->copy()->subDay()->format('Y-m-d'),
            'today' => $search_date->copy()->format('Y-m-d'),
            'day' => $search_date->copy()->format('Y/m/d'),
            'date' => $search_date->copy()->isoFormat('Y年M月D日'),
            'tomorrow' => $search_date->copy()->addDay()->format('Y-m-d'),
        ];
        
        $users = User::orderBy('id','asc')->get();

        foreach($users as $user)
        {
            $attendance = Attendance::where('user_id',$user->id)->where('date',$search_day['today'])->first();

            if($attendance !== null)
            {
                //勤務時間の計算
                $work_end = new Carbon($attendance->work_end);
                $work_start = new Carbon($attendance->work_start);
                $work_time = new Carbon($work_start->diff($work_end)->format('%H:%I'));
                $resting_time = new Carbon($attendance->resting_time);
                if($attendance->resting_time === null){
                    $work_time = new Carbon($work_time);
                    $work_time = $work_time->format('H:i');
                }else{
                    $work_time = $work_time->diff($resting_time)->format('%H:%I');
                }

                $attendances[] = [
                    'name' => $user->name,
                    'work_start' => $attendance->work_start === null? null : $work_start->toTimeString('minute'),
                    'work_end' => $attendance->work_end === null? null : $work_end->toTimeString('minute'),
                    'resting_time' => $attendance->resting_time === null? null : $resting_time->toTimeString('minute'),
                    'work_time' => $attendance->work_end === null || $attendance->work_start === null ? null : $work_time,
                    'attendance_id' => $attendance->id,
                    'user_id' => $user->id,
                ];
            } else {
                $attendances[] =[
                    'name' => $user->name,
                    'work_start' => '',
                    'work_end' => '',
                    'resting_time' => '',
                    'work_time' => '',
                    'attendance_id' => '0',
                    'user_id' => $user->id,
                ];
            }
        }

        return view('admin.date-attendance',compact('search_day','attendances'));
    }

    public function indexUserList()
    {
        $users = User::orderBy('id','asc')->get();

        return view('admin.user-list',compact('users'));
    }

    public function showUserAttendance(Request $request,$id)
    {
        $user = User::find($id);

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
            $attendance = Attendance::where('user_id',$id)->where('date',$search_day)->first();

            if($attendance !== null)
            {
                //勤務時間の計算
                $work_end = new Carbon($attendance->work_end);
                $work_start = new Carbon($attendance->work_start);
                $work_time = new Carbon($work_start->diff($work_end)->format('%H:%I'));
                $resting_time = new Carbon($attendance->resting_time);
                if($attendance->resting_time === null){
                    $work_time = new Carbon($work_time);
                    $work_time = $work_time->format('H:i');
                }else{
                    $work_time = $work_time->diff($resting_time)->format('%H:%I');
                }

                $attendances[] = [
                    'date_iso_format' => $date->copy()->isoFormat('MM/DD(ddd)'),
                    'work_start' => $attendance->work_start === null? null :$work_start->toTimeString('minute'),
                    'work_end' => $attendance->work_end === null? null : $work_end->toTimeString('minute'),
                    'resting_time' => $attendance->resting_time === null? null : $resting_time->toTimeString('minute'),
                    'work_time' => $attendance->work_end === null? null : $work_time,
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
        
        return view('admin.user-attendance',compact('attendances','search_month','user'));
    }

    public function showAttendance(Request $request)
    {
        $date = new Carbon($request->date);
        $user = User::find($request->user_id);
        $id = $request->route('id');
        $rests = null;
        $count = null;
        if($id === '0'){
            $attendance = [
                'year' => $date->copy()->format('Y年'),
                'date' => $date->copy()->isoFormat('M月D日'),
                'work_start' => null,
                'work_end' => null,
                'approval' => null,
                'remark' => null,
                'id' => 0,
            ];

        } else {
            $attendance = Attendance::find($id);
            $work_start = $attendance->work_start === null? null : Carbon::parse($attendance->work_start)->toTimeString('minute');
            $work_end = $attendance->work_end === null? null : Carbon::parse($attendance->work_end)->toTimeString('minute');

            $attendance = [
                'year' => $date->copy()->format('Y年'),
                'date' => $date->copy()->isoFormat('M月D日'),
                'work_start' => $work_start,
                'work_end' => $work_end,
                'remark' => $attendance->remark,
                'id' => $attendance->id,
            ];
            
            $rests = null;
            if(Rest::where('attendance_id', $id)->exists()){
                $rest_records = Rest::where('attendance_id',$id)->get();
                $count = 1;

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
        return view('admin.show-attendance',compact('attendance','rests','count','user'));
    }

    public function fixAttendance(AttendanceRequest $request)
    {
        //Attendancesテーブルの新規もしくは修正保存
        if($request->attendance_id === '0')
        {
            $attendance = Attendance::create([
                'user_id' => $request->user_id,
                'date' => $request->date,
                'work_start' => $request->work_start,
                'work_end' => $request->work_end,
                'resting_time' => '',
                'remark' => $request->remark,
            ]);
        } else {
            $attendance = Attendance::find($request->attendance_id);

            $attendance->work_start = $request->work_start;
            $attendance->work_end = $request->work_end;
            $attendance->remark = $request->remark;
            $attendance->update();
        }

        //新規休憩レコードの登録
        $new_rest = $request->input('new_rest');
        if($new_rest['resting_start'] !== null && $new_rest['resting_end'] !== null){
            $rest_record = Rest::create([
                'attendance_id' => $attendance->id,
                'user_id' => $attendance->user_id,
                'resting_start' => $new_rest['resting_start'],
                'resting_end' => $new_rest['resting_end'],
            ]);
            //休憩時間の計算
            $rest_end = new Carbon($new_rest['resting_start']);
            $rest_start = new Carbon($new_rest['resting_end']);
            $rest_add_time = $rest_start->diff($rest_end);
            $resting_time = $rest_add_time->format('%H:%I');
        }
        //休憩レコードの更新
        $rests = $request->input('rests');

        if(isset($rests)){
            foreach($rests as $rest){
                $rest_record = Rest::find($rest['id']);
                $rest_record->resting_start = $rest['resting_start'];
                $rest_record->resting_end = $rest['resting_end'];
                $rest_record->update();
        
                //休憩時間の計算
                $rest_end = new Carbon($rest_record->resting_end);
                $rest_start = new Carbon($rest_record->resting_start);
                $rest_add_time = $rest_start->diff($rest_end)->format('%H:%I');
                if(empty($resting_time)){
                    $resting_time = $rest_add_time;
                } else {
                    $resting_time = new Carbon($resting_time);
                    $rest_add_time = new Carbon($rest_add_time);
                    $resting_time = $resting_time->addHours($rest_add_time->format('H'))->addMinutes($rest_add_time->format('i'))->format('H:i:s');
                }
            }
        }
        if(isset($resting_time)){
            $attendance->resting_time = $resting_time;
            $attendance->update();
        }

        return redirect('/admin/staff/list');
    }

    public function listApplication(Request $request){
        if(!empty($request->query('status')))
        {
            $attendances = AttendanceApplication::where('approval_date','!=', null)->get();
        } else {
            $attendances = AttendanceApplication::where('application_date','!=', null)->where('approval_date', null)->get();
        }

        return view('admin.application-attendance',compact('attendances'));
    }

    public function ListApproveAttendance($attendance_correct_request)
    {
        $attendance = AttendanceApplication::find($attendance_correct_request);

        $attendance = [
            'user_name' => $attendance->attendance->user->name,
            'year' => Carbon::parse($attendance->new_work_date)->format('Y年'),
            'date' => Carbon::parse($attendance->new_work_date)->isoFormat('M月D日'),
            'work_start' => Carbon::parse($attendance->new_work_start)->toTimeString('minute'),
            'work_end' => Carbon::parse($attendance->new_work_end)->toTimeString('minute'),
            'remark' => $attendance->remark,
            'approval_date' => $attendance->approval_date,
            'id' => $attendance->id,
        ];

        $rest_records = RestApplication::where('attendance_application_id',$attendance_correct_request)->get();

        $count = 1;
        $rests = null;
        foreach($rest_records as $rest_record){
            $rests[] = [
                'id' => $rest_record->id,
                'count' => $count,
                'resting_start' => Carbon::parse($rest_record->new_resting_start)->toTimeString('minute'),
                'resting_end' => Carbon::parse($rest_record->new_resting_end)->toTimeString('minute'),
            ];
            ++$count;
        }
        return view('admin.approval-attendance',compact('attendance','rests'));
    }

    public function approve($attendance_correct_request)
    {
        $new_attendance = AttendanceApplication::find($attendance_correct_request);

        $attendance = Attendance::find($new_attendance->attendance_id);
        $attendance->work_start = $new_attendance->new_work_start;
        $attendance->work_end = $new_attendance->new_work_end;
        $attendance->remark = $new_attendance->remark;
        
        $new_rests = RestApplication::where('attendance_application_id', $attendance_correct_request)->get();

        foreach($new_rests as $new_rest){
            if($new_rest->rest_id !== null)
            {
                $rest_record = Rest::find($new_rest->rest_id);
                $rest_record->resting_start = $new_rest->new_resting_start;
                $rest_record->resting_end = $new_rest->new_resting_end;
                $rest_record->update();
            } else {
                $rest_record = Rest::create([
                    'user_id' => $attendance->user->id,
                    'attendance_id' => $attendance->id,
                    'resting_start' => $new_rest->new_resting_start,
                    'resting_end' => $new_rest->new_resting_end,
                ]);
                $new_rest->rest_id = $rest_record->id;
                $new_rest->update();
            }
            //休憩時間の計算
            $rest_end = new Carbon($rest_record->resting_end);
            $rest_start = new Carbon($rest_record->resting_start);
            $rest_add_time = $rest_start->diff($rest_end)->format('%H:%I');

            if(empty($resting_time)){
                $resting_time = $rest_add_time;
            } else {
                $resting_time = new Carbon($resting_time);
                $rest_add_time = new Carbon($rest_add_time);
                $resting_time = $resting_time->addHours($rest_add_time->format('H'))->addMinutes($rest_add_time->format('i'))->format('H:i:s');
            }
        }
        
        if(isset($resting_time)){
            $attendance->resting_time = $resting_time;
        }
        $attendance->update();

        $new_attendance->approval_date = Carbon::now()->format('Y-m-d');
        $new_attendance->update();

        return redirect('/stamp_correction_request/list');
    }

    public function exportAttendanceData($id, Request $request)
    {
        //勤怠データの生成
        $user = User::find($id);
        
        $search_date = new Carbon($request->search_month);
        $days_in_month = $search_date->daysInMonth;
        $date = $search_date->copy()->startOfMonth();

        for($i=1; $i<=$days_in_month; $i++)
        {
            $search_day = $date->copy()->isoFormat('Y-M-D');
            $attendance = Attendance::where('user_id',$user->id)->where('date',$search_day)->first();

            if($attendance !== null)
            {
                //勤務時間の計算
                $work_end = new Carbon($attendance->work_end);
                $work_start = new Carbon($attendance->work_start);
                $work_time = new Carbon($work_start->diff($work_end)->format('%H:%I'));
                $resting_time = new Carbon($attendance->resting_time);
                if($attendance->resting_time === null){
                    $work_time = new Carbon($work_time);
                    $work_time = $work_time->format('H:i');
                }else{
                    $work_time = $work_time->diff($resting_time)->format('%H:%I');
                }

                $attendances[] = [
                    'date_iso_format' => $date->copy()->isoFormat('MM/DD(ddd)'),
                    'work_start' => $attendance->work_start === null? null :$work_start->toTimeString('minute'),
                    'work_end' => $attendance->work_end === null? null : $work_end->toTimeString('minute'),
                    'resting_time' => $attendance->resting_time === null? null : $resting_time->toTimeString('minute'),
                    'work_time' => $attendance->work_end === null? null : $work_time,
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

        //csvファイル出力
        $csv_header = [
            '日付',
            '出勤',
            '退勤',
            '休憩',
            '合計',
        ];

        $date->subDay();

        $csv_comment =[
            $date->copy()->format('Y年m月の勤怠'),
            $user->name,
        ];

        $response = new StreamedResponse(function() use($csv_header,$csv_comment,$attendances){

            $stream = fopen('php://output','w');

            mb_convert_variables('SJIS-win', 'UTF-8', $csv_header);
            mb_convert_variables('SJIS-win', 'UTF-8', $csv_comment);
            
            fputcsv($stream, $csv_comment);
            fputcsv($stream, $csv_header);

            foreach($attendances as $line)
            {
                mb_convert_variables('SJIS-win', 'UTF-8', $line);
                fputcsv($stream,[
                    $line['date_iso_format'],
                    $line['work_start'],
                    $line['work_end'],
                    $line['resting_time'],
                    $line['work_time'],
                ]);
            }

            fclose($stream);

        }, 200,[
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename='.$date->copy()->format('Y-m').'attendance' .$user->name .'さん用.csv',
        ]);

    return $response;
    }
}
