<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AttendanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'work_start' => 'required|date_format:H:i',
            'work_end' => 'required|date_format:H:i|after:work_start',
            'new_rest.resting_start' => 'nullable|date_format:H:i|required_with:new_rest.resting_end|before:work_end|after:work_start',
            'new_rest.resting_end' => 'nullable|date_format:H:i|required_with:new_rest.resting_start,|before:work_end|after:work_start',
            'rests.*.resting_start' => 'required|date_format:H:i|after:work_start|before:work_end',
            'rests.*.resting_end' => 'required|date_format:H:i|after:work_start|before:work_end',
            'remark' => 'required|max:30',
        ];
    }

    public function messages()
    {
        return [
            'work_start.required' => '出勤時間を入力してください',
            'work_start.date_format' => '出勤時間は 00:00 形式で記入してください。',
            'work_end.required' =>'退勤時間を入力してください',
            'work_end.date_format' => '退勤時間は 00:00 形式で記入してください。',
            'work_end.after' => '出勤時間もしくは退勤時間が不適切です。',
            'new_rest.resting_start.date_format' =>'新規休憩開始時間は 00:00 形式で記入してください。',
            'new_rest.resting_start.required_with' => '新規休憩開始時間を入力してください.',
            'new_rest.resting_start.after' => '新規休憩開始時間が勤務時間外です。',
            'new_rest.resting_start.before' => '新規休憩開始時間が勤務時間外です。',
            'new_rest.resting_end.date_format' =>'新規休憩終了時間は 00:00 形式で記入',
            'new_rest.resting_end.required_with' => '新規休憩終了時間を入力してください.',
            'new_rest.resting_end.before' => '新規休憩終了時間が勤務時間外です。',
            'new_rest.resting_end.after' => '新規休憩終了時間が勤務時間外です。',
            'rests.*.resting_start.required'  => '休憩開始時間を入力してください.',
            'rests.*.resting_start.date_format' => '休憩開始時間は 00:00 形式で記入してください',
            'rests.*.resting_start.after' => '休憩開始時間が勤務時間外です。',
            'rests.*.resting_start.before' => '休憩開始時間が勤務時間外です。',
            'rests.*.resting_end.required'  => '休憩終了時間を入力してください.',
            'rests.*.resting_end.date_format' => '休憩終了時間は 00:00 形式で記入してください。',
            'rests.*.resting_end.before' => '休憩終了時間が勤務時間外です。',
            'rests.*.resting_end.after' => '休憩終了時間が勤務時間外です。',
            'remark.required' => '備考を記入してください',
            'remark.max' => '30文字以内で記入してください',
        ];
    }

    public function withValidator(Validator $validator){
        $validator->after(function($validator){
            $rests = $this->input('rests');
            $count = 1;
            if(isset($rests)){
                foreach($rests as $rest){
                    if($rest['resting_start'] >= $rest['resting_end']){
                        $validator->errors()->add("rests.$count.resting_end","休憩開始時間もしくは休憩終了時間が不適切です。");
                    }
                    ++$count;
                }
            }

            $new_rest = $this->input('new_rest');
            if(isset($new_rest)){
                if($new_rest['resting_start'] !== null && $new_rest['resting_end'] !== null)
                {
                    if($new_rest['resting_start'] >= $new_rest['resting_end'])
                    {
                        $validator->errors()->add("new_rest.resting_end","新規休憩開始時間もしくは新規休憩終了時間が不適切です。");
                    }
                }
            }
        });
    }
}
