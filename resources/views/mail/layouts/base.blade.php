<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>@yield('heading', 'UniTrack Academic Notice')</title>
    </head>
    <body style="margin:0;padding:0;background-color:#0B1120;color:#F8FAFC;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#0B1120;padding:32px 16px;">
            <tr>
                <td align="center">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background-color:#151F32;border:1px solid #1E293B;border-radius:16px;overflow:hidden;">
                        {{-- Brand Header --}}
                        <tr>
                            <td style="background-color:#111827;padding:24px 28px;border-bottom:1px solid #1E293B;">
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td>
                                            <span style="display:inline-block;font-size:20px;font-weight:700;letter-spacing:-0.02em;color:#F8FAFC;">
                                                UniTrack
                                            </span>
                                            <span style="display:block;font-size:12px;color:#94A3B8;margin-top:2px;">
                                                University Student Attendance Management System
                                            </span>
                                        </td>
                                        <td align="right" valign="middle">
                                            <span style="display:inline-block;padding:4px 10px;border-radius:999px;background-color:@yield('badge_bg', '#1D4ED8');color:@yield('badge_color', '#DBEAFE');font-size:11px;font-weight:600;">
                                                @yield('badge_label', 'Academic Notice')
                                            </span>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>

                        {{-- Content Body --}}
                        <tr>
                            <td style="padding:28px;">
                                @yield('content')
                            </td>
                        </tr>

                        {{-- Footer --}}
                        <tr>
                            <td style="background-color:#111827;padding:18px 28px;border-top:1px solid #1E293B;font-size:12px;line-height:1.6;color:#94A3B8;">
                                You received this automated email because an email address is configured on your UniTrack profile.
                                To stop receiving UniTrack email alerts, clear your optional email address in <strong style="color:#E2E8F0;">Profile Settings</strong>.
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </body>
</html>
