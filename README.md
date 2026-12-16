# Hybrid Core: WordPress Framework

Hybrid Core is a framework for developing WordPress plugins and themes.

The core package is the application layer that primarily consists of a service container.  It can be used alone or alongside any of the available [Hybrid packages](https://github.com/themehybrid/).

The framework simplifies many of the complexities of WordPress development and helps you write more modern PHP code.  Its goal is to provide elegant functions, classes, and interfaces for writing code without the need to rebuild everything from scratch with each project.

## Requirements

* PHP 8.3+
* WordPress 7.2+
* Composer 2.0+

## Donations

Hybrid Core is free.  However, [donations to the project](https://themehybrid.com/donate) are also welcome.

## Documentation

The documentation is handled via Hybrid Core's [wiki](https://github.com/themehybrid/hybrid-core/wiki).  This is community-contributed documentation that I hope you will add to if you use the framework.

### Installation

Use the following command from your preferred command line utility to install the package.

```bash
composer require themehybrid/hybrid-core
```

If bundling this directly in your plugin, add the following code.

**For plugins:**

```php
if ( file_exists( 'vendor/autoload.php' ) ) {
        require_once 'vendor/autoload.php';
}
```

**For themes:**

```php
if ( file_exists( get_parent_theme_file_path( 'vendor/autoload.php' ) ) ) {
	require_once( get_parent_theme_file_path( 'vendor/autoload.php' ) );
}
```

### Bootstrapping Hybrid Core

Creating the app and starting it are two steps. `Application::configure()` builds the app; nothing is loaded until you call `bootstrap()`, which loads config, registers the facades and service providers, and boots them.

The base path is required. It is the folder that holds your `config/` folder and `bootstrap/providers.php`. `Application::configure()` without a path, and without a `HYBRID_CORE_BASE_PATH` environment variable, throws an `InvalidArgumentException`.

The storage path defaults to `wp-content/cache/hybrid-core/themes/<folder>` for a theme, `wp-content/cache/hybrid-core/plugins/<folder>` for a plugin, and `wp-content/cache/hybrid-core/<folder>` for anything else, where `<folder>` is the base path's folder name. The `themes/` and `plugins/` part keeps a theme and a plugin with the same folder name apart. To pick your own folder, use `withStoragePath()`, `useStoragePath()` or the `HYBRID_CORE_STORAGE_PATH` environment variable; each takes priority over the default.

The storage folder holds `cache/` (the service, package, config and event manifests, real-time facade classes and a `.stylesheet` marker), `views/`, `logs/` and `failed-jobs.json`. Nothing is written to the uploads folder.

If the storage folder is not writable, nothing throws and nothing warns. The manifests stay in memory for the request, facades and Blade use the system temp folder, and the emergency log goes to PHP's `error_log`.

When the active theme changes, boot deletes the cached manifests, `config.php` included, before any of them is read, because child themes of one parent share its storage folder.

There are two ways to run Hybrid Core.

**Your own app (a theme or plugin that ships a php-scoper prefixed copy):**

```php
$app = \YourProject\Hybrid\Core\Application::configure( get_template_directory() )
	->withStoragePath( WP_CONTENT_DIR . '/cache/hybrid-core/your-project' ) // Optional.
	->withProviders( [ \YourProject\Provider::class ] )
	->create();

add_action( 'after_setup_theme', fn() => $app->bootstrap() );
```

**A shared app (unprefixed copies):** one loader package creates the app, and themes and plugins only add providers to it.

```php
// In the loader package.
$app = \Hybrid\Core\Application::configure( __DIR__ )
	->withStoragePath( WP_CONTENT_DIR . '/cache/hybrid-core/shared' ) // Optional.
	->create();

add_action( 'after_setup_theme', fn() => $app->bootstrap(), 5 );

// In a theme or plugin.
add_action( 'plugins_loaded', fn() => \Hybrid\app()->register( \YourProject\Provider::class ) );
```

`new Application( $path )` works too and, like `create()`, does not start the app. Calling `boot()` before `bootstrap()` throws a `RuntimeException`.

### Upgrading

- A storage path you set with `useStoragePath()` or `withStoragePath()` still works. Without one, storage now goes to `wp-content/cache/hybrid-core/themes/<folder>` or `.../plugins/<folder>`.
- hybrid-assets is now found through Composer package discovery. A `register( \Hybrid\Assets\AssetsServiceProvider::class )` call still works and does not register it twice; keep it if you prefer to register providers yourself.
- Remove `setManifestDirectory()` calls.
- `mix()` and `Hybrid\Core\Mix` are gone. Build with wp-scripts and load assets with hybrid-assets.
- Hybrid Core no longer reads old storage folders. Delete them.

### Config files

- No translated strings in config files: config loads when you call `bootstrap()`, usually before WordPress's `init` hook. A `__()` call in a config file then loads translations too early, and WordPress 6.7 and later shows a "Translation loading for the ... domain was triggered too early" notice. Translate where the value is used instead.
- Only files at the root of the config folder load on their own, such as `config/app.php`. Load files in subfolders from a service provider's `register()` method with `\Hybrid\Tools\Config\Loader::load( $path, $namespace )`; see hybrid-tools' [config docs](https://github.com/themehybrid/hybrid-tools/blob/master/docs/config.md).
- By default Hybrid Core registers global aliases such as `Config` and `Str`. Set `'aliases' => []` in `config/app.php` to turn them off.

Upgrading from 7.x: see the [CHANGELOG](CHANGELOG.md).

### Debugging with `dump()` and `dd()`

The source dumpers live in hybrid-tools, and Hybrid Core does not register
them. To see where each dump came from, install Symfony VarDumper and turn the
dumper on after the app boots:

```sh
composer require --dev symfony/var-dumper
```

```php
$app->booted( fn( $app ) => \Hybrid\Tools\Dumper\Dumper::register( $app->basePath(), $app->storagePath( 'views' ) ) );
```

`dump()` and `dd()` then print the file and line of the call. Without the
package, nothing changes.

### Dispatching an event from its class

Add the `Dispatchable` trait from hybrid-events to an event class so it can dispatch itself:

```php
use Hybrid\Events\Core\Dispatchable;

class OrderShipped {

	use Dispatchable;

	public function __construct( public int $order_id ) {}
}

OrderShipped::dispatch( 123 );
OrderShipped::dispatchIf( $is_paid, 123 );
OrderShipped::dispatchUnless( $is_draft, 123 );
```

The trait also has `broadcast()`. Register listeners with the events dispatcher as usual.

### Finding event listeners automatically

Listener discovery lives in hybrid-events (`Hybrid\Events\Discovery\EventServiceProvider`). Hybrid Core only switches it on. Discovery is off until you call `withEvents()`:

```php
$app = Application::configure( __DIR__ )
    ->withEvents( [ __DIR__ . '/app/Listeners' ] )
    ->create();
```

With no argument, `withEvents()` scans `<base>/app/Listeners`. `withEvents( false )` registers the provider with discovery off. Discovery also needs `symfony/finder` (`composer require symfony/finder`). The result is cached in `<storage>/cache/events.php` (`Application::getCachedEventsPath()`).

For the setup steps, the `ShouldBeDiscovered` opt-out contract, caching and troubleshooting, see the [hybrid-events README](https://github.com/themehybrid/hybrid-events).

### Reporting errors to your log

Hybrid Core reports your project's own uncaught exceptions and fatal errors to the `log` binding (from hybrid-log). It does this only after you call `withExceptions()` on the app builder, which binds `Hybrid\Core\Exceptions\Handler` and starts `Hybrid\Core\Bootstrap\HandleExceptions` after the config loads. Calling it twice installs one handler. If `log` is not bound, it does nothing, because WordPress already writes these errors to `debug.log`.

```php
$app = \Hybrid\Core\Application::configure( get_template_directory() )
    ->withExceptions()
    ->create();
```

Without `withExceptions()`, Hybrid Core installs no handler and WordPress handles every error. `Hybrid\report()` and `Hybrid\rescue()` still work: with no handler bound, `report()` writes the exception to PHP's `error_log()`, which WordPress sends to `wp-content/debug.log` when `WP_DEBUG_LOG` is on.

It reports:

* Uncaught exceptions.
* Fatal errors: `E_ERROR`, `E_PARSE`, `E_CORE_ERROR`, `E_COMPILE_ERROR`, `E_USER_ERROR` and `E_RECOVERABLE_ERROR`.

Warnings, notices and deprecations are not reported. They stay with WordPress and `WP_DEBUG_LOG`.

Reports go through the exception handler's `report()` method, so `shouldReport()`, `ShouldntReport` and the `report()` and `reportable()` callbacks from `withExceptions()` apply.

The error is then handed on, so WordPress behaves as before. It shows its critical error page, recovery mode can pause the theme or plugin, and `debug.log` still gets its line. Hybrid Core sets no error handler and does not change `error_reporting()` or `display_errors`.

#### Which errors count as yours

An error is yours when the file it was thrown in is inside the app base path. The `vendor/` folder of your project counts.

When the file is in WordPress core (`wp-includes` or `wp-admin`), the first file in the stack trace outside core decides. Deeper frames do not count, because theme templates appear in almost every trace. If you run two copies of Hybrid, each reports only errors from its own folder.

#### Turn it off

Set `report_errors` to `false` in `config/app.php`:

```php
return [
    'report_errors' => false,
];
```

#### Send reports to Sentry

Reports use your default log channel. This `config/logging.php` stack writes a daily file and sends to Sentry:

```php
'default'  => 'stack',

'channels' => [
    'stack'  => [
        'driver'   => 'stack',
        'channels' => [ 'daily', 'sentry' ],
    ],
    'daily'  => [
        'driver' => 'daily',
        'path'   => storage_path( 'logs/hybrid-core.log' ),
    ],
    'sentry' => [
        'driver' => 'sentry',
        'level'  => 'error',
    ],
],
```

See the hybrid-log README, "Sending logs to Sentry", for the `sentry` driver options.

While it reports, Hybrid Core adds `hybrid_uncaught => true` to the log's shared context, and removes it again afterwards. The `sentry` driver uses it to skip entries that the wp-sentry plugin has already captured.

#### Limits

* A failing logger is ignored. The error always goes on to WordPress.
* A fatal error that is not an exception is not logged when WordPress recovery mode redirects the request. The redirect ends the request before later shutdown functions run.
* Another plugin can set its own exception handler later. If that handler does not call the previous one, Hybrid Core does not see the exception.

### Error pages through WordPress

By default `Hybrid\Core\Exceptions\Handler::render()` rethrows the exception. To show a WordPress error page instead, set `exception_renderer` in `config/app.php`:

```php
return [
    'exception_renderer' => 'wordpress',
];
```

`render()` then calls `wp_die()` with status 500 and ends the request. Visitors see "Something went wrong. Please try again later." The exception class, message, file, line and trace are added, HTML-escaped, only when `WP_DEBUG` and `WP_DEBUG_DISPLAY` are both on.

Hybrid Core does not call the handler for you. Bind it with `withExceptions()` and call it from your own code:

```php
use Hybrid\Contracts\Debug\ExceptionHandler;

$app = \Hybrid\Core\Application::configure( get_template_directory() )
    ->withExceptions()
    ->create();

try {
    $app->bootstrap();
    // Run your code.
} catch ( Throwable $e ) {
    $handler = $app->make( ExceptionHandler::class );

    $handler->report( $e );
    $handler->render( null, $e );
}
```

To change the page, bind your own class to the `Hybrid\Contracts\Core\ExceptionRenderer` contract (from hybrid-contracts). Its `render( $throwable )` method returns an HTML string. You must escape the output yourself, because `wp_die()` prints it as is.

```php
use Hybrid\Contracts\Core\ExceptionRenderer;

class SiteRenderer implements ExceptionRenderer {

    public function render( $throwable ) {
        return '<p>' . esc_html__( 'This page is down. We are looking into it.', 'your-text-domain' ) . '</p>';
    }
}

$app->bind( ExceptionRenderer::class, SiteRenderer::class );
```

## Resources

[Join Slack Community](https://join.slack.com/t/themehybrid/shared_invite/zt-26e8ju9mu-iBgtE4WeaA3RvyysFvWiBw)

## Copyright and License

This project is licensed under the [GNU GPL](https://www.gnu.org/licenses/old-licenses/gpl-2.0.html), version 2 or later.

2008&thinsp;&ndash;&thinsp;2026 &copy; [Theme Hybrid](https://themehybrid.com).

## Third-Party Licenses

Hybrid Core utilizes code from the illuminate/* package(s).

Repositories:

<https://github.com/illuminate/*>

License: MIT License - <https://opensource.org/licenses/MIT>

Copyright (c) Taylor Otwell
