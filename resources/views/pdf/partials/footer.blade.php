<div class="doc-footer">
    @if(!empty($branding['footer']))
        <div>{{ $branding['footer'] }}</div>
    @else
        <div>
            {{ $branding['cabinetName'] }}
            @if(!empty($branding['city'])) • {{ $branding['city'] }} @endif
            @if(!empty($branding['phone'])) • Tél : {{ $branding['phone'] }} @endif
            @if(!empty($branding['iceNumber'])) • ICE : {{ $branding['iceNumber'] }} @endif
            @if(!empty($branding['inpeNumber'])) • INPE : {{ $branding['inpeNumber'] }} @endif
        </div>
    @endif
</div>
