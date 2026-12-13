<?php

use Inertia\Testing\AssertableInertia as Assert;

test('guests see the existing dashboard without internal activity history', function () {
    $this->get('/')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Dashboard/Index')
            ->where('auth.user', null)
            ->has('totalSpareParts')
            ->has('chartData')
            ->has('activities', 0));
});
