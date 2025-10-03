@php
  $localStorageURL = env('LOCAL_STORAGE_URL', env('APP_URL') . '/storage');
  $assetsURL = env('ASSETS_URL', env('APP_URL') . '/assets');
  $assetsURL = env('ASSETS_URL', env('APP_URL') . '/assets');
  $assetsURL = env('ASSETS_URL', env('APP_URL') . '/assets');
@endphp

<!DOCTYPE html
  PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml"
  xmlns:o="urn:schemas-microsoft-com:office:office" lang="ru">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>{{ env('APP_NAME') }} email</title>
  <style type="text/css">
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap');

    table {
      border-spacing: 0;
      mso-cellspacing: 0;
      mso-padding-alt: 0;
    }

    td {
      padding: 0;
    }

    .xh-flag {
      background-image: url('{{ $assetsURL }}/images/flags_2.png');
    }

    input[type='checkbox']:checked {
      background: url('{{ $assetsURL }}/images/fullcheck.svg');
    }

    input[type='radio']:checked {
      background: url('{{ $assetsURL }}/images/fullradio.svg');
    }

    .author-page {
      &__top {
        background: url('{{ $assetsURL }}/images/horizontaldummy.jpg') top center/cover no-repeat;

        @media (max-width: 1350px) {
          background: url('{{ $assetsURL }}/images/horizontaldummy.jpg') center center/cover no-repeat;
        }
      }
    }

    .choices {
      &[data-type*='select-one']::after {
        content: url('{{ $assetsURL }}/images/arrow-down.svg');
      }
    }

    .video-js .vjs-play-control .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/play-small.svg');
    }

    .video-js .vjs-big-play-button .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/play.svg');
    }

    .video-js .vjs-play-control.vjs-playing .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/pause-small.svg');
    }

    .video-js .vjs-mute-control.vjs-vol-0 .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/volume-mute.svg');
    }

    .video-js .vjs-mute-control.vjs-vol-1 .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/volume-low.svg');
    }

    .video-js .vjs-mute-control.vjs-vol-2 .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/volume-medium.svg');
    }

    .video-js .vjs-mute-control .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/volume-high.svg');
    }

    .video-js .vjs-fullscreen-control .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/zoom-out.svg');
    }

    .video-js.vjs-fullscreen .vjs-fullscreen-control .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/zoom-in.svg');
    }

    .vjs-quality-selector .vjs-icon-placeholder::before {
      content: url('{{ $assetsURL }}/images/player/settings.svg');
    }

    .video-js .vjs-play-control.vjs-ended .vjs-icon-placeholder:before {
      content: url('{{ $assetsURL }}/images/player/replay.svg');
    }

    .video-js .vjs-touch-overlay .vjs-play-control.vjs-paused .vjs-icon-placeholder:before {
      background-image: url('{{ $assetsURL }}/images/player/play.svg');
    }

    .video-js .vjs-touch-overlay .vjs-play-control .vjs-icon-placeholder:before {
      background-image: url('{{ $assetsURL }}/images/player/pause.svg');
    }

    .paginate_button.previous a::before {
      content: url('{{ $assetsURL }}/images/slide-arrow.svg');
    }

    .paginate_button.next a::after {
      content: url('{{ $assetsURL }}/images/slide-arrow.svg');
    }
  </style>

  <!--[if (gte mso 9)|(IE)]>
    <style type="text/css">
      table {border-collapse: collapse !important;}
    </style>
  <![endif]-->

  <!--[if (gte mso 9)|(IE)]>
  <xml>
    <o:OfficeDocumentSettings>
      <o:AllowPNG/>
      <o:PixelsPerInch>96</o:PixelsPerInch>
  </o:OfficeDocumentSettings>
  </xml>
  <![endif]-->
</head>

<body style="Margin:0;padding:0;min-width:100%;background-color:#0C0D16;">

  <!--[if (gte mso 9)|(IE)]>
      <style type="text/css">
         body {background-color: #0C0D16!important;}
         body, table, td, p, a {font-family: sans-serif, Arial, Helvetica!important;}
      </style>
   <![endif]-->

  <center style="width: 100%;table-layout:fixed;background-color: #0C0D16;padding-top: 64px;padding-bottom: 64px;">
    <div style="max-width: 544px; padding: 0 5px;">

      <!-- Preheader -->
      <div
        style="font-size: 0px;color: #fafdfe;line-height: 1px;mso-line-height-rule:exactly;display: none;max-width: 0px;max-height: 0px;opacity: 0;overflow: hidden;mso-hide:all;">
        Start description
      </div>
      <!-- End Preheader -->

      <!--[if (gte mso 9)|(IE)]>
        <table width="544" align="center" border="0" cellspacing="0" cellpadding="0" role="presentation"
          style="color:#ffffff;">
        <tr>
        <td>
      <![endif]-->

      <table align="center" border="0" cellspacing="0" cellpadding="0" role="presentation"
        style="color:#ffffff;font-family: 'Inter',sans-serif, Arial, Helvetica;Margin:0;padding:0;width: 100%;max-width: 544px;">
        <tr>
          <td style="padding: 12px 0 28px;">
            <table border="0" cellspacing="0" cellpadding="0" role="presentation" style="width: 100%; table-layout: fixed;">
              <tr>
                <td align="left">
                  <a href="#" target="_blank">
                    <img src="{{ staticAsset('/images/email/email-logo.png') }}" loading="lazy" alt="{{ env('APP_NAME') }} Logo" border="0" width="124">
                  </a>
                </td>
                <td align="right">
                  <a style="color: #C4BFD0; font-size: 12px; line-height: 18px; text-decoration: underline;" href="#" target="_blank">View online</a>
                </td>
              </tr>
            </table>
          </td>
        </tr>

        <tr>
          <td>
            <table border="0" cellspacing="0" cellpadding="0" role="presentation" style="width: 100%; max-width: 544px;">
              <tr>
                <td style="padding-bottom: 16px">
                  <a href="#" target="_blank">
                    <img src="{{ staticAsset('/images/email/email-catalog.png') }}" loading="lazy" alt="{{ env('APP_NAME') }} Catalog" border="0" width="544" style="width: 100%; max-width: 544px;">
                  </a>
                </td>
              </tr>
            </table>
          </td>
        </tr>

        <!-- <tr>
          <td style="padding-bottom: 16px">
            <table border="0" cellspacing="0" cellpadding="0" role="presentation" style="width: 100%; max-width: 544px;">
              <tr>
                <td>
                  <img src="{{ staticAsset('/images/email/email-top.png') }}" loading="lazy" alt="{{ env('APP_NAME') }} Top" border="0" width="544" style="width: 100%; max-width: 544px;">
                </td>
              </tr>
            </table>
          </td>
        </tr> -->

        <tr>
          <td bgcolor="#181922" style="padding: 32px; background: radial-gradient(100.00% 100.00% at 100.00% -0.00%, #d946b033 0%, rgba(217, 70, 176, 0.00) 100%), radial-gradient(100.00% 100% at 0% 0%, #5ef2e333 0%, rgba(94, 242, 227, 0.00) 100%), #181922; border-radius: 8px;">
            <table border="0" cellspacing="0" cellpadding="0" role="presentation" style="width: 100%; max-width: 544px;">
              <tr>
                <td style="padding-bottom: 8px;">
                  <h1 style="margin: 0; font-size: 24px; font-weight: 400; line-height: 28px;">Get exclusive access to {{ env('APP_NAME') }}</h1>
                </td>
              </tr>
              <tr>
                <td>
                  <p style="margin: 0; font-size: 16px; font-weight: 400; line-height: 24px;">Faucibus viverra nisi consequat quis.</p>
                </td>
              </tr>
            </table>
          </td>
        </tr>

        <tr>
          <td>
            <div style="height: 16px;"></div>
          </td>
        </tr>

        <!-- Main section first -->
        <tr>
          <td bgcolor="#181922" style="padding: 32px; border-radius: 8px;">
            <table border="0" cellspacing="0" cellpadding="0" role="presentation" style="width: 100%; max-width: 544px;">
              @yield('email-content')
              <tr>
                <td style="padding-top: 32px;">
                  <img src="{{ staticAsset('/images/email/email-big-img.png') }}" loading="lazy" alt="Big Image" border="0" width="480" style="width: 100%; max-width: 480px;">
                </td>
              </tr>
            </table>
          </td>
        </tr>
        <!-- End main section first -->

        <tr>
          <td>
            <div style="height: 16px;"></div>
          </td>
        </tr>

        <!-- Main section second -->
        <tr>
          <td bgcolor="#181922" style="padding: 32px; border-radius: 8px;">
            <table border="0" cellspacing="0" cellpadding="0" role="presentation" style="width: 100%; max-width: 544px;">
              <tr>
                <td style="padding-bottom: 16px;">
                  <h2 style="margin: 0; font-size: 20px; font-weight: 400; line-height: 24px;">Report abusive or illegal content</h2>
                </td>
              </tr>
              <tr>
                <td>
                  <p style="margin: 0; font-size: 14px; font-weight: 400; line-height: 20px; color: #C4BFD0;">{{ env('APP_NAME') }} takes all content removal requests seriously and our dedicated support team works around the clock to quickly process and remove content that violates our <a style="color: #5EF2E3; font-size: 14px; font-weight: 400; line-height: 20px; text-decoration: none;" href="#" target="_blank">Terms of Service</a>.</p>
                </td>
              </tr>
              <tr>
                <td style="padding-bottom: 16px;">
                  <p style="margin: 0; font-size: 14px; font-weight: 400; line-height: 20px; color: #C4BFD0;">Your report is completely confidential. When you report content, the user who posted the content will not see your name or any information about you.</p>
                </td>
              </tr>
              <tr>
                <td>
                  <p style="margin: 0; font-size: 14px; font-weight: 400; line-height: 20px; color: #C4BFD0;">Please complete the form below should you be the victim of, or come across content that you have personal knowledge of
                  as constituting:</p>
                </td>
              </tr>
              <tr>
                <td style="padding-bottom: 16px;">
                  <table border="0" cellspacing="0" cellpadding="0" role="presentation" style="width: 100%; max-width: 544px; color: #C4BFD0; font-size: 14px; font-weight: 400; line-height: 20px;">
                    <tr>
                      <td valign="top" style="width: 20px; text-align: center; vertical-align: top;">&bull;</td>
                      <td>
                        Non-consensual production and/or distribution of your image (including but not limited to such things as: revenge porn,
                        blackmail, exploitation);
                      </td>
                    </tr>
                    <tr>
                      <td valign="top" style="width: 20px; text-align: center; vertical-align: top;">&bull;</td>
                      <td>
                        Content that reveals personally identifiable information (including but not limited to such things as: name, address, phone number, IP address);
                      </td>
                    </tr>
                    <tr>
                      <td valign="top" style="width: 20px; text-align: center; vertical-align: top;">&bull;</td>
                      <td>
                        Content that violates our <a style="color: #5EF2E3; font-size: 14px; font-weight: 400; line-height: 20px; text-decoration: none;" href="#" target="_blank">Child Sexual Abuse Material Policy</a> “CSAM”;
                      </td>
                    </tr>
                    <tr>
                      <td style="width: 20px;"></td>
                      <td>OR</td>
                    </tr>
                    <tr>
                      <td valign="top" style="width: 20px; text-align: center; vertical-align: top;">&bull;</td>
                      <td>
                        Otherwise abusive and/or illegal content
                      </td>
                    </tr>
                  </table>
                </td>
              </tr>
              <tr>
                <td style="padding-bottom: 16px;">
                  <p style="margin: 0; font-size: 14px; font-weight: 400; line-height: 20px; color: #C4BFD0;">
                    You may not like everything you see on Midnight. For content that you think is inappropriate or think may violate our
                    <a style="color: #5EF2E3; font-size: 14px; font-weight: 400; line-height: 20px; text-decoration: none;" href="#" target="_blank">Terms of Service</a>, we invite our Midnight community to use our <a style="color: #5EF2E3; font-size: 14px; font-weight: 400; line-height: 20px; text-decoration: none;" href="#" target="_blank">Flagging feature</a>.
                  </p>
                </td>
              </tr>
              <tr>
                <td style="padding-bottom: 16px;">
                  <table border="0" cellspacing="0" cellpadding="0" role="presentation" style="width: 100%; max-width: 544px;">
                    <tr>
                      <td style="width: 100%; text-align: center; background-color: #5EF2E3; border-radius: 8px;">
                        <a style="width: 100%; padding: 12px 0; display: inline-block; background-color: #5EF2E3; box-shadow: 0px 4px 24px 0px rgba(94, 242, 227, 0.10), 0px 4px 8px 0px rgba(0, 0, 0, 0.10); color: #080A1C; font-size: 16px; font-weight: 600; line-height: 24px; text-decoration: none; border-radius: 8px;"
                          href="#" target="_blank">Label</a>
                      </td>
                    </tr>
                  </table>
                </td>
              </tr>
              <tr>
                <td>
                  <table border="0" cellspacing="0" cellpadding="0" role="presentation" style="width: 100%; max-width: 544px;">
                    <tr>
                      <td style="width: 100%; text-align: center; background-color: #262836; border-radius: 8px;">
                        <a style="width: 100%; padding: 12px 0; display: inline-block; background-color: #262836; color: #ffffff; font-size: 16px; font-weight: 600; line-height: 24px; text-decoration: none; border-radius: 8px;"
                          href="#" target="_blank">Label</a>
                      </td>
                    </tr>
                  </table>
                </td>
              </tr>
            </table>
          </td>
        </tr>
        <!-- End main section second -->

        <!-- Footer -->
        <tr>
          <td style="padding: 48px 0 0;">
            <table border="0" cellspacing="0" cellpadding="0" role="presentation" style="width: 100%; max-width: 544px;">
              <tr>
                <td align="right">
                  <a href="#" target="_blank">
                    <img src="{{ staticAsset('/images/email/email-icon-reddit.png') }}" loading="lazy" alt="Reddit Icon" border="0" width="32">
                  </a>
                </td>
                <td align="center" width="64">
                  <a href="#" target="_blank"><img src="{{ staticAsset('/images/email/email-icon-twitter.png') }}" loading="lazy" alt="Twitter Icon" border="0" width="32"></a>
                </td>
                <td>
                  <a href="#" target="_blank"><img src="{{ staticAsset('/images/email/email-icon-instagram.png') }}" loading="lazy" alt="Instagram Icon" border="0" width="32"></a>
                </td>
              </tr>
            </table>
          </td>
        </tr>

        <tr>
          <td style="padding: 24px 0 32px;">
            <table border="0" cellspacing="0" cellpadding="0" role="presentation" style="width: 100%; max-width: 544px;">
              <tr>
                <td style="text-align: center;">
                  <p style="margin: 0; font-size: 14px; font-weight: 400; line-height: 20px; color: #85868A;">
                    © <a style="font-size: 14px; font-weight: 400; line-height: 20px; color: #85868A; text-decoration: none;" href="#">{{ env('APP_NAME') }}.com</a>, {{ date('Y') }}
                  </p>
                </td>
              </tr>
              <tr>
                <td style="text-align: center;">
                  <p style="margin: 0; font-size: 14px; font-weight: 400; line-height: 20px; color: #85868A;">
                    22 W 21st Fl 2 New York, NY 100010-6949 USA
                  </p>
                </td>
              </tr>
            </table>
          </td>
        </tr>

        <tr>
          <td>
            <div style="height: 1px; background-color: #35363e;"></div>
          </td>
        </tr>

        <tr>
          <td style="padding: 32px 48px;">
            <table border="0" cellspacing="0" cellpadding="0" role="presentation" style="width: 100%; max-width: 544px;">
              <tr>
                <td>
                  <p style="margin: 0; font-size: 12px; font-weight: 400; line-height: 18px; color: #85868A;">
                    You received this e-mail because you are currently opted in to receive them.
                  </p>
                </td>
              </tr>
              <tr>
                <td>
                  <p style="margin: 0; font-size: 12px; font-weight: 400; line-height: 18px; color: #85868A;">
                    If you no longer wish to receive these emails, please <a style=" font-size: 12px; font-weight: 400; line-height: 18px; color: #85868A; text-decoration: underline;" href="#" target="_blank">unsubscribe here</a>
                  </p>
                </td>
              </tr>
            </table>
          </td>
        </tr>
        <!-- End footer -->
      </table>

      <!--[if (gte mso 9)|(IE)]>
        </td>
        </tr>
        </table>
      <![endif]-->

    </div>
  </center>

</body>

</html>