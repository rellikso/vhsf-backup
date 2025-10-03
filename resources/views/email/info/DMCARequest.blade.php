@extends('layouts.email')

{{--
<p>You've received a new DMCA request.</p>
<p>
    @foreach($data as $key => $value)
        @if($key !== 'id' && $value)
            {{ ucfirst(str_replace('_', ' ', $key)) }}: {!! $value !!}<br />
        @endif
    @endforeach
</p>
<p>You can process it by <a href="{{ env('APP_URL') }}{{ DIRECTORY_SEPARATOR }}admin{{ DIRECTORY_SEPARATOR }}dmca-requests{{ DIRECTORY_SEPARATOR }}{{ $data['id'] }}{{ DIRECTORY_SEPARATOR }}edit">this link</a>.</p>
--}}

@section('email-content')
    <tr>
        <td style="padding-bottom: 16px;">
            <h2 style="margin: 0; font-size: 20px; font-weight: 400; line-height: 24px;">You've received a new DMCA request</h2>
        </td>
    </tr>
    <tr>
        <td style="padding-bottom: 32px;">
            <p style="margin: 0; font-size: 14px; font-weight: 400; line-height: 20px; color: #C4BFD0;">
                @foreach($data as $key => $value)
                    @if($key !== 'id' && $value)
                        {{ ucfirst(str_replace('_', ' ', $key)) }}: {!! $value !!}<br />
                    @endif
                @endforeach
            </p>
        </td>
    </tr>
    <tr>
        <td bgcolor="#181922" style="padding: 12px 16px; background: linear-gradient(90deg, #5ef2e333 0%, #ff90e033 100%); border-radius: 8px;">
            <!--[if gte mso 1]>
            <v:rect xmlns:v="urn:schemas-microsoft-com:vml" fill="true" stroke="false" style="mso-width-percent:1000" fillcolor="#5ef2e333">
            <v:fill type="gradient" color2="#ff90e033"/>
            <v:textbox style="mso-fit-shape-to-text:true" inset="0,0,0,0">
            <center>
            <![endif]-->

            <p style="margin: 0; font-size: 14px; font-weight: 400; line-height: 20px;">
                You can process it by <a style="color: #5EF2E3; font-size: 14px; font-weight: 400; line-height: 20px; text-decoration: underline;" href="{{ env('APP_URL') }}{{ DIRECTORY_SEPARATOR }}admin{{ DIRECTORY_SEPARATOR }}dmca-requests{{ DIRECTORY_SEPARATOR }}{{ $data['id'] }}{{ DIRECTORY_SEPARATOR }}edit">This link</a>.
            </p>

            <!--[if gte mso 9]>
            </center>
            </v:textbox>
            </v:rect>
            <![endif]-->
        </td>
    </tr>
@endsection