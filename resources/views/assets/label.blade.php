<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Label {{ $asset->asset_tag }} — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @page { size: auto; margin: 10mm; }
    </style>
</head>
{{-- A single printable asset label: QR code with the code written underneath, for staff without a phone to type in. --}}
<body class="flex min-h-screen flex-col items-center justify-center gap-6 bg-gray-50 p-6 print:bg-white print:p-0">
    <div class="w-[62mm] rounded-lg border-2 border-gray-950 bg-white p-3 text-center">
        <p class="truncate text-[9pt] font-semibold tracking-wide text-gray-950 uppercase">{{ \App\Models\Setting::get('organization_name') }}</p>
        <div class="mx-auto my-1 w-[48mm] [&>svg]:h-auto [&>svg]:w-full">{!! $qrSvg !!}</div>
        <p class="font-mono text-[13pt] font-bold tracking-wider text-gray-950">{{ $asset->asset_tag }}</p>
        <p class="truncate text-[8pt] text-gray-600">{{ $asset->category->name }} · {{ $asset->name }}</p>
        @if (\App\Models\Setting::get('it_support_email'))
            <p class="mt-0.5 truncate text-[7pt] text-gray-500">If found, contact {{ \App\Models\Setting::get('it_support_email') }}</p>
        @endif
    </div>

    <div class="flex flex-col items-center gap-2 text-center print:hidden">
        <p class="max-w-sm text-xs break-all text-gray-500">Encodes: {{ $scanUrl }}</p>
        <button type="button" onclick="window.print()" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-500">Print label</button>
    </div>
</body>
</html>
