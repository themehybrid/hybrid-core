<?php

use Hybrid\Core\Application;

beforeEach( function () {
    $this->savedEnv    = $_ENV['HYBRID_CORE_BASE_PATH'] ?? null;
    $this->savedServer = $_SERVER['HYBRID_CORE_BASE_PATH'] ?? null;
    unset( $_ENV['HYBRID_CORE_BASE_PATH'], $_SERVER['HYBRID_CORE_BASE_PATH'] );
} );

afterEach( function () {
    unset( $_ENV['HYBRID_CORE_BASE_PATH'], $_SERVER['HYBRID_CORE_BASE_PATH'] );

    if ( null !== $this->savedEnv ) {
        $_ENV['HYBRID_CORE_BASE_PATH'] = $this->savedEnv;
    }

    if ( null !== $this->savedServer ) {
        $_SERVER['HYBRID_CORE_BASE_PATH'] = $this->savedServer;
    }
} );

it( 'returns HYBRID_CORE_BASE_PATH from $_ENV', function () {
    $_ENV['HYBRID_CORE_BASE_PATH'] = $this->basePath;

    expect( Application::inferBasePath() )->toBe( $this->basePath );
} );

it( 'returns HYBRID_CORE_BASE_PATH from $_SERVER', function () {
    $_SERVER['HYBRID_CORE_BASE_PATH'] = $this->basePath;

    expect( Application::inferBasePath() )->toBe( $this->basePath );
} );

it( 'returns null when HYBRID_CORE_BASE_PATH is not set', function () {
    expect( Application::inferBasePath() )->toBeNull();
} );

it( 'configure() throws without a base path or HYBRID_CORE_BASE_PATH', fn() => Application::configure() )
    ->throws( InvalidArgumentException::class, 'Hybrid Core needs a base path' );

it( 'configure() uses HYBRID_CORE_BASE_PATH when no path is passed', function () {
    $_ENV['HYBRID_CORE_BASE_PATH'] = $this->basePath;

    expect( Application::configure()->create()->basePath() )->toBe( $this->basePath );
} );
