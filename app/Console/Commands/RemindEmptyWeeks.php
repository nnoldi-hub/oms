<?php

namespace App\Console\Commands;

use App\Services\EmptyWeekReminder;
use Illuminate\Console\Command;

class RemindEmptyWeeks extends Command
{
    protected $signature = 'oms:remind-empty-weeks {--days=10 : Cate zile in avans} {--every=2 : Reamintire cel mult o data la atatea zile}';

    protected $description = 'Anunta coordonatorii saptamanilor apropiate care nu au retete alese';

    public function handle(EmptyWeekReminder $reminder): int
    {
        $count = $reminder->remindDue((int) $this->option('days'), (int) $this->option('every'));

        $this->info(sprintf('Reamintiri trimise pentru %d saptamani.', $count));

        return self::SUCCESS;
    }
}
