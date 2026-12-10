<?php

use Hybrid\Core\Application;
use Hybrid\Core\Bootstrap\HandleExceptions;
use Hybrid\Tools\Config\Repository;

/**
 * A log that records what the error handler sends it.
 */
class QaErrorsLog {

    public array $errors = [];

    public array $shared = [];

    public array $sharedWhileLogging = [];

    public bool $fail = false;

    public function error( $message, array $context = [] ) {
        if ( $this->fail ) {
            throw new RuntimeException( 'logger down' );
        }

        $this->errors[]             = [ $message, $context['exception'] ?? null ];
        $this->sharedWhileLogging[] = $this->shared;
    }

    public function shareContext( array $context ) {
        $this->shared = array_merge( $this->shared, $context );

        return $this;
    }

    public function sharedContext() {
        return $this->shared;
    }

    public function withoutContext( ?array $keys = null ) {
        return $this;
    }

    public function flushSharedContext() {
        $this->shared = [];

        return $this;
    }

}

/**
 * Registers nothing with PHP and returns a set last error.
 */
class QaHandleExceptions extends HandleExceptions {

    public int $registered = 0;

    public ?array $error = null;

    public function matches( string $file, array $trace ): bool {
        return $this->fromProject( $file, $trace );
    }

    public function setPrevious( ?callable $previous ): void {
        $this->previous = $previous;
    }

    protected function registerHandlers(): void {
        ++$this->registered;
    }

    protected function lastError(): ?array {
        return $this->error;
    }

}

/**
 * An app with the given config and, unless $log is false, a collecting log.
 */
function qa_errors_app( string $basePath, array $config = [], $log = null ): Application {
    $app = new Application( $basePath );
    $app->instance( 'config', new Repository( $config ) );

    if ( false !== $log ) {
        $app->instance( 'log', $log ?? new QaErrorsLog() );
    }

    return $app;
}

/**
 * Create an exception from a file inside the given folder.
 */
function qa_exception_in( string $dir, string $message = 'boom' ): Throwable {
    $file = $dir . '/thrower-' . bin2hex( random_bytes( 3 ) ) . '.php';
    file_put_contents( $file, '<?php return new RuntimeException( ' . var_export( $message, true ) . ' );' );

    return require $file;
}

function qa_bootstrapped( Application $app ): QaHandleExceptions {
    $handler = new QaHandleExceptions();
    $handler->bootstrap( $app );

    return $handler;
}

it( 'reports a project exception then rethrows it', function () {
    $app     = qa_errors_app( $this->basePath );
    $handler = qa_bootstrapped( $app );
    $e       = qa_exception_in( $this->basePath );

    expect( fn() => $handler->handleException( $e ) )->toThrow( RuntimeException::class, 'boom' );

    expect( $app['log']->errors )->toBe( [ [ 'boom', $e ] ] )
        ->and( $app['log']->sharedWhileLogging )->toBe( [ [ 'hybrid_uncaught' => true ] ] );
} );

it( 'removes the uncaught flag after reporting and keeps shared context', function () {
    $log = new QaErrorsLog();
    $log->shareContext( [ 'request' => 'abc' ] );
    $handler = qa_bootstrapped( qa_errors_app( $this->basePath, [], $log ) );

    try {
        $handler->handleException( qa_exception_in( $this->basePath ) );
    } catch ( RuntimeException ) {
        // Handed on, as PHP would.
    }

    expect( $log->sharedWhileLogging )->toBe( [
        [
            'request'         => 'abc',
            'hybrid_uncaught' => true,
        ],
    ] )
        ->and( $log->shared )->toBe( [ 'request' => 'abc' ] );
} );

it( 'calls the previous handler instead of rethrowing', function () {
    $handler = qa_bootstrapped( qa_errors_app( $this->basePath ) );
    $seen    = [];
    $handler->setPrevious( function ( $e ) use ( &$seen ) {
        $seen[] = $e;
    } );
    $e = qa_exception_in( $this->basePath );

    $handler->handleException( $e );

    expect( $seen )->toBe( [ $e ] );
} );

it( 'does not report a foreign exception but still rethrows it', function () {
    $app     = qa_errors_app( $this->basePath );
    $handler = qa_bootstrapped( $app );
    $e       = qa_exception_in( hybrid_core_temp_dir( 'foreign' ) );

    expect( fn() => $handler->handleException( $e ) )->toThrow( RuntimeException::class, 'boom' );
    expect( $app['log']->errors )->toBe( [] );
} );

it( 'attributes a core-thrown error to the first frame outside core', function ( string $frame, bool $expected ) {
    $handler = qa_bootstrapped( qa_errors_app( $this->basePath ) );
    $core    = ABSPATH . WPINC . '/class-wp-query.php';
    $frame   = str_replace( '{base}', $this->basePath, $frame );

    expect( $handler->matches( $core, [ [ 'file' => ABSPATH . WPINC . '/plugin.php' ], [ 'file' => $frame ] ] ) )
        ->toBe( $expected );
} )->with( [
    'project frame' => [ '{base}/inc/query.php', true ],
    'other frame'   => [ '/elsewhere/plugin/main.php', false ],
] );

it( 'ignores project frames deeper than the throw site', function () {
    $handler = qa_bootstrapped( qa_errors_app( $this->basePath ) );

    expect( $handler->matches( '/elsewhere/plugin/shortcode.php', [ [ 'file' => $this->basePath . '/index.php' ] ] ) )
        ->toBeFalse();
} );

it( 'still hands on when the logger throws', function () {
    $log       = new QaErrorsLog();
    $log->fail = true;
    $handler   = qa_bootstrapped( qa_errors_app( $this->basePath, [], $log ) );
    $e         = qa_exception_in( $this->basePath );

    expect( fn() => $handler->handleException( $e ) )->toThrow( RuntimeException::class, 'boom' );
} );

it( 'does nothing without a bound log', function () {
    $app     = qa_errors_app( $this->basePath, [], false );
    $handler = qa_bootstrapped( $app );
    $e       = qa_exception_in( $this->basePath );
    $logFile = (string) ini_get( 'error_log' );
    $before  = $logFile && file_exists( $logFile ) ? filesize( $logFile ) : null;

    expect( fn() => $handler->handleException( $e ) )->toThrow( RuntimeException::class, 'boom' );

    clearstatcache();
    expect( $logFile && file_exists( $logFile ) ? filesize( $logFile ) : null )->toBe( $before );
} );

it( 'reports a project fatal at shutdown', function () {
    $app            = qa_errors_app( $this->basePath );
    $handler        = qa_bootstrapped( $app );
    $handler->error = [
        'type'    => E_ERROR,
        'message' => 'Allowed memory size exhausted',
        'file'    => $this->basePath . '/functions.php',
        'line'    => 3,
    ];

    $handler->handleShutdown();

    [ $message, $e ] = $app['log']->errors[0];
    expect( $app['log']->errors )->toHaveCount( 1 )
        ->and( $message )->toBe( 'Allowed memory size exhausted' )
        ->and( $e )->toBeInstanceOf( ErrorException::class )
        ->and( $e->getSeverity() )->toBe( E_ERROR )
        ->and( $e->getLine() )->toBe( 3 )
        ->and( $app['log']->sharedWhileLogging )->toBe( [ [ 'hybrid_uncaught' => true ] ] )
        ->and( $app['log']->shared )->toBe( [] );
} );

it( 'ignores fatals elsewhere and errors that are not fatal', function ( string $file, int $type ) {
    $app            = qa_errors_app( $this->basePath );
    $handler        = qa_bootstrapped( $app );
    $handler->error = [
        'type'    => $type,
        'message' => 'm',
        'file'    => str_replace( '{base}', $this->basePath, $file ),
        'line'    => 1,
    ];

    $handler->handleShutdown();

    expect( $app['log']->errors )->toBe( [] );
} )->with( [
    'fatal elsewhere' => [ '/elsewhere/plugin/main.php', E_ERROR ],
    'warning'         => [ '{base}/functions.php', E_WARNING ],
    'deprecation'     => [ '{base}/functions.php', E_DEPRECATED ],
] );

it( 'does not report the same uncaught exception twice', function () {
    $app     = qa_errors_app( $this->basePath );
    $handler = qa_bootstrapped( $app );
    $e       = qa_exception_in( $this->basePath );

    try {
        $handler->handleException( $e );
    } catch ( RuntimeException ) {
        // Handed on, as PHP would.
    }

    $handler->error = [
        'type'    => E_ERROR,
        'message' => 'Uncaught RuntimeException: boom',
        'file'    => $e->getFile(),
        'line'    => $e->getLine(),
    ];
    $handler->handleShutdown();

    expect( $app['log']->errors )->toHaveCount( 1 );
} );

it( 'registers handlers unless app.report_errors is false', function ( array $config, int $expected ) {
    $handler = qa_bootstrapped( qa_errors_app( $this->basePath, $config ) );

    expect( $handler->registered )->toBe( $expected );
} )->with( [
    'default' => [ [], 1 ],
    'off'     => [ [ 'app' => [ 'report_errors' => false ] ], 0 ],
] );

it( 'matches a base path written with mixed separators', function () {
    $mixed   = preg_replace( '#/#', '\\', $this->basePath, 1 );
    $handler = qa_bootstrapped( qa_errors_app( $mixed ) );

    expect( $handler->matches( str_replace( '\\', '/', $this->basePath ) . '/index.php', [] ) )->toBeTrue();
} );
