<?php

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Foundation\Application;
use OpenAI\Client;
use OpenAI\Contracts\ClientContract;
use OpenAI\Factory;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Laravel\ServiceProvider;
use OpenAI\Resources\Completions;
use OpenAI\Responses\Completions\CreateResponse;
use PHPUnit\Framework\ExpectationFailedException;

it('resolves resources', function () {
    $app = app();

    $app->bind('config', fn (): Repository => new Repository([
        'openai' => [
            'api_key' => 'test',
        ],
    ]));

    (new ServiceProvider($app))->register();

    OpenAI::setFacadeApplication($app);

    $completions = OpenAI::completions();

    expect($completions)->toBeInstanceOf(Completions::class);
});

it('keeps custom HTTP headers scoped to the returned client', function () {
    $handler = new MockHandler([
        new Response(200, [], '{"object":"list","data":[]}'),
        new Response(200, [], '{"object":"list","data":[]}'),
    ]);

    $app = new Container;
    (new ServiceProvider($app))->register();

    $app->instance(Factory::class, \OpenAI::factory()
        ->withApiKey('test')
        ->withHttpClient(new HttpClient(['handler' => $handler])));

    OpenAI::setFacadeApplication($app);
    OpenAI::clearResolvedInstance('openai');

    $client = $app->make(ClientContract::class);

    OpenAI::withHttpHeaders(['X-Client-Request-Id' => 'request-1'])->models()->list();

    expect($handler->getLastRequest()->getHeaderLine('X-Client-Request-Id'))->toBe('request-1')
        ->and(OpenAI::getFacadeRoot())->toBe($client)
        ->and($app->make(ClientContract::class))->toBe($client);

    OpenAI::models()->list();

    expect($handler->getLastRequest()->hasHeader('X-Client-Request-Id'))->toBeFalse();
});

test('fake records requests made with custom HTTP headers', function () {
    $response = CreateResponse::fake();
    $fake = OpenAI::fake([$response]);

    $completion = OpenAI::withHttpHeaders(['X-Client-Request-Id' => 'request-1'])
        ->completions()->create([
            'model' => 'gpt-3.5-turbo-instruct',
            'prompt' => 'PHP is ',
        ]);

    expect($completion)->toBe($response);

    $fake->assertSent(Completions::class, 1);
});

test('fake returns the given response', function () {
    OpenAI::fake([
        CreateResponse::fake([
            'choices' => [
                [
                    'text' => 'awesome!',
                ],
            ],
        ]),
    ]);

    $completion = OpenAI::completions()->create([
        'model' => 'gpt-3.5-turbo-instruct',
        'prompt' => 'PHP is ',
    ]);

    expect($completion['choices'][0]['text'])->toBe('awesome!');
});

test('fake throws an exception if there is no more given response', function () {
    OpenAI::fake([
        CreateResponse::fake(),
    ]);

    OpenAI::completions()->create([
        'model' => 'gpt-3.5-turbo-instruct',
        'prompt' => 'PHP is ',
    ]);

    OpenAI::completions()->create([
        'model' => 'gpt-3.5-turbo-instruct',
        'prompt' => 'PHP is ',
    ]);
})->expectExceptionMessage('No fake responses left');

test('append more fake responses', function () {
    OpenAI::fake([
        CreateResponse::fake([
            'id' => 'cmpl-1',
        ]),
    ]);

    OpenAI::addResponses([
        CreateResponse::fake([
            'id' => 'cmpl-2',
        ]),
    ]);

    $completion = OpenAI::completions()->create([
        'model' => 'gpt-3.5-turbo-instruct',
        'prompt' => 'PHP is ',
    ]);

    expect($completion)
        ->id->toBe('cmpl-1');

    $completion = OpenAI::completions()->create([
        'model' => 'gpt-3.5-turbo-instruct',
        'prompt' => 'PHP is ',
    ]);

    expect($completion)
        ->id->toBe('cmpl-2');
});

test('fake can assert a request was sent', function () {
    OpenAI::fake([
        CreateResponse::fake(),
    ]);

    OpenAI::completions()->create([
        'model' => 'gpt-3.5-turbo-instruct',
        'prompt' => 'PHP is ',
    ]);

    OpenAI::assertSent(Completions::class, function (string $method, array $parameters): bool {
        return $method === 'create' &&
            $parameters['model'] === 'gpt-3.5-turbo-instruct' &&
            $parameters['prompt'] === 'PHP is ';
    });
});

test('fake throws an exception if a request was not sent', function () {
    OpenAI::fake([
        CreateResponse::fake(),
    ]);

    OpenAI::assertSent(Completions::class, function (string $method, array $parameters): bool {
        return $method === 'create' &&
            $parameters['model'] === 'gpt-3.5-turbo-instruct' &&
            $parameters['prompt'] === 'PHP is ';
    });
})->expectException(ExpectationFailedException::class);

test('fake can assert a request was sent on the resource', function () {
    OpenAI::fake([
        CreateResponse::fake(),
    ]);

    OpenAI::completions()->create([
        'model' => 'gpt-3.5-turbo-instruct',
        'prompt' => 'PHP is ',
    ]);

    OpenAI::completions()->assertSent(function (string $method, array $parameters): bool {
        return $method === 'create' &&
            $parameters['model'] === 'gpt-3.5-turbo-instruct' &&
            $parameters['prompt'] === 'PHP is ';
    });
});

test('fake can assert a request was sent n times', function () {
    OpenAI::fake([
        CreateResponse::fake(),
        CreateResponse::fake(),
    ]);

    OpenAI::completions()->create([
        'model' => 'gpt-3.5-turbo-instruct',
        'prompt' => 'PHP is ',
    ]);

    OpenAI::completions()->create([
        'model' => 'gpt-3.5-turbo-instruct',
        'prompt' => 'PHP is ',
    ]);

    OpenAI::assertSent(Completions::class, 2);
});

test('fake throws an exception if a request was not sent n times', function () {
    OpenAI::fake([
        CreateResponse::fake(),
        CreateResponse::fake(),
    ]);

    OpenAI::completions()->create([
        'model' => 'gpt-3.5-turbo-instruct',
        'prompt' => 'PHP is ',
    ]);

    OpenAI::assertSent(Completions::class, 2);
})->expectException(ExpectationFailedException::class);

test('fake can assert a request was not sent', function () {
    OpenAI::fake();

    OpenAI::assertNotSent(Completions::class);
});

test('fake throws an exception if a unexpected request was sent', function () {
    OpenAI::fake([
        CreateResponse::fake(),
    ]);

    OpenAI::completions()->create([
        'model' => 'gpt-3.5-turbo-instruct',
        'prompt' => 'PHP is ',
    ]);

    OpenAI::assertNotSent(Completions::class);
})->expectException(ExpectationFailedException::class);

test('fake can assert a request was not sent on the resource', function () {
    OpenAI::fake([
        CreateResponse::fake(),
    ]);

    OpenAI::completions()->assertNotSent();
});

test('fake can assert no request was sent', function () {
    OpenAI::fake();

    OpenAI::assertNothingSent();
});

test('fake throws an exception if any request was sent when non was expected', function () {
    OpenAI::fake([
        CreateResponse::fake(),
    ]);

    OpenAI::completions()->create([
        'model' => 'gpt-3.5-turbo-instruct',
        'prompt' => 'PHP is ',
    ]);

    OpenAI::assertNothingSent();
})->expectException(ExpectationFailedException::class);

test('fake replaces the client resolved from the container', function () {
    $app = app();

    $app->bind('config', fn (): Repository => new Repository([
        'openai' => [
            'api_key' => 'test',
        ],
    ]));

    (new ServiceProvider($app))->register();

    OpenAI::setFacadeApplication($app);

    $fake = OpenAI::fake([
        CreateResponse::fake([
            'choices' => [
                [
                    'text' => 'awesome!',
                ],
            ],
        ]),
    ]);

    expect($app->make(ClientContract::class))->toBe($fake)
        ->and($app->make('openai'))->toBe($fake);

    $completion = $app->make(ClientContract::class)->completions()->create([
        'model' => 'gpt-3.5-turbo-instruct',
        'prompt' => 'PHP is ',
    ]);

    expect($completion['choices'][0]['text'])->toBe('awesome!');
});

test('fake keeps replacing the client after the deferred service provider is loaded', function () {
    $app = new Application(sys_get_temp_dir());

    $app->bind('config', fn (): Repository => new Repository([
        'openai' => [
            'api_key' => 'test',
        ],
    ]));

    $provider = new ServiceProvider($app);
    $app->addDeferredServices(array_fill_keys($provider->provides(), ServiceProvider::class));

    OpenAI::setFacadeApplication($app);

    $fake = OpenAI::fake();

    expect($app->make(Client::class))->toBe($fake)
        ->and($app->make(ClientContract::class))->toBe($fake)
        ->and($app->make('openai'))->toBe($fake);
});
