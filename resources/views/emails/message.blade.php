<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $item->title }}</title></head>
<body style="margin:0;background:#f4f5f4;font-family:Inter,Segoe UI,Helvetica,Arial,sans-serif;color:#27272a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5f4;padding:32px 12px;">
        <tr><td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e4e4e7;">
                <tr><td style="background:#132e23;padding:20px 28px;">
                    <span style="color:#ffffff;font-size:15px;font-weight:600;">Jésus Sauve</span>
                    <span style="color:#8cb9a0;font-size:13px;"> · {{ $item->sourceLabel() }}</span>
                </td></tr>
                <tr><td style="padding:28px;">
                    <h1 style="margin:0 0 14px;font-size:20px;line-height:1.3;color:#18181b;">{{ $item->title }}</h1>
                    <div style="font-size:15px;line-height:1.6;color:#3f3f46;">{!! nl2br(e($item->body)) !!}</div>
                    <p style="margin:26px 0 0;">
                        <a href="{{ $link }}" style="display:inline-block;background:#1a3d2e;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:11px 18px;border-radius:9px;">Ouvrir dans l'application</a>
                    </p>
                </td></tr>
                <tr><td style="padding:16px 28px;border-top:1px solid #f4f4f5;font-size:12px;color:#a1a1aa;">
                    Message envoyé{{ $item->sender ? ' par '.$item->sender->full_name : ' automatiquement' }} depuis l'application Jésus Sauve RH.
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
