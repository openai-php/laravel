<?php

use GuzzleHttp\Client;
use Illuminate\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;
use Livewire\LivewireManager;
use OpenAI\Contracts\ClientContract;
use OpenAI\Contracts\ResponseContract;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Laravel\PulseServiceProvider;
use OpenAI\Laravel\ServiceProvider;
use OpenAI\Laravel\Testing\OpenAIFake;
use OpenAI\Laravel\WebhookServiceProvider;
use OpenAI\Responses\StreamResponse;

test('exceptions')
    ->expect('OpenAI\Laravel\Exceptions')
    ->toUseNothing();

test('facades')
    ->expect(OpenAI::class)
    ->toOnlyUse([
        Facade::class,
        ClientContract::class,
        ResponseContract::class,
        OpenAIFake::class,
        StreamResponse::class,
    ]);

test('service providers')
    ->expect(ServiceProvider::class)
    ->toOnlyUse([
        Client::class,
        BaseServiceProvider::class,
        Container::class,
        Dispatcher::class,
        'OpenAI\Laravel',
        'OpenAI',
        DeferrableProvider::class,

        // helpers...
        'config',
        'config_path',
    ]);

test('webhook service provider')
    ->expect(WebhookServiceProvider::class)
    ->toOnlyUse([
        BaseServiceProvider::class,
        Route::class,

        // helpers...
        'config',
    ]);

test('pulse service provider')
    ->expect(PulseServiceProvider::class)
    ->toOnlyUse([
        BaseServiceProvider::class,
        'Laravel\Pulse',
        LivewireManager::class,
        'OpenAI\Laravel',
    ]);
