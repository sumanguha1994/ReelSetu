<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAiProviderRequest;
use App\Models\AiProvider;
use App\Services\AI\ProviderRouter;
use Illuminate\Http\Request;

class AiProviderController extends Controller
{
    public function index()
    {
        $providers = AiProvider::orderBy('priority')->orderBy('id')->get();
        return view('admin.ai-providers', compact('providers'));
    }

    public function store(StoreAiProviderRequest $request)
    {
        AiProvider::create($this->payload($request));

        return back()->with('success', 'Provider added.');
    }

    public function update(StoreAiProviderRequest $request, AiProvider $provider)
    {
        $data = $this->payload($request);
        if (empty($data['api_key'])) {
            unset($data['api_key']); // keep existing key when left blank
        }
        $provider->update($data);

        return back()->with('success', 'Provider updated.');
    }

    public function destroy(AiProvider $provider)
    {
        $provider->delete();
        return back()->with('success', 'Provider removed.');
    }

    public function test(AiProvider $provider, ProviderRouter $router)
    {
        return response()->json($router->testProvider($provider));
    }

    protected function payload(StoreAiProviderRequest $request): array
    {
        return [
            'name' => $request->input('name'),
            'type' => $request->input('type'),
            'driver' => $request->input('driver'),
            'model' => $request->input('model'),
            'api_key' => $request->input('api_key') ?: null,
            'priority' => (int) $request->input('priority', 100),
            'enabled' => $request->boolean('enabled'),
            'daily_call_limit' => (int) $request->input('daily_call_limit', 0),
            'cost_note' => $request->input('cost_note'),
        ];
    }
}
