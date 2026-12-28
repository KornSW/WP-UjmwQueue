<?php
declare(strict_types=1);
use KornSW\UjmwQueue\Api\ProcessorWakeup;
$count=0;
ProcessorWakeup::register('api/test-wakeup',function()use(&$count):void{
  $count++;
  ProcessorWakeup::trigger('api/test-wakeup');
  throw new RuntimeException('test isolation');
});
ProcessorWakeup::trigger('api/unrelated');
TestRun::equals(0,$count,'unrelated route does not wake');
ProcessorWakeup::trigger('API/TEST-WAKEUP');
TestRun::equals(1,$count,'case insensitive wakeup; recursive call suppressed');
ProcessorWakeup::trigger('api/test-wakeup');
TestRun::equals(2,$count,'exception does not poison registry');
try {
  ProcessorWakeup::register('api/test-wakeup',function():void{});
  TestRun::check(false,'duplicate registration rejected');
} catch (InvalidArgumentException $exception) {
  TestRun::check(true,'duplicate registration rejected');
}
