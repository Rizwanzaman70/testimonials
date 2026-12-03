<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        if ($request->routeIs('wall.*', 'widget.*', 'spaces.widget-preview')) {
            return [];
        }

        if ($request->routeIs('collection.*')) {
            $errors = $request->session()->get('errors');
            $messages = $errors instanceof ViewErrorBag ? $errors->getBag('collection')->getMessages() : [];

            return ['errors' => Inertia::always((object) array_map(fn (array $messages) => $messages[0], $messages))];
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'switcherSpaces' => fn () => $request->user()?->hasVerifiedEmail()
                ? $request->user()->activeSpaces()->get(['id', 'title'])
                    ->map(fn ($space) => ['id' => $space->id, 'title' => $space->title])
                : [],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
