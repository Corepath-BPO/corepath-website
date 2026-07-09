<?php

use App\Services\ResumeTextExtractor;
use Barryvdh\DomPDF\Facade\Pdf;

test('it extracts text from a real pdf', function () {
    $pdf = Pdf::loadHTML('<p>Known Resume Text 12345</p>')->output();
    $path = tempnam(sys_get_temp_dir(), 'resume').'.pdf';
    file_put_contents($path, $pdf);

    $text = app(ResumeTextExtractor::class)->extract($path);

    unlink($path);

    expect($text)->toContain('Known Resume Text 12345');
});

test('it returns null for a non-pdf file', function () {
    $path = tempnam(sys_get_temp_dir(), 'junk').'.pdf';
    file_put_contents($path, 'this is not a pdf');

    $text = app(ResumeTextExtractor::class)->extract($path);

    unlink($path);

    expect($text)->toBeNull();
});

test('it returns null for a missing file', function () {
    expect(app(ResumeTextExtractor::class)->extract('/no/such/file.pdf'))->toBeNull();
});
