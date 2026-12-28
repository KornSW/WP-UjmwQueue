<?php

declare(strict_types=1);

namespace KornSW\UjmwQueue\Api;

use InvalidArgumentException;
use KornSW\UjmwQueue\Http\RelayPath;
use Throwable;

/**
 * Request-local registry of cooperative, bounded processor callbacks.
 * No payload, credentials or caller identity are passed to callbacks.
 */
final class ProcessorWakeup {

  private static array $callbacks = [];
  private static bool $running = false;

  /** Register on each PHP request, before invoking the caller API. One callback per route. */
  public static function register(string $route, callable $tick): void {
    $path = RelayPath::parse($route . '/_queue');
    if ($path === null || $path->getParentRoute() === null) {
      throw new InvalidArgumentException('Invalid wakeup route');
    }
    $key = RelayPath::toRouteKey($path->getParentRoute());
    if (isset(self::$callbacks[$key])) {
      throw new InvalidArgumentException('Wakeup already registered for route');
    }
    self::$callbacks[$key] = $tick;
  }

  /** Best effort; at most one callback per phase, no nested wakeups. */
  public static function trigger(string $route): void {
    $key = RelayPath::toRouteKey($route);
    if (self::$running || !isset(self::$callbacks[$key])) {
      return;
    }
    self::$running = true;
    try {
      (self::$callbacks[$key])();
    } catch (Throwable $exception) {
      // The persisted queue remains authoritative. Never leak callback errors or credentials.
    } finally {
      self::$running = false;
    }
  }

}
