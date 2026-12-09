<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Analiza săptămânii - Raport executiv</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { margin: 24px; background: #fff; }
        @media print {
            body { margin: 10px; }
            .oms-exec .exec-card { break-inside: avoid; }
            .oms-exec .row > [class*="col-"] { break-inside: avoid; }
        }
    </style>
</head>
<body>
    @include('weekly-analysis-report-content', ['report' => $report])
</body>
</html>
