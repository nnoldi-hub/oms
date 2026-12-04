<?php

namespace App\Http\Controllers;

use App\Models\Week;
use App\Services\WeeklyAnalysisReportBuilder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WeeklyAnalysisReportController extends Controller
{
    public function __invoke(
        Request $request,
        Week $week,
        WeeklyAnalysisReportBuilder $builder,
    ): View|Response {
        abort_unless(auth()->user()?->isAdmin() ?? false, 403);

        $report = $builder->build($week);

        if ($request->boolean('print')) {
            return view('weekly-analysis-report-print', ['report' => $report]);
        }

        $pdf = Pdf::loadView('weekly-analysis-report-print', ['report' => $report])
            ->setPaper('a4', 'landscape')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('enableRemote', false)
            ->setOption('enablePhp', false);

        return $pdf->download('analiza-saptamanii-'.$week->week_number.'.pdf');
    }
}
