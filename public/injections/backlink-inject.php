<?php
/**
 * Backlink Injection Script
 *
 * Usage: Include this file in your PHP template:
 * <?php include 'path/to/backlink-inject.php'; ?>
 */

function getBacklinks($domain) {
    $apiUrl = 'http://localhost/api/ping';
    $encodedDomain = base64_encode($domain);
    $url = "{$apiUrl}/{$encodedDomain}";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200 || !$response) {
        return null;
    }

    $data = json_decode($response, true);

    if ($data && isset($data['success']) && $data['success'] && isset($data['backlinks'])) {
        return $data['backlinks'];
    }

    return null;
}

function renderBacklinks() {
    $domain = $_SERVER['HTTP_HOST'];
    $backlinks = getBacklinks($domain);

    if (!$backlinks || count($backlinks) === 0) {
        return;
    }

    echo '<div id="backlink-container">';
    echo '<div class="backlinks-wrapper">';
    echo '<h3>Partners</h3>';

    foreach ($backlinks as $link) {
        $url = htmlspecialchars($link['target_url']);
        $text = htmlspecialchars($link['anchor_text']);
        echo '<div class="backlink-item">';
        echo "<a href=\"{$url}\" target=\"_blank\" rel=\"nofollow\">{$text}</a>";
        echo '</div>';
    }

    echo '</div>';
    echo '</div>';

    echo '<style>
        #backlink-container {
            padding: 20px;
            background-color: #f5f5f5;
            margin: 20px 0;
        }
        .backlinks-wrapper h3 {
            margin-bottom: 15px;
            font-size: 18px;
            font-weight: bold;
        }
        .backlink-item {
            margin: 10px 0;
        }
        .backlink-item a {
            color: #0066cc;
            text-decoration: none;
            font-size: 14px;
        }
        .backlink-item a:hover {
            text-decoration: underline;
        }
    </style>';
}

renderBacklinks();
?>
