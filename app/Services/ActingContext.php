<?php

namespace App\Services;

use App\Models\ApprovalDelegation;
use App\Models\User;

/**
 * otoritas approval: bertindak langsung sebagai approver, atau atas nama atasan via delegasi.
 */
final class ActingContext
{
    private function __construct(public readonly ?ApprovalDelegation $delegation) {}

    public static function direct(): self
    {
        return new self(null);
    }

    public static function delegated(ApprovalDelegation $delegation): self
    {
        return new self($delegation);
    }

    public function isDelegated(): bool
    {
        return $this->delegation !== null;
    }

    public function onBehalfOfId(): ?int
    {
        return $this->delegation ? (int) $this->delegation->delegator_id : null;
    }

    public function delegationId(): ?int
    {
        return $this->delegation ? (int) $this->delegation->id : null;
    }

    /** Nama atasan yang diwakili, null bila bertindak langsung. */
    public function onBehalfOfName(): ?string
    {
        if (! $this->delegation) {
            return null;
        }

        $this->delegation->loadMissing(['delegator' => fn($q) => $q->withTrashed()]);

        return $this->delegation->delegator?->name;
    }

    /** " (a.n. A)" untuk deskripsi log; string kosong bila bertindak langsung. */
    public function descriptionSuffix(): string
    {
        $name = $this->onBehalfOfName();

        return $name ? ' (a.n. ' . ucwords($name) . ')' : '';
    }

    /** "B a.n. A" untuk teks notifikasi; hanya nama pelaku bila bertindak langsung. */
    public function actorLabel(User $actor): string
    {
        $name = $this->onBehalfOfName();

        return $name ? $actor->name . ' a.n. ' . $name : $actor->name;
    }

    /** Properti tambahan untuk activity log; kosong bila bertindak langsung. */
    public function logProperties(): array
    {
        return $this->isDelegated()
            ? ['atas_nama' => $this->onBehalfOfName(), 'delegation_id' => $this->delegationId()]
            : [];
    }
}
