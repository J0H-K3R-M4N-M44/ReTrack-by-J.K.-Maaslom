<?php
/**
 * HTML Email Template Layout
 * Variables available: $heading, $bodyHtml, $ctaUrl, $ctaLabel
 */
use App\Core\Helpers;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?= Helpers::e($heading) ?></title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
  <table width="100%" cellpadding="0" cellspacing="0" style="padding:24px 0;">
    <tr>
      <td align="center">
        <table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:8px;overflow:hidden;border:1px solid #e2e8f0;">
          <tr>
            <td style="background:#0f172a;color:#ffffff;padding:20px 24px;">
              <h2 style="margin:0;font-size:20px;letter-spacing:0.3px;">RepairTrack</h2>
              <div style="font-size:12px;color:#94a3b8;margin-top:4px;">Multi-Branch Device Repair Tracking System</div>
            </td>
          </tr>
          <tr>
            <td style="padding:24px;">
              <h3 style="margin-top:0;color:#0f172a;"><?= Helpers::e($heading) ?></h3>
              <?= $bodyHtml ?>
              <?php if (!empty($ctaUrl) && !empty($ctaLabel)): ?>
                <p style="margin:24px 0;">
                  <a href="<?= Helpers::e($ctaUrl) ?>" style="display:inline-block;padding:12px 22px;background:#0d6efd;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:bold;">
                    <?= Helpers::e($ctaLabel) ?>
                  </a>
                </p>
              <?php endif; ?>
            </td>
          </tr>
          <tr>
            <td style="background:#f8fafc;padding:16px 24px;font-size:12px;color:#64748b;border-top:1px solid #e2e8f0;">
              This is an automated message from RepairTrack. Please do not reply directly to this email.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
