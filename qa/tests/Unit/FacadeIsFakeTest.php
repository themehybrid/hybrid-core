<?php

use Hybrid\Container\Container;
use Hybrid\Core\Facades\Facade;
use Hybrid\Tools\Testing\Fakes\Fake;

class QaFakeableFacade extends Facade {

    protected static function getFacadeAccessor() {
        return 'qa.fakeable';
    }

}

it( 'reports whether the facade root is a test fake', function () {
    $app = new Container();
    $app->instance( 'qa.fakeable', new stdClass() );
    Facade::setFacadeApplication( $app );
    Facade::clearResolvedInstance( 'qa.fakeable' );

    QaFakeableFacade::getFacadeRoot();
    expect( QaFakeableFacade::isFake() )->toBeFalse();

    QaFakeableFacade::swap( new class() implements Fake {

    } );
    expect( QaFakeableFacade::isFake() )->toBeTrue();

    Facade::clearResolvedInstance( 'qa.fakeable' );
} );
