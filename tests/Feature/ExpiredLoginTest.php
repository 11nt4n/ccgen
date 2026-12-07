<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
class ExpiredLoginTest extends TestCase {
 use RefreshDatabase;
 private function expiredRoute(): void {
  Route::middleware('web')->post('/login',fn()=>throw new TokenMismatchException);
 }
 public function test_expired_login_redirects_with_email_only_and_never_authenticates(): void {
  $this->expiredRoute();
  $this->post('/login',['email'=>'reader@example.test','password'=>'never-flash-this'])->assertStatus(303)->assertRedirect('/login')->assertSessionHasErrors('email')->assertSessionHas('_old_input.email','reader@example.test')->assertSessionMissing('_old_input.password');
  $this->assertGuest();
  $this->get('/login')->assertOk()->assertSee('Sesi login kedaluwarsa');
 }
 public function test_repeated_expired_login_after_authentication_returns_to_dashboard(): void {
  $user=User::factory()->create();$this->actingAs($user);$this->expiredRoute();
  $this->post('/login',['password'=>'never-flash-this'])->assertStatus(303)->assertRedirect('/dashboard');
  $this->assertAuthenticatedAs($user);
 }
 public function test_json_and_other_form_csrf_failures_remain_419(): void {
  $this->expiredRoute();$this->postJson('/login',['email'=>'reader@example.test'])->assertStatus(419);
  Route::middleware('web')->post('/expired-non-login',fn()=>throw new TokenMismatchException);
  $this->post('/expired-non-login')->assertStatus(419);
 }
}
