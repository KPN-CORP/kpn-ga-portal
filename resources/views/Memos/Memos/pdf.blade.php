<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Generate Memo - {{ $memo->memo_number ?? 'Draft' }} by GA Portal</title>
<style>
    @page { margin: 18mm 20mm 18mm 25mm; }
    body { margin: 0; }
</style>
</head>
<body>
    @include('Memos.Memos.partials.document', ['memo' => $memo])
</body>
</html>
