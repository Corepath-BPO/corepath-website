<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New Contact Request</title>
</head>
<body style="margin: 0; padding: 0; background: #f5f7f9; color: #0b2545; font-family: Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background: #f5f7f9; padding: 32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 640px; overflow: hidden; border-radius: 18px; background: #ffffff; border: 1px solid #e5ece2;">
                    <tr>
                        <td style="background: #0b2545; padding: 28px 32px;">
                            <img src="{{ $logoUrl }}" alt="CorePathBPO" width="210" style="display: block; max-width: 210px; height: auto;">
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 32px;">
                            <p style="margin: 0 0 10px; color: #7bc043; font-size: 12px; font-weight: 700; letter-spacing: 1.6px; text-transform: uppercase;">
                                New website request
                            </p>

                            <h1 style="margin: 0; color: #0b2545; font-size: 28px; line-height: 1.2; font-weight: 800;">
                                {{ $contactRequest->name }} submitted a contact request.
                            </h1>

                            <p style="margin: 14px 0 0; color: #4b6074; font-size: 15px; line-height: 1.6;">
                                A visitor completed the CorePathBPO contact form. The request has been saved in the admin dashboard.
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-top: 26px; border-collapse: collapse;">
                                <tr>
                                    <td style="padding: 14px 0; border-top: 1px solid #edf1ea; color: #7d8a9a; font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; width: 160px;">Name</td>
                                    <td style="padding: 14px 0; border-top: 1px solid #edf1ea; color: #0b2545; font-size: 15px; font-weight: 700;">{{ $contactRequest->name }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 14px 0; border-top: 1px solid #edf1ea; color: #7d8a9a; font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">Email</td>
                                    <td style="padding: 14px 0; border-top: 1px solid #edf1ea; color: #0b2545; font-size: 15px; font-weight: 700;">
                                        <a href="mailto:{{ $contactRequest->email }}" style="color: #0b2545; text-decoration: none;">{{ $contactRequest->email }}</a>
                                    </td>
                                </tr>

                                @if ($contactRequest->phone)
                                    <tr>
                                        <td style="padding: 14px 0; border-top: 1px solid #edf1ea; color: #7d8a9a; font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">Phone</td>
                                        <td style="padding: 14px 0; border-top: 1px solid #edf1ea; color: #0b2545; font-size: 15px; font-weight: 700;">{{ $contactRequest->phone }}</td>
                                    </tr>
                                @endif

                                @if ($contactRequest->company)
                                    <tr>
                                        <td style="padding: 14px 0; border-top: 1px solid #edf1ea; color: #7d8a9a; font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">Company</td>
                                        <td style="padding: 14px 0; border-top: 1px solid #edf1ea; color: #0b2545; font-size: 15px; font-weight: 700;">{{ $contactRequest->company }}</td>
                                    </tr>
                                @endif

                                @if ($contactRequest->position_wanted)
                                    <tr>
                                        <td style="padding: 14px 0; border-top: 1px solid #edf1ea; color: #7d8a9a; font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">Position</td>
                                        <td style="padding: 14px 0; border-top: 1px solid #edf1ea; color: #0b2545; font-size: 15px; font-weight: 700;">{{ $contactRequest->position_wanted }}</td>
                                    </tr>
                                @endif
                            </table>

                            <div style="margin-top: 24px; padding: 22px; border-radius: 14px; background: #f5f7f9; border-left: 5px solid #7bc043;">
                                <p style="margin: 0 0 10px; color: #7d8a9a; font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">
                                    Message
                                </p>
                                <p style="margin: 0; color: #0b2545; font-size: 15px; line-height: 1.7; white-space: pre-line;">{{ $contactRequest->message }}</p>
                            </div>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 22px 32px; background: #0b2545; color: #ffffff;">
                            <p style="margin: 0; color: #ffffff; font-size: 13px; font-weight: 700;">
                                CorePathBPO.com Corp
                            </p>
                            <p style="margin: 6px 0 0; color: rgba(255, 255, 255, 0.72); font-size: 12px; line-height: 1.5;">
                                Dedicated offshore teams with office, HR, IT, payroll, and infrastructure support.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
