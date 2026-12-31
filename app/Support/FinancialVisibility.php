<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class FinancialVisibility
{
    private function __construct(
        public readonly bool $canViewAll,
        public readonly ?int $ownerId,
    ) {}

    public static function fromRequest(Request $request, string $menuRoute, string $parameter): self
    {
        $canViewAll = $request->attributes->get('menuAccess')?->allowsAction($menuRoute, 'view_all') ?? false;
        if (! $canViewAll) {
            return new self(false, (int) $request->user()->id);
        }

        $value = $request->query($parameter);
        if ($value === null || $value === '' || $value === 'all') {
            return new self(true, null);
        }
        if (! is_scalar($value) || ! ctype_digit((string) $value) || (int) $value < 1
            || ! User::whereKey((int) $value)->exists()) {
            throw ValidationException::withMessages([$parameter => 'Anggota yang dipilih tidak tersedia.']);
        }

        return new self(true, (int) $value);
    }
}
