<?php

use Hybrid\Container\Container;
use Hybrid\Contracts\Debug\ShouldntReport;
use Hybrid\Core\Exceptions\Handler;

class QaCollectingLog {

    public array $errors = [];

    public function error( $message, array $context = [] ) {
        $this->errors[] = [ $message, $context['exception'] ?? null ];
    }

}

class QaQuietException extends RuntimeException implements ShouldntReport {

}

it( 'reports an exception to the bound logger', function () {
    $container = new Container();
    $container->instance( 'log', $log = new QaCollectingLog() );
    $e = new RuntimeException( 'boom' );

    ( new Handler( $container ) )->report( $e );

    expect( $log->errors )->toBe( [ [ 'boom', $e ] ] );
} );

it( 'does not report a ShouldntReport exception', function () {
    $container = new Container();
    $container->instance( 'log', $log = new QaCollectingLog() );

    $handler = new Handler( $container );
    $handler->report( new QaQuietException( 'quiet' ) );

    expect( $log->errors )->toBe( [] )
        ->and( $handler->shouldReport( new QaQuietException() ) )->toBeFalse();
} );

it( 'runs reportable callbacks registered through withExceptions()', function () {
    $container = new Container();
    $container->instance( 'log', $log = new QaCollectingLog() );
    $handler = new Handler( $container );
    $seen    = [];

    ( new \Hybrid\Core\Configuration\Exceptions( $handler ) )->reportable( function ( RuntimeException $e ) use ( &$seen ) {
        $seen[] = $e->getMessage();
    } );
    $handler->report( new RuntimeException( 'boom' ) );
    $handler->report( new LogicException( 'other' ) );

    expect( $seen )->toBe( [ 'boom' ] )
        ->and( $log->errors )->toHaveCount( 2 );
} );

it( 'skips the log when a reportable callback stops it', function ( string $how ) {
    $container = new Container();
    $container->instance( 'log', $log = new QaCollectingLog() );
    $handler = new Handler( $container );

    if ( 'false' === $how ) {
        $handler->reportable( fn( RuntimeException $e ) => false );
    } else {
        $handler->reportable( function ( RuntimeException $e ) {} )->stop();
    }
    $handler->report( new RuntimeException( 'boom' ) );

    expect( $log->errors )->toBe( [] );
} )->with( [
    'returns false' => [ 'false' ],
    'stop()'        => [ 'stop' ],
] );

it( 'rethrows from render() because Hybrid has no HTTP response to build', function () {
    ( new Handler( new Container() ) )->render( null, new RuntimeException( 'up' ) );
} )->throws( RuntimeException::class, 'up' );
