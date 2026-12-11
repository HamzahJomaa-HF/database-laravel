<!DOCTYPE html>
<html>
<body style="font-family: Arial, sans-serif; font-size: 14px; color: #000;">
    <p>Dear Team,</p>

    <p>A new activity has been submitted.</p>

    <p>
        <strong>Title:</strong> {{ $title }}<br>
        <strong>Submitted by:</strong> {{ $submittedBy }}
    </p>

    <p><strong>Submitted Details:</strong></p>

    <table cellpadding="8" cellspacing="0" border="1" style="border-collapse: collapse; width: 100%; max-width: 600px;">
        <thead>
            <tr>
                <th align="left">Field</th>
                <th align="left">Value</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Activity Type</td>
                <td>{{ $activity->activity_type }}</td>
            </tr>
            <tr>
                <td>Content Network</td>
                <td>{{ $activity->content_network }}</td>
            </tr>
            <tr>
                <td>Start Date</td>
                <td>{{ optional($activity->start_date)->format('Y-m-d') }}</td>
            </tr>
            <tr>
                <td>End Date</td>
                <td>{{ optional($activity->end_date)->format('Y-m-d') }}</td>
            </tr>
            <tr>
                <td>Venue</td>
                <td>{{ $activity->venue }}</td>
            </tr>
            <tr>
                <td>Maximum Capacity</td>
                <td>{{ $activity->maximum_capacity }}</td>
            </tr>
        </tbody>
    </table>

    <p>Kindly visit the link below to assign it to the action plan: <a href="{{ $editUrl }}">{{ $editUrl }}</a></p>

    <p>Thank you.</p>
</body>
</html>
