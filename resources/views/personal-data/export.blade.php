{{-- Die Datei wird offline geöffnet und soll nichts nachladen. Die CSP sperrt es zusätzlich, falls doch etwas hineingerät. --}}
{{-- Über den Hash lässt die CSP nur diesen Style-Block zu, eingeschleuste Styles nicht. --}}
@php
    $css = <<<'CSS'
        body { font-family: system-ui, sans-serif; line-height: 1.5; color: #1f2937; max-width: 60rem; margin: 2rem auto; padding: 0 1rem; }
        h2 { margin-top: 2.5rem; border-bottom: 1px solid #d1d5db; }
        dt { font-weight: 600; }
        dd { margin: 0 0 0.75rem; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 1.5rem; }
        th, td { border: 1px solid #d1d5db; padding: 0.25rem 0.5rem; text-align: left; vertical-align: top; }
        th { width: 35%; font-weight: 600; background: #f3f4f6; }
        td { overflow-wrap: anywhere; }
        CSS;
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="Content-Security-Policy" content="default-src 'none'; style-src 'sha256-{{ base64_encode(hash('sha256', $css, true)) }}'">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('app.personal_data_export_title') }}</title>
    <style>{!! $css !!}</style>
</head>
<body>
    <header>
        <h1>{{ __('app.personal_data_export_title') }}</h1>
        <p>{{ __('app.personal_data_export_intro', ['created_at' => $created_at, 'json' => \App\Services\PersonalData\PersonalDataExporter::JSON_FILE]) }}</p>
        @if ($profile_photo !== null)
            <p>{{ __('app.personal_data_export_photo', ['file' => $profile_photo]) }}</p>
        @endif
        <p>{{ __('app.personal_data_export_timestamps') }}</p>
        <p>{{ __('app.personal_data_export_secrets') }}</p>

        <h2>{{ __('app.personal_data_export_rights_title') }}</h2>
        <p>{{ __('app.personal_data_export_recipients') }}</p>
        <p>{{ __('app.personal_data_export_rights') }}</p>
        <p>{{ __('app.personal_data_export_complaint') }}</p>
        <p>{{ __('app.personal_data_export_automated_decision') }}</p>
    </header>

    @foreach ($sections as $key => $section)
        <section id="{{ $key }}">
            <h2>{{ $section['title'] }}</h2>
            <dl>
                <dt>{{ __('app.personal_data_export_purpose') }}</dt>
                <dd>{{ $section['purpose'] }}</dd>
                <dt>{{ __('app.personal_data_export_origin') }}</dt>
                <dd>{{ $section['origin'] }}</dd>
                <dt>{{ __('app.personal_data_export_retention') }}</dt>
                <dd>{{ $section['retention'] }}</dd>
            </dl>

            @if (! $section['listable'])
                <p>{{ __('app.personal_data_export_not_listable') }}</p>
            @elseif ($section['rows'] === [])
                <p>{{ __('app.personal_data_export_empty') }}</p>
            @else
                @foreach ($section['rows'] as $row)
                    <table>
                        <tbody>
                            @foreach ($row as $field => $value)
                                <tr>
                                    <th scope="row">{{ $section['fields'][$field] }}</th>
                                    <td>{{ is_bool($value) ? ($value ? __('app.personal_data_export_yes') : __('app.personal_data_export_no')) : ($value ?? '–') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endforeach
            @endif
        </section>
    @endforeach
</body>
</html>
