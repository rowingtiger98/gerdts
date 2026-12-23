<?php
/**
 * includes/mail.php
 *
 * Every email the site sends goes through send_site_email(), using PHP mail()
 * (Bluehost supports it out of the box). Mail comes from MAIL_FROM, an address
 * on kirbypark.net, so SPF checks pass and it isn't flagged as spam.
 */

/**
 * Sends an HTML email with a plain-text copy (spam filters distrust HTML-only
 * mail). Returns true if mail() accepted the message.
 */
function send_site_email(string $to, string $subject, string $html): bool
{
    if (filter_var(MAIL_FROM, FILTER_VALIDATE_EMAIL) === false) {
        error_log('Gerdts: MAIL_FROM in config.php is not a valid email address');
        return false;
    }

    // Plain-text copy: links written out after their text, paragraphs kept.
    $text = preg_replace_callback('/<a\s[^>]*href="([^"]*)"[^>]*>(.*?)<\/a>/is', function (array $m): string {
        return ($m[2] === $m[1]) ? $m[1] : $m[2] . ': ' . $m[1];
    }, $html);
    $text = preg_replace(['/<br\s*\/?>/i', '/<\/p>/i'], ["\n", "\n\n"], $text);
    $text = trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

    $wrapped = '<html><body style="font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.5;color:#1d2421;">'
             . '<div style="max-width:560px;margin:0 auto;padding:24px;">'
             . '<p style="font-size:20px;font-weight:bold;color:#1f5f4a;margin:0 0 16px;">Gerdts</p>'
             . $html
             . '</div></body></html>';

    $boundary = 'gd-' . bin2hex(random_bytes(12));
    $body = "--$boundary\r\n"
          . "Content-Type: text/plain; charset=utf-8\r\n"
          . "Content-Transfer-Encoding: base64\r\n\r\n"
          . chunk_split(base64_encode($text))
          . "--$boundary\r\n"
          . "Content-Type: text/html; charset=utf-8\r\n"
          . "Content-Transfer-Encoding: base64\r\n\r\n"
          . chunk_split(base64_encode($wrapped))
          . "--$boundary--\r\n";

    $headers = 'MIME-Version: 1.0' . "\r\n"
             . 'Content-Type: multipart/alternative; boundary="' . $boundary . '"' . "\r\n"
             . 'From: ' . mb_encode_mimeheader(MAIL_FROM_NAME, 'UTF-8') . ' <' . MAIL_FROM . '>' . "\r\n";

    return mail($to, mb_encode_mimeheader($subject, 'UTF-8'), $body, $headers, '-f' . MAIL_FROM);
}
