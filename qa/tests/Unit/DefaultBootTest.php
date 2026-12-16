<?php

use Hybrid\Core\Application;
use Hybrid\Core\Bootstrap\HandleExceptions;
use function Hybrid\report;
use function Hybrid\rescue;

function qa_current_exception_handler() {
    $current = set_exception_handler( null );
    restore_exception_handler();

    return $current;
}

// Pops every HandleExceptions handler off PHP's stack and returns how many there were.
function qa_pop_handle_exceptions(): int {
    $count = 0;

    while ( true ) {
        $current = qa_current_exception_handler();

        if ( ! is_array( $current ) || ! $current[0] instanceof HandleExceptions ) {
            return $count;
        }

        ++$count;
        restore_exception_handler();
    }
}

function qa_error_log_to_temp_file( callable $callback ): string {
    $log      = tempnam( sys_get_temp_dir(), 'hybrid-log' );
    $previous = ini_set( 'error_log', $log );

    try {
        $callback();
    } finally {
        ini_set( 'error_log', $previous );
    }

    $contents = file_get_contents( $log );
    unlink( $log );

    return $contents;
}

it( 'installs no exception handler unless the app opts in', function () {
    $before = qa_current_exception_handler();

    Application::configure( $this->basePath )->withStoragePath( $this->storagePath )->create()->bootstrap();

    expect( qa_current_exception_handler() )->toBe( $before );
} );

it( 'installs the handler once when withExceptions() is called twice', function () {
    Application::configure( $this->basePath )
        ->withStoragePath( $this->storagePath )
        ->withExceptions()
        ->withExceptions()
        ->create()
        ->bootstrap();

    expect( qa_pop_handle_exceptions() )->toBe( 1 );
} );

it( 'runs the boot step when withExceptions() comes after bootstrap', function () {
    $builder = Application::configure( $this->basePath )->withStoragePath( $this->storagePath );
    $builder->create()->bootstrap();

    $builder->withExceptions();

    expect( qa_pop_handle_exceptions() )->toBe( 1 );
} );

it( 'sends report() to error_log() when no handler is bound', function () {
    Application::configure( $this->basePath )->withStoragePath( $this->storagePath )->create();

    $log = qa_error_log_to_temp_file( fn() => report( 'boom' ) );

    expect( $log )->toContain( 'boom' );
} );

it( 'returns the fallback from rescue() and logs once', function () {
    Application::configure( $this->basePath )->withStoragePath( $this->storagePath )->create();

    $result = null;
    $log    = qa_error_log_to_temp_file( function () use ( &$result ) {
        $result = rescue( fn() => throw new RuntimeException( 'x' ), 'fb' );
    } );

    expect( $result )->toBe( 'fb' )
        ->and( substr_count( $log, 'RuntimeException' ) )->toBe( 1 );
} );
