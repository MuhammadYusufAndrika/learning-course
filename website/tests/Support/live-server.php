<?php

/** Server WebSocket kecil yang meniru sideband GPT-Live. Dijalankan test sebagai proses terpisah. */

use WebSocket\Connection;
use WebSocket\Exception\ExceptionInterface;
use WebSocket\Message\Text;
use WebSocket\Server;

require __DIR__.'/../../vendor/autoload.php';

[, $port, $mode] = $argv;
$server = new Server((int) $port);
$server->setTimeout(10);
$server->onHandshake(function (Server $server, Connection $connection, $request) use ($mode): void {
    fwrite(STDOUT, $request->getUri()->getPath().' '.$request->getHeaderLine('Authorization')."\n");

    if ($mode === 'updates') {
        $connection->text(json_encode(['type' => 'session.usage.updated', 'usage' => ['seconds' => 40]]));
    }
});
$server->onText(function (Server $server, Connection $connection, Text $message) use ($mode): void {
    fwrite(STDOUT, $message->getContent()."\n");

    if ($mode !== 'silent') {
        $connection->text(json_encode(['type' => 'session.closed', 'reason' => 'close_requested', 'usage' => ['seconds' => 61.2]]));
        $server->stop();
    }
});
$server->onError(fn (Server $server, ?Connection $connection, ExceptionInterface $e) => null);
fwrite(STDOUT, "ready\n");
$server->start(8);
