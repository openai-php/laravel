<?php

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Illuminate\Config\Repository;
use OpenAI\Client;
use OpenAI\Contracts\ClientContract;
use OpenAI\Exceptions\TransporterException;
use OpenAI\Factory;
use OpenAI\Laravel\Exceptions\ApiKeyIsMissing;
use OpenAI\Laravel\ServiceProvider;
use OpenAI\Laravel\WebhookServiceProvider;
use OpenAI\Webhooks\WebhookSignatureVerifier;

it('binds the factory on the container', function () {
    $app = app();

    $app->bind('config', fn (): Repository => new Repository([
        'openai' => [
            'api_key' => 'test',
        ],
    ]));

    (new ServiceProvider($app))->register();

    expect($app->get(Factory::class))->toBeInstanceOf(Factory::class);
});

it('binds the client on the container', function () {
    $app = app();

    $app->bind('config', fn (): Repository => new Repository([
        'openai' => [
            'api_key' => 'test',
        ],
    ]));

    (new ServiceProvider($app))->register();

    expect($app->get(Client::class))->toBeInstanceOf(Client::class);
});

it('binds the client on the container as singleton', function () {
    $app = app();

    $app->bind('config', fn (): Repository => new Repository([
        'openai' => [
            'api_key' => 'test',
        ],
    ]));

    (new ServiceProvider($app))->register();

    $client = $app->get(Client::class);

    expect($app->get(Client::class))->toBe($client);
});

it('uses the admin api key only for the requests that need one', function (?string $adminApiKey, string $expected) {
    $app = app();

    $app->bind('config', fn (): Repository => new Repository([
        'openai' => [
            'api_key' => 'test',
            'admin_api_key' => $adminApiKey,
        ],
    ]));

    (new ServiceProvider($app))->register();

    $handler = new MockHandler([
        new Response(200, ['Content-Type' => 'application/json'], '{"object":"page","data":[],"has_more":false,"next_page":null}'),
        new Response(200, ['Content-Type' => 'application/json'], '{"object":"list","data":[]}'),
    ]);

    $client = $app->get(Factory::class)->withHttpClient(new GuzzleClient(['handler' => $handler]))->make();

    $client->usage()->costs(['start_time' => 1735689600]);
    expect($handler->getLastRequest()->getHeaderLine('Authorization'))->toBe($expected);

    $client->models()->list();
    expect($handler->getLastRequest()->getHeaderLine('Authorization'))->toBe('Bearer test');
})->with([
    'admin api key' => ['admin', 'Bearer admin'],
    'no admin api key' => [null, 'Bearer test'],
    'empty admin api key' => ['', 'Bearer test'],
]);

it('accepts the request timeout as a string, as env() returns it', function () {
    $app = app();

    $app->bind('config', fn (): Repository => new Repository([
        'openai' => [
            'api_key' => 'test',
            'base_uri' => 'http://127.0.0.1:1',
            'request_timeout' => '5',
        ],
    ]));

    (new ServiceProvider($app))->register();
    $app->forgetExtenders(Factory::class);

    $app->get(Factory::class)->make()->models()->list();
})->throws(TransporterException::class, 'Failed to connect');

it('requires an api key', function () {
    $app = app();

    $app->bind('config', fn (): Repository => new Repository([]));

    (new ServiceProvider($app))->register();

    $app->get(Client::class);
})->throws(
    ApiKeyIsMissing::class,
    'The OpenAI API Key is missing. Please publish the [openai.php] configuration file and set the [api_key].',
);

it('provides', function () {
    $app = app();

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
    $app = app();

    $app->bind('config', fn (): Repository => new Repository([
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
    expect((new WebhookServiceProvider(app()))->isDeferred())->toBeFalse();
});
