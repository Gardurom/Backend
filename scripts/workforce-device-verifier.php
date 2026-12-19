<?php

declare(strict_types=1);

use App\Authorization\WorkforceMonitoringDeviceIdentityService;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

ini_set('display_errors', '0');
ini_set('log_errors', '0');

function ef11Reply(array $response, int $code = 0): never
{
    fwrite(
        STDOUT,
        json_encode($response, JSON_THROW_ON_ERROR) . PHP_EOL
    );

    exit($code);
}

try {
    require dirname(__DIR__) . '/vendor/autoload.php';

    $raw = stream_get_contents(STDIN,4097);

    if ($raw === false || strlen($raw) > 4096) {
        ef11Reply(['ok'=>false,'error'=>'INVALID_REQUEST'],2);
    }

    $request = json_decode(
        $raw,true,16,JSON_THROW_ON_ERROR
    );

    if (!is_array($request) || array_is_list($request)) {
        ef11Reply(['ok'=>false,'error'=>'INVALID_REQUEST'],2);
    }

    $operation = $request['operation'] ?? null;

    $fields = match ($operation) {
        'issue' => ['operation','device_id','credential_id'],
        'verify' => [
            'operation','device_id','credential_id',
            'challenge_id','signature_hex'
        ],
        default => null,
    };

    if ($fields === null) {
        ef11Reply(['ok'=>false,'error'=>'INVALID_REQUEST'],2);
    }

    $actual = array_keys($request);

    sort($fields);
    sort($actual);

    if ($actual !== $fields) {
        ef11Reply(['ok'=>false,'error'=>'INVALID_REQUEST'],2);
    }

    foreach ($request as $value) {
        if (!is_string($value)) {
            ef11Reply(['ok'=>false,'error'=>'INVALID_REQUEST'],2);
        }
    }

    $password = getenv('SIGA_DEVICE_VERIFIER_DB_PASSWORD');

    if (!$password || !extension_loaded('sodium')) {
        ef11Reply(['ok'=>false,'error'=>'SERVICE_UNAVAILABLE'],3);
    }

    $pdo = new PDO(
        'pgsql:host=127.0.0.1;port=55432;dbname=siga',
        'siga_device_verifier',
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => false,
        ]
    );

    unset($password);
    putenv('SIGA_DEVICE_VERIFIER_DB_PASSWORD');

    $service = new WorkforceMonitoringDeviceIdentityService($pdo);

    if ($operation === 'issue') {
        $challenge = $service->issueChallenge(
            $request['device_id'],
            $request['credential_id']
        );

        ef11Reply(
            $challenge === null
                ? ['ok'=>false,'error'=>'IDENTITY_REJECTED']
                : ['ok'=>true,'challenge'=>$challenge]
        );
    }

    $verified = $service->verifyAndConsume(
        $request['device_id'],
        $request['credential_id'],
        $request['challenge_id'],
        $request['signature_hex']
    );

    ef11Reply(
        $verified
            ? ['ok'=>true,'verified'=>true]
            : ['ok'=>false,'error'=>'IDENTITY_REJECTED']
    );

} catch (JsonException) {
    ef11Reply(['ok'=>false,'error'=>'INVALID_REQUEST'],2);

} catch (Throwable) {
    ef11Reply(['ok'=>false,'error'=>'SERVICE_UNAVAILABLE'],3);
}