{{-- Activity schedule: 3 options. Used by create and edit ($activity is null on create). --}}
@php
    $activity = $activity ?? null;
    $time = fn ($value) => $value ? substr($value, 0, 5) : '';
    $scheduleType = old('schedule_type', $activity->schedule_type ?? 'dates');
    $scheduleDays = array_values(old('schedule_days', $activity->schedule_days ?? []) ?: []);
    while (count($scheduleDays) < 2) {
        $scheduleDays[] = [];
    }
    $scheduleErrors = collect($errors->get('schedule_days'))->merge(collect($errors->get('schedule_days.*'))->flatten())->unique();
@endphp

<div class="col-12" id="scheduleFields">
    <label class="form-label fw-semibold d-block">Schedule <span class="text-danger">*</span></label>
    <div class="row g-2 mb-3">
        @foreach([
            'dates'     => ['Standard dates', 'Start and end date, no times'],
            'datetime'  => ['Standard date & time', 'Same start and end time every day'],
            'multi_day' => ['Multi-day activity', 'Day 1, Day 2, Day 3… with the same participants'],
        ] as $value => [$label, $hint])
            <div class="col-md-4">
                <label class="border rounded p-3 d-flex flex-nowrap gap-2 h-100 mb-0" style="cursor: pointer;">
                    <input type="radio" class="form-check-input flex-shrink-0" name="schedule_type" value="{{ $value }}" {{ $scheduleType === $value ? 'checked' : '' }}>
                    <span>
                        <span class="fw-semibold d-block">{{ $label }}</span>
                        <span class="text-muted small">{{ $hint }}</span>
                    </span>
                </label>
            </div>
        @endforeach
    </div>
    @error('schedule_type')<div class="text-danger small mb-2">{{ $message }}</div>@enderror

    {{-- Options 1 and 2: date range --}}
    <div class="row g-3" data-schedule="dates datetime">
        <div class="col-md-6">
            <label for="start_date" class="form-label fw-semibold">Start Date <span class="text-danger">*</span></label>
            <input type="date" name="start_date" id="start_date" required
                   class="form-control @error('start_date') is-invalid @enderror"
                   value="{{ old('start_date', $activity?->start_date?->format('Y-m-d')) }}">
            @error('start_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label for="end_date" class="form-label fw-semibold">End Date</label>
            <input type="date" name="end_date" id="end_date"
                   class="form-control @error('end_date') is-invalid @enderror"
                   value="{{ old('end_date', $activity?->end_date?->format('Y-m-d')) }}">
            @error('end_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
    </div>

    {{-- Option 2: common time --}}
    <div class="row g-3 mt-0" data-schedule="datetime">
        <div class="col-md-6">
            <label for="start_time" class="form-label fw-semibold">Start Time <span class="text-danger">*</span></label>
            <input type="time" name="start_time" id="start_time" required
                   class="form-control @error('start_time') is-invalid @enderror"
                   value="{{ $time(old('start_time', $activity?->start_time)) }}">
            @error('start_time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label for="end_time" class="form-label fw-semibold">End Time <span class="text-danger">*</span></label>
            <input type="time" name="end_time" id="end_time" required
                   class="form-control @error('end_time') is-invalid @enderror"
                   value="{{ $time(old('end_time', $activity?->end_time)) }}">
            @error('end_time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 form-text mt-1">These hours apply to every day from the start date to the end date.</div>
    </div>

    {{-- Option 3: list of days --}}
    <div data-schedule="multi_day">
        <div class="alert alert-info py-2 small">
            <i class="bi bi-people me-1"></i>
            This is one activity: participants are added once and are the same for all days.
            If the days have different participants, create separate activities.
        </div>
        @foreach($scheduleErrors as $message)
            <div class="text-danger small mb-1">{{ $message }}</div>
        @endforeach
        <div id="scheduleDays">
            @foreach($scheduleDays as $i => $day)
                <div class="row g-2 align-items-end mb-3 schedule-day">
                    <div class="col-9 col-md-1 fw-semibold pb-md-2 day-label">Day {{ $i + 1 }}</div>
                    <div class="col-12 col-md-4 order-3 order-md-0">
                        <label class="form-label small mb-1">Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" data-field="date" name="schedule_days[{{ $i }}][date]" value="{{ $day['date'] ?? '' }}" required>
                    </div>
                    <div class="col-6 col-md-3 order-3 order-md-0">
                        <label class="form-label small mb-1">Start time</label>
                        <input type="time" class="form-control" data-field="start_time" name="schedule_days[{{ $i }}][start_time]" value="{{ $time($day['start_time'] ?? '') }}">
                    </div>
                    <div class="col-6 col-md-3 order-3 order-md-0">
                        <label class="form-label small mb-1">End time</label>
                        <input type="time" class="form-control" data-field="end_time" name="schedule_days[{{ $i }}][end_time]" value="{{ $time($day['end_time'] ?? '') }}">
                    </div>
                    <div class="col-3 col-md-1 text-end">
                        <button type="button" class="btn btn-sm btn-outline-danger px-2 remove-day" aria-label="Remove day"><i class="bi bi-trash"></i></button>
                    </div>
                </div>
            @endforeach
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary" id="addScheduleDay"><i class="bi bi-plus-lg me-1"></i>Add day</button>
        <div class="form-text">Times are optional. Days don't have to be consecutive.</div>
    </div>
</div>

<script>
(function () {
    const root = document.getElementById('scheduleFields');
    const list = document.getElementById('scheduleDays');
    const startDate = document.getElementById('start_date');
    const endDate = document.getElementById('end_date');
    const field = (row, name) => row.querySelector('[data-field="' + name + '"]');
    const rows = () => Array.from(list.children);
    const shiftDay = (date, days) => {
        const d = new Date(date + 'T00:00:00Z');
        d.setUTCDate(d.getUTCDate() + days);
        return d.toISOString().slice(0, 10);
    };

    function renumber() {
        rows().forEach((row, i) => {
            row.querySelector('.day-label').textContent = 'Day ' + (i + 1);
            row.querySelectorAll('[data-field]').forEach(input => { input.name = 'schedule_days[' + i + '][' + input.dataset.field + ']'; });
            row.querySelector('.remove-day').disabled = rows().length <= 2;
        });
    }

    // New day: the day after the last one, with the same times
    function addDay() {
        const last = rows()[rows().length - 1];
        const row = last.cloneNode(true);
        const lastDate = field(last, 'date').value;
        field(row, 'date').value = lastDate ? shiftDay(lastDate, 1) : '';
        field(row, 'start_time').value = field(last, 'start_time').value;
        field(row, 'end_time').value = field(last, 'end_time').value;
        list.appendChild(row);
        renumber();
    }

    // Switching to multi-day with a range already chosen: start from that range
    function fillFromRange() {
        if (!startDate.value || rows().some(row => field(row, 'date').value)) return;
        field(rows()[0], 'date').value = startDate.value;
        field(rows()[1], 'date').value = shiftDay(startDate.value, 1);
        while (endDate.value && field(rows()[rows().length - 1], 'date').value < endDate.value && rows().length < 60) addDay();
    }

    // Hidden options are disabled, so they are neither required nor submitted
    function show(type) {
        root.querySelectorAll('[data-schedule]').forEach(panel => {
            const active = panel.dataset.schedule.split(' ').includes(type);
            panel.classList.toggle('d-none', !active);
            panel.querySelectorAll('input').forEach(input => { input.disabled = !active; });
        });
    }

    root.addEventListener('change', e => {
        if (e.target.name !== 'schedule_type') return;
        if (e.target.value === 'multi_day') fillFromRange();
        show(e.target.value);
    });
    list.addEventListener('click', e => {
        const button = e.target.closest('.remove-day');
        if (!button || rows().length <= 2) return;
        button.closest('.schedule-day').remove();
        renumber();
    });
    document.getElementById('addScheduleDay').addEventListener('click', addDay);

    renumber();
    show(root.querySelector('[name="schedule_type"]:checked')?.value || 'dates');
})();
</script>
