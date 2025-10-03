@extends('layouts.email')

@section('email-content')
    <tr>
      <td style="padding-bottom: 16px;">
        <h2 style="margin: 0; font-size: 20px; font-weight: 400; line-height: 24px;">Reset password</h2>
      </td>
    </tr>
    <tr>
      <td style="padding-bottom: 32px;">
        <p style="margin: 0; font-size: 14px; font-weight: 400; line-height: 20px; color: #C4BFD0;">
          {{ Lang::get('You are receiving this email because we received a password reset request for your account.') }}
        </p>
      </td>
    </tr>
    <tr>
      <td style="padding-bottom: 32px;">
        <table border="0" cellspacing="0" cellpadding="0" role="presentation" style="width: 100%; max-width: 544px;">
          <tr>
            <td style="width: 100%; text-align: center; background-color: #5EF2E3; border-radius: 8px;">
              <a style="width: 100%; padding: 12px 0; display: inline-block; background-color: #5EF2E3; box-shadow: 0px 4px 24px 0px rgba(94, 242, 227, 0.10), 0px 4px 8px 0px rgba(0, 0, 0, 0.10); color: #080A1C; font-size: 16px; font-weight: 600; line-height: 24px; text-decoration: none; border-radius: 8px;"
                href="{{ $url }}" target="_blank">
                {{ Lang::get('Reset Password') }}
              </a>
            </td>
          </tr>
        </table>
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

        <table border="0" cellspacing="0" cellpadding="0" role="presentation" style="width: 100%; max-width: 544px;">
          <tr>
            <td>
              <p style="margin: 0; font-size: 14px; font-weight: 400; line-height: 20px;">
                {{ Lang::get('This password reset link will expire in :count minutes.', ['count' => config('auth.passwords.'.config('auth.defaults.passwords').'.expire')]) }}
              </p>
            </td>
          </tr>
          <tr>
            <td>
              <p style="margin: 0; font-size: 14px; font-weight: 400; line-height: 20px;">
                {{ Lang::get('If you did not request a password reset, no further action is required.') }}
              </p>
            </td>
          </tr>
        </table>

        <!--[if gte mso 9]>
        </center>
        </v:textbox>
        </v:rect>
        <![endif]-->
      </td>
    </tr>
@endsection