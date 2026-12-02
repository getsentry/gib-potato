<?php

beforeEach(function () {
    config(['services.dieter.token' => 'test-token']);
});

it('rejects requests without the service token', function () {
    $this->getJson('/debug-exception')->assertUnauthorized();
});

it('throws an exception for authorized requests', function () {
    $this->withoutExceptionHandling();

    $this->getJson('/debug-exception', ['Authorization' => 'test-token']);
})->throws(RuntimeException::class, 'Dieter debug exception');
