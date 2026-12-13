<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><style>.student-report { page-break-after: always; }</style></head>
<body>
@foreach ($reports as $report)
    <div class="student-report">
        @include('pdf._rapor', $report)
    </div>
@endforeach
</body>
</html>
