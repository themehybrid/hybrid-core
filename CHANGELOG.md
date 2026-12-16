# Change Log

You can see the changes made via the [commit log](https://github.com/themehybrid/hybrid-core/commits/master) for the latest release.

## [8.0.0-alpha.1] - 2026-12-16

### Breaking

- **PHP 8.3 is the minimum version.**
  - **You'll notice:** Composer refuses to install on PHP 8.2.
  - **Fix:** run PHP 8.3 or newer.
  - **Why:** Laravel 13, which this release tracks, requires PHP 8.3.
- **WordPress 7.2 is the minimum version.**
  - **You'll notice:** nothing changes on 7.2. Older versions are no longer
    tested.
  - **Fix:** update WordPress to 7.2 or newer.
  - **Why:** the Hybrid packages now test on WordPress 7.2 only.
- **A nullable class parameter with a default is no longer built when the
  class is not bound.**
  - **You'll notice:** `$app->call( fn( ?Foo $foo = null ) => ... )` now
    passes `null` where it used to pass a new `Foo`.
  - **Fix:** bind `Foo` in the container, or drop the `= null` default.
  - **Why:** Laravel 13 respects the default you wrote.
- **`Container::resolveFromAttribute()` takes the parameter as a second
  argument.**
  - **You'll notice:** a call with one argument throws `ArgumentCountError`; a
    subclass that overrides it with one parameter is a fatal error ("must be
    compatible").
  - **Fix:** accept and pass `ReflectionParameter $parameter`.
  - **Why:** contextual attributes can now see the parameter they fill.
- **A circular alias throws a `LogicException`.**
  - **You'll notice:** `alias( 'a', 'b' )` plus `alias( 'b', 'a' )` throws
    "Circular alias reference for [a]." when resolved.
  - **Fix:** remove one of the two aliases.
  - **Why:** it used to recurse until PHP crashed.
- **`new Application()` needs a base path and no longer boots.**
  - **You'll notice:** `new Application()` or `new Application( '' )` throws
    `InvalidArgumentException` ("Hybrid Core needs a base path"). With a path,
    nothing is loaded: config, facades and providers stay unregistered, and
    `$app->isBooted()` is false. The `wp-content/hybrid-core` default and the
    `$bootstrap` argument are gone.
  - **Fix:** pass the base path, then call `$app->bootstrap()` once, on the hook
    where you want Hybrid Core to start:
    `$app = Application::configure( $path )->create(); $app->bootstrap();`
  - **Why:** the constructor booted as a side effect, before the caller could
    set storage or config paths, and guessed a folder under `wp-content` that
    a plugin or theme may not be allowed to write to.
- **`boot()` before `bootstrap()` throws a `RuntimeException`.**
  - **You'll notice:** "Call bootstrap() before boot(); it loads config and
    registers providers."
  - **Fix:** call `bootstrap()`; it boots the providers as its last step.
  - **Why:** booting without config and providers left an app that looked
    ready but had nothing registered.
- **Cache files moved from `<base>/bootstrap/cache/` to `<storage>/cache/`.**
  - **You'll notice:** `services.php`, `packages.php`, `config.php` and
    `events.php` are written under the storage path, and no `bootstrap/cache`
    folder is created under the base path. Files left in the old folder are
    no longer read.
  - **Fix:** nothing, unless you ship or clear those files by path: point that
    at `$app->storagePath( 'cache' )`. The `HYBRID_CORE_*_CACHE` environment
    overrides still win.
  - **Why:** a theme or plugin folder is often read-only on a live site, and
    an update replaces it. The storage folder is outside it.
- **The default storage folder is `wp-content/cache/hybrid-core/themes/<folder>` or `.../plugins/<folder>`.**
  - **You'll notice:** `<folder>` is the name of the base path's folder, under
    `themes/` when the base path is in the theme root and `plugins/` when it is
    in `WP_PLUGIN_DIR`; anything else uses `cache/hybrid-core/<folder>`. Before,
    storage defaulted to `<base>/storage`. Files left in the old folder are no
    longer read. Without `WP_CONTENT_DIR` the default stays `<base>/storage`.
  - **Fix:** nothing, unless you read the old folder by path. Delete it when you
    no longer need it. `withStoragePath()`, `useStoragePath()` and
    `HYBRID_CORE_STORAGE_PATH` still win. See "Upgrading" below.
  - **Why:** the theme or plugin folder is often read-only, and every update
    replaces it, so caches were lost or never written.
- **Laravel Mix support is removed.**
  - **You'll notice:** `Hybrid\mix()`, `Hybrid\Core\Mix`,
    `Hybrid\Core\MixFileNotFoundException` and
    `Hybrid\Core\MixManifestNotFoundException` no longer exist, and the
    container no longer binds `Mix`. A call to `mix()` is a fatal error.
  - **Fix:** build assets with wp-scripts and load them with hybrid-assets.
  - **Why:** Hybrid projects build with wp-scripts. Vite support is planned.
- **Maintenance mode is removed.**
  - **You'll notice:** `Application::maintenanceMode()` and
    `isDownForMaintenance()` no longer exist, on the class or the contract.
  - **Fix:** use WordPress core maintenance (the `.maintenance` file in the
    WordPress root, which core writes during updates).
  - **Why:** WordPress checks that file in `wp-settings.php` before any plugin
    or theme loads and stops the request, so Hybrid code never runs while the
    site is down. WP-CLI ignores the file. A Hybrid flag had nothing to do.
- **`Application::configure()` no longer guesses the base path from Composer.**
  - **You'll notice:** `Application::configure()` with no path, and no
    `HYBRID_CORE_BASE_PATH` set, throws `InvalidArgumentException` ("Hybrid
    Core needs a base path"). `Application::inferBasePath()` returns `null`
    instead of the parent folder of the first registered Composer loader.
  - **Fix:** pass the base path to `configure()`, or set
    `HYBRID_CORE_BASE_PATH`.
  - **Why:** in WordPress the first registered loader belongs to whichever
    plugin or theme loaded first, so the guess could point at another
    package's folder.
- **`'aliases' => []` in `app.php` turns the default facade aliases off.**
  - **You'll notice:** with an empty list, `Config`, `Str`, `Arr` and the other
    default aliases are not registered. Before, an empty list was treated like
    a missing key and the defaults were registered anyway.
  - **Fix:** to keep the defaults, remove the `aliases` key instead of leaving
    it empty. Aliases from discovered packages are merged in either case.
  - **Why:** an empty list was the only way to ask for no global aliases, and
    it did nothing.
- **A `.env` file is loaded only when `vlucas/phpdotenv` is installed.**
  - **You'll notice:** hybrid-tools 3.0 no longer installs phpdotenv. Without
    it, values in the base path's `.env` file are not set; `env()` and
    `Env::get()` still read the server environment.
  - **Fix:** `composer require vlucas/phpdotenv` if you use a `.env` file. It
    is listed under `suggest`.
  - **Why:** few themes or plugins use a `.env` file, and the library ships in
    every scoped copy.

### Added

- Exception pages through WordPress. Set `app.exception_renderer` to `wordpress`
  and `Hybrid\Core\Exceptions\Handler::render()` ends the request with `wp_die()`
  and status 500 instead of rethrowing. `Hybrid\Core\Exceptions\WordPressRenderer`
  shows a generic message; the exception class, message, file, line and trace
  appear, HTML-escaped, only when `WP_DEBUG` and `WP_DEBUG_DISPLAY` are both on.
  Bind `Hybrid\Contracts\Core\ExceptionRenderer` to use your own renderer; you
  must escape its output. Hybrid Core does not call the handler by itself. Bind
  it with `ApplicationBuilder::withExceptions()` and call `render()` from your
  own `catch` block.
- `ApplicationBuilder::withEvents()` turns on event listener discovery, which
  lives in hybrid-events (`Hybrid\Events\Discovery\EventServiceProvider`).
  Discovery is off by default: `Application::configure()` does not call
  `withEvents()`. `withEvents()` registers the provider,
  `withEvents( [ $folder ] )` sets the folders to scan and
  `withEvents( false )` registers it with discovery off. The result is cached
  in `<storage>/cache/events.php` (`Application::getCachedEventsPath()`).
  Discovery also needs `symfony/finder`, which hybrid-events suggests. See the
  hybrid-events README for the setup, the opt-out contract and troubleshooting.
- `Application::databasePath()`, `Application::useDatabasePath()` and the `Hybrid\database_path()` helper. The folder defaults to `<base>/database`. `useDatabasePath()` changes it. hybrid-database reads migrations from it and hybrid-console's migration generators write there.
- `Hybrid\rescue()` runs a callback and returns a fallback when it throws. It reports the exception unless you pass `false` as the third argument. hybrid-redis uses it.
- `Hybrid\report()` hands an exception to the bound `Hybrid\Contracts\Debug\ExceptionHandler`. With none bound (no `withExceptions()` call), it writes the exception to PHP's `error_log()`, which WordPress sends to `wp-content/debug.log` when `WP_DEBUG_LOG` is on.
- `Facade::isFake()` says whether a test fake (`Hybrid\Tools\Testing\Fakes\Fake`) replaced the facade root. `Bus::fake()` and the other fakes use it.
- `Hybrid\Core\Exceptions\Handler`, a report-only exception handler. It logs through the `log` service, or PHP's error log when none is bound, and skips `ShouldntReport` exceptions. `ApplicationBuilder::withExceptions()` bound this class before it existed. Queue workers use it when the app binds no handler.
- `ApplicationBuilder::withConfigPath()` and `withStoragePath()` set the config
  and storage folders before the app is bootstrapped:
  `Application::configure( $path )->withStoragePath( $dir )->create()`
- `Application::writableStoragePath()` returns the storage path when it can be
  written, else `null`. It does not try another folder, and nothing is written
  to the uploads folder.
- Boot deletes the cached `cache/*.php` files when the active stylesheet is not
  the one named in `cache/.stylesheet`, then writes the marker. Child themes of
  one parent share its storage folder, and a switch left the old child's
  providers in the cached service and package manifests. The check runs before
  config loads, so a stale `cache/config.php` is never read.
- add the `BindWhen` container attribute, which binds an interface when a
  condition holds (closures in attribute arguments need PHP 8.5)
- `Application::$applicationBuilder` names the builder class
  `Application::configure()` uses, so a subclass can swap it
- `Application::environment()` accepts enums
- the `Log` attribute accepts a `name`; the `Cache` attribute accepts `memo`;
  `Cache`, `Log` and `Storage` accept enums
- `Hybrid\Core\Bootstrap\HandleExceptions` reports your project's own
  uncaught exceptions and fatal errors to the `log` binding. It is off until you
  call `ApplicationBuilder::withExceptions()`, which binds
  `Hybrid\Core\Exceptions\Handler` as the exception handler and starts
  `HandleExceptions` after the config loads (at once when the app is already
  bootstrapped; calling it twice installs one handler). Without
  `withExceptions()`, Hybrid Core installs no handler and WordPress handles
  every error. Reports go through the exception handler's `report()`, so
  `shouldReport()`, `ShouldntReport` and `withExceptions()` report callbacks
  apply. It does nothing when `log` is not bound. An error counts as yours when the file it
  was thrown in is inside the app base path; for an error thrown in WordPress
  core, the first file in the trace outside core decides. The exception then
  goes on to the previous exception handler, or is rethrown, so WordPress's
  critical error page, recovery mode and `debug.log` work as before. Warnings,
  notices and deprecations stay with WordPress.
- `app.report_errors` in `config/app.php`. Set it to `false` to turn error
  reporting off.
- The log's shared context gets `hybrid_uncaught => true` while each report is
  written, and loses it afterwards.
  The hybrid-log `sentry` driver uses it to skip entries wp-sentry already
  captured.

### Changed

- sync with https://github.com/laravel/framework/releases/tag/v13.45.0
- requires hybrid-contracts ^3.0, hybrid-events ^2.0, hybrid-filesystem ^2.0
  and hybrid-tools ^3.0
- a read-only storage folder no longer stops the app and writes no warning.
  The service and package manifests stay in memory for the request, real-time
  facades and Blade use the system temp folder, and the emergency log goes to
  PHP's `error_log`. Before, `bootstrap()` threw "The ... directory must be
  present and writable."
- the storage folder holds `cache/` (`services.php`, `packages.php`,
  `config.php`, `events.php`, `facade-<sha1>.php` and the `.stylesheet`
  marker), `views/`, `logs/` and `failed-jobs.json`. There is no
  `framework/` folder.
- the storage bootstrapper only creates cache folders that are missing, and
  only under `writableStoragePath()`. A folder named by a
  `HYBRID_CORE_*_CACHE` override outside it is not created; the cache file is
  written there only if the folder already exists and is writable. Other users
  of `storagePath()`, such as log files, still use the storage path.

### Removed

- Laravel Mix: `Hybrid\mix()`, `Hybrid\Core\Mix` and its two exception
  classes. See Breaking.
- remove `symfony/polyfill-php83`, which PHP 8.3, the minimum version, makes
  redundant

### Fixed

- `withExceptions( fn( $e ) => $e->reportable( ... ) )` and `->report( ... )`
  no longer fail with "Call to undefined method Handler::reportable()".
  `Hybrid\Core\Exceptions\Handler::reportable()` registers the callback; it
  runs for exceptions matching its first parameter's type, and returning
  `false` or calling `->stop()` keeps the exception out of the log.
- A scoped copy (one built with php-scoper) no longer fatals on a discovered
  provider. php-scoper prefixes PHP code but not the provider and alias names
  packages list under `extra.hybrid-core` in `installed.json`, so discovery
  returned names such as `Vendor\Package\Providers\PackageServiceProvider`
  that do not exist in the copy. `PackageManifest` now adds the copy's prefix
  to a discovered name when the prefixed class exists.
- `Application::getNamespace()` no longer emits a PHP warning when the base
  path has no `composer.json`, as in most themes and plugins. It throws its
  usual "Unable to detect application namespace." exception.
- Helper calls inside `Hybrid\Core` no longer fail with "Call to undefined
  function Hybrid\Core\...()". Each call now imports its helper:
  - `Application::getNamespace()` calls `data_get()`. Blade calls this method
    to look for class components.
  - `EnvironmentDetector` calls `head()` when it reads an `--env=` argument.
  - `AliasLoader` calls `class_basename()` and `storage_path()` for real-time
    facades.
  - `ServiceProvider::addProviderToBootstrapFile()` calls `app()` when no path
    is given.
- Real-time facades (`Facades\...` classes) work again. `AliasLoader` reads
  `src/Core/stubs/facade.stub` to write the facade class, and that file was
  missing, so the class was never defined.
- Real-time facade classes are written to `<storage>/cache/facade-<sha1>.php`.
  The folder is created when missing. When storage is not writable, the class
  is written to a fresh `tempnam()` file, loaded and deleted, so a file planted
  in the shared temp folder is never run. Before, a `RuntimeException` named
  the folder to make writable.

### Upgrading

For theme and plugin authors moving to 8.0:

- A storage path set with `useStoragePath()` or `withStoragePath()` still
  works. Without one, storage goes to
  `wp-content/cache/hybrid-core/themes/<folder>` or `.../plugins/<folder>`.
- hybrid-assets is found through Composer package discovery. A
  `register( \Hybrid\Assets\AssetsServiceProvider::class )` call still works
  and does not register it twice.
- Remove `setManifestDirectory()` calls.
- Replace `mix()` calls with hybrid-assets.
- Delete the old storage folders (`<base>/storage` and `<base>/bootstrap/cache`).
  Hybrid Core no longer reads them.

## [7.0.6] - 2026-10-22

### Breaking

- **Config files in subfolders no longer load on their own.**
  - **You'll notice:** a value from a file such as `config/site/header.php`
    (`site.header.*`) reads `null`. Root files like `config/app.php` still load.
  - **Fix, one line** in your service provider's `register()`, keeping the
    same keys:

    ```php
    \Hybrid\Tools\Config\Loader::load( get_template_directory() . '/config' );
    ```

  - **Why:** two packages shipping the same subfolder file, such as
    `config/site/header.php`, silently overwrote each other. Pass a namespace
    as the second argument to keep yours apart; see hybrid-tools'
    [config docs](https://github.com/themehybrid/hybrid-tools/blob/master/docs/config.md).

### Changed

- Requires hybrid-tools ^2.0.6, which provides the `Loader` above.

### Deprecated

- `Hybrid\config()`. Use `Hybrid\Tools\config()`, which it now calls. It will be
  removed in the next major version.

## [7.0.5] - 2026-06-02

### Changed

- sync with https://github.com/illuminate/support/releases/tag/v12.58.0
- sync with https://github.com/illuminate/contracts/releases/tag/v12.58.0
- sync with https://github.com/illuminate/container/releases/tag/v12.58.0
- sync with https://github.com/laravel/framework/releases/tag/v12.58.0
- Update copyright date
- Requires PHP 8.2 as minimum version

## [7.0.4] - 2024-08-01

### Changed

- sync with https://github.com/illuminate/support/releases/tag/v11.18.1
- sync with https://github.com/illuminate/contracts/releases/tag/v11.18.1
- sync with https://github.com/illuminate/container/releases/tag/v11.18.1
- sync with https://github.com/laravel/framework/releases/tag/v11.18.1
- Add composer sort-packages configuration
- Update copyright date

## [7.0.3] - 2024-06-11

### Changed

- add check for .env file existence to prevent warning

## [7.0.2] - 2024-03-23

### Changed

- composer.json
  - Add "symfony/console": "^5.0 || ^6.0" to require
- src\Core\DefaultProviders.php
  - Add missing import statement

## [7.0.1] - 2023-11-06

### Changed

- sync with https://github.com/illuminate/contracts/releases/tag/v10.25.1
- sync with https://github.com/illuminate/container/releases/tag/v10.25.2
- sync with https://github.com/laravel/framework/releases/tag/v10.25.2
- add missing use import for `Hybrid\Tools\with` helper function
- sync with https://github.com/illuminate/container/commit/78cbe88cdc7300efd4cf90244abec2e3c42219bb
  - downgrade to PHP 8.0 using DowngradeFirstClassCallableSyntaxRector (https://wiki.php.net/rfc/first_class_callable_syntax)
  - https://github.com/laravel/framework/pull/46611#issuecomment-1495263975
- for prefixed support, enable configuration changes for resources and public paths.
- to prevent conflicts with other global constants, prefix constants with `HYBRID_CORE_` instead of `APP_`.
- make the generation of directory structures dynamic to ensure it respects custom paths.

## [7.0.0] - 2023-08-23

## [7.0.0-beta.1] - 2023-08-05

### Changed

- lint php files & cleanup
- update copyright date & author
- downgrade php req from 8.1 to 8.0+
- replace http to https

## [7.0.0-alpha.3] - 2023-06-07

### Changed

- Bumped `hybrid-filesystem, hybrid-events, hybrid-contracts & hybrid-tools`

## [7.0.0.alpha.2] - 2023-02-20

### Added

- `Core\AliasLoader`
- `Core\Bootstrap\BootProviders`
- `Core\Bootstrap\GenerateStorageStructures`
- `Core\Bootstrap\LoadConfiguration`
- `Core\Bootstrap\LoadEnvironmentVariables`
- `Core\Bootstrap\RegisterFacades`
- `Core\Bootstrap\RegisterProviders`
- `Core\EnvironmentDetector`
- `Core\EnvironmentDetector`
- `Core\Mix`
- `Core\PackageManifest`
- `Core\ProviderRepository`

### Changed

- Proxies are replaced with Facade's

## [6.0.0] - 2021-08-01

### Changed

- Version 6.0.0 represents a complete overhaul of the framework. It is essentially stripped down to the Application and Container layers.  Other modules now exist as separate repositories.

### Removed

- `Hybrid\Attr` moved to [Hybrid Attr](https://github.com/themehybrid/hybrid-attr).
- `Hybrid\Lang` moved to [Hybrid Lang](https://github.com/themehybrid/hybrid-lang).
- `Hybrid\Media` split to:
	- [Hybrid Media Grabber](https://github.com/themehybrid/hybrid-media-grabber).
	- [Hybrid Media Meta](https://github.com/themehybrid/hybrid-media-meta)
- `Hybrid\Pagination` moved to [Hybrid Pagination](https://github.com/themehybrid/hybrid-pagination).
- `Hybrid\Template` split to:
	- [Hybrid Template](https://github.com/themehybrid/hybrid-template).
	- [Hybrid Template Hierarchy](https://github.com/themehybrid/hybrid-template-hierarchy).
	- [Hybrid Template Manager](https://github.com/themehybrid/hybrid-template-manager).
- `Hybrid\Tools` moved to [Hybrid Tools](https://github.com/themehybrid/hybrid-tools).
- `Hybrid\View` moved to [Hybrid View](https://github.com/themehybrid/hybrid-view)
- `Hybrid\Comment`, `Hybrid\Menu`, `Hybrid\Post`, `Hybrid\Sidebar`, `Hybrid\Site`, `Hybrid\Theme`, and `Hybrid\Util` moved to [Hybrid Theme](https://github.com/themehybrid/hybrid-theme).

## [5.2.0] - 2019-09-03

### Added

- New `Hybrid\Attr\Attr\with()` method for passing data into the attributes system.
- Above `with()` method will auto-handle a `'post'` parameter of `WP_Post` for post attributes.
- New `Hybrid\Comment\render_author_link()` and `display_author_link()` function.

### Changed

- `.sticky` class renamed to `.is-sticky`.

## [5.1.0] - 2019-07-16

### Added

- New `Hybrid\View\Engine` wrapper class for the view system, which gets passed to view templates as the `$engine` variable.
- The `View` instances gets passed to view templates as the `$view` variable.

## [5.0.3] - 2019-06-16

### Changed

- The `Template` class should not have a defined `$subtype` by default. Any templates registered should work with all subtypes (post types in most cases) unless otherwise specified.

## [5.0.2] - 2019-04-04

### Added

- New `link` argument to enable/disable the link for `Hybrid\Post\render_author()`.

### Fixed

- Corrected misspelling of `archive` in the `hybrid/archive/title` hook.
- Use `get_comments_number_text()` instead of `get_comments_number()` to get appropriate comments text.
- Added the missing `.wp-embed-responsive` body class if supported.
- Make sure to show `$before` and `$after` args for the comment reply link if there's a link.

## [5.0.1] - 2018-12-11

### Fixed

- Corrected inline doc `@return` value for `Hybrid\View\View::locate()`.
- Runs the template hierarchy through `array_unique()` to avoid duplicates when other plugins hook into core WP's template hierarchy.
- Adds missing `datetime` attributes to `<time>` elements.
- Correctly show `.menu__item--ancestor` class when viewing single posts of a given post type when that post type archive is the menu item.  This fixes the issue with the class incorrectly appearing on normal pages.

## [5.0.0] - 2018-09-13

Version 5.0.0 represents a complete break from earlier versions. The framework was essentially rewritten from the ground up to utilize more modern PHP practices. The notes below will be a bit more broad than focusing on the minute details because nearly every line of code in the project has changed.

### Added

- An application class was added to have a formal method of booting the framework from the theme. This solved a lot of problems like auto-loading code that wasn't needed and providing a point of contact between the theme and the framework to work together. This allows theme authors to create service providers and bind things to the container.
- The framework now has a container for managing class dependencies and dependency injection. For the purposes of theme development, this will allow theme authors to write better classes, avoid globals and singletons, and create shared instances of objects/data.
- Contracts (interfaces) now play an integral role in how the framework functions. Nearly every class implements one of the available contracts. When used in conjunction with the container, this allows theme authors to plug in custom implementations for features they want to change. Contracts are self-documenting by providing an overview of how any given class works by exposing its public methods.
- A collection class was created for storing key/value pairs. This class allows you to interact with the collection of data as an object or array, depending on your needs.
- A pagination class was added for consistent handling of pagination for posts, comments, and multi-page single views.
- The view system overhauls how template parts are handled. It allows theme authors to utilize sub-folders for housing files, creating a hierarchy, and passing data to templates.
- Created filters for many front-end features of WordPress to utilize a BEM-style HTML class naming scheme.

### Changed

- A minimum of WordPress 4.9.6 is now required.
- A minimum of PHP 5.6+ is now required for all themes built from the framework. PHP 7.0+ is strongly recommended, and theme authors are encouraged to bump their own minimums up if possible.
- Using PHP namespaces is perhaps the biggest change of all. Everything within the framework now falls under the `Hybrid` namespace.  Nearly every class and function beyond that is properly categorized in a sub-namespace based on the feature.
- Composer is required for including the framework with the theme. While it's possible to download and drop the framework into a theme folder and build a custom autoloader, that method is no longer officially supported and will likely be tough to do in the future if dependencies are added.
- Classes and folder names now follow the [PSR-4 autloading standard](https://www.php-fig.org/psr/psr-4/).  This means that the files and folders are named literally based on the class name and sub-namespace, respectively. We no longer prefix class files with `class-`.
- Classes are now loaded via the PSR-4 autoloader included with Composer.
- Hooks are namespaced and closely follow our PHP namespaces (for the most part). Hooks are in the form of `hybrid/{$subnamespace}/{$hook}`.
- The framework no longer auto-loads translations for themes.  Both parent and child themes should handle this on their own.
- We no longer auto-enqueue the comment reply script and are leaving this for theme authors to decide what to do on their own.

### Removed

- The Breadcrumb Trail extension is now a separate package named [Hybrid Breadcrumbs](https://github.com/themehybrid/hybrid-breadcrumbs).
- The Get the Image extension is now a separate packaged named [Hybrid Carbon](https://github.com/themehybrid/hybrid-carbon).
- The customizer controls, settings, and related code were ported to the [Hybrid Customize](https://github.com/themehybrid/hybrid-customize) project.
- The Google font system was ported to the [Hybrid Font](https://github.com/themehybrid/hybrid-font) project.
- Theme Layouts was removed but will likely return as a separate, add-on repository.
- Cleaner Gallery was likewise removed. Whether it becomes a new project will depend on feedback.
- `HYBRID_URI` constant. The framework no longer ships any assets. Therefore, this is unnecessary.
- Automatic post format support by filtering `the_content`. It seems that core WP is never going to address the shortcomings of post formats, so we've just been fighting a losing battle that most theme authors aren't even participating in.

## [4.0.0] - 2017-07-31

### Added

* `.wp-custom-logo` body class.
* Allow the shortcode, autoembeds, embedded, and attached methods of the media grabber to be enabled/disabled.
* New Fonts API.  This allows developers to register, enqueue, etc. fonts just like scripts and styles.  The API natively supports font stylesheets bundled with the theme or the Google Fonts API.
* Introduces the `hybrid_get_theme_mod()` wrapper function, which provides a `hybrid_theme_mod_{$name}_default` filter hook for filtering the default theme mod.
* Adds a the `hybrid_is_layout()` conditional tag for checking if the current page has a specific layout.
* Adds a `hybrid_is_script_debug()` conditional function for checking if `WP_SCRIPT_DEBUG` is set.
* Adds the `hybrid_sprintf_theme_dir()` and `hybrid_sprintf_theme_uri()` functions. These functions replace `%1$s` with the template and `%2$s` with the stylesheet directory path and URI, respectively.
* Introduces `hybrid_get_embed_template()` and an embed template part system.  This allows theme authors to create embed templates based on the post type, format, etc.
* Full admin support for taxonomy term layouts.
* Added the `hybrid()` wrapper function for returning the instance of the `Hybrid` object.
* Adds the `hybrid_widget_exists()` conditional function for checking if a widget (by class name) exists.
* Introduces the `hybrid_comment_parent_link()` and `hybrid_get_comment_parent_link()` functions for displaying or getting the comment parent link of a child comment.
* Creates a new `hybrid_get_template_part()` function, which is a more robust version of the core WP `get_template_part()` function.
* Introduces `hybrid_verify_nonce_post()` and `hybrid_verify_nonce_request()` for easier nonce checking in the admin.
* Adds the `hybrid_get_content_hierarchy()` helper function for content and embed templates.  It retrieves the hierarchy based on post type, format, etc.
* New `.menu-item-parent-archive` nav menu item class when viewing a post and the post type archive item is in the menu.
* New template registration system.  This is post templates on steroids while being completely compatible with core WP's post template system.  Term and user templates are supported but no UI is yet implemented.
* New filter on `document_title_parts`.  This is actually a replacement for the old filter on `wp_title`.  This brings us up to date with new doc title hooks and uses less code.
* Adds the `hybrid_post_media()` and `hybrid_get_post_media()` wrapper functions for displaying and getting post media.  These are wrappers for the media grabber.
* New registry system for registering and storing collections of data on the page.  This replaces some of the old factory/registry methods from before and combines the functionality into a single class.
* Added the `hybrid_attr` hook for a more global filter on attributes.
* Added the `hybrid_attr_{$slug}_class` hook for theme authors to filter just the `class` attribute.

### Changed

* Split the archive description filter into two distinct functions:  one for filtering changing the text output and a later function for formatting.
* Registers Hybrid's styles on the front end, embeds, login page, and admin for use.
* Attribute system now allows for `0` or `'0'` as valid attribute values.  `false` is for explicit empty values.
* Overhauled the attributes (`hybrid_attr()`) system.  The framework no longer defines Schema.org as a default.  It leaves this up to theme authors.  Additionally, it only sets defaults for the body, post, and comment attributes.  The framework is just providing the foundation for theme authors to build what they want without getting in their way.
* The `Hybrid` class is now a singleton class.  Theme authors should no longer call `new Hybrid()`.  The framework will launch itself.
* User-selected page templates now overrule the theme author's choice if the theme author included a `front-page.php`.
* Adds the Hybrid Core version to its own stylesheets when registering.
* The template hierarchy system now uses the `*_template_hierarchy` filter hooks as opposed to the `*_template` filter hooks. This means that our code runs before looking up templates, which speeds things up.
* Updated the meta registration calls to be in line with the new WP method of registration.

### Removed

* All deprecated functions have been completely removed or added to the "removed" section.  Version 4.0.0 is a major release and not concerned with back-compat.
* Remove old post template admin and functionality since core WP now supports this.  It only took WP 7 years to catch up to the awesomeness that Hybrid users have long been enjoying.
* Mobile toggle script was removed in favor of just letting theme authors handle it.
* The global `$hybrid` variable is now dead.  Good riddance.
* Add the `render_content()` method for JS-based customizer controls to make sure we overwrite the `WP_Customize_Control` method.
* The Post Styles feature is now gone.  It was rarely used and just added bloat.
* Old filter on `wp_title`.
* Media meta, template, and layout hybrid factory-registry classes.

### Fixed

* Logic bug with post layout check.
* Post format body class error check.
* Make sure filters on `hybrid_content_template` work correctly.
* Remove 100% max width default for embeds, which caused the WP visual editor to infinitely grow in height when embedding an audio/video file.
* Make sure we have a nav menu object before attempting to get its name in `hybrid_get_menu_name()`.
* Missing `href` attribute for the `hybrid_get_image_size_links()` function.
* Make sure a layout exists before attempting to use it as the layout.
* Fixed incorrect call when unregistering a theme layout.
* Load the minified admin CSS file.
* Use `https` for the WordPress.org link.
* Adds the missing `.page-template-default` body class when no custom template is in use.
* Change the search results title to `Search results for: %s`. This avoids double quotation marks.

### Security

* Run `wp_kses_post()` over the content when splitting media from it in the media grabber.

## [3.0.0] - 2015-08-17

### Added

* Media grabber now supports the `[gallery]` shortcode.
* Custom attributes can now be passed into `hybrid_attr()`.
* Fix for core WP issues that doesn't allow users to edit the posts page content.
* Separated One Five style into `one-five.css` and `one-five-rtl.css`.
* Added color palette customizer control.
* Added multiple checkbox customizer control.
* Added dropdown terms customizer control.
* Added layout customizer control.
* Added radio image customizer control.
* Added select customizer control that supports `<optgroup>`.
* Added multiple select customizer control.
* Added array map customizer setting.
* Added image data customizer setting.
* Complete overhaul of theme layouts with a new Layouts API and many UI and other improvements.
* The post class now has the `.has-pages` class when it's a paged post.
* New `Hybrid_Chat` class that better handles chat posts.
* New `hybrid_is_plural()` function to go along with core WP's `is_singular()`.
* New `hybrid_get_attachment_type()` and `hybrid_get_attachment_subtype()` functions for getting attachment mime types.
* WordPress.org and theme URLs now use the translated URLs if available so that translators can link to language-specific pages/sites.
* Language-specific PHP files are now loaded from the child theme (first) and parent theme.
* New media metadata class and functions.  This makes it easy to get media file metadata for attachments (limited to audio, video, and images).
* Adds context-based classes to sidebars and menus.
* Post stylesheets extension now built into the framework.  Added extra functions.
* Added extra functions for working with post templates.
* Adds support for WP's `title-tag` feature.

### Changed

* `Hybrid` class now loads a few things at different priorities for more flexibility.
* Files and folders were renamed and restructured to make a bit more sense.
* Only load extensions if both the theme supports them and if the file exists.
* Overhauled the constants.
* Coding style updates.  PHPDoc blocks stay the same.  Single-line comments within functions now use `//` and single-line comments within the file use `#`.
* The theme-specific "template" `<meta>` tag is now a "generator" `<meta>` tag.
* All framework constants have a trailing slash.

### Deprecated

* `hybrid_loop_title()` in favor of WP's `the_archive_title()`.
* `hybrid_loop_description()` in favor of WP's `the_achive_description()`.
* `loop_pagination()` in favor of WP's `the_posts_pagination()`.
* `hybrid_get_attachment_id_from_url()` in favor of WP's `attachment_url_to_postid()`.

### Removed

* Dropped the `hybrid_is_textdomain_loaded()` functionality (wasn't used since 2.0.0).
* `reset.css` stylesheet.
* `hybrid-core-styles` and `hybrid-core-scripts`.  The specific styles/scripts are now registered, leaving the enqueue to theme authors.
* Filter on image size names.
* Filter on id3 keys.
* Several text strings in an effort to make the framework have as few text strings as possible.
* `hybrid_admin_setup()`, which was not really needed.
* Title attributes for most everything for better accessibility.
* bbPress theme support filter removal.
* Atomic hooks functionality.
* Random Custom Background extension.
* Featured Header extension.
* Cleaner Caption extension.
* Custom background customizer control.
* Textarea customizer control.
* Old, unused wrapper for admin theme settings page. Use the customizer!
* Admin widgets screen CSS file.

### Fixed

* Schema.org comment microdata brought up to date.
* Schema.org body/content/post errors.
* Media grabber fix when WP auto-embed returns a shortcode.
* Fixed invalid `itemprop` attribute for comment reply link with no space.

### Security

* Many text strings are now escaped on output to harden security.
* Better escaping over URLs to harden security.

## Past change logs

Versions prior to 3.0.0 do not have change logs. However, you can view the commit logs for each version.

* [2.0.4](https://github.com/themehybrid/hybrid-core/tree/2.0.4)
* [2.0.3](https://github.com/themehybrid/hybrid-core/tree/2.0.3)
* [2.0.2](https://github.com/themehybrid/hybrid-core/tree/2.0.2)
* [2.0.1](https://github.com/themehybrid/hybrid-core/tree/2.0.1)
* [2.0.0](https://github.com/themehybrid/hybrid-core/commits/2.0)
* [1.6.2](https://github.com/themehybrid/hybrid-core/tree/1.6.2)
* [1.6.1](https://github.com/themehybrid/hybrid-core/tree/1.6.1)
* [1.6.0](https://github.com/themehybrid/hybrid-core/tree/1.6.0)
* [1.5.5](https://github.com/themehybrid/hybrid-core/tree/1.5.5)
* [1.5.4](https://github.com/themehybrid/hybrid-core/tree/1.5.4)
* [1.5.3](https://github.com/themehybrid/hybrid-core/tree/1.5.3)
* [1.5.2](https://github.com/themehybrid/hybrid-core/tree/1.5.2)
* [1.5.1](https://github.com/themehybrid/hybrid-core/tree/1.5.1)
* [1.5.0](https://github.com/themehybrid/hybrid-core/tree/1.5)
* [1.4.3](https://github.com/themehybrid/hybrid-core/tree/1.4.3)
* [1.4.2](https://github.com/themehybrid/hybrid-core/tree/1.4.2)
* [1.4.1](https://github.com/themehybrid/hybrid-core/tree/1.4.1)
* [1.4.0](https://github.com/themehybrid/hybrid-core/tree/1.4)
* [1.3.1](https://github.com/themehybrid/hybrid-core/tree/1.3.1)
* [1.3.0](https://github.com/themehybrid/hybrid-core/tree/1.3)
* [1.2.1](https://github.com/themehybrid/hybrid-core/tree/1.2.1)
* [1.2.0](https://github.com/themehybrid/hybrid-core/tree/1.2)
* [1.1.1](https://github.com/themehybrid/hybrid-core/tree/1.1.1)
* [1.1.0](https://github.com/themehybrid/hybrid-core/tree/1.1)
