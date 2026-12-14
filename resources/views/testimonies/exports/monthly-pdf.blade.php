<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Recueil des témoignages — {{ ucfirst($month->locale('fr')->translatedFormat('F Y')) }}</title>
    <style>
        @page { margin: 2cm 1.8cm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5pt; color: #1f2937; line-height: 1.5; }
        .cover { text-align: center; padding-top: 6cm; }
        .cover h1 { font-size: 26pt; color: #065f46; margin: 0; }
        .cover .month { font-size: 16pt; color: #374151; margin-top: 8px; }
        .cover .meta { margin-top: 30px; color: #6b7280; font-size: 10pt; }
        .page-break { page-break-after: always; }
        .summary td { padding: 4px 6px; border-bottom: 1px solid #e5e7eb; font-size: 9.5pt; }
        .testimony { page-break-inside: avoid; border-left: 3px solid #10b981; padding: 4px 0 4px 14px; margin-bottom: 22px; }
        .ref { font-size: 8.5pt; color: #6b7280; letter-spacing: .5px; text-transform: uppercase; }
        .witness { font-size: 13pt; font-weight: bold; color: #111827; margin: 2px 0; }
        .badge { display: inline-block; font-size: 8pt; padding: 1px 7px; border-radius: 8px; background: #ecfdf5; color: #047857; }
        .badge.pending { background: #fffbeb; color: #b45309; }
        .label { font-size: 8pt; color: #9ca3af; text-transform: uppercase; letter-spacing: .5px; margin-top: 8px; }
        .text { white-space: pre-line; text-align: justify; }
        h2 { color: #065f46; font-size: 14pt; border-bottom: 1px solid #d1fae5; padding-bottom: 4px; }
        .footer { position: fixed; bottom: -1.2cm; left: 0; right: 0; text-align: center; font-size: 8pt; color: #9ca3af; }
    </style>
</head>
<body>
    <div class="footer">{{ $department->name }} · Recueil des témoignages · {{ ucfirst($month->locale('fr')->translatedFormat('F Y')) }} · Document confidentiel</div>

    <div class="cover">
        <h1>Recueil des témoignages</h1>
        <div class="month">{{ ucfirst($month->locale('fr')->translatedFormat('F Y')) }}</div>
        <div class="meta">
            {{ $testimonies->count() }} témoignage(s){{ $includePending ? ' (y compris ceux en attente de vérification)' : ' validé(s)' }}<br>
            Département {{ $department->name }} — généré le {{ now()->format('d/m/Y') }}
        </div>
    </div>
    <div class="page-break"></div>

    @if ($testimonies->isEmpty())
        <p>Aucun témoignage {{ $includePending ? '' : 'validé ' }}pour ce mois.</p>
    @else
        <h2>Sommaire</h2>
        <table class="summary" width="100%" cellspacing="0">
            @foreach ($testimonies as $testimony)
                <tr>
                    <td width="22%">{{ $testimony->reference }}</td>
                    <td width="14%">{{ $testimony->received_at->format('d/m/Y') }}</td>
                    <td>{{ $testimony->witness_name ?: 'Témoin non précisé' }}</td>
                    <td width="26%">{{ $testimony->category?->name ?? '—' }}</td>
                </tr>
            @endforeach
        </table>
        <div class="page-break"></div>

        @foreach ($testimonies as $testimony)
            <div class="testimony">
                <div class="ref">{{ $testimony->reference }} · {{ $testimony->received_at->format('d/m/Y') }}{{ $testimony->posted_by ? ' · transmis par '.$testimony->posted_by : '' }}</div>
                <div class="witness">{{ $testimony->witness_name ?: 'Témoin non précisé' }}</div>
                @if ($testimony->category)<span class="badge">{{ $testimony->category->name }}</span>@endif
                @if ($testimony->status === 'to_review')<span class="badge pending">À vérifier</span>@endif

                @if ($testimony->content)
                    <div class="label">Témoignage écrit</div>
                    <div class="text">{{ $testimony->content }}</div>
                @endif
                @foreach ($testimony->audios as $audio)
                    @if ($audio->bestTranscription())
                        <div class="label">Transcription du vocal {{ $loop->iteration }}{{ $audio->durationLabel() ? ' ('.$audio->durationLabel().')' : '' }}</div>
                        <div class="text">{{ $audio->bestTranscription() }}</div>
                    @else
                        <div class="label">Vocal {{ $loop->iteration }} — non transcrit</div>
                    @endif
                @endforeach
            </div>
        @endforeach
    @endif
</body>
</html>
