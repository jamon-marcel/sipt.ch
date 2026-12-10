<?php
namespace App\Console\Commands;
use App\Actions\Mailinglist\SyncSubscribers;
use App\Models\Mailinglist;
use Illuminate\Console\Command;

class MailinglistSync extends Command
{
  /**
   * The name and signature of the console command.
   *
   * @var string
   */
  protected $signature = 'mailinglist:sync
                          {--dry-run : Only report what would change, write nothing}';

  /**
   * The console command description.
   *
   * @var string
   */
  protected $description = 'Sync the lists of all active students / tutors (also done automatically before every mailing)';

  /**
   * Execute the console command.
   *
   * @return int
   */
  public function handle(SyncSubscribers $syncSubscribers): int
  {
    $dryRun = $this->option('dry-run');
    $rows = [];

    foreach(Mailinglist::synced()->orderBy('order')->get() as $mailinglist)
    {
      $r = $syncSubscribers->execute($mailinglist, $dryRun);
      $rows[] = [$mailinglist->description, $mailinglist->source, $r['active'], $r['added'], $r['activated'], $r['deactivated']];
    }

    if (!$rows)
    {
      $this->warn('No mailinglist with a source found.');
      return self::SUCCESS;
    }

    if ($dryRun)
    {
      $this->warn('Dry run - nothing was written.');
    }

    $this->table(['List', 'Source', 'Recipients', 'Added', 'Reactivated', 'Deactivated'], $rows);

    return self::SUCCESS;
  }
}
