<?php

use App\Http\Controllers\StudentTestController;
use App\Http\Controllers\TestController;
use App\Http\Controllers\User\QuestionController;
use App\Http\Controllers\User\TemplateController;
use Illuminate\Support\Facades\Route;

Route::get('/templates', function () {
    return view('pages.user.templates');
})->name('user.templates');

Route::get('/test', function () {
    return view('pages.student.test');
})->name('student.test');


Route::prefix('student')->name('student.')->middleware(['auth'])->group(function () {
    Route::get('/home', [StudentTestController::class, 'home'])->name('home');
    Route::post('/test/{id}/start', [StudentTestController::class, 'startTest'])->name('test.start');
    Route::get('/test/{testAssignment}/take', [StudentTestController::class, 'takeTest'])->name('test.take');
    Route::post('/test/{testAssignment}/submit-answer', [StudentTestController::class, 'submitAnswer'])->name('test.submit-answer');
    Route::post('/test/{testAssignment}/submit', [StudentTestController::class, 'submitTest'])->name('test.submit');
    Route::get('/test/{testAssignment}/result', [StudentTestController::class, 'result'])->name('test.result');
});
