<?php

namespace Tests\Pulse;

use Illuminate\Support\Facades\DB;
use Laravel\Pulse\Facades\Pulse;
use OpenAI\Laravel\Facades\OpenAI;
use PHPUnit\Framework\Attributes\Test;
use Tests\PulseTestCase;

class RecorderConfiguration extends PulseTestCase
{
    /**
     * The groups documented in the README.
     */
    protected array $recorder = [
        'ignore' => ['#^models#'],
        'groups' => [
            '/(.*)\/(asst_)[0-9a-zA-Z]*(.*)/' => '\1/\2*\3',
            '/(.*)\/(file-)[0-9a-zA-Z]*(.*)/' => '\1/\2*\3',
            '/(.*)\/(ft-)[0-9a-zA-Z]*(.*)/' => '\1/\2*\3',
            '/(.*)\/(thread_)[0-9a-zA-Z]*(.*)\/(run_)[0-9a-zA-Z]*(.*)\/(step_)[0-9a-zA-Z]*(.*)/' => '\1/\2*\3/\4*\5/\6*\7',
            '/(.*)\/(thread_)[0-9a-zA-Z]*(.*)\/(run_)[0-9a-zA-Z]*(.*)/' => '\1/\2*\3/\4*\5',
            '/(.*)\/(thread_)[0-9a-zA-Z]*(.*)\/(msg_)[0-9a-zA-Z]*(.*)/' => '\1/\2*\3/\4*\5',
            '/(.*)\/(thread_)[0-9a-zA-Z]*(.*)/' => '\1/\2*\3',
        ],
    ];

    #[Test]
    public function it_groups_endpoints(): void
    {
        $this->mockResponses(...array_fill(0, 6, $this->listResponse()));

        OpenAI::threads()->messages()->list('thread_abc123');
        OpenAI::threads()->messages()->list('thread_def456');
        OpenAI::threads()->runs()->list('thread_abc123');
        OpenAI::threads()->runs()->steps()->list('thread_abc123', 'run_abc123');
        OpenAI::assistants()->list();
        OpenAI::files()->list();
        Pulse::ingest();

        $this->assertSame([
            '["GET","assistants"]' => 1,
            '["GET","files"]' => 1,
            '["GET","threads\/thread_*\/messages"]' => 2,
            '["GET","threads\/thread_*\/runs"]' => 1,
            '["GET","threads\/thread_*\/runs\/run_*\/steps"]' => 1,
        ], DB::table('pulse_entries')->orderBy('key')->get()->countBy('key')->all());
    }

    #[Test]
    public function it_ignores_endpoints(): void
    {
        $this->mockResponses($this->listResponse(), $this->listResponse());

        OpenAI::models()->list();
        OpenAI::files()->list();
        Pulse::ingest();

        $this->assertSame(['["GET","files"]'], DB::table('pulse_entries')->pluck('key')->all());
    }
}
