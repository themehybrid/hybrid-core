<?php

/**
 * Helper functions.
 *
 * Helpers are functions designed for quickly accessing data from the container
 * that we need throughout the framework.
 *
 * @package   HybridCore
 * @link      https://github.com/themehybrid/hybrid-core
 *
 * @author    Theme Hybrid
 * @copyright Copyright (c) 2008 - 2024, Theme Hybrid
 * @license   https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 */

namespace Hybrid;

use Hybrid\Container\Container;
use Hybrid\Core\Mix;
use Hybrid\Tools\HtmlString;

if ( ! function_exists( __NAMESPACE__ . '\\app' ) ) {
    /**
     * Get the available container instance.
     *
     * @template TClass of object
     *
     * @param string|class-string<TClass>|null $abstract
     *
     * @return ($abstract is class-string<TClass> ? TClass : ($abstract is null ? \Hybrid\Core\Application : mixed))
     */
    function app( $abstract = null, array $parameters = [] ) {
        if ( is_null( $abstract ) ) {
            return Container::getInstance();
        }

        return Container::getInstance()->make( $abstract, $parameters );
    }
}

if ( ! function_exists( __NAMESPACE__ . '\\app_path' ) ) {
    /**
     * Get the path to the application folder.
     *
     * @param string $path
     */
    function app_path( $path = '' ): string {
        return app()->path( $path );
    }
}

if ( ! function_exists( __NAMESPACE__ . '\\booted' ) ) {
    /**
     * Conditional function for checking whether the application has been
     * booted. Use before launching a new application. If booted, reference
     * the `app()` instance directly.
     *
     * @return bool
     */
    function booted() {
        return defined( 'HYBRID_CORE_BOOTED' ) && true === HYBRID_CORE_BOOTED;
    }
}

if ( ! function_exists( __NAMESPACE__ . '\\path' ) ) {
    /**
     * Returns the directory path of the framework. If a file is passed in,
     * it'll be appended to the end of the path.
     *
     * @param string $file
     *
     * @return string
     */
    function path( $file = '' ) {
        $file = ltrim( $file, '/' );

        return $file
                ? App::resolve( 'path' ) . "/{$file}"
                : App::resolve( 'path' );
    }
}

if ( ! function_exists( __NAMESPACE__ . '\\version' ) ) {
    /**
     * Returns the framework version.
     *
     * @return string
     */
    function version() {
        return App::resolve( 'version' );
    }
}

if ( ! function_exists( 'event' ) ) {
    /**
     * Dispatch an event and call the listeners.
     *
     * @param string|object $event
     * @param mixed         $payload
     * @param bool          $halt
     *
     * @return array|null
     */
    function event( ...$args ) {
        return app( 'events' )->dispatch( ...$args );
    }
}

if ( ! function_exists( __NAMESPACE__ . '\\base_path' ) ) {
    /**
     * Get the path to the base of the install.
     *
     * @param string $path
     */
    function base_path( $path = '' ): string {
        return app()->basePath( $path );
    }
}

if ( ! function_exists( __NAMESPACE__ . '\\config' ) ) {
    /**
     * Get / set the specified configuration value.
     *
     * If an array is passed as the key, we will assume you want to set an array of values.
     *
     * @param array<string, mixed>|string|null $key
     * @param mixed                            $default
     *
     * @return ($key is null ? \Hybrid\Tools\Config\Repository : ($key is string ? mixed : null))
     *
     * @deprecated Use Hybrid\Tools\config() instead. Removed in the next major.
     */
    function config( $key = null, $default = null ) {
        @trigger_error( __METHOD__ . '() is deprecated, use \Hybrid\Tools\config().', E_USER_DEPRECATED );

        return \Hybrid\Tools\config( $key, $default );
    }
}

if ( ! function_exists( __NAMESPACE__ . '\\config_path' ) ) {
    /**
     * Get the configuration path.
     *
     * @param string $path
     */
    function config_path( $path = '' ): string {
        return app()->configPath( $path );
    }
}

if ( ! function_exists( __NAMESPACE__ . '\\mix' ) ) {
    /**
     * Get the path to a versioned Mix file.
     *
     * @param string $path
     * @param string $manifestDirectory
     *
     * @throws \Exception
     */
    function mix( $path, $manifestDirectory = '' ): HtmlString|string {
        return app( Mix::class )( ...func_get_args() );
    }
}

if ( ! function_exists( __NAMESPACE__ . '\\public_path' ) ) {
    /**
     * Get the path to the public folder.
     *
     * @param string $path
     *
     * @return string
     */
    function public_path( $path = '' ) {
        return app()->publicPath( $path );
    }
}

if ( ! function_exists( __NAMESPACE__ . '\\resolve' ) ) {
    /**
     * Resolve a service from the container.
     *
     * @template TClass of object
     *
     * @param string|class-string<TClass> $name
     *
     * @return ($name is class-string<TClass> ? TClass : mixed)
     */
    function resolve( $name, array $parameters = [] ) {
        return app( $name, $parameters );
    }
}

if ( ! function_exists( __NAMESPACE__ . '\\report' ) ) {
    /**
     * Report an exception to the bound exception handler.
     *
     * @param \Throwable|string $exception
     */
    function report( $exception ): void {
        if ( is_string( $exception ) ) {
            $exception = new \Exception( $exception );
        }

        // Without withExceptions() no handler is bound; log the way WordPress would.
        if ( ! app()->bound( \Hybrid\Contracts\Debug\ExceptionHandler::class ) ) {
            error_log( (string) $exception );

            return;
        }

        app( \Hybrid\Contracts\Debug\ExceptionHandler::class )->report( $exception );
    }
}

if ( ! function_exists( __NAMESPACE__ . '\\rescue' ) ) {
    /**
     * Catch a potential exception and return a default value.
     *
     * @template TValue
     * @template TFallback
     *
     * @param callable(): TValue                          $callback
     * @param (callable(\Throwable): TFallback)|TFallback $rescue
     * @param bool|callable(\Throwable): bool             $report
     *
     * @return TValue|TFallback
     */
    function rescue( callable $callback, $rescue = null, $report = true ) {
        try {
            return $callback();
        } catch ( \Throwable $e ) {
            if ( \Hybrid\Tools\value( $report, $e ) ) {
                report( $e );
            }

            return \Hybrid\Tools\value( $rescue, $e );
        }
    }
}

if ( ! function_exists( __NAMESPACE__ . '\\database_path' ) ) {
    /**
     * Get the path to the database folder.
     *
     * @param string $path
     *
     * @return string
     */
    function database_path( $path = '' ) {
        return app()->databasePath( $path );
    }
}

if ( ! function_exists( __NAMESPACE__ . '\\resource_path' ) ) {
    /**
     * Get the path to the resources folder.
     *
     * @param string $path
     *
     * @return string
     */
    function resource_path( $path = '' ) {
        return app()->resourcePath( $path );
    }
}

if ( ! function_exists( __NAMESPACE__ . '\\storage_path' ) ) {
    /**
     * Get the path to the storage folder.
     *
     * @param string $path
     *
     * @return string
     */
    function storage_path( $path = '' ) {
        return app()->storagePath( $path );
    }
}
