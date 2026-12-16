<?php

namespace Hybrid\Core\Bootstrap;

use Hybrid\Contracts\Core\Application;
use Hybrid\Core\AliasLoader;
use Hybrid\Core\Facades\Facade;
use Hybrid\Core\PackageManifest;

class RegisterFacades {
    /**
     * Bootstrap the given application.
     *
     * @param \Hybrid\Contracts\Core\Application $app
     *
     * @return void
     */
    public function bootstrap( Application $app ) {
        Facade::clearResolvedInstances();

        Facade::setFacadeApplication( $app );

        $config = $app->make( 'config' );

        // No 'aliases' key in app.php: use the defaults. An empty list turns them
        // off; aliases from discovered packages are still merged below.
        $aliases = $config->has( 'app.aliases' )
            ? (array) $config->get( 'app.aliases' )
            : Facade::defaultAliases()->toArray();

        $aliases = array_merge(
            $aliases,
            $app->make( PackageManifest::class )->aliases()
        );

        AliasLoader::getInstance( $aliases )->register();
    }
}
