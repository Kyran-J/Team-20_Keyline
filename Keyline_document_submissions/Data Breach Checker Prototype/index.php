
<?php

// Keyline - XposedOrNot Proof of Concept

$email = "connorcgauld@outlook.com";

$url = "https://api.xposedornot.com/v1/breach-analytics?email="
    . urlencode($email);

$curl = curl_init();

curl_setopt_array($curl, [
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_HTTPHEADER => [
        "Accept: application/json"
    ]
]);

$response = curl_exec($curl);
$httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

if ($response === false) {

    echo "Connection error: " . curl_error($curl);

} else {

    $data = json_decode($response, true);

    echo "HTTP Status: " . $httpCode . PHP_EOL;

    if ($httpCode === 200 && is_array($data)) {

        $breachDetails =
            $data['ExposedBreaches']['breaches_details'] ?? [];

        if (!empty($breachDetails)) {

            echo PHP_EOL . "BREACHES FOUND" . PHP_EOL;
            echo "====================" . PHP_EOL;

            foreach ($breachDetails as $breach) {

                echo "Breach: "
                    . ($breach['breach'] ?? 'Unknown') . PHP_EOL;

                echo "Date: "
                    . ($breach['xposed_date'] ?? 'Unknown') . PHP_EOL;

                echo "Records exposed: "
                    . ($breach['xposed_records'] ?? 'Unknown') . PHP_EOL;

                echo "Data exposed: "
                    . ($breach['xposed_data'] ?? 'Unknown') . PHP_EOL;

                echo "Verified: "
                    . ($breach['verified'] ?? 'Unknown') . PHP_EOL;

                echo "--------------------" . PHP_EOL;
            }

        } else {

            echo "No breach details were returned." . PHP_EOL;

        }

    } else {

        echo "API request unsuccessful." . PHP_EOL;
        echo $response;

    }
}

?>
