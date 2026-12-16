<?php

use Hybrid\Contracts\Debug\ExceptionHandler;
use Hybrid\Core\Application;
use function Hybrid\report;
use function Hybrid\rescue;

it( 'rescue() returns the callback result, or the fallback without reporting', function () {
    new Application( $this->basePath );

    expect( rescue( fn() => 'ok' ) )->toBe( 'ok' )
        ->and( rescue( fn() => throw new RuntimeException( 'boom' ), 'fallback', false ) )->toBe( 'fallback' )
        ->and( rescue( fn() => throw new RuntimeException( 'boom' ), fn( $e ) => $e->getMessage(), false ) )->toBe( 'boom' );
} );

it( 'report() and rescue() send the exception to the bound handler', function () {
    $app     = new Application( $this->basePath );
    $handler = new class() implements ExceptionHandler {
        public array $reported = [];

        public function report( Throwable $e ) {
            $this->reported[] = $e->getMessage();
        }

        public function shouldReport( Throwable $e ) {
            return true;
        }

        public function render( $request, Throwable $e ) {}

        public function renderForConsole( $output, Throwable $e ) {}
    };
    $app->instance( ExceptionHandler::class, $handler );

    report( 'from a string' );
    rescue( fn() => throw new RuntimeException( 'from rescue' ) );

    expect( $handler->reported )->toBe( [ 'from a string', 'from rescue' ] );
} );
