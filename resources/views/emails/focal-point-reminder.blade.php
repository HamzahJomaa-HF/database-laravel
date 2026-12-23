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

                            <p style="margin:0 0 16px;">{!! nl2br(e($body)) !!}</p>

                            <p style="margin:0;">
                                <strong>Role:</strong> Data Focal Point
                            </p>
                            <p style="margin:0 0 16px;">
                                <strong>Sent by:</strong> {{ $senderName }}
                            </p>

                            @if(!empty($summary))
                                <p style="margin:0 0 12px;"><strong>Summary:</strong></p>

                                <table role="presentation" width="100%" cellpadding="10" cellspacing="0" style="border-collapse:collapse; border:1px solid #555; margin-bottom:16px;">
                                    <tr>
                                        <td style="border:1px solid #555; font-weight:bold; width:55%;">Field</td>
                                        <td style="border:1px solid #555; font-weight:bold;">Value</td>
                                    </tr>
                                    <tr>
                                        <td style="border:1px solid #555;">Your Activities (excluding "No data")</td>
                                        <td style="border:1px solid #555;">{{ $summary['total'] }}</td>
                                    </tr>
                                    <tr>
                                        <td style="border:1px solid #555;">Participants Imported</td>
                                        <td style="border:1px solid #555;">{{ $summary['imported'] }} {{ $summary['imported'] === 1 ? 'activity' : 'activities' }} ({{ number_format($summary['participants']) }} participants)</td>
                                    </tr>
                                    <tr>
                                        <td style="border:1px solid #555;">Missing Participants</td>
                                        <td style="border:1px solid #555;">{{ $summary['missing'] }} {{ $summary['missing'] === 1 ? 'activity' : 'activities' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="border:1px solid #555;">Overdue (activity ended, no participants)</td>
                                        <td style="border:1px solid #555; {{ $summary['overdue'] > 0 ? 'color:#ff8a80; font-weight:bold;' : '' }}">{{ $summary['overdue'] }} {{ $summary['overdue'] === 1 ? 'activity' : 'activities' }}</td>
                                    </tr>
                                    <tr>
                                        <td style="border:1px solid #555;">Completion</td>
                                        <td style="border:1px solid #555;">{{ $summary['percent'] }}%</td>
                                    </tr>
                                </table>
                            @endif

                            @if($pendingActivities->isNotEmpty())
                                <p style="margin:0 0 12px;"><strong>Activities Missing Participants:</strong></p>

                                <table role="presentation" width="100%" cellpadding="10" cellspacing="0" style="border-collapse:collapse; border:1px solid #555; margin-bottom:16px;">
                                    <tr>
                                        <td style="border:1px solid #555; font-weight:bold;">Activity</td>
                                        <td style="border:1px solid #555; font-weight:bold; white-space:nowrap;">Start Date</td>
                                        <td style="border:1px solid #555; font-weight:bold; white-space:nowrap;">End Date</td>
                                        <td style="border:1px solid #555; font-weight:bold;">Status</td>
                                    </tr>
                                    @foreach($pendingActivities as $a)
                                        <tr>
                                            <td style="border:1px solid #555;">
                                                <a href="{{ route('activities.edit', $a->activity_id) }}" style="color:#6cb6ff;">{{ $a->activity_title_en ?: $a->activity_title_ar }}</a>
                                                @if($a->venue)<br><span style="color:#b0b0b0; font-size:13px;">{{ $a->venue }}</span>@endif
                                            </td>
                                            <td style="border:1px solid #555; white-space:nowrap;">{{ optional($a->start_date)->format('Y-m-d') }}</td>
                                            <td style="border:1px solid #555; white-space:nowrap;">{{ optional($a->end_date)->format('Y-m-d') }}</td>
                                            <td style="border:1px solid #555; white-space:nowrap; color:{{ $a->is_completed ? '#ff8a80' : '#ffd479' }};">
                                                {{ $a->is_completed ? 'Overdue' : 'Upcoming' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </table>
                            @endif

                            <p style="margin:0 0 16px;">
                                Kindly visit the link below to import the participants:
                                <a href="{{ $importUrl }}" style="color:#6cb6ff;">{{ $importUrl }}</a>
                            </p>

                            <p style="margin:0;">Thank you.</p>
                            <p style="margin:0;">{{ $senderName }}</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
