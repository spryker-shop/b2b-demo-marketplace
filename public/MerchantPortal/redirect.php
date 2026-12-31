<?php

# The file is needed to allow redirects from 3rd party sites to the Merchant Portal. The default session cookie settings is SameSite=Strict and the browser does not allow to read session cookies.
# Using the intermediate page on the Merchant Portal domain, the session cookies are visible and a user can continue with his session.
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'none'");
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');

$url = $_GET['url'] ?? null;

# Only a path on the Merchant Portal itself is a valid target: one leading slash, not followed by a slash or a backslash
# (browsers read "//host" and "/\host" as another host), and without whitespace or control characters.
$isLocalPath = is_string($url) && preg_match('#^/(?![/\\\\])[^\s\x00-\x1F\x7F]*$#', $url) === 1;

if (!$isLocalPath) {
    http_response_code(400);
    exit('Invalid redirect URL');
}

$referrer = $_SERVER['HTTP_REFERER'] ?? '';

if (!is_string($referrer)) {
    $referrer = '';
}

$escapedUrl = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$escapedReferrer = htmlspecialchars($referrer, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<p style="text-align: center">
    The site <?php echo $escapedReferrer; ?> wants to redirect you to <strong><?php echo $escapedUrl; ?></strong>. Would you like to follow the redirect?
</p>
<p style="text-align: center">
    <a href="<?php echo $escapedUrl; ?>">Follow</a>
</p>
