<?php
/**
 * Created by PhpStorm.
 * User: kuzyt
 * Date: 22.05.2019
 */

namespace KuzyT\Halfdream\Commands;

use Illuminate\Console\Command;
use KuzyT\Halfdream\Models\Icon;

class IconsCommand extends Command
{
    protected $signature = 'halfdream:icons {--display : Display generated js}';

    protected $description = 'Generate JS for icons from DB.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        try {
            $icons = Icon::whereIn('type', Icon::getFATypes())->get();
            $content = view('halfdream::general.icons.jstemplate', compact('icons'))->render();
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }

        if ($this->option('display')) {
            $this->displayContent($content);
        } else {
            // Now there is simple file_put_contents, no Laravel Storage, cause it is path from bas_path
            try {
                file_put_contents(base_path(config('halfdream.modules.icons.js_path')), $content);
            } catch (\Throwable $exception) {
                $this->error($exception->getMessage());
                return self::FAILURE;
            }
            $this->line(__('halfdream::commands.icons.complete', ['path' => config('halfdream.modules.icons.js_path')]));
        }

        return self::SUCCESS;
    }

    /**
     * Display generated js.
     *
     * @param $content
     */
    protected function displayContent($content)
    {
        $this->info('<script>');
        $this->line($content);
        $this->info('</script>');
    }
}
