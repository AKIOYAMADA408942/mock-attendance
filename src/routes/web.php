<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\RegisteredUserController;
use App\Http\Controllers\UserAttendanceController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminAttendanceController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/



Route::post('/register', [RegisteredUserController::class, 'store']);

Route::middleware('auth:web','verified')->group(function(){
    Route::get('/attendance',[UserAttendanceController::class, 'registerAttendanceView']);
    Route::post('/work_start',[UserAttendanceController::class, 'startWork']);
    Route::post('/rest_start',[UserAttendanceController::class, 'startRest']);
    Route::post('/rest_end',[UserAttendanceController::class, 'endRest']);
    Route::post('work_end',[UserAttendanceController::class, 'endWork']);
    Route::get('/attendance/list',[UserAttendanceController::class, 'index']);
    Route::post('/attendance/{id}',[UserAttendanceController::class, 'submitAttendance']);
});

Route::get('/admin/login',[AdminAuthController::class, 'create']);
Route::post('/admin/login',[AdminAuthController::class, 'store']);

Route::middleware('auth:admin')->group(function(){
    Route::get('/admin/attendance/list', [AdminAttendanceController::class, 'indexAttendance']);
    Route::post('/admin/logout',[AdminAuthController::class, 'destroy']);
    Route::get('/admin/staff/list',[AdminAttendanceController::class, 'indexUserList']);
    Route::get('/admin/attendance/staff/{id}',[AdminAttendanceController::class, 'showUserAttendance']);
    Route::post('/admin/attendance/staff/{id}',[AdminAttendanceController::class, 'exportAttendanceData']);
    Route::post('/attendance/admin/{id}',[AdminAttendanceController::class, 'fixAttendance']);
    Route::get('/stamp_correction_request/approve/{attendance_correct_request}',[AdminAttendanceController::class, 'listApproveAttendance']);
    Route::post('/stamp_correction_request/approve/{attendance_correct_request}',[AdminAttendanceController::class, 'approve']);
});

//ユーザーと管理者で共通URI
Route::middleware('auth.both')->group(function(){
    Route::get('/attendance/{id}',function(Request $request){
        if(Auth::guard('admin')->check()){
            return (new AdminAttendanceController)->showAttendance($request);
        }
        return (new UserAttendanceController)->show($request);
    });

    Route::get('/stamp_correction_request/list',function(Request $request){
        if(Auth::guard('admin')->check()){
            return (new AdminAttendanceController)->listApplication($request);
        }
        return (new UserAttendanceController)->listApplication($request);
    });
});