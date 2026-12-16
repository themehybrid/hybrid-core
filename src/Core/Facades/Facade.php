<?php

namespace Hybrid\Core\Facades;

use Closure;
use Hybrid\Events\Facades\Event;
use Hybrid\Filesystem\Facades\File;
use Hybrid\Tools\Arr;
use Hybrid\Tools\Benchmark;
use Hybrid\Tools\Collection;
use Hybrid\Tools\Facades\Config;
use Hybrid\Tools\Str;
use Hybrid\Tools\Testing\Fakes\Fake;
use RuntimeException;

abstract class Facade {
    /**
     * The application instance being facaded.
     *
     * @var \Hybrid\Contracts\Core\Application|null
     */
    protected static $app;

    /**
     * The resolved object instances.
     *
     * @var array
     */
    protected static $resolvedInstance;

    /**
     * Indicates if the resolved instance should be cached.
     *
     * @var bool
     */
    protected static $cached = true;

    /**
     * Run a Closure when the facade has been resolved.
     *
     * @param \Closure $callback
     *
     * @return void
     */
    public static function resolved( Closure $callback ) {
        $accessor = static::getFacadeAccessor();

        if ( true === static::$app->resolved( $accessor ) ) {
            $callback( static::getFacadeRoot(), static::$app );
        }

        static::$app->afterResolving( $accessor, function ( $service, $app ) use ( $callback ) {
            $callback( $service, $app );
        } );
    }

    /**
     * Hotswap the underlying instance behind the facade.
     *
     * @param mixed $instance
     *
     * @return void
     */
    public static function swap( $instance ) {
        static::$resolvedInstance[ static::getFacadeAccessor() ] = $instance;

        if ( isset( static::$app ) ) {
            static::$app->instance( static::getFacadeAccessor(), $instance );
        }
    }

    /**
     * Determines whether a "fake" has been set as the facade instance.
     *
     * @return bool
     */
    public static function isFake() {
        $name = static::getFacadeAccessor();

        return isset( static::$resolvedInstance[ $name ] ) &&
            static::$resolvedInstance[ $name ] instanceof Fake;
    }

    /**
     * Get the root object behind the facade.
     *
     * @return mixed
     */
    public static function getFacadeRoot() {
        return static::resolveFacadeInstance( static::getFacadeAccessor() );
    }

    /**
     * Get the registered name of the component.
     *
     * @return string
     *
     * @throws \RuntimeException
     */
    protected static function getFacadeAccessor() {
        throw new RuntimeException( 'Facade does not implement getFacadeAccessor method.' );
    }

    /**
     * Resolve the facade root instance from the container.
     *
     * @param string $name
     *
     * @return mixed
     */
    protected static function resolveFacadeInstance( $name ) {
        if ( isset( static::$resolvedInstance[ $name ] ) ) {
            return static::$resolvedInstance[ $name ];
        }

        if ( static::$app ) {
            if ( static::$cached ) {
                return static::$resolvedInstance[ $name ] = static::$app[ $name ];
            }

            return static::$app[ $name ];
        }
    }

    /**
     * Clear a resolved facade instance.
     *
     * @param string $name
     *
     * @return void
     */
    public static function clearResolvedInstance( $name = null ) {
        unset( static::$resolvedInstance[ $name ?? static::getFacadeAccessor() ] );
    }

    /**
     * Clear all of the resolved instances.
     *
     * @return void
     */
    public static function clearResolvedInstances() {
        static::$resolvedInstance = [];
    }

    /**
     * Get the application default aliases.
     *
     * @return \Hybrid\Tools\Collection
     */
    public static function defaultAliases() {
        return new Collection( [
            'Hybrid\App' => App::class,
            'Arr'        => Arr::class,
            'Benchmark'  => Benchmark::class,
            'Config'     => Config::class,
            // 'Context' => Context::class,
            'Event'      => Event::class,
            'File'       => File::class,
            'Str'        => Str::class,
        ] );
    }

    /**
     * Get the application instance behind the facade.
     *
     * @return \Hybrid\Contracts\Core\Application|null
     */
    public static function getFacadeApplication() {
        return static::$app;
    }

    /**
     * Set the application instance.
     *
     * @param \Hybrid\Contracts\Core\Application|null $app
     *
     * @return void
     */
    public static function setFacadeApplication( $app ) {
        static::$app = $app;
    }

    /**
     * Handle dynamic, static calls to the object.
     *
     * @param string $method
     * @param array  $args
     *
     * @return mixed
     *
     * @throws \RuntimeException
     */
    public static function __callStatic( $method, $args ) {
        $instance = static::getFacadeRoot();

        if ( ! $instance ) {
            throw new RuntimeException( 'A facade root has not been set.' );
        }

        return $instance->$method( ...$args );
    }
}
