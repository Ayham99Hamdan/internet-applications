
<?php

require __DIR__ . '/vendor/autoload.php';

echo "START\n";

$client = new \App\Grpc\Inventory\V1\InventoryServiceClient(
    '127.0.0.1:50051',
    [
        'credentials' => \Grpc\ChannelCredentials::createInsecure(),
    ]
);

echo "CLIENT CREATED\n";

$request = new \App\Grpc\Inventory\V1\GetAvailableStockRequest();
$request->setProductId(7);

echo "REQUEST CREATED\n";

$call = $client->GetAvailableStock(
    $request,
    [],
    [
        'timeout' => (int) ((microtime(true) + 3) * 1000000),
    ]
);

echo "AFTER RPC\n";

[$response, $status] = $call->wait();

echo "AFTER WAIT\n";

var_dump($status);
var_dump($response);
