<?php

test('exceptions')
    ->expect('OpenAI\Laravel\Exceptions')
    ->toUseNothing();

test('facades')
    ->expect('OpenAI\Laravel\Facades\OpenAI')
    ->toOnlyUse([
        'Illuminate\Support\Facades\Facade',
        'OpenAI\Contracts\ClientContract',
        'OpenAI\Contracts\ResponseContract',
        'OpenAI\Laravel\Testing\OpenAIFake',
        'OpenAI\Responses\StreamResponse',
    ]);

test('service providers')
    ->expect('OpenAI\Laravel\ServiceProvider')
    ->toOnlyUse([
        'GuzzleHttp\Client',
        'Illuminate\Support\ServiceProvider',
        'OpenAI\Laravel',
        'OpenAI',
        'Illuminate\Contracts\Config\Repository',
        'Illuminate\Contracts\Container\Container',
        'Illuminate\Contracts\Support\DeferrableProvider',
    ]);

test('webhook service provider')
    ->expect('OpenAI\Laravel\WebhookServiceProvider')
    ->toOnlyUse([
        'Illuminate\Support\ServiceProvider',
        'Illuminate\Support\Facades\Route',
        'Illuminate\Contracts\Config\Repository',
    ]);
