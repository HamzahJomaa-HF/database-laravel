{{-- Venue, grouped by parent venue (config/venues.php). Used by create and edit ($activity is null on create).
     The Other / custom venue behaviour is handled by the page script. --}}
@php
    $activity = $activity ?? null;
    $currentVenue = old('venue', $activity?->venue);
    $currentParent = old('parent_venue', $activity?->parent_venue);
    // An existing venue with another spelling stays selectable, so editing never renames it
    $knownParent = \App\Support\Venues::parentOf($currentVenue);
    $isListed = \App\Support\Venues::isListed($currentVenue);
    $isCustomVenue = $currentVenue && !$knownParent;
@endphp

<div class="col-md-12">
    <label for="venue_select" class="form-label fw-semibold">Venue</label>
    <select name="venue_select" id="venue_select" class="form-control form-select @error('venue') is-invalid @enderror">
        <option value="">Select Venue</option>
        @foreach(config('venues.groups') as $parent => $venues)
            <optgroup label="{{ $parent }}">
                @foreach($venues as $venue)
                    <option value="{{ $venue }}" data-parent="{{ $parent }}" {{ $currentVenue === $venue ? 'selected' : '' }}>{{ $venue }}</option>
                @endforeach
                @if($knownParent === $parent && !$isListed)
                    <option value="{{ $currentVenue }}" data-parent="{{ $parent }}" selected>{{ $currentVenue }}</option>
                @endif
            </optgroup>
        @endforeach
        <option value="Other" {{ $isCustomVenue ? 'selected' : '' }}>Other</option>
    </select>
    @error('venue')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    <div class="form-text" id="parentVenueText"></div>
</div>

{{-- Only when "Other" is selected --}}
<div class="col-md-12" id="customVenueContainer" style="display: {{ $isCustomVenue ? 'block' : 'none' }};">
    <div class="row g-3">
        <div class="col-md-6">
            <label for="custom_venue" class="form-label fw-semibold">Custom Venue <span class="text-danger">*</span></label>
            <input type="text" name="custom_venue" id="custom_venue" maxlength="255"
                   class="form-control @error('custom_venue') is-invalid @enderror"
                   value="{{ $isCustomVenue ? $currentVenue : old('custom_venue') }}"
                   placeholder="Enter custom venue name"
                   {{ $isCustomVenue ? '' : 'disabled' }}>
            @error('custom_venue')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label for="parent_venue" class="form-label fw-semibold">Parent Venue <span class="text-danger">*</span></label>
            <select name="parent_venue" id="parent_venue" class="form-control form-select @error('parent_venue') is-invalid @enderror">
                <option value="">Select Parent Venue</option>
                @foreach(\App\Support\Venues::parents() as $parent)
                    <option value="{{ $parent }}" {{ $currentParent === $parent ? 'selected' : '' }}>{{ $parent }}</option>
                @endforeach
            </select>
            @error('parent_venue')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
    </div>
</div>

{{-- Final venue value --}}
<input type="hidden" name="venue" id="venue_hidden" value="{{ $currentVenue }}">

<script>
(function () {
    const venue = document.getElementById('venue_select');
    const parent = document.getElementById('parent_venue');
    const text = document.getElementById('parentVenueText');

    // Listed venues get their parent on the server; only a custom venue needs one chosen
    function refresh() {
        const custom = venue.value === 'Other';
        parent.disabled = !custom;
        parent.required = custom;
        const name = venue.selectedOptions[0]?.dataset.parent;
        text.textContent = name ? 'Parent venue: ' + name : '';
    }

    venue.addEventListener('change', refresh);
    refresh();
})();
</script>
