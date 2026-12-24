<?php

namespace Tests\Feature\Notifications;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendPwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_pwa_assets_exist_and_manifest_is_valid(): void
    {
        $this->assertFileExists(public_path('manifest.webmanifest'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('icons/icon-192.png'));
        $this->assertFileExists(public_path('icons/icon-512.png'));
        $this->assertFileExists(public_path('icons/icon-maskable-512.png'));
        $this->assertFileExists(public_path('icons/apple-touch-icon.png'));
        $this->assertFileExists(public_path('icons/badge-72.png'));

        $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('Dayflow', $manifest['short_name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/dashboard', $manifest['start_url']);
        $this->assertSame('#4f46e5', $manifest['theme_color']);

        $sizes = array_column($manifest['icons'], 'sizes');
        $this->assertContains('192x192', $sizes);
        $this->assertContains('512x512', $sizes);

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }

        $worker = (string) file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("addEventListener('push'", $worker);
        $this->assertStringContainsString('showNotification', $worker);
        $this->assertStringContainsString("addEventListener('notificationclick'", $worker);
        $this->assertStringContainsString("addEventListener('pushsubscriptionchange'", $worker);
    }

    public function test_layouts_link_manifest_and_register_the_bell_in_the_topbar(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('name="theme-color"', false)
            ->assertSee('#4f46e5', false)
            ->assertSee('apple-mobile-web-app-capable', false)
            ->assertSee('apple-touch-icon', false)
            ->assertSee('aria-label="Notifications and reminders"', false)
            ->assertSee('notificationCenter(', false)
            ->assertSee('notification-panel', false)
            ->assertSee('remindersUrl', false);
    }

    public function test_mobile_notification_panel_stays_within_the_viewport(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('fixed left-4 right-4 top-[4.5rem] z-50', false)
            ->assertSee('sm:absolute sm:left-auto sm:right-0 sm:top-full sm:mt-2 sm:w-[min(22rem,calc(100vw-2rem))]', false)
            ->assertSee('max-h-[min(26rem,calc(100dvh-12rem))]', false)
            ->assertDontSee('absolute right-0 top-full z-50 mt-2', false);
    }

    public function test_guest_pages_include_pwa_head_links(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('name="theme-color"', false)
            ->assertSee('apple-touch-icon', false);
    }

    public function test_service_worker_and_notification_script_are_shipped(): void
    {
        $script = (string) file_get_contents(resource_path('js/app.js'));

        $this->assertStringContainsString("Alpine.data('notificationCenter'", $script);
        $this->assertStringContainsString("Alpine.data('notificationSettings'", $script);
        $this->assertStringContainsString("serviceWorker.register('/sw.js'", $script);
        $this->assertStringContainsString('pushManager.subscribe', $script);
        $this->assertStringContainsString('userVisibleOnly: true', $script);
        $this->assertStringContainsString('applicationServerKey', $script);
        $this->assertStringContainsString('requestJson(config.remindersUrl)', $script);
        $this->assertStringContainsString('dayflow:reminders-changed', $script);
        $this->assertStringContainsString('showNotification', $script);
    }

    public function test_dashboard_and_settings_include_notification_ui_hooks(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('notificationSettings(', false)
            ->assertSee('id="notifications"', false)
            ->assertSee(route('notifications.preferences.update'), false)
            ->assertSee('testUrl', false)
            ->assertSee('subscribeUrl', false)
            ->assertSee('subscriptionsUrl', false);
        // Push URLs live inside an @js JSON config, where slashes are escaped; the keys above prove the hooks exist.
    }
}
