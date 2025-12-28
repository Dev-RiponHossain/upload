<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FileUploadController;

Route::get('/', function () {
    return redirect()->route('upload.index');
});

Route::get('/upload', [FileUploadController::class, 'index'])->name('upload.index');
Route::post('/upload/chunk', [FileUploadController::class, 'uploadChunk'])->name('upload.chunk');
Route::delete('/files/{id}', [FileUploadController::class, 'destroy'])->name('files.destroy');
Route::get('/files/{id}/download', [FileUploadController::class, 'download'])->name('files.download');
