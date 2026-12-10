<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Destination;
use App\Models\Product;
use App\Models\ProductMember;
use App\Models\Role;
use App\Models\Segment;
use App\Models\Stakeholder;
use App\Models\SystemParameter;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function users(): View
    {
        $users = User::with('role')->orderBy('role_id')->orderBy('name')->get();
        $roles = Role::all();
        $products = Product::with(['destination', 'owner', 'members.user.role'])->orderBy('name')->get();

        return view('admin.users', compact('users', 'roles', 'products'));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:users,username'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role_id' => ['required', 'exists:roles,id'],
            'password' => ['required', Password::min(8)],
        ]);

        $user = User::create([
            'role_id' => $data['role_id'],
            'username' => $data['username'],
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);

        AuditLogger::log($request->user(), null, 'admin.user_created', 'User', $user->id, [
            'username' => $user->username,
            'role_id' => $user->role_id,
        ]);

        return back()->with('status', "Akun {$user->username} berhasil dibuat.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'new_password' => ['required', Password::min(8)],
        ]);

        $user->update(['password' => Hash::make($data['new_password'])]);
        AuditLogger::log($request->user(), null, 'admin.user_password_reset', 'User', $user->id);

        return back()->with('status', "Password akun {$user->username} berhasil direset.");
    }

    public function toggleUser(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }

        $user->update(['is_active' => ! $user->is_active]);
        AuditLogger::log($request->user(), null, 'admin.user_toggled', 'User', $user->id, [
            'is_active' => $user->is_active,
        ]);

        return back()->with('status', "Status akun {$user->username} diperbarui.");
    }

    public function assignMember(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'user_id' => ['required', 'exists:users,id'],
            'assignment_type' => ['required', Rule::in(['developer', 'evaluator'])],
        ]);

        $targetUser = User::with('role')->findOrFail($data['user_id']);
        if ($targetUser->role?->code !== $data['assignment_type']) {
            return back()->withErrors(['assignment' => 'Tipe penugasan harus sesuai dengan role pengguna (developer/evaluator).']);
        }

        ProductMember::updateOrCreate(
            ['product_id' => $data['product_id'], 'user_id' => $data['user_id']],
            ['assignment_type' => $data['assignment_type']]
        );

        AuditLogger::log($request->user(), null, 'admin.member_assigned', 'Product', (int) $data['product_id'], $data);

        return back()->with('status', "Penugasan {$targetUser->name} sebagai {$data['assignment_type']} berhasil disimpan.");
    }

    public function removeMember(Request $request, ProductMember $member): RedirectResponse
    {
        $info = $member->only(['product_id', 'user_id', 'assignment_type']);
        $member->delete();
        AuditLogger::log($request->user(), null, 'admin.member_removed', 'Product', $info['product_id'], $info);

        return back()->with('status', 'Penugasan anggota produk dihapus.');
    }

    public function masters(): View
    {
        $destinations = Destination::withCount(['products', 'stakeholders'])->orderBy('name')->get();
        $segments = Segment::withCount('marketAnalyses')->orderBy('name')->get();
        $stakeholders = Stakeholder::with('destination')->withCount(['itineraryItems', 'costItems'])->orderBy('name')->get();

        return view('admin.masters', compact('destinations', 'segments', 'stakeholders'));
    }

    public function storeDestination(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'region' => ['required', 'string', 'max:120'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'description' => ['required', 'string'],
            'image' => ['nullable', 'image', 'max:3072'],
        ]);

        $imagePath = '/images/destinations/penglipuran.jpg';
        if ($request->hasFile('image')) {
            $stored = $request->file('image')->store('destinations', 'public');
            $imagePath = '/storage/'.$stored;
        }

        $dest = Destination::create([
            'name' => $data['name'],
            'region' => $data['region'],
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'description' => $data['description'],
            'image_path' => $imagePath,
            'resource_inventory' => ['source' => 'master_admin'],
        ]);

        AuditLogger::log($request->user(), null, 'admin.destination_created', 'Destination', $dest->id, ['name' => $dest->name]);

        return back()->with('status', "Destinasi {$dest->name} berhasil ditambahkan.");
    }

    public function destroyDestination(Request $request, Destination $destination): RedirectResponse
    {
        if ($destination->products()->exists()) {
            return back()->withErrors(['destination' => 'Destinasi tidak dapat dihapus karena masih digunakan oleh produk aktif.']);
        }
        $name = $destination->name;
        $destination->delete();
        AuditLogger::log($request->user(), null, 'admin.destination_deleted', 'Destination', null, ['name' => $name]);

        return back()->with('status', "Destinasi {$name} dihapus.");
    }

    public function storeSegment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'needs' => ['required', 'string'],
            'avg_stay_days' => ['nullable', 'integer', 'min:1', 'max:30'],
            'willingness_to_pay_idr' => ['nullable', 'numeric', 'min:0'],
        ]);

        $seg = Segment::create([
            'name' => $data['name'],
            'needs' => $data['needs'],
            'characteristics' => [
                'avg_stay_days' => (int) ($data['avg_stay_days'] ?? 2),
                'willingness_to_pay_idr' => (float) ($data['willingness_to_pay_idr'] ?? 750000),
            ],
        ]);

        AuditLogger::log($request->user(), null, 'admin.segment_created', 'Segment', $seg->id, ['name' => $seg->name]);

        return back()->with('status', "Segmen {$seg->name} berhasil ditambahkan.");
    }

    public function destroySegment(Request $request, Segment $segment): RedirectResponse
    {
        if ($segment->marketAnalyses()->exists()) {
            return back()->withErrors(['segment' => 'Segmen tidak dapat dihapus karena sudah dirujuk pada analisis pasar.']);
        }
        $name = $segment->name;
        $segment->delete();
        AuditLogger::log($request->user(), null, 'admin.segment_deleted', 'Segment', null, ['name' => $name]);

        return back()->with('status', "Segmen {$name} dihapus.");
    }

    public function storeStakeholder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'destination_id' => ['required', 'exists:destinations,id'],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'string', 'max:80'],
            'contact' => ['nullable', 'string', 'max:120'],
            'services_text' => ['nullable', 'string'],
        ]);

        $services = array_values(array_filter(array_map('trim', explode(',', $data['services_text'] ?? ''))));

        $sh = Stakeholder::create([
            'destination_id' => $data['destination_id'],
            'name' => $data['name'],
            'type' => $data['type'],
            'contact' => $data['contact'],
            'services' => $services,
        ]);

        AuditLogger::log($request->user(), null, 'admin.stakeholder_created', 'Stakeholder', $sh->id, ['name' => $sh->name]);

        return back()->with('status', "Stakeholder {$sh->name} berhasil ditambahkan.");
    }

    public function destroyStakeholder(Request $request, Stakeholder $stakeholder): RedirectResponse
    {
        $name = $stakeholder->name;
        $stakeholder->delete();
        AuditLogger::log($request->user(), null, 'admin.stakeholder_deleted', 'Stakeholder', null, ['name' => $name]);

        return back()->with('status', "Stakeholder {$name} dihapus.");
    }

    public function parameters(Request $request): View
    {
        $parameters = SystemParameter::with('updatedBy')->orderBy('code')->get();
        $actionFilter = trim((string) $request->query('q', ''));

        $auditLogs = AuditLog::with(['user', 'version.product'])
            ->when($actionFilter !== '', function ($q) use ($actionFilter) {
                $q->where('action', 'like', "%{$actionFilter}%")
                    ->orWhere('object_type', 'like', "%{$actionFilter}%")
                    ->orWhereHas('user', fn ($u) => $u->where('username', 'like', "%{$actionFilter}%"));
            })
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        return view('admin.parameters', compact('parameters', 'auditLogs', 'actionFilter'));
    }

    public function updateParameter(Request $request, SystemParameter $parameter): RedirectResponse
    {
        $raw = $request->validate([
            'values' => ['required', 'array'],
        ])['values'];

        $normalized = [];
        foreach ($raw as $key => $val) {
            if ($val === 'true' || ($val === '1' && is_bool($parameter->value[$key] ?? null))) {
                $normalized[$key] = true;
            } elseif ($val === 'false' || ($val === '0' && is_bool($parameter->value[$key] ?? null))) {
                $normalized[$key] = false;
            } elseif (is_numeric($val)) {
                $normalized[$key] = str_contains((string) $val, '.') ? (float) $val : (int) $val;
            } else {
                $normalized[$key] = $val;
            }
        }

        DB::transaction(function () use ($parameter, $normalized, $request) {
            $old = $parameter->value;
            $parameter->update([
                'value' => $normalized,
                'version' => $parameter->version + 1,
                'updated_by' => $request->user()->id,
            ]);

            AuditLogger::log($request->user(), null, 'admin.parameter_updated', 'SystemParameter', $parameter->id, [
                'code' => $parameter->code,
                'version' => $parameter->version,
                'old' => $old,
                'new' => $normalized,
            ]);
        });

        return back()->with('status', "Parameter {$parameter->code} diperbarui ke versi v{$parameter->version}.");
    }
}
