<?php

namespace Hybrid\Core\Bootstrap;

use ErrorException;
use Hybrid\Contracts\Core\Application;
use Hybrid\Contracts\Debug\ExceptionHandler;
use Hybrid\Core\Exceptions\Handler;
use Throwable;

/**
 * Reports the project's own uncaught exceptions and fatal errors, then leaves
 * them to WordPress.
 *
 * Unlike Laravel's HandleExceptions, this changes nothing about how PHP or
 * WordPress handle errors: no error handler, no error_reporting() or
 * display_errors change, and every exception is handed on, so WordPress's
 * fatal error handler, recovery mode and debug.log work as before.
 */
class HandleExceptions {

    /**
     * PHP error types that end the request.
     */
    protected const FATAL = E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR | E_RECOVERABLE_ERROR;

    /**
     * Reserved memory so reporting can run after memory is exhausted.
     *
     * @var string|null
     */
    public static $reservedMemory;

    /**
     * The application instance.
     *
     * @var \Hybrid\Contracts\Core\Application
     */
    protected $app;

    /**
     * The project folder, normalized, with a trailing slash.
     *
     * @var string
     */
    protected $basePath;

    /**
     * The exception handler that was set before ours.
     *
     * @var callable|null
     */
    protected $previous;

    /**
     * Whether an uncaught exception reached our handler this request.
     *
     * @var bool
     */
    protected $handledUncaught = false;

    /**
     * Bootstrap the given application.
     *
     * @param \Hybrid\Contracts\Core\Application $app
     *
     * @return void
     */
    public function bootstrap( Application $app ) {
        if ( $app->bound( 'config' ) && false === $app->make( 'config' )->get( 'app.report_errors', true ) ) {
            return;
        }

        $this->app      = $app;
        $this->basePath = $this->normalize( $app->basePath() ) . '/';

        static::$reservedMemory = str_repeat( 'x', 32768 );

        $this->registerHandlers();
    }

    /**
     * Report an uncaught exception from the project, then hand it on.
     *
     * @param \Throwable $e
     *
     * @return void
     *
     * @throws \Throwable
     */
    public function handleException( Throwable $e ) {
        static::$reservedMemory = null;
        $this->handledUncaught  = true;

        if ( $this->fromProject( $e->getFile(), $e->getTrace() ) ) {
            $this->report( $e );
        }

        if ( $this->previous ) {
            ( $this->previous )( $e );

            return;
        }

        // Never restore_exception_handler() first: that re-enters this handler.
        throw $e;
    }

    /**
     * Report a fatal error from the project that was not an exception.
     *
     * @return void
     */
    public function handleShutdown() {
        static::$reservedMemory = null;

        // That fatal is the uncaught exception handleException() already saw.
        if ( $this->handledUncaught ) {
            return;
        }

        $error = $this->lastError();

        if ( ! $error || ! ( $error['type'] & static::FATAL ) || ! $this->fromProject( $error['file'], [] ) ) {
            return;
        }

        $this->report( new ErrorException( $error['message'], 0, $error['type'], $error['file'], $error['line'] ) );
    }

    /**
     * Register our handlers with PHP, keeping the previous exception handler.
     */
    protected function registerHandlers(): void {
        $this->previous = set_exception_handler( [ $this, 'handleException' ] );

        register_shutdown_function( [ $this, 'handleShutdown' ] );
    }

    /**
     * Get the last PHP error.
     *
     * @return array|null
     */
    protected function lastError(): ?array {
        return error_get_last();
    }

    /**
     * Determine if an error raised in the given file belongs to the project.
     *
     * The throw site decides. When it is in WordPress core, the first frame
     * outside core decides instead. Deeper frames never count: theme templates
     * sit in the trace of nearly every front-end error.
     *
     * @param string $file
     * @param array  $trace
     */
    protected function fromProject( string $file, array $trace ): bool {
        if ( $this->inBasePath( $file ) ) {
            return true;
        }

        if ( ! $this->inCore( $file ) ) {
            return false;
        }

        foreach ( $trace as $frame ) {
            if ( empty( $frame['file'] ) || $this->inCore( $frame['file'] ) ) {
                continue;
            }

            return $this->inBasePath( $frame['file'] );
        }

        return false;
    }

    /**
     * Send the error to the exception handler, flagged as uncaught.
     *
     * @param \Throwable $e
     *
     * @return void
     */
    protected function report( Throwable $e ) {
        // Without a logger, Handler::report() would repeat WordPress's debug.log line.
        if ( ! $this->app->bound( 'log' ) ) {
            return;
        }

        try {
            $log = $this->app->make( 'log' );

            if ( method_exists( $log, 'shareContext' ) ) {
                $log->shareContext( [ 'hybrid_uncaught' => true ] );
            }

            $handler = $this->app->bound( ExceptionHandler::class )
                ? $this->app->make( ExceptionHandler::class )
                : $this->app->make( Handler::class );

            try {
                $handler->report( $e );
            } finally {
                $this->unflag( $log );
            }
        } catch ( Throwable ) {
            // A broken logger must never stop WordPress from handling the error.
        }
    }

    /**
     * Remove the uncaught flag again, so logs written later in the request
     * (WordPress shutdown hooks run after this) are not marked uncaught.
     *
     * @param object $log
     *
     * @return void
     */
    protected function unflag( $log ) {
        if ( ! method_exists( $log, 'sharedContext' ) || ! method_exists( $log, 'flushSharedContext' ) ) {
            return;
        }

        $shared = $log->sharedContext();
        unset( $shared['hybrid_uncaught'] );

        // withoutContext() clears open channels; flush + reshare clears channels opened later.
        $log->withoutContext( [ 'hybrid_uncaught' ] );
        $log->flushSharedContext();

        if ( $shared ) {
            $log->shareContext( $shared );
        }
    }

    /**
     * Determine if the file is inside the project folder.
     *
     * @param string $file
     */
    protected function inBasePath( string $file ): bool {
        return str_starts_with( $this->normalize( $file ), $this->basePath );
    }

    /**
     * Determine if the file is part of WordPress core.
     *
     * @param string $file
     */
    protected function inCore( string $file ): bool {
        if ( ! defined( 'ABSPATH' ) || ! defined( 'WPINC' ) ) {
            return false;
        }

        $file = $this->normalize( $file );

        return str_starts_with( $file, $this->normalize( ABSPATH . WPINC ) . '/' )
            || str_starts_with( $file, $this->normalize( ABSPATH . 'wp-admin' ) . '/' );
    }

    /**
     * Normalize a path so different spellings of one folder compare equal.
     *
     * @param string $path
     */
    protected function normalize( string $path ): string {
        return rtrim( wp_normalize_path( realpath( $path ) ?: $path ), '/' );
    }

}
