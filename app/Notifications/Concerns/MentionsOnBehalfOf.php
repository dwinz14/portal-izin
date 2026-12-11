<?php

namespace App\Notifications\Concerns;

/**
 * Penanda "atas nama" untuk notifikasi yang dikirim ke penerima delegasi.
 */
trait MentionsOnBehalfOf
{
    /** Nama atasan yang diwakili penerima delegasi; null untuk approver sendiri. */
    public ?string $actingForName = null;

    public function onBehalfOf(?string $name): static
    {
        $this->actingForName = $name;

        return $this;
    }

    /** " (a.n. Siti Aminah)" untuk pesan singkat (lonceng); kosong bila bukan delegasi. */
    protected function onBehalfOfSuffix(): string
    {
        return $this->actingForName ? ' (a.n. ' . ucwords($this->actingForName) . ')' : '';
    }

    /** Baris pembuka WhatsApp; kosong bila bukan delegasi. */
    protected function onBehalfOfLine(): string
    {
        return $this->actingForName
            ? 'Anda menerima ini sebagai penerima delegasi dari ' . ucwords($this->actingForName) . ".\n"
            : '';
    }
}
