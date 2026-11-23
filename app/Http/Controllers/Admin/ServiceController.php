<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceRequest;
use App\Models\Service;
use Illuminate\Support\Facades\Storage;

class ServiceController extends Controller
{
    public function index()
    {
        return view('admin.services.index', ['services' => Service::orderBy('sort_order')->latest()->get()]);
    }

    public function create()
    {
        return view('admin.services.form');
    }

    public function store(ServiceRequest $request)
    {
        Service::create($this->data($request));
        return redirect()->route('admin.services.index')->with('status', 'Serviço criado com sucesso.');
    }

    public function edit(Service $service)
    {
        return view('admin.services.form', compact('service'));
    }

    public function update(ServiceRequest $request, Service $service)
    {
        $oldImage = $service->image_path;
        $oldMobileImage = $service->mobile_image_path;
        $service->update($this->data($request, $service));
        if ($oldImage !== $service->image_path) $this->deleteImage($oldImage);
        if ($oldMobileImage !== $service->mobile_image_path) $this->deleteImage($oldMobileImage);
        return redirect()->route('admin.services.index')->with('status', 'Serviço atualizado com sucesso.');
    }

    public function destroy(Service $service)
    {
        $image = $service->image_path;
        $mobileImage = $service->mobile_image_path;
        $service->delete();
        $this->deleteImage($image);
        $this->deleteImage($mobileImage);
        return redirect()->route('admin.services.index')->with('status', 'Serviço excluído.');
    }

    private function data(ServiceRequest $request, ?Service $service = null): array
    {
        $data = $request->safe()->except(['image', 'remove_image', 'mobile_image', 'remove_mobile_image']);
        $data['accent_color'] = $data['accent_color'] ?? $service?->accent_color ?? '#2049c9';
        $data['features'] = collect(preg_split('/\R/u', $data['features'] ?? ''))
            ->map(fn (string $feature) => trim($feature))->filter()->unique()->values()->all();
        $data['image_path'] = $request->boolean('remove_image') ? null : $service?->image_path;
        if ($request->hasFile('image')) {
            $data['image_path'] = '/storage/'.$request->file('image')->store('services/images', 'public');
        }
        $data['mobile_image_path'] = $request->boolean('remove_mobile_image') ? null : $service?->mobile_image_path;
        if ($request->hasFile('mobile_image')) {
            $data['mobile_image_path'] = '/storage/'.$request->file('mobile_image')->store('services/images', 'public');
        }
        return $data;
    }

    private function deleteImage(?string $path): void
    {
        if ($path && str_starts_with($path, '/storage/services/images/')) {
            Storage::disk('public')->delete(substr($path, strlen('/storage/')));
        }
    }
}
