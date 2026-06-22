<?php

use App\Services\LearningElementFormatter;

it('returns every exploring section formula added by admin', function () {
    $data = LearningElementFormatter::format('exploring_section', [
        'title' => 'Demo data 1',
        'subtitle' => 'Demo data 1',
        'formulas' => [
            ['label' => 'R', 'formula' => 'T->D->F->C->S', 'color' => '#7786b1'],
            ['label' => 'Z', 'formula' => 'T->D->F->C->S', 'color' => '#23e743'],
            ['label' => 'T', 'formula' => 'T->S->D->(open)', 'color' => '#2457E6'],
            ['label' => 's', 'formula' => 'T->S->D->(open)', 'color' => '#e7d623'],
            ['label' => 'X', 'formula' => 'Extra formula', 'color' => '#111111'],
        ],
    ]);

    expect($data['formulas'])->toHaveCount(5)
        ->and($data['total_formulas'])->toBe(5)
        ->and($data['formulas'][4])->toMatchArray([
            'position' => 5,
            'label' => 'X',
            'formula' => 'Extra formula',
            'color' => '#111111',
        ]);
});

it('returns every centre identity card added by admin', function () {
    $data = LearningElementFormatter::format('centre_identity_card', [
        'centres' => [
            ['centre' => 'R', 'character' => 'Demo data 1', 'description' => 'Demo data 1', 'colour' => '#46547c'],
            ['centre' => 'T', 'character' => 'Deep, grounded', 'description' => 'Resting in depth', 'colour' => '#2457E6'],
            ['centre' => 'T', 'character' => 'Deep, grounded', 'description' => 'Resting in depth', 'colour' => '#23e767'],
            ['centre' => 'T', 'character' => 'Deep, grounded', 'description' => 'Resting in depth', 'colour' => '#e72381'],
            ['centre' => 'T', 'character' => 'Deep, grounded', 'description' => 'Resting in depth', 'colour' => '#c733b3'],
            ['centre' => 'T', 'character' => 'Deep, grounded', 'description' => 'Resting in depth', 'colour' => '#e7d623'],
            ['centre' => 'X', 'character' => 'Extra character', 'description' => 'Extra description', 'colour' => '#222222'],
        ],
    ]);

    expect($data['centres'])->toHaveCount(7)
        ->and($data['layout'])->toBe('grid')
        ->and($data['total_centres'])->toBe(7)
        ->and($data['centres'][6])->toMatchArray([
            'position' => 7,
            'centre' => 'X',
            'character' => 'Extra character',
            'description' => 'Extra description',
            'colour' => '#222222',
        ]);
});
