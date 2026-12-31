<?php

declare(strict_types=1);

namespace OpenAI\Laravel\Pulse\Livewire;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\View;
use Laravel\Pulse\Facades\Pulse;
use Laravel\Pulse\Livewire\Card;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Url;
use OpenAI\Laravel\Pulse\Recorders\OpenAIRequests;

/**
 * @internal
 */
#[Lazy]
class OpenAIRequestsCard extends Card
{
    /**
     * The type of request aggregation to show.
     *
     * @var 'user'|'endpoint'|null
     */
    public ?string $type = null;

    /**
     * The openai requests type.
     *
     * @var 'user'|'endpoint'
     */
    #[Url]
    public string $openaiRequests = 'user';

    /**
     * Render the component.
     */
    public function render(): Renderable
    {
        // The value may come from the query string, so anything unknown falls back to the default.
        $aggregate = ($this->type ?? $this->openaiRequests) === 'endpoint' ? 'endpoint' : 'user';

        [$requests, $time, $runAt] = $this->remember(
            function () use ($aggregate): Collection {
                /** @var Collection<int, object{key: string, count: int|string}> $counts */
                $counts = $this->aggregate(
                    $aggregate === 'user' ? OpenAIRequests::TYPE_USER : OpenAIRequests::TYPE_ENDPOINT,
                    'count',
                    limit: 11,
                );

                if ($aggregate === 'user') {
                    $users = Pulse::resolveUsers($counts->pluck('key'));

                    return $counts->map(fn (object $row): object => (object) [
                        'key' => $row->key,
                        'user' => $users->find($row->key),
                        'count' => (int) $row->count,
                    ]);
                }

                return $counts->map(function (object $row): object {
                    /** @var array{0: string, 1: string} $endpoint */
                    $endpoint = json_decode($row->key, flags: JSON_THROW_ON_ERROR);

                    return (object) [
                        'method' => $endpoint[0],
                        'uri' => $endpoint[1],
                        'count' => (int) $row->count,
                    ];
                });
            },
            $aggregate
        );

        return View::make('openai-php::livewire.openai-requests', [
            'time' => $time,
            'runAt' => $runAt,
            'config' => Config::get('pulse.recorders.'.OpenAIRequests::class),
            'requests' => $requests,
            'aggregate' => $aggregate,
        ]);
    }
}
