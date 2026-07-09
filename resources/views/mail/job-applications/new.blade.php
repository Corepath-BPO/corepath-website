<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New Job Application</title>
</head>
<body style="margin:0;padding:0;background:#f5f7f9;color:#0b2545;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f5f7f9;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;border-radius:18px;background:#fff;border:1px solid #e5ece2;overflow:hidden;">
                    <tr>
                        <td style="background:#0b2545;padding:28px 32px;">
                            <img src="{{ $logoUrl }}" alt="CorePathBPO" width="210" style="display:block;max-width:210px;height:auto;">
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 10px;color:#7bc043;font-size:12px;font-weight:700;letter-spacing:1.6px;text-transform:uppercase;">New application</p>
                            <h1 style="margin:0;color:#0b2545;font-size:26px;line-height:1.2;font-weight:800;">
                                {{ $application->full_name }} applied for {{ $application->jobPosting->title }}.
                            </h1>
                            <p style="margin:16px 0 0;color:#4b6074;font-size:15px;line-height:1.6;">
                                Email: {{ $application->email }}<br>
                                Phone: {{ $application->phone }}<br>
                                @if ($application->expected_salary)Expected salary: {{ $application->expected_salary }}<br>@endif
                                @if ($application->available_from)Available from: {{ $application->available_from->toFormattedDateString() }}<br>@endif
                            </p>
                            <p style="margin:20px 0 0;">
                                <a href="{{ route('admin.applications.show', $application) }}" style="display:inline-block;background:#0b2545;color:#fff;text-decoration:none;padding:12px 22px;border-radius:10px;font-size:14px;font-weight:700;">Review application</a>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
