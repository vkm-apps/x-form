<i
    {{
        $attributes->class([
            'xf-flag',
            'xf-flag--square' => $square,
            "xf-flag-{$resolvedIso}" => $resolvedIso !== null,
            'xf-flag--empty' => $resolvedIso === null,
        ])->merge([
            'role' => $countryName ? 'img' : null,
            'aria-label' => $countryName,
            'aria-hidden' => $countryName ? null : 'true',
        ])
    }}
></i>
