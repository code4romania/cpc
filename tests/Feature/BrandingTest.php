<?php

test('the public site uses the ZEROTRAFIC name, logo, and favicon', function () {
    $this->get('/ro')
        ->assertSuccessful()
        ->assertSee('ZEROTRAFIC', false)
        ->assertSee('images/brand/logo.png', false)
        ->assertSee('favicon.png', false);
});

test('the public header is white with a larger logo and no tile behind it', function () {
    $html = $this->get('/ro')->assertSuccessful()->getContent();

    $header = substr($html, strpos($html, '<header'), strpos($html, '</header>') - strpos($html, '<header'));

    expect($header)
        ->toContain('<header class="bg-surface')
        ->not->toContain('bg-navy border-b')
        ->toContain('class="h-14 w-14 object-contain"')
        ->not->toContain('rounded-lg bg-white object-contain');
});
