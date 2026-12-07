<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #F5F6F8;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#F5F6F8" style="background-color: #F5F6F8;">
        <tr>
            <td align="center" style="padding: 32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width: 600px;">
                    {{-- Brand mark --}}
                    <tr>
                        <td style="padding: 0 0 20px 0;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="32" height="32" align="center" valign="middle" bgcolor="#E11D48" style="width: 32px; height: 32px; background-color: #E11D48; border-radius: 8px; color: #FFFFFF; font-family: 'Space Grotesk', Arial, Helvetica, sans-serif; font-size: 16px; font-weight: bold; line-height: 32px;">T</td>
                                    <td style="padding-left: 10px; font-family: Geist, Arial, Helvetica, sans-serif; line-height: 1.25;">
                                        <strong style="display: block; font-size: 14px; color: #0B0D10;">TAR UMT</strong>
                                        <span style="font-size: 12px; color: #4A525E;">Facility Booking</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Card --}}
                    <tr>
                        <td bgcolor="#FFFFFF" style="background-color: #FFFFFF; border: 1px solid #DDE1E6; border-top: 4px solid #C8F031; border-radius: 12px; padding: 32px;">
                            <h1 style="margin: 0 0 16px 0; font-family: 'Space Grotesk', Arial, Helvetica, sans-serif; font-size: 22px; line-height: 1.3; color: #0B0D10;">{{ $subjectLine }}</h1>

                            <p style="margin: 0; font-family: Geist, Arial, Helvetica, sans-serif; font-size: 15px; line-height: 1.6; color: #0B0D10;">{!! nl2br(e($messageText)) !!}</p>

                            @if ($buttonText && $buttonUrl)
                                <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top: 28px;">
                                    <tr>
                                        <td bgcolor="#C8F031" style="background-color: #C8F031; border-radius: 8px;">
                                            <a href="{{ $buttonUrl }}" style="display: inline-block; padding: 12px 22px; font-family: Geist, Arial, Helvetica, sans-serif; font-size: 15px; font-weight: bold; color: #0B0D10; text-decoration: none; border-radius: 8px;">{{ $buttonText }}</a>
                                        </td>
                                    </tr>
                                </table>

                                <p style="margin: 20px 0 0 0; font-family: Geist, Arial, Helvetica, sans-serif; font-size: 12px; line-height: 1.5; color: #636B78; word-break: break-word;">
                                    Button not working? Copy this link: {{ $buttonUrl }}
                                </p>
                            @endif
                        </td>
                    </tr>

                    {{-- Footer --}}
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
