<?php

namespace App\Livewire\Admin;

use App\DTOs\UserDto;
use App\Enums\PermissionCode;
use App\Enums\RoleName;
use App\Repositories\UserRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use App\Support\Breadcrumb;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Minimum Admin Tooling (Wave 1). Read + the two lowest-risk write
 * actions (invite, suspend/reactivate/deactivate) — role reassignment is
 * deliberately left for a later pass rather than bolted on as a rushed
 * inline dropdown here.
 */
class UserRosterPage extends Component
{
    /** @var list<UserDto> */
    public array $users = [];

    public ?string $cursor = null;

    public bool $hasMore = false;

    public bool $loading = false;

    public ?string $loadError = null;

    public bool $showInvite = false;

    public string $inviteEmail = '';

    public string $inviteRole = 'ANALYST';

    public function mount(UserRepository $users): void
    {
        abort_unless(auth()->user()?->hasPermission(PermissionCode::UserView), 403);

        $this->loadUsers($users);
    }

    private function loadUsers(UserRepository $repository, ?string $cursor = null, bool $append = false): void
    {
        $this->loading = true;
        $this->loadError = null;

        try {
            $page = $repository->list(cursor: $cursor);
            $this->users = $append ? [...$this->users, ...$page->data] : $page->data;
            $this->cursor = $page->nextCursor;
            $this->hasMore = $page->hasMore;
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();
        } finally {
            $this->loading = false;
        }
    }

    #[On('page-requested')]
    public function loadMore(string $cursor, UserRepository $users): void
    {
        $this->loadUsers($users, cursor: $cursor, append: true);
    }

    public function inviteUser(UserRepository $users): void
    {
        $this->validate([
            'inviteEmail' => 'required|email',
            'inviteRole' => 'required|in:VIEWER,ANALYST,ADMIN,OWNER',
        ]);

        try {
            $users->invite($this->inviteEmail, RoleName::from($this->inviteRole));
            $this->dispatch('toast', message: "Invited {$this->inviteEmail}.", severity: 'success');
            $this->reset('inviteEmail');
            $this->showInvite = false;
            $this->loadUsers($users);
        } catch (ApiException $e) {
            $this->dispatch('toast', message: $e->getMessage(), severity: 'error');
        }
    }

    #[On('row-action')]
    public function handleRowAction(string $action, string $rowId, UserRepository $users): void
    {
        try {
            match ($action) {
                'suspend' => $users->suspend($rowId),
                'reactivate' => $users->reactivate($rowId),
                'deactivate' => $users->deactivate($rowId),
                default => null,
            };
            $this->dispatch('toast', message: 'User updated.', severity: 'success');
            $this->loadUsers($users);
        } catch (ApiException $e) {
            $this->dispatch('toast', message: $e->getMessage(), severity: 'error');
        }
    }

    /** Rows pre-formatted into plain scalars/safe HTML — DataTable never sees a raw DTO (Wave 1 §DataTable). */
    public function rows(): array
    {
        return array_map(function (UserDto $user) {
            return [
                'id' => $user->id,
                'email' => e($user->email),
                'role' => e($user->roleName->label()),
                'status' => (string) view('components.status-pill', [
                    'label' => $user->status->label(),
                    'tone' => $user->status->tone(),
                ]),
                'last_login' => $user->lastLoginAt ? e($user->lastLoginAt->diffForHumans()) : '<span class="text-ink-faint">Never</span>',
            ];
        }, $this->users);
    }

    public function rowActions(): array
    {
        return [
            ['label' => 'Suspend', 'event' => 'suspend', 'permission' => PermissionCode::UserManageStatus->value],
            ['label' => 'Reactivate', 'event' => 'reactivate', 'permission' => PermissionCode::UserManageStatus->value],
            ['label' => 'Deactivate', 'event' => 'deactivate', 'permission' => PermissionCode::UserManageStatus->value],
        ];
    }

    public function render()
    {
        return view('pages.admin.users')->layout('layouts.app', [
            'activeSection' => 'admin',
            'breadcrumbs' => [
                new Breadcrumb('Admin'),
                new Breadcrumb('Users'),
            ],
            'title' => 'Users — NOVA GeoRisk',
        ]);
    }
}
