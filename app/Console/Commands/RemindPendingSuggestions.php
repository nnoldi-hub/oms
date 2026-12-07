<?php

namespace App\Console\Commands;

use App\Services\SuggestionNotifier;
use Illuminate\Console\Command;

class RemindPendingSuggestions extends Command
{
    protected $signature = 'oms:remind-pending-suggestions {--hours=24 : Dupa cate ore fara raspuns se reaminteste}';

    protected $description = 'Reaminteste responsabililor sugestiile echipei ramase fara raspuns';

    public function handle(SuggestionNotifier $notifier): int
    {
        $count = $notifier->remindOverdue((int) $this->option('hours'));

        $this->info(sprintf('Reamintiri trimise pentru %d sugestii.', $count));

        return self::SUCCESS;
    }
}
