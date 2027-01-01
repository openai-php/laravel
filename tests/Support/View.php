<?php

use OpenAI\Laravel\Support\View;
use Symfony\Component\Console\Output\BufferedOutput;

it('renders the view to the given output', function () {
    $output = new BufferedOutput;
    View::renderUsing($output);

    View::render('components.badge', ['type' => 'INFO', 'content' => 'Hello there.']);

    expect($output->fetch())->toContain('INFO')->toContain('Hello there.');
});

it('closes the output buffer it opens', function () {
    View::renderUsing(new BufferedOutput);
    $level = ob_get_level();

    View::render('components.new-line');

    expect(ob_get_level())->toBe($level);
});
