<?php

declare(strict_types=1);

namespace App\Support\Prism\Providers\OpenRouterImage\Concerns;

use Illuminate\Http\Client\Response;
use Prism\Prism\Exceptions\PrismException;

trait ValidatesResponse
{
    protected function validateResponse(Response $response): void
    {
        $data = $response->json();

        if (!$data || data_get($data, 'error')) {
            throw PrismException::providerResponseError(vsprintf(
                'OpenRouter Error: [%s] %s',
                [
                    data_get($data, 'error.code', 'unknown'),
                    data_get($data, 'error.message', 'unknown'),
                ]
            ));
        }

        // Validate that response has expected structure
        if (!data_get($data, 'choices')) {
            throw PrismException::providerResponseError(
                'OpenRouter Error: Response does not contain choices array'
            );
        }
    }
}
