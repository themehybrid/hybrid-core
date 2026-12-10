<?php

use Hybrid\Core\Application;
use Hybrid\Core\Tests\Fixtures\Events\DemoEvent;
use Hybrid\Core\Tests\Fixtures\Listeners\DemoListener;
use Hybrid\Events\Discovery\DiscoverEvents;
use Hybrid\Events\Discovery\EventServiceProvider;

/**
 * An app configured through withEvents(), booted, with qa/tests as its base path.
 */
function qa_with_events_app( iterable|bool $discover ): Application {
    $storage = sys_get_temp_dir() . '/hybrid-qa-with-events-' . bin2hex( random_bytes( 4 ) );
    mkdir( $storage, 0777, true );

    $app = Application::configure( realpath( dirname( __DIR__ ) ) )
        ->withStoragePath( $storage )
        ->withEvents( $discover )
        ->create();

    ob_start();
    $app->bootstrap();
    ob_end_clean();

    return $app;
}

/**
 * Put the static discovery settings back as a fresh process has them.
 */
function qa_reset_event_discovery(): void {
    ( fn() => [ static::$eventDiscoveryPaths = null, static::$shouldDiscoverEvents = true ] )
        ->bindTo( null, EventServiceProvider::class )();
}

beforeEach( function () {
    DemoListener::$handled = [];
    qa_reset_event_discovery();

    // The fixtures live under qa/tests, mapped to Hybrid\Core\Tests\.
    DiscoverEvents::guessClassNamesUsing( static function ( SplFileInfo $file, string $basePath ) {
        $relative = trim( substr( $file->getRealPath(), strlen( realpath( $basePath ) ) ), DIRECTORY_SEPARATOR );

        return 'Hybrid\\Core\\Tests\\' . str_replace( DIRECTORY_SEPARATOR, '\\', substr( $relative, 0, -4 ) );
    } );
} );

afterEach( function () {
    DiscoverEvents::$guessClassNamesUsingCallback = null;
    qa_reset_event_discovery();
} );

it( 'discovers listeners in the folders given to withEvents()', function () {
    $app = qa_with_events_app( [ dirname( __DIR__ ) . '/Fixtures/Listeners' ] );

    $app['events']->dispatch( new DemoEvent( 'found' ) );

    expect( DemoListener::$handled )->toBe( [ 'found' ] );
} );

it( 'registers the core discovery provider from withEvents()', function () {
    $app = qa_with_events_app( true );

    expect( $app->getProvider( EventServiceProvider::class ) )->toBeInstanceOf( EventServiceProvider::class );
} );

it( 'leaves event discovery off unless the app calls withEvents()', function () {
    $storage = sys_get_temp_dir() . '/hybrid-qa-with-events-' . bin2hex( random_bytes( 4 ) );
    mkdir( $storage, 0777, true );

    $app = Application::configure( realpath( dirname( __DIR__ ) ) )->withStoragePath( $storage )->create();

    ob_start();
    $app->bootstrap();
    ob_end_clean();

    expect( $app->getProvider( EventServiceProvider::class ) )->toBeNull()
        ->and( $app->bound( 'events' ) )->toBeTrue();
} );

it( 'turns discovery off with withEvents( false )', function () {
    $app = qa_with_events_app( false );

    $app['events']->dispatch( new DemoEvent( 'ignored' ) );

    expect( DemoListener::$handled )->toBe( [] )
        ->and( $app->getProvider( EventServiceProvider::class ) )->toBeInstanceOf( EventServiceProvider::class );
} );
