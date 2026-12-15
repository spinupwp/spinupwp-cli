<?php

namespace App\Commands\Sites\Backups;

use App\Commands\BaseCommand;
use App\Commands\Concerns\HasSiteIdParameter;
use App\Commands\Concerns\ParsesOptions;

class CreateCommand extends BaseCommand
{
    use HasSiteIdParameter;
    use ParsesOptions;

    protected $signature = 'sites:backups:create
                            {site_id? : The site to back up}
                            {--database : Back up the database (default: database and files)}
                            {--files : Back up the files (default: database and files)}
                            {--note= : A note to add to the backup, up to 64 characters}
                            {--profile= : The SpinupWP configuration profile to use}';

    protected $description = "Back up a site's database and files";

    protected function action(): int
    {
        $site = $this->selectSite('Which site would you like to back up');

        if (is_null($site)) {
            return self::SUCCESS;
        }

        $database = (bool) $this->option('database');
        $files    = (bool) $this->option('files');

        $eventId = $site->backUp($database || !$files, $files || !$database, $this->stringOption('note'));

        $this->displaySiteEvent($site, $eventId, 'Backup queued.');

        return self::SUCCESS;
    }
}
