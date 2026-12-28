<?php

declare(strict_types=1);

namespace KornSW\UjmwQueue\Api;

use InvalidArgumentException;
use KornSW\UjmwQueue\Http\HttpRequest;
use KornSW\UjmwQueue\Http\HttpResponse;
use KornSW\UjmwQueue\Http\RelayPath;
use KornSW\UjmwQueue\Plugin;
use KornSW\UjmwQueue\Relay\ProcessorEndpoint;

/** Local processor transport. Uses exactly the HTTP processor endpoint, including key and route checks. */
final class ProcessorApi {

  public function __construct(private readonly ProcessorEndpoint $endpoint) {
  }

  public static function get(): ProcessorApi {
    return Plugin::getProcessorApi();
  }

  /** No HTTP, globals mutation or response emission. The processor key remains server-side. */
  public function request(string $route, string $verb, array $query, string $processorKey, string $body = ''): HttpResponse {
    $path = RelayPath::parse($route . '/_queue');
    if ($path === null || !$path->isQueueEndpoint() || $path->getParentRoute() === null) {
      throw new InvalidArgumentException('Invalid processor route');
    }
    if (!in_array($verb, ['GET', 'PUT', 'POST', 'DELETE'], true)) {
      throw new InvalidArgumentException('Invalid processor verb');
    }
    $params = [];
    foreach ($query as $name => $value) {
      if (!is_string($value) && !is_int($value)) {
        throw new InvalidArgumentException('Invalid processor query parameter');
      }
      $params[(string) $name] = (string) $value;
    }
    $request = new HttpRequest($verb, $path, $params, ['authorization' => 'Bearer ' . $processorKey], $body);
    return $this->endpoint->handle($request, $path->getParentRoute());
  }

}
