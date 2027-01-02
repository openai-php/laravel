<?php

namespace Tests\Pulse;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Pulse\Facades\Pulse;
use Livewire\Livewire;
use OpenAI\Laravel\Pulse\Livewire\OpenAIRequestsCard;
use OpenAI\Laravel\Pulse\Recorders\OpenAIRequests;
use OpenAI\Laravel\PulseServiceProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\PulseTestCase;

class Card extends PulseTestCase
{
    #[Test]
    public function the_provider_is_not_deferred(): void
    {
        // A deferred provider would never boot on a request to the dashboard.
        $this->assertFalse((new PulseServiceProvider($this->app))->isDeferred());
    }

    #[Test]
    public function the_card_is_registered_under_the_documented_name(): void
    {
        Livewire::withoutLazyLoading()
            ->test('openai.pulse.requests')
            ->assertOk()
            ->assertSee('Top 10 OpenAI Users');
    }

    #[Test]
    public function it_renders_without_results(): void
    {
        Livewire::withoutLazyLoading()
            ->test(OpenAIRequestsCard::class)
            ->assertSee('Top 10 OpenAI Users')
            ->assertSee('No results')
            ->assertViewHas('requests', fn ($requests) => $requests->isEmpty());
    }

    #[Test]
    public function it_shows_the_requests_per_endpoint(): void
    {
        $this->record(OpenAIRequests::TYPE_ENDPOINT, '["POST","chat\/completions"]', 3);
        $this->record(OpenAIRequests::TYPE_ENDPOINT, '["GET","models"]', 1);

        Livewire::withoutLazyLoading()
            ->test(OpenAIRequestsCard::class, ['type' => 'endpoint'])
            ->assertSee('Top 10 OpenAI Endpoints')
            ->assertSeeInOrder(['/chat/completions', '/models'])
            ->assertDontSee('select-openai-requests-by')
            ->assertViewHas('requests', fn ($requests): bool => $requests->map(fn ($row): array => (array) $row)->all() === [
                ['method' => 'POST', 'uri' => 'chat/completions', 'count' => 3],
                ['method' => 'GET', 'uri' => 'models', 'count' => 1],
            ]);
    }

    #[Test]
    public function it_shows_the_requests_per_user(): void
    {
        Schema::create('users', function ($table): void {
            $table->id();
            $table->string('name');
            $table->string('email');
        });

        DB::table('users')->insert(['id' => 7, 'name' => 'Taylor', 'email' => 'taylor@example.com']);

        $this->app['config']->set('auth.providers.users.model', User::class);

        $this->record(OpenAIRequests::TYPE_USER, '7', 2);
        $this->record(OpenAIRequests::TYPE_USER, '99', 1);

        Livewire::withoutLazyLoading()
            ->test(OpenAIRequestsCard::class, ['type' => 'user'])
            ->assertSee('Top 10 OpenAI Users')
            ->assertSeeInOrder(['Taylor', 'taylor@example.com', 'ID: 99'])
            ->assertViewHas('requests', fn ($requests): bool => $requests->pluck('count', 'key')->all() === [7 => 2, 99 => 1]);
    }

    #[Test]
    public function it_switches_the_aggregation_when_no_type_is_given(): void
    {
        $this->record(OpenAIRequests::TYPE_ENDPOINT, '["GET","models"]', 1);

        $card = Livewire::withoutLazyLoading()
            ->test(OpenAIRequestsCard::class)
            ->assertSeeHtml('select-openai-requests-by');

        $card->assertViewHas('aggregate', 'user');

        $card->set('openaiRequests', 'endpoint')
            ->assertViewHas('aggregate', 'endpoint')
            ->assertSee('/models');
    }

    #[Test]
    public function it_falls_back_to_users_for_an_unknown_aggregation(): void
    {
        Livewire::withoutLazyLoading()
            ->withQueryParams(['openaiRequests' => 'nope'])
            ->test(OpenAIRequestsCard::class)
            ->assertOk()
            ->assertViewHas('aggregate', 'user');
    }

    #[Test]
    public function it_limits_the_card_to_ten_entries(): void
    {
        foreach (range(1, 12) as $i) {
            $this->record(OpenAIRequests::TYPE_ENDPOINT, '["GET","models\/model-'.$i.'"]', 20 - $i);
        }

        Livewire::withoutLazyLoading()
            ->test(OpenAIRequestsCard::class, ['type' => 'endpoint'])
            ->assertSee('/models/model-10')
            ->assertDontSee('/models/model-11')
            ->assertSee('Limited to 10 entries');
    }

    #[Test]
    public function it_extrapolates_sampled_counts(): void
    {
        $this->app['config']->set('pulse.recorders.'.OpenAIRequests::class.'.sample_rate', 0.5);

        $this->record(OpenAIRequests::TYPE_ENDPOINT, '["GET","models"]', 3);

        Livewire::withoutLazyLoading()
            ->test(OpenAIRequestsCard::class, ['type' => 'endpoint'])
            ->assertSee('~6')
            ->assertSee('Sample rate: 0.5, Raw value: 3');
    }

    #[Test]
    public function it_renders_when_the_recorder_is_not_configured(): void
    {
        $this->app['config']->set('pulse.recorders', []);

        $this->record(OpenAIRequests::TYPE_ENDPOINT, '["GET","models"]', 1);

        Livewire::withoutLazyLoading()
            ->test(OpenAIRequestsCard::class, ['type' => 'endpoint'])
            ->assertOk()
            ->assertSee('/models');
    }

    private function record(string $type, string $key, int $times): void
    {
        foreach (range(1, $times) as $_) {
            Pulse::record($type, $key)->count();
        }

        Pulse::ingest();
    }
}
