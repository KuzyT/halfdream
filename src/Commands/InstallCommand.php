<?php
/**
 * Created by PhpStorm.
 * User: KuzyT
 * Date: 16.03.2019
 */

namespace KuzyT\Halfdream\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use KuzyT\Halfdream\HalfdreamServiceProvider;
use Symfony\Component\Process\Process;

class InstallCommand extends Command
{
    protected $signature = 'halfdream:install {--force : Copy elements force}';

    protected $description = 'Install Halfdream package';

    /**
     * Get the composer command for the environment.
     *
     * @return string
     */
    protected function findComposer(): string
    {
        $composer = base_path('composer.phar');
        if (file_exists($composer)) {
            return '"'.PHP_BINARY.'" "'.$composer.'"';
        }

        return 'composer';
    }

    /**
     * Execute the console command.
     *
     * @param \Illuminate\Filesystem\Filesystem $filesystem
     */
    public function handle(Filesystem $filesystem): int
    {
        $force = (bool) $this->option('force');

        if (!file_exists(config_path('halfdream.php'))) {
            $this->info('Please, install Laravel auth');
            $force = true;
        }

        $this->info('Publishing the HalfDream and other packages assets, database, and config files');

        $publishOptions = ['--provider' => HalfdreamServiceProvider::class];
        if ($force) {
            $publishOptions['--force'] = true;
        }
        $this->call('vendor:publish', $publishOptions);

        $this->info('Publishing the additional packages assets, database, and config files');
        $this->call('vendor:publish', ['--provider' => \Spatie\Permission\PermissionServiceProvider::class]);

        $this->info('Migrating the database tables into your application');
        $this->call('migrate');

        $this->info('Adding role and other magic to App\Models\User');

        if ($force) {
            if (file_exists(app_path('Models\User.php'))) {
                $str = file_get_contents(app_path('Models\User.php'));

                if ($str !== false) {
                    $replacements = [
                        'use HasApiTokens, HasFactory, Notifiable;' =>
                            'use HasApiTokens, HasFactory, Notifiable, \Spatie\Permission\Traits\HasRoles, \KuzyT\Halfdream\General\Traits\Front\HasAvatar;',
                        'use HasFactory, Notifiable;' =>
                            'use HasFactory, Notifiable, \Spatie\Permission\Traits\HasRoles, \KuzyT\Halfdream\General\Traits\Front\HasAvatar;',
                        'use Notifiable, HasFactory;' =>
                            'use Notifiable, HasFactory, \Spatie\Permission\Traits\HasRoles, \KuzyT\Halfdream\General\Traits\Front\HasAvatar;',
                    ];

                    foreach ($replacements as $from => $to) {
                        if (strpos($str, $from) !== false) {
                            $str = str_replace($from, $to, $str);
                            break;
                        }
                    }

                    file_put_contents(app_path('Models\User.php'), $str);
                }
            } else {
                $this->warn('Unable to locate "app/Models/User.php". Did you move this file?');
                $this->warn('You will need to update this manually.  Change "use HasApiTokens, HasFactory, Notifiable;" to "use HasApiTokens, HasFactory, Notifiable, \Spatie\Permission\Traits\HasRoles, \KuzyT\Halfdream\General\Traits\Front\HasAvatar;" in your User model');
            }

            $this->info('HalfDream routes to routes/web.php');
            $contents = $filesystem->get(__DIR__ . '/../../publishable/routes/web.php');
            $routesPath = base_path('routes/web.php');

            if ($this->canReplaceRoutesFile($filesystem, $routesPath)) {
                $filesystem->put($routesPath, $contents);
            } else {
                $examplePath = base_path('routes/halfdream.web.php');
                $filesystem->put($examplePath, $contents);
                $this->warn('Skipped replacing routes/web.php because it seems customized.');
                $this->warn('HalfDream example routes were saved to routes/halfdream.web.php');
            }

            $this->info('HalfDream package.json to package.json');
            $contents = $filesystem->get(__DIR__ . '/../../publishable/package.json');
            $filesystem->put(base_path('package.json'), $contents);

            $this->info('HalfDream webpack.mix.js to webpack.mix.js');
            $contents = $filesystem->get(__DIR__ . '/../../publishable/webpack.mix.js');
            $filesystem->put(base_path('webpack.mix.js'), $contents);

            $this->info('HalfDream favicon.ico to favicon.ico');
            $contents = $filesystem->get(__DIR__ . '/../../publishable/public/favicon.ico');
            $filesystem->put(public_path('favicon.ico'), $contents);

            $this->info('HalfDream package.json to package.json');
            $contents = $filesystem->get(__DIR__ . '/../../publishable/public/css/app.css');
            $filesystem->put(public_path('css/app.css'), $contents);

            $this->info('HalfDream package.json to package.json');
            $contents = $filesystem->get(__DIR__ . '/../../publishable/public/js/app.js');
            $filesystem->put(public_path('js/app.js'), $contents);

            $this->info('Force for some view files');

            $contents = $filesystem->get(__DIR__ . '/../../publishable/resources/views/layouts/app.blade.php');
            $filesystem->put(resource_path('views/layouts/app.blade.php'), $contents);

            $contents = $filesystem->get(__DIR__ . '/../../publishable/resources/views/home.blade.php');
            $filesystem->put(resource_path('views/home.blade.php'), $contents);

            $filesystem->put(
                resource_path('views/auth/login.blade.php'),
                $filesystem->get(__DIR__ . '/../../publishable/resources/views/auth/login.blade.php')
            );
            $filesystem->put(
                resource_path('views/auth/register.blade.php'),
                $filesystem->get(__DIR__ . '/../../publishable/resources/views/auth/register.blade.php')
            );
            $filesystem->put(
                resource_path('views/auth/verify.blade.php'),
                $filesystem->get(__DIR__ . '/../../publishable/resources/views/auth/verify.blade.php')
            );
            $filesystem->put(
                resource_path('views/auth/passwords/email.blade.php'),
                $filesystem->get(__DIR__ . '/../../publishable/resources/views/auth/passwords/email.blade.php')
            );
            $filesystem->put(
                resource_path('views/auth/passwords/reset.blade.php'),
                $filesystem->get(__DIR__ . '/../../publishable/resources/views/auth/passwords/reset.blade.php')
            );

            $this->info('Force for js and sass files');

            $filesystem->put(
                resource_path('js/app.js'),
                $filesystem->get(__DIR__ . '/../../publishable/resources/js/app.js')
            );
            $filesystem->put(
                resource_path('js/bootstrap.js'),
                $filesystem->get(__DIR__ . '/../../publishable/resources/js/bootstrap.js')
            );
            $filesystem->put(
                resource_path('sass/app.scss'),
                $filesystem->get(__DIR__ . '/../../publishable/resources/sass/app.scss')
            );
        }

        $this->info('Dumping the autoloaded files and reloading all new files');
        $process = Process::fromShellCommandline($this->findComposer().' dump-autoload', base_path());
        $process->setTimeout(null); // Setting timeout to null to prevent installation from stopping at a certain point in time
        $process->setWorkingDirectory(base_path())->run();
        if (!$process->isSuccessful()) {
            $this->warn('composer dump-autoload failed. Continue manually if needed.');
        }

        $this->info('Seeding data into the database');
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\IconSeeder']);
        $this->call('db:seed', ['--class' => 'Database\\Seeders\\MenuSeeder']);

        foreach (config('halfdream.admin.roles.access', []) as $role) {
            $this->call('permission:create-role', ['name' => $role]);
        }

        $this->info('Adding the storage symlink to your public folder');
        $this->call('storage:link');

        $this->info('Successfully installed Halfdream!');

        return self::SUCCESS;
    }

    /**
     * Replace routes/web.php only for fresh/default Laravel installations.
     */
    protected function canReplaceRoutesFile(Filesystem $filesystem, string $routesPath): bool
    {
        if (!$filesystem->exists($routesPath)) {
            return true;
        }

        $contents = $filesystem->get($routesPath);

        // If Halfdream routes are already present, no replacement is needed.
        if (Str::contains($contents, 'Halfdream::translatableRouteGroup')) {
            return false;
        }

        // Treat the default Laravel welcome route file as safe to replace.
        $hasWelcomeRoute = Str::contains($contents, "Route::get('/', function") && Str::contains($contents, "view('welcome')");
        $routeCount = substr_count($contents, 'Route::');

        return $hasWelcomeRoute && $routeCount <= 2;
    }
}
