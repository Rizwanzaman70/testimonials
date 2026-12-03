<?php

namespace App\Http\Controllers\Space;

use App\Actions\Space\ManageSpaceLifecycleAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Space\SpaceLifecycleRequest;
use App\Models\Space;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class SpaceLifecycleController extends Controller
{
    public function update(SpaceLifecycleRequest $request, string $space, ManageSpaceLifecycleAction $action): RedirectResponse
    {
        $id = filter_var($space, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);
        $record = Space::withTrashed()->findOrFail($id);
        $this->authorize('update', $record);

        $action->execute($request->user(), $id, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Space updated.']);

        return to_route('spaces.index');
    }
}
