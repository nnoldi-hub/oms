<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <title>Analiza săptămânii</title>
    <style>
        body { margin: 24px; }
        @media print {
            body { margin: 12px; }
            .oms-analysis__section { break-inside: avoid; }
        }
    </style>
</head>
<body>
    @include('weekly-analysis-report-content', ['report' => $report])
</body>
</html>
