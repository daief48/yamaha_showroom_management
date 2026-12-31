<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\System\SettingsRequest;
use App\Services\AuditLogger;
use App\Services\ImageUploader;
use App\Services\SettingsService;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function __construct(private SettingsService $settings, private ImageUploader $images) {}

    public function index()
    {
        $groups = config('settings_defaults');
        $values = [];
        $hasSecret = [];
        foreach ($groups as $g) {
            foreach ($g['fields'] as $key => $f) {
                $raw = $this->settings->get($key);
                if ($f['type'] === 'secret') {
                    $hasSecret[$key] = filled($raw);
                    $values[$key] = '';
                } else {
                    $values[$key] = $raw;
                }
            }
        }

        return view('admin.settings.index', compact('groups', 'values', 'hasSecret'));
    }

    public function update(SettingsRequest $request)
    {
        try {
            $changed = [];
            DB::transaction(function () use ($request, &$changed) {
                foreach (config('settings_defaults') as $groupKey => $group) {
                    foreach ($group['fields'] as $key => $f) {
                        switch ($f['type']) {
                            case 'secret':
                                if ($request->filled($key)) {
                                    $this->settings->setSecret($key, $request->input($key), $groupKey);
                                    $changed[] = $key;
                                }
                                break;
                            case 'image':
                                if ($request->hasFile($key)) {
                                    $this->settings->set($key, $this->images->store($request->file($key), 'uploads/site', $this->settings->get($key), $key), $groupKey);
                                    $changed[] = $key;
                                }
                                break;
                            case 'bool':
                                $this->settings->set($key, $request->boolean($key) ? '1' : '0', $groupKey);
                                break;
                            case 'days':
                                $this->settings->set($key, implode(',', $request->input($key, [])), $groupKey);
                                break;
                            default:
                                $new = (string) $request->input($key, '');
                                if ((string) $this->settings->get($key) !== $new) {
                                    $changed[] = $key;
                                }
                                $this->settings->set($key, $new, $groupKey);
                        }
                    }
                }
            });
            AuditLogger::log('settings.updated', null, ['keys' => $changed]);

            return redirect()->route('admin.settings.index', ['tab' => $request->input('tab')])->with('success', 'Settings saved.');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Settings update failed', [
                'error' => $e->getMessage(),
                'file' => $e->getFile().':'.$e->getLine(),
                'trace' => array_slice(array_map(fn ($f) => ($f['file'] ?? '?').':'.($f['line'] ?? '?').' '.($f['class'] ?? '').($f['type'] ?? '').($f['function'] ?? ''), $e->getTrace()), 0, 10),
                'has_files' => $request->allFiles() ? array_keys($request->allFiles()) : [],
            ]);

            return redirect()->route('admin.settings.index', ['tab' => $request->input('tab')])
                ->with('error', 'Settings save failed: '.$e->getMessage());
        }
    }
}
