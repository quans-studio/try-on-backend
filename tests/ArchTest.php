<?php

uses()->group('arch');

arch('globals')
    ->expect(['die', 'dd', 'dump', 'debugbar', 'env'])
    ->not->toBeUsed();

arch('controllers has suffix Controller')
    ->expect('App\Http\Controllers')
    ->toHaveSuffix('Controller')
    ->toExtend(App\Http\Controllers\Controller::class);

arch('requests has suffix Request')
    ->expect('App\Http\Requests')
    ->toHaveSuffix('Request');

arch('repositories has suffix Repository')
    ->expect('App\Repositories')
    ->toHaveSuffix('Repository');

test('services has suffix Service')
    ->expect('App\Services')
    ->toHaveSuffix('Service');

arch('DTOs has suffix DTO')
    ->expect('App\DTOs')
    ->toHaveSuffix('DTO');

arch('DTOs is readonly')
    ->expect('App\DTOs')
    ->toBeReadonly();
