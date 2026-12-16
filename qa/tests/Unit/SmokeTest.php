<?php

use Hybrid\Core\Application;

it( 'loads hybrid-core through the qa autoloader', function () {
    expect( class_exists( Application::class ) )->toBeTrue();
} );
