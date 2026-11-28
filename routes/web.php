<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\UserController;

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

# Authentication
Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('login', [LoginController::class, 'login']);
Route::post('logout', [LoginController::class, 'logout'])->name('logout');

# Dashboard
Route::get('/', [AccountController::class, 'Index']);

# Pages and buttons
Route::prefix('user')->group(function ()
{
    Route::get('system_settings', [UserController::class, 'systemSettings']);
    Route::post('changeSystemSettings', [UserController::class, 'changeSystemSettings']);
    Route::get('mpd_settings', [UserController::class, 'mpdSettings']);
    Route::post('changeMpdSettings', [UserController::class, 'changeMpdSettings']);
    Route::get('roon_settings', [UserController::class, 'roonSettings']);
    Route::post('changeRoonSettings', [UserController::class, 'changeRoonSettings']);
    Route::get('gmrender_settings', [UserController::class, 'gmrenderSettings']);
    Route::post('changeGmrenderSettings', [UserController::class, 'changeGmrenderSettings']);
    Route::get('netdata_settings', [UserController::class, 'netdataSettings']);
    Route::post('changeNetdataSettings', [UserController::class, 'changeNetdataSettings']);
    Route::get('squeezelite_settings', [UserController::class, 'squeezeliteSettings']);
    Route::post('changeSqueezeliteSettings', [UserController::class, 'changeSqueezeliteSettings']);
    Route::get('shair_port_settings', [UserController::class, 'shairPortSettings']);
    Route::post('changeShairPortSettings', [UserController::class, 'changeShairPortSettings']);
    Route::get('daemon_settings', [UserController::class, 'daemonSettings']);
    Route::post('changeDaemonSettings', [UserController::class, 'changeDaemonSettings']);
    Route::get('wifi_settings', [UserController::class, 'wifiSettings']);
    Route::post('changeWifiSettings', [UserController::class, 'changeWifiSettings']);
    Route::get('status', [UserController::class, 'status']);
    Route::get('download', [UserController::class, 'download']);
    Route::post('reboot', [UserController::class, 'reboot']);
    Route::post('power', [UserController::class, 'power']);
    Route::post('updateDietPi', [UserController::class, 'updateDietPi']);
});
