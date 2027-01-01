<p align="center">
    <p align="center">
        <a href="https://github.com/openai-php/laravel/actions"><img alt="GitHub Workflow Status (master)" src="https://img.shields.io/github/actions/workflow/status/openai-php/laravel/tests.yml?branch=main&label=tests&style=round-square"></a>
        <a href="https://packagist.org/packages/openai-php/laravel"><img alt="Total Downloads" src="https://img.shields.io/packagist/dt/openai-php/laravel"></a>
        <a href="https://packagist.org/packages/openai-php/laravel"><img alt="Latest Version" src="https://img.shields.io/packagist/v/openai-php/laravel"></a>
        <a href="https://packagist.org/packages/openai-php/laravel"><img alt="License" src="https://img.shields.io/github/license/openai-php/laravel"></a>
    </p>
</p>

------
**OpenAI PHP** for Laravel is a community-maintained PHP API client that allows you to interact with the [Open AI API](https://platform.openai.com/docs/api-reference/introduction). If you or your business relies on this package, it's important to support the developers who have contributed their time and effort to create and maintain this valuable tool:

- Nuno Maduro: **[github.com/sponsors/nunomaduro](https://github.com/sponsors/nunomaduro)**
- Sandro Gehri: **[github.com/sponsors/gehrisandro](https://github.com/sponsors/gehrisandro)**

> **Note:** This repository contains the integration code of the **OpenAI PHP** for Laravel. If you want to use the **OpenAI PHP** client in a framework-agnostic way, take a look at the [openai-php/client](https://github.com/openai-php/client) repository.


## Get Started

> **Requires [PHP 8.2+](https://www.php.net/releases/)**

First, install OpenAI via the [Composer](https://getcomposer.org/) package manager:

```bash
composer require openai-php/laravel
```

Next, execute the install command:

```bash
php artisan openai:install
```

This will create a `config/openai.php` configuration file in your project, which you can modify to your needs
using environment variables.
Blank environment variables for the OpenAI API key and organization id are already appended to your `.env` file.

```env
OPENAI_API_KEY=sk-...
OPENAI_ORGANIZATION=org-...
```

Finally, you may use the `OpenAI` facade to access the OpenAI API:

```php
use OpenAI\Laravel\Facades\OpenAI;

$response = OpenAI::responses()->create([
    'model' => 'gpt-5',
    'input' => 'Hello!',
]);

echo $response->outputText; // Hello! How can I assist you today?
```

## Configuration

Configuration is done via environment variables or directly in the configuration file (`config/openai.php`).

### OpenAI API Key and Organization

Specify your OpenAI API Key and organization. This will be
used to authenticate with the OpenAI API - you can find your API key
and organization on your OpenAI dashboard, at https://openai.com.

```env
OPENAI_API_KEY=
OPENAI_ORGANIZATION=
```

### OpenAI Admin API Key

The usage and the costs of your organization, like `OpenAI::usage()->costs()`, need an
[admin API key](https://platform.openai.com/settings/organization/admin-keys). It won't be used for any other request.

```env
OPENAI_ADMIN_KEY=sk-admin-...
```

### OpenAI Project

For implementations that require a project ID, you can specify 
the OpenAI project ID in your environment variables.

```env
OPENAI_PROJECT=proj_...
```

### OpenAI API Base URL

The base URL for the OpenAI API. By default, this is set to `api.openai.com/v1`.

```env
OPENAI_BASE_URL=
```

### Request Timeout

The timeout may be used to specify the maximum number of seconds to wait
for a response. By default, the client will time out after 30 seconds.

```env
OPENAI_REQUEST_TIMEOUT=
```

## Usage

For usage examples, take a look at the [openai-php/client](https://github.com/openai-php/client) repository.

### Per-request HTTP headers

Use `withHttpHeaders()` to add headers to a request. It returns a new client, so subsequent calls through the facade keep their original headers.

```php
use Illuminate\Support\Str;
use OpenAI\Laravel\Facades\OpenAI;

$response = OpenAI::withHttpHeaders([
    'X-Client-Request-Id' => (string) Str::uuid(),
])->responses()->create([
    'model' => 'gpt-5',
    'input' => 'Hello!',
]);
```

## Testing

The `OpenAI` facade comes with a `fake()` method that allows you to fake the API responses.

The fake responses are returned in the order they are provided to the `fake()` method.

All responses are having a `fake()` method that allows you to easily create a response object by only providing the parameters relevant for your test case.

```php
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Responses\Responses\CreateResponse;

OpenAI::fake([
    CreateResponse::fake([
        'choices' => [
            [
                'text' => 'awesome!',
            ],
        ],
    ]),
]);

$response = OpenAI::responses()->create([
    'model' => 'gpt-5',
    'input' => 'PHP is ',
]);

expect($response->outputText)->toBe('awesome!');
```

After the requests have been sent there are various methods to ensure that the expected requests were sent:

```php
use OpenAI\Resources\Responses;

// assert completion create request was sent
OpenAI::assertSent(Responses::class, function (string $method, array $parameters): bool {
    return $method === 'create' &&
        $parameters['model'] === 'gpt-5' &&
        $parameters['prompt'] === 'PHP is ';
});
```

For more testing examples, take a look at the [openai-php/client](https://github.com/openai-php/client#testing) repository.

## Webhooks

You can easily handle OpenAI webhooks using the built-in webhook receiver. Start by enabling the webhook receiver:

```env
OPENAI_WEBHOOK_ENABLED=true
```

Register the webhook on your OpenAI dashboard, at https://openai.com.

### Webhook Endpoint

By default, the webhook endpoint is configured to `/openai/webhook`. You can customize this URL by changing the `openai.webhook.uri` configuration value.

```env
OPENAI_WEBHOOK_URI=/openai/webhook
```

### Webhook Signing Secret

Then, add your webhook signing secret to your `.env` file:

```env
OPENAI_WEBHOOK_SECRET=whsec_...
```

Now you're ready to handle incoming webhooks. All events received will be dispatched as Laravel events, which you can listen to in your application.

```php
use Illuminate\Support\Facades\Event;
use OpenAI\Enums\Webhooks\WebhookEvent;
use OpenAI\Laravel\Events\WebhookReceived;

Event::listen(WebhookReceived::class, function (WebhookReceived $event) {
    if ($event->type === WebhookEvent::ResponseCompleted) {
        $payload = $event->payload;
        
        // Handle the completed response...
    }
});
```

## Events

The requests made to the OpenAI API can be dispatched as Laravel events. This is disabled by default, enable it in your `.env` file:

```env
OPENAI_EVENTS_ENABLED=true
```

If you published the configuration file before this option existed, add it to your `config/openai.php` first:

```php
'events' => [
    'enabled' => env('OPENAI_EVENTS_ENABLED', false),
],
```

An `OpenAI\Events\RequestHandled` event is dispatched after each successful request. Streamed requests dispatch an `OpenAI\Events\StreamOpened` event instead, once the stream is open.

```php
use Illuminate\Support\Facades\Event;
use OpenAI\Events\RequestHandled;

Event::listen(RequestHandled::class, function (RequestHandled $event) {
    $uri = $event->payload->uri->toString(); // "chat/completions"
    $response = $event->response;
});
```

> **Note:** The events carry the parameters and the response of the request, which may end up in tools that record all events, such as Laravel Telescope.

## Laravel Pulse

This package provides a [Laravel Pulse](https://pulse.laravel.com) card to show statistics about your OpenAI usage.

The card supports two metrics:
- **Requests per user**: Shows the number of requests per authenticated user. Requests made without an authenticated user, such as from a queued job or a console command, are not counted here.
- **Requests per endpoint**: Shows the number of requests per endpoint.

Both regular and streamed requests are counted.

### Installation

First, make sure Laravel Pulse is [installed](https://laravel.com/docs/pulse#installation) and that the [events](#events) are enabled, as the card relies on them:

```env
OPENAI_EVENTS_ENABLED=true
```

Next, you need to register the recorder in your `config/pulse.php` file:

```php
'recorders' => [
    // ...

    \OpenAI\Laravel\Pulse\Recorders\OpenAIRequests::class => [
        'enabled' => env('PULSE_OPENAI_REQUESTS_ENABLED', true),
        'sample_rate' => env('PULSE_OPENAI_REQUESTS_SAMPLE_RATE', 1),
        'ignore' => [],
        'groups' => [
            '/(.*)\/(asst_)[0-9a-zA-Z]*(.*)/' => '\1/\2*\3',
            '/(.*)\/(file-)[0-9a-zA-Z]*(.*)/' => '\1/\2*\3',
            '/(.*)\/(ft-)[0-9a-zA-Z]*(.*)/' => '\1/\2*\3',
            '/(.*)\/(thread_)[0-9a-zA-Z]*(.*)\/(run_)[0-9a-zA-Z]*(.*)\/(step_)[0-9a-zA-Z]*(.*)/' => '\1/\2*\3/\4*\5/\6*\7',
            '/(.*)\/(thread_)[0-9a-zA-Z]*(.*)\/(run_)[0-9a-zA-Z]*(.*)/' => '\1/\2*\3/\4*\5',
            '/(.*)\/(thread_)[0-9a-zA-Z]*(.*)\/(msg_)[0-9a-zA-Z]*(.*)/' => '\1/\2*\3/\4*\5',
            '/(.*)\/(thread_)[0-9a-zA-Z]*(.*)/' => '\1/\2*\3',
        ],
    ],
],
```

### Usage

Finally, add the card to your pulse `dashboard.blade.php` or any other Blade file.

```blade
<livewire:openai.pulse.requests />
```

If you want to be specific about the metric to show, you can pass it as `type`:

```blade
<livewire:openai.pulse.requests type="endpoint" />

<livewire:openai.pulse.requests type="user" />
```

---

OpenAI PHP for Laravel is an open-sourced software licensed under the **[MIT license](https://opensource.org/licenses/MIT)**.
