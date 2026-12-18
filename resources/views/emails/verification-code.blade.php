<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light">
  <title>{{ config('app.name', 'AquaTrack') }} verification code</title>
</head>
<body style="margin:0;padding:0;background:#eef8f6;color:#17343b;font-family:Arial,Helvetica,sans-serif;">
  <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">
    Your one-time code to {{ $action }}. It expires in 10 minutes.
  </div>

  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#eef8f6;padding:36px 14px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:560px;background:#ffffff;border:1px solid #d8eeea;border-radius:20px;overflow:hidden;">
          <tr>
            <td style="padding:25px 30px;background:#dff7f2;border-bottom:1px solid #d1ebe6;">
              <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                <tr>
                  <td align="center" valign="middle" width="42" height="42" style="width:42px;height:42px;border-radius:13px;background:#0d887d;color:#ffffff;font-size:22px;font-weight:bold;">A</td>
                  <td style="padding-left:12px;font-size:20px;line-height:26px;font-weight:700;color:#17343b;">{{ config('app.name', 'AquaTrack') }}</td>
                </tr>
              </table>
              <p style="margin:17px 0 0;font-size:13px;line-height:20px;color:#527078;">Account security</p>
            </td>
          </tr>
          <tr>
            <td style="padding:30px;">
              <h1 style="margin:0 0 10px;font-size:24px;line-height:31px;color:#17343b;">Verify your email</h1>
              <p style="margin:0 0 22px;font-size:15px;line-height:24px;color:#526a72;">Use this one-time code to {{ $action }}.</p>

              <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 20px;background:#f1faf8;border:1px solid #d8eeea;border-radius:14px;">
                <tr>
                  <td align="center" style="padding:21px 12px 23px;">
                    <p style="margin:0 0 8px;font-size:12px;line-height:18px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:#527078;">Your verification code</p>
                    <p style="margin:0;font-size:34px;line-height:42px;font-weight:700;letter-spacing:9px;color:#08796f;font-family:Arial,Helvetica,sans-serif;">{{ $code }}</p>
                  </td>
                </tr>
              </table>

              <p style="margin:0 0 12px;font-size:14px;line-height:22px;color:#526a72;">This code expires in <strong style="color:#17343b;">10 minutes</strong>. Enter it only on the AquaTrack page where you requested it.</p>
              <p style="margin:0 0 22px;font-size:14px;line-height:22px;color:#526a72;">If you did not request this code, you can safely ignore this email. Do not share your code with anyone.</p>
              <div style="height:1px;background:#e4eeec;"></div>
              <p style="margin:17px 0 0;font-size:12px;line-height:19px;color:#71868b;">This is an automatic account-security email from {{ config('app.name', 'AquaTrack') }}.</p>
            </td>
          </tr>
        </table>
        <p style="margin:16px 0 0;font-size:11px;line-height:18px;color:#71868b;">Please do not reply to this email.</p>
      </td>
    </tr>
  </table>
</body>
</html>
