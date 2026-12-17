<?php

namespace App\Providers;

use Livewire\Livewire;
use App\Livewire\Admin\InstitucionProcedenciaIndex;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // God Mode: El Admin ignora todas las Policies y permisos (excepto menú exclusivo del Portal del Representante)
        Gate::before(function ($user, $ability) {
            if (in_array($ability, [
                'portal-representante-menu',
                'portal_prosecucion.registrar',
                'portal_prosecucion.ver_planilla',
                'portal_carnets.ver_estudiante',
            ], true)) {
                if (!$user->hasRole('Representante')) {
                    return false;
                }

                return $ability === 'portal-representante-menu' ? true : null;
            }

            if ($user->hasRole('Admin')) {
                return true;
            }
        });

        Paginator::useBootstrapFive();
        Livewire::component('admin.institucion-procedencia-index', InstitucionProcedenciaIndex::class);

        Gate::policy(\App\Models\Alumno::class, \App\Policies\AlumnoPolicy::class);
        Gate::policy(\App\Models\Inscripcion::class, \App\Policies\InscripcionPolicy::class);
        Gate::policy(\App\Models\Nota::class, \App\Policies\NotaPolicy::class);
        Gate::policy(\App\Models\Inasistencia::class, \App\Policies\InasistenciaPolicy::class);

        Gate::define('ver-datos-sensibles-alumno', function (\App\Models\User $user) {
            return !$user->esSoloDocente();
        });
            // Directivas personalizadas para formateo centralizado de fechas
        \Illuminate\Support\Facades\Blade::directive('fecha', function ($expression) {
            return "<?php echo !empty($expression) ? (\Carbon\Carbon::parse($expression)->format('d/m/Y')) : '-'; ?>";
        });

        \Illuminate\Support\Facades\Blade::directive('fechaHora', function ($expression) {
            return "<?php echo !empty($expression) ? (\Carbon\Carbon::parse($expression)->format('d/m/Y H:i')) : '-'; ?>";
        });

        \Illuminate\Auth\Notifications\VerifyEmail::toMailUsing(function (object $notifiable, string $url) {
            return (new \Illuminate\Notifications\Messages\MailMessage)
                ->subject('Verifica tu correo electrónico - Sistema de Inscripción')
                ->greeting('¡Hola!')
                ->line('Por favor haz clic en el botón de abajo para verificar tu dirección de correo electrónico.')
                ->action('Verificar Correo Electrónico', $url)
                ->line('Si no creaste una cuenta en el sistema, no es necesario realizar ninguna acción.')
                ->salutation('Saludos, Sistema de Inscripción');
        });
    }
}
