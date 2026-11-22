<?php

it('exposes app branding from config', function () {
    config(['app.name' => 'Campus Test']);

    $this->getJson(route('v1.meta'))
        ->assertOk()
        ->assertJsonPath('data.name', 'Campus Test')
        ->assertJsonPath('data.api_version', 'v1');
});
