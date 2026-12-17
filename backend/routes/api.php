<?php

use App\Http\Controllers\PdfController;
use App\Services\PdfTools;
use Illuminate\Support\Facades\Route;

Route::get('/pdf/status/{jobId}', [PdfController::class, 'status'])
    ->middleware('signed:relative')
    ->whereUuid('jobId')
    ->name('pdf.status');

foreach (PdfTools::OPERATIONS as $task => $operation) {
    Route::post('/pdf/'.$operation['endpoint'], [PdfController::class, 'submit'])
        ->defaults('task', $task)
        ->name('pdf.submit.'.$task);

    $download = $operation['download'] ?? match ($task) {
        'merge_pdf' => 'download',
        'split_pdf' => 'download-split',
        default => 'result/'.$operation['endpoint'],
    };

    Route::get('/pdf/'.$download.'/{jobId}', [PdfController::class, 'download'])
        ->middleware('signed:relative')
        ->whereUuid('jobId')
        ->defaults('task', $task)
        ->name('pdf.download.'.$task);
}
