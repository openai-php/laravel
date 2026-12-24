<?php

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use OpenAI\Client;
use OpenAI\Contracts\ClientContract;
use OpenAI\Factory;
use OpenAI\Laravel\Exceptions\ApiKeyIsMissing;
use OpenAI\Laravel\ServiceProvider;
use OpenAI\Laravel\WebhookServiceProvider;
use OpenAI\Webhooks\WebhookSignatureVerifier;

it('binds the factory on the container', function () {
    $app = new Container;

    $app->bind('config', fn () => new Repository([
        'openai' => [
            'api_key' => 'test',
        ],
    ]));

    (new ServiceProvider($app))->register();

    expect($app->get(Factory::class))->toBeInstanceOf(Factory::class);
});

it('binds the client on the container', function () {
    $app = new Container;

    $app->bind('config', fn () => new Repository([
        'openai' => [
            'api_key' => 'test',
        ],
    ]));

    (new ServiceProvider($app))->register();

    expect($app->get(Client::class))->toBeInstanceOf(Client::class);
});

it('binds the client on the container as singleton', function () {
    $app = new Container;

    $app->bind('config', fn () => new Repository([
        'openai' => [
            'api_key' => 'test',
        ],
    ]));

    (new ServiceProvider($app))->register();

    $client = $app->get(Client::class);

    expect($app->get(Client::class))->toBe($client);
});

it('requires an api key', function () {
    $app = new Container;

    $app->bind('config', fn () => new Repository([]));

    (new ServiceProvider($app))->register();

    $app->get(Client::class);
})->throws(
    ApiKeyIsMissing::class,
    'The OpenAI API Key is missing. Please publish the [openai.php] configuration file and set the [api_key].',
);

it('provides', function () {
    $app = new Container;

    $provides = (new ServiceProvider($app))->provides();

    expect($provides)->toBe([
        WebhookSignatureVerifier::class,
        Client::class,
        ClientContract::class,
        Factory::class,
        'openai',
        'openai.factory',
    ]);
});

it('provides the webhook secret to the signature verifier', function () {
    $app = new Container;

    $app->bind('config', fn () => new Repository([
        'openai' => [
            'api_key' => 'test',
            'webhook' => [
                'secret' => 'whsec_abcd1234',
            ],
        ],
    ]));

    (new ServiceProvider($app))->register();

    expect($app->get(WebhookSignatureVerifier::class))->toBeInstanceOf(WebhookSignatureVerifier::class);
});

it('registers the webhook route from a provider that is not deferred', function () {
    // A deferred provider is only booted once one of its services is resolved,
    // which never happens before routing on an incoming webhook request.
    expect((new WebhookServiceProvider(new Container))->isDeferred())->toBeFalse();
});
