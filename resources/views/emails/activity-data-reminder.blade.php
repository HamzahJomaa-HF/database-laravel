<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin:0; padding:0; background-color:#1e1e1e; font-family: Segoe UI, Arial, sans-serif; color:#f2f2f2;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#1e1e1e; padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" style="max-width:640px; background-color:#1e1e1e; color:#f2f2f2; font-size:15px; line-height:1.6;" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="padding:0 16px;">
                            <p style="margin:0 0 16px;">Dear {{ $recipientName }},</p>

                            <p style="margin:0 0 16px;">
                                @if($rows->count() === 1)
                                    The activity below has ended, and its participant data has not been entered in Nova yet.
                                    <strong>Please enter the data for this activity.</strong>
                                @else
                                    The <strong>{{ $rows->count() }} activities</strong> below have ended, and their participant data has not been entered in Nova yet.
                                    <strong>Please enter the data for each one.</strong>
                                @endif
                            </p>

                            <table role="presentation" width="100%" cellpadding="10" cellspacing="0" style="border-collapse:collapse; border:1px solid #555; margin-bottom:20px;">
                                <tr>
                                    <td style="border:1px solid #555; font-weight:bold;">Activity</td>
                                    <td style="border:1px solid #555; font-weight:bold; width:110px;">Ended</td>
                                </tr>
                                @foreach($rows as $row)
                                    <tr>
                                        <td style="border:1px solid #555;">
                                            <strong>{{ $row['title'] }}</strong>
                                            @if($row['title_ar'])<div dir="rtl" style="text-align:left;">{{ $row['title_ar'] }}</div>@endif
                                            @if($row['meta'])<div style="color:#b0b0b0; font-size:13px;">{{ $row['meta'] }}</div>@endif
                                        </td>
                                        <td style="border:1px solid #555; white-space:nowrap; vertical-align:top;">
                                            {{ $row['ended'] }}
                                            @if($row['ago'])<div style="color:#ff8a80; font-size:13px;">{{ $row['ago'] }}</div>@endif
                                        </td>
                                    </tr>
                                @endforeach
                            </table>

                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin-bottom:20px;">
                                <tr>
                                    <td style="background-color:#0a58ca; border-radius:4px;">
                                        <a href="{{ $activitiesUrl }}" style="display:inline-block; padding:10px 20px; color:#ffffff; text-decoration:none; font-weight:bold;">Open Activities</a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 16px;">
                                <strong>No data for an activity?</strong>
                                Open the Activities page in Nova and set the <strong>Contains Data</strong> dropdown for that activity to <strong>No data</strong>.
                            </p>

                            <p style="margin:0 0 16px; color:#b0b0b0; font-size:13px;">
                                You will receive this reminder every day at 9:00 AM until the data is imported. If an activity contains no data, change its status to "No data".
                            </p>

                            <p style="margin:0;">Thank you,</p>
                            <p style="margin:0;">Hariri Foundation – Nova</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
