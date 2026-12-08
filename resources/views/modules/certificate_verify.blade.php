<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate Verification</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/all.min.css') }}">
    <script src="{{ asset('js/tailwind.cdn.js') }}"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4 text-slate-800">
    <div class="max-w-lg w-full bg-white rounded-2xl border border-slate-200 shadow-lg p-6 space-y-5">
        <div class="text-center space-y-2">
            <div class="w-11 h-11 rounded-xl bg-amber-600 text-white mx-auto flex items-center justify-center text-lg shadow-sm" style="background: linear-gradient(135deg, #d97706 0%, #ea580c 100%); color: #ffffff;">
                <i class="fa-solid fa-shield-halved" style="color: #ffffff;"></i>
            </div>
            <h1 class="text-lg font-black text-slate-900">Official Certificate Verification</h1>
            <p class="text-xs text-slate-600">Enter a Certificate Number or Verification Code to verify authenticity.</p>
        </div>

        <form method="GET" action="{{ route('certificates.verify') }}" class="flex gap-2">
            <input type="text" name="code" value="{{ $lookup }}" placeholder="e.g. CERT-2026-00001 or VRF-..." required class="flex-1 bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2 text-xs font-mono focus:bg-white focus:border-blue-500 focus:outline-none">
            <button type="submit" class="px-4 py-2 bg-blue-600 hover:brightness-110 text-white font-bold text-xs rounded-xl cursor-pointer transition" style="background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%); color: #ffffff;">Verify</button>
        </form>

        @if($lookup !== '')
            @if(!$certificate)
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                    <div class="font-bold">Record Not Found</div>
                    <p>No certificate matched code <span class="font-mono font-bold">{{ $lookup }}</span>.</p>
                </div>
            @elseif($certificate->status === 'revoked')
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-2">
                    <div class="font-black text-sm">REVOKED CERTIFICATE</div>
                    <div>Certificate No: <span class="font-mono font-bold">{{ $certificate->certificate_no }}</span></div>
                    <div>Recipient: <span class="font-bold">{{ $certificate->rendered_snapshot['recipient_name'] ?? '—' }}</span></div>
                    <div>School: <span class="font-bold">{{ $certificate->school?->name ?? '—' }}</span></div>
                    @if($certificate->revoked_reason)
                        <div>Reason: {{ $certificate->revoked_reason }}</div>
                    @endif
                </div>
            @else
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs space-y-2">
                    <div class="font-black text-sm">VALID &amp; AUTHENTIC CERTIFICATE</div>
                    <div class="grid grid-cols-2 gap-2 pt-1">
                        <div><span class="text-emerald-700">Certificate No:</span><div class="font-mono font-bold">{{ $certificate->certificate_no }}</div></div>
                        <div><span class="text-emerald-700">Issue Date:</span><div class="font-bold">{{ $certificate->issue_date ? $certificate->issue_date->format('d M Y') : '—' }}</div></div>
                        <div><span class="text-emerald-700">Recipient:</span><div class="font-bold">{{ $certificate->rendered_snapshot['recipient_name'] ?? '—' }}</div></div>
                        <div><span class="text-emerald-700">Type:</span><div class="font-bold">{{ $certificate->certificate_type }}</div></div>
                        <div class="col-span-2"><span class="text-emerald-700">Issuing Institution:</span><div class="font-bold">{{ $certificate->school?->name ?? '—' }}</div></div>
                    </div>
                </div>
            @endif
        @endif
    </div>
</body>
</html>
