<div class="hp-hk-property-list">
    @foreach($getState() as $key => $value)
        <div class="hp-hk-property-row">
            <span class="hp-hk-property-key">{{ $key }}</span>

            @if(is_array($value))
                <span class="hp-hk-property-values">
                    @foreach ($value as $nestedKey => $nestedValue)
                        <span>
                            <b>{{ $nestedKey }}</b>
                            {{ is_array($nestedValue) ? json_encode($nestedValue, JSON_UNESCAPED_UNICODE) : $nestedValue }}
                        </span>
                    @endforeach
                </span>
            @else
                <span class="hp-hk-property-value">{{ $value }}</span>
            @endif
        </div>
    @endforeach
</div>
