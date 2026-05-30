<?php

namespace Core;

class App
{
    private array $container;

    public function __construct(array $container)
    {
        $this->container = $container;
    }

    public function run(): void
    {
        /** @var Router $router */
        $router = $this->container['router'];

        // Charger les routes avec injection du router
        require BASE_PATH . '/routes/api.php';

        $request = Request::capture();

        $response = $router->dispatch($request);

        $response->send();
    }
}