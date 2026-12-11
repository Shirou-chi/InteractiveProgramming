{{-- Author: TAR UMT FBS team (M1-M4) --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #F5F6F8;">
    <div style="display: none; max-height: 0; max-width: 0; overflow: hidden; opacity: 0; font-size: 1px; line-height: 1px; color: #F5F6F8; mso-hide: all;">{{ $preheader }}</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#F5F6F8" style="background-color: #F5F6F8;">
        <tr>
            <td align="center" style="padding: 24px 12px;">
                <table role="presentation" width="560" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 560px;">
                    <tr>
                        <td bgcolor="#0B0D10" style="background-color: #0B0D10; border-radius: 12px 12px 0 0; padding: 18px 24px; font-family: Geist, Arial, Helvetica, sans-serif; font-size: 16px; line-height: 1.3; color: #FFFFFF;">
                            <strong style="color: #FFFFFF;">TAR UMT</strong> <span style="color: #A9B0BA;">Facility Booking</span>
                        </td>
                    </tr>
                    <tr>
                        <td bgcolor="#C8F031" height="4" style="background-color: #C8F031; height: 4px; font-size: 0; line-height: 0;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td bgcolor="#FFFFFF" style="background-color: #FFFFFF; border: 1px solid #DDE1E6; border-top: 0; border-radius: 0 0 12px 12px; padding: 28px 24px 32px 24px; font-family: Geist, Arial, Helvetica, sans-serif; color: #0B0D10;">
                            @if ($badge)
                                <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin: 0 0 14px 0;">
                                    <tr>
                                        <td bgcolor="{{ $badgeColors['background'] }}" style="background-color: {{ $badgeColors['background'] }}; border-radius: 999px; padding: 4px 12px; font-family: Geist, Arial, Helvetica, sans-serif; font-size: 13px; font-weight: bold; line-height: 1.4; color: {{ $badgeColors['text'] }};">{{ $badge }}</td>
                                    </tr>
                                </table>
                            @endif

                            <h1 style="margin: 0 0 14px 0; font-family: 'Space Grotesk', Arial, Helvetica, sans-serif; font-size: 24px; line-height: 1.3; font-weight: bold; color: #0B0D10;">{{ $heading }}</h1>

                            <p style="margin: 0; font-size: 15px; line-height: 1.6; color: #0B0D10;">{!! nl2br(e($messageText)) !!}</p>

                            @if ($code)
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top: 24px;">
                                    <tr>
                                        <td align="center" bgcolor="#EEF0F3" style="background-color: #EEF0F3; border: 1px solid #DDE1E6; border-radius: 10px; padding: 18px 12px 18px 20px; font-family: 'Courier New', Courier, monospace; font-size: 32px; font-weight: bold; letter-spacing: 8px; line-height: 1.2; color: #0B0D10;">{{ $code }}</td>
                                    </tr>
                                </table>
                            @endif

                            @if (count($details) > 0)
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#F5F6F8" style="margin-top: 24px; background-color: #F5F6F8; border: 1px solid #DDE1E6; border-radius: 10px;">
                                    @foreach ($details as $label => $value)
                                        <tr>
                                            <td width="40%" valign="top" style="padding: 10px 8px 10px 16px; {{ $loop->last ? '' : 'border-bottom: 1px solid #DDE1E6;' }} font-size: 14px; line-height: 1.5; color: #4A525E;">{{ $label }}</td>
                                            <td valign="top" style="padding: 10px 16px 10px 8px; {{ $loop->last ? '' : 'border-bottom: 1px solid #DDE1E6;' }} font-size: 14px; line-height: 1.5; font-weight: bold; color: #0B0D10; word-break: break-word;">{{ $value }}</td>
                                        </tr>
                                    @endforeach
                                </table>
                            @endif

                            @if ($reference)
                                <p style="margin: 10px 0 0 0; font-family: 'Courier New', Courier, monospace; font-size: 13px; line-height: 1.5; color: #4A525E;">Ref {{ $reference }}</p>
                            @endif

                            @if ($buttonText && $buttonUrl)
                                <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top: 28px;">
                                    <tr>
                                        <td align="center" bgcolor="#C8F031" style="background-color: #C8F031; border-radius: 8px;">
                                            <a href="{{ $buttonUrl }}" target="_blank" style="display: inline-block; padding: 13px 24px; font-family: Geist, Arial, Helvetica, sans-serif; font-size: 15px; font-weight: bold; line-height: 1.2; color: #0B0D10; text-decoration: none; border-radius: 8px;">{{ $buttonText }}</a>
                                        </td>
                                    </tr>
                                </table>

                                <p style="margin: 18px 0 0 0; font-size: 12px; line-height: 1.5; color: #636B78; word-break: break-all;">
                                    Button not working? Copy this link: <a href="{{ $buttonUrl }}" style="color: #4F6B00;">{{ $buttonUrl }}</a>
                                </p>
                            @endif

                            @if ($footnote)
                                <p style="margin: 20px 0 0 0; font-size: 13px; line-height: 1.5; color: #4A525E;">{{ $footnote }}</p>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding: 20px 16px 0 16px; font-family: Geist, Arial, Helvetica, sans-serif; font-size: 12px; line-height: 1.5; color: #636B78;">
                            TAR UMT Facility Booking System<br>
                            This is an automated email, please do not reply.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
