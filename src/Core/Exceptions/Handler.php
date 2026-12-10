<?php

namespace Hybrid\Core\Exceptions;

use Closure;
use Hybrid\Contracts\Container\Container;
use Hybrid\Contracts\Core\ExceptionRenderer;
use Hybrid\Contracts\Debug\ExceptionHandler;
use Hybrid\Contracts\Debug\ShouldntReport;
use Symfony\Component\Console\Application as ConsoleApplication;
use Throwable;

/**
 * A report-only exception handler.
 *
 * It logs through the bound `log` service, or PHP's error log when there is
 * none. Hybrid has no HTTP layer, so render() rethrows and leaves the page to
 * WordPress.
 */
class Handler implements ExceptionHandler {

    /**
     * Create a new exception handler instance.
     *
     * @param \Hybrid\Contracts\Container\Container $container
     *
     * @return void
     */
    public function __construct( protected Container $container ) {}

    /**
     * The callbacks that should be used during reporting.
     *
     * @var \Hybrid\Core\Exceptions\ReportableHandler[]
     */
    protected $reportCallbacks = [];

    /**
     * Register a reportable callback.
     *
     * @param callable $reportUsing
     *
     * @return \Hybrid\Core\Exceptions\ReportableHandler
     */
    public function reportable( callable $reportUsing ) {
        if ( ! $reportUsing instanceof Closure ) {
            $reportUsing = Closure::fromCallable( $reportUsing );
        }

        return $this->reportCallbacks[] = new ReportableHandler( $reportUsing );
    }

    /**
     * Report or log an exception.
     *
     * @param \Throwable $e
     *
     * @return void
     */
    public function report( Throwable $e ) {
        if ( ! $this->shouldReport( $e ) ) {
            return;
        }

        foreach ( $this->reportCallbacks as $reportCallback ) {
            if ( $reportCallback->handles( $e ) && false === $reportCallback( $e ) ) {
                return;
            }
        }

        if ( $this->container->bound( 'log' ) ) {
            $this->container->make( 'log' )->error( $e->getMessage(), [ 'exception' => $e ] );

            return;
        }

        error_log( (string) $e );
    }

    /**
     * Determine if the exception should be reported.
     *
     * @param \Throwable $e
     *
     * @return bool
     */
    public function shouldReport( Throwable $e ) {
        return ! $e instanceof ShouldntReport;
    }

    /**
     * Rethrow the exception: there is no HTTP response to render it into.
     *
     * When `app.exception_renderer` is `wordpress`, end the request with a
     * WordPress error page (status 500) instead.
     *
     * @param mixed      $request
     * @param \Throwable $e
     *
     * @return never
     *
     * @throws \Throwable
     */
    public function render( $request, Throwable $e ) {
        if ( 'wordpress' === $this->rendererSetting() ) { // phpcs:ignore WordPress.WP.CapitalPDangit -- config value, lowercase.
            $renderer = $this->container->bound( ExceptionRenderer::class )
                ? $this->container->make( ExceptionRenderer::class )
                : new WordPressRenderer();

            wp_die( $renderer->render( $e ), esc_html__( 'Error' ), [ 'response' => 500 ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the renderer escapes.
        }

        throw $e;
    }

    /**
     * The `app.exception_renderer` config value, or null.
     *
     * @return string|null
     */
    protected function rendererSetting() {
        return $this->container->bound( 'config' )
            ? $this->container->make( 'config' )->get( 'app.exception_renderer' )
            : null;
    }

    /**
     * Render an exception to the console.
     *
     * @param \Symfony\Component\Console\Output\OutputInterface $output
     * @param \Throwable                                        $e
     *
     * @return void
     */
    public function renderForConsole( $output, Throwable $e ) {
        ( new ConsoleApplication() )->renderThrowable( $e, $output );
    }

}
