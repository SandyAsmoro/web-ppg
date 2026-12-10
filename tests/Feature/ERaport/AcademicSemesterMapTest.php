<?php

use App\Exceptions\ERaport\AcademicCalendarException;
use App\Services\ERaport\AcademicSemesterMap;

it('memetakan semester materi ke periode akademik berdasarkan ganjil-genap', function (int $material, int $academic) {
    expect(AcademicSemesterMap::getAcademicSemesterFromMaterialSemester($material))->toBe($academic);
})->with([
    'materi 1 → akademik 1' => [1, 1],
    'materi 2 → akademik 2' => [2, 2],
    'materi 3 → akademik 1' => [3, 1],
    'materi 4 → akademik 2' => [4, 2],
    'materi 5 → akademik 1' => [5, 1],
    'materi 6 → akademik 2' => [6, 2],
]);

it('menolak semester materi di luar rentang 1–6', function (int $invalid) {
    expect(fn () => AcademicSemesterMap::getAcademicSemesterFromMaterialSemester($invalid))
        ->toThrow(AcademicCalendarException::class);
})->with([0, 7, -1, 10, 99]);

it('mengembalikan daftar semester materi untuk satu periode akademik', function () {
    expect(AcademicSemesterMap::materialSemestersFor(1))->toBe([1, 3, 5])
        ->and(AcademicSemesterMap::materialSemestersFor(2))->toBe([2, 4, 6]);

    expect(fn () => AcademicSemesterMap::materialSemestersFor(3))->toThrow(AcademicCalendarException::class);
});

it('isCompatible hanya benar untuk pasangan ganjil-genap yang sesuai', function () {
    expect(AcademicSemesterMap::isCompatible(3, 1))->toBeTrue()
        ->and(AcademicSemesterMap::isCompatible(3, 2))->toBeFalse()
        ->and(AcademicSemesterMap::isCompatible(6, 2))->toBeTrue()
        ->and(AcademicSemesterMap::isCompatible(7, 1))->toBeFalse();
});
