<?php
// Receives button presses and runs the matching action from config.json.
require __DIR__ . '/../lib/http.php';

if (!same_key($_GET['apiKey'] ?? null, env_value('API_KEY'))) {
    send_json(['error' => 'Invalid API key'], 401);
}
if (request_path() !== '/' || $_SERVER['REQUEST_METHOD'] !== 'GET') {
    not_found();
}

$action = $_GET['action'] ?? '';
if (!is_string($action) || $action === '') {
    send_json(['success' => false, 'error' => 'No action provided']);
}

// The button gets its answer first, so it never waits for the action.
send_json_and_continue(['success' => true]);
run_action($action);

function run_action(string $action): void
{
    $config = json_decode(file_get_contents(__DIR__ . '/../config.json'), true);
    array_walk_recursive($config, function (&$value) {
        if (is_string($value)) {
            $value = preg_replace_callback('/\${([^}]+)}/', fn($m) => env_value($m[1], $m[0]), $value);
        }
    });

    $settings = $config['actions'][$action] ?? [];
    if (empty($settings['url'])) {
        return;
    }

    $now = (new DateTime('now', new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.v\Z');
    $headers = ["X-Event-Timestamp: $now"];
    foreach ($settings['headers'] ?? [] as $name => $value) {
        $headers[] = "$name: $value";
    }
    $body = null;
    if ($settings['method'] === 'POST' && !empty($settings['body'])) {
        $body = to_json($settings['body'] + ['event' => $action, 'timestamp' => $now]);
    }

    try {
        [$status] = http_request($settings['method'], $settings['url'], $headers, $body);
        if ($status >= 300) {
            error_log("Action $action failed: status $status");
        }
    } catch (Exception $error) {
        error_log("Action $action failed: " . $error->getMessage());
    }
}
