<?php
namespace Tests\Unit;
use App\Domain\Submissions\LocalAssistant;
use Tests\TestCase;
class LocalAiOutputTest extends TestCase {
 public function test_token_limit_response_is_rejected_even_if_json_looks_complete(): void {
  $this->expectException(\RuntimeException::class);
  app(LocalAssistant::class)->decodeResponse(['done_reason'=>'length','message'=>['content'=>'{"value":"partial"}']]);
 }
 public function test_invalid_json_is_rejected_without_repairing_invented_values(): void {
  $this->expectException(\JsonException::class);
  app(LocalAssistant::class)->decodeResponse(['done_reason'=>'stop','message'=>['content'=>'{"value":"unfinished']]);
 }
 public function test_explanation_limits_are_enforced_by_validator(): void {
  $this->expectException(\RuntimeException::class);
  app(LocalAssistant::class)->validateResult(['value'=>'','explanation'=>str_repeat('x',401),'missing_questions'=>[],'citations'=>[]],['definition'=>['type'=>'text'],'sources'=>[]]);
 }
}
