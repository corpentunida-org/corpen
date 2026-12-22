<?php

namespace Tests\Feature\Contabilidad;

use App\Http\Middleware\ContabilidadMantenimiento;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class ContabilidadMantenimientoTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::forget('contabilidad_mantenimiento_active');
    }

    protected function tearDown(): void
    {
        Cache::forget('contabilidad_mantenimiento_active');
        parent::tearDown();
    }

    public function test_toggle_form_persists_the_requested_state(): void
    {
        $this->withoutMiddleware(\Illuminate\Auth\Middleware\Authenticate::class);

        $this->post(route('contabilidad.mantenimiento.toggle'), ['estado' => '1'])
            ->assertRedirect(route('contabilidad.mantenimiento'));
        $this->assertTrue(Cache::get('contabilidad_mantenimiento_active'));

        $this->post(route('contabilidad.mantenimiento.toggle'), ['estado' => '0'])
            ->assertRedirect(route('contabilidad.mantenimiento'));
        $this->assertFalse(Cache::get('contabilidad_mantenimiento_active'));

        $this->postJson(route('contabilidad.mantenimiento.toggle'), ['estado' => true])
            ->assertOk()
            ->assertJson(['success' => true, 'estado' => true]);
    }

    public function test_control_page_displays_the_current_state_and_available_action(): void
    {
        $this->withoutMiddleware(\Illuminate\Auth\Middleware\Authenticate::class);

        Cache::put('contabilidad_mantenimiento_active', false);
        $this->get(route('contabilidad.mantenimiento'))
            ->assertOk()
            ->assertSee('El sistema está disponible')
            ->assertSee('Activar mantenimiento');

        Cache::put('contabilidad_mantenimiento_active', true);
        $this->get(route('contabilidad.mantenimiento'))
            ->assertOk()
            ->assertSee('El mantenimiento está activo')
            ->assertSee('Desactivar mantenimiento');
    }

    public function test_maintenance_page_reports_json_state_without_cache_when_requested(): void
    {
        $this->withoutMiddleware(\Illuminate\Auth\Middleware\Authenticate::class);
        Cache::put('contabilidad_mantenimiento_active', true);

        $this->getJson(route('contabilidad.mantenimiento'))
            ->assertOk()
            ->assertJson(['active' => true])
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_quick_navigation_sends_all_module_entries_to_maintenance_page(): void
    {
        Cache::put('contabilidad_mantenimiento_active', false);
        $availableNavigation = view('partials.contabilidad-recaudo-sidebar')->render();
        $this->assertStringContainsString('href="' . route('recaudo.imputaciones.create') . '"', $availableNavigation);
        $this->assertStringContainsString('href="' . route('recaudo.imputaciones.index') . '"', $availableNavigation);

        Cache::put('contabilidad_mantenimiento_active', true);
        $maintenanceNavigation = view('partials.contabilidad-recaudo-sidebar')->render();
        $this->assertStringContainsString('Nuevo Recibo de Recaudo', $maintenanceNavigation);
        $this->assertStringContainsString('Gestión de Recaudo', $maintenanceNavigation);
        $this->assertStringContainsString('href="' . route('contabilidad.mantenimiento') . '"', $maintenanceNavigation);
        $this->assertStringNotContainsString('aria-disabled="true"', $maintenanceNavigation);
    }

    public function test_contabilidad_menu_entries_target_maintenance_when_active(): void
    {
        Cache::put('contabilidad_mantenimiento_active', true);
        $navigation = view('layouts.actions.contabilidad')->render();

        foreach ([
            'contabilidad.extractos.importar',
            'contabilidad.extractos.index',
            'contabilidad.extractos.conciliacion',
            'recaudo.imputaciones.create',
            'recaudo.imputaciones.index',
            'contabilidad.cuentas-bancarias.index',
            'contabilidad.sincronizar.index',
        ] as $routeName) {
            $this->assertStringNotContainsString('href="' . route($routeName) . '"', $navigation);
        }

        $this->assertSame(
            8,
            substr_count($navigation, 'href="' . route('contabilidad.mantenimiento') . '"')
        );
    }

    public function test_opening_recaudo_views_shows_the_maintenance_page(): void
    {
        $this->withoutMiddleware(\Illuminate\Auth\Middleware\Authenticate::class);
        Cache::put('contabilidad_mantenimiento_active', false);

        $this->get(route('recaudo.imputaciones.create'))
            ->assertOk()
            ->assertSee('comprobarMantenimiento', false);

        Cache::put('contabilidad_mantenimiento_active', true);

        $this->get(route('recaudo.imputaciones.create'))
            ->assertRedirect(route('contabilidad.mantenimiento'));

        $this->followingRedirects()
            ->get(route('recaudo.imputaciones.index'))
            ->assertOk()
            ->assertSee('El mantenimiento está activo');
    }

    public function test_middleware_blocks_both_modules_but_keeps_the_control_page_available(): void
    {
        Cache::put('contabilidad_mantenimiento_active', 'false');
        $this->assertSame(200, $this->runMaintenanceMiddleware('contabilidad.cuentas-bancarias.index')->getStatusCode());
        $this->assertSame(200, $this->runMaintenanceMiddleware('recaudo.imputaciones.create')->getStatusCode());
        $this->assertSame(200, $this->runMaintenanceMiddleware('recaudo.imputaciones.index')->getStatusCode());

        Cache::put('contabilidad_mantenimiento_active', 'true');
        $blockedResponse = $this->runMaintenanceMiddleware('contabilidad.cuentas-bancarias.index');
        $this->assertSame(302, $blockedResponse->getStatusCode());
        $this->assertSame(route('contabilidad.mantenimiento'), $blockedResponse->headers->get('Location'));

        $recaudoResponse = $this->runMaintenanceMiddleware('recaudo.imputaciones.index');
        $this->assertSame(302, $recaudoResponse->getStatusCode());
        $this->assertSame(route('contabilidad.mantenimiento'), $recaudoResponse->headers->get('Location'));

        $createRecaudoResponse = $this->runMaintenanceMiddleware('recaudo.imputaciones.create');
        $this->assertSame(302, $createRecaudoResponse->getStatusCode());
        $this->assertSame(route('contabilidad.mantenimiento'), $createRecaudoResponse->headers->get('Location'));

        $syncResponse = $this->runMaintenanceMiddleware('contabilidad.sincronizar.index');
        $this->assertSame(302, $syncResponse->getStatusCode());

        $this->assertSame(200, $this->runMaintenanceMiddleware('contabilidad.mantenimiento')->getStatusCode());
        $this->assertSame(200, $this->runMaintenanceMiddleware('contabilidad.mantenimiento.toggle')->getStatusCode());
    }

    public function test_invalid_state_does_not_change_the_saved_value(): void
    {
        $this->withoutMiddleware(\Illuminate\Auth\Middleware\Authenticate::class);
        Cache::put('contabilidad_mantenimiento_active', false);

        $this->post(route('contabilidad.mantenimiento.toggle'), ['estado' => 'maybe'])
            ->assertSessionHasErrors('estado');

        $this->assertFalse(Cache::get('contabilidad_mantenimiento_active'));
    }

    private function runMaintenanceMiddleware(string $routeName): Response
    {
        $route = new Route(['GET'], '/', ['uses' => static fn () => null]);
        $route->name($routeName);

        $request = Request::create('/');
        $request->setRouteResolver(static fn () => $route);

        return app(ContabilidadMantenimiento::class)->handle(
            $request,
            static fn () => response('allowed')
        );
    }
}
