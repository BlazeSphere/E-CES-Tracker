@php
    $blank = '—';
    $date = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('F j, Y') : $blank;
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Project Report - {{ $project->project_name }}</title>
    <style>
        @page { margin: 2cm 2cm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #222; line-height: 1.45; }
        h2 { font-size: 12px; text-transform: uppercase; letter-spacing: 1px; color: #1b8c00; border-bottom: 1px solid #1b8c00; padding-bottom: 3px; margin: 22px 0 8px; }
        table { width: 100%; border-collapse: collapse; }
        .profile td { padding: 5px 6px; border-bottom: 1px solid #e5e5e5; vertical-align: top; }
        .profile td.label { width: 32%; font-weight: bold; color: #555; }
        .stats td { width: 25%; text-align: center; border: 1px solid #ddd; padding: 8px 4px; }
        .stats .value { font-size: 16px; font-weight: bold; }
        .stats .label { font-size: 9px; text-transform: uppercase; color: #666; }
        .list th { text-align: left; background: #f0f3f5; padding: 6px; font-size: 10px; border-bottom: 1px solid #ccc; }
        .list td { padding: 6px; border-bottom: 1px solid #eee; }
        .muted { color: #777; font-style: italic; }
        .remarks .line { border-bottom: 1px solid #999; height: 22px; }
    </style>
</head>
<body>
    @include('projects.report._header')

    <h2>Project Profile</h2>
    <table class="profile">
        <tr><td class="label">Project Name</td><td>{{ $project->project_name }}</td></tr>
        <tr><td class="label">Project No.</td><td>CES-Project #{{ str_pad($project->id, 3, '0', STR_PAD_LEFT) }}</td></tr>
        <tr><td class="label">Category</td><td>{{ $project->category ?: $blank }}</td></tr>
        <tr><td class="label">School / Department</td><td>{{ $school ? $school->name.' ('.$school->code.')' : ($project->department ?: $blank) }}</td></tr>
        <tr><td class="label">Adopted Community</td><td>{{ $project->adoptedCommunity?->name ?? $blank }}</td></tr>
        <tr><td class="label">Person In-Charge</td><td>{{ $project->user?->name ?? $blank }}</td></tr>
        <tr><td class="label">Status</td><td>{{ $project->status ?: $blank }}</td></tr>
        <tr><td class="label">Start Date</td><td>{{ $date($project->start_date) }}</td></tr>
        <tr><td class="label">End Date</td><td>{{ $date($project->end_date) }}</td></tr>
        <tr><td class="label">Budget</td><td>{{ $project->budget !== null ? 'Php '.number_format($project->budget, 2) : $blank }}</td></tr>
    </table>

    <h2>Description</h2>
    @if (filled($project->description))
        <p>{!! nl2br(e($project->description)) !!}</p>
    @else
        <p class="muted">No description provided.</p>
    @endif

    <h2>Outcomes</h2>
    <table class="stats">
        <tr>
            <td><div class="value">{{ $project->volunteers_count ?? $blank }}</div><div class="label">Volunteers</div></td>
            <td><div class="value">{{ $project->beneficiaries_count ?? $blank }}</div><div class="label">Beneficiaries</div></td>
            <td><div class="value">{{ $project->completion_percentage !== null ? $project->completion_percentage.'%' : $blank }}</div><div class="label">Completion</div></td>
            <td><div class="value">{{ $project->impact_score ?? $blank }}</div><div class="label">Impact Score</div></td>
        </tr>
    </table>

    <h2>Surveys</h2>
    @if ($project->surveys->isEmpty())
        <p class="muted">No surveys attached.</p>
    @else
        <table class="list">
            <thead><tr><th>Title</th><th style="width: 18%">Status</th><th style="width: 18%">Questions</th></tr></thead>
            <tbody>
                @foreach ($project->surveys as $survey)
                    <tr>
                        <td>{{ $survey->title }}</td>
                        <td>{{ ucfirst($survey->status) }}</td>
                        <td>{{ $survey->questions_count }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>Remarks</h2>
    <div class="remarks">
        @for ($i = 0; $i < 5; $i++)
            <div class="line"></div>
        @endfor
    </div>

    @include('projects.report._footer')
</body>
</html>
