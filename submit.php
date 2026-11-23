<?php
$config  = require __DIR__ . '/../email-config.php';
$token   = $config['postmark_token'] ?? '';

/**
 * Returns true if the submission matches any rule in blocked.json.
 * A set matches when "any" (default) of its conditions hit, or "all" of them.
 * All matching is case-insensitive substring ("contains").
 */
function isSubmissionBlocked(array $fields, string $rulesPath): bool {
    if (!is_file($rulesPath)) {
        return false;
    }
    $rules = json_decode((string)file_get_contents($rulesPath), true);
    if (!is_array($rules) || empty($rules['blockSets'])) {
        return false;
    }

    foreach ($rules['blockSets'] as $set) {
        $conditions = $set['conditions'] ?? [];
        if (!is_array($conditions) || !$conditions) {
            continue;
        }
        $matchAll = (($set['match'] ?? 'any') === 'all');
        $allHit = true;
        $anyHit = false;
        foreach ($conditions as $cond) {
            $field  = strtolower((string)($cond['field'] ?? ''));
            $needle = strtolower((string)($cond['contains'] ?? ''));
            $hay    = strtolower((string)($fields[$field] ?? ''));
            $hit    = ($needle !== '' && strpos($hay, $needle) !== false);
            $anyHit = $anyHit || $hit;
            $allHit = $allHit && $hit;
        }
        if ($matchAll ? $allHit : $anyHit) {
            return true;
        }
    }
    return false;
}

// Sanitize & validate fields
$name = isset($_POST['name']) ? strip_tags(trim($_POST['name'])) : '';
$email = isset($_POST['email']) ? filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL) : '';
$topic = isset($_POST['topic']) ? strip_tags(trim($_POST['topic'])) : '';
$timeframe = isset($_POST['timeframe']) ? strip_tags(trim($_POST['timeframe'])) : '';
$message = isset($_POST['message']) ? strip_tags(trim($_POST['message'])) : '';

// Check required fields
if (!$name || !$email || !$topic || !$timeframe || !$message) {
  http_response_code(400);
  echo "Please complete all fields.";
  exit;
}

// Block list – never send submissions that match a rule in blocked.json
if (isSubmissionBlocked(
      ['name' => $name, 'email' => $email, 'topic' => $topic, 'timeframe' => $timeframe, 'message' => $message],
      __DIR__ . '/blocked.json'
    )) {
  // Notify (quietly) so Gmail can filter these out of the inbox.
  $blockBody  = "RSD block list triggered\n\n";
  $blockBody .= "A contact form submission was blocked.\n\n";
  $blockBody .= "Name: $name\n";
  $blockBody .= "Email: $email\n";
  $blockBody .= "What they need: $topic\n";
  $blockBody .= "Timeframe: $timeframe\n";
  $blockBody .= "Message:\n$message\n";

  $ch = curl_init('https://api.postmarkapp.com/email');
  curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_POST           => true,
      CURLOPT_HTTPHEADER     => [
          'Accept: application/json',
          'Content-Type: application/json',
          'X-Postmark-Server-Token: ' . $token,
      ],
      CURLOPT_POSTFIELDS => json_encode([
          'From'     => 'Rocket Science Designs <hello@rocketsciencedesigns.com>',
          'To'       => 'hello@rocketsciencedesigns.com',
          'Subject'  => "submission blocked: $email",
          'TextBody' => $blockBody,
      ]),
  ]);
  curl_exec($ch);
  curl_close($ch);

  http_response_code(403);
  echo "You've been block from using this form";
  exit;
}

// Unique subject per submission so Gmail doesn't thread/merge close submissions
$subject = "New Project Inquiry from $name (" . date('M j, g:ia') . ")";

// Build email body
$body = "You received a new message from your website contact form:\n\n";
$body .= "Name: $name\n";
$body .= "Email: $email\n";
$body .= "What they need: $topic\n";
$body .= "Timeframe: $timeframe\n";
$body .= "Message:\n$message\n";

$ch = curl_init('https://api.postmarkapp.com/email');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_HTTPHEADER     => [
        'Accept: application/json',
        'Content-Type: application/json',
        'X-Postmark-Server-Token: ' . $token,
    ],
    CURLOPT_POSTFIELDS => json_encode([
        'From'     => 'Rocket Science Designs <hello@rocketsciencedesigns.com>',
        'To'       => 'hello@rocketsciencedesigns.com',
        'ReplyTo'  => $email,
        'Subject'  => $subject,
        'TextBody' => $body,
    ]),
]);
curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($status === 200) {
    http_response_code(200);
    echo "Thanks! I'll get back to you shortly.";
} else {
    http_response_code(500);
    echo "Something went wrong. Please email me directly.";
}
?>
